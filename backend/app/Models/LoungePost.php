<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Devioz 24 — Modelo de Publicación en Dev Lounge (Muro de Comunidad de Consultoría)
 */
class LoungePost extends Model
{
    protected static string $table = 'lounge_posts';

    protected array $casts = [
        'likes_count' => 'int',
    ];

    public function user(): ?User
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Retorna los comentarios asociados a la publicación ordenados cronológicamente
     * @return LoungeComment[]
     */
    public function comments(): array
    {
        return LoungeComment::where('post_id', (int)$this->id, '=', 'created_at ASC');
    }

    /**
     * Retorna la cantidad de comentarios
     */
    public function commentsCount(): int
    {
        $db = self::getDb();
        $row = $db->fetch("SELECT COUNT(*) as c FROM `lounge_comments` WHERE `post_id` = :pid", ['pid' => (int)$this->id]);
        return (int)($row['c'] ?? 0);
    }

    /**
     * Retorna el conteo agrupado por tipo de reacción
     */
    public function reactionsSummary(): array
    {
        $db = self::getDb();
        $rows = $db->fetchAll(
            "SELECT `reaction_type`, COUNT(*) as count 
             FROM `lounge_reactions` 
             WHERE `post_id` = :pid 
             GROUP BY `reaction_type`",
            ['pid' => (int)$this->id]
        );

        $summary = [
            'like'   => 0,
            'rocket' => 0,
            'idea'   => 0,
            'fire'   => 0,
            'heart'  => 0,
        ];

        foreach ($rows as $row) {
            $type = $row['reaction_type'];
            if (isset($summary[$type])) {
                $summary[$type] = (int)$row['count'];
            }
        }

        return $summary;
    }

    /**
     * Retorna el número total de reacciones
     */
    public function totalReactions(): int
    {
        $db = self::getDb();
        $row = $db->fetch("SELECT COUNT(*) as c FROM `lounge_reactions` WHERE `post_id` = :pid", ['pid' => (int)$this->id]);
        $reactionsCount = (int)($row['c'] ?? 0);
        return max($reactionsCount, (int)$this->likes_count);
    }

    /**
     * Retorna la reacción del usuario activo si existe
     */
    public function userReaction(int $userId): ?string
    {
        if ($userId <= 0) return null;
        $db = self::getDb();
        $row = $db->fetch(
            "SELECT `reaction_type` FROM `lounge_reactions` WHERE `post_id` = :pid AND `user_id` = :uid LIMIT 1",
            ['pid' => (int)$this->id, 'uid' => $userId]
        );
        return $row ? (string)$row['reaction_type'] : null;
    }

    /**
     * Taxonomía centralizada de categorías de consultoría (colores, etiquetas e íconos consistentes)
     */
    public static function categoryCatalog(): array
    {
        return [
            'software_dev' => [
                'label'  => 'Ingeniería de software',
                'icon'   => 'fa-code',
                'color'  => '#059669',
                'bg'     => 'rgba(16, 185, 129, 0.12)',
                'border' => 'rgba(16, 185, 129, 0.30)',
            ],
            'cloud_devops' => [
                'label'  => 'Cloud y plataformas',
                'icon'   => 'fa-cloud',
                'color'  => '#0284c7',
                'bg'     => 'rgba(14, 165, 233, 0.12)',
                'border' => 'rgba(14, 165, 233, 0.30)',
            ],
            'data_analytics' => [
                'label'  => 'Datos e IA',
                'icon'   => 'fa-brain',
                'color'  => '#7c3aed',
                'bg'     => 'rgba(168, 85, 247, 0.12)',
                'border' => 'rgba(168, 85, 247, 0.30)',
            ],
            'servers_infra' => [
                'label'  => 'Infraestructura y seguridad',
                'icon'   => 'fa-shield-halved',
                'color'  => '#d97706',
                'bg'     => 'rgba(245, 158, 11, 0.13)',
                'border' => 'rgba(245, 158, 11, 0.32)',
            ],
            'idea' => [
                'label'  => 'Arquitectura y producto',
                'icon'   => 'fa-cubes',
                'color'  => '#4f46e5',
                'bg'     => 'rgba(99, 102, 241, 0.12)',
                'border' => 'rgba(99, 102, 241, 0.30)',
            ],
            'tip' => [
                'label'  => 'Buenas prácticas',
                'icon'   => 'fa-circle-check',
                'color'  => '#0d9488',
                'bg'     => 'rgba(20, 184, 166, 0.12)',
                'border' => 'rgba(20, 184, 166, 0.30)',
            ],
            'win' => [
                'label'  => 'Hitos y aprendizajes',
                'icon'   => 'fa-trophy',
                'color'  => '#ca8a04',
                'bg'     => 'rgba(234, 179, 8, 0.14)',
                'border' => 'rgba(234, 179, 8, 0.34)',
            ],
            'blocker' => [
                'label'  => 'Preguntas técnicas',
                'icon'   => 'fa-circle-question',
                'color'  => '#dc2626',
                'bg'     => 'rgba(239, 68, 68, 0.12)',
                'border' => 'rgba(239, 68, 68, 0.30)',
            ],
        ];
    }

    /**
     * Retorna la metadata visual (label, icon, color, bg, border) de la categoría del post
     */
    public function categoryMeta(): array
    {
        $catalog = self::categoryCatalog();
        return $catalog[$this->category] ?? [
            'label'  => 'Consultoría Devioz',
            'icon'   => 'fa-layer-group',
            'color'  => '#475569',
            'bg'     => 'rgba(100, 116, 139, 0.12)',
            'border' => 'rgba(100, 116, 139, 0.28)',
        ];
    }

    /**
     * Badge visual según categoría técnica de consultoría
     */
    public function categoryBadge(): string
    {
        $meta = $this->categoryMeta();
        $catKey = htmlspecialchars((string)($this->category ?? 'default'), ENT_QUOTES, 'UTF-8');
        $label = htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8');
        return sprintf(
            '<span class="badge techfeed-cat-badge techfeed-cat-%s" style="--cat-color: %s; --cat-bg: %s; --cat-border: %s;">%s</span>',
            $catKey,
            $meta['color'],
            $meta['bg'],
            $meta['border'],
            $label
        );
    }

    /**
     * Determina si la imagen del enlace es real y no un fallback genérico heredado
     */
    public function hasRealLinkImage(): bool
    {
        $img = trim((string)($this->link_image ?? ''));
        if ($img === '' || !filter_var($img, FILTER_VALIDATE_URL)) {
            return false;
        }
        $scheme = strtolower((string)parse_url($img, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }
        // Evitar imágenes genéricas heredadas de versiones anteriores
        $legacyFallbacks = [
            'photo-1526374965328-7f61d4dc18c5',
            'photo-1518770660439-4636190af475',
        ];
        foreach ($legacyFallbacks as $needle) {
            if (str_contains($img, $needle)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Retorna array de tags tecnológicos
     */
    public function tagsArray(): array
    {
        if (empty($this->tech_tags)) return [];
        $tags = explode(',', $this->tech_tags);
        return array_filter(array_map('trim', $tags));
    }

    /**
     * Determina si tiene vista previa de enlace activa
     */
    public function hasLinkPreview(): bool
    {
        return !empty($this->link_url);
    }

    /**
     * Extrae ID de YouTube si aplica
     */
    public function youTubeId(): ?string
    {
        if (empty($this->link_url)) return null;
        if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=|shorts\/))([\w-]{11})/', $this->link_url, $m)) {
            return $m[1];
        }
        return null;
    }
}
