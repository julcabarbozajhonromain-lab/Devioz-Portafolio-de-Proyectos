<div class="container-fluid py-3">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <span class="small fw-bold text-uppercase d-inline-block mb-1" style="color: #34d399 !important; text-shadow: 0 1px 3px rgba(0, 0, 0, 0.7); letter-spacing: 0.05em;">
                <i class="fa-solid fa-layer-group me-1"></i> Administración
            </span>
            <h1 class="h3 fw-bold mb-1 page-header-title text-white" style="color: #ffffff !important; text-shadow: 0 1px 4px rgba(0, 0, 0, 0.8), 0 2px 10px rgba(0, 0, 0, 0.5) !important;">Sedes</h1>
            <p class="page-header-subtitle text-white-50 mb-0" style="color: rgba(255, 255, 255, 0.88) !important; text-shadow: 0 1px 3px rgba(0, 0, 0, 0.7) !important;">Administra los centros disponibles para usuarios y proyectos.</p>
        </div>
        <span class="badge-liquid-glass px-3 py-2 text-white" style="background: rgba(11, 19, 41, 0.82) !important; border: 1.5px solid rgba(56, 189, 248, 0.55) !important; backdrop-filter: blur(12px) !important; -webkit-backdrop-filter: blur(12px) !important; box-shadow: 0 4px 14px rgba(0, 0, 0, 0.4) !important; font-size: 0.85rem !important; font-weight: 700 !important; color: #ffffff !important;">
            <i class="fa-solid fa-location-dot me-1" style="color: #38bdf8 !important;"></i>
            <span style="color: #ffffff !important; text-shadow: 0 1px 3px rgba(0, 0, 0, 0.85) !important; font-weight: 700 !important;"><?= count(array_filter($sedes, static fn($sede) => (int)$sede['active'] === 1)) ?> sedes activas</span>
        </span>
    </div>

    <div class="row g-4 align-items-start">
        <div class="col-12 col-xl-4">
            <section class="card-custom p-4">
                <h2 class="h5 fw-bold mb-1">Agregar sede</h2>
                <p class="small text-secondary mb-3">La nueva sede aparecerá en los formularios de usuarios y proyectos.</p>
                <form action="<?= url('/admin/sedes') ?>" method="POST">
                    <?= csrf_field() ?>
                    <label for="newSedeName" class="form-label-custom">Nombre de la sede</label>
                    <input id="newSedeName" name="name" class="form-control form-control-custom mb-3" maxlength="100" required placeholder="Ej. Villa María">
                    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-plus me-1"></i> Agregar sede</button>
                </form>
            </section>
        </div>

        <div class="col-12 col-xl-8">
            <section class="card-custom p-4">
                <h2 class="h5 fw-bold mb-3">Sedes configuradas</h2>
                <?php if (empty($sedes)): ?>
                    <div class="text-center py-5 text-secondary">No hay sedes configuradas. Agrega la primera desde el formulario.</div>
                <?php else: ?>
                    <div class="d-grid gap-3">
                        <?php foreach ($sedes as $sede): ?>
                            <article class="border rounded-3 p-3 bg-white">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="fa-solid fa-location-dot text-success"></i>
                                        <strong><?= e($sede['name']) ?></strong>
                                        <span class="badge <?= (int)$sede['active'] === 1 ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= (int)$sede['active'] === 1 ? 'Activa' : 'Inactiva' ?></span>
                                    </div>
                                    <small class="text-secondary"><?= (int)$sede['users_count'] ?> usuarios · <?= (int)$sede['projects_count'] ?> proyectos</small>
                                </div>
                                <div class="d-flex flex-wrap align-items-end gap-2">
                                    <form action="<?= url('/admin/sedes/' . (int)$sede['id'] . '/update') ?>" method="POST" class="d-flex flex-grow-1 align-items-end gap-2">
                                        <?= csrf_field() ?>
                                        <div class="flex-grow-1"><label class="form-label-custom" for="sedeName<?= (int)$sede['id'] ?>">Editar nombre</label><input id="sedeName<?= (int)$sede['id'] ?>" name="name" value="<?= e($sede['name']) ?>" class="form-control form-control-custom" maxlength="100" required></div>
                                        <button type="submit" class="btn btn-outline-primary"><i class="fa-solid fa-pen me-1"></i> Guardar</button>
                                    </form>
                                    <form action="<?= url('/admin/sedes/' . (int)$sede['id'] . '/delete') ?>" method="POST" data-confirm="¿Eliminar esta sede? Solo se puede eliminar cuando no tenga usuarios ni proyectos asignados.">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-danger" <?= ((int)$sede['users_count'] + (int)$sede['projects_count']) > 0 ? 'disabled title="Reasigna sus usuarios y proyectos antes de eliminarla"' : '' ?>><i class="fa-solid fa-trash me-1"></i> Eliminar</button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div>
