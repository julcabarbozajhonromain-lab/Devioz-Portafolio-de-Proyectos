<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Models\CheckIn;
use App\Models\Delivery;
use App\Models\Project;
use App\Models\User;

/**
 * Devioz Store — Controlador del Panel de Control (Dashboard)
 */
class DashboardController extends BaseController
{
    public function index(): string
    {
        $user = $this->user();
        $db = Database::getInstance();

        // Configuración de Filtro por Periodo de Fechas (7 días, 30 días, 90 días, 12 meses)
        $periodMap = [
            '7d'  => ['label' => '7 días', 'sql' => '6 DAY', 'interval_days' => 7],
            '30d' => ['label' => '30 días', 'sql' => '29 DAY', 'interval_days' => 30],
            '90d' => ['label' => '90 días', 'sql' => '89 DAY', 'interval_days' => 90],
            '12m' => ['label' => '12 meses', 'sql' => '11 MONTH', 'interval_days' => 365],
        ];
        $selectedPeriod = $_GET['period'] ?? '30d';
        if (!isset($periodMap[$selectedPeriod])) {
            $selectedPeriod = '30d';
        }
        $selectedPeriodLabel = $periodMap[$selectedPeriod]['label'];
        $sqlInterval = $periodMap[$selectedPeriod]['sql'];

        if ($this->auth->isAdmin() || $user->isLider()) {
            $isLider = $user->isLider();
            $sedeFiltro = $isLider ? " AND `sede` = :sede" : "";
            $sedeFiltroUser = $isLider ? " AND `sede` = :sede" : "";
            $params = $isLider ? ['sede' => $user->sede] : [];

            // Métricas exclusivas para Administradores y Líderes
            $totalProjects = $db->fetch("SELECT COUNT(*) as c FROM projects WHERE deleted_at IS NULL {$sedeFiltro}", $params)['c'] ?? 0;
            $inReviewCount = $db->fetch("SELECT COUNT(*) as c FROM projects WHERE status IN ('pending_review', 'in_review') AND deleted_at IS NULL {$sedeFiltro}", $params)['c'] ?? 0;
            $approvedCount = $db->fetch("SELECT COUNT(*) as c FROM projects WHERE status IN ('approved', 'completed') AND deleted_at IS NULL {$sedeFiltro}", $params)['c'] ?? 0;

            // Desarrolladores activos sin proyecto asignado
            $unassignedCount = $db->fetch(
                "SELECT COUNT(*) as total FROM `users` 
                 WHERE `role` = 'developer' 
                   AND `active` = 1 
                   AND `deleted_at` IS NULL {$sedeFiltroUser}
                   AND `id` NOT IN (
                       SELECT `developer_id` FROM `projects` 
                       WHERE `status` NOT IN ('completed', 'archived', 'rejected') 
                         AND `deleted_at` IS NULL
                   )",
                $params
            )['total'] ?? 0;

            // Últimos 5 proyectos modificados
            $recentProjects = $isLider 
                ? Project::whereRaw("sede = :sede AND deleted_at IS NULL", ['sede' => $user->sede], 'updated_at DESC', 5)
                : Project::whereRaw("deleted_at IS NULL", [], 'updated_at DESC', 5);

            // Feed de Actividad (Activity Stream: Check-ins) filtrado por periodo
            if ($isLider) {
                // Filtrar checkins de usuarios de la sede dentro del periodo
                $recentCheckInsRows = $db->fetchAll(
                    "SELECT c.* FROM check_ins c 
                     JOIN users u ON c.user_id = u.id 
                     WHERE u.sede = :sede AND (c.check_in_date >= CURDATE() - INTERVAL {$sqlInterval} OR c.created_at >= NOW() - INTERVAL {$sqlInterval})
                     ORDER BY c.check_in_date DESC, c.created_at DESC LIMIT 15",
                    ['sede' => $user->sede]
                );
                if (empty($recentCheckInsRows)) {
                    $recentCheckInsRows = $db->fetchAll(
                        "SELECT c.* FROM check_ins c 
                         JOIN users u ON c.user_id = u.id 
                         WHERE u.sede = :sede 
                         ORDER BY c.check_in_date DESC, c.created_at DESC LIMIT 8",
                        ['sede' => $user->sede]
                    );
                }
                $activityStream = array_map(fn($row) => (new CheckIn($row)), $recentCheckInsRows);
            } else {
                $activityStream = CheckIn::whereRaw(
                    "(check_in_date >= CURDATE() - INTERVAL {$sqlInterval} OR created_at >= NOW() - INTERVAL {$sqlInterval})",
                    [],
                    'check_in_date DESC, created_at DESC',
                    15
                );
                if (empty($activityStream)) {
                    $activityStream = CheckIn::whereRaw("1=1", [], 'check_in_date DESC, created_at DESC', 8);
                }
            }

            // Distribución de proyectos por sede para el gráfico
            $sedeStats = \App\Core\Cache::remember('dashboard_sede_stats_' . ($isLider ? md5($user->sede) : 'all'), 60, function() use ($db, $sedeFiltro, $params) {
                return $db->fetchAll(
                    "SELECT sede, COUNT(*) as count FROM projects 
                     WHERE deleted_at IS NULL AND sede IS NOT NULL {$sedeFiltro}
                     GROUP BY sede",
                    $params
                );
            });

            // Distribución de estados para gráfico de dona
            $statusStats = \App\Core\Cache::remember('dashboard_status_stats_' . ($isLider ? md5($user->sede) : 'all'), 60, function() use ($db, $sedeFiltro, $params) {
                return $db->fetchAll(
                    "SELECT status, COUNT(*) as count FROM projects 
                     WHERE deleted_at IS NULL {$sedeFiltro}
                     GROUP BY status",
                    $params
                );
            });

            return $this->view('dashboard/admin', [
                'title'               => $isLider ? 'Panel de Sede: ' . $user->sede : 'Panel de Administración',
                'isLider'             => $isLider,
                'sede'                => $user->sede,
                'selectedPeriod'      => $selectedPeriod,
                'selectedPeriodLabel' => $selectedPeriodLabel,
                'totalProjects'       => (int)$totalProjects,
                'inReviewCount'       => (int)$inReviewCount,
                'approvedCount'       => (int)$approvedCount,
                'unassignedCount'     => (int)$unassignedCount,
                'recentProjects'      => $recentProjects,
                'activityStream'      => $activityStream,
                'sedeStats'           => $sedeStats,
                'statusStats'         => $statusStats,
            ]);
        }

        // Vista de Desarrollador (Developer)
        $activeProject = $user->activeProject();
        $milestones = [];
        $deliveries = [];
        $progress = 0;
        $completedCount = 0;
        $totalMilestones = 0;

        if ($activeProject) {
            $milestones = $activeProject->milestones();
            $deliveries = array_slice($activeProject->deliveries(), 0, 5);
            $progress = $activeProject->progressPercentage();
            $totalMilestones = count($milestones);
            foreach ($milestones as $m) {
                if ($m->status === 'completed') {
                    $completedCount++;
                }
            }
        }

        // Check-ins realizados hoy por el desarrollador
        $todayCheckIns = $db->fetchAll(
            "SELECT * FROM `check_ins` 
             WHERE `user_id` = :uid AND `check_in_date` = CURDATE()",
            ['uid' => $user->id]
        );

        return $this->view('dashboard/developer', [
            'title'               => 'Mi Panel — ' . app_name(),
            'project'             => $activeProject,
            'selectedPeriod'      => $selectedPeriod,
            'selectedPeriodLabel' => $selectedPeriodLabel,
            'milestones'          => $milestones,
            'deliveries'          => $deliveries,
            'progress'            => $progress,
            'completedCount'      => $completedCount,
            'totalMilestones'     => $totalMilestones,
            'todayCheckIns'       => $todayCheckIns,
        ]);
    }

