<?php

declare(strict_types=1);

use App\Controllers\AdminWallpaperController;
use App\Core\View;
$appName = app_name();
$customWallpapers = [];
$globalWallpaperUrl = '';
$globalWallpaperKey = '';
try {
    $customWallpapers = AdminWallpaperController::gallery();
    foreach ($customWallpapers as $wp) {
        if (!empty($wp['is_default'])) {
            $globalWallpaperUrl = (string)$wp['url'];
            $globalWallpaperKey = (string)$wp['key'];
            break;
        }
    }
    if ($globalWallpaperUrl === '' && !empty($customWallpapers)) {
        $globalWallpaperUrl = (string)$customWallpapers[0]['url'];
        $globalWallpaperKey = (string)$customWallpapers[0]['key'];
    }
} catch (\Throwable) {
    // The system settings migration may not be installed yet.
}
$customWallpapersMap = [];
foreach ($customWallpapers as $wp) {
    $customWallpapersMap[(string)$wp['key']] = (string)$wp['url'];
}
?>
<!DOCTYPE html>
<html lang="es" data-theme="light" data-ui-mode="devioz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <meta name="app-url" content="<?= url() ?>">
    <meta name="app-name" content="<?= e($appName) ?>">
    <title><?= e(isset($title) ? (str_contains((string)$title, $appName) ? (string)$title : $title . ' — ' . $appName) : $appName . ' — Plataforma Corporativa') ?></title>

    <!-- Favicon & PWA Metadata -->
    <link rel="icon" type="image/png" href="<?= asset('images/devioz-icon.png') ?>">
    <link rel="manifest" href="<?= asset('manifest.webmanifest') ?>">
    <link rel="apple-touch-icon" sizes="192x192" href="<?= asset('images/icons/icon-192.png') ?>">
    <meta name="theme-color" id="pwaThemeColorMeta" content="#111318">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="<?= e($appName) ?>">

    <!-- Tipografía Devioz Oficial: Open Sans, Helvetica Neue, Helvetica, Arial, sans-serif -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Font Awesome 6.5.1 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

    <!-- Estilos Customizados Devioz Store v3.0 + Design System Corporativo (OBS-002) -->
    <link rel="stylesheet" href="<?= asset('css/custom.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/design-system.css') ?>">

    <?php
        $appearanceDefaults = config('app.appearance_defaults', [
            'wallpaper' => 'corporate-dark',
            'surface'   => 'dark',
            'accent'    => 'lime',
        ]);
        $appBasePath = trim((string)(parse_url(url('/'), PHP_URL_PATH) ?: '/'), '/');
        $appScopeKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', $appBasePath !== '' ? $appBasePath : 'root') ?: 'root';
    ?>
    <!-- Pre-hidratación inmediata de Sidebar, Tema, Acento y Fondo aislados por entorno y usuario -->
    <script>
        window.APP_NAME = <?= json_encode($appName, JSON_UNESCAPED_UNICODE) ?>;
        window.DEVIOZ_USER_ID = <?= (int)(auth()->id() ?? 0) ?>;
        window.DEVIOZ_APP_SCOPE = <?= json_encode($appScopeKey, JSON_UNESCAPED_UNICODE) ?>;
        window.DEVIOZ_APPEARANCE_DEFAULTS = <?= json_encode($appearanceDefaults, JSON_UNESCAPED_UNICODE) ?>;
        (function() {
            var uid = String(window.DEVIOZ_USER_ID || 0);
            var scope = String(window.DEVIOZ_APP_SCOPE || 'root');
            var defaults = window.DEVIOZ_APPEARANCE_DEFAULTS || { wallpaper: 'corporate-dark', surface: 'dark', accent: 'lime' };
            var prefPrefix = 'devioz_' + scope + '_u' + uid + '_';

            // Aislamiento seguro de claves legacy sin propietario verificado (evita herencia entre usuarios)
            var legacyKeys = ['devioz_visual_theme', 'devioz_ui_mode', 'devioz_accent_color', 'devioz_theme_override', 'devioz_last_global_wallpaper_key'];
            var legacyOwner = localStorage.getItem('devioz_legacy_owner_uid');
            var hasAnyLegacy = legacyKeys.some(function(k) { return localStorage.getItem(k) !== null; });
            if (hasAnyLegacy && uid !== '0') {
                if (legacyOwner && legacyOwner === uid) {
                    legacyKeys.forEach(function(k) {
                        var v = localStorage.getItem(k);
                        if (v !== null && localStorage.getItem(prefPrefix + k) === null) {
                            localStorage.setItem(prefPrefix + k, v);
                        }
                        localStorage.removeItem(k);
                    });
                    localStorage.removeItem('devioz_legacy_owner_uid');
                } else {
                    // Sin evidencia de propiedad: retirar claves legacy para que ningún usuario herede preferencias ajenas
                    legacyKeys.forEach(function(k) { localStorage.removeItem(k); });
                    localStorage.removeItem('devioz_legacy_owner_uid');
                }
            }

            // Migración automática desde claves previas con formato devioz_*_u{uid} (ya pertenecientes a este mismo usuario)
            if (uid !== '0') {
                legacyKeys.forEach(function(k) {
                    var prevScoped = localStorage.getItem(k + '_u' + uid);
                    if (prevScoped !== null && localStorage.getItem(prefPrefix + k) === null) {
                        localStorage.setItem(prefPrefix + k, prevScoped);
                    }
                    if (prevScoped !== null) localStorage.removeItem(k + '_u' + uid);
                });
            }

            var readPref = function(base, fallback) {
                var val = localStorage.getItem(prefPrefix + base);
                return val !== null ? val : fallback;
            };

            var uiMode = readPref('devioz_ui_mode', defaults.surface);
            if (uiMode !== 'dark' && uiMode !== 'light') uiMode = defaults.surface;
            document.documentElement.setAttribute('data-theme', uiMode);
            var themeMeta = document.getElementById('pwaThemeColorMeta');
            if (themeMeta) themeMeta.setAttribute('content', uiMode === 'light' ? '#FFFFFF' : '#111318');

            var accent = readPref('devioz_accent_color', defaults.accent) || defaults.accent;
            document.documentElement.setAttribute('data-accent', accent);

            if (localStorage.getItem('devioz_sidebar_collapsed') === 'true' && window.innerWidth >= 992) {
                document.documentElement.classList.add('sidebar-collapsed');
            }
            var savedTheme = readPref('devioz_visual_theme', defaults.wallpaper) || defaults.wallpaper;
            document.documentElement.classList.add(savedTheme.indexOf('custom-') === 0 ? 'theme-custom-global' : ('theme-' + savedTheme));
        })();
    </script>
