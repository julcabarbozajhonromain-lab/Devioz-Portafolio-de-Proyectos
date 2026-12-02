<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;
use App\Models\Project;
use DateTimeImmutable;

final class ProjectBoardController extends BaseController
{
    public function index(string $id): string
    {
        $project = $this->project($id);
        $this->authorize($project, 'view');
        $db = Database::getInstance();
        $board = $this->board($project, $db);
        $columns = $db->fetchAll('SELECT * FROM board_columns WHERE board_id = :id ORDER BY position, id', ['id' => $board['id']]);
        $sprints = $db->fetchAll('SELECT * FROM sprints WHERE board_id = :board ORDER BY FIELD(status, "active", "planned", "completed"), id DESC', ['board' => $board['id']]);
        $viewMode = (string)($_GET['view'] ?? 'board');
        if (!in_array($viewMode, ['backlog', 'board', 'sprints'], true)) $viewMode = 'board';
        $activeSprint = null;
        foreach ($sprints as $sprint) if ($sprint['status'] === 'active') { $activeSprint = $sprint; break; }
        $selectedSprintId = (int)($_GET['sprint_id'] ?? ($activeSprint['id'] ?? 0));
        $selectedSprint = null;
        foreach ($sprints as $sprint) if ((int)$sprint['id'] === $selectedSprintId) { $selectedSprint = $sprint; break; }
        $issueFilter = $viewMode === 'backlog' || !$selectedSprint
            ? 'i.sprint_id IS NULL'
            : 'i.sprint_id = :selected_sprint';
        $issueParams = ['project_id' => $project->id];
        if ($viewMode !== 'backlog' && $selectedSprint) $issueParams['selected_sprint'] = $selectedSprint['id'];
        $issues = $db->fetchAll(
            "SELECT i.*, u.name AS assignee_name, s.name AS sprint_name FROM issues i LEFT JOIN users u ON u.id = i.assignee_id LEFT JOIN sprints s ON s.id = i.sprint_id WHERE i.project_id = :project_id AND {$issueFilter} ORDER BY i.position, i.id",
            $issueParams
        );
        $comments = $db->fetchAll(
            'SELECT c.*, u.name AS user_name FROM issue_comments c LEFT JOIN users u ON u.id = c.user_id JOIN issues i ON i.id = c.issue_id WHERE i.project_id = :project_id ORDER BY c.created_at, c.id',
            ['project_id' => $project->id]
        );
        $commentsByIssue = [];
        foreach ($comments as $comment) $commentsByIssue[(int)$comment['issue_id']][] = $comment;
        $members = $db->fetchAll(
            'SELECT u.id, u.name, u.role, pm.project_role FROM users u JOIN project_members pm ON pm.user_id = u.id WHERE pm.project_id = :project_id AND u.active = 1 AND u.deleted_at IS NULL ORDER BY u.name',
            ['project_id' => $project->id]
        );
        if ($project->developer_id) {
            $lead = $db->fetch('SELECT id, name, role FROM users WHERE id = :id AND active = 1', ['id' => $project->developer_id]);
            if ($lead && !array_filter($members, static fn(array $member): bool => (int)$member['id'] === (int)$lead['id'])) {
                array_unshift($members, $lead + ['project_role' => 'lead']);
            }
        }
        $developers = $db->fetchAll("SELECT id, name FROM users WHERE role = 'developer' AND active = 1 AND deleted_at IS NULL ORDER BY name");

        $backlogColumn = null;
        foreach ($columns as $column) if ($column['category'] === 'backlog') { $backlogColumn = $column; break; }
        if (!$backlogColumn) $backlogColumn = $columns[0] ?? null;
        $nextSprintNumber = count($sprints) + 1;
        return $this->view('projects/board', compact('project', 'board', 'columns', 'issues', 'members', 'developers', 'sprints', 'commentsByIssue', 'viewMode', 'selectedSprint', 'activeSprint', 'backlogColumn', 'nextSprintNumber') + [
            'title' => $project->name . ' — Tablero',
            'canManage' => $this->canManage($project),
            'canCreateIssues' => $this->hasProjectRole($project, ['lead', 'admin', 'member']),
            'canComment' => $this->hasProjectRole($project, ['lead', 'admin', 'member']),
            'currentUserId' => (int)$this->auth->id(),
        ]);
    }

