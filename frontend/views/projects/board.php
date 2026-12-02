<?php

declare(strict_types=1);
/** @var \\App\\Models\\Project $project */
/** @var array $columns */
/** @var array $issues */
/** @var array $members */
/** @var array $developers */
/** @var array $sprints */
/** @var array $board */
/** @var bool $canManage */
/** @var bool $canCreateIssues */
/** @var bool $canComment */
/** @var int $currentUserId */
/** @var array $commentsByIssue */
/** @var string $viewMode */
/** @var array|null $selectedSprint */
/** @var array|null $backlogColumn */
/** @var int $nextSprintNumber */
$issuesByColumn = [];
foreach ($issues as $issue) $issuesByColumn[(int)$issue['column_id']][] = $issue;
?>
<div class="project-board-header d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <a href="<?= url('/projects/' . $project->id) ?>" class="small text-decoration-none"><i class="fa-solid fa-arrow-left me-1"></i>Volver al proyecto</a>
        <h1 class="project-board-title h3 fw-bold text-white mt-2 mb-1" style="color: #ffffff !important; text-shadow: 0 1px 4px rgba(0, 0, 0, 0.9), 0 2px 10px rgba(0, 0, 0, 0.65) !important;"><?= e($project->name) ?> · Tablero</h1>
        <p class="text-white-50 mb-0">Organiza las tareas del proyecto, asigna responsables y mueve el trabajo por etapas.</p>
    </div>
    <?php if ($canManage): ?>
        <form action="<?= url('/projects/' . $project->id . '/members') ?>" method="POST" class="project-team-form d-flex gap-2 align-items-center">
            <?= csrf_field() ?>
            <select name="user_id" class="form-select project-team-select" aria-label="Agregar integrante" required>
                <option value="">Agregar persona al equipo</option>
                <?php foreach ($developers as $person): ?><option value="<?= (int)$person['id'] ?>"><?= e($person['name']) ?></option><?php endforeach; ?>
            </select>
            <select name="project_role" class="form-select project-team-role" aria-label="Rol en el proyecto">
                <option value="member">Colaborador</option>
                <option value="admin">Administrador del proyecto</option>
                <option value="observer">Observador</option>
            </select>
            <button class="btn btn-brand project-team-add-btn text-nowrap" type="submit"><i class="fa-solid fa-user-plus me-1"></i>Agregar</button>
        </form>
    <?php endif; ?>
</div>

<nav class="nav nav-pills project-workspace-nav mb-4 gap-2" aria-label="Secciones del proyecto">
    <a class="nav-link" href="<?= url('/projects/' . $project->id) ?>"><i class="fa-solid fa-house me-1"></i>Resumen</a>
    <a class="nav-link <?= $viewMode === 'backlog' ? 'active' : '' ?>" href="<?= url('/projects/' . $project->id . '/board?view=backlog') ?>"><i class="fa-solid fa-list-check me-1"></i>Backlog</a>
    <a class="nav-link <?= $viewMode === 'board' ? 'active' : '' ?>" href="<?= url('/projects/' . $project->id . '/board?view=board') ?>"><i class="fa-solid fa-table-columns me-1"></i>Tablero</a>
    <a class="nav-link <?= $viewMode === 'sprints' ? 'active' : '' ?>" href="<?= url('/projects/' . $project->id . '/board?view=sprints#sprints') ?>"><i class="fa-solid fa-stopwatch me-1"></i>Sprints</a>
    <?php if ($project->developer_id && (int)$project->developer_id === $currentUserId): ?><a class="nav-link" href="<?= url('/my-project') ?>"><i class="fa-solid fa-flag-checkered me-1"></i>Hitos y entregas</a><?php endif; ?>
</nav>

