<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Models\Project;

/** Landing publica y experiencias de demostracion de Devioz. */
class HomeController extends BaseController
{
    public function index(): string
    {
        $featuredProjects = Project::whereRaw(
            "is_public_in_gallery = 1 AND status IN ('approved', 'completed') AND deleted_at IS NULL",
            [],
            'final_score DESC, views_count DESC, id DESC',
            9
        );

        $reelProjects = Project::whereRaw(
            "video_url IS NOT NULL AND TRIM(video_url) != '' AND is_public_in_gallery = 1 AND status IN ('approved', 'completed') AND deleted_at IS NULL",
            [],
            'final_score DESC, id DESC',
            8
        );

        return $this->view('home/index', [
            'title' => app_name() . ' | Software, IA aplicada y servicios tecnológicos',
            'featuredProjects' => $featuredProjects,
            'reelProjects' => $reelProjects,
        ], null);
    }

    public function reels(): string
    {
        $reels = Project::whereRaw(
            "video_url IS NOT NULL AND TRIM(video_url) != '' AND deleted_at IS NULL",
            [],
            'updated_at DESC'
        );

        $knownVideos = [];
        foreach ($reels as $projectReel) {
            $projectReel->reel_description = $projectReel->description;
            $projectReel->reel_date = $projectReel->updated_at;
            $projectReel->reel_delivery_status = null;
            $knownVideos[(int)$projectReel->id][trim((string)$projectReel->video_url)] = true;
        }

        // Incluir las entregas con video en cualquier estado de revisión.
        $deliveryVideos = Database::getInstance()->fetchAll(
            "SELECT p.*, d.video_url AS reel_video_url, d.description AS reel_delivery_description,
                    d.status AS reel_delivery_status,
                    COALESCE(d.`submitted_at`, d.`updated_at`) AS reel_date
             FROM `deliveries` d
             INNER JOIN `projects` p ON p.`id` = d.`project_id`
             WHERE d.`video_url` IS NOT NULL AND TRIM(d.`video_url`) != ''
               AND p.`deleted_at` IS NULL
             ORDER BY COALESCE(d.`submitted_at`, d.`updated_at`) DESC"
        );

        foreach ($deliveryVideos as $video) {
            $projectId = (int)$video['id'];
            $videoUrl = trim((string)$video['reel_video_url']);
            if (isset($knownVideos[$projectId][$videoUrl])) {
                continue;
            }
            $knownVideos[$projectId][$videoUrl] = true;

            $reelDate = $video['reel_date'] ?: $video['updated_at'];
            $deliveryDescription = trim((string)($video['reel_delivery_description'] ?? ''));
            $deliveryStatus = (string)($video['reel_delivery_status'] ?? 'pending');
            unset($video['reel_video_url'], $video['reel_delivery_description'], $video['reel_delivery_status'], $video['reel_date']);
            $projectReel = new Project($video);
            $projectReel->video_url = $videoUrl;
            $projectReel->reel_description = trim((string)$projectReel->description) ?: $deliveryDescription;
            $projectReel->reel_date = $reelDate;
            $projectReel->reel_delivery_status = $deliveryStatus;
            $reels[] = $projectReel;
        }

        // Completar cada proyecto sin video propio con una referencia acorde a su
        // tema/stack. Son referencias externas y no se guardan como entregas reales.
        $projectsWithoutVideo = Project::whereRaw(
            "deleted_at IS NULL AND (video_url IS NULL OR TRIM(video_url) = '')",
            [],
            'updated_at DESC'
        );
        foreach ($projectsWithoutVideo as $project) {
            $projectId = (int)$project->id;
            if (!empty($knownVideos[$projectId])) {
                continue;
            }

            [$referenceVideoUrl, $referenceTitle] = $this->referenceVideoForProject($project);
            $project->video_url = $referenceVideoUrl;
            $project->reel_description = $project->description;
            $project->reel_date = $project->updated_at;
            $project->reel_delivery_status = null;
            $project->reel_is_reference = true;
            $project->reel_reference_title = $referenceTitle;
            $project->reel_video_note = $referenceTitle . '. Referencia externa, no es una grabación del proyecto.';
            $knownVideos[$projectId][$referenceVideoUrl] = true;
            $reels[] = $project;
        }

        usort($reels, static fn(Project $left, Project $right): int => strcmp((string)$right->reel_date, (string)$left->reel_date));

        return $this->view('gallery/reels', [
            'title' => 'Devioz Reels | Demostraciones tecnicas',
            'reels' => $reels,
        ], 'app');
    }

    /** @return array{0:string,1:string} URL y título de referencia temática */
    private function referenceVideoForProject(Project $project): array
    {
        $text = mb_strtolower(implode(' ', [
            (string)$project->name,
            (string)$project->description,
            implode(' ', is_array($project->tech_stack) ? $project->tech_stack : []),
        ]), 'UTF-8');

        $catalog = [
            'git' => [
                ['B5BALozzzL4', 'Git desde cero y control de versiones'],
            ],
            'mobile' => [
                ['IKG1eV2SetA', 'Flutter y Dart: creación de aplicaciones móviles'],
            ],
            'security' => [
                ['jQgVZ-CwPCQ', 'Seguridad web: riesgos OWASP'],
            ],
            'cloud' => [
                ['UwFNsZKNg74', 'Despliegue DevOps con Docker y Kubernetes'],
                ['CV_Uf3Dq-EU', 'Docker: desarrollo y despliegue de aplicaciones'],
            ],
            'analytics' => [
                ['6JBsoPOwPew', 'SQL, bases de datos y análisis de información'],
                ['OuJerKzV5T0', 'Fundamentos de SQL y bases de datos'],
            ],
            'sales' => [
                ['eaCJZaj1FQc', 'Sistema de ventas, inventario y facturación con Laravel'],
                ['H7tuBwZyBOg', 'Aplicación web conectada a una base de datos'],
            ],
            'api' => [
                ['H7tuBwZyBOg', 'Aplicación web con base de datos y servicios backend'],
                ['mXpWhmJXV0o', 'Desarrollo full stack de una aplicación'],
            ],
            'web' => [
                ['mXpWhmJXV0o', 'Desarrollo full stack de una aplicación web'],
                ['H7tuBwZyBOg', 'Aplicación web conectada a una base de datos'],
            ],
        ];

        $category = match (true) {
            preg_match('/\\b(git|github|versionamiento|versionado)\\b/u', $text) === 1 => 'git',
            preg_match('/\\b(m[oó]vil|mobile|android|ios|flutter|pwa)\\b/u', $text) === 1 => 'mobile',
            preg_match('/\\b(seguridad|security|owasp|vulnerabilidad|ciberseguridad)\\b/u', $text) === 1 => 'security',
            preg_match('/\\b(cloud|devops|docker|kubernetes|k8s|aws|azure|terraform|despliegue)\\b/u', $text) === 1 => 'cloud',
            preg_match('/\\b(analytics|anal[ií]tica|dashboard|reporter[ií]a|reportes|kpi|datos|big data)\\b/u', $text) === 1 => 'analytics',
            preg_match('/\\b(venta|inventario|facturaci[oó]n|factura|pago|distribuci[oó]n|pos)\\b/u', $text) === 1 => 'sales',
            preg_match('/\\b(api|rest|backend|servicio)\\b/u', $text) === 1 => 'api',
            default => 'web',
        };

        $options = $catalog[$category];
        $index = abs((int)crc32((string)$project->code)) % count($options);
        [$videoId, $title] = $options[$index];
        return ['https://www.youtube.com/watch?v=' . $videoId, $title];
    }
}
