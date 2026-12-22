<?php

declare(strict_types=1);

/**
 * Devioz Store — Modal Selector de Temas Visuales
 * Selector de temas y fondos personalizables de Devioz Store
 */
?>
<div class="modal fade" id="deviozThemeModal" tabindex="-1" aria-labelledby="deviozThemeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered devioz-theme-modal-dialog">
        <div class="modal-content devioz-theme-modal-content">

            <!-- Cabecera del Modal Estilo Devioz -->
            <div class="devioz-theme-modal-header">
                <h5 class="devioz-theme-modal-title" id="deviozThemeModalLabel">Temas visuales y apariencia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <!-- Barra de Modo (Claro/Oscuro) y Color de Acento compatible con cualquier fondo -->
            <div class="devioz-appearance-bar px-4 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <span class="small fw-semibold text-secondary">Superficie:</span>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Modo de interfaz">
                        <button type="button" class="btn btn-outline-secondary js-ui-mode-btn" data-ui-mode="light">
                            <i class="fa-regular fa-sun me-1" aria-hidden="true"></i>Claro
                        </button>
                        <button type="button" class="btn btn-outline-secondary js-ui-mode-btn" data-ui-mode="dark">
                            <i class="fa-regular fa-moon me-1" aria-hidden="true"></i>Oscuro
                        </button>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="small fw-semibold text-secondary">Color:</span>
                    <div class="d-flex align-items-center gap-2" role="group" aria-label="Color de acento">
                        <button type="button" class="devioz-accent-dot js-accent-dot" data-accent-key="lime" title="Lima Corporativo (Predeterminado)" aria-label="Lima Corporativo" style="--dot-color:#84CC16;"></button>
                        <button type="button" class="devioz-accent-dot js-accent-dot" data-accent-key="emerald" title="Esmeralda" aria-label="Esmeralda" style="--dot-color:#10B981;"></button>
                        <button type="button" class="devioz-accent-dot js-accent-dot" data-accent-key="ocean" title="Océano" aria-label="Océano" style="--dot-color:#0EA5E9;"></button>
                        <button type="button" class="devioz-accent-dot js-accent-dot" data-accent-key="indigo" title="Índigo" aria-label="Índigo" style="--dot-color:#4F46E5;"></button>
                        <button type="button" class="devioz-accent-dot js-accent-dot" data-accent-key="amber" title="Ámbar" aria-label="Ámbar" style="--dot-color:#F59E0B;"></button>
                        <button type="button" class="devioz-accent-dot js-accent-dot" data-accent-key="rose" title="Rubí" aria-label="Rubí" style="--dot-color:#E11D48;"></button>
                    </div>
                </div>
            </div>

            <!-- Galería de Temas Visuales en Cuadrícula 4 Columnas -->
            <div class="devioz-theme-grid" id="deviozThemesGrid">

                <?php if (!empty($customWallpapers) && is_array($customWallpapers)): ?>
                    <?php foreach ($customWallpapers as $wp): ?>
                        <div class="devioz-theme-card wallpaper-custom-card"
                             data-theme-key="<?= e($wp['key']) ?>"
                             data-wallpaper-url="<?= e($wp['url']) ?>"
                             title="<?= e($wp['name']) ?>"
                             style="background-image: url('<?= e($wp['url']) ?>');">
                            <span class="devioz-theme-badge-default"><?= !empty($wp['is_default']) ? 'Fondo del sistema' : e($wp['name']) ?></span>
                            <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <!-- 0. Corporativo Oscuro (Por defecto) -->
                <div class="devioz-theme-card active"
                     data-theme-key="corporate-dark"
                     title="Corporativo Oscuro Devioz Store (Por defecto)"
                     style="background: linear-gradient(145deg, #111318 0%, #181B20 60%, #20242B 100%); border: 1px solid #30363F;">
                    <span class="devioz-theme-badge-default" style="background:#84CC16; color:#111318;">Por defecto</span>
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

                <!-- Fila 1 -->
                <!-- 1. Amanecer en el Prado (Meadow Tree) -->
                <div class="devioz-theme-card"
                     data-theme-key="meadow"
                     title="Amanecer en el Prado"
                     style="background-image: url('<?= asset('images/wallpapers/meadow.webp') ?>');">
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

                <!-- 2. Saturno Video (Fluid Purple) -->
                <div class="devioz-theme-card"
                     data-theme-key="saturn"
                     title="Saturno (video)"
                     style="background-image: url('<?= asset('images/wallpapers/saturn.webp') ?>');">
                    <div class="devioz-theme-play-btn"><i class="fa-solid fa-play"></i></div>
                    <span class="devioz-theme-video-title">Saturno (video)</span>
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

                <!-- 3. Bosque Halloween -->
                <div class="devioz-theme-card"
                     data-theme-key="halloween"
                     title="Bosque Encantado Halloween"
                     style="background-image: url('<?= asset('images/wallpapers/halloween.webp') ?>');">
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

                <!-- 4. Bosque Nevado -->
                <div class="devioz-theme-card"
                     data-theme-key="winter"
                     title="Bosque Nevado Invernal"
                     style="background-image: url('<?= asset('images/wallpapers/winter.webp') ?>');">
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

                <!-- Fila 2 -->
                <!-- 5. Flor Cósmica Cristal -->
                <div class="devioz-theme-card"
                     data-theme-key="vibecode"
                     title="Flor Cósmica de Cristal"
                     style="background: radial-gradient(at 85% 15%, #6366f1 0px, transparent 55%), radial-gradient(at 15% 85%, #10B981 0px, transparent 55%), linear-gradient(135deg, #090e24 0%, #151b45 50%, #201a4e 100%);">
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

                <!-- 6. Nebulosa Púrpura -->
                <div class="devioz-theme-card"
                     data-theme-key="nebula"
                     title="Nebulosa Púrpura"
                     style="background-image: url('<?= asset('images/wallpapers/nebula.webp') ?>');">
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

                <!-- 7. Medusa de Cristal Video -->
                <div class="devioz-theme-card"
                     data-theme-key="jellyfish"
                     title="Medusa de Cristal (video)"
                     style="background-image: url('<?= asset('images/wallpapers/jellyfish.webp') ?>');">
                    <div class="devioz-theme-play-btn"><i class="fa-solid fa-play"></i></div>
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

                <!-- 8. Tierra desde el Espacio -->
                <div class="devioz-theme-card"
                     data-theme-key="earth"
                     title="Tierra desde el Espacio"
                     style="background-image: url('<?= asset('images/wallpapers/earth.webp') ?>');">
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

                <!-- Fila 3 -->
                <!-- 9. Lago Primaveral Sakura -->
                <div class="devioz-theme-card"
                     data-theme-key="spring"
                     title="Lago Primaveral Sakura"
                     style="background-image: url('<?= asset('images/wallpapers/spring.webp') ?>');">
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

                <!-- 10. Rocío en el Césped -->
                <div class="devioz-theme-card"
                     data-theme-key="meadow-dew"
                     title="Rocío en el Césped"
                     style="background-image: url('<?= asset('images/wallpapers/meadow-dew.webp') ?>');">
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

                <!-- 11. Seda Azul Marina Video -->
                <div class="devioz-theme-card"
                     data-theme-key="ocean-silk"
                     title="Seda Azul Marina (video)"
                     style="background-image: url('<?= asset('images/wallpapers/ocean-silk.webp') ?>');">
                    <div class="devioz-theme-play-btn"><i class="fa-solid fa-play"></i></div>
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

                <!-- 12. Onda Azul -->
                <div class="devioz-theme-card"
                     data-theme-key="devioz-blue"
                     title="Onda Azul"
                     style="background-image: url('<?= asset('images/wallpapers/devioz-blue.webp') ?>');">
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

                <!-- Fila 4 -->
                <!-- 13. Lago Alpino en Otoño -->
                <div class="devioz-theme-card"
                     data-theme-key="autumn"
                     title="Lago Alpino en Otoño"
                     style="background-image: url('<?= asset('images/devioz-bg-hd.webp') ?>');">
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

                <!-- 14. Cyber Dark Espacial -->
                <div class="devioz-theme-card"
                     data-theme-key="cyber"
                     title="Cyber Dark Espacial"
                     style="background: radial-gradient(at 50% 0%, #1e3a8a 0px, transparent 70%), linear-gradient(180deg, #070a1e 0%, #03040c 100%);">
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

                <!-- 15. Aurora Boreal -->
                <div class="devioz-theme-card"
                     data-theme-key="aurora"
                     title="Aurora Boreal Esmeralda"
                     style="background-image: url('<?= asset('images/wallpapers/aurora.webp') ?>');">
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

                <!-- 16. Minimal Light Slate -->
                <div class="devioz-theme-card"
                     data-theme-key="light"
                     title="Minimal Light Gris Perla"
                     style="background: linear-gradient(135deg, #E2E8F0 0%, #EDF2F7 50%, #CBD5E1 100%);">
                    <span class="devioz-theme-check-icon"><i class="fa-solid fa-check"></i></span>
                </div>

            </div>

            <!-- Pie del Modal Oficial Devioz -->
            <div class="devioz-theme-modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="deviozResetThemeModalBtn">
                    <i class="fa-solid fa-rotate-left me-1" aria-hidden="true"></i>Restablecer
                </button>

                <!-- Botones de Acción -->
                <div class="d-flex align-items-center gap-3 ms-auto flex-wrap">
                    <button type="button" class="btn btn-devioz-save" id="deviozSaveThemeBtn">
                        GUARDAR
                    </button>
                    <button type="button" class="btn btn-devioz-modal-link" data-bs-dismiss="modal">
                        CANCELAR
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>
