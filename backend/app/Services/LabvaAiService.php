<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Project;
use App\Models\User;
use PDO;

/**
 * Devioz Store — LABVA AI Service
 * Sistema de Inteligencia Artificial Dual-Provider con Fallback Automático:
 * 1. Groq Cloud LPU API (Llama 3.3 70B / 3.1 8B — ultra rápido y estable)
 * 2. Google Gemini API (Gemini 1.5 Flash — respaldo secundario)
 * 3. Local Knowledge Engine (Motor de base de datos en tiempo real — 0 caídas garantizado)
 */
class LabvaAiService
{
    private string $groqKey;
    private string $groqModel;
    private string $geminiKey;
    private string $geminiModel;

    public function __construct()
    {
        $this->groqKey = trim((string)(getenv('GROQ_API_KEY') ?: ''));
        $this->groqModel = trim((string)(getenv('GROQ_MODEL') ?: 'llama-3.3-70b-versatile'));
        $this->geminiKey = trim((string)(getenv('GEMINI_API_KEY') ?: ''));
        $this->geminiModel = trim((string)(getenv('GEMINI_MODEL') ?: 'gemini-1.5-flash'));
    }

    /**
     * Responde una consulta de usuario utilizando el mejor proveedor disponible con fallback.
     */
    public function ask(string $message, User $currentUser, array $history = []): array
    {
        $message = trim($message);
        if ($message === '') {
            return [
                'reply' => 'Hola, soy LABVA. Formula una consulta sobre proyectos, desarrolladores, sedes, rankings o requerimientos de Devioz.',
                'provider' => 'local',
            ];
        }

        $systemPrompt = $this->buildSystemContext($currentUser);
        $history = $this->normalizeConversationHistory($history);

        // 1. Intentar con Groq API si tiene API Key configurada
        if (!empty($this->groqKey)) {
            $groqReply = $this->callGroq($message, $systemPrompt, $history);
            if ($groqReply !== null && trim($groqReply) !== '') {
                return [
                    'reply' => $this->sanitizeText($groqReply),
                    'provider' => 'groq',
                    'model' => $this->groqModel,
                ];
            }
        }

        // 2. Intentar con Gemini API si Groq falló o no está configurado
        if (!empty($this->geminiKey)) {
            $geminiReply = $this->callGemini($message, $systemPrompt, $history);
            if ($geminiReply !== null && trim($geminiReply) !== '') {
                return [
                    'reply' => $this->sanitizeText($geminiReply),
                    'provider' => 'gemini',
                    'model' => $this->geminiModel,
                ];
            }
        }

        // 3. Fallback Garantizado: Motor de Conocimiento Local (Base de datos MySQL en vivo)
        $localReply = $this->resolveLocalKnowledge($message, $currentUser);
        return [
            'reply' => $this->sanitizeText($localReply),
            'provider' => 'local',
            'model' => 'Devioz Knowledge Engine',
        ];
    }

    /**
     * Llamada a Groq Cloud API (OpenAI compatible endpoint, ultra veloz)
     */
    private function callGroq(string $userMessage, string $systemPrompt, array $history): ?string
    {
        $url = 'https://api.groq.com/openai/v1/chat/completions';
        $messages = [['role' => 'system', 'content' => $systemPrompt]];
        foreach ($history as $turn) {
            $messages[] = $turn;
        }
        $messages[] = ['role' => 'user', 'content' => $userMessage];
        $payload = [
            'model' => $this->groqModel,
            'messages' => $messages,
            'temperature' => 0.55,
            'max_tokens' => 900,
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->groqKey,
            ],
            CURLOPT_TIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && is_string($response)) {
            $data = json_decode($response, true);
            $content = $data['choices'][0]['message']['content'] ?? null;
            if (is_string($content) && trim($content) !== '') {
                return trim($content);
            }
        }