    public function createIssue(string $id): never
    {
        $project = $this->project($id);
        $this->authorize($project, 'create_issues');
        $db = Database::getInstance();
        $board = $this->board($project, $db);
        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $type = (string)($_POST['issue_type'] ?? 'task');
        $priority = (string)($_POST['priority'] ?? 'medium');
        $allowedTypes = ['epic', 'story', 'task', 'bug'];
        $allowedPriorities = ['low', 'medium', 'high', 'urgent'];
        $column = $db->fetch('SELECT id FROM board_columns WHERE board_id = :board AND id = :column', [
            'board' => $board['id'], 'column' => (int)($_POST['column_id'] ?? 0),
        ]);
        $assignee = (int)($_POST['assignee_id'] ?? 0);
        $sprintId = (int)($_POST['sprint_id'] ?? 0);
        $sprint = $sprintId > 0 ? $db->fetch('SELECT id FROM sprints WHERE id = :id AND board_id = :board', ['id' => $sprintId, 'board' => $board['id']]) : null;
        $member = $assignee > 0 ? $db->fetch('SELECT pm.user_id FROM project_members pm JOIN users u ON u.id = pm.user_id WHERE pm.project_id = :project AND pm.user_id = :user AND pm.project_role <> \'observer\' AND u.active = 1 AND u.deleted_at IS NULL', ['project' => $project->id, 'user' => $assignee]) : null;
        if ($assignee > 0 && !$member && $assignee !== (int)$project->developer_id) {
            Session::flash('error', 'La persona asignada debe pertenecer al equipo del proyecto.');
            redirect('/projects/' . $project->id . '/board');
        }
        if (!$this->canManage($project) && $assignee > 0 && $assignee !== (int)$this->auth->id()) {
            Session::flash('error', 'Como colaborador solo puedes asignarte tareas a ti mismo.');
            redirect('/projects/' . $project->id . '/board');
        }
        if ($sprintId > 0 && !$sprint) {
            Session::flash('error', 'El sprint elegido no pertenece al tablero de este proyecto.');
            redirect('/projects/' . $project->id . '/board');
        }
        if ($title === '' || mb_strlen($title) > 255 || !$column || !in_array($type, $allowedTypes, true) || (!$this->canManage($project) && $type === 'epic') || !in_array($priority, $allowedPriorities, true)) {
            Session::flash('error', 'Completa un título válido y revisa el tipo, prioridad y columna de la tarea.');
            redirect('/projects/' . $project->id . '/board');
        }
        $db->query(
            'INSERT INTO issues (project_id, board_id, column_id, sprint_id, issue_type, title, description, priority, assignee_id, reporter_id)
             VALUES (:project, :board, :column, :sprint, :type, :title, :description, :priority, :assignee, :reporter)',
            ['project' => $project->id, 'board' => $board['id'], 'column' => $column['id'], 'type' => $type,
             'sprint' => $sprint['id'] ?? null, 'title' => $title, 'description' => $description !== '' ? $description : null, 'priority' => $priority,
             'assignee' => $assignee ?: null, 'reporter' => $this->auth->id()]
        );
        $issueId = $db->lastInsertId();
        $db->query(
            'INSERT INTO issue_status_history (issue_id, from_column_id, to_column_id, changed_by) VALUES (:issue, NULL, :column, :user)',
            ['issue' => $issueId, 'column' => $column['id'], 'user' => $this->auth->id()]
        );
        Session::flash('success', 'La tarea se agregó al tablero del proyecto.');
        redirect('/projects/' . $project->id . '/board');
    }

