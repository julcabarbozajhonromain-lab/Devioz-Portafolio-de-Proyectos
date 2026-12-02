<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Models\LoungeComment;
use App\Models\LoungePost;
use App\Models\LoungeReaction;
use App\Models\User;
use App\Services\TechnologyNewsService;

/**
 * Devioz 24 — Controlador de Dev Lounge (Comunidad de Consultoría Tecnológica)
 * Intercambio de arquitectura cloud, data pipelines, DevOps, snippets, links enriquecidos y debate técnico.
 */
class LoungeController extends BaseController
{
    /**
     * Muestra el muro de la comunidad con filtros de categorías de consultoría
     */
    public function index(): string
    {
        $category = $_GET['category'] ?? 'all';
        $validCategories = [
            'cloud_devops',
            'data_analytics',
            'servers_infra',
            'software_dev',
            'tip',
            'idea',
            'win',
            'blocker'
        ];

        // Periodo de visualización en el feed (7 días, 30 días, 90 días, 12 meses)
        $periodMap = [
            '7d'  => ['label' => '7 días', 'sql' => 'created_at >= NOW() - INTERVAL 7 DAY'],
            '30d' => ['label' => '30 días', 'sql' => 'created_at >= NOW() - INTERVAL 30 DAY'],
            '90d' => ['label' => '90 días', 'sql' => 'created_at >= NOW() - INTERVAL 90 DAY'],
            '12m' => ['label' => '12 meses', 'sql' => 'created_at >= NOW() - INTERVAL 12 MONTH'],
        ];
        $selectedPeriod = $_GET['period'] ?? '30d';
        if (!isset($periodMap[$selectedPeriod])) {
            $selectedPeriod = '30d';
        }
        $selectedPeriodLabel = $periodMap[$selectedPeriod]['label'];
        $periodSql = $periodMap[$selectedPeriod]['sql'];

        $whereConditions = [];
        $params = [];

        if (in_array($category, $validCategories, true)) {
            $whereConditions[] = "`category` = :cat";
            $params['cat'] = $category;
        } else {
            $category = 'all';
        }

        if ($periodSql) {
            $whereConditions[] = $periodSql;
        }

        $whereClause = !empty($whereConditions) ? implode(' AND ', $whereConditions) : '1=1';
        $posts = LoungePost::whereRaw($whereClause, $params, 'created_at DESC');

        // Fallback: si no hay publicaciones en ese rango estricto en entorno local, traer las más recientes
        if (empty($posts)) {
            if ($category !== 'all') {
                $posts = LoungePost::where('category', $category, '=', 'created_at DESC');
            } else {
                $posts = LoungePost::all('created_at DESC');
            }
        }

        // Estadísticas rápidas por categoría para los badges del feed
        $counts = [
            'all'            => LoungePost::count(),
            'cloud_devops'   => LoungePost::count("category = 'cloud_devops'"),
            'data_analytics' => LoungePost::count("category = 'data_analytics'"),
            'servers_infra'  => LoungePost::count("category = 'servers_infra'"),
            'software_dev'   => LoungePost::count("category = 'software_dev'"),
            'tip'            => LoungePost::count("category = 'tip'"),
            'idea'           => LoungePost::count("category = 'idea'"),
            'win'            => LoungePost::count("category = 'win'"),
            'blocker'        => LoungePost::count("category = 'blocker'"),
        ];

        $currentUserId = $this->auth->id() ?? 0;

        return $this->view('lounge/index', [
            'title'               => 'Dev Lounge — Comunidad de Consultoría Devioz',
            'posts'               => $posts,
            'currentCategory'     => $category,
            'currentPeriod'       => $selectedPeriod,
            'selectedPeriodLabel' => $selectedPeriodLabel,
            'counts'              => $counts,
            'currentUserId'       => $currentUserId,
            'technologyNews'      => (new TechnologyNewsService())->latest(10),
        ]);
    }