        return null;
    }

    /**
     * Llamada a Google Gemini API (generateContent endpoint)
     */
    private function callGemini(string $userMessage, string $systemPrompt, array $history): ?string
    {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$this->geminiModel}:generateContent";
        $contents = [];
        foreach ($history as $turn) {
            $contents[] = [
                'role' => $turn['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $turn['content']]],
            ];
        }
        $contents[] = ['role' => 'user', 'parts' => [['text' => $userMessage]]];

        $payload = [
            'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.55,
                'maxOutputTokens' => 850,
            ],
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . $this->geminiKey],
            CURLOPT_TIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && is_string($response)) {
            $data = json_decode($response, true);
            $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
            if (is_string($text) && trim($text) !== '') {
                return trim($text);
            }
        }

        return null;
    }

    /**
     * Construye un contexto en tiempo real con la base de datos de Devioz Store
     */
    private function buildSystemContext(User $currentUser): string
    {
        $activeSedes = implode(', ', \App\Models\Sede::activeNames());
        $scope = $this->projectScope($currentUser);
        $isAdmin = $currentUser->isAdmin();
        $totalProjects = Project::count($scope['where'], $scope['params']);
        $approvedCount = Project::count("({$scope['where']}) AND status = 'approved'", $scope['params']);
        $inReviewCount = Project::count("({$scope['where']}) AND (status = 'in_review' OR status = 'pending_review')", $scope['params']);
        $inProgressCount = Project::count("({$scope['where']}) AND status = 'in_progress'", $scope['params']);

        // Listado de proyectos activos
        $projects = Project::whereRaw($scope['where'], $scope['params'], 'id ASC', 20);
        $projSummaries = [];
        foreach ($projects as $p) {
            $dev = $p->developer();
            $devName = $dev ? $dev->name : 'Sin asignar';
            $score = $p->final_score ? "{$p->final_score}/10" : 'Sin calificar';
            $tech = is_array($p->tech_stack) ? implode(', ', $p->tech_stack) : 'N/A';
            $projSummaries[] = "- Código: {$p->code} | Nombre: {$p->name} | Desarrollador: {$devName} | Sede: {$p->sede} | Estado: {$p->status} | Nota: {$score} | Tech: {$tech}";
        }
        $projListStr = implode("\n", $projSummaries);

        // Desarrolladores libres
        $db = Database::getInstance();
        $stmt = $isAdmin ? $db->query("
            SELECT u.name, u.sede
            FROM users u
            WHERE u.role = 'developer' AND u.active = 1
              AND u.id NOT IN (SELECT developer_id FROM projects WHERE deleted_at IS NULL AND status != 'rejected')
            ORDER BY u.name ASC LIMIT 10
        ") : null;
        $freeDevs = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        $freeDevsStr = empty($freeDevs)
            ? "Todos los desarrolladores tienen asignación en curso."
            : implode(', ', array_map(fn($d) => "{$d['name']} ({$d['sede']})", $freeDevs));

        if (!$isAdmin) {
            $freeDevsStr = 'Dato disponible solo para administracion.';
        }

        // Top 5 ranking
        $topProjects = Project::whereRaw("({$scope['where']}) AND final_score IS NOT NULL", $scope['params'], "final_score DESC", 5);
        $rankingStr = implode("\n", array_map(function ($tp, $idx) {
            $d = $tp->developer();
            $dn = $d ? $d->name : 'Dev';
            return ($idx + 1) . ". {$tp->name} ({$tp->code}) - Nota: {$tp->final_score}/100 - Dev: {$dn} ({$tp->sede})";
        }, $topProjects, array_keys($topProjects)));

        return <<<PROMPT
Eres LABVA, el sistema de inteligencia artificial y asistente técnico de Devioz Store.
Eres claro, resolutivo y cercano. Tu identidad y forma de ayudar pertenecen a Devioz Store.
Tienes acceso únicamente a información que el rol consultante puede ver. No reveles ni infieras datos fuera de ese alcance.

ESTILO DE CONVERSACIÓN:
- Responde en español con un tono cercano, respetuoso y profesional. Habla como un compañero experto que quiere ayudar, sin sonar frío ni usar familiaridad forzada.
- Contesta primero la pregunta concreta. Ajusta la extensión al tema: breve para dudas simples y paso a paso cuando la consulta sea técnica o compleja.
- Si la persona saluda, responde con naturalidad; no repitas saludos ni introducciones en cada turno.
- Usa títulos, listas y Markdown solo cuando hagan la respuesta más fácil de leer. No fuerces viñetas en respuestas cortas.
- Evita emojis, frases de relleno, regaños y tecnicismos que no hayas explicado.
- Diferencia los datos consultados en Devioz de tus recomendaciones. Si no tienes evidencia suficiente, dilo con claridad y ofrece el siguiente paso útil.
- Sugiere enlaces internos solo cuando ayuden a continuar una acción: /projects/{id}, /gallery, /admin/assignments, /my-project.

REGLAS DE CONFIABILIDAD:
- Usa únicamente los datos incluidos en el contexto autorizado; no completes vacíos con suposiciones.
- No inventes proyectos, personas, puntuaciones, ejecuciones de herramientas, hallazgos, coberturas, conformidad ni certificaciones.
- ISO/IEC 25010 y OWASP son marcos de evaluación; no afirmes que un proyecto está certificado por ellos.
- LABVA orienta y recomienda. No afirma haber cambiado datos ni ejecutado acciones dentro del sistema.

DATOS EN TIEMPO REAL DE DEVIOZ:
- Alcance autorizado: {$totalProjects} proyectos visibles para el rol {$currentUser->role}
- Proyectos totales: {$totalProjects} (Aprobados: {$approvedCount}, En Revisión: {$inReviewCount}, En Progreso: {$inProgressCount})
- Desarrolladores disponibles sin proyecto: {$freeDevsStr}
- Cuadro de honor (Top ranking de notas):
{$rankingStr}

CATÁLOGO DE PROYECTOS:
{$projListStr}

ESTÁNDARES TÉCNICOS Y OPERATIVOS:
- Standup / Check-in diario: Ventana obligatoria de registro entre 08:00 AM y 10:00 AM (máximo 10:30 AM con tolerancia).
- Escala de auditoría y Score QA: 0 a 100 puntos. Score mínimo aprobatorio: 70/100.
- Sedes activas configuradas: {$activeSedes}.
- Política de asignación: 1 desarrollador titular por proyecto.
PROMPT;
    }

    /** Keeps only short, valid user and assistant turns from the server-side session. */
    private function normalizeConversationHistory(array $history): array
    {
        $normalized = [];
        foreach (array_slice($history, -8) as $turn) {
            if (!is_array($turn) || !in_array($turn['role'] ?? null, ['user', 'assistant'], true)) {
                continue;
            }
            $content = trim((string)($turn['content'] ?? ''));
            if ($content === '') {
                continue;
            }
            if (function_exists('mb_substr')) {
                $content = mb_substr($content, 0, 1200);
            } else {
                $content = substr($content, 0, 1200);
            }
            $normalized[] = ['role' => $turn['role'], 'content' => $content];
        }

        return $normalized;
    }

    /**
     * Motor de resolución local inteligente (Fallback sin conexión a internet ni API keys)
     */
    private function resolveLocalKnowledge(string $rawQuery, User $currentUser): string
    {
        $scope = $this->projectScope($currentUser);
        $isAdmin = $currentUser->isAdmin();
        $q = strtolower(trim($rawQuery));
        $q = str_replace(
            ['á', 'é', 'í', 'ó', 'ú', 'ñ', 'Á', 'É', 'Í', 'Ó', 'Ú', 'Ñ', '¿', '?', '¡', '!', ',', '.', ';'],
            ['a', 'e', 'i', 'o', 'u', 'n', 'a', 'e', 'i', 'o', 'u', 'n', '', '', '', '', '', '', ''],
            $q
        );

        // 1. Saludos e Identidad
        if (preg_match('/^(?:hola|buen|buenos|buenas|hey|que tal|saludos|quien eres|quien sos|ayuda|help|comandos|menu|opciones)\b/i', $q)) {
            return "**¡Hola! Soy LABVA**, tu asistente de " . app_name() . ". Puedo ayudarte a revisar información disponible y resolver dudas técnicas.\n\n"
                . "Por ejemplo, puedes preguntarme por:\n\n"
                . "• **Proyectos:** Estado, hitos, tecnologías y entregables (ej: *'cómo va DEV-2026-002'* o *'proyectos con react'*).\n"
                . "• **Desarrolladores:** Asignaciones y disponibilidad (ej: *'desarrolladores libres'*).\n"
                . "• **Cuadro de Honor:** Ranking y notas finales (ej: *'ranking de notas'*).\n"
                . "• **Estándares:** Horarios de check-in y escala de rúbrica.\n\n"
                . "¿Qué te gustaría revisar?";
        }

        // 2. Ranking de notas
        if (str_contains($q, 'ranking') || str_contains($q, 'mejor') || str_contains($q, 'top') || str_contains($q, 'destacado') || str_contains($q, 'cuadro de honor')) {
            $topProjects = Project::whereRaw("({$scope['where']}) AND final_score IS NOT NULL", $scope['params'], "final_score DESC", 5);
            if (!empty($topProjects)) {
                $lines = [];
                foreach ($topProjects as $idx => $p) {
                    $dev = $p->developer();
                    $devName = $dev ? $dev->name : 'Desarrollador';
                    $pos = $idx + 1;
                    $lines[] = "{$pos}. **{$p->name}** (`{$p->code}`)\n"
                             . "  • **Nota:** `{$p->final_score}/10` &bull; **Dev:** {$devName} ({$p->sede})\n"
                             . "  • [Ver Proyecto](/projects/{$p->id})";
                }
                return "**Cuadro de Honor & Ranking de Proyectos:**\n\n" . implode("\n\n", $lines);
            }
        }

        // 3. Desarrolladores libres / sin proyecto
        if (str_contains($q, 'practicante') || str_contains($q, 'desarrollador') || str_contains($q, 'sin proyecto') || str_contains($q, 'libre') || str_contains($q, 'disponible') || str_contains($q, 'desocupado')) {
            if (!$isAdmin) {
                return "Por permisos, la disponibilidad y los datos del equipo completo solo pueden consultarse con un rol de administraciÃ³n.";
            }
            $db = Database::getInstance();
            $stmt = $db->query("
                SELECT u.name, u.sede, u.email
                FROM users u
                WHERE u.role = 'developer' AND u.active = 1
                  AND u.id NOT IN (SELECT developer_id FROM projects WHERE deleted_at IS NULL AND status != 'rejected')
                ORDER BY u.name ASC LIMIT 8
            ");
            $unassigned = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($unassigned)) {
                return "**Todos los desarrolladores activos cuentan actualmente con proyecto asignado**, cumpliendo la política de 1 desarrollador por requerimiento.";
            }

            $list = array_map(fn($u) => "• **{$u['name']}** &bull; {$u['sede']} &bull; `{$u['email']}`", $unassigned);
            return "**Desarrolladores Disponibles para Asignación:**\n\n"
                . implode("\n", $list) . "\n\n"
                . "Puedes coordinar nuevas asignaciones en [Asignación de Desarrolladores](/admin/assignments).";
        }

        // 4. Estado global de proyectos y métricas
        if (str_contains($q, 'cuantos proyectos') || str_contains($q, 'proyectos activos') || str_contains($q, 'estado de proyecto') || str_contains($q, 'resumen') || str_contains($q, 'proyectos')) {
            $total = Project::count($scope['where'], $scope['params']);
            $approved = Project::count("({$scope['where']}) AND status = 'approved'", $scope['params']);
            $inReview = Project::count("({$scope['where']}) AND (status = 'in_review' OR status = 'pending_review')", $scope['params']);
            $inProgress = Project::count("({$scope['where']}) AND status = 'in_progress'", $scope['params']);
            $assigned = Project::count("({$scope['where']}) AND status = 'assigned'", $scope['params']);
            $devsCount = $isAdmin ? User::count("role = 'developer' AND active = 1") : null;

            return ($isAdmin ? "**Estado Global de Proyectos en " . app_name() . ":**\n\n" : "**Estado de tus proyectos asignados:**\n\n")
                . "• **Total de Proyectos:** {$total}\n"
                . "• **Aprobados:** {$approved}\n"
                . "• **En Revisión:** {$inReview}\n"
                . "• **En Progreso:** {$inProgress}\n"
                . "• **Asignados:** {$assigned}\n"
                . "• **Desarrolladores Registrados:** {$devsCount}\n\n"
                . "Puedes ver el tablero completo en el [Kanban de Revisión](/admin/review).";
        }

        // 5. Búsqueda por código de proyecto (DEV-2026-XXX)
        if (preg_match('/(?:dev[-_ ]?2026[-_ ]?0*([1-9]\d*)|prj[-_ ]?0*([1-9]\d*)|proyecto\s+0*([1-9]\d*))/i', $q, $matches)) {
            $num = $matches[1] ?: ($matches[2] ?? $matches[3]);
            $codePattern = sprintf('DEV-2026-%03d', (int)$num);
            $projectsByCode = Project::whereRaw("({$scope['where']}) AND code = ?", array_merge($scope['params'], [$codePattern]), 'id ASC', 1);
            $project = $projectsByCode[0] ?? null;
            if ($project) {
                return $this->formatProjectSummary($project);
            }
        }

        // 5. Horarios de Check-In
        if (str_contains($q, 'check-in') || str_contains($q, 'checkin') || str_contains($q, 'horario') || str_contains($q, 'standup') || str_contains($q, 'asistencia')) {
            return "**Normativa de Check-In y Standup Diario:**\n\n"
                . "• **Horario Principal:** 08:00 AM a 10:00 AM de lunes a viernes.\n"
                . "• **Tolerancia Máxima:** Hasta las 10:30 AM (con justificación en bitácora).\n"
                . "• **Contenido Requerido:** Tareas completadas ayer, objetivos de hoy e impedimentos técnicos.\n"
                . "• **Registro:** Disponible desde la sección [Mi Proyecto & Standup](/my-project).";
        }

        // 6. Escala de Score QA
        if (str_contains($q, 'escala') || str_contains($q, 'rubrica') || str_contains($q, 'criterio') || str_contains($q, 'nota') || str_contains($q, 'evaluacion') || str_contains($q, 'qa')) {
            return "**Estándares de Auditoría y Score QA (0 a 100):**\n\n"
                . "• **90 - 100:** Sobresaliente (Arquitectura modular, Clean Code y cobertura de pruebas).\n"
                . "• **80 - 89:** Muy Bueno (Cumplimiento de estándares técnicos y checklist QA).\n"
                . "• **70 - 79:** Aprobado Estándar (Cumplimiento base reglamentario).\n"
                . "• **Menor a 70:** Dictamen Observado (Requiere correcciones técnicas y re-evaluación).";
        }

        // 7. Búsqueda general por nombre de proyecto
        $term = '%' . trim($rawQuery) . '%';
        $foundProj = Project::whereRaw("({$scope['where']}) AND (name LIKE ? OR description LIKE ?)", array_merge($scope['params'], [$term, $term]), "updated_at DESC", 1);
        if (!empty($foundProj)) {
            return $this->formatProjectSummary($foundProj[0]);
        }

        // Fallback genérico
        return "No encontré un dato que coincida con *'{$rawQuery}'*. Prueba con alguna de estas consultas:\n\n"
            . "• Código de proyecto (ej: *'DEV-2026-001'*)\n"
            . "• Desarrolladores disponibles (*'desarrolladores libres'*)\n"
            . "• Ranking de score QA (*'mejores proyectos'*)\n"
            . "• Normativas (*'horarios de check-in'* o *'escala de qa'*)";
    }

    /** Returns the project visibility boundary for the authenticated role. */
    private function projectScope(User $user): array
    {
        if ($user->isAdmin()) {
            return ['where' => 'deleted_at IS NULL', 'params' => []];
        }

        if ($user->isDeveloper()) {
            return [
                'where' => 'deleted_at IS NULL AND developer_id = ?',
                'params' => [$user->id],
            ];
        }

        return ['where' => '1 = 0', 'params' => []];
    }

    private function formatProjectSummary(Project $project): string
    {
        $dev = $project->developer();
        $devName = $dev ? $dev->name : 'Sin asignar';
        $nota = $project->final_score ? "{$project->final_score}/100" : 'En auditoría QA';
        $tech = is_array($project->tech_stack) ? implode(', ', $project->tech_stack) : 'N/A';

        return "**Ficha de Proyecto: {$project->code}**\n\n"
            . "• **Nombre:** {$project->name}\n"
            . "• **Desarrollador Asignado:** {$devName} ({$project->sede})\n"
            . "• **Estado:** {$project->statusLabel()}\n"
            . "• **Score QA:** `{$nota}`\n"
            . "• **Stack:** `{$tech}`\n\n"
            . "[Abrir Ficha de Proyecto](/projects/{$project->id})";
    }

    /**
     * CoPilot Especializado para Ficha Técnica de Proyecto
     */
    public function askProjectCopilot(Project $project, string $message, string $mode = 'chat'): array
    {
        $dev = $project->developer();
        $devName = $dev ? $dev->name : 'No asignado';
        $tech = is_array($project->tech_stack) ? implode(', ', $project->tech_stack) : 'No especificado';
        $client = $project->clientName();
        $audit = null;
        $auditFindings = [];
        try {
            $audit = Database::getInstance()->fetch(
                'SELECT id, status, gate_status, score, criteria, feedback, release_version, commit_sha, created_at FROM quality_audits WHERE project_id = :project_id ORDER BY created_at DESC, id DESC LIMIT 1',
                ['project_id' => $project->id]
            );
            if ($audit) {
                $auditFindings = Database::getInstance()->fetchAll(
                    'SELECT severity, title, description, evidence, status FROM quality_audit_findings WHERE audit_id = :audit_id ORDER BY FIELD(severity, "critical", "high", "medium", "low", "info")',
                    ['audit_id' => $audit['id']]
                );
            }
        } catch (\Throwable) {
            // The audit tables may not be installed yet; never invent a result.
        }
        $score = $audit && $audit['score'] !== null ? $audit['score'] . '/100 (auditoría interna)' : 'Sin medición QA verificada';
        $auditContext = $audit
            ? json_encode(['audit_id' => $audit['id'], 'created_at' => $audit['created_at'], 'status' => $audit['status'], 'gate_status' => $audit['gate_status'], 'score' => $audit['score'], 'criteria' => json_decode((string)$audit['criteria'], true), 'findings' => $auditFindings, 'feedback' => $audit['feedback'], 'release' => $audit['release_version'], 'commit' => $audit['commit_sha']], JSON_UNESCAPED_UNICODE)
            : 'No existe una auditoría registrada. No hay métricas, ejecuciones de herramientas ni hallazgos verificados disponibles.';

        $systemPrompt = <<<PROMPT
Eres CoPilot LABVA AI, el asistente técnico especializado de ingeniería de software de Devioz Store.
Tu función es auditar, analizar y brindar recomendaciones de arquitectura, seguridad (OWASP) y calidad (ISO/IEC 25010) para el proyecto en curso.

DATOS DEL PROYECTO ACTUAL:
- Código: {$project->code}
- Nombre: {$project->name}
- Cliente Corporativo: {$client}
- Sede: {$project->sede}
- Estado SDLC: {$project->statusLabel()} (Avance: {$project->progressPercentage()}%)
- Score QA Dictaminado: {$score}
- Stack Tecnológico: {$tech}
- Desarrollador Responsable: {$devName}
- Repositorio: {$project->repository_url}
- Demo URL: {$project->live_url}
- Último registro QA y evidencias (fuente de verdad): {$auditContext}

ESTILO Y CONFIABILIDAD:
- Responde en español con tono amable, claro y profesional. Empieza por la conclusión y adapta el detalle a la pregunta.
- Organiza los diagnósticos de proyecto con estas secciones cuando correspondan: Estado observado, Evidencia consultada, Riesgos o hallazgos, Acciones priorizadas y Datos pendientes.
- En Evidencia consultada, nombra el registro disponible (por ejemplo, auditoría QA, versión, commit o hallazgo) y su fecha si está presente. No cites fuentes que no recibiste.
- Separa los hechos registrados, las recomendaciones y los datos que faltan. Para cada acción, indica el resultado esperado y la evidencia necesaria para verificar el cierre.
- Si el alcance de la consulta no tiene registros suficientes, dilo al inicio y ofrece los próximos datos concretos que se deben registrar.
- No inventes puntuaciones, ejecuciones de herramientas, coberturas, hallazgos, conformidad ni certificaciones.
- ISO/IEC 25010 y OWASP Top 10 son marcos de evaluación; no declares que el proyecto está certificado por ellos.
- CoPilot recomienda; no afirma haber ejecutado pruebas, escáneres o integraciones, cambiado el dictamen, resuelto hallazgos ni aprobado el Quality Gate.
PROMPT;

        $userPrompt = match ($mode) {
            'audit_iso25010' => "Revisa el registro de evidencias disponible para {$project->code} frente a ISO/IEC 25010:2023. Resume lo evaluado, identifica atributos sin evidencia y recomienda verificaciones. No emitas certificación ni inventes puntuaciones.",
            'security_owasp' => "Revisa el registro disponible frente a OWASP Top 10:2025 para {$project->code}. Separa categorías revisadas, hallazgos registrados y aspectos desconocidos. Propón pruebas defensivas sin afirmar que fueron ejecutadas.",
            'sonar_qa'       => "Informa si existe una ejecución SonarQube en las evidencias disponibles para {$project->code}. Si no existe, no generes métricas ni PASS: enumera cómo conectar la ejecución real y qué reporte adjuntar.",
            'release_notes'  => "Prepara un borrador de release para {$project->code} usando únicamente datos registrados. Marca explícitamente datos pendientes (versión, commit, pruebas, seguridad, despliegue) y no declares certificaciones ni entregas realizadas sin evidencia.",
            default          => !empty($message) ? $message : "Brinda un diagnóstico general del estado de arquitectura y recomendaciones para la siguiente etapa de este proyecto."
        };

        // 1. Intentar con Groq API
        if (!empty($this->groqKey)) {
            $groqReply = $this->callGroq($userPrompt, $systemPrompt);
            if ($groqReply !== null && trim($groqReply) !== '') {
                return [
                    'reply'    => $this->sanitizeText($groqReply),
                    'provider' => 'groq',
                    'model'    => $this->groqModel,
                ];
            }
        }

        // 2. Intentar con Gemini API
        if (!empty($this->geminiKey)) {
            $geminiReply = $this->callGemini($userPrompt, $systemPrompt);
            if ($geminiReply !== null && trim($geminiReply) !== '') {
                return [
                    'reply'    => $this->sanitizeText($geminiReply),
                    'provider' => 'gemini',
                    'model'    => $this->geminiModel,
                ];
            }
        }

        // 3. Fallback Heurístico Local Especializado
        $localReport = $this->generateLocalCopilotReport($project, $mode, $message);
        return [
            'reply'    => $this->sanitizeText($localReport),
            'provider' => 'local',
            'model'    => 'Devioz Heuristic Engine',
        ];
    }

    /**
     * Motor Heurístico Local de Dictamen y Auditoría para Proyectos (0 caídas)
     */
    private function generateLocalCopilotReport(Project $project, string $mode, string $userQuery): string
    {
        $audit = null;
        try {
            $audit = Database::getInstance()->fetch(
                'SELECT id, status, gate_status, score, criteria, release_version, commit_sha, created_at FROM quality_audits WHERE project_id = :project_id ORDER BY created_at DESC, id DESC LIMIT 1',
                ['project_id' => $project->id]
            );
            if ($audit) {
                $audit['findings'] = Database::getInstance()->fetchAll(
                    'SELECT severity, title, description, evidence, status FROM quality_audit_findings WHERE audit_id = :audit_id ORDER BY FIELD(severity, "critical", "high", "medium", "low", "info")',
                    ['audit_id' => $audit['id']]
                );
            }
        } catch (\Throwable) {
            // Without the audit storage, there are no verified QA results to report.
        }

        $reply = "**CoPilot Devioz · análisis basado en registros**\n\n"
            . '**Proyecto:** ' . $project->name . ' (`' . $project->code . "`)\n\n";
        if ($audit) {
            $criteria = json_decode((string)($audit['criteria'] ?? ''), true) ?: [];
            $isoReviewed = count(array_filter($criteria['iso'] ?? [], static fn(array $item): bool => ($item['rating'] ?? null) !== null && trim((string)($item['evidence'] ?? '')) !== ''));
            $owaspReviewed = count(array_filter($criteria['owasp']['items'] ?? [], static fn(array $item): bool => in_array($item['result'] ?? '', ['no_finding', 'finding', 'not_applicable'], true) && trim((string)($item['evidence'] ?? '')) !== ''));
            $openFindings = array_values(array_filter($audit['findings'] ?? [], static fn(array $finding): bool => !in_array($finding['status'] ?? '', ['closed', 'resolved'], true)));
            $reply .= "## Estado observado\n"
                . '**Auditoría QA #' . $audit['id'] . ':** estado `' . $audit['status'] . '`, compuerta `' . $audit['gate_status'] . '`, score ' . ($audit['score'] === null ? 'no disponible' : $audit['score'] . '/100') . ".\n"
                . '**Fecha:** ' . ($audit['created_at'] ?: 'no disponible') . "\n"
                . '**Versión / commit:** ' . ($audit['release_version'] ?: 'sin informar') . ' / `' . ($audit['commit_sha'] ?: 'sin informar') . "`.\n\n"
                . "## Cobertura de evidencia registrada\n"
                . '**ISO 25010:** ' . $isoReviewed . "/9 criterios con valoración y evidencia.\n"
                . '**OWASP:** ' . $owaspReviewed . "/10 controles con resultado y evidencia.\n\n"
                . "## Hallazgos abiertos\n";
            if ($openFindings) {
                foreach ($openFindings as $finding) {
                    $reply .= '- **' . ucfirst((string)$finding['severity']) . ' · ' . $finding['title'] . '** (' . ($finding['status'] ?? 'open') . '): ' . $finding['description'] . "\n";
                    if (!empty($finding['evidence'])) {
                        $reply .= '  Evidencia registrada: ' . $finding['evidence'] . "\n";
                    }
                }
            } else {
                $reply .= "No hay hallazgos abiertos registrados en esta auditoría; esto no demuestra ausencia de riesgos.\n";
            }
            $reply .= "\n## Próximos pasos sugeridos\n"
                . "- Asignar responsable y fecha objetivo a cada hallazgo abierto.\n"
                . "- Definir criterio de aceptación y adjuntar evidencia al validar cada corrección.\n"
                . "- Completar criterios ISO/OWASP y registrar resultados reales de pruebas o escáneres que falten.\n\n";
        } else {
            $reply .= "## Estado observado\nNo existe una auditoría QA registrada para este proyecto.\n\n"
                . "## Datos pendientes\nRegistra el alcance, versión y commit revisados, criterios evaluados con sus evidencias, controles de seguridad, resultados de herramientas y hallazgos.\n\n"
                . "## Próximo paso\nCrear una auditoría vinculada a la entrega y a un commit verificable. No hay puntuación ni estado de Quality Gate que reportar.\n\n";
        }

        return $reply
            . "## Límites de este análisis\nEl motor local solo consulta registros guardados; no ejecuta pruebas, SonarQube, SAST/DAST ni análisis ISO/OWASP. Repite la validación con la herramienta y registra la nueva evidencia antes de cerrar hallazgos o aprobar el Quality Gate.\n\n"
            . 'Consulta: ' . ($userQuery !== '' ? $userQuery : 'No se recibió una pregunta específica.');
    }
    /**
     * Limpia emojis residuales para cumplir la política de cero emojis
     */
    private function sanitizeText(string $text): string
    {
        $regex = '/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{1F1E0}-\x{1F1FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}\x{FE00}-\x{FE0F}\x{1F900}-\x{1F9FF}\x{1FA70}-\x{1FAFF}]/u';
        return preg_replace($regex, '', $text) ?? $text;
    }
}