<?php if ($viewMode === 'backlog'): ?>
<section class="card-custom p-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div><h2 class="h5 fw-bold mb-1">Backlog del proyecto</h2><p class="small text-secondary mb-0">Tareas pendientes de planificar en un sprint.</p></div>
        <span class="badge bg-secondary-subtle text-secondary"><?= count($issues) ?> tareas</span>
    </div>
    <?php if ($canCreateIssues && $backlogColumn): ?>
        <details class="mb-3">
            <summary class="btn btn-brand btn-sm"><i class="fa-solid fa-plus me-1"></i>Añadir al backlog</summary>
            <form action="<?= url('/projects/' . $project->id . '/issues') ?>" method="POST" class="row g-2 mt-1">
                <?= csrf_field() ?><input type="hidden" name="column_id" value="<?= (int)$backlogColumn['id'] ?>"><input type="hidden" name="sprint_id" value="0">
                <div class="col-md-4"><input class="form-control" name="title" maxlength="255" placeholder="Resumen de la tarea" required></div>
                <div class="col-md-2"><select class="form-select" name="issue_type"><option value="task">Tarea</option><option value="story">Historia</option><option value="bug">Error</option><?php if ($canManage): ?><option value="epic">Épica</option><?php endif; ?></select></div>
                <div class="col-md-2"><select class="form-select" name="priority"><option value="medium">Prioridad media</option><option value="low">Baja</option><option value="high">Alta</option><option value="urgent">Urgente</option></select></div>
                <?php if ($canManage): ?><div class="col-md-2"><select class="form-select" name="assignee_id"><option value="0">Sin asignar</option><?php foreach ($members as $person): if (($person['project_role'] ?? '') === 'observer') continue; ?><option value="<?= (int)$person['id'] ?>"><?= e($person['name']) ?></option><?php endforeach; ?></select></div><?php else: ?><input type="hidden" name="assignee_id" value="<?= $currentUserId ?>"><?php endif; ?>
                <div class="col-md"><button class="btn btn-outline-primary w-100" type="submit">Crear tarea</button></div>
                <div class="col-12"><textarea class="form-control" name="description" rows="2" placeholder="Descripción opcional"></textarea></div>
            </form>
        </details>
    <?php endif; ?>
    <?php if (!$issues): ?><div class="border rounded-3 p-4 text-center text-secondary">El backlog está vacío. Añade tareas aquí y planifícalas en un sprint.</div><?php else: ?>
        <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Tarea</th><th>Tipo</th><th>Prioridad</th><th>Responsable</th><?php if ($canManage): ?><th>Planificar</th><?php endif; ?></tr></thead><tbody>
        <?php foreach ($issues as $issue): ?><tr><td><span class="font-monospace small text-secondary me-2"><?= e($project->code) ?>-T<?= (int)$issue['id'] ?></span><strong><?= e($issue['title']) ?></strong><?php if (!empty($issue['description'])): ?><div class="small text-secondary mt-1"><?= e($issue['description']) ?></div><?php endif; ?></td><td><?= e(ucfirst($issue['issue_type'])) ?></td><td><?= e(ucfirst($issue['priority'])) ?></td><td><?= e($issue['assignee_name'] ?: 'Sin asignar') ?></td>
        <?php if ($canManage): ?><td><form action="<?= url('/projects/' . $project->id . '/issues/' . $issue['id'] . '/sprint') ?>" method="POST"><?= csrf_field() ?><select name="sprint_id" class="form-select form-select-sm" onchange="this.form.submit()"><option value="0">Backlog</option><?php foreach ($sprints as $sprint): if ($sprint['status'] === 'completed') continue; ?><option value="<?= (int)$sprint['id'] ?>"><?= e($sprint['name']) ?><?= $sprint['status'] === 'active' ? ' · Activo' : '' ?></option><?php endforeach; ?></select></form></td><?php endif; ?></tr><?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($viewMode !== 'backlog'): ?>