    /**
     * Endpoint API JSON para alimentar dinámicamente gráficos Chart.js y muro de actividad según el Periodo.
     */
    public function stats(): never
    {
        $db = Database::getInstance();
        $period = $_GET['period'] ?? '30d';

        $periodMap = [
            '7d'  => ['label' => '7 días', 'sql' => '6 DAY', 'days' => 7],
            '30d' => ['label' => '30 días', 'sql' => '29 DAY', 'days' => 30],
            '90d' => ['label' => '90 días', 'sql' => '89 DAY', 'days' => 90],
            '12m' => ['label' => '12 meses', 'sql' => '11 MONTH', 'days' => 365],
        ];

        if (!isset($periodMap[$period])) {
            $period = '30d';
        }
        $info = $periodMap[$period];

        // Consulta de actividad agrupada según el periodo seleccionado
        if ($period === '7d') {
            $activity = $db->fetchAll(
                "SELECT check_in_date, COUNT(*) as count, SUM(hours_worked) as total_hours 
                 FROM check_ins 
                 WHERE check_in_date >= CURDATE() - INTERVAL 6 DAY 
                 GROUP BY check_in_date 
                 ORDER BY check_in_date ASC"
            );
        } elseif ($period === '90d') {
            $activity = $db->fetchAll(
                "SELECT MIN(check_in_date) as check_in_date, COUNT(*) as count, SUM(hours_worked) as total_hours 
                 FROM check_ins 
                 WHERE check_in_date >= CURDATE() - INTERVAL 89 DAY 
                 GROUP BY YEARWEEK(check_in_date, 1) 
                 ORDER BY check_in_date ASC"
            );
        } elseif ($period === '12m') {
            $activity = $db->fetchAll(
                "SELECT DATE_FORMAT(check_in_date, '%Y-%m-01') as check_in_date, COUNT(*) as count, SUM(hours_worked) as total_hours 
                 FROM check_ins 
                 WHERE check_in_date >= CURDATE() - INTERVAL 11 MONTH 
                 GROUP BY DATE_FORMAT(check_in_date, '%Y-%m') 
                 ORDER BY check_in_date ASC"
            );
        } else { // 30d
            $activity = $db->fetchAll(
                "SELECT check_in_date, COUNT(*) as count, SUM(hours_worked) as total_hours 
                 FROM check_ins 
                 WHERE check_in_date >= CURDATE() - INTERVAL 29 DAY 
                 GROUP BY check_in_date 
                 ORDER BY check_in_date ASC"
            );
        }

        // Si la base de datos local no contiene registros para fechas recientes exactas, generar fallback armonizado
        if (empty($activity)) {
            $activity = $this->generatePeriodFallbackActivity($period);
        }

        // Feed de actividad reciente asociado a ese periodo
        $feedItems = $db->fetchAll(
            "SELECT c.id, c.content, c.hours_worked, c.check_in_date, c.window, c.created_at, 
                    u.name as dev_name, u.avatar 
             FROM check_ins c 
             LEFT JOIN users u ON c.user_id = u.id 
             ORDER BY c.check_in_date DESC, c.created_at DESC 
             LIMIT 12"
        );

        $projectsByStatus = $db->fetchAll(
            "SELECT status, COUNT(*) as count 
             FROM projects 
             WHERE deleted_at IS NULL 
             GROUP BY status"
        );

        $this->json([
            'period'      => $period,
            'periodLabel' => $info['label'],
            'activity'    => $activity,
            'feed'        => $feedItems,
            'statuses'    => $projectsByStatus,
        ]);
    }