    /**
     * Guarda una nueva publicación en el Dev Lounge (con soporte para Enlaces, Tags y Snippets)
     */
    public function store(): never
    {
        $userId = $this->auth->id();
        if (!$userId) {
            Session::flash('error', 'Debes iniciar sesión para publicar en el Lounge.');
            redirect('/login');
        }

        $linkUrl = !empty($_POST['link_url']) ? trim($_POST['link_url']) : null;
        $validLink = $linkUrl && filter_var($linkUrl, FILTER_VALIDATE_URL)
            && in_array(strtolower((string)parse_url($linkUrl, PHP_URL_SCHEME)), ['http', 'https'], true);
        if ($linkUrl && !$validLink) {
            Session::flash('error', 'El enlace debe ser una URL válida con http o https.');
            redirect('/lounge');
        }
        $postInput = $_POST;
        if (empty(trim((string)($postInput['title'] ?? ''))) && $validLink) {
            $postInput['title'] = trim((string)($postInput['link_title'] ?? '')) ?: 'Recurso compartido';
        }
        $validator = $this->validate($postInput, [
            'title'        => 'required|min:4|max:255',
            'category'     => 'required',
            'content'      => $validLink ? 'max:10000' : 'required|min:10|max:10000',
            'code_snippet' => 'max:5000',
        ]);

        if ($validator->fails()) {
            redirect('/lounge');
        }

        $allowedCategories = ['cloud_devops', 'data_analytics', 'servers_infra', 'software_dev', 'tip', 'idea', 'win', 'blocker'];
        if (!in_array((string)($postInput['category'] ?? ''), $allowedCategories, true)) {
            Session::flash('error', 'Selecciona uno de los temas disponibles.');
            redirect('/lounge');
        }

        $linkTitle = !empty($_POST['link_title']) ? sanitize($_POST['link_title']) : null;
        $linkDesc = !empty($_POST['link_description']) ? sanitize($_POST['link_description']) : null;
        $linkImageRaw = !empty($_POST['link_image']) ? trim((string)$_POST['link_image']) : null;
        $linkImage = ($linkImageRaw && filter_var($linkImageRaw, FILTER_VALIDATE_URL)
            && in_array(strtolower((string)parse_url($linkImageRaw, PHP_URL_SCHEME)), ['http', 'https'], true))
            ? $linkImageRaw
            : null;
        $linkDomain = !empty($_POST['link_domain']) ? sanitize($_POST['link_domain']) : null;

        // Auto-enriquecer solo si el usuario no proporcionó metadatos manuales desde el formulario
        if ($linkUrl && filter_var($linkUrl, FILTER_VALIDATE_URL) && !$linkDomain) {
            $parsedMeta = $this->extractLinkMetadata($linkUrl);
            $linkTitle = $linkTitle ?: $parsedMeta['title'];
            $linkDesc = $linkDesc ?: $parsedMeta['description'];
            $linkImage = $linkImage ?: ($parsedMeta['image'] ?: null);
            $linkDomain = $linkDomain ?: $parsedMeta['domain'];
        }

        $postTitle = trim((string)($postInput['title'] ?? ''));
        if ($postTitle === 'Recurso compartido' && $linkTitle) {
            $postTitle = $linkTitle;
        }
        // El título visible de la publicación es editable por el usuario y también
        // identifica la tarjeta del enlace en el feed.
        if ($linkUrl && $postTitle !== '') {
            $linkTitle = sanitize($postTitle);
        }
        $postContent = trim((string)($_POST['content'] ?? ''));
        if ($postContent === '' && $validLink) {
            $postContent = $linkDesc ?: ('Recurso compartido desde ' . ($linkDomain ?: 'la web'));
        }

        LoungePost::create([
            'user_id'          => $userId,
            'category'         => sanitize($_POST['category']),
            'tech_tags'        => !empty($_POST['tech_tags']) ? sanitize($_POST['tech_tags']) : null,
            'title'            => sanitize($postTitle),
            'content'          => $postContent,
            'code_snippet'     => !empty($_POST['code_snippet']) ? trim($_POST['code_snippet']) : null,
            'link_url'         => $linkUrl,
            'link_title'       => $linkTitle,
            'link_description' => $linkDesc,
            'link_image'       => $linkImage,
            'link_domain'      => $linkDomain,
            'likes_count'      => 0,
        ]);

        Session::flash('success', '¡Tu publicación y enlace han sido compartidos con la comunidad!');
        redirect('/lounge');
    }