</head>
<body data-user-id="<?= (int)(auth()->id() ?? 0) ?>" data-app-scope="<?= e($appScopeKey) ?>" data-global-wallpaper="<?= e($globalWallpaperUrl) ?>" data-global-wallpaper-key="<?= e($globalWallpaperKey) ?>" data-custom-wallpapers="<?= e(json_encode($customWallpapersMap, JSON_UNESCAPED_SLASHES) ?: '{}') ?>">
    <script>
        (function() {
            if (document.documentElement.classList.contains('sidebar-collapsed')) {
                document.body.classList.add('sidebar-collapsed');
            }
            var uid = document.body.dataset.userId || '0';
            var scope = document.body.dataset.appScope || 'root';
            var defaults = window.DEVIOZ_APPEARANCE_DEFAULTS || { wallpaper: 'corporate-dark', surface: 'dark', accent: 'lime' };
            var prefPrefix = 'devioz_' + scope + '_u' + uid + '_';
            var savedTheme = localStorage.getItem(prefPrefix + 'devioz_visual_theme') || defaults.wallpaper;
            var customMap = {};
            try { customMap = JSON.parse(document.body.dataset.customWallpapers || '{}') || {}; } catch (_) {}
            var globalUrl = (document.body.dataset.globalWallpaper || '').trim();
            if (globalUrl && !customMap['custom-global']) customMap['custom-global'] = globalUrl;
            var customUrl = customMap[savedTheme] || '';
            if (customUrl) {
                document.body.classList.add('has-global-wallpaper', 'theme-custom-global');
                document.body.style.setProperty('--devioz-global-wallpaper', 'url("' + customUrl.replace(/"/g, '\\"') + '")');
            } else {
                document.body.classList.add('theme-' + savedTheme);
            }
        })();
    </script>
    <!-- Enlace de accesibilidad para lectores de pantalla y navegación por teclado (WCAG) -->
    <a href="#main-content" class="skip-to-content-link">Saltar al contenido principal</a>

    <div class="app-wrapper">
        <!-- Barra Lateral (Sidebar) -->
        <?= View::partial('partials/sidebar') ?>

        <!-- Contenedor Principal -->
        <div class="main-wrapper">
            <!-- Barra Superior (Topbar) -->
            <?= View::partial('partials/navbar', ['title' => $title ?? $appName]) ?>

            <!-- Área de Contenido Dinámico -->
            <main class="main-content" id="main-content" tabindex="-1">
                <!-- Mensajes Flash de Sesión -->
                <?= View::partial('partials/flash') ?>

                <!-- Vista Específica -->
                <?= $content ?>
            </main>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 1. VIDEO LIGHTBOX MODAL FLOTANTE (FASE 1: CERO PESTAÑAS EXTERNAS)          -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="videoLightboxModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content video-lightbox-content">
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title fw-semibold text-white d-flex align-items-center gap-2" id="videoLightboxTitle">
                        <span class="badge bg-emerald p-1 px-2">Demo</span> Video de Sustentación
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="video-lightbox-responsive" id="videoLightboxContainer">
                        <!-- Iframe o video player inyectado dinámicamente por app.js -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 2. COMMAND PALETTE (CTRL + K SPOTLIGHT) (FASE 3)                          -->
    <!-- ========================================================================= -->
    <div class="command-palette-backdrop" id="commandPaletteBackdrop">
        <div class="command-palette-card">
            <div class="command-palette-header">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-secondary">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" id="commandPaletteInput" class="command-palette-input" placeholder="Buscar proyecto, desarrollador, sede o hitos... (ESC para salir)" autocomplete="off">
                <span class="badge bg-dark border border-secondary text-secondary">ESC</span>
            </div>
            <div class="command-palette-results" id="commandPaletteResults">
                <div class="p-3 text-secondary small text-center">Escribe para buscar en tiempo real...</div>
            </div>
            <div class="command-palette-footer d-flex justify-content-between align-items-center px-3 py-2 border-top border-secondary border-opacity-25 text-secondary" style="font-size: 0.72rem;">
                <span><kbd class="bg-dark text-white border border-secondary">↑</kbd> <kbd class="bg-dark text-white border border-secondary">↓</kbd> Navegar</span>
                <span><kbd class="bg-dark text-white border border-secondary">↵</kbd> Abrir</span>
                <span><kbd class="bg-dark text-white border border-secondary">Ctrl</kbd> + <kbd class="bg-dark text-white border border-secondary">K</kbd> Alternar</span>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 4. SUITE DE COMUNICACIÓN E INTERCONEXIÓN DEVIOZ (CHAT, DOCK, MEET)      -->
    <!-- ========================================================================= -->
    <?= View::partial('partials/communication-suite') ?>

    <!-- ========================================================================= -->
    <!-- 5. Devioz SIDEPANEL SLIDER (CAJÓN DE INSPECCIÓN RÁPIDA)  -->
    <!-- ========================================================================= -->
    <?= View::partial('partials/sidepanel') ?>

    <!-- ========================================================================= -->
    <!-- 6. SELECTOR DE TEMAS VISUALES Devioz                                -->
    <!-- ========================================================================= -->
    <?= View::partial('partials/theme-modal', ['customWallpapers' => $customWallpapers]) ?>


    <!-- Bootstrap 5.3.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

    <!-- SortableJS para Drag & Drop en Kanban -->
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>

    <!-- Chart.js para Estadísticas de Dashboard -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

    <!-- Canvas Confetti para Celebraciones de Aprobación -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>

    <!-- JavaScript Vanilla de la Aplicación -->
    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
