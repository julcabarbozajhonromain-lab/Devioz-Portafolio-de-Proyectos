<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\Uploader;
use App\Core\Database;
use App\Models\AuditLog;
use App\Models\Sede;
use App\Models\User;

/**
 * Devioz Store — Controlador de Perfil y Configuración de Cuenta
 * Permite la actualización de datos personales, modificación de contraseña y subida de avatar.
 */
class ProfileController extends BaseController
{
    public function index(): string
    {
        $user = $this->user();
        if (!$user) {
            redirect('/login');
        }

        $globalWallpaperPath = null;
        $customWallpapers = [];
        $wallpaperSettingsAvailable = true;
        $sedes = [];
        $sedesSettingsAvailable = true;
        $maxWallpaperUploadBytes = min(8 * 1024 * 1024, $this->phpUploadLimitBytes());
        try {
            $customWallpapers = AdminWallpaperController::gallery();
            foreach ($customWallpapers as $wp) {
                if (!empty($wp['is_default'])) {
                    $globalWallpaperPath = $wp['path'];
                    break;
                }
            }
        } catch (\Throwable) {
            $wallpaperSettingsAvailable = false;
        }
        if ($this->auth->isAdmin()) {
            try {
                $sedes = Database::getInstance()->fetchAll(
                    "SELECT s.*, (SELECT COUNT(*) FROM `users` u WHERE u.`sede` = s.`name`) AS users_count, (SELECT COUNT(*) FROM `projects` p WHERE p.`sede` = s.`name`) AS projects_count FROM `sedes` s ORDER BY s.`active` DESC, s.`name` ASC"
                );
            } catch (\Throwable) {
                $sedesSettingsAvailable = false;
            }
        }

        return $this->view('profile/index', [
            'title' => 'Configuración de Cuenta y Perfil — ' . app_name(),
            'user'  => $user,
            'globalWallpaperPath' => $globalWallpaperPath,
            'customWallpapers' => $customWallpapers,
            'wallpaperSettingsAvailable' => $wallpaperSettingsAvailable,
            'maxWallpaperUploadBytes' => $maxWallpaperUploadBytes,
            'sedes' => $sedes,
            'sedesSettingsAvailable' => $sedesSettingsAvailable,
        ]);
    }

    private function phpUploadLimitBytes(): int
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
        $limits = array_filter([$upload, $post > 0 ? max(1, $post - 262144) : 0]);
        return $limits ? min($limits) : 8 * 1024 * 1024;
    }

    public function update(): void
    {
        $user = $this->user();
        if (!$user) {
            redirect('/login');
        }

        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $sede = trim((string)($_POST['sede'] ?? ''));
        $headline = trim((string)($_POST['headline'] ?? ''));
        $bio = trim((string)($_POST['bio'] ?? ''));

        $validator = $this->validate($_POST, [
            'name'  => 'required|min:3',
            'email' => 'required|email',
            'sede'  => 'required',
        ]);

        if ($validator->fails()) {
            Session::flash('error', 'Por favor completa correctamente tu sede.');
            redirect('/profile');
        }

        // Validar unicidad del correo electrónico si cambió
        if ($email !== $user->email) {
            $existing = User::findBy('email', $email);
            if ($existing && (int)$existing->id !== (int)$user->id) {
                Session::flash('error', 'El correo electrónico ingresado ya está registrado por otra cuenta.');
                redirect('/profile');
            }
        }

        if (!Sede::isActiveName($sede)) {
            Session::flash('error', 'La sede académica seleccionada no es válida.');
            redirect('/profile');
        }

        $user->update([
            'name'  => $name,
            'email' => $email,
            'sede'  => $sede,
            'bio'   => $bio ?: null,
        ]);

        AuditLog::record('profile_updated', 'User', (int)$user->id, [
            'name'  => $name,
            'email' => $email,
            'sede'  => $sede,
        ]);

        Session::flash('success', 'Tu información personal ha sido actualizada correctamente.');
        redirect('/profile');
    }

    public function updatePassword(): void
    {
        $user = $this->user();
        if (!$user) {
            redirect('/login');
        }

        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $newPasswordConfirmation = (string)($_POST['new_password_confirmation'] ?? '');

        if (!password_verify($currentPassword, (string)$user->password)) {
            Session::flash('error', 'La contraseña actual ingresada es incorrecta.');
            redirect('/profile#seguridad');
        }

        if (strlen($newPassword) < 6) {
            Session::flash('error', 'La nueva contraseña debe contener al menos 6 caracteres.');
            redirect('/profile#seguridad');
        }

        if ($newPassword !== $newPasswordConfirmation) {
            Session::flash('error', 'La confirmación de la nueva contraseña no coincide.');
            redirect('/profile#seguridad');
        }

        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        $user->update([
            'password' => $hashed,
        ]);

        AuditLog::record('password_changed', 'User', (int)$user->id);
        Session::flash('success', '¡Tu contraseña ha sido modificada con éxito!');
        redirect('/profile#seguridad');
    }

    public function updateAvatar(): void
    {
        $user = $this->user();
        if (!$user) {
            redirect('/login');
        }

        if (empty($_FILES['avatar']['name'])) {
            Session::flash('error', 'Por favor selecciona una imagen para tu foto de perfil.');
            redirect('/profile');
        }

        try {
            $result = Uploader::upload($_FILES['avatar'], 'avatars', 5 * 1024 * 1024);

            // Eliminar imagen anterior si era un archivo subido en uploads/avatars/
            if (!empty($user->avatar) && str_starts_with($user->avatar, '/uploads/avatars/')) {
                $oldPath = DEVIOZ_PUBLIC . $user->avatar;
                if (file_exists($oldPath)) {
                    @unlink($oldPath);
                }
            }

            $user->update([
                'avatar' => $result['path'],
            ]);

            AuditLog::record('avatar_updated', 'User', (int)$user->id, ['avatar' => $result['path']]);
            Session::flash('success', '¡Foto de perfil actualizada exitosamente!');
        } catch (\Throwable $e) {
            Session::flash('error', 'Error al procesar la imagen: ' . $e->getMessage());
        }

        redirect('/profile');
    }

    public function removeAvatar(): void
    {
        $user = $this->user();
        if (!$user) {
            redirect('/login');
        }

        if (!empty($user->avatar) && str_starts_with($user->avatar, '/uploads/avatars/')) {
            $oldPath = DEVIOZ_PUBLIC . $user->avatar;
            if (file_exists($oldPath)) {
                @unlink($oldPath);
            }
        }

        $user->update([
            'avatar' => null,
        ]);

        AuditLog::record('avatar_removed', 'User', (int)$user->id);
        Session::flash('success', 'Se restableció el avatar dinámico vectorial predeterminado.');
        redirect('/profile');
    }
}