<?php if ($canManage || !empty($sprints)): ?>
<section class="card-custom p-3 mb-4" id="sprints">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div><h2 class="h5 fw-bold mb-1">Sprints del proyecto</h2><p class="small text-secondary mb-0">Planifica tareas desde el backlog y trabaja un sprint a la vez.</p></div>
        <?php if ($canManage): ?>
            <details><summary class="btn btn-outline-primary btn-sm" style="cursor:pointer;">Crear sprint</summary>
                <form action="<?= url('/projects/' . $project->id . '/sprints') ?>" method="POST" class="d-flex flex-wrap gap-2 mt-2">
                    <?= csrf_field() ?>
                    <input class="form-control form-control-sm" name="name" maxlength="120" placeholder="Sprint <?= (int)$nextSprintNumber ?> (automático)">
                    <input class="form-control form-control-sm" name="starts_at" type="date" aria-label="Fecha de inicio">
                    <input class="form-control form-control-sm" name="ends_at" type="date" aria-label="Fecha de cierre">
                    <input class="form-control form-control-sm" name="goal" maxlength="500" placeholder="Objetivo del sprint">
                    <button class="btn btn-sm btn-brand" type="submit">Guardar</button>
                </form>
            </details>
        <?php endif; ?>
    </div>
    <?php if (!empty($sprints)): ?><div class="d-flex flex-column gap-2 mt-3">
        <?php foreach ($sprints as $sprint): ?>
            <div class="border rounded-3 p-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div><strong class="small"><?= e($sprint['name']) ?></strong> <span class="badge <?= $sprint['status'] === 'active' ? 'bg-success' : ($sprint['status'] === 'completed' ? 'bg-secondary' : 'bg-info-subtle text-info') ?>"><?= e($sprint['status']) ?></span>
                    <?php if (!empty($sprint['starts_at']) || !empty($sprint['ends_at'])): ?><div class="small text-secondary"><?= e($sprint['starts_at'] ?: 'Sin inicio') ?> — <?= e($sprint['ends_at'] ?: 'Sin cierre') ?></div><?php endif; ?>
                </div>
                <div class="d-flex align-items-center gap-2"><a class="btn btn-sm btn-outline-primary" href="<?= url('/projects/' . $project->id . '/board?view=board&sprint_id=' . (int)$sprint['id']) ?>">Ver tablero</a>
                <?php if ($canManage && $sprint['status'] !== 'completed'): ?>
                    <form action="<?= url('/projects/' . $project->id . '/sprints/' . $sprint['id'] . '/status') ?>" method="POST">
                        <?= csrf_field() ?><input type="hidden" name="status" value="<?= $sprint['status'] === 'planned' ? 'active' : 'completed' ?>">
                        <button class="btn btn-sm btn-light" type="submit"><?= $sprint['status'] === 'planned' ? 'Iniciar' : 'Completar' ?></button>
                    </form>
                <?php endif; ?></div>
            </div>
        <?php endforeach; ?>
    </div><?php endif; ?>
    <?php if ($canManage && !empty($members)): ?>
        <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-3 border-top">
            <span class="small fw-semibold text-secondary">Equipo:</span>
            <?php foreach ($members as $person): ?>
                <div class="badge bg-light text-dark border d-inline-flex align-items-center gap-2">
                    <?= e($person['name']) ?> · <?= e(match ($person['project_role']) { 'lead' => 'Líder', 'admin' => 'Administrador', 'observer' => 'Observador', default => 'Colaborador' }) ?>
                    <?php if ((int)$person['id'] !== (int)$project->developer_id): ?>
                        <form action="<?= url('/projects/' . $project->id . '/members/' . (int)$person['id'] . '/remove') ?>" method="POST" class="d-inline" onsubmit="return confirm('¿Retirar a esta persona del proyecto?')">
                            <?= csrf_field() ?><button class="btn btn-sm p-0 text-danger" type="submit" aria-label="Retirar integrante"><i class="fa-solid fa-xmark"></i></button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php if ($viewMode === 'board'): ?>