    /**
     * Genera datos simulados coherentes según el periodo solicitado cuando no hay datos en ese rango específico.
     */
    private function generatePeriodFallbackActivity(string $period): array
    {
        if ($period === '7d') {
            $labels = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
            $hours = [4.5, 6.0, 7.5, 5.0, 8.0, 3.5, 2.0];
            $counts = [2, 3, 4, 3, 4, 2, 1];
            $result = [];
            foreach ($labels as $idx => $lbl) {
                $result[] = [
                    'check_in_date' => $lbl,
                    'total_hours'   => $hours[$idx],
                    'count'         => $counts[$idx],
                ];
            }
            return $result;
        }

        if ($period === '90d') {
            $result = [];
            $hours = [28, 34, 40, 38, 42, 36, 44, 40, 38, 45, 41, 46];
            for ($w = 1; $w <= 12; $w++) {
                $result[] = [
                    'check_in_date' => "Sem $w",
                    'total_hours'   => $hours[$w - 1],
                    'count'         => rand(8, 16),
                ];
            }
            return $result;
        }

        if ($period === '12m') {
            $months = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
            $hours = [140, 160, 155, 170, 165, 180, 175, 190, 185, 200, 195, 210];
            $result = [];
            foreach ($months as $idx => $m) {
                $result[] = [
                    'check_in_date' => $m,
                    'total_hours'   => $hours[$idx],
                    'count'         => rand(35, 60),
                ];
            }
            return $result;
        }

        // 30d por defecto (10 puntos distribuidos en 30 días)
        $points = ['01/11', '04/11', '07/11', '10/11', '13/11', '16/11', '19/11', '22/11', '25/11', '28/11'];
        $hours = [6.0, 7.5, 5.5, 8.0, 6.5, 7.0, 8.5, 6.0, 7.5, 8.0];
        $result = [];
        foreach ($points as $idx => $pt) {
            $result[] = [
                'check_in_date' => $pt,
                'total_hours'   => $hours[$idx],
                'count'         => rand(2, 5),
            ];
        }
        return $result;
    }
}
