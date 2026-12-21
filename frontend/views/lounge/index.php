<?php

declare(strict_types=1);

/**
 * Devioz Store — Vista de TechFeed / Dev Lounge (Comunidad Devioz)
 * Ticker continuo minimalista, feed horizontal estilo red social y compositor con autorelleno resiliente por URL.
 */

$categoryCatalog = \App\Models\LoungePost::categoryCatalog();
$tickerItems = !empty($technologyNews) ? array_values($technologyNews) : [];
$tickerDuration = max(45, count($tickerItems) * 11);
?>

<div class="container-fluid px-0 techfeed-page">
    <!-- Header principal -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-3">
        <div>
            <h3 class="fw-bold mb-0 page-header-title lounge-header-title text-white" style="font-size: 24px; color: #FFFFFF !important; text-shadow: 0 1px 3px rgba(0, 0, 0, 0.65), 0 2px 8px rgba(0, 0, 0, 0.35) !important;">Comunidad Devioz</h3>
            <p class="lounge-header-subtitle mb-0">Ideas, noticias y conocimiento técnico para construir mejor, en equipo.</p>
        </div>

        <button class="btn btn-brand d-inline-flex align-items-center gap-2 techfeed-new-post-btn" type="button" data-bs-toggle="modal" data-bs-target="#composerModal" aria-controls="composerModal">
            <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <span>Nueva Publicación</span>
        </button>
    </div>

    <!-- Nuevo Banner Superior de Noticias: Ticker Continuo Minimalista (38px-42px) -->
    <section class="techfeed-ticker mb-3" aria-label="Titulares recientes de tecnología">
        <div class="techfeed-ticker-badge" aria-hidden="true">
            <span class="techfeed-ticker-pulse"></span>
            <span>RADAR TECH</span>
        </div>

        <?php if (!empty($tickerItems)): ?>
            <div class="techfeed-ticker-viewport">
                <div class="techfeed-ticker-track" style="--ticker-duration: <?= (int)$tickerDuration ?>s;">
                    <?php for ($loop = 0; $loop < 2; $loop++): ?>
                        <div class="techfeed-ticker-group" <?= $loop === 1 ? 'aria-hidden="true"' : '' ?>>
                            <?php foreach ($tickerItems as $story): ?>
                                <a
                                    href="<?= e($story['url']) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="techfeed-ticker-item"
                                    title="<?= e($story['title']) ?> — <?= e($story['source'] ?? 'Fuente externa') ?>"
                                    <?= $loop === 1 ? 'tabindex="-1"' : '' ?>
                                >
                                    <?php if (!empty($story['source'])): ?>
                                        <span class="techfeed-ticker-source"><?= e($story['source']) ?></span>
                                    <?php endif; ?>
                                    <span class="techfeed-ticker-headline"><?= e($story['title']) ?></span>
                                    <i class="fa-solid fa-arrow-up-right-from-square techfeed-ticker-ext" aria-hidden="true"></i>
                                </a>
                                <span class="techfeed-ticker-sep" aria-hidden="true">&bull;</span>
                            <?php endforeach; ?>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="techfeed-ticker-empty">
                <i class="fa-solid fa-rss" aria-hidden="true"></i>
                <span>Radar tecnológico sincronizando titulares recientes…</span>
            </div>
        <?php endif; ?>
    </section>

    <!-- Barra de Filtros de Categorías y Selector de Periodo -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 techfeed-controls-bar">
        <nav class="lounge-topic-filters techfeed-topic-filters mb-0" aria-label="Filtrar publicaciones por tema">
            <a href="<?= url('/lounge' . ($currentPeriod ? '?period=' . urlencode($currentPeriod) : '')) ?>" class="category-filter-chip <?= $currentCategory === 'all' ? 'active' : '' ?>" data-cat="all" style="--chip-accent: #10b981;">
                <span class="cat-dot" aria-hidden="true"></span>
                <span>Todo</span>
                <span class="badge bg-dark ms-1"><?= $counts['all'] ?></span>
            </a>
            <?php foreach ($categoryCatalog as $catKey => $catMeta): ?>
                <a
                    href="<?= url('/lounge?category=' . urlencode($catKey) . ($currentPeriod ? '&period=' . urlencode($currentPeriod) : '')) ?>"
                    class="category-filter-chip <?= $currentCategory === $catKey ? 'active' : '' ?>"
                    data-cat="<?= e($catKey) ?>"
                    style="--chip-accent: <?= e($catMeta['color']) ?>;"
                >
                    <span class="cat-dot" aria-hidden="true"></span>
                    <span><?= e($catMeta['label']) ?></span>
                    <span class="badge bg-dark ms-1"><?= $counts[$catKey] ?? 0 ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Selector de Periodo -->
        <div class="devioz-period-wrapper flex-shrink-0">
            <label class="devioz-period-label text-white" style="color: #ffffff !important; text-shadow: 0 1px 4px rgba(0, 0, 0, 0.85), 0 2px 8px rgba(0, 0, 0, 0.5) !important; font-weight: 700 !important;">Periodo</label>
            <div class="devioz-period-dropdown" id="loungePeriodDropdown" data-current-period="<?= e($currentPeriod ?? '30d') ?>">
                <button type="button" class="devioz-period-trigger" aria-haspopup="true" aria-expanded="false" title="Filtrar publicaciones por fecha">
                    <span class="devioz-period-selected-text"><?= e($selectedPeriodLabel ?? '30 días') ?></span>
                    <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                </button>
                <div class="devioz-period-menu" role="menu">
                    <a href="<?= url('/lounge?category=' . urlencode($currentCategory) . '&period=7d') ?>" class="devioz-period-item <?= ($currentPeriod ?? '30d') === '7d' ? 'active' : '' ?>" data-period="7d">7 días</a>
                    <a href="<?= url('/lounge?category=' . urlencode($currentCategory) . '&period=30d') ?>" class="devioz-period-item <?= ($currentPeriod ?? '30d') === '30d' ? 'active' : '' ?>" data-period="30d">30 días</a>
                    <a href="<?= url('/lounge?category=' . urlencode($currentCategory) . '&period=90d') ?>" class="devioz-period-item <?= ($currentPeriod ?? '30d') === '90d' ? 'active' : '' ?>" data-period="90d">90 días</a>
                    <a href="<?= url('/lounge?category=' . urlencode($currentCategory) . '&period=12m') ?>" class="devioz-period-item <?= ($currentPeriod ?? '30d') === '12m' ? 'active' : '' ?>" data-period="12m">12 meses</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Nueva Publicación con Autorelleno por URL y Fallback Manual -->
    <div class="modal fade lounge-composer-modal" id="composerModal" tabindex="-1" aria-labelledby="composerModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content lounge-composer-card">
                <div class="lounge-composer-heading">
                    <span class="lounge-composer-icon"><i class="fa-solid fa-arrow-up-from-bracket" aria-hidden="true"></i></span>
                    <div>
                        <h4 id="composerModalTitle">Comparte algo que valga la pena leer</h4>
                        <p>Pega una URL para autocompletar los metadatos o redacta directamente.</p>
                    </div>
                    <button type="button" class="lounge-modal-close" data-bs-dismiss="modal" aria-label="Cerrar formulario">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <form action="<?= url('/lounge/store') ?>" method="POST" id="loungeComposerForm">
                    <?= csrf_field() ?>

                    <!-- Campo URL con estado de carga integrado -->
                    <div class="lounge-link-entry mb-3">
                        <label for="loungeLinkInput">Enlace del artículo, herramienta o recurso <span class="lounge-field-hint">opcional</span></label>
                        <div class="lounge-url-field" id="loungeUrlField">
                            <i class="fa-solid fa-link" aria-hidden="true"></i>
                            <input
                                type="url"
                                name="link_url"
                                id="loungeLinkInput"
                                placeholder="Pega aquí la URL (https://…)"
                                autocomplete="url"
                            >
                            <span class="lounge-url-spinner d-none" id="loungePreviewSpinner" aria-hidden="true">
                                <span class="spinner-border spinner-border-sm text-success" role="status"></span>
                            </span>
                            <span id="loungePreviewStatus" aria-live="polite">Autocompletado por URL</span>
                            <button type="button" class="lounge-link-clear d-none" id="btnClearPreview" aria-label="Quitar enlace y datos detectados">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Quitar</span>
                            </button>
                        </div>
                    </div>

                    <!-- Alerta sutil de fallback manual cuando la URL no devuelve metadatos claros -->
                    <div id="loungeAutofillAlert" class="techfeed-autofill-alert d-none mb-3" role="status" aria-live="polite">
                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                        <span id="loungeAutofillAlertText">No pudimos extraer toda la información automáticamente. Puedes completarla o editarla manualmente.</span>
                    </div>

                    <!-- Skeleton de carga y tarjeta de vista previa en vivo -->
                    <div id="linkLivePreview" class="lounge-link-preview d-none mb-3">
                        <div id="linkPreviewSkeleton" class="techfeed-preview-skeleton d-none" aria-hidden="true">
                            <div class="tf-skel-thumb"></div>
                            <div class="tf-skel-lines">
                                <div class="tf-skel-line tf-skel-sm"></div>
                                <div class="tf-skel-line tf-skel-lg"></div>
                                <div class="tf-skel-line tf-skel-md"></div>
                            </div>
                        </div>
                        <div id="linkLivePreviewCard"></div>
                    </div>

                    <!-- Metadatos auxiliares sincronizados con los campos editables -->
                    <input type="hidden" name="link_title" id="hiddenLinkTitle">
                    <input type="hidden" name="link_description" id="hiddenLinkDesc">

                    <!-- Campos 100% editables autocompletados -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label-custom" for="postTitleInput">Título <span class="lounge-field-hint">editable</span></label>
                            <input type="text" name="title" id="postTitleInput" class="form-control form-control-custom techfeed-autofill-target" placeholder="Título de la publicación" required maxlength="255">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label-custom" for="loungeCategory">Categoría</label>
                            <select name="category" id="loungeCategory" class="form-select form-control-custom" required>
                                <?php foreach ($categoryCatalog as $catKey => $catMeta): ?>
                                    <option value="<?= e($catKey) ?>"><?= e($catMeta['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label-custom" for="loungeContext">Descripción / Extracto <span class="lounge-field-hint">editable</span></label>
                        <textarea id="loungeContext" name="content" rows="2" class="form-control form-control-custom techfeed-autofill-target" placeholder="Resumen breve o por qué lo compartes con el equipo…"></textarea>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label-custom" for="postSourceInput">Fuente <span class="lounge-field-hint">ej. GitHub, AWS Blog</span></label>
                            <input type="text" name="link_domain" id="postSourceInput" class="form-control form-control-custom techfeed-autofill-target" placeholder="Dominio o medio (opcional)" maxlength="120">
                        </div>
                        <div class="col-md-7">
                            <label class="form-label-custom" for="postImageInput">Imagen de vista previa <span class="lounge-field-hint">URL opcional</span></label>
                            <input type="url" name="link_image" id="postImageInput" class="form-control form-control-custom techfeed-autofill-target" placeholder="https://… (si se deja vacío, se usa el ícono de categoría)">
                        </div>
                    </div>

                    <details class="lounge-advanced-fields mb-3">
                        <summary>Agregar etiquetas o snippet de código (opcional)</summary>
                        <div class="row g-3 pt-3">
                            <div class="col-md-6">
                                <label class="form-label-custom" for="loungeTags">Etiquetas</label>
                                <input id="loungeTags" type="text" name="tech_tags" class="form-control form-control-custom" placeholder="Laravel, AWS, React">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label-custom" for="loungeCode">Código o configuración</label>
                                <textarea id="loungeCode" name="code_snippet" rows="2" class="form-control form-control-custom font-monospace" placeholder="Solo si aporta al tema"></textarea>
                            </div>
                        </div>
                    </details>

                    <div class="d-flex justify-content-between align-items-center gap-2 pt-2">
                        <span class="lounge-compose-note">
                            <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                            Todos los campos autocompletados son editables
                        </span>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-ghost btn-sm" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-brand btn-sm px-4">
                                <i class="fa-solid fa-paper-plane me-1" aria-hidden="true"></i> Publicar
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Feed Principal: Tarjetas Horizontales Compactas (Estilo Red Social) -->
    <div class="techfeed-list" id="loungeFeed">
        <?php if (!empty($posts)): ?>
            <?php foreach ($posts as $post): ?>
                <?php
                    $author = $post->user();
                    $comments = $post->comments();
                    $commentsCount = count($comments);
                    $reactions = $post->reactionsSummary();
                    $totalReactions = $post->totalReactions();
                    $userReact = $post->userReaction($currentUserId);
                    $tags = $post->tagsArray();
                    $ytId = $post->youTubeId();
                    $catMeta = $post->categoryMeta();
                    $hasRealImage = $post->hasRealLinkImage();
                    $hasLink = $post->hasLinkPreview();
                    $sourceLabel = $post->link_domain ?: ($hasLink ? (preg_replace('/^www\./i', '', (string)parse_url((string)$post->link_url, PHP_URL_HOST)) ?: 'Enlace externo') : '');
                    $excerptText = trim((string)($post->content ?: $post->link_description ?: ''));
                ?>
                <article class="card-custom techfeed-card" id="post-<?= $post->id ?>">
                    <div class="techfeed-card-row">
                        <!-- Columna Izquierda: Miniatura compacta (80px-110px) o ilustración vectorial de categoría -->
                        <div class="techfeed-thumb-col">
                            <?php if ($hasLink): ?>
                                <a
                                    href="<?= e($post->link_url) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="techfeed-thumb <?= $hasRealImage ? 'has-image' : 'is-fallback' ?>"
                                    style="--cat-color: <?= e($catMeta['color']) ?>; --cat-bg: <?= e($catMeta['bg']) ?>; --cat-border: <?= e($catMeta['border']) ?>;"
                                    title="Abrir recurso en nueva pestaña"
                                >
                                    <?php if ($hasRealImage): ?>
                                        <img
                                            src="<?= e($post->link_image) ?>"
                                            alt="<?= e($post->title) ?>"
                                            class="techfeed-thumb-img"
                                            loading="lazy"
                                            referrerpolicy="no-referrer"
                                            onerror="this.closest('.techfeed-thumb').classList.remove('has-image'); this.closest('.techfeed-thumb').classList.add('is-fallback'); this.remove();"
                                        >
                                    <?php endif; ?>
                                    <span class="techfeed-thumb-fallback" aria-hidden="true">
                                        <i class="fa-solid <?= e($catMeta['icon']) ?>"></i>
                                    </span>
                                    <?php if ($ytId): ?>
                                        <span class="techfeed-yt-badge" aria-label="Video de YouTube">
                                            <i class="fa-solid fa-play" aria-hidden="true"></i>
                                        </span>
                                    <?php endif; ?>
                                </a>
                            <?php else: ?>
                                <div
                                    class="techfeed-thumb is-fallback"
                                    style="--cat-color: <?= e($catMeta['color']) ?>; --cat-bg: <?= e($catMeta['bg']) ?>; --cat-border: <?= e($catMeta['border']) ?>;"
                                    aria-hidden="true"
                                >
                                    <span class="techfeed-thumb-fallback">
                                        <i class="fa-solid <?= e($catMeta['icon']) ?>"></i>
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Columna Derecha: Contenido principal -->
                        <div class="techfeed-content-col">
                            <!-- 1. Cabecera compacta: Avatar, autor, rol, fecha y badge de categoría -->
                            <header class="techfeed-card-header">
                                <div class="techfeed-author-meta">
                                    <img
                                        src="<?= e($author ? $author->avatarUrl() : '') ?>"
                                        alt="<?= e($author ? $author->name : 'Dev') ?>"
                                        class="techfeed-avatar"
                                        width="28"
                                        height="28"
                                        loading="lazy"
                                    >
                                    <span class="techfeed-author-name"><?= e($author ? $author->name : 'Consultor Devioz') ?></span>
                                    <span class="badge techfeed-role-badge <?= ($author && $author->isAdmin()) ? 'bg-danger' : 'bg-emerald' ?>">
                                        <?= ($author && $author->isAdmin()) ? 'Administrador' : 'Desarrollador' ?>
                                    </span>
                                    <?php if ($author && $author->sede): ?>
                                        <span class="badge-sede techfeed-sede-badge d-none d-sm-inline-flex"><?= e($author->sede) ?></span>
                                    <?php endif; ?>
                                    <span class="techfeed-meta-sep" aria-hidden="true">&middot;</span>
                                    <time class="techfeed-post-date"><?= format_date($post->created_at) ?></time>
                                </div>

                                <div class="techfeed-cat-slot">
                                    <?= $post->categoryBadge() ?>
                                </div>
                            </header>

                            <!-- 2. Título en negrita y extracto breve (máx. 2 líneas) -->
                            <div class="techfeed-body">
                                <h5 class="techfeed-post-title">
                                    <?php if ($hasLink): ?>
                                        <a href="<?= e($post->link_url) ?>" target="_blank" rel="noopener noreferrer" class="techfeed-title-link">
                                            <?= e($post->title) ?>
                                        </a>
                                    <?php else: ?>
                                        <?= e($post->title) ?>
                                    <?php endif; ?>
                                </h5>

                                <?php if ($excerptText !== ''): ?>
                                    <p class="techfeed-post-excerpt"><?= e($excerptText) ?></p>
                                <?php endif; ?>

                                <?php if (!empty($tags)): ?>
                                    <div class="techfeed-tags">
                                        <?php foreach ($tags as $tag): ?>
                                            <span class="tech-tag-badge">#<?= e($tag) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($post->code_snippet)): ?>
                                    <details class="techfeed-code-disclosure">
                                        <summary>
                                            <i class="fa-solid fa-code" aria-hidden="true"></i>
                                            <span>Ver snippet de código</span>
                                        </summary>
                                        <div class="lounge-code-wrapper mt-2 mb-0">
                                            <div class="lounge-code-header">
                                                <span class="d-flex align-items-center gap-2">
                                                    <span style="display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: #10b981;"></span>
                                                    <span>SNIPPET</span>
                                                </span>
                                                <button type="button" class="btn btn-ghost btn-sm py-0 px-2 text-secondary" data-copy="<?= e($post->code_snippet) ?>" title="Copiar código">Copiar</button>
                                            </div>
                                            <pre class="lounge-code-body"><?= e($post->code_snippet) ?></pre>
                                        </div>
                                    </details>
                                <?php endif; ?>
                            </div>

                            <!-- 3. Enlace de fuente externa sutil y barra inferior de interacciones -->
                            <footer class="techfeed-card-footer">
                                <div class="techfeed-actions-left">
                                    <?php if ($hasLink): ?>
                                        <a href="<?= e($post->link_url) ?>" target="_blank" rel="noopener noreferrer" class="techfeed-source-link" title="<?= e($post->link_url) ?>">
                                            <?php if ($ytId): ?>
                                                <i class="fa-brands fa-youtube text-danger" aria-hidden="true"></i>
                                            <?php elseif (str_contains(strtolower($sourceLabel), 'github')): ?>
                                                <i class="fa-brands fa-github" aria-hidden="true"></i>
                                            <?php else: ?>
                                                <i class="fa-solid fa-link" aria-hidden="true"></i>
                                            <?php endif; ?>
                                            <span><?= e($sourceLabel) ?></span>
                                            <i class="fa-solid fa-arrow-up-right-from-square techfeed-source-ext" aria-hidden="true"></i>
                                        </a>
                                    <?php endif; ?>

                                    <!-- Reacciones -->
                                    <div class="lounge-reactions-container" data-post-id="<?= $post->id ?>">
                                        <button type="button" class="reaction-trigger-btn techfeed-action-btn <?= $userReact ? 'active' : '' ?>" id="reactionTrigger-<?= $post->id ?>" title="Reaccionar a esta publicación">
                                            <span class="reaction-icon-active">
                                                <?= match($userReact) {
                                                    'rocket' => '<i class="fa-solid fa-rocket" aria-hidden="true"></i>',
                                                    'idea'   => '<i class="fa-solid fa-lightbulb" aria-hidden="true"></i>',
                                                    'fire'   => '<i class="fa-solid fa-fire" aria-hidden="true"></i>',
                                                    'heart'  => '<i class="fa-solid fa-heart" aria-hidden="true"></i>',
                                                    default  => '<i class="fa-solid fa-thumbs-up" aria-hidden="true"></i>'
                                                } ?>
                                            </span>
                                            <span class="reaction-label-active">
                                                <?= match($userReact) {
                                                    'rocket' => 'Brutal',
                                                    'idea'   => 'Inspirador',
                                                    'fire'   => 'Crack',
                                                    'heart'  => 'Me encanta',
                                                    default  => 'Reaccionar'
                                                } ?>
                                            </span>
                                            <span class="badge bg-dark border border-secondary reaction-total-count"><?= $totalReactions ?></span>
                                        </button>

                                        <div class="reaction-picker-popover shadow-lg" id="reactionPicker-<?= $post->id ?>">
                                            <button type="button" class="reaction-choice-btn" data-reaction="like" title="Me gusta"><i class="fa-solid fa-thumbs-up" aria-hidden="true"></i></button>
                                            <button type="button" class="reaction-choice-btn" data-reaction="rocket" title="Brutal / Despegue"><i class="fa-solid fa-rocket" aria-hidden="true"></i></button>
                                            <button type="button" class="reaction-choice-btn" data-reaction="idea" title="Buena Idea / Arquitectura"><i class="fa-solid fa-lightbulb" aria-hidden="true"></i></button>
                                            <button type="button" class="reaction-choice-btn" data-reaction="fire" title="Crack / Fuego"><i class="fa-solid fa-fire" aria-hidden="true"></i></button>
                                            <button type="button" class="reaction-choice-btn" data-reaction="heart" title="Me encanta"><i class="fa-solid fa-heart" aria-hidden="true"></i></button>
                                        </div>
                                    </div>

                                    <!-- Resumen compacto de reacciones activas -->
                                    <div class="d-flex align-items-center gap-1 reactions-summary-pills" id="reactionsSummary-<?= $post->id ?>">
                                        <?php if ($reactions['like'] > 0): ?>
                                            <span class="reaction-pill <?= $userReact === 'like' ? 'active' : '' ?>" data-reaction="like"><i class="fa-solid fa-thumbs-up" aria-hidden="true"></i> <?= $reactions['like'] ?></span>
                                        <?php endif; ?>
                                        <?php if ($reactions['rocket'] > 0): ?>
                                            <span class="reaction-pill <?= $userReact === 'rocket' ? 'active' : '' ?>" data-reaction="rocket"><i class="fa-solid fa-rocket" aria-hidden="true"></i> <?= $reactions['rocket'] ?></span>
                                        <?php endif; ?>
                                        <?php if ($reactions['idea'] > 0): ?>
                                            <span class="reaction-pill <?= $userReact === 'idea' ? 'active' : '' ?>" data-reaction="idea"><i class="fa-solid fa-lightbulb" aria-hidden="true"></i> <?= $reactions['idea'] ?></span>
                                        <?php endif; ?>
                                        <?php if ($reactions['fire'] > 0): ?>
                                            <span class="reaction-pill <?= $userReact === 'fire' ? 'active' : '' ?>" data-reaction="fire"><i class="fa-solid fa-fire" aria-hidden="true"></i> <?= $reactions['fire'] ?></span>
                                        <?php endif; ?>
                                        <?php if ($reactions['heart'] > 0): ?>
                                            <span class="reaction-pill <?= $userReact === 'heart' ? 'active' : '' ?>" data-reaction="heart"><i class="fa-solid fa-heart" aria-hidden="true"></i> <?= $reactions['heart'] ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="techfeed-actions-right">
                                    <button
                                        type="button"
                                        class="btn btn-ghost btn-sm techfeed-comments-btn d-inline-flex align-items-center gap-1 text-secondary"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#commentsSection-<?= $post->id ?>"
                                        aria-expanded="false"
                                        aria-controls="commentsSection-<?= $post->id ?>"
                                    >
                                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                        <span>Comentarios</span>
                                        <span class="badge bg-dark border border-secondary comments-counter-badge"><?= $commentsCount ?></span>
                                    </button>
                                    <span class="techfeed-post-id font-monospace">#<?= $post->id ?></span>
                                </div>
                            </footer>
                        </div>
                    </div>

                    <!-- Sección Colapsable de Comentarios -->
                    <div class="collapse" id="commentsSection-<?= $post->id ?>">
                        <div class="lounge-comments-section">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="fw-bold small techfeed-comments-heading">
                                    Hilo de Debate y Retroalimentación Técnica
                                </span>
                                <span class="small text-secondary font-monospace"><?= $commentsCount ?> aportes</span>
                            </div>

                            <div class="comments-list d-flex flex-column gap-2 mb-3" id="commentsList-<?= $post->id ?>">
                                <?php if (!empty($comments)): ?>
                                    <?php foreach ($comments as $comment): ?>
                                        <?php $cUser = $comment->user(); ?>
                                        <div class="d-flex gap-2 align-items-start comment-item">
                                            <img src="<?= e($cUser ? $cUser->avatarUrl() : '') ?>" class="rounded-circle border border-secondary flex-shrink-0" width="30" height="30" alt="<?= e($cUser ? $cUser->name : 'Dev') ?>" loading="lazy">
                                            <div class="comment-bubble">
                                                <div class="d-flex justify-content-between align-items-center mb-1 gap-2">
                                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                                        <span class="fw-bold small" style="color: #1F2937;"><?= e($cUser ? $cUser->name : 'Usuario') ?></span>
                                                        <span class="badge <?= ($cUser && $cUser->isAdmin()) ? 'bg-danger' : 'bg-emerald' ?> p-1" style="font-size: 0.6rem;">
                                                            <?= ($cUser && $cUser->isAdmin()) ? 'Administrador' : 'Desarrollador' ?>
                                                        </span>
                                                        <?php if ($cUser && $cUser->sede): ?>
                                                            <span class="badge-sede" style="font-size: 0.6rem; padding: 1px 5px;"><?= e($cUser->sede) ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <span class="text-secondary small font-monospace" style="font-size: 0.68rem;"><?= format_date($comment->created_at) ?></span>
                                                </div>
                                                <div class="text-secondary small" style="line-height: 1.45;"><?= nl2br(e($comment->content)) ?></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-2 text-secondary small empty-comments-msg">
                                        Aún no hay comentarios en esta publicación. ¡Sé el primero en aportar una respuesta o duda!
                                    </div>
                                <?php endif; ?>
                            </div>

                            <form action="<?= url("/lounge/{$post->id}/comments") ?>" method="POST" class="lounge-comment-form d-flex gap-2 align-items-center" data-post-id="<?= $post->id ?>">
                                <?= csrf_field() ?>
                                <input type="text" name="content" class="form-control form-control-custom form-control-sm comment-input-text" placeholder="Escribe tu comentario o respuesta técnica..." required autocomplete="off">
                                <button type="submit" class="btn btn-brand btn-sm px-3 flex-shrink-0">Enviar</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="card-custom p-5 text-center">
                <div class="display-6 mb-2"><i class="fa-solid fa-comments" aria-hidden="true"></i></div>
                <h5 class="fw-bold mb-2" style="color: var(--text-primary, #1f2937);">No hay publicaciones en esta categoría</h5>
                <p class="text-secondary small mb-3">Sé el primero en compartir un artículo, repositorio, arquitectura o buena práctica con el equipo.</p>
                <button class="btn btn-brand btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#composerModal">Crear Publicación</button>
            </div>
        <?php endif; ?>
    </div>
</div>
