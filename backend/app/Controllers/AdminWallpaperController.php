<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;
use App\Core\Uploader;
use Throwable;

final class AdminWallpaperController extends BaseController
{
    private const SETTING_KEY = 'global_wallpaper';
    private const GALLERY_KEY = 'custom_wallpapers';
    private const MAX_WALLPAPER_BYTES = 8388608;
    private const MAX_GALLERY_ITEMS = 12;

    /**
     * Retorna la galería completa de fondos personalizados con URLs resueltas mediante asset().
     * Compatible con instalaciones en subcarpetas (XAMPP) y con el antiguo registro único global_wallpaper.
     *
     * @return array<int, array{id:string,key:string,path:string,url:string,name:string,is_default:bool}>
     */
    public static function gallery(): array
    {
        try {
            $db = Database::getInstance();
            $rows = $db->fetchAll(
                "SELECT `setting_key`, `value` FROM `system_settings` WHERE `setting_key` IN ('global_wallpaper', 'custom_wallpapers')"
            );
        } catch (Throwable) {
            return [];
        }

        $settings = [];
        foreach ($rows as $row) {
            $settings[(string)$row['setting_key']] = (string)($row['value'] ?? '');
        }

        $activePath = trim($settings[self::SETTING_KEY] ?? '');
        $decoded = [];
        if (!empty($settings[self::GALLERY_KEY])) {
            $parsed = json_decode($settings[self::GALLERY_KEY], true);
            if (is_array($parsed)) {
                $decoded = $parsed;
            }
        }

        // Migrar automáticamente el fondo único previo si aún no está en la lista
        if ($activePath !== '' && self::isValidWallpaperPath($activePath)) {
            $existsInList = false;
            foreach ($decoded as $item) {
                if (($item['path'] ?? '') === $activePath) {
                    $existsInList = true;
                    break;
                }
            }
            if (!$existsInList) {
                array_unshift($decoded, [
                    'id'   => 'wp_' . substr(md5($activePath), 0, 10),
                    'path' => $activePath,
                    'name' => 'Fondo del sistema',
                ]);
            }
        }

        $gallery = [];
        $seenPaths = [];
        foreach ($decoded as $item) {
            $path = trim((string)($item['path'] ?? ''));
            if ($path === '' || isset($seenPaths[$path]) || !self::isValidWallpaperPath($path)) {
                continue;
            }
            $seenPaths[$path] = true;
            $id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($item['id'] ?? '')) ?: ('wp_' . substr(md5($path), 0, 10));
            $name = trim((string)($item['name'] ?? 'Fondo personalizado')) ?: 'Fondo personalizado';
            $gallery[] = [
                'id'         => $id,
                'key'        => 'custom-' . $id,
                'path'       => $path,
                'url'        => asset(ltrim($path, '/')),
                'name'       => $name,
                'is_default' => $path === $activePath,
            ];
        }

