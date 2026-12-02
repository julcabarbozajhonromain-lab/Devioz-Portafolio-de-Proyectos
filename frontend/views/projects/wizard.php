<?php

declare(strict_types=1);

/** @var \App\Models\Project $project */
$milestones = $project->milestones();
$milestoneStatusLabels = ['pending' => 'Pendiente', 'in_progress' => 'En progreso', 'completed' => 'Completado'];
$isAdminUser = auth()->isAdmin();
$techStackText = is_array($project->tech_stack) ? implode(', ', $project->tech_stack) : '';
$steps = [
    1 => ['General', 'Alcance y stack'],
    2 => ['Cronograma', 'Hitos y fechas'],
    3 => ['Multimedia', 'Enlaces y video'],
    4 => ['Documentación', 'Notas técnicas'],
    5 => ['Resumen', 'Revisión final'],
];
?>

<div class="project-wizard-page" id="projectWizard">
    <header class="project-wizard-hero">
        <div class="project-wizard-hero-copy">
            <span class="project-wizard-eyebrow"><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> Asistente de configuración</span>
            <h1>Completa tu proyecto</h1>
            <p>Completa paso a paso el alcance, tecnologías, portada, enlaces y documentación técnica de tu proyecto.</p>
        </div>
        <a href="<?= url("/projects/{$project->id}") ?>" class="project-wizard-back"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span>Volver al detalle</span></a>
        <div class="project-wizard-project-chip"><i class="fa-solid fa-folder-open" aria-hidden="true"></i><span><?= e($project->code) ?></span><b><?= e($project->name) ?></b></div>
    </header>

    <nav class="project-wizard-stepper" aria-label="Pasos de configuración">
        <div class="project-wizard-progress-track" aria-hidden="true"><span id="wizardProgressBar"></span></div>
        <?php foreach ($steps as $num => [$label, $hint]): ?>
            <button type="button" class="project-wizard-step <?= $num === 1 ? 'is-active' : '' ?>" data-step="<?= $num ?>" aria-current="<?= $num === 1 ? 'step' : 'false' ?>">
                <span class="project-wizard-step-number"><i class="fa-solid fa-check" aria-hidden="true"></i><b><?= $num ?></b></span>
                <span class="project-wizard-step-copy"><strong><?= e($label) ?></strong><small><?= e($hint) ?></small></span>
            </button>
        <?php endforeach; ?>
    </nav>

    <div class="project-wizard-card">
        <form action="<?= url("/projects/{$project->id}/wizard") ?>" method="POST" id="wizardForm" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>

            <section class="wizard-pane" id="wizardStep1" data-pane="1" aria-labelledby="wizardHeading1">
                <div class="wizard-pane-heading"><span class="wizard-pane-kicker">Paso 1 de 5</span><h2 id="wizardHeading1">Información general y tecnologías</h2><p>Define el objetivo del proyecto, las tecnologías aplicadas y su imagen de portada.</p></div>
                <div class="mb-3">
                    <label for="wizardName" class="form-label-custom">Nombre del proyecto</label>
                    <input type="text" name="name" id="wizardName" class="form-control form-control-custom" value="<?= e($project->name) ?>" maxlength="255" <?= $isAdminUser ? 'required' : 'readonly style="background-color:#f1f5f9;cursor:not-allowed;"' ?>>
                    <?php if (!$isAdminUser): ?>
                        <div class="form-text">El nombre oficial del proyecto es definido por la administración.</div>
                    <?php endif; ?>
                </div>
                <div class="mb-3">
                    <label for="wizardDescription" class="form-label-custom">Descripción del proyecto</label>
                    <textarea name="description" id="wizardDescription" rows="5" class="form-control form-control-custom" placeholder="Explica el propósito, los usuarios y el alcance principal."><?= e($project->description) ?></textarea>
                    <div class="form-text">Puedes usar Markdown para organizar el contenido.</div>
                </div>
                <div class="mb-3">
                    <label for="wizardTechStack" class="form-label-custom">Tecnologías y herramientas aplicadas</label>
                    <input type="text" name="tech_stack" id="wizardTechStack" class="form-control form-control-custom" value="<?= e($techStackText) ?>" placeholder="Ej: PHP 8.2, MySQL, JavaScript, Bootstrap 5, Docker">
                    <div class="form-text">Separa cada tecnología con coma (,). Se mostrarán como etiquetas en el detalle del proyecto.</div>
                </div>
                <div class="mb-2">
                    <label for="wizardCoverImage" class="form-label-custom">Portada del proyecto (opcional)</label>
                    <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                        <img src="<?= e($project->coverUrl()) ?>" alt="Portada actual" class="rounded border" style="width: 120px; height: 68px; object-fit: cover;">
                        <div class="flex-grow-1">
                            <input type="file" name="cover_image" id="wizardCoverImage" class="form-control form-control-custom" accept="image/jpeg,image/png,image/webp">
                            <div class="form-text">JPG, PNG o WebP. Si no subes una nueva imagen, se conservará la portada actual.</div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="wizard-pane d-none" id="wizardStep2" data-pane="2" aria-labelledby="wizardHeading2" hidden>
                <div class="wizard-pane-heading"><span class="wizard-pane-kicker">Paso 2 de 5</span><h2 id="wizardHeading2">Cronograma de hitos</h2><p>Consulta las fechas definidas para las entregas del proyecto.</p></div>
                <?php if (!empty($milestones)): ?>
                    <div class="wizard-milestone-list">
                        <?php foreach ($milestones as $index => $m): ?>
                            <article class="wizard-milestone">
                                <span class="wizard-milestone-number"><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                <div class="wizard-milestone-copy"><strong><?= e($m->name) ?></strong><small><?= e($milestoneStatusLabels[$m->status] ?? ucfirst((string)$m->status)) ?></small></div>
                                <span class="wizard-milestone-date"><i class="fa-regular fa-calendar" aria-hidden="true"></i><?= e(format_date($m->due_date)) ?></span>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <p class="wizard-inline-note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Para cambiar hitos o fechas, usa la sección de cronograma del proyecto.</p>
                <?php else: ?>
                    <div class="wizard-empty-state"><span><i class="fa-regular fa-calendar-plus" aria-hidden="true"></i></span><strong>Aún no hay hitos</strong><p>El proyecto todavía no tiene fechas de entrega configuradas.</p></div>
                <?php endif; ?>
            </section>

            <section class="wizard-pane d-none" id="wizardStep3" data-pane="3" aria-labelledby="wizardHeading3" hidden>
                <div class="wizard-pane-heading"><span class="wizard-pane-kicker">Paso 3 de 5</span><h2 id="wizardHeading3">Enlaces y multimedia</h2><p>Agrega accesos para revisar el código, la aplicación y su demostración.</p></div>
                <div class="wizard-link-field mb-3"><label for="wizardRepository" class="form-label-custom">Repositorio de código</label><div class="wizard-input-icon"><i class="fa-brands fa-github" aria-hidden="true"></i><input type="url" name="repository_url" id="wizardRepository" class="form-control form-control-custom" value="<?= e($project->repository_url) ?>" placeholder="https://github.com/organizacion/proyecto"></div></div>
                <div class="wizard-link-field mb-3"><label for="wizardLiveUrl" class="form-label-custom">Demo o producción</label><div class="wizard-input-icon"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i><input type="url" name="live_url" id="wizardLiveUrl" class="form-control form-control-custom" value="<?= e($project->live_url) ?>" placeholder="https://tu-proyecto.com"></div></div>
                <div class="wizard-link-field"><label for="wizardVideoUrl" class="form-label-custom">Video de demostración</label><div class="wizard-input-icon"><i class="fa-brands fa-youtube" aria-hidden="true"></i><input type="url" name="video_url" id="wizardVideoUrl" class="form-control form-control-custom" value="<?= e($project->video_url) ?>" placeholder="Pega un enlace de YouTube, Loom o Vimeo"></div><div class="form-text">Usa una grabación del proyecto para mostrar su funcionamiento real.</div></div>
            </section>

            <section class="wizard-pane d-none" id="wizardStep4" data-pane="4" aria-labelledby="wizardHeading4" hidden>
                <div class="wizard-pane-heading"><span class="wizard-pane-kicker">Paso 4 de 5</span><h2 id="wizardHeading4">Documentación técnica</h2><p>Registra información útil para desarrollar, desplegar y mantener el proyecto.</p></div>
                <label for="wizardDocumentation" class="form-label-custom">Contenido en Markdown</label>
                <textarea name="documentation" id="wizardDocumentation" rows="12" class="form-control form-control-custom font-monospace" placeholder="# Arquitectura&#10;&#10;## Instalación&#10;## Variables de entorno&#10;## Pruebas y despliegue"><?= e($project->documentation) ?></textarea>
            </section>

            <section class="wizard-pane d-none" id="wizardStep5" data-pane="5" aria-labelledby="wizardHeading5" hidden>
                <div class="wizard-pane-heading"><span class="wizard-pane-kicker">Paso 5 de 5</span><h2 id="wizardHeading5">Resumen y confirmación</h2><p>Verifica los datos antes de guardar la configuración.</p></div>
                <div class="wizard-summary">
                    <div><span>Código</span><strong><?= e($project->code) ?></strong></div>
                    <div><span>Nombre</span><strong id="wizardSummaryName"><?= e($project->name) ?></strong></div>
                    <div><span>Sede</span><strong><?= e($project->sede ?: 'Sin sede asignada') ?></strong></div>
                    <div><span>Estado</span><strong><?= e($project->statusLabel()) ?></strong></div>
                    <div><span>Hitos</span><strong><?= count($milestones) ?></strong></div>
                    <div><span>Tecnologías</span><strong id="wizardSummaryTech"><?= e($techStackText ?: 'Sin especificar') ?></strong></div>
                    <div><span>Repositorio GitHub</span><strong id="wizardSummaryRepo"><?= e($project->repository_url ?: 'Pendiente') ?></strong></div>
                    <div><span>Demo / Video</span><strong id="wizardSummaryMedia"><?= e(($project->live_url || $project->video_url) ? trim(($project->live_url ? 'Demo OK' : '') . ($project->live_url && $project->video_url ? ' · ' : '') . ($project->video_url ? 'Video OK' : '')) : 'Pendiente') ?></strong></div>
                </div>
                <p class="wizard-inline-note"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Al guardar se actualizarán los datos editados en este asistente.</p>
            </section>

            <footer class="project-wizard-actions">
                <button type="button" class="btn btn-outline-secondary" id="prevStepBtn" hidden><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> Anterior</button>
                <span class="project-wizard-step-count" id="wizardStepCount">Paso 1 de 5</span>
                <div class="project-wizard-action-right">
                    <a href="<?= url("/projects/{$project->id}") ?>" class="project-wizard-cancel">Cancelar</a>
                    <button type="button" class="btn btn-brand" id="nextStepBtn">Continuar <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i></button>
                    <button type="submit" class="btn btn-brand" id="submitWizardBtn" hidden><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i> Guardar cambios</button>
                </div>
            </footer>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const wizard = document.getElementById('projectWizard');
    if (!wizard) return;

    let currentStep = 1;
    const totalSteps = 5;
    const panes = [...wizard.querySelectorAll('[data-pane]')];
    const indicators = [...wizard.querySelectorAll('.project-wizard-step')];
    const prevBtn = document.getElementById('prevStepBtn');
    const nextBtn = document.getElementById('nextStepBtn');
    const submitBtn = document.getElementById('submitWizardBtn');
    const progressBar = document.getElementById('wizardProgressBar');
    const stepCount = document.getElementById('wizardStepCount');
    const nameField = document.getElementById('wizardName');
    const techField = document.getElementById('wizardTechStack');
    const repoField = document.getElementById('wizardRepository');
    const liveField = document.getElementById('wizardLiveUrl');
    const videoField = document.getElementById('wizardVideoUrl');

    function syncSummary() {
        if (nameField) document.getElementById('wizardSummaryName').textContent = nameField.value.trim() || 'Sin nombre';
        const techEl = document.getElementById('wizardSummaryTech');
        if (techEl && techField) techEl.textContent = techField.value.trim() || 'Sin especificar';
        const repoEl = document.getElementById('wizardSummaryRepo');
        if (repoEl && repoField) repoEl.textContent = repoField.value.trim() || 'Pendiente';
        const mediaEl = document.getElementById('wizardSummaryMedia');
        if (mediaEl) {
            const parts = [];
            if (liveField && liveField.value.trim()) parts.push('Demo OK');
            if (videoField && videoField.value.trim()) parts.push('Video OK');
            mediaEl.textContent = parts.length ? parts.join(' · ') : 'Pendiente';
        }
    }

    function validateBefore(targetStep) {
        for (let step = 1; step < targetStep; step++) {
            const required = panes[step - 1]?.querySelector('[required]');
            if (required && !required.reportValidity()) {
                currentStep = step;
                renderStep();
                required.focus();
                return false;
            }
        }
        return true;
    }

    function renderStep() {
        panes.forEach((pane, index) => {
            const active = index + 1 === currentStep;
            pane.classList.toggle('d-none', !active);
            pane.hidden = !active;
        });
        indicators.forEach((button, index) => {
            const step = index + 1;
            button.classList.toggle('is-active', step === currentStep);
            button.classList.toggle('is-complete', step < currentStep);
            button.setAttribute('aria-current', step === currentStep ? 'step' : 'false');
        });
        prevBtn.hidden = currentStep === 1;
        nextBtn.hidden = currentStep === totalSteps;
        submitBtn.hidden = currentStep !== totalSteps;
        progressBar.style.width = `${((currentStep - 1) / (totalSteps - 1)) * 100}%`;
        stepCount.textContent = `Paso ${currentStep} de ${totalSteps}`;
        syncSummary();
    }

    nextBtn.addEventListener('click', () => {
        if (currentStep < totalSteps && validateBefore(currentStep + 1)) {
            currentStep++;
            renderStep();
        }
    });
    prevBtn.addEventListener('click', () => {
        if (currentStep > 1) {
            currentStep--;
            renderStep();
        }
    });
    indicators.forEach(button => button.addEventListener('click', () => {
        const target = Number(button.dataset.step);
        if (target <= currentStep || validateBefore(target)) {
            currentStep = target;
            renderStep();
        }
    }));
    nameField?.addEventListener('input', () => {
        document.getElementById('wizardSummaryName').textContent = nameField.value.trim() || 'Sin nombre';
    });
    renderStep();
});
</script>
