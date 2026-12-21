<?php

declare(strict_types=1);

$currentUser = auth()->user();
$pageTitle = $title ?? 'Devioz';
$cleanTitle = preg_replace('/\s*[-—]\s*Devioz(?:\s+(?:Classic|OS))?$/iu', '', $pageTitle);
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/';
?>

<header class="topbar">
    <!-- Izquierda: Botón Hamburguesa para Móvil (Sin texto, estilo oficial Devioz) -->
    <div class="d-flex align-items-center flex-shrink-0" id="topbarLeftArea">
        <button type="button" class="btn sidebar-nav-toggle-btn flex-shrink-0 d-lg-none me-2" id="sidebarToggleBtn" aria-label="Abrir barra lateral" title="Abrir barra lateral" style="color: #FFFFFF !important;">
            <i class="fa-solid fa-bars" style="color: #FFFFFF !important;"></i>
        </button>
    </div>

    <!-- Espaciador central para mantener las acciones alineadas a la derecha -->
    <div class="flex-grow-1"></div>

    <!-- Centro / Derecha: Buscador Global Command Palette + Botón Verde + Perfil -->
    <div class="d-flex align-items-center gap-2 flex-shrink-0" id="topbarRightArea">
        <!-- Buscador Global Estilizado Devioz (Ctrl + K) -->
        <button type="button" class="btn gl-topbar-search d-flex align-items-center gap-2" id="commandPaletteTrigger" title="Búsqueda Rápida en <?= e(app_name()) ?> (Ctrl + K)">
            <i class="fa-solid fa-magnifying-glass search-icon-lupa"></i>
            <span class="d-none d-xl-inline search-label">Buscar en <?= e(app_name()) ?>...</span>
            <kbd class="gl-topbar-kbd d-none d-xxl-inline">Ctrl K</kbd>
        </button>

        <!-- Botón Instalar App PWA (se muestra automáticamente si el navegador soporta instalación) -->
        <button type="button" class="btn btn-sm btn-outline-light rounded-pill d-none align-items-center gap-1 px-2 px-md-3" id="pwaInstallTopbarBtn" title="Instalar <?= e(app_name()) ?> como aplicación" style="border-color: rgba(255,255,255,0.28); background: rgba(255,255,255,0.08); font-size: 0.78rem;">
            <i class="fa-solid fa-download" aria-hidden="true"></i>
            <span class="d-none d-md-inline">Instalar App</span>
        </button>

        <?php if (auth()->isAdmin()): ?>
            <a href="<?= url('/projects/create') ?>" class="btn btn-sm btn-devioz-green d-none d-xl-inline-flex align-items-center gap-1" title="Nuevo Proyecto SDLC">
                <i class="fa-solid fa-plus"></i>
                <span>Nuevo Proyecto</span>
            </a>
        <?php endif; ?>

        <?php if ($currentUser): ?>
            <!-- Centro de Notificaciones (Devioz Notification Hub) -->
            <div class="dropdown me-1">
                <button type="button" class="btn topbar-icon-btn position-relative" id="topbarNotificationsBtn" data-bs-toggle="dropdown" aria-expanded="false" title="Centro de Notificaciones">
                    <i class="fa-solid fa-bell fs-6"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" id="topbarNotificationsCount" style="font-size: 0.65rem; padding: 0.25em 0.5em;">0</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2 p-0 devioz-notifications-menu" style="width: 320px; max-width: 90vw;">
                    <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light rounded-top">
                        <span class="fw-bold small" style="color: #1F2937;"><i class="fa-solid fa-bell me-1 text-primary"></i> Notificaciones</span>
                        <button type="button" class="btn btn-link p-0 text-decoration-none small text-muted" id="markAllNotificationsReadBtn" style="font-size: 0.75rem;">Marcar leídas</button>
                    </div>
                    <div class="devioz-notifications-list" id="deviozNotificationsList" style="max-height: 320px; overflow-y: auto;">
                        <div class="p-3 text-center text-muted small">Cargando notificaciones...</div>
                    </div>
                </div>
            </div>

            <!-- Acceso Rápido al Chat (Devioz Messenger / Chat con Administración) -->
            <button type="button" class="btn topbar-icon-btn position-relative me-1" id="topbarChatBtn" title="<?= $currentUser->isAdmin() ? 'Messenger Corporativo' : 'Chat y Contacto con la Administración' ?>" aria-label="Abrir Chat" data-user-role="<?= e($currentUser->role ?? 'developer') ?>">
                <i class="fa-solid fa-comment-dots fs-6"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-info d-none" id="topbarChatBadge" style="font-size: 0.65rem; padding: 0.25em 0.5em;">0</span>
            </button>

            <?php
                $nameParts = preg_split('/\s+/', trim($currentUser->name ?? ''));
                $userDisplayName = count($nameParts) >= 2 ? ($nameParts[0] . ' ' . $nameParts[1]) : ($currentUser->name ?? 'Usuario');
            ?>
            <!-- Dropdown Usuario Estilo Devioz -->
            <div class="dropdown">
                <button class="btn btn-user-pill d-flex align-items-center gap-2 p-1 pe-2 rounded-pill" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="<?= e($userDisplayName) ?>">
                    <img src="<?= e($currentUser->avatarUrl()) ?>" alt="<?= e($userDisplayName) ?>" class="rounded-circle" width="30" height="30" style="object-fit: cover;" loading="lazy">
                    <span class="d-none d-md-inline small fw-semibold text-truncate" style="max-width: 140px;"><?= e($userDisplayName) ?></span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2 p-0 devioz-profile-popover" style="width: 330px; max-width: 92vw; border-radius: 16px; overflow: hidden;">
                    <!-- Cabecera del Usuario -->
                    <div class="p-3 bg-white border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <a href="<?= url('/profile') ?>" class="text-decoration-none flex-shrink-0">
                                <img src="<?= e($currentUser->avatarUrl()) ?>" alt="<?= e($currentUser->name) ?>" class="rounded-circle" width="50" height="50" style="object-fit: cover; border: 2px solid #10B981;">
                            </a>
                            <div class="min-w-0 flex-grow-1">
                                <a href="<?= url('/profile') ?>" class="fw-bold text-dark text-truncate d-flex align-items-center gap-1 text-decoration-none" style="font-size: 0.95rem;">
                                    <span><?= e($currentUser->name) ?></span>
                                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.70rem;"></i>
                                </a>
                                <div class="mt-1">
                                    <span class="badge" style="background: rgba(16, 185, 129, 0.12); color: #10B981; font-size: 0.68rem; font-weight: 600;">
                                        <?= $currentUser->isAdmin() ? 'Administrator' : 'Developer' ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Acciones rápidas de cuenta -->
                        <div class="row g-2 mt-2">
                            <div class="col-6">
                                <a href="<?= url('/profile') ?>" class="p-2 rounded border d-flex flex-column align-items-center justify-content-center text-decoration-none text-center" style="background: #FAFBFC; transition: all 0.2s ease;">
                                    <i class="fa-solid fa-shield-halved text-success mb-1" style="font-size: 1.1rem;"></i>
                                    <span class="text-dark small fw-semibold" style="font-size: 0.72rem;">Seguridad</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Enlaces Corporativos -->
                    <div class="list-group list-group-flush" style="font-size: 0.80rem;">
                        <a href="<?= url('/profile') ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 px-3">
                            <span class="d-flex align-items-center gap-2 text-dark">
                                <i class="fa-solid fa-mobile-screen text-secondary"></i>
                                <span>Inicio de sesión móvil rápido</span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.65rem;"></i>
                        </a>
                        <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 px-3 w-100 text-start" id="pwaInstallMenuBtn">
                            <span class="d-flex align-items-center gap-2 text-dark">
                                <i class="fa-solid fa-mobile-screen-button text-success"></i>
                                <span>Instalar App <?= e(app_name()) ?></span>
                            </span>
                            <span class="badge bg-success px-2 py-1" id="pwaInstallMenuBadge" style="font-size: 0.65rem; border-radius: 4px;">Instalar</span>
                        </button>
                        <a href="javascript:void(0)" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 px-3" id="popoverThemeToggle" data-theme-modal-trigger>
                            <span class="d-flex align-items-center gap-2 text-dark">
                                <i class="fa-solid fa-palette text-warning"></i>
                                <span>Tema visual (Devioz)</span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.65rem;"></i>
                        </a>
                        <?php if ($currentUser->isAdmin()): ?>
                            <a href="<?= url('/admin/review') ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 px-3">
                                <span class="d-flex align-items-center gap-2 text-dark">
                                    <i class="fa-solid fa-table-columns text-primary"></i>
                                    <span>Tableros de Revisión</span>
                                </span>
                                <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.65rem;"></i>
                            </a>
                        <?php else: ?>
                            <a href="<?= url('/my-project') ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 px-3">
                                <span class="d-flex align-items-center gap-2 text-dark">
                                    <i class="fa-solid fa-briefcase text-primary"></i>
                                    <span>Mi Proyecto Activo</span>
                                </span>
                                <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.65rem;"></i>
                            </a>
                        <?php endif; ?>
                    </div>

                    <!-- Footer: Pulso & Cerrar Sesión -->
                    <div class="p-2 px-3 bg-light border-top d-flex justify-content-between align-items-center" style="font-size: 0.75rem;">
                        <a href="<?= url('/lounge') ?>" class="text-secondary text-decoration-none">
                            <i class="fa-solid fa-heart-pulse text-danger me-1"></i> Pulso de la compañía
                        </a>
                        <form action="<?= url('/logout') ?>" method="POST" class="m-0 p-0">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none small fw-semibold" style="font-size: 0.75rem;">
                                Cerrar sesión
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <a href="<?= url('/login') ?>" class="btn btn-brand btn-sm">Iniciar Sesión</a>
        <?php endif; ?>
    </div>
</header>