        return $gallery;
    }

    /** Keep the old URL working while the feature lives under Configuration. */
    public function index(): never
    {
        redirect('/profile#seccion-tema');
    }

    public function store(): never
    {
        if (!$this->auth->isAdmin()) {
            echo \App\Core\View::renderError(403, 'Solo los administradores pueden cargar fondos del sistema.');
            exit;
        }

        $db = Database::getInstance();
        try {
            $db->fetch('SELECT `value` FROM `system_settings` WHERE `setting_key` = :setting LIMIT 1', ['setting' => self::SETTING_KEY]);
        } catch (Throwable) {
            Session::flash('error', 'No se pudo guardar el fondo. Aplica primero la migración 2026_11_26_system_settings_wallpaper.sql.');
            redirect('/profile#seccion-tema');
        }

        $file = $_FILES['wallpaper'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
            $message = match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'La imagen supera el límite de carga configurado en PHP. Reduce su tamaño e inténtalo otra vez.',
                UPLOAD_ERR_PARTIAL => 'La carga se interrumpió. Vuelve a seleccionar la imagen.',
                UPLOAD_ERR_NO_FILE => 'Selecciona una imagen con el botón +.',
                default => 'No se pudo recibir la imagen. Revisa el límite de carga del servidor.',
            };
            Session::flash('error', $message);
            redirect('/profile#seccion-tema');
        }

        $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']);
        $valid = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        if (!isset($valid[$extension]) || $valid[$extension] !== $mime || @getimagesize((string)$file['tmp_name']) === false) {
            Session::flash('error', 'El archivo no es una imagen JPG, PNG o WEBP válida.');
            redirect('/profile#seccion-tema');
        }

        $existingGallery = self::gallery();
        if (count($existingGallery) >= self::MAX_GALLERY_ITEMS) {
            Session::flash('error', 'Has alcanzado el máximo de ' . self::MAX_GALLERY_ITEMS . ' fondos personalizados. Elimina uno para añadir otro.');
            redirect('/profile#seccion-tema');
        }

        $maxBytes = $this->effectiveMaxUploadBytes();
        if ((int)($file['size'] ?? 0) <= 0 || (int)($file['size'] ?? 0) > $maxBytes) {
            Session::flash('error', 'La imagen supera el tamaño máximo permitido (' . human_size($maxBytes) . ').');
            redirect('/profile#seccion-tema');
        }
        $uploadedPath = null;
        try {
            $uploaded = Uploader::upload($file, 'wallpapers', $maxBytes);
            $uploadedPath = $uploaded['path'];
            $cleanName = trim((string)pathinfo((string)$file['name'], PATHINFO_FILENAME));
            $cleanName = preg_replace('/[-_]+/', ' ', $cleanName) ?? $cleanName;
            $cleanName = mb_substr($cleanName !== '' ? $cleanName : 'Fondo personalizado', 0, 48, 'UTF-8');

            $newId = 'wp_' . bin2hex(random_bytes(5));
            $galleryPayload = array_map(static fn (array $item): array => [
                'id'   => $item['id'],
                'path' => $item['path'],
                'name' => $item['name'],
            ], $existingGallery);

            array_unshift($galleryPayload, [
                'id'   => $newId,
                'path' => $uploadedPath,
                'name' => $cleanName,
            ]);

            $this->upsertSetting($db, self::GALLERY_KEY, json_encode($galleryPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]');
            $this->upsertSetting($db, self::SETTING_KEY, $uploadedPath);

            Session::flash('success', 'Fondo agregado y activado en tu galería de Tema Visual.');
        } catch (Throwable $exception) {
            $this->deleteWallpaperFile($uploadedPath);
            Session::flash('error', $exception->getMessage() ?: 'No se pudo guardar el fondo.');
        }

        redirect('/profile#seccion-tema');
    }

    /**
     * Elimina un fondo personalizado específico de la galería sin borrar los demás.
     */
    public function delete(): never
    {
        if (!$this->auth->isAdmin()) {
            echo \App\Core\View::renderError(403, 'Solo los administradores pueden eliminar fondos del sistema.');
            exit;
        }

        $db = Database::getInstance();
        $targetId = trim((string)($_POST['wallpaper_id'] ?? ''));
        if ($targetId === '') {
            Session::flash('error', 'No se especificó el fondo a eliminar.');
            redirect('/profile#seccion-tema');
        }

        try {
            $existingGallery = self::gallery();
            $removedPath = null;
            $remaining = [];

            foreach ($existingGallery as $item) {
                if ($item['id'] === $targetId) {
                    $removedPath = $item['path'];
                    continue;
                }
                $remaining[] = [
                    'id'   => $item['id'],
                    'path' => $item['path'],
                    'name' => $item['name'],
                ];
            }

            if ($removedPath === null) {
                Session::flash('error', 'El fondo seleccionado ya no existe.');
                redirect('/profile#seccion-tema');
            }

            $this->upsertSetting($db, self::GALLERY_KEY, json_encode($remaining, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]');

            $active = $db->fetch('SELECT `value` FROM `system_settings` WHERE `setting_key` = :setting LIMIT 1', ['setting' => self::SETTING_KEY]);
            if (($active['value'] ?? '') === $removedPath) {
                if (!empty($remaining)) {
                    $this->upsertSetting($db, self::SETTING_KEY, $remaining[0]['path']);
                } else {
                    $db->query('DELETE FROM `system_settings` WHERE `setting_key` = :setting', ['setting' => self::SETTING_KEY]);
                }
            }

            $this->deleteWallpaperFile($removedPath);
            Session::flash('success', 'Fondo personalizado eliminado de la galería.');
        } catch (Throwable) {
            Session::flash('error', 'No se pudo eliminar el fondo seleccionado.');
        }

        redirect('/profile#seccion-tema');
    }

    public function reset(): never
    {
        if (!$this->auth->isAdmin()) {
            echo \App\Core\View::renderError(403, 'Solo los administradores pueden restablecer fondos del sistema.');
            exit;
        }

        $db = Database::getInstance();
        try {
            $existingGallery = self::gallery();
            $db->query("DELETE FROM `system_settings` WHERE `setting_key` IN ('global_wallpaper', 'custom_wallpapers')");
            foreach ($existingGallery as $item) {
                $this->deleteWallpaperFile($item['path']);
            }
            Session::flash('success', 'Se quitaron los fondos personalizados. Ya puedes usar los temas predeterminados.');
        } catch (Throwable) {
            Session::flash('error', 'No se pudo restablecer el fondo. Verifica la migración de configuración del sistema.');
        }
        redirect('/profile#seccion-tema');
    }

    private function upsertSetting(Database $db, string $key, string $value): void
    {
        $db->query(
            'INSERT INTO `system_settings` (`setting_key`, `value`, `updated_by`) VALUES (:setting, :value, :user_id)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `updated_by` = VALUES(`updated_by`), `updated_at` = CURRENT_TIMESTAMP',
            ['setting' => $key, 'value' => $value, 'user_id' => $this->auth->id()]
        );
    }

    private static function isValidWallpaperPath(string $path): bool
    {
        return str_starts_with($path, '/uploads/wallpapers/')
            && (bool)preg_match('/\.(?:jpg|jpeg|png|webp)$/i', $path);
    }

    private function effectiveMaxUploadBytes(): int
    {
        $toBytes = static function (string $value): int {
            $value = trim($value);
            if ($value === '') return 0;
            $unit = strtolower(substr($value, -1));
            $number = (float)$value;
            return (int)($number * match ($unit) { 'g' => 1024 ** 3, 'm' => 1024 ** 2, 'k' => 1024, default => 1 });
        };
        $upload = $toBytes((string)ini_get('upload_max_filesize'));
        $post = $toBytes((string)ini_get('post_max_size'));
        $limits = [self::MAX_WALLPAPER_BYTES];
        if ($upload > 0) $limits[] = $upload;
        if ($post > 0) $limits[] = max(1, $post - 262144);
        return min($limits);
    }

    private function deleteWallpaperFile(?string $path): void
    {
        if (!$path || !str_starts_with($path, '/uploads/wallpapers/')) return;
        $root = realpath(DEVIOZ_PUBLIC . '/uploads/wallpapers');
        $file = realpath(DEVIOZ_PUBLIC . $path);
        if ($root !== false && $file !== false && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && is_file($file)) {
            @unlink($file);
        }
    }
}