    /**
     * Endpoint API para vista previa en tiempo real de URLs compartidas (estilo WhatsApp / Redes Sociales)
     */
    public function previewLink(): never
    {
        $url = trim($_GET['url'] ?? '');
        if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            $this->json(['success' => false, 'message' => 'URL inválida o vacía.'], 400);
        }

        $meta = $this->extractLinkMetadata($url);
        $this->json(['success' => true, 'preview' => $meta]);
    }

    /**
     * Reacciones interactivas (Like, Rocket, Idea, Fire, Heart) con alternancia y conteo en tiempo real
     */
    public function react(int|string $id): never
    {
        $userId = $this->auth->id();
        if (!$userId) {
            $this->json(['success' => false, 'message' => 'Debes iniciar sesión para reaccionar.'], 401);
        }

        $post = LoungePost::find((int)$id);
        if (!$post) {
            $this->json(['success' => false, 'message' => 'Publicación no encontrada.'], 404);
        }

        // Obtener tipo de reacción solicitada
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $reactionType = $input['type'] ?? 'like';
        $validTypes = ['like', 'rocket', 'idea', 'fire', 'heart'];
        if (!in_array($reactionType, $validTypes, true)) {
            $reactionType = 'like';
        }

        $db = \App\Core\Database::getInstance();
        $existing = $db->fetch(
            "SELECT id, reaction_type FROM `lounge_reactions` WHERE `post_id` = :pid AND `user_id` = :uid LIMIT 1",
            ['pid' => (int)$post->id, 'uid' => $userId]
        );

        $currentUserReaction = null;

        if ($existing) {
            if ($existing['reaction_type'] === $reactionType) {
                // Alternar (toggle off) si presionó la misma reacción
                $db->query("DELETE FROM `lounge_reactions` WHERE `id` = :id", ['id' => $existing['id']]);
                $currentUserReaction = null;
            } else {
                // Cambiar a la nueva reacción
                $db->update('lounge_reactions', ['reaction_type' => $reactionType], '`id` = :id', ['id' => $existing['id']]);
                $currentUserReaction = $reactionType;
            }
        } else {
            // Nueva reacción
            $db->insert('lounge_reactions', [
                'post_id'       => (int)$post->id,
                'user_id'       => $userId,
                'reaction_type' => $reactionType,
            ]);
            $currentUserReaction = $reactionType;
        }

        // Obtener resumen actualizado
        $summary = $post->reactionsSummary();
        $total = $post->totalReactions();
        $post->update(['likes_count' => $total]);

        $this->json([
            'success'              => true,
            'summary'              => $summary,
            'total'                => $total,
            'current_user_reaction'=> $currentUserReaction,
        ]);
    }

    /**
     * Mantiene retrocompatibilidad con endpoint like
     */
    public function like(int|string $id): never
    {
        $this->react($id);
    }

    /**
     * Guarda un comentario en el hilo de la publicación (soporta AJAX o Form Submit)
     */
    public function storeComment(int|string $id): never
    {
        $userId = $this->auth->id();
        if (!$userId) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => 'Debes iniciar sesión para comentar.'], 401);
            }
            redirect('/login');
        }

        $post = LoungePost::find((int)$id);
        if (!$post) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => 'Publicación no encontrada.'], 404);
            }
            redirect('/lounge');
        }

        $content = trim($_POST['content'] ?? '');
        if (mb_strlen($content) < 2) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => 'El comentario es muy corto.'], 422);
            }
            Session::flash('error', 'El comentario no puede estar vacío.');
            redirect("/lounge#post-{$post->id}");
        }

        $comment = LoungeComment::create([
            'post_id' => (int)$post->id,
            'user_id' => $userId,
            'content' => sanitize($content),
        ]);

        $user = $comment ? $comment->user() : null;

        if ($this->isAjax()) {
            $this->json([
                'success'        => true,
                'comments_count' => $post->commentsCount(),
                'comment'        => [
                    'id'          => $comment->id,
                    'user_name'   => $user ? $user->name : 'Usuario',
                    'user_avatar' => $user ? $user->avatarUrl() : '',
                    'user_role'   => $user && $user->isAdmin() ? 'Administrador' : 'Desarrollador',
                    'user_sede'   => $user ? ($user->sede ?: '') : '',
                    'content'     => e($comment->content),
                    'created_at'  => 'Ahora mismo',
                ]
            ]);
        }

        Session::flash('success', 'Comentario agregado al debate técnico.');
        redirect("/lounge#post-{$post->id}");
    }

    /**
     * Helper para extraer metadatos OpenGraph de enlaces (resiliente y sin imágenes genéricas de baja calidad)
     */
    private function extractLinkMetadata(string $url): array
    {
        $parsed = parse_url($url);
        $host = strtolower($parsed['host'] ?? '');
        $domain = preg_replace('/^www\./', '', $host);

        $result = [
            'url'               => $url,
            'domain'            => $domain ?: 'web',
            'title'             => '',
            'description'       => '',
            'image'             => '',
            'is_youtube'        => false,
            'youtube_id'        => null,
            'fetch_failed'      => false,
            'metadata_complete' => false,
        ];

        // Protección básica SSRF para hosts internos
        if (
            in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)
            || preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $host)
        ) {
            $result['fetch_failed'] = true;
            return $result;
        }

        // 1. Detección de YouTube
        if (str_contains($host, 'youtube.com') || str_contains($host, 'youtu.be')) {
            if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=|shorts\/))([\w-]{11})/', $url, $m)) {
                $ytId = $m[1];
                $result['is_youtube'] = true;
                $result['youtube_id'] = $ytId;
                $result['domain'] = 'YouTube';
                $result['title'] = 'Video Técnico en YouTube';
                $result['description'] = 'Demostración de software o tutorial de arquitectura en video.';
                $result['image'] = "https://img.youtube.com/vi/{$ytId}/hqdefault.jpg";
                $result['metadata_complete'] = true;
                return $result;
            }
        }

        // 2. Detección de GitHub
        if (str_contains($host, 'github.com')) {
            $path = trim($parsed['path'] ?? '', '/');
            $parts = explode('/', $path);
            if (count($parts) >= 2) {
                $repo = "{$parts[0]}/{$parts[1]}";
                $result['domain'] = 'GitHub';
                $result['title'] = "GitHub: {$repo}";
                $result['description'] = "Repositorio oficial de código abierto y arquitectura de software.";
                $result['image'] = "https://opengraph.githubassets.com/1/{$repo}";
                $result['metadata_complete'] = true;
                return $result;
            }
        }

        // 3. Páginas web generales (cURL prioritario con fallback a file_get_contents)
        $html = '';
        try {
            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_MAXREDIRS      => 3,
                    CURLOPT_CONNECTTIMEOUT => 2,
                    CURLOPT_TIMEOUT        => 3,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                    CURLOPT_HTTPHEADER     => ['Accept: text/html,application/xhtml+xml;q=0.9,*/*;q=0.8'],
                    CURLOPT_RANGE          => '0-81920',
                ]);
                $responseBody = curl_exec($ch);
                $statusCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                curl_close($ch);
                if (is_string($responseBody) && $responseBody !== '' && ($statusCode === 0 || ($statusCode >= 200 && $statusCode < 400))) {
                    $html = $responseBody;
                }
            } else {
                $context = stream_context_create([
                    'http' => [
                        'timeout'         => 2.5,
                        'user_agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                        'follow_location' => 1,
                        'max_redirects'   => 2,
                    ]
                ]);
                $fetched = @file_get_contents($url, false, $context, 0, 65000);
                if (is_string($fetched)) {
                    $html = $fetched;
                }
            }

            if ($html !== '') {
                $metaValues = [];
                if (preg_match_all('/<meta\b[^>]*>/i', $html, $metaTags)) {
                    foreach ($metaTags[0] as $metaTag) {
                        preg_match_all('/([\w:-]+)\s*=\s*(["\'])(.*?)\2/is', $metaTag, $attributes, PREG_SET_ORDER);
                        $values = [];
                        foreach ($attributes as $attribute) {
                            $values[strtolower($attribute[1])] = html_entity_decode($attribute[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        }
                        $key = strtolower($values['property'] ?? $values['name'] ?? '');
                        if ($key !== '' && !empty($values['content'])) {
                            $metaValues[$key] = $values['content'];
                        }
                    }
                }
                $result['title'] = trim($metaValues['og:title'] ?? $metaValues['twitter:title'] ?? '');
                $result['description'] = trim($metaValues['og:description'] ?? $metaValues['description'] ?? $metaValues['twitter:description'] ?? '');
                $siteName = trim($metaValues['og:site_name'] ?? '');
                if ($siteName !== '' && mb_strlen($siteName) <= 60) {
                    $result['domain'] = $siteName;
                }
                $image = trim($metaValues['og:image'] ?? $metaValues['og:image:secure_url'] ?? $metaValues['twitter:image'] ?? '');
                if ($image !== '') {
                    if (str_starts_with($image, '//')) {
                        $image = (string)($parsed['scheme'] ?? 'https') . ':' . $image;
                    } elseif (!preg_match('/^https?:\/\//i', $image)) {
                        $origin = ($parsed['scheme'] ?? 'https') . '://' . ($parsed['host'] ?? '');
                        if (str_starts_with($image, '/')) {
                            $image = $origin . $image;
                        } else {
                            $directory = isset($parsed['path']) ? rtrim(dirname($parsed['path']), '/') : '';
                            $image = $origin . ($directory !== '' ? $directory . '/' : '/') . $image;
                        }
                    }
                    if (filter_var($image, FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($image, PHP_URL_SCHEME)), ['https', 'http'], true)) {
                        $result['image'] = $image;
                    }
                }
                if ($result['title'] === '' && preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $titleMatch)) {
                    $result['title'] = html_entity_decode(trim(strip_tags($titleMatch[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                }
            } else {
                $result['fetch_failed'] = true;
            }
        } catch (\Throwable $e) {
            $result['fetch_failed'] = true;
        }

        // Indicar si obtuvimos metadatos completos (título real y descripción)
        $hasExtractedTitle = $result['title'] !== '';
        $hasExtractedDesc = $result['description'] !== '';
        $result['metadata_complete'] = !$result['fetch_failed'] && $hasExtractedTitle && $hasExtractedDesc;

        // Si el sitio bloqueó el scraping, sugerir título desde el slug sin inventar imagen genérica
        if (!$hasExtractedTitle) {
            $segments = array_values(array_filter(explode('/', trim((string)($parsed['path'] ?? ''), '/'))));
            $slug = (string)end($segments);
            $slug = preg_replace('/\.[a-z0-9]{1,8}$/i', '', $slug) ?? $slug;
            $slug = rawurldecode($slug);
            $slug = preg_replace('/[-_]+/', ' ', $slug) ?? $slug;
            $slug = trim(preg_replace('/\s+/', ' ', $slug) ?? $slug);
            if ($slug !== '' && mb_strlen($slug) >= 4) {
                $result['title'] = mb_convert_case($slug, MB_CASE_TITLE, 'UTF-8');
            }
        }

        return $result;
    }

    private function isAjax(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}
