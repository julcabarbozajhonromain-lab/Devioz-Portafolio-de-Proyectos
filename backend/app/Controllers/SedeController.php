<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;
use App\Models\Sede;

/** Administración CRUD del catálogo de sedes. */
final class SedeController extends BaseController
{
    public function index(): string
    {
        $this->ensureAdmin();
        $sedes = Database::getInstance()->fetchAll(
            "SELECT s.*,
                    (SELECT COUNT(*) FROM `users` u WHERE u.`sede` = s.`name`) AS users_count,
                    (SELECT COUNT(*) FROM `projects` p WHERE p.`sede` = s.`name`) AS projects_count
             FROM `sedes` s ORDER BY s.`active` DESC, s.`name` ASC"
        );

        return $this->view('admin/sedes', [
            'title' => 'Administrar sedes — Devioz',
            'sedes' => $sedes,
        ]);
    }

    public function store(): never
    {
        $this->ensureAdmin();
        $name = $this->validatedName();
        if (Sede::findBy('name', $name)) {
            Session::flash('error', 'Ya existe una sede con ese nombre.');
            redirect('/admin/sedes');
        }

        Sede::create(['name' => $name, 'active' => 1]);
        Session::flash('success', 'La sede se agregó correctamente.');
        redirect('/admin/sedes');
    }

    public function update(string $id): never
    {
        $this->ensureAdmin();
        $sede = Sede::find((int)$id);
        if (!$sede) {
            Session::flash('error', 'No encontramos la sede que intentas editar.');
            redirect('/admin/sedes');
        }

        $name = $this->validatedName();
        $duplicate = Sede::findBy('name', $name);
        if ($duplicate && (int)$duplicate->id !== (int)$sede->id) {
            Session::flash('error', 'Ya existe otra sede con ese nombre.');
            redirect('/admin/sedes');
        }

        Database::getInstance()->beginTransaction();
        try {
            Database::getInstance()->query('UPDATE `users` SET `sede` = :new_name WHERE `sede` = :old_name', ['new_name' => $name, 'old_name' => $sede->name]);
            Database::getInstance()->query('UPDATE `projects` SET `sede` = :new_name WHERE `sede` = :old_name', ['new_name' => $name, 'old_name' => $sede->name]);
            $sede->update(['name' => $name]);
            Database::getInstance()->commit();
            Session::flash('success', 'La sede se actualizó y sus asignaciones conservaron el nuevo nombre.');
        } catch (\Throwable $exception) {
            Database::getInstance()->rollBack();
            Session::flash('error', 'No se pudo actualizar la sede. Inténtalo nuevamente.');
        }
        redirect('/admin/sedes');
    }

    public function destroy(string $id): never
    {
        $this->ensureAdmin();
        $sede = Sede::find((int)$id);
        if (!$sede) {
            Session::flash('error', 'No encontramos la sede que intentas eliminar.');
            redirect('/admin/sedes');
        }

        $db = Database::getInstance();
        $users = (int)$db->fetchColumn('SELECT COUNT(*) FROM `users` WHERE `sede` = :name', ['name' => $sede->name]);
        $projects = (int)$db->fetchColumn('SELECT COUNT(*) FROM `projects` WHERE `sede` = :name', ['name' => $sede->name]);
        if ($users || $projects) {
            Session::flash('error', "No se puede eliminar: {$users} usuarios y {$projects} proyectos usan esta sede. Reasígnalos primero.");
            redirect('/admin/sedes');
        }

        $sede->delete();
        Session::flash('success', 'La sede se eliminó correctamente.');
        redirect('/admin/sedes');
    }

    private function validatedName(): string
    {
        $name = trim((string)($_POST['name'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || !preg_match("/^[\\p{L}\\p{N}][\\p{L}\\p{N} .,'-]*$/u", $name)) {
            Session::flash('error', 'Escribe un nombre de sede válido (2 a 100 caracteres).');
            redirect('/admin/sedes');
        }
        return $name;
    }

    private function ensureAdmin(): void
    {
        if (!$this->auth->isAdmin()) {
            echo \App\Core\View::renderError(403, 'Solo un administrador puede administrar las sedes.');
            exit;
        }
    }
}