<section class="card-custom p-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div><h2 class="h5 fw-bold mb-1">Tablero del proyecto</h2><p class="small text-secondary mb-0"><?php if ($selectedSprint): ?>Trabajo de <?= e($selectedSprint['name']) ?>.<?php else: ?>No hay un sprint seleccionado; aquí ves tareas sin planificar.<?php endif; ?></p></div>
    <?php if (!empty($sprints)): ?><form method="GET" class="d-flex align-items-center gap-2"><input type="hidden" name="view" value="board"><label for="boardSprintSelect" class="small fw-semibold">Sprint</label><select id="boardSprintSelect" class="form-select form-select-sm" name="sprint_id" onchange="this.form.submit()"><option value="0" <?= !$selectedSprint ? 'selected' : '' ?>>Sin sprint</option><?php foreach ($sprints as $sprint): ?><option value="<?= (int)$sprint['id'] ?>" <?= (int)($selectedSprint['id'] ?? 0) === (int)$sprint['id'] ? 'selected' : '' ?>><?= e($sprint['name']) ?><?= $sprint['status'] === 'active' ? ' · Activo' : '' ?></option><?php endforeach; ?></select></form><?php endif; ?>
</section>
<div class="d-flex gap-3 overflow-auto pb-4 project-task-board" data-project-id="<?= (int)$project->id ?>" data-can-manage="<?= $canManage ? '1' : '0' ?>">
    <?php foreach ($columns as $column): ?>
        <section class="card-custom p-3 flex-shrink-0 project-task-column" style="width: min(320px, 86vw);" data-column-id="<?= (int)$column['id'] ?>">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div class="flex-grow-1">
                    <h2 class="h6 fw-bold mb-0"><?= e($column['name']) ?> <span class="badge bg-secondary-subtle text-secondary ms-1"><?= count($issuesByColumn[(int)$column['id']] ?? []) ?></span></h2>
                    <?php if ($canManage): ?>
                        <form action="<?= url('/projects/' . $project->id . '/board/columns/' . $column['id']) ?>" method="POST" class="d-flex gap-1 mt-2">
                            <?= csrf_field() ?>
                            <input class="form-control form-control-sm" name="name" value="<?= e($column['name']) ?>" maxlength="100" aria-label="Nombre de columna" required>
                            <button class="btn btn-sm btn-light" type="submit" title="Guardar nombre"><i class="fa-solid fa-check"></i></button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <div class="d-flex flex-column gap-2 project-task-dropzone" data-drop-column="<?= (int)$column['id'] ?>" style="min-height: 100px;">
                <?php foreach ($issuesByColumn[(int)$column['id']] ?? [] as $issue): ?>
                    <?php $canMoveThisIssue = $canManage || ((int)($issue['assignee_id'] ?? 0) === $currentUserId && $canCreateIssues); ?>
                    <article class="card border-0 shadow-sm p-3 project-task-card" draggable="<?= $canMoveThisIssue ? 'true' : 'false' ?>" data-issue-id="<?= (int)$issue['id'] ?>">
                        <div class="d-flex justify-content-between gap-2 mb-2">
                            <span class="small text-secondary font-monospace"><?= e($project->code) ?>-T<?= (int)$issue['id'] ?></span>
                            <span class="badge <?= $issue['priority'] === 'urgent' || $issue['priority'] === 'high' ? 'bg-danger-subtle text-danger' : 'bg-secondary-subtle text-secondary' ?>"><?= e(ucfirst($issue['priority'])) ?></span>
                        </div>
                        <h3 class="h6 fw-semibold mb-2"><?= e($issue['title']) ?></h3>
                        <?php if (!empty($issue['description'])): ?><p class="small text-secondary mb-2"><?= nl2br(e($issue['description'])) ?></p><?php endif; ?>
                        <div class="d-flex justify-content-between small text-secondary">
                            <span><?= e(ucfirst($issue['issue_type'])) ?></span>
                            <span><?= e($issue['assignee_name'] ?: 'Sin asignar') ?></span>
                        </div>
                        <?php if ($canManage): ?>
                            <form action="<?= url('/projects/' . $project->id . '/issues/' . $issue['id'] . '/sprint') ?>" method="POST" class="mt-2">
                                <?= csrf_field() ?>
                                <select name="sprint_id" class="form-select form-select-sm" aria-label="Asignar tarea a un sprint" onchange="this.form.submit()">
                                    <option value="0" <?= empty($issue['sprint_id']) ? 'selected' : '' ?>>Backlog</option>
                                    <?php foreach ($sprints as $sprint): if ($sprint['status'] === 'completed') continue; ?><option value="<?= (int)$sprint['id'] ?>" <?= (int)$issue['sprint_id'] === (int)$sprint['id'] ? 'selected' : '' ?>><?= e($sprint['name']) ?></option><?php endforeach; ?>
                                </select>
                            </form>
                            <label class="small text-secondary mt-2" for="assignee-<?= (int)$issue['id'] ?>">Responsable</label>
                            <select class="form-select form-select-sm issue-assignee-select" id="assignee-<?= (int)$issue['id'] ?>" data-issue-id="<?= (int)$issue['id'] ?>">
                                <option value="0" <?= empty($issue['assignee_id']) ? 'selected' : '' ?>>Sin asignar</option>
                                <?php foreach ($members as $person): if (($person['project_role'] ?? '') === 'observer') continue; ?><option value="<?= (int)$person['id'] ?>" <?= (int)$issue['assignee_id'] === (int)$person['id'] ? 'selected' : '' ?>><?= e($person['name']) ?></option><?php endforeach; ?>
                            </select>
                        <?php elseif (!empty($issue['sprint_name'])): ?>
                            <div class="small text-secondary mt-2"><i class="fa-solid fa-rotate me-1"></i><?= e($issue['sprint_name']) ?></div>
                        <?php endif; ?>
                        <?php if ($canComment): ?>
                            <?php $issueComments = $commentsByIssue[(int)$issue['id']] ?? []; ?>
                            <details class="mt-2 issue-comments">
                                <summary class="small fw-semibold text-primary" style="cursor:pointer;">Comentarios (<?= count($issueComments) ?>)</summary>
                                <div class="pt-2">
                                    <?php foreach ($issueComments as $comment): ?><div class="small border-top py-2"><strong><?= e($comment['user_name'] ?: 'Usuario') ?></strong><span class="text-secondary ms-1"><?= e($comment['created_at']) ?></span><div><?= nl2br(e($comment['body'])) ?></div></div><?php endforeach; ?>
                                    <form class="issue-comment-form d-flex gap-2 mt-2" data-issue-id="<?= (int)$issue['id'] ?>">
                                        <input class="form-control form-control-sm" name="body" maxlength="5000" placeholder="Escribe un comentario…" required>
                                        <button class="btn btn-sm btn-outline-primary" type="submit" aria-label="Enviar comentario"><i class="fa-solid fa-paper-plane"></i></button>
                                    </form>
                                </div>
                            </details>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
                <?php if (empty($issuesByColumn[(int)$column['id']])): ?><div class="small text-secondary text-center py-3">Arrastra una tarea aquí</div><?php endif; ?>
            </div>
            <?php if ($canCreateIssues): ?>
                <details class="mt-3">
                    <summary class="small fw-semibold text-primary" style="cursor:pointer;">+ Crear tarea</summary>
                    <form action="<?= url('/projects/' . $project->id . '/issues') ?>" method="POST" class="mt-2 d-flex flex-column gap-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="column_id" value="<?= (int)$column['id'] ?>">
                        <input class="form-control form-control-sm" name="title" maxlength="255" placeholder="Título de la tarea" required>
                        <textarea class="form-control form-control-sm" name="description" rows="2" placeholder="Descripción (opcional)"></textarea>
                        <div class="d-flex gap-2">
                            <select class="form-select form-select-sm" name="issue_type"><option value="task">Tarea</option><option value="story">Historia</option><option value="bug">Error</option><?php if ($canManage): ?><option value="epic">Épica</option><?php endif; ?></select>
                            <select class="form-select form-select-sm" name="priority"><option value="medium">Prioridad media</option><option value="low">Baja</option><option value="high">Alta</option><option value="urgent">Urgente</option></select>
                        </div>
                        <?php if ($canManage): ?>
                            <select class="form-select form-select-sm" name="assignee_id"><option value="0">Sin asignar</option><?php foreach ($members as $person): if (($person['project_role'] ?? '') === 'observer') continue; ?><option value="<?= (int)$person['id'] ?>"><?= e($person['name']) ?></option><?php endforeach; ?></select>
                            <select class="form-select form-select-sm" name="sprint_id"><option value="0">Backlog</option><?php foreach ($sprints as $sprint): if ($sprint['status'] === 'completed') continue; ?><option value="<?= (int)$sprint['id'] ?>"><?= e($sprint['name']) ?></option><?php endforeach; ?></select>
                        <?php else: ?>
                            <input type="hidden" name="assignee_id" value="<?= $currentUserId ?>">
                        <?php endif; ?>
                        <button class="btn btn-sm btn-brand" type="submit">Crear tarea</button>
                    </form>
                </details>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<?php if ($canManage && $viewMode === 'board'): ?>
