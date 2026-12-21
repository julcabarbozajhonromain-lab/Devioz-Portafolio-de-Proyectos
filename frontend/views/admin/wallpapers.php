<?php

declare(strict_types=1);
/** @var string|null $wallpaperPath */
/** @var bool $settingsTableAvailable */
?>
<section class="card-custom p-4" style="max-width: 760px;">
    <div class="mb-4">
        <h1 class="h4 fw-bold mb-1">Fondos del sistema</h1>
        <p class="text-secondary mb-0">Sube una imagen para usarla como fondo global de <?= e(app_name()) ?>.</p>
    </div>

    <?php if (empty($settingsTableAvailable)): ?>
        <div class="alert alert-warning" role="alert">
            Falta preparar la configuración del sistema. Aplica la migración <code>2026_11_26_system_settings_wallpaper.sql</code> y vuelve a cargar esta página.
        </div>
    <?php endif; ?>

    <?php if (!empty($wallpaperPath)): ?>
        <div class="mb-4">
            <div class="small fw-semibold mb-2">Fondo actual</div>
            <img src="<?= e(asset(ltrim($wallpaperPath, '/'))) ?>" alt="Fondo global actual" class="w-100 rounded-3" style="height: 220px; object-fit: cover;">
        </div>
    <?php endif; ?>

    <form action="<?= url('/admin/wallpapers') ?>" method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label for="systemWallpaper" class="form-label fw-semibold">Seleccionar fondo</label>
        <input class="form-control mb-2" id="systemWallpaper" name="wallpaper" type="file" accept="image/jpeg,image/png,image/webp" required>
        <div class="form-text mb-3">Formatos: JPG, PNG o WEBP. Tamaño máximo: 8 MB. El archivo se guarda en el almacenamiento del sistema.</div>
        <button class="btn btn-brand" type="submit"><i class="fa-solid fa-upload me-2"></i>Subir y aplicar</button>
    </form>
</section>
