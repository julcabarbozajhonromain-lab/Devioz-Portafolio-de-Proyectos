<?php

declare(strict_types=1);

/** @var \App\Models\Project $project */
?>

<div class="project-edit-page">
    <header class="project-edit-header">
        <div class="project-edit-heading-copy">
            <div class="project-edit-eyebrow"><i class="fa-solid fa-sliders" aria-hidden="true"></i> Gestión de proyectos</div>
            <h1>Editar proyecto</h1>
            <p>Actualiza la información, el equipo y los recursos asociados.</p>
        </div>
        <div class="project-edit-header-actions">
            <a href="<?= url("/projects/{$project->id}/wizard") ?>" class="btn btn-light btn-sm">
                <i class="fa-solid fa-wand-magic-sparkles me-1" aria-hidden="true"></i> Asistente
            </a>
            <a href="<?= url("/projects/{$project->id}") ?>" class="btn btn-outline-light btn-sm">
                <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> Volver al proyecto
            </a>
        </div>
    </header>

    <div class="project-edit-identity">
        <span class="project-edit-code"><i class="fa-solid fa-hashtag" aria-hidden="true"></i> <?= e($project->code) ?></span>
        <span class="project-edit-identity-name"><?= e($project->name) ?></span>
        <?= $project->statusBadge() ?>
    </div>

    <div class="row g-4 project-edit-layout">
        <div class="col-lg-8">
            <div class="project-edit-card">
                <form action="<?= url("/projects/{$project->id}/update") ?>" method="POST" enctype="multipart/form-data" id="projectUpdateForm">
                    <?= csrf_field() ?>

                    <section class="project-edit-section" aria-labelledby="projectGeneralHeading">
                        <div class="project-edit-section-heading">
                            <span class="project-edit-section-icon"><i class="fa-regular fa-rectangle-list" aria-hidden="true"></i></span>
                            <div><h2 id="projectGeneralHeading">Información general</h2><p>Identidad y alcance del proyecto</p></div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="name" class="form-label-custom">Nombre del proyecto</label>
                                <input type="text" name="name" id="name" class="form-control form-control-custom" value="<?= e($project->name) ?>" required maxlength="255">
                            </div>
                            <div class="col-md-5">
                                <label for="client_name" class="form-label-custom">Empresa o cliente</label>
                                <input type="text" name="client_name" id="client_name" class="form-control form-control-custom" value="<?= e($project->clientName()) ?>" maxlength="150">
                            </div>
                            <div class="col-12">
                                <label for="description" class="form-label-custom">Descripción ejecutiva</label>
                                <textarea name="description" id="description" rows="4" class="form-control form-control-custom" placeholder="Resume el objetivo, alcance y valor que entrega el proyecto."><?= e($project->description) ?></textarea>
                                <div class="form-text">Describe qué resuelve el proyecto y para quién.</div>
                            </div>
                        </div>
                    </section>

                    <section class="project-edit-section" aria-labelledby="projectTeamHeading">
                        <div class="project-edit-section-heading">
                            <span class="project-edit-section-icon"><i class="fa-solid fa-people-group" aria-hidden="true"></i></span>
                            <div><h2 id="projectTeamHeading">Equipo y sede</h2><p>Responsable y ubicación operativa</p></div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="developer_id" class="form-label-custom">Desarrollador asignado</label>
                                <select name="developer_id" id="developer_id" class="form-select form-control-custom">
                                    <option value="" <?= empty($project->developer_id) ? 'selected' : '' ?>>Sin asignar</option>
                                    <?php if (!empty($developers)): ?>
                                        <?php foreach ($developers as $dev): ?>
                                            <option value="<?= (int)$dev->id ?>" <?= ((int)$project->developer_id === (int)$dev->id) ? 'selected' : '' ?>>
                                                <?= e($dev->name) ?><?= $dev->sede ? ' · ' . e($dev->sede) : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                                <div class="form-text">Cambiar la asignación libera al responsable anterior.</div>
                            </div>
                            <div class="col-md-5">
                                <label for="sede" class="form-label-custom">Sede operativa</label>
                                <select name="sede" id="sede" class="form-select form-control-custom">
                                    <?php foreach (sedes() as $sedeOption): ?>
                                        <option value="<?= e($sedeOption) ?>" <?= $project->sede === $sedeOption ? 'selected' : '' ?>><?= e($sedeOption) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </section>

                    <section class="project-edit-section" aria-labelledby="projectResourcesHeading">
                        <div class="project-edit-section-heading">
                            <span class="project-edit-section-icon"><i class="fa-solid fa-link" aria-hidden="true"></i></span>
                            <div><h2 id="projectResourcesHeading">Enlaces y demostración</h2><p>Recursos para revisar el código y el producto</p></div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="repository_url" class="form-label-custom">Repositorio de código</label>
                                <div class="project-edit-input-icon"><i class="fa-brands fa-github" aria-hidden="true"></i><input type="url" name="repository_url" id="repository_url" class="form-control form-control-custom" value="<?= e($project->repository_url) ?>" placeholder="https://github.com/..."></div>
                            </div>
                            <div class="col-md-6">
                                <label for="live_url" class="form-label-custom">Producción o demo</label>
                                <div class="project-edit-input-icon"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i><input type="url" name="live_url" id="live_url" class="form-control form-control-custom" value="<?= e($project->live_url) ?>" placeholder="https://..."></div>
                            </div>
                            <div class="col-12">
                                <label for="video_url" class="form-label-custom">Video de demostración</label>
                                <div class="project-edit-input-icon"><i class="fa-brands fa-youtube" aria-hidden="true"></i><input type="url" name="video_url" id="video_url" class="form-control form-control-custom" value="<?= e($project->video_url) ?>" placeholder="Pega el enlace de YouTube o Loom"></div>
                                <div class="form-text">Añade una grabación del proyecto para que aparezca en Reels como video propio.</div>
                            </div>
                        </div>
                    </section>

                    <section class="project-edit-section" aria-labelledby="projectDocsHeading">
                        <div class="project-edit-section-heading">
                            <span class="project-edit-section-icon"><i class="fa-brands fa-markdown" aria-hidden="true"></i></span>
                            <div><h2 id="projectDocsHeading">Documentación técnica</h2><p>Notas de arquitectura, instalación y operación en Markdown</p></div>
                        </div>
                        <textarea name="documentation" id="documentation" rows="8" class="form-control form-control-custom font-monospace" placeholder="# Documentación técnica&#10;&#10;## Arquitectura&#10;## Instalación&#10;## Configuración"><?= e($project->documentation) ?></textarea>
                    </section>

                    <div class="project-edit-actions">
                        <button type="submit" form="projectArchiveForm" class="btn btn-outline-danger btn-sm" data-confirm="¿Deseas archivar este proyecto?">
                            <i class="fa-solid fa-box-archive me-1" aria-hidden="true"></i> Archivar
                        </button>
                        <button type="submit" class="btn btn-brand px-4">
                            <i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i> Guardar cambios
                        </button>
                    </div>
                </form>
                <form id="projectArchiveForm" action="<?= url("/projects/{$project->id}/delete") ?>" method="POST" class="d-none">
                    <?= csrf_field() ?>
                </form>
            </div>
        </div>

        <aside class="col-lg-4">
            <div class="project-edit-aside">
                <section class="project-edit-card project-edit-cover-card">
                    <div class="project-edit-aside-heading"><div><h2>Portada del proyecto</h2><p>Una imagen clara mejora su presentación.</p></div><i class="fa-regular fa-image" aria-hidden="true"></i></div>
                    <img id="coverPreview" src="<?= e($project->coverUrl()) ?>" alt="Portada actual de <?= e($project->name) ?>" class="project-edit-cover-preview" loading="lazy">
                    <label for="cover_image" class="project-edit-upload-label"><i class="fa-solid fa-arrow-up-from-bracket" aria-hidden="true"></i> Cambiar imagen</label>
                    <span class="project-edit-file-name" id="coverFileName">Se conserva la portada actual</span>
                    <input type="file" name="cover_image" id="cover_image" form="projectUpdateForm" class="project-edit-file-input" accept="image/*" data-preview="coverPreview" data-file-name="coverFileName">
                    <div class="form-text">JPG, PNG o WebP. Usa una imagen horizontal y nítida.</div>
                </section>

                <section class="project-edit-card project-edit-summary-card">
                    <div class="project-edit-aside-heading"><div><h2>Resumen</h2><p>Estado actual del registro</p></div><i class="fa-solid fa-circle-check" aria-hidden="true"></i></div>
                    <dl class="project-edit-summary-list">
                        <div><dt>Código</dt><dd><?= e($project->code) ?></dd></div>
                        <div><dt>Estado</dt><dd><?= e($project->statusLabel()) ?></dd></div>
                        <div><dt>Desarrollador</dt><dd><?= e($project->developer()?->name ?? 'Sin asignar') ?></dd></div>
                    </dl>
                    <a href="<?= url("/projects/{$project->id}") ?>" class="project-edit-view-link"><i class="fa-regular fa-eye me-1" aria-hidden="true"></i> Ver ficha del proyecto</a>
                </section>
            </div>
        </aside>
    </div>
</div>