<form action="<?= url('/projects/' . $project->id . '/board/columns') ?>" method="POST" class="card-custom p-3 d-flex flex-wrap align-items-end gap-2 mb-4">
    <?= csrf_field() ?>
    <div class="flex-grow-1"><label class="form-label small fw-semibold" for="newBoardColumn">Agregar columna</label><input id="newBoardColumn" class="form-control" name="name" maxlength="100" placeholder="Nombre de la columna" required></div>
    <div><label class="form-label small fw-semibold" for="newBoardColumnCategory">Etapa</label><select class="form-select" id="newBoardColumnCategory" name="category"><option value="backlog">Backlog</option><option value="active" selected>En curso</option><option value="done">Finalizada</option></select></div>
    <button class="btn btn-brand" type="submit">Agregar columna</button>
</form>
<?php endif; ?>

<?php if ($canManage || $canCreateIssues): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const board = document.querySelector('.project-task-board');
    if (!board) return;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let movingCard = null;
    board.querySelectorAll('.project-task-card[draggable="true"]').forEach(card => {
        card.addEventListener('dragstart', () => { movingCard = card; card.classList.add('opacity-50'); });
        card.addEventListener('dragend', () => { card.classList.remove('opacity-50'); movingCard = null; });
    });
    board.querySelectorAll('.project-task-dropzone').forEach(zone => {
        zone.addEventListener('dragover', event => event.preventDefault());
        zone.addEventListener('drop', async event => {
            event.preventDefault();
            if (!movingCard) return;
            const columnId = zone.dataset.dropColumn;
            const cards = Array.from(zone.querySelectorAll('.project-task-card')).filter(card => card !== movingCard);
            const targetIndex = cards.findIndex(card => event.clientY < card.getBoundingClientRect().top + card.getBoundingClientRect().height / 2);
            const position = targetIndex < 0 ? cards.length : targetIndex;
            try {
                const response = await fetch(`<?= url('/api/projects/' . $project->id) ?>/issues/${movingCard.dataset.issueId}/position`, {method: 'PATCH', body: JSON.stringify({_csrf_token: csrf, column_id: Number(columnId), position}), headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}});
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'No se pudo mover la tarea.');
                zone.prepend(movingCard);
                window.location.reload();
            } catch (error) {
                window.showToast?.(error.message || 'No se pudo mover la tarea.', 'error');
            }
        });
    });

    document.querySelectorAll('.issue-assignee-select').forEach(select => {
        select.addEventListener('change', async () => {
            try {
                const response = await fetch(`<?= url('/api/projects/' . $project->id) ?>/issues/${select.dataset.issueId}/assignee`, {method: 'PATCH', body: JSON.stringify({_csrf_token: csrf, assignee_id: Number(select.value)}), headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'}});
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'No se pudo asignar la tarea.');
                window.location.reload();
            } catch (error) { window.showToast?.(error.message, 'error'); }
        });
    });

    document.querySelectorAll('.issue-comment-form').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const input = form.elements.body;
            try {
                const response = await fetch(`<?= url('/api/projects/' . $project->id) ?>/issues/${form.dataset.issueId}/comments`, {method: 'POST', body: JSON.stringify({_csrf_token: csrf, body: input.value}), headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'}});
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'No se pudo guardar el comentario.');
                window.location.reload();
            } catch (error) { window.showToast?.(error.message, 'error'); }
        });
    });
});
</script>
<?php endif; ?>
