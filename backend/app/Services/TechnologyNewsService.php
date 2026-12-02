<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;

/** Publica titulares tecnológicos recientes desde un feed RSS compartido y cacheado. */
final class TechnologyNewsService
{
    private const FEED_URL = 'https://news.google.com/rss/search?q=tecnolog%C3%ADa+software+IA+seguridad+cloud&hl=es-419&gl=PE&ceid=PE:es-419';
    private const CACHE_KEY = 'lounge_technology_news_v4';
    private const STALE_KEY = 'lounge_technology_news_stale_v4';

    /** @return array<int, array{title:string,url:string,source:string,published_at:string,summary:string,topic:string}> */
    public function latest(int $limit = 10): array
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached)) {
            return array_slice($cached, 0, $limit);
        }

        $news = $this->fetchFeed();
        if ($news) {
            Cache::set(self::CACHE_KEY, $news, 1200);
            Cache::set(self::STALE_KEY, $news, 604800);
            return array_slice($news, 0, $limit);
        }

        $stale = Cache::get(self::STALE_KEY, []);
        return is_array($stale) ? array_slice($stale, 0, $limit) : [];
    }

    /** @return array<int, array{title:string,url:string,source:string,published_at:string,summary:string,image:string,visual_label:string}> */
    private function fetchFeed(): array
    {
        if (!function_exists('curl_init') || !function_exists('simplexml_load_string')) {
            return [];
        }

        $curl = curl_init(self::FEED_URL);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_MAXREDIRS => 0,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'Devioz-Lounge/1.0 (+technology community)',
            CURLOPT_HTTPHEADER => ['Accept: application/rss+xml, application/xml, text/xml'],
        ]);
        $body = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        if (!is_string($body) || $body === '' || $status < 200 || $status >= 300) {
            return [];
        }

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$xml || !isset($xml->channel->item)) {
            return [];
        }

        $items = [];
        foreach ($xml->channel->item as $item) {
            $title = $this->clean((string)$item->title, 180);
            $url = trim((string)$item->link);
            if ($title === '' || !filter_var($url, FILTER_VALIDATE_URL) || strtolower((string)parse_url($url, PHP_URL_SCHEME)) !== 'https') {
                continue;
            }
            $source = $this->clean((string)($item->source ?? ''), 80);
            // Quitar sufijo redundante " - Fuente" que Google News suele añadir al final del titular
            if ($source !== '' && str_ends_with($title, ' - ' . $source)) {
                $title = trim(substr($title, 0, -strlen(' - ' . $source)));
            }
            $description = $this->clean(strip_tags((string)$item->description), 260);
            $items[] = [
                'title'        => $title,
                'url'          => $url,
                'source'       => $source !== '' ? $source : 'Tech News',
                'published_at' => trim((string)$item->pubDate),
                'summary'      => $description,
                'topic'        => $this->topicLabel($title . ' ' . $description),
            ];
            if (count($items) >= 10) {
                break;
            }
        }
        return $items;
    }

    /** Recupera la portada og:image de la publicación original en paralelo. */
    private function hydratePublisherCovers(array $items): array
    {
        if (!$items || !function_exists('curl_multi_init')) return $items;
        $multi = curl_multi_init();
        $handles = [];
        $bodies = [];
        foreach ($items as $index => $story) {
            if (($story['visual_label'] ?? '') === 'Imagen del medio') continue;
            $handle = curl_init($story['url']);
            $bodies[$index] = '';
            curl_setopt_array($handle, [
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 4,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; DeviozNewsPreview/1.0)',
                CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml'],
                CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$bodies, $index): int {
                    $remaining = 100000 - strlen($bodies[$index]);
                    if ($remaining <= 0) return 0;
                    $part = substr($chunk, 0, $remaining);
                    $bodies[$index] .= $part;
                    return strlen($part);
                },
            ]);
            $handles[$index] = $handle;
            curl_multi_add_handle($multi, $handle);
        }

        if ($handles) {
            do {
                do {
                    $status = curl_multi_exec($multi, $running);
                } while ($status === CURLM_CALL_MULTI_PERFORM);
                if ($status !== CURLM_OK || !$running) break;
                curl_multi_select($multi, 0.25);
            } while ($running);
        }
        foreach ($handles as $index => $handle) {
            $effectiveUrl = (string)curl_getinfo($handle, CURLINFO_EFFECTIVE_URL);
            $cover = $this->extractCover($bodies[$index] ?? '', $effectiveUrl);
            if ($cover !== '') {
                $items[$index]['image'] = $cover;
                $items[$index]['visual_label'] = 'Portada original';
            }
            curl_multi_remove_handle($multi, $handle);
            curl_close($handle);
        }
        curl_multi_close($multi);
        return $items;
    }

    private function extractCover(string $html, string $pageUrl): string
    {
        if ($html === '') return '';
        $image = '';
        if (preg_match_all('/<meta\b[^>]*>/i', $html, $tags)) {
            foreach ($tags[0] as $tag) {
                preg_match_all('/([\w:-]+)\s*=\s*(["\'])(.*?)\2/is', $tag, $attributes, PREG_SET_ORDER);
                $values = [];
                foreach ($attributes as $attribute) $values[strtolower($attribute[1])] = html_entity_decode($attribute[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $key = strtolower($values['property'] ?? $values['name'] ?? '');
                if (in_array($key, ['og:image', 'og:image:secure_url', 'twitter:image', 'twitter:image:src'], true) && !empty($values['content'])) {
                    $image = trim($values['content']);
                    break;
                }
            }
        }
        if ($image === '') return '';
        if (str_starts_with($image, '//')) $image = 'https:' . $image;
        elseif (!preg_match('/^https?:\/\//i', $image)) {
            $page = parse_url($pageUrl);
            $origin = ($page['scheme'] ?? 'https') . '://' . ($page['host'] ?? '');
            if (str_starts_with($image, '/')) $image = $origin . $image;
            else $image = $origin . (isset($page['path']) ? rtrim(dirname($page['path']), '/') . '/' : '/') . $image;
        }
        return filter_var($image, FILTER_VALIDATE_URL) && strtolower((string)parse_url($image, PHP_URL_SCHEME)) === 'https' ? $image : '';
    }

    private function feedImage(\SimpleXMLElement $item): string
    {
        $media = $item->children('media', true);
        $candidates = [
            (string)($media->content['url'] ?? ''),
            (string)($media->thumbnail['url'] ?? ''),
            (string)($item->enclosure['url'] ?? ''),
        ];
        $description = (string)$item->description;
        if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $description, $match)) {
            array_unshift($candidates, html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        foreach ($candidates as $candidate) {
            if (filter_var($candidate, FILTER_VALIDATE_URL) && strtolower((string)parse_url($candidate, PHP_URL_SCHEME)) === 'https') {
                return $candidate;
            }
        }
        return '';
    }

    private function topicImage(string $text): string
    {
        $topics = [
            'security' => ['seguridad', 'ciberseguridad', 'hack', 'vulnerab', 'privacidad'],
            'data' => ['datos', 'data', 'inteligencia artificial', ' ia ', 'machine learning', 'modelo'],
            'cloud' => ['cloud', 'nube', 'aws', 'azure', 'google cloud', 'infraestructura'],
            'design' => ['diseño', 'producto', 'experiencia', 'ux', 'interfaz'],
        ];
        $normalized = ' ' . strtolower($text) . ' ';
        $images = [
            'security' => 'https://images.unsplash.com/photo-1510511459019-5dda7724fd87?auto=format&fit=crop&w=1000&q=82',
            'data' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=1000&q=82',
            'cloud' => 'https://images.unsplash.com/photo-1451187580459-43490279c0fa?auto=format&fit=crop&w=1000&q=82',
            'design' => 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=1000&q=82',
            'software' => 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=1000&q=82',
        ];
        foreach ($topics as $topic => $words) {
            foreach ($words as $word) {
                if (str_contains($normalized, $word)) {
                    return $images[$topic];
                }
            }
        }
        return $images['software'];
    }

    private function topicLabel(string $text): string
    {
        $normalized = strtolower($text);
        if (preg_match('/seguridad|ciber|hack|vulnerab|privacidad|malware/', $normalized)) return 'Seguridad';
        if (preg_match('/datos|data|inteligencia artificial|machine learning|modelo|anal[ií]tica/', $normalized)) return 'Datos e IA';
        if (preg_match('/cloud|nube|aws|azure|kubernetes|docker|devops|infraestructura/', $normalized)) return 'Cloud';
        if (preg_match('/diseño|producto|experiencia|ux|interfaz/', $normalized)) return 'Producto';
        return 'Software';
    }

    private function clean(string $value, int $maxLength): string
    {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $maxLength, 'UTF-8');
        }
        return substr($value, 0, $maxLength);
    }
}