    public function moveIssue(string $projectId, string $issueId): never
    {
        $project = $this->project($projectId);
        $this->authorize($project, 'move_issues');
        $db = Database::getInstance();
        $board = $this->board($project, $db);
        $issue = $db->fetch('SELECT id, column_id, assignee_id FROM issues WHERE id = :id AND project_id = :project AND board_id = :board', [
            'id' => (int)$issueId, 'project' => $project->id, 'board' => $board['id'],
        ]);
        $payload = $this->requestData();
        $column = $db->fetch('SELECT id, wip_limit FROM board_columns WHERE id = :id AND board_id = :board', [
            'id' => (int)($payload['column_id'] ?? 0), 'board' => $board['id'],
        ]);
        if (!$issue || !$column) {
            $this->json(['success' => false, 'message' => 'La tarea o la columna ya no existe.'], 404);
        }
        if (!$this->canManage($project) && (int)$issue['assignee_id'] !== (int)$this->auth->id()) {
            $this->json(['success' => false, 'message' => 'Solo puedes mover tareas asignadas a tu usuario.'], 403);
        }
        $oldColumnId = (int)$issue['column_id'];
        $newColumnId = (int)$column['id'];
        $requestedPosition = max(0, (int)($payload['position'] ?? PHP_INT_MAX));
        $db->beginTransaction();
        try {
            $lockedRows = $db->fetchAll(
                'SELECT id, column_id, position FROM issues WHERE board_id = :board AND column_id IN (:old_column, :new_column) ORDER BY column_id, position, id FOR UPDATE',
                ['board' => $board['id'], 'old_column' => $oldColumnId, 'new_column' => $newColumnId]
            );
            $oldOrder = [];
            $newOrder = [];
            foreach ($lockedRows as $row) {
                if ((int)$row['column_id'] === $oldColumnId && (int)$row['id'] !== (int)$issue['id']) $oldOrder[] = (int)$row['id'];
                if ($oldColumnId !== $newColumnId && (int)$row['column_id'] === $newColumnId) $newOrder[] = (int)$row['id'];
            }
            if ($oldColumnId !== $newColumnId && $column['wip_limit'] !== null && count($newOrder) >= (int)$column['wip_limit']) {
                $db->rollBack();
                $this->json(['success' => false, 'message' => 'La columna alcanzó su límite de trabajo en curso (WIP).'], 422);
            }
            if ($oldColumnId === $newColumnId) {
                $requestedPosition = min($requestedPosition, count($oldOrder));
                array_splice($oldOrder, $requestedPosition, 0, [(int)$issue['id']]);
                $newOrder = $oldOrder;
            } else {
                $requestedPosition = min($requestedPosition, count($newOrder));
                array_splice($newOrder, $requestedPosition, 0, [(int)$issue['id']]);
            }
            foreach ($oldOrder as $position => $orderedId) {
                $db->query('UPDATE issues SET position = :position, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND board_id = :board', ['position' => $position, 'id' => $orderedId, 'board' => $board['id']]);
            }
            if ($oldColumnId !== $newColumnId) {
                foreach ($newOrder as $position => $orderedId) {
                    $db->query('UPDATE issues SET column_id = :column, position = :position, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND board_id = :board', ['column' => $newColumnId, 'position' => $position, 'id' => $orderedId, 'board' => $board['id']]);
                }
                $db->query('INSERT INTO issue_status_history (issue_id, from_column_id, to_column_id, changed_by) VALUES (:issue, :from_column, :to_column, :user)', ['issue' => $issue['id'], 'from_column' => $oldColumnId, 'to_column' => $newColumnId, 'user' => $this->auth->id()]);
            }
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->getConnection()->inTransaction()) $db->rollBack();
            throw $e;
        }
        $this->json(['success' => true, 'column_id' => $newColumnId, 'position' => $requestedPosition]);
    }

    public function assignIssue(string $projectId, string $issueId): never
    {
        $project = $this->project($projectId);
        $this->authorize($project, 'assign_issues');
        $db = Database::getInstance();
        $board = $this->board($project, $db);
        $payload = $this->requestData();
        $assigneeId = (int)($payload['assignee_id'] ?? 0);
        $issue = $db->fetch('SELECT id FROM issues WHERE id = :issue AND project_id = :project AND board_id = :board', ['issue' => (int)$issueId, 'project' => $project->id, 'board' => $board['id']]);
        $member = $assigneeId > 0 ? $db->fetch('SELECT pm.user_id FROM project_members pm JOIN users u ON u.id = pm.user_id WHERE pm.project_id = :project AND pm.user_id = :user AND pm.project_role <> \'observer\' AND u.active = 1 AND u.deleted_at IS NULL', ['project' => $project->id, 'user' => $assigneeId]) : null;
        if ($assigneeId === (int)$project->developer_id) $member = ['user_id' => $assigneeId];
        if (!$issue || ($assigneeId > 0 && !$member)) $this->json(['success' => false, 'message' => 'La tarea o la persona asignada no pertenece a este proyecto.'], 422);
        $db->query('UPDATE issues SET assignee_id = :assignee, updated_at = CURRENT_TIMESTAMP WHERE id = :issue AND project_id = :project', ['assignee' => $assigneeId ?: null, 'issue' => $issue['id'], 'project' => $project->id]);
        $this->json(['success' => true, 'assignee_id' => $assigneeId ?: null]);
    }

    public function addComment(string $projectId, string $issueId): never
    {
        $project = $this->project($projectId);
        $this->authorize($project, 'comment_issues');
        $payload = $this->requestData();
        $body = trim((string)($payload['body'] ?? ''));
        $issue = Database::getInstance()->fetch('SELECT id FROM issues WHERE id = :issue AND project_id = :project', ['issue' => (int)$issueId, 'project' => $project->id]);
        if (!$issue) $this->json(['success' => false, 'message' => 'La tarea no pertenece a este proyecto.'], 404);
        if ($body === '' || mb_strlen($body) > 5000) $this->json(['success' => false, 'message' => 'El comentario debe tener entre 1 y 5000 caracteres.'], 422);
        $commentId = Database::getInstance()->insert('issue_comments', ['issue_id' => $issue['id'], 'user_id' => $this->auth->id(), 'body' => $body]);
        $this->json(['success' => true, 'comment' => ['id' => $commentId, 'body' => $body, 'user' => $this->auth->user()?->name, 'created_at' => date('Y-m-d H:i:s')]], 201);
    }

    public function addMember(string $id): never
    {
        $project = $this->project($id);
        $this->authorize($project, 'manage_members');
        $userId = (int)($_POST['user_id'] ?? 0);
        $user = Database::getInstance()->fetch("SELECT id FROM users WHERE id = :id AND role = 'developer' AND active = 1 AND deleted_at IS NULL", ['id' => $userId]);
        if (!$user) {
            Session::flash('error', 'Selecciona un desarrollador activo.');
        } else {
            $role = (string)($_POST['project_role'] ?? 'member');
            if (!in_array($role, ['admin', 'member', 'observer'], true)) $role = 'member';
            if ($userId === (int)$project->developer_id) $role = 'lead';
            Database::getInstance()->query('INSERT INTO project_members (project_id, user_id, project_role) VALUES (:project, :user, :role) ON DUPLICATE KEY UPDATE project_role = VALUES(project_role)', ['project' => $project->id, 'user' => $userId, 'role' => $role]);
            Session::flash('success', 'El desarrollador ya forma parte del equipo del proyecto.');
        }
        redirect('/projects/' . $project->id . '/board');
    }

    public function removeMember(string $id, string $userId): never
    {
        $project = $this->project($id);
        $this->authorize($project, 'manage_members');
        if ((int)$userId === (int)$project->developer_id) {
            Session::flash('error', 'El responsable principal del proyecto no se puede retirar del equipo.');
        } else {
            $db = Database::getInstance();
            $db->beginTransaction();
            try {
                $db->query('UPDATE issues SET assignee_id = NULL WHERE project_id = :project AND assignee_id = :user', ['project' => $project->id, 'user' => (int)$userId]);
                $db->query('DELETE FROM project_members WHERE project_id = :project AND user_id = :user', ['project' => $project->id, 'user' => (int)$userId]);
                $db->commit();
            } catch (\Throwable $e) {
                if ($db->getConnection()->inTransaction()) $db->rollBack();
                throw $e;
            }
            Session::flash('success', 'Se retiró a la persona del equipo del proyecto.');
        }
        redirect('/projects/' . $project->id . '/board');
    }

    public function createSprint(string $id): never
    {
        $project = $this->project($id);
        $this->authorize($project, 'manage_sprints');
        $db = Database::getInstance();
        $board = $this->board($project, $db);
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '') {
            $count = (int)$db->fetchColumn('SELECT COUNT(*) FROM sprints WHERE board_id = :board', ['board' => $board['id']]);
            $name = 'Sprint ' . ($count + 1);
        }
        $goal = trim((string)($_POST['goal'] ?? ''));
        $startsAt = trim((string)($_POST['starts_at'] ?? ''));
        $endsAt = trim((string)($_POST['ends_at'] ?? ''));
        $startDate = $startsAt === '' ? false : DateTimeImmutable::createFromFormat('!Y-m-d', $startsAt);
        $endDate = $endsAt === '' ? false : DateTimeImmutable::createFromFormat('!Y-m-d', $endsAt);
        $duplicate = $db->fetch('SELECT id FROM sprints WHERE board_id = :board AND name = :name LIMIT 1', ['board' => $board['id'], 'name' => $name]);
        if (mb_strlen($name) > 120 || $duplicate || ($startsAt !== '' && !$startDate) || ($endsAt !== '' && !$endDate) || ($startDate && $endDate && $endDate < $startDate)) {
            Session::flash('error', 'Revisa el nombre y las fechas del sprint.');
        } else {
            $db->query('INSERT INTO sprints (board_id, name, goal, starts_at, ends_at, created_by) VALUES (:board, :name, :goal, :starts_at, :ends_at, :user)', [
                'board' => $board['id'], 'name' => $name, 'goal' => $goal !== '' ? $goal : null,
                'starts_at' => $startsAt !== '' ? $startsAt : null, 'ends_at' => $endsAt !== '' ? $endsAt : null,
                'user' => $this->auth->id(),
            ]);
            Session::flash('success', 'Se creó el sprint planificado.');
        }
        redirect('/projects/' . $project->id . '/board');
    }

    public function setSprintStatus(string $id, string $sprintId): never
    {
        $project = $this->project($id);
        $this->authorize($project, 'manage_sprints');
        $db = Database::getInstance();
        $board = $this->board($project, $db);
        $sprint = $db->fetch('SELECT id, status FROM sprints WHERE id = :id AND board_id = :board', ['id' => (int)$sprintId, 'board' => $board['id']]);
        $newStatus = (string)($_POST['status'] ?? '');
        $validTransition = $sprint && (($sprint['status'] === 'planned' && $newStatus === 'active') || ($sprint['status'] === 'active' && $newStatus === 'completed'));
        if (!$validTransition) {
            Session::flash('error', 'La transición solicitada para el sprint no es válida.');
        } elseif ($newStatus === 'active' && $db->fetch('SELECT id FROM sprints WHERE board_id = :board AND status = \'active\' LIMIT 1', ['board' => $board['id']])) {
            Session::flash('error', 'Este tablero ya tiene un sprint activo. Finalízalo antes de iniciar otro.');
        } else {
            $connection = $db->getConnection();
            $connection->beginTransaction();
            try {
                $db->query('UPDATE sprints SET status = :status WHERE id = :id AND board_id = :board', ['status' => $newStatus, 'id' => $sprint['id'], 'board' => $board['id']]);
                if ($newStatus === 'completed') {
                    $db->query(
                        "UPDATE issues i JOIN board_columns c ON c.id = i.column_id SET i.sprint_id = NULL, i.updated_at = CURRENT_TIMESTAMP WHERE i.sprint_id = :sprint AND c.board_id = :board AND c.category <> 'done'",
                        ['sprint' => $sprint['id'], 'board' => $board['id']]
                    );
                }
                $connection->commit();
            } catch (\Throwable $exception) {
                if ($connection->inTransaction()) $connection->rollBack();
                throw $exception;
            }
            Session::flash('success', $newStatus === 'active' ? 'Se inició el sprint.' : 'Se completó el sprint.');
        }
        redirect('/projects/' . $project->id . '/board');
    }

    public function assignIssueSprint(string $id, string $issueId): never
    {
        $project = $this->project($id);
        $this->authorize($project, 'manage_sprints');
        $db = Database::getInstance();
        $board = $this->board($project, $db);
        $issue = $db->fetch('SELECT id FROM issues WHERE id = :id AND project_id = :project AND board_id = :board', ['id' => (int)$issueId, 'project' => $project->id, 'board' => $board['id']]);
        $sprintId = (int)($_POST['sprint_id'] ?? 0);
        $sprint = $sprintId > 0 ? $db->fetch('SELECT id FROM sprints WHERE id = :id AND board_id = :board AND status <> \'completed\'', ['id' => $sprintId, 'board' => $board['id']]) : null;
        if (!$issue || ($sprintId > 0 && !$sprint)) {
            Session::flash('error', 'No se pudo asignar la tarea al sprint seleccionado.');
        } else {
            $db->query('UPDATE issues SET sprint_id = :sprint WHERE id = :issue', ['sprint' => $sprint['id'] ?? null, 'issue' => $issue['id']]);
            Session::flash('success', 'Se actualizó la planificación de la tarea.');
        }
        redirect('/projects/' . $project->id . '/board');
    }

    public function renameColumn(string $id, string $columnId): never
    {
        $project = $this->project($id);
        $this->authorize($project, 'manage_board');
        $board = $this->board($project, Database::getInstance());
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            Session::flash('error', 'El nombre de la columna debe tener entre 1 y 100 caracteres.');
        } else {
            Database::getInstance()->query('UPDATE board_columns SET name = :name WHERE id = :column AND board_id = :board', [
                'name' => $name, 'column' => (int)$columnId, 'board' => $board['id'],
            ]);
            Session::flash('success', 'Se actualizó el nombre de la columna.');
        }
        redirect('/projects/' . $project->id . '/board');
    }

    public function createColumn(string $id): never
    {
        $project = $this->project($id);
        $this->authorize($project, 'manage_board');
        $db = Database::getInstance();
        $board = $this->board($project, $db);
        $name = trim((string)($_POST['name'] ?? ''));
        $category = (string)($_POST['category'] ?? 'active');
        if ($name === '' || mb_strlen($name) > 100 || !in_array($category, ['backlog', 'active', 'done'], true)) {
            Session::flash('error', 'Ingresa un nombre válido y una categoría para la columna.');
        } else {
            $position = (int)$db->fetchColumn('SELECT COALESCE(MAX(position), 0) + 1 FROM board_columns WHERE board_id = :board', ['board' => $board['id']]);
            $key = 'custom_' . bin2hex(random_bytes(4));
            $db->query('INSERT INTO board_columns (board_id, column_key, name, position, category) VALUES (:board, :key, :name, :position, :category)', [
                'board' => $board['id'], 'key' => $key, 'name' => $name, 'position' => $position, 'category' => $category,
            ]);
            Session::flash('success', 'Se agregó la columna al tablero.');
        }
        redirect('/projects/' . $project->id . '/board');
    }

    private function project(string $id): Project
    {
        $project = Project::find((int)$id);
        if (!$project || $project->deleted_at !== null) {
            echo \App\Core\View::renderError(404, 'El proyecto solicitado no existe.');
            exit;
        }
        return $project;
    }

    private function board(Project $project, Database $db): array
    {
        $board = $db->fetch('SELECT * FROM boards WHERE project_id = :project ORDER BY id LIMIT 1', ['project' => $project->id]);
        if ($board) return $board;
        $db->query('INSERT INTO boards (project_id, name, created_by) VALUES (:project, :name, :user)', [
            'project' => $project->id, 'name' => $project->code . ' - Tablero', 'user' => $this->auth->id(),
        ]);
        $board = $db->fetch('SELECT * FROM boards WHERE id = :id', ['id' => $db->lastInsertId()]);
        foreach ([['backlog', 'Pendiente', 'backlog'], ['in_progress', 'En progreso', 'active'], ['review', 'En revisión', 'active'], ['done', 'Finalizado', 'done']] as $position => [$key, $name, $category]) {
            $db->query('INSERT INTO board_columns (board_id, column_key, name, position, category) VALUES (:board, :key, :name, :position, :category)', [
                'board' => $board['id'], 'key' => $key, 'name' => $name, 'position' => $position + 1, 'category' => $category,
            ]);
        }
        return $board;
    }

    private function authorize(Project $project, string $permission): void
    {
        $rolesByPermission = [
            'view' => ['lead', 'admin', 'member', 'observer'],
            'create_issues' => ['lead', 'admin', 'member'],
            'move_issues' => ['lead', 'admin', 'member'],
            'assign_issues' => ['lead', 'admin'],
            'comment_issues' => ['lead', 'admin', 'member'],
            'manage_board' => ['lead', 'admin'],
            'manage_sprints' => ['lead', 'admin'],
            'manage_members' => ['lead', 'admin'],
        ];
        if (!$this->hasProjectRole($project, $rolesByPermission[$permission] ?? [])) {
            if ($this->wantsJson()) $this->json(['success' => false, 'message' => 'No tienes permiso para realizar esta acción.'], 403);
            http_response_code(403);
            echo \App\Core\View::renderError(403, 'No tienes acceso a esta acción del proyecto.');
            exit;
        }
    }

    private function canManage(Project $project): bool
    {
        return $this->hasProjectRole($project, ['lead', 'admin']);
    }

    private function hasProjectRole(Project $project, array $roles): bool
    {
        if ($this->auth->isAdmin() || (int)$project->developer_id === (int)$this->auth->id()) return true;
        $member = Database::getInstance()->fetch('SELECT project_role FROM project_members WHERE project_id = :project AND user_id = :user', ['project' => $project->id, 'user' => $this->auth->id()]);
        return $member !== null && in_array($member['project_role'], $roles, true);
    }

    private function requestData(): array
    {
        $json = json_decode((string)file_get_contents('php://input'), true);
        return is_array($json) ? array_merge($_POST, $json) : $_POST;
    }

    private function wantsJson(): bool
    {
        return str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
            || strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
    }
}
