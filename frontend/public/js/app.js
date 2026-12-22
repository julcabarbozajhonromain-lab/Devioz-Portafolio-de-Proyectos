/**
 * DEVIOZ STORE — JavaScript Enterprise Suite v3.0 (Devioz UI/UX Architecture)
 * Video Lightbox, Reels (Shorts), Command Palette (Ctrl+K), Modales & Kanban
 */

// Helper para resolución de URLs base (compatible con carpetas raíz y subdirectorios de XAMPP/cPanel)
const appBaseMeta = document.querySelector('meta[name="app-url"]')?.getAttribute('content') || '';
function apiFetchHeaders(extra = {}) {
    return {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...extra
    };
}

async function readApiResponse(response) {
    const contentType = response.headers.get('content-type') || '';
    if (!contentType.toLowerCase().includes('application/json')) {
        if (response.redirected && response.url.toLowerCase().includes('/login')) {
            throw new Error('Tu sesión expiró. Inicia sesión nuevamente; el mensaje no se envió.');
        }
        throw new Error(`El servidor respondió con formato inesperado (HTTP ${response.status}). Recarga la página y vuelve a intentarlo.`);
    }
    try {
        return await response.json();
    } catch (e) {
        throw new Error('Respuesta inválida del servidor. No se pudo decodificar el formato JSON.');
    }
}

function repairChatText(value) {
    let text = String(value ?? '');
    if (!/[ÃÂâðï]/.test(text)) return text;
    const cp1252 = { '€': 0x80, '‚': 0x82, 'ƒ': 0x83, '„': 0x84, '…': 0x85, '†': 0x86, '‡': 0x87, 'ˆ': 0x88, '‰': 0x89, 'Š': 0x8a, '‹': 0x8b, 'Œ': 0x8c, 'Ž': 0x8e, '‘': 0x91, '’': 0x92, '“': 0x93, '”': 0x94, '•': 0x95, '–': 0x96, '—': 0x97, '˜': 0x98, '™': 0x99, 'š': 0x9a, '›': 0x9b, 'œ': 0x9c, 'ž': 0x9e, 'Ÿ': 0x9f };
    try {
        const decoder = new TextDecoder('utf-8', { fatal: true });
        for (let pass = 0; pass < 2; pass++) {
            if (!/[ÃÂâðï]/.test(text)) break;
            const bytes = Uint8Array.from(Array.from(text, char => {
                const point = char.codePointAt(0);
                if (point <= 0xff) return point;
                return cp1252[char] ?? point;
            }));
            try { text = decoder.decode(bytes); } catch { break; }
        }
    } catch { /* Keep original text if the browser lacks TextDecoder. */ }
    return text;
}

function renderChatMarkdown(value) {
    const escape = text => text.replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
    const source = repairChatText(value).replace(/\r\n?/g, '\n');
    const blocks = [];
    const protectedText = source.replace(/```([^\n`]*)\n([\s\S]*?)```/g, (_, language, code) => {
        const html = `<pre><code${language.trim() ? ` class="language-${escape(language.trim())}"` : ''}>${escape(code.replace(/\n$/, ''))}</code></pre>`;
        blocks.push(html);
        return `\u0000${blocks.length - 1}\u0000`;
    });
    const inline = text => escape(text)
        .replace(/`([^`]+)`/g, '<code>$1</code>')
        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        .replace(/__(.+?)__/g, '<strong>$1</strong>')
        .replace(/(?<!\*)\*([^*\n]+)\*(?!\*)/g, '<em>$1</em>')
        .replace(/(?<!_)_([^_\n]+)_(?!_)/g, '<em>$1</em>');
    const lines = protectedText.split('\n');
    const output = [];
    let paragraph = [], listType = null;
    const flushParagraph = () => { if (paragraph.length) output.push(`<p>${paragraph.map(inline).join('<br>')}</p>`); paragraph = []; };
    const closeList = () => { if (listType) { output.push(`</${listType}>`); listType = null; } };
    for (const line of lines) {
        const fence = line.match(/^\u0000(\d+)\u0000$/);
        if (fence) { flushParagraph(); closeList(); output.push(blocks[Number(fence[1])]); continue; }
        const heading = line.match(/^\s{0,3}(#{1,6})\s+(.+)$/);
        if (heading) { flushParagraph(); closeList(); const level = heading[1].length; output.push(`<h${level}>${inline(heading[2])}</h${level}>`); continue; }
        const item = line.match(/^\s*(?:([-*+•])\s+|(\d+)[.)]\s+)(.+)$/);
        if (item) {
            flushParagraph();
            const type = item[2] ? 'ol' : 'ul';
            if (listType !== type) { closeList(); output.push(`<${type}>`); listType = type; }
            output.push(`<li>${inline(item[3])}</li>`); continue;
        }
        if (!line.trim()) { flushParagraph(); closeList(); continue; }
        closeList(); paragraph.push(line);
    }
    flushParagraph(); closeList();
    return output.join('').replace(/\u0000(\d+)\u0000/g, (_, index) => blocks[Number(index)] || '');
}

function appUrl(path) {
    if (!path) return '';
    if (path.startsWith('http://') || path.startsWith('https://')) return path;
    const cleanBase = appBaseMeta.replace(/\/+$/, '');
    const cleanPath = path.replace(/^\/+/, '');
    return cleanBase ? `${cleanBase}/${cleanPath}` : `/${cleanPath}`;
}

// Interceptor HTTP Global para peticiones Fetch (Captura de errores 401 - Sesión Expirada)
const _originalFetch = window.fetch;
window.fetch = async function(...args) {
    try {
        const response = await _originalFetch.apply(this, args);
        if (response.status === 401) {
            if (!window.location.pathname.includes('/login')) {
                window.location.href = appUrl('/login?session_expired=1');
            }
        }
        return response;
    } catch (error) {
        throw error;
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const initializers = [
        ['Theme', initTheme],
        ['EscapeBack', initEscapeBack],
        ['WallpaperCustomizer', initWallpaperCustomizer],
        ['ResponsiveTopbarNav', initResponsiveTopbarNav],
        ['Sidebar', initSidebar],
        ['SidebarCollapse', initSidebarCollapse],
        ['FlashAutoDismiss', initFlashAutoDismiss],
        ['KanbanSortable', initKanbanSortable],
        ['FileUploadPreviews', initFileUploadPreviews],
        ['ConfirmDialogs', initConfirmDialogs],
        ['CopyButtons', initCopyButtons],
        ['StatsChart', initStatsChart],
        ['PeriodDropdown', initDeviozPeriodDropdown],
        ['VideoLightbox', initVideoLightbox],
        ['CommandPalette', initCommandPalette],
        ['ReelsInteractions', initReelsInteractions],
        ['LoungeInteractive', initLoungeInteractive],
        ['DeviozSuite', initDeviozSuite],
        ['ReactiveLiveSearch', initReactiveLiveSearch],
        ['LinkPreviewListeners', initLinkPreviewListeners],
        ['SidePanel', initSidePanel],
        ['DeviozMessenger', initDeviozMessenger],
        ['PwaServiceWorker', initPwaServiceWorker],
        ['CheckCelebration', checkForCelebration]
    ];

    initializers.forEach(([name, fn]) => {
        try {
            if (typeof fn === 'function') fn();
        } catch (e) {
            console.warn(`[${window.APP_NAME || 'Devioz Store'}] Error inicializando módulo ${name}:`, e);
        }
    });
});

function initEscapeBack() {
    document.addEventListener('input', event => {
        const form = event.target.closest('form');
        if (form) form.dataset.escapeDirty = 'true';
    });
    document.addEventListener('submit', event => {
        const form = event.target.closest('form');
        if (form) form.dataset.escapeDirty = 'false';
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || event.defaultPrevented) return;
        const target = event.target;
        if (target instanceof HTMLElement && (target.isContentEditable || target.matches('input, textarea, select'))) return;
        if (document.querySelector('.modal.show, .offcanvas.show, #commandPaletteBackdrop.active, #deviozSidepanelSlider.active, #deviozChatDrawer.active')) return;

        const dirtyForm = [...document.forms].find(form => form.dataset.escapeDirty === 'true');
        if (dirtyForm && !window.confirm('Hay cambios sin guardar. ¿Deseas salir de esta pantalla?')) return;

        const previous = document.referrer;
        if (previous && new URL(previous).origin === window.location.origin && window.history.length > 1) {
            window.history.back();
        } else {
            window.location.href = appUrl('/dashboard');
        }
    });
}

/**
 * 1. Control del Tema Corporativo (Devioz Light por defecto)
 */
function getAppearanceDefaults() {
    const cfg = window.DEVIOZ_APPEARANCE_DEFAULTS || {};
    return {
        wallpaper: typeof cfg.wallpaper === 'string' && cfg.wallpaper ? cfg.wallpaper : 'corporate-dark',
        surface: cfg.surface === 'light' ? 'light' : 'dark',
        accent: typeof cfg.accent === 'string' && cfg.accent ? cfg.accent : 'lime',
    };
}

function getUserPrefPrefix() {
    const uid = String(document.body?.dataset?.userId || window.DEVIOZ_USER_ID || '0');
    const scope = String(document.body?.dataset?.appScope || window.DEVIOZ_APP_SCOPE || 'root');
    return `devioz_${scope}_u${uid}_`;
}

function readUserPref(baseKey, fallback = null) {
    const val = localStorage.getItem(getUserPrefPrefix() + baseKey);
    return val !== null ? val : fallback;
}

function writeUserPref(baseKey, value) {
    localStorage.setItem(getUserPrefPrefix() + baseKey, value);
}

function initTheme() {
    const defaults = getAppearanceDefaults();
    const htmlElement = document.documentElement;
    const savedMode = readUserPref('devioz_ui_mode', defaults.surface);
    const uiMode = savedMode === 'light' ? 'light' : 'dark';
    const savedAccent = readUserPref('devioz_accent_color', defaults.accent) || defaults.accent;
    htmlElement.setAttribute('data-theme', uiMode);
    htmlElement.setAttribute('data-accent', savedAccent);
}

function initPwaServiceWorker() {
    const isSecure = window.location.protocol === 'https:'
        || window.location.hostname === 'localhost'
        || window.location.hostname === '127.0.0.1';

    if ('serviceWorker' in navigator && isSecure) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register(appUrl('/sw.js')).catch((err) => {
                console.warn('No se pudo registrar el Service Worker PWA:', err);
            });
        }, { once: true });
    }

    const topbarInstallBtn = document.getElementById('pwaInstallTopbarBtn');
    const menuInstallBtn = document.getElementById('pwaInstallMenuBtn');
    const menuInstallBadge = document.getElementById('pwaInstallMenuBadge');
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent || '');

    let deferredPrompt = null;

    if (isStandalone) {
        topbarInstallBtn?.classList.add('d-none');
        if (menuInstallBadge) {
            menuInstallBadge.textContent = 'Instalada';
            menuInstallBadge.className = 'badge bg-secondary px-2 py-1';
        }
        return;
    }

    if (isIos && topbarInstallBtn) {
        topbarInstallBtn.classList.remove('d-none');
        topbarInstallBtn.classList.add('d-inline-flex');
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredPrompt = event;
        if (topbarInstallBtn) {
            topbarInstallBtn.classList.remove('d-none');
            topbarInstallBtn.classList.add('d-inline-flex');
        }
    });

    const triggerInstall = async () => {
        if (deferredPrompt) {
            deferredPrompt.prompt();
            const choice = await deferredPrompt.userChoice;
            deferredPrompt = null;
            if (choice?.outcome === 'accepted') {
                topbarInstallBtn?.classList.add('d-none');
                topbarInstallBtn?.classList.remove('d-inline-flex');
            }
            return;
        }
        if (isIos) {
            const msg = 'En iPhone/iPad: toca el botón Compartir y elige "Añadir a pantalla de inicio".';
            if (typeof window.showToast === 'function') window.showToast(msg, 'info');
            else alert(msg);
            return;
        }
        const fallbackMsg = `Abre el menú de tu navegador y selecciona "Instalar ${window.APP_NAME || 'Devioz Store'}" o "Añadir a pantalla de inicio".`;
        if (typeof window.showToast === 'function') window.showToast(fallbackMsg, 'info');
        else alert(fallbackMsg);
    };

    topbarInstallBtn?.addEventListener('click', triggerInstall);
    menuInstallBtn?.addEventListener('click', triggerInstall);

    window.addEventListener('appinstalled', () => {
        deferredPrompt = null;
        topbarInstallBtn?.classList.add('d-none');
        topbarInstallBtn?.classList.remove('d-inline-flex');
        if (menuInstallBadge) {
            menuInstallBadge.textContent = 'Instalada';
            menuInstallBadge.className = 'badge bg-secondary px-2 py-1';
        }
        if (typeof window.showToast === 'function') {
            window.showToast(`¡${window.APP_NAME || 'Devioz Store'} instalada correctamente!`, 'success');
        }
    });
}

function initWallpaperCustomizer() {
    const defaults = getAppearanceDefaults();
    const themeModalEl = document.getElementById('deviozThemeModal');
    const builtInThemeKeys = [
        'corporate-dark', 'vibecode', 'meadow', 'saturn', 'halloween', 'winter',
        'nebula', 'jellyfish', 'earth', 'spring', 'meadow-dew',
        'ocean-silk', 'devioz-blue', 'autumn', 'cyber', 'aurora', 'light'
    ];

    // Mapa de todos los fondos personalizados subidos: { "custom-wp_xxx": "https://.../uploads/wallpapers/..." }
    let customWallpaperMap = {};
    try {
        const parsed = JSON.parse(document.body.dataset.customWallpapers || '{}');
        if (parsed && typeof parsed === 'object') {
            Object.entries(parsed).forEach(([key, url]) => {
                if (typeof key === 'string' && typeof url === 'string' && url.trim() !== '') {
                    customWallpaperMap[key] = url.trim();
                }
            });
        }
    } catch (_) {
        customWallpaperMap = {};
    }

    const globalWallpaperUrl = (document.body.dataset.globalWallpaper || '').trim();
    const globalWallpaperKey = (document.body.dataset.globalWallpaperKey || '').trim();
    if (globalWallpaperUrl && !customWallpaperMap['custom-global']) {
        customWallpaperMap['custom-global'] = globalWallpaperUrl;
    }

    const customThemeKeys = Object.keys(customWallpaperMap);
    const allThemeKeys = [...builtInThemeKeys, ...customThemeKeys];
    const hasGlobalWallpaper = Boolean(globalWallpaperUrl && globalWallpaperKey);

    // Precedencia: si existe una preferencia individual explícita (themeOverride), se respeta siempre.
    const lastKnownGlobalKey = readUserPref('devioz_last_global_wallpaper_key', '') || '';
    const isNewGlobalWallpaper = hasGlobalWallpaper && globalWallpaperKey !== lastKnownGlobalKey;
    if (hasGlobalWallpaper) {
        writeUserPref('devioz_last_global_wallpaper_key', globalWallpaperKey);
    }

    const themeOverride = readUserPref('devioz_theme_override', 'false') === 'true';
    let savedTheme = readUserPref('devioz_visual_theme', null);
    if (savedTheme === 'custom-global' && globalWallpaperKey) {
        savedTheme = globalWallpaperKey;
    }

    let currentTheme;
    if (themeOverride && savedTheme && allThemeKeys.includes(savedTheme)) {
        currentTheme = savedTheme;
    } else if (hasGlobalWallpaper && (!themeOverride || isNewGlobalWallpaper)) {
        currentTheme = globalWallpaperKey;
    } else if (savedTheme && allThemeKeys.includes(savedTheme)) {
        currentTheme = savedTheme;
    } else {
        currentTheme = hasGlobalWallpaper ? globalWallpaperKey : defaults.wallpaper;
    }
    let currentUiMode = readUserPref('devioz_ui_mode', defaults.surface) === 'light' ? 'light' : 'dark';
    let currentAccent = readUserPref('devioz_accent_color', defaults.accent) || defaults.accent;
    let themeBeforeModal = currentTheme;
    let modeBeforeModal = currentUiMode;
    let accentBeforeModal = currentAccent;
    let modalSavedExplicitly = false;

    function syncPwaThemeColor(mode) {
        const meta = document.getElementById('pwaThemeColorMeta') || document.querySelector('meta[name="theme-color"]');
        if (meta) meta.setAttribute('content', mode === 'light' ? '#FFFFFF' : '#111318');
    }

    function applyUiMode(mode, persist = false) {
        const normalized = mode === 'light' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', normalized);
        syncPwaThemeColor(normalized);
        currentUiMode = normalized;
        if (persist) writeUserPref('devioz_ui_mode', normalized);
        document.querySelectorAll('.js-ui-mode-btn').forEach(btn => {
            const active = btn.getAttribute('data-ui-mode') === normalized;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-pressed', String(active));
        });
        if (typeof window.refreshDashboardChartTheme === 'function') window.refreshDashboardChartTheme();
    }

    function applyAccent(accentKey, persist = false) {
        const allowed = ['lime', 'emerald', 'ocean', 'indigo', 'amber', 'rose'];
        const normalized = allowed.includes(accentKey) ? accentKey : defaults.accent;
        document.documentElement.setAttribute('data-accent', normalized);
        currentAccent = normalized;
        if (persist) writeUserPref('devioz_accent_color', normalized);
        document.querySelectorAll('.js-accent-dot').forEach(dot => {
            const active = dot.getAttribute('data-accent-key') === normalized;
            dot.classList.toggle('active', active);
            dot.setAttribute('aria-pressed', String(active));
        });
        if (typeof window.refreshDashboardChartTheme === 'function') window.refreshDashboardChartTheme();
    }

    function applyTheme(themeKey, persist = false, markAsPersonalChoice = false) {
        if (!allThemeKeys.includes(themeKey)) {
            themeKey = hasGlobalWallpaper ? globalWallpaperKey : defaults.wallpaper;
        }

        const customUrl = customWallpaperMap[themeKey] || '';
        const isCustom = Boolean(customUrl);

        allThemeKeys.forEach(t => {
            document.body.classList.remove(`theme-${t}`);
            document.documentElement.classList.remove(`theme-${t}`);
        });
        document.body.classList.remove('theme-custom-global');
        document.documentElement.classList.remove('theme-custom-global');

        document.body.style.backgroundImage = '';
        document.body.style.backgroundAttachment = '';
        document.body.style.backgroundSize = '';
        document.body.style.backgroundPosition = '';
        document.body.classList.toggle('has-global-wallpaper', isCustom);

        if (isCustom) {
            const safeUrl = customUrl.replace(/"/g, '\\"');
            document.body.style.setProperty('--devioz-global-wallpaper', `url("${safeUrl}")`);
            document.body.classList.add('theme-custom-global');
            document.documentElement.classList.add('theme-custom-global');
        } else {
            document.body.style.removeProperty('--devioz-global-wallpaper');
            document.body.classList.add(`theme-${themeKey}`);
            document.documentElement.classList.add(`theme-${themeKey}`);
        }

        currentTheme = themeKey;
        if (persist) {
            writeUserPref('devioz_visual_theme', themeKey);
        }
        if (markAsPersonalChoice) writeUserPref('devioz_theme_override', 'true');

        // Sincronizar estado visual de tarjetas (tanto en modal como en pestañas de perfil)
        document.querySelectorAll('.devioz-theme-card, .theme-preview-card').forEach(c => {
            if (c.getAttribute('data-theme-key') === themeKey) {
                c.classList.add('active');
            } else {
                c.classList.remove('active');
            }
        });
    }

    // Aplicar tema, superficie y acento inicial (sin sobrescribir localStorage si no hay cambio explícito)
    applyTheme(currentTheme, false, false);
    applyUiMode(currentUiMode, false);
    applyAccent(currentAccent, false);

    // Manejador global para cualquier disparador del modal de temas (Perfil, Dropdown, Menú Más)
    const themeTriggers = document.querySelectorAll('[data-theme-modal-trigger], #popoverThemeToggle');
    themeTriggers.forEach(trigger => {
        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();

            themeBeforeModal = readUserPref('devioz_visual_theme', currentTheme) || currentTheme;
            modeBeforeModal = readUserPref('devioz_ui_mode', currentUiMode) || 'light';
            accentBeforeModal = readUserPref('devioz_accent_color', currentAccent) || 'emerald';
            modalSavedExplicitly = false;
            applyUiMode(modeBeforeModal, false);
            applyAccent(accentBeforeModal, false);

            // Cerrar cualquier dropdown de Bootstrap abierto para evitar colisiones de backdrop
            document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
                const toggle = menu.closest('.dropdown')?.querySelector('[data-bs-toggle="dropdown"]');
                if (toggle && window.bootstrap?.Dropdown) {
                    const inst = bootstrap.Dropdown.getInstance(toggle);
                    if (inst) inst.hide();
                } else {
                    menu.classList.remove('show');
                }
                const parentDropdown = menu.closest('.dropdown');
                if (parentDropdown) parentDropdown.classList.remove('show');
            });
            const moreBtn = document.getElementById('topbarMoreNavBtn');
            if (moreBtn) moreBtn.setAttribute('aria-expanded', 'false');

            if (themeModalEl && window.bootstrap?.Modal) {
                const modal = bootstrap.Modal.getOrCreateInstance(themeModalEl);
                modal.show();
            }
        });
    });

    // Delegación de clic en tarjetas de temas (en Modal previsualiza; en Perfil guarda directo)
    document.addEventListener('click', (e) => {
        const card = e.target.closest('.devioz-theme-card, .theme-preview-card');
        if (card) {
            const themeKey = card.getAttribute('data-theme-key');
            if (themeKey) {
                const insideModal = Boolean(card.closest('#deviozThemeModal'));
                applyTheme(themeKey, !insideModal, !insideModal);
            }
            return;
        }
        const modeBtn = e.target.closest('.js-ui-mode-btn');
        if (modeBtn) {
            const mode = modeBtn.getAttribute('data-ui-mode') || 'light';
            const insideModal = Boolean(modeBtn.closest('#deviozThemeModal'));
            applyUiMode(mode, !insideModal);
            return;
        }
        const accentDot = e.target.closest('.js-accent-dot');
        if (accentDot) {
            const accentKey = accentDot.getAttribute('data-accent-key') || 'emerald';
            const insideModal = Boolean(accentDot.closest('#deviozThemeModal'));
            applyAccent(accentKey, !insideModal);
        }
    });

    // Botón GUARDAR estilo Devioz
    const saveBtn = document.getElementById('deviozSaveThemeBtn');
    if (saveBtn) {
        saveBtn.addEventListener('click', () => {
            applyTheme(currentTheme, true, true);
            applyUiMode(currentUiMode, true);
            applyAccent(currentAccent, true);
            themeBeforeModal = currentTheme;
            modeBeforeModal = currentUiMode;
            accentBeforeModal = currentAccent;
            modalSavedExplicitly = true;
            if (themeModalEl && window.bootstrap?.Modal) {
                const modal = bootstrap.Modal.getInstance(themeModalEl);
                if (modal) modal.hide();
            }
            if (typeof window.showToast === 'function') {
                window.showToast('Apariencia y fondo guardados exitosamente', 'success');
            }
        });
    }

    function resetAppearanceDefaults(closeModal = false) {
        applyTheme(defaults.wallpaper, true, true);
        applyUiMode(defaults.surface, true);
        applyAccent(defaults.accent, true);
        themeBeforeModal = defaults.wallpaper;
        modeBeforeModal = defaults.surface;
        accentBeforeModal = defaults.accent;
        modalSavedExplicitly = true;
        if (closeModal && themeModalEl && window.bootstrap?.Modal) {
            const modal = bootstrap.Modal.getInstance(themeModalEl);
            if (modal) modal.hide();
        }
        if (typeof window.showToast === 'function') {
            window.showToast('Se restableció el tema corporativo predeterminado.', 'success');
        }
    }

    const resetThemeBtn = document.getElementById('resetVisualThemeBtn');
    if (resetThemeBtn) {
        resetThemeBtn.addEventListener('click', () => resetAppearanceDefaults(false));
    }

    const resetModalBtn = document.getElementById('deviozResetThemeModalBtn');
    if (resetModalBtn) {
        resetModalBtn.addEventListener('click', () => resetAppearanceDefaults(false));
    }

    const wallpaperInput = document.getElementById('globalWallpaperInput');
    const wallpaperUploadForm = document.getElementById('globalWallpaperUploadForm');
    if (wallpaperInput && wallpaperUploadForm) {
        wallpaperInput.addEventListener('change', () => {
            const file = wallpaperInput.files?.[0];
            if (!file) return;
            const maxBytes = Number(wallpaperUploadForm.elements.MAX_FILE_SIZE?.value || 0);
            if (maxBytes && file.size > maxBytes) {
                wallpaperInput.value = '';
                if (typeof window.showToast === 'function') window.showToast('La imagen supera el límite permitido por el servidor.', 'error');
                return;
            }
            wallpaperUploadForm.requestSubmit();
        });
    }

    // Botón CANCELAR estilo Devioz: revierte vista previa si no se guardó explícitamente
    if (themeModalEl) {
        themeModalEl.addEventListener('hidden.bs.modal', () => {
            if (!modalSavedExplicitly) {
                applyTheme(themeBeforeModal, false, false);
                applyUiMode(modeBeforeModal, false);
                applyAccent(accentBeforeModal, false);
            }
            modalSavedExplicitly = false;
        });
    }


}

/**
 * 1.1 Navegación Dinámica Responsive Devioz (Colapso Inteligente en "Más ▾")
 * Al hacer zoom o en resoluciones menores, consume los elementos que no entran hacia "Más ▾".
 * Al reducir el zoom o agrandar la pantalla, los suelta de regreso inmediatamente.
 * Además, garantiza apertura y cierre 100% confiable del menú desplegable "Más ▾".
 */
function initResponsiveTopbarNav() {
    const navContainer = document.getElementById('topbarHorizontalNav');
    const itemsWrapper = document.getElementById('topbarVisibleNavItems');
    const moreDropdown = document.getElementById('topbarMoreNavDropdown');
    const moreDropdownMenu = document.getElementById('topbarMoreDropdownMenu');
    const dynamicItemsContainer = document.getElementById('topbarMoreDynamicItems');
    const dynamicDivider = document.getElementById('topbarMoreDivider');
    const moreBtn = document.getElementById('topbarMoreNavBtn');
    const topbar = document.querySelector('.topbar');
    const leftArea = document.getElementById('topbarLeftArea');
    const rightArea = document.getElementById('topbarRightArea');

    if (!navContainer || !itemsWrapper || !moreDropdown || !moreDropdownMenu || !dynamicItemsContainer || !moreBtn) return;

    const originalItems = Array.from(itemsWrapper.querySelectorAll('.topbar-nav-pill-item'));
    if (!originalItems.length) return;

    // Almacenar metadatos y medir el ancho intrínseco natural de cada elemento
    const navData = originalItems.map(item => {
        const textSpan = item.querySelector('span');
        const label = textSpan ? textSpan.textContent.trim() : item.innerText.trim();
        // Medir ancho real inicial
        const rect = item.getBoundingClientRect();
        const measuredW = rect.width > 0 ? Math.ceil(rect.width) : Math.ceil(label.length * 8.5 + 34);
        return {
            element: item,
            id: item.getAttribute('data-nav-id') || '',
            label: item.getAttribute('data-nav-label') || label,
            icon: item.getAttribute('data-nav-icon') || 'fa-solid fa-circle',
            href: item.getAttribute('href') || '#',
            isActive: item.classList.contains('active'),
            naturalWidth: measuredW
        };
    });

    // Control de apertura y cierre del botón "Más ▾" (independiente y confiable)
    moreBtn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();

        const isOpen = moreDropdownMenu.classList.contains('show');

        // Cerrar otros dropdowns activos
        document.querySelectorAll('.dropdown-menu.show').forEach(m => {
            if (m !== moreDropdownMenu) {
                m.classList.remove('show');
                const p = m.closest('.dropdown');
                if (p) p.classList.remove('show');
            }
        });

        if (isOpen) {
            moreDropdownMenu.classList.remove('show');
            moreDropdown.classList.remove('show');
            moreBtn.setAttribute('aria-expanded', 'false');
        } else {
            moreDropdownMenu.classList.add('show');
            moreDropdown.classList.add('show');
            moreBtn.setAttribute('aria-expanded', 'true');
        }
    });

    // Cerrar al hacer clic fuera del menú
    document.addEventListener('click', (e) => {
        if (!moreDropdown.contains(e.target)) {
            moreDropdownMenu.classList.remove('show');
            moreDropdown.classList.remove('show');
            moreBtn.setAttribute('aria-expanded', 'false');
        }
    });

    // Cerrar al hacer clic en cualquier enlace del menú
    moreDropdownMenu.addEventListener('click', (e) => {
        if (e.target.closest('a')) {
            moreDropdownMenu.classList.remove('show');
            moreDropdown.classList.remove('show');
            moreBtn.setAttribute('aria-expanded', 'false');
        }
    });

    function getAvailableNavWidth() {
        if (!topbar || !rightArea) return 0;
        const topbarW = topbar.getBoundingClientRect().width;
        const leftW = leftArea ? leftArea.getBoundingClientRect().width : 0;
        const rightW = rightArea.getBoundingClientRect().width;
        const moreW = moreBtn.getBoundingClientRect().width || 76;

        // Espacio físico disponible garantizado
        return Math.max(0, topbarW - leftW - rightW - moreW - 24);
    }

    let resizeDebounce = null;

    function recalculateNav() {
        // Asegurar que el botón Más esté disponible
        moreDropdown.style.display = 'inline-flex';

        const availableWidth = getAvailableNavWidth();
        if (availableWidth <= 0) return;

        let accumulatedWidth = 0;
        let overflowItems = [];
        let anyActiveOverflowed = false;

        navData.forEach(item => {
            const itemW = item.naturalWidth + 4; // Ancho natural + gap
            if (accumulatedWidth + itemW <= availableWidth) {
                accumulatedWidth += itemW;
                item.element.style.display = 'inline-flex';
            } else {
                item.element.style.display = 'none';
                overflowItems.push(item);
                if (item.isActive) {
                    anyActiveOverflowed = true;
                }
            }
        });

        // Actualizar los elementos dinámicos dentro de "Más ▾"
        dynamicItemsContainer.innerHTML = '';
        if (overflowItems.length > 0) {
            overflowItems.forEach(item => {
                const a = document.createElement('a');
                a.className = `devioz-more-item ${item.isActive ? 'active fw-bold' : ''}`;
                a.href = item.href;
                a.innerHTML = `<i class="${item.icon} text-primary me-2"></i><span>${item.label}</span>`;
                dynamicItemsContainer.appendChild(a);
            });
            if (dynamicDivider) dynamicDivider.classList.remove('d-none');
        } else {
            if (dynamicDivider) dynamicDivider.classList.add('d-none');
        }

        // Iluminar botón "Más" si contiene la página activa
        if (anyActiveOverflowed) {
            moreBtn.classList.add('active');
        } else {
            moreBtn.classList.remove('active');
        }
    }

    // Inicializaciones progresivas para absorber carga de tipografías
    requestAnimationFrame(recalculateNav);
    setTimeout(recalculateNav, 60);
    setTimeout(recalculateNav, 250);
    setTimeout(recalculateNav, 600);

    window.addEventListener('resize', () => {
        clearTimeout(resizeDebounce);
        resizeDebounce = setTimeout(recalculateNav, 30);
    });

    if (window.ResizeObserver && topbar) {
        const ro = new ResizeObserver(() => {
            clearTimeout(resizeDebounce);
            resizeDebounce = setTimeout(recalculateNav, 30);
        });
        ro.observe(topbar);
    }
}

/**
 * 2. Sidebar Colapsable y Responsive (Estilo ChatGPT)
 * Soporta alternancia fluida en escritorio y off-canvas en móviles, con atajo Ctrl + B
 */
function toggleDesktopSidebarCollapse() {
    const isNowCollapsed = !document.body.classList.contains('sidebar-collapsed');
    document.body.classList.toggle('sidebar-collapsed', isNowCollapsed);
    document.documentElement.classList.toggle('sidebar-collapsed', isNowCollapsed);
    localStorage.setItem('devioz_sidebar_collapsed', isNowCollapsed ? 'true' : 'false');
    updateSidebarCollapseUI(isNowCollapsed);
}

function updateSidebarCollapseUI(isCollapsed) {
    const tooltip = document.getElementById('sidebarToggleTooltip');
    const sidebarCollapseBtn = document.getElementById('sidebarCollapseBtn');
    const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
    const label = isCollapsed ? 'Abrir barra lateral (Ctrl+B)' : 'Cerrar barra lateral (Ctrl+B)';

    if (tooltip) {
        tooltip.textContent = isCollapsed ? 'Abrir barra lateral' : 'Cerrar barra lateral';
    }
    if (sidebarCollapseBtn) {
        sidebarCollapseBtn.setAttribute('title', label);
        sidebarCollapseBtn.setAttribute('aria-label', label);
        const icon = sidebarCollapseBtn.querySelector('i');
        if (icon) {
            icon.className = isCollapsed ? 'fa-solid fa-chevron-right' : 'fa-solid fa-chevron-left';
        }
    }
    if (sidebarToggleBtn) {
        sidebarToggleBtn.setAttribute('title', label);
        sidebarToggleBtn.setAttribute('aria-label', label);
    }
}

function initSidebar() {
    const sidebar = document.getElementById('mainSidebar');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const overlay = document.getElementById('sidebarOverlay');

    if (!sidebar) return;

    if (toggleBtn) {
        toggleBtn.addEventListener('click', (e) => {
            e.preventDefault();
            if (window.innerWidth >= 992) {
                toggleDesktopSidebarCollapse();
            } else {
                sidebar.classList.toggle('mobile-open');
                if (overlay) overlay.classList.toggle('active');
            }
        });
    }

    if (overlay) {
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('mobile-open');
            overlay.classList.remove('active');
        });
    }
}

function initSidebarCollapse() {
    const sidebarCollapseBtn = document.getElementById('sidebarCollapseBtn');

    // Sincronizar estado inicial desde localStorage
    const isCollapsed = localStorage.getItem('devioz_sidebar_collapsed') === 'true';
    if (isCollapsed && window.innerWidth >= 992) {
        document.body.classList.add('sidebar-collapsed');
        document.documentElement.classList.add('sidebar-collapsed');
        updateSidebarCollapseUI(true);
    } else {
        updateSidebarCollapseUI(false);
    }

    if (sidebarCollapseBtn) {
        sidebarCollapseBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (window.innerWidth < 992) {
                const sidebar = document.getElementById('mainSidebar');
                const overlay = document.getElementById('sidebarOverlay');
                if (sidebar) sidebar.classList.remove('mobile-open');
                if (overlay) overlay.classList.remove('active');
                updateSidebarCollapseUI(false);
            } else {
                toggleDesktopSidebarCollapse();
            }
        });
    }

    const sidebarHeader = document.getElementById('sidebarHeader');
    if (sidebarHeader) {
        sidebarHeader.addEventListener('click', (e) => {
            if (document.body.classList.contains('sidebar-collapsed')) {
                e.preventDefault();
                toggleDesktopSidebarCollapse();
            }
        });
    }

    // Atajo de teclado: Ctrl + B o Cmd + B
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
            const tag = document.activeElement?.tagName?.toLowerCase();
            if (tag === 'input' || tag === 'textarea' || document.activeElement?.isContentEditable) {
                return; // Evitar interferir si el usuario está escribiendo en un formulario
            }
            e.preventDefault();
            if (window.innerWidth >= 992) {
                toggleDesktopSidebarCollapse();
            } else {
                const sidebar = document.getElementById('mainSidebar');
                const overlay = document.getElementById('sidebarOverlay');
                if (sidebar) {
                    sidebar.classList.toggle('mobile-open');
                    if (overlay) overlay.classList.toggle('active');
                }
            }
        }
    });

    // Si el sidebar está en modo mini/colapsado y se hace clic en un grupo, expandir automáticamente
    document.querySelectorAll('.sidebar-group-toggle').forEach(btn => {
        btn.addEventListener('click', () => {
            if (document.body.classList.contains('sidebar-collapsed')) {
                toggleDesktopSidebarCollapse();
            }
        });
    });
}

/**
 * 4. Auto-ocultar Mensajes Flash tras 4 segundos
 */
function initFlashAutoDismiss() {
    const flashAlerts = document.querySelectorAll('.alert-flash');
    flashAlerts.forEach((alert) => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => alert.remove(), 400);
        }, 4000);
    });
}

/**
 * 5. Tablero Kanban con SortableJS y actualización asíncrona
 */
function initKanbanSortable() {
    const columns = document.querySelectorAll('.kanban-cards-wrapper');
    if (columns.length === 0 || typeof Sortable === 'undefined') return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    columns.forEach((column) => {
        new Sortable(column, {
            group: 'kanban',
            animation: 180,
            ghostClass: 'sortable-ghost',
            onEnd: function (evt) {
                const itemEl = evt.item;
                const projectId = itemEl.getAttribute('data-project-id');
                const targetColumn = evt.to;
                const newStatus = targetColumn.getAttribute('data-status');

                if (!projectId || !newStatus) return;

                fetch(appUrl(`/admin/review/${projectId}/status`), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ status: newStatus }),
                })
                    .then((res) => res.json())
                    .then((data) => {
                        if (!data.success) {
                            alert('No se pudo mover el proyecto al nuevo estado.');
                            window.location.reload();
                        } else {
                            if (newStatus === 'approved') {
                                triggerConfetti();
                            }
                            updateKanbanCounters();
                        }
                    })
                    .catch((err) => {
                        console.error('Error al actualizar estado:', err);
                        window.location.reload();
                    });
            },
        });
    });

    updateKanbanCounters();
}

function updateKanbanCounters() {
    document.querySelectorAll('.kanban-column').forEach((col) => {
        const countBadge = col.querySelector('.kanban-count, .ui-chevron-counter, .gl-col-counter');
        const cards = col.querySelectorAll('.kanban-card');
        if (countBadge) {
            countBadge.textContent = cards.length;
        }
    });
}

/**
 * 6. REPRODUCTOR DE VIDEO CINEMATOGRÁFICO EMBEBIDO (LIGHTBOX)
 */
function initVideoLightbox() {
    const modal = document.getElementById('videoLightboxModal');
    const container = document.getElementById('videoLightboxContainer');
    const titleEl = document.getElementById('videoLightboxTitle');

    if (!modal || !container) return;

    document.querySelectorAll('[data-video-url]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const rawUrl = btn.getAttribute('data-video-url');
            const projectTitle = btn.getAttribute('data-video-title') || 'Demostración de Software';

            if (!rawUrl) return;

            const embedHtml = parseVideoEmbed(rawUrl);
            container.innerHTML = embedHtml;
            if (titleEl) titleEl.textContent = projectTitle;

            const bsModal = new bootstrap.Modal(modal);
            bsModal.show();
        });
    });

    // Detener reproducción al cerrar el modal
    modal.addEventListener('hidden.bs.modal', () => {
        container.innerHTML = '';
    });
}

/**
 * Helper global para abrir el reproductor de video (Lightbox) desde cualquier componente
 */
window.openVideoLightbox = function(rawUrl, projectTitle) {
    const modal = document.getElementById('videoLightboxModal');
    const container = document.getElementById('videoLightboxContainer');
    const titleEl = document.getElementById('videoLightboxTitle');
    if (!modal || !container || !rawUrl) return;

    const embedHtml = parseVideoEmbed(rawUrl);
    container.innerHTML = embedHtml;
    if (titleEl) titleEl.textContent = projectTitle || 'Demostración de Software';

    const bsModal = bootstrap.Modal.getInstance(modal) || new bootstrap.Modal(modal);
    bsModal.show();
};

function parseVideoEmbed(url) {
    // 1. YouTube (Sin cookies publicitarias de DoubleClick para evitar errores de red)
    const ytMatch = url.match(/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=))([\w-]{11})/);
    if (ytMatch) {
        return `<iframe src="https://www.youtube-nocookie.com/embed/${ytMatch[1]}?autoplay=1&rel=0&modestbranding=1&iv_load_policy=3&playsinline=1" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen playsinline></iframe>`;
    }

    // 2. Loom
    const loomMatch = url.match(/loom\.com\/(?:share|embed)\/([a-zA-Z0-9]+)/);
    if (loomMatch) {
        return `<iframe src="https://www.loom.com/embed/${loomMatch[1]}?autoplay=1" allowfullscreen></iframe>`;
    }

    // 3. Vimeo
    const vimeoMatch = url.match(/vimeo\.com\/(?:channels\/(?:\w+\/)?|groups\/([^\/]*)\/videos\/|album\/(\d+)\/video\/|)(\d+)/);
    if (vimeoMatch) {
        return `<iframe src="https://player.vimeo.com/video/${vimeoMatch[3]}?autoplay=1" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>`;
    }

    // 4. Video MP4 / WebM directo
    if (url.match(/\.(mp4|webm|ogg)$/i)) {
        return `<video controls autoplay class="w-100 h-100" style="object-fit: contain;"><source src="${url}">Tu navegador no soporta reproducción de video.</video>`;
    }

    // Fallback Iframe genérico
    return `<iframe src="${url}" allowfullscreen></iframe>`;
}

/**
 * 7. COMMAND PALETTE (CTRL + K SPOTLIGHT)
 */
function initCommandPalette() {
    const palette = document.getElementById('commandPaletteBackdrop');
    const input = document.getElementById('commandPaletteInput');
    const results = document.getElementById('commandPaletteResults');
    const triggerBtn = document.getElementById('commandPaletteTrigger');

    if (!palette || !input || !results) return;

    let selectedIndex = 0;

    function getItems() {
        return Array.from(results.querySelectorAll('.command-item'));
    }

    function updateSelection() {
        const items = getItems();
        if (!items.length) {
            selectedIndex = -1;
            return;
        }
        if (selectedIndex < 0) selectedIndex = 0;
        if (selectedIndex >= items.length) selectedIndex = items.length - 1;

        items.forEach((item, idx) => {
            if (idx === selectedIndex) {
                item.classList.add('selected');
                item.classList.add('active');
                item.setAttribute('aria-selected', 'true');
                item.scrollIntoView({ block: 'nearest' });
            } else {
                item.classList.remove('selected');
                item.classList.remove('active');
                item.removeAttribute('aria-selected');
            }
        });
    }

    function renderDefaultQuickActions() {
        const quickActions = [
            {
                label: 'Explorar Todos los Proyectos',
                sub: 'Ver portafolio completo, filtros y métricas',
                href: appUrl('/projects'),
                icon: '<i class="fa-solid fa-folder-open text-primary" style="font-size: 1rem; width: 18px;"></i>'
            },
            {
                label: 'Dev Lounge Comunitario',
                sub: 'Canal de discusión técnica y publicaciones',
                href: appUrl('/lounge'),
                icon: '<i class="fa-solid fa-comments text-info" style="font-size: 1rem; width: 18px;"></i>'
            },
            {
                label: 'Devioz Reels (Shorts Técnicos)',
                sub: 'Demostraciones y grabaciones cortas de proyectos',
                href: appUrl('/reels'),
                icon: '<i class="fa-solid fa-video text-danger" style="font-size: 1rem; width: 18px;"></i>'
            },
            {
                label: 'Directorio de Desarrolladores y Administradores',
                sub: 'Buscar colaboradores, perfiles y sedes',
                href: appUrl('/team'),
                icon: '<i class="fa-solid fa-users text-warning" style="font-size: 1rem; width: 18px;"></i>'
            },
            {
                label: 'Configuración de Cuenta y Perfil',
                sub: 'Cambiar avatar, modificar contraseña y datos personales',
                href: appUrl('/profile'),
                icon: '<i class="fa-solid fa-user-gear text-success" style="font-size: 1rem; width: 18px;"></i>'
            }
        ];

        let html = `<div class="text-secondary small fw-bold px-3 py-1 text-uppercase" style="font-size: 0.68rem; letter-spacing: 0.05em;">Acciones Rápidas</div>`;
        quickActions.forEach(qa => {
            if (qa.href) {
                html += `
                    <a href="${qa.href}" class="command-item">
                        <span class="d-flex align-items-center justify-content-center" style="width: 24px;">${qa.icon}</span>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="fw-semibold text-white small text-truncate">${qa.label}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">${qa.sub}</div>
                        </div>
                    </a>
                `;
            } else if (qa.action) {
                html += `
                    <a href="#" class="command-item" data-command-action="${qa.action}">
                        <span class="d-flex align-items-center justify-content-center" style="width: 24px;">${qa.icon}</span>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="fw-semibold text-white small text-truncate">${qa.label}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">${qa.sub}</div>
                        </div>
                    </a>
                `;
            }
        });

        results.innerHTML = html;
        bindResultEvents();
        selectedIndex = 0;
        updateSelection();
    }

    function openPalette() {
        palette.classList.add('active');
        input.value = '';
        renderDefaultQuickActions();
        input.focus();
    }

    function closePalette() {
        palette.classList.remove('active');
    }

    if (triggerBtn) {
        triggerBtn.addEventListener('click', openPalette);
    }

    window.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            if (palette.classList.contains('active')) {
                closePalette();
            } else {
                openPalette();
            }
        }
        if (e.key === 'Escape' && palette.classList.contains('active')) {
            closePalette();
        }
    });

    palette.addEventListener('click', (e) => {
        if (e.target === palette) closePalette();
    });

    input.addEventListener('keydown', (e) => {
        const items = getItems();
        if (!items.length) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            selectedIndex = (selectedIndex + 1) % items.length;
            updateSelection();
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            selectedIndex = (selectedIndex - 1 + items.length) % items.length;
            updateSelection();
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (selectedIndex >= 0 && items[selectedIndex]) {
                items[selectedIndex].click();
            }
        }
    });

    let debounceTimer;
    input.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        const query = input.value.trim();
        if (!query) {
            renderDefaultQuickActions();
            return;
        }
        debounceTimer = setTimeout(() => {
            fetchResults(query);
        }, 150);
    });

    function fetchResults(query) {
        fetch(appUrl(`/api/search?q=${encodeURIComponent(query)}`))
            .then(res => res.json())
            .then(data => {
                renderResults(data);
            })
            .catch(err => {
                results.innerHTML = `<div class="p-3 text-secondary small text-center">Escribe para buscar proyectos, desarrolladores o hitos...</div>`;
            });
    }

    function renderResults(data) {
        if (!data || (!data.projects?.length && !data.users?.length)) {
            results.innerHTML = `<div class="p-3 text-secondary small text-center">No se encontraron resultados coincidentes.</div>`;
            return;
        }

        let html = '';
        if (data.projects?.length) {
            html += `<div class="text-secondary small fw-bold px-3 py-1 text-uppercase" style="font-size: 0.68rem; letter-spacing: 0.05em;">Proyectos</div>`;
            data.projects.forEach(p => {
                html += `
                    <a href="${appUrl('/projects/' + p.id)}" class="command-item">
                        <span class="badge bg-dark border border-secondary text-emerald fw-bold">${p.code}</span>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="fw-semibold text-white small text-truncate">${p.name}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">Sede: ${p.sede || '—'} &bull; ${p.status}</div>
                        </div>
                    </a>
                `;
            });
        }

        if (data.users?.length) {
            html += `<div class="text-secondary small fw-bold px-3 py-1 mt-2 text-uppercase" style="font-size: 0.68rem; letter-spacing: 0.05em;">Desarrolladores y Administradores</div>`;
            data.users.forEach(u => {
                html += `
                    <a href="${appUrl('/team?q=' + encodeURIComponent(u.name))}" class="command-item">
                        <img src="${u.avatar || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(u.name) + '&background=10b981&color=fff'}" class="rounded-circle" width="24" height="24">
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="fw-semibold text-white small text-truncate">${u.name}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">${u.email} &bull; ${u.sede || u.role}</div>
                        </div>
                    </a>
                `;
            });
        }

        results.innerHTML = html;
        bindResultEvents();
        selectedIndex = 0;
        updateSelection();
    }

    function bindResultEvents() {
        const items = getItems();
        items.forEach((item, idx) => {
            item.addEventListener('mouseenter', () => {
                selectedIndex = idx;
                updateSelection();
            });

            const action = item.getAttribute('data-command-action');
            if (action) {
                // otras acciones si las hubiera
            }
        });
    }
}

function initReelsInteractions() {
    const reelsViewport = document.getElementById('reelsViewport');
    if (!reelsViewport) return;

    const reelCards = Array.from(reelsViewport.querySelectorAll('.reel-card'));
    if (!reelCards.length) return;

    // Cache inicial de fachadas (posters) para restauración sin parpadeos
    reelCards.forEach(card => {
        const videoBg = card.querySelector('.reel-video-bg');
        if (videoBg && !videoBg.hasAttribute('data-initial-facade')) {
            videoBg.setAttribute('data-initial-facade', videoBg.innerHTML);
        }
    });

    // Estado global de audio para el feed (persistido durante la sesión)
    // Inicialmente silenciado para cumplir con la política estricta de Autoplay de Chrome/Edge/Safari
    let isAudioMuted = sessionStorage.getItem('devioz_reels_muted') !== 'false';
    let currentActiveIndex = -1;

    // Sincronización de todos los botones de audio del feed
    function updateAudioControls() {
        document.querySelectorAll('.reel-audio-toggle').forEach(btn => {
            const icon = btn.querySelector('.reel-audio-icon') || btn.querySelector('i');
            const label = btn.querySelector('.reel-audio-label');
            if (isAudioMuted) {
                if (icon) icon.className = 'fa-solid fa-volume-xmark reel-audio-icon';
                if (label) label.textContent = 'Silenciado';
                btn.classList.remove('is-unmuted');
                btn.setAttribute('title', 'Activar Sonido (Actualmente Silenciado)');
            } else {
                if (icon) icon.className = 'fa-solid fa-volume-high reel-audio-icon';
                if (label) label.textContent = 'Sonido Activado';
                btn.classList.add('is-unmuted');
                btn.setAttribute('title', 'Silenciar Sonido');
            }
        });
    }
    updateAudioControls();

    function toggleFeedAudio() {
        isAudioMuted = !isAudioMuted;
        sessionStorage.setItem('devioz_reels_muted', isAudioMuted ? 'true' : 'false');
        updateAudioControls();

        // Enviar comando al video actualmente activo
        if (currentActiveIndex >= 0 && reelCards[currentActiveIndex]) {
            const iframe = reelCards[currentActiveIndex].querySelector('iframe');
            if (iframe && iframe.contentWindow) {
                const cmd = isAudioMuted ? 'mute' : 'unMute';
                iframe.contentWindow.postMessage(JSON.stringify({
                    event: 'command',
                    func: cmd,
                    args: ''
                }), '*');
            }
        }
    }

    document.querySelectorAll('.reel-audio-toggle').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleFeedAudio();
        });
    });

    // Función para activar un reel (montar iframe, autoplay inmediato)
    function activateReel(card) {
        const index = parseInt(card.getAttribute('data-reel-index') || '0', 10);
        if (currentActiveIndex === index && card.classList.contains('is-active-reel')) {
            return;
        }

        // 1. Cortar de inmediato cualquier otro video activo
        reelCards.forEach((c, i) => {
            if (i !== index) {
                deactivateReel(c);
            }
        });

        currentActiveIndex = index;
        card.classList.add('is-active-reel');

        const videoBg = card.querySelector('.reel-video-bg');
        if (!videoBg) return;

        const rawEmbed = videoBg.getAttribute('data-video-embed');
        if (!rawEmbed) return;

        const separator = rawEmbed.includes('?') ? '&' : '?';
        const muteParam = isAudioMuted ? '&mute=1' : '&mute=0';
        // Añadir parámetros para limpiar la interfaz del reproductor (YouTube)
        const fullEmbed = `${rawEmbed}${separator}autoplay=1&enablejsapi=1&playsinline=1&controls=0&modestbranding=1&rel=0&iv_load_policy=3${muteParam}`;

        const existingIframe = videoBg.querySelector('iframe');
        if (!existingIframe) {
            videoBg.innerHTML = `
                <iframe
                    src="${fullEmbed}"
                    class="w-100 h-100 border-0"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                    allowfullscreen
                    playsinline>
                </iframe>
            `;
        } else {
            // Si ya existe, reanudar
            try {
                existingIframe.contentWindow.postMessage(JSON.stringify({
                    event: 'command',
                    func: 'playVideo',
                    args: ''
                }), '*');
            } catch (e) {}
        }

        updateLiquidVisuals(index);
    }

    // Función para desactivar un reel (corte instantáneo de audio y video)
    function deactivateReel(card) {
        card.classList.remove('is-active-reel');
        const videoBg = card.querySelector('.reel-video-bg');
        if (!videoBg) return;

        const iframe = videoBg.querySelector('iframe');
        if (iframe) {
            // 1. Pausar inmediatamente via postMessage
            try {
                iframe.contentWindow.postMessage(JSON.stringify({
                    event: 'command',
                    func: 'pauseVideo',
                    args: ''
                }), '*');
            } catch (e) {}

            // 2. Restaurar fachada inicial para cortar 100% audio y liberar memoria
            const initialFacade = videoBg.getAttribute('data-initial-facade');
            if (initialFacade) {
                videoBg.innerHTML = initialFacade;
            } else {
                videoBg.innerHTML = '';
            }
        }
    }

    // Permitir clic manual en la portada para activar/reproducir
    reelsViewport.addEventListener('click', (e) => {
        const posterWrapper = e.target.closest('.reel-poster-wrapper');
        if (posterWrapper) {
            const card = posterWrapper.closest('.reel-card');
            if (card) {
                activateReel(card);
            }
        }
    });

    // IntersectionObserver con umbral de 58% para transición estilo TikTok
    let observer;
    if ('IntersectionObserver' in window) {
        observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting && entry.intersectionRatio >= 0.58) {
                    activateReel(entry.target);
                } else if (!entry.isIntersecting || entry.intersectionRatio < 0.25) {
                    deactivateReel(entry.target);
                }
            });
        }, {
            root: reelsViewport,
            threshold: [0.1, 0.25, 0.58, 0.85]
        });

        reelCards.forEach(card => observer.observe(card));
    } else {
        activateReel(reelCards[0]);
    }

    // =========================================================================
    // MEDIDOR LÍQUIDO DE PROGRESO (FLUID TUBE SCROLL GAUGE)
    // =========================================================================
    const liquidFluid = document.getElementById('liquidFluidBody');
    const liquidPercentNum = document.getElementById('liquidPercentNum');
    const liquidReelStep = document.getElementById('liquidReelStep');
    const liquidDots = document.querySelectorAll('.liquid-dot');
    const liquidPrevBtn = document.getElementById('liquidPrevBtn');
    const liquidNextBtn = document.getElementById('liquidNextBtn');
    const liquidCapsule = document.getElementById('liquidCapsuleGlass');

    function updateLiquidVisuals(activeIndex) {
        if (liquidReelStep) {
            liquidReelStep.textContent = `${activeIndex + 1} / ${reelCards.length}`;
        }
        liquidDots.forEach((dot, idx) => {
            if (idx === activeIndex) {
                dot.classList.add('active');
            } else {
                dot.classList.remove('active');
            }
        });
    }

    let isTicking = false;
    function syncLiquidWithScroll() {
        const maxScroll = reelsViewport.scrollHeight - reelsViewport.clientHeight;
        const currentScroll = reelsViewport.scrollTop;
        const scrollPercent = maxScroll > 0 ? (currentScroll / maxScroll) * 100 : 0;
        const clampedPercent = Math.min(100, Math.max(0, scrollPercent));

        if (liquidFluid) {
            // Mínimo de 12% para que la superficie ondulante siempre sea visible
            const displayHeight = Math.min(100, Math.max(12, clampedPercent));
            liquidFluid.style.height = `${displayHeight}%`;
        }

        if (liquidPercentNum) {
            liquidPercentNum.textContent = `${Math.round(clampedPercent)}%`;
        }

        isTicking = false;
    }

    reelsViewport.addEventListener('scroll', () => {
        if (!isTicking) {
            window.requestAnimationFrame(syncLiquidWithScroll);
            isTicking = true;
        }
    }, { passive: true });

    // Clic en la probeta para saltar al porcentaje proporcional
    if (liquidCapsule) {
        liquidCapsule.addEventListener('click', (e) => {
            const rect = liquidCapsule.getBoundingClientRect();
            const clickY = e.clientY - rect.top;
            const height = rect.height;
            const ratioFromTop = Math.max(0, Math.min(1, clickY / height));
            const targetScroll = (reelsViewport.scrollHeight - reelsViewport.clientHeight) * ratioFromTop;
            reelsViewport.scrollTo({
                top: targetScroll,
                behavior: 'smooth'
            });
        });
    }

    // Clic en los marcadores discretos (dots)
    liquidDots.forEach(dot => {
        dot.addEventListener('click', (e) => {
            e.stopPropagation();
            const targetIdx = parseInt(dot.getAttribute('data-reel-target') || '0', 10);
            if (reelCards[targetIdx]) {
                reelCards[targetIdx].scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    });

    // Flechas Arriba / Abajo en el widget de líquido
    function scrollToReel(index) {
        const clampedIndex = Math.max(0, Math.min(reelCards.length - 1, index));
        if (reelCards[clampedIndex]) {
            reelCards[clampedIndex].scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    if (liquidPrevBtn) {
        liquidPrevBtn.addEventListener('click', () => {
            scrollToReel((currentActiveIndex > 0 ? currentActiveIndex : 0) - 1);
        });
    }

    if (liquidNextBtn) {
        liquidNextBtn.addEventListener('click', () => {
            scrollToReel((currentActiveIndex >= 0 ? currentActiveIndex : 0) + 1);
        });
    }

    // Soporte para teclas de flechas Arriba y Abajo dentro del viewport
    reelsViewport.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            scrollToReel((currentActiveIndex >= 0 ? currentActiveIndex : 0) + 1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            scrollToReel((currentActiveIndex > 0 ? currentActiveIndex : 0) - 1);
        }
    });

    // Likes con confeti
    document.querySelectorAll('.reel-like-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const countSpan = btn.querySelector('.reel-like-count');
            let count = parseInt(countSpan?.textContent || '0');
            count++;
            if (countSpan) countSpan.textContent = count;
            triggerConfetti();
        });
    });

    // Inicializar estado líquido inicial
    syncLiquidWithScroll();
}

/**
 * 10. DEV LOUNGE: VISTA PREVIA DE ENLACES (LINK PREVIEWS), REACCIONES Y COMENTARIOS
 */
function initLoungeInteractive() {
    initLoungeReactions();
    initLoungeComments();
    initLoungeLinkPreview();
    initLoungeNewsCarousel();
}

function initLoungeNewsCarousel() {
    const carousel = document.querySelector('.lounge-news-carousel');
    const track = carousel?.querySelector('.lounge-news-track');
    const slides = track ? Array.from(track.querySelectorAll('.lounge-news-slide')) : [];
    if (!carousel || !track || slides.length < 2) return;

    const interval = Math.max(4000, Number(carousel.dataset.interval) || 7000);
    const progress = carousel.querySelector('#loungeNewsProgress');
    const counter = carousel.querySelector('#loungeNewsCounter');
    const toggle = carousel.querySelector('[data-news-toggle]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let index = 0;
    let timer = null;
    let paused = reducedMotion;
    let pointerInside = false;
    let focusInside = false;
    let touchStartX = null;

    const update = () => {
        track.style.transform = `translate3d(-${index * 100}%, 0, 0)`;
        slides.forEach((slide, slideIndex) => {
            const active = slideIndex === index;
            slide.setAttribute('aria-hidden', String(!active));
            slide.inert = !active;
        });
        if (counter) counter.textContent = `${String(index + 1).padStart(2, '0')} / ${String(slides.length).padStart(2, '0')}`;
    };
    const clearTimer = () => {
        window.clearTimeout(timer);
        timer = null;
        if (progress) {
            progress.style.transition = 'none';
            progress.style.width = '0%';
        }
    };
    const schedule = () => {
        clearTimer();
        if (paused || pointerInside || focusInside || document.hidden) return;
        requestAnimationFrame(() => {
            if (progress) {
                progress.style.transition = `width ${interval}ms linear`;
                progress.style.width = '100%';
            }
        });
        timer = window.setTimeout(() => {
            index = (index + 1) % slides.length;
            update();
            schedule();
        }, interval);
    };
    const move = direction => {
        index = (index + direction + slides.length) % slides.length;
        update();
        schedule();
    };
    const setPaused = value => {
        paused = value;
        if (toggle) {
            toggle.setAttribute('aria-pressed', String(paused));
            toggle.setAttribute('aria-label', paused ? 'Reanudar reproducción automática' : 'Pausar reproducción automática');
            toggle.innerHTML = `<i class="fa-solid ${paused ? 'fa-play' : 'fa-pause'}" aria-hidden="true"></i>`;
        }
        schedule();
    };

    carousel.querySelector('[data-news-prev]')?.addEventListener('click', () => move(-1));
    carousel.querySelector('[data-news-next]')?.addEventListener('click', () => move(1));
    toggle?.addEventListener('click', () => setPaused(!paused));
    carousel.addEventListener('pointerenter', () => { pointerInside = true; clearTimer(); });
    carousel.addEventListener('pointerleave', () => { pointerInside = false; schedule(); });
    carousel.addEventListener('focusin', () => { focusInside = true; clearTimer(); });
    carousel.addEventListener('focusout', event => {
        if (!carousel.contains(event.relatedTarget)) { focusInside = false; schedule(); }
    });
    carousel.addEventListener('keydown', event => {
        if (event.key === 'ArrowLeft') { event.preventDefault(); move(-1); }
        if (event.key === 'ArrowRight') { event.preventDefault(); move(1); }
    });
    carousel.addEventListener('touchstart', event => { touchStartX = event.changedTouches[0]?.clientX ?? null; }, { passive: true });
    carousel.addEventListener('touchend', event => {
        if (touchStartX === null) return;
        const delta = event.changedTouches[0].clientX - touchStartX;
        if (Math.abs(delta) > 45) move(delta < 0 ? 1 : -1);
        touchStartX = null;
    }, { passive: true });
    document.addEventListener('visibilitychange', schedule);
    update();
    setPaused(paused);
}

function initLoungeReactions() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const reactionIcons = {
        like: '<i class="fa-solid fa-thumbs-up" aria-hidden="true"></i>',
        rocket: '<i class="fa-solid fa-rocket" aria-hidden="true"></i>',
        idea: '<i class="fa-solid fa-lightbulb" aria-hidden="true"></i>',
        fire: '<i class="fa-solid fa-fire" aria-hidden="true"></i>',
        heart: '<i class="fa-solid fa-heart" aria-hidden="true"></i>'
    };
    const labelMap = {
        'like': 'Me gusta',
        'rocket': 'Brutal',
        'idea': 'Inspirador',
        'fire': 'Crack',
        'heart': 'Me encanta'
    };

    function sendReaction(postId, reactionType, triggerBtn, popover) {
        if (!postId) return;

        fetch(appUrl(`/lounge/${postId}/react`), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ type: reactionType })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Actualizar botón de reacción principal
                const iconEl = triggerBtn ? triggerBtn.querySelector('.reaction-icon-active') : null;
                const labelEl = triggerBtn ? triggerBtn.querySelector('.reaction-label-active') : null;
                const totalEl = triggerBtn ? triggerBtn.querySelector('.reaction-total-count') : null;

                if (totalEl) totalEl.textContent = data.total;

                if (triggerBtn) {
                    if (data.current_user_reaction) {
                        triggerBtn.classList.add('active');
                        if (iconEl) iconEl.innerHTML = reactionIcons[data.current_user_reaction] || reactionIcons.like;
                        if (labelEl) labelEl.textContent = labelMap[data.current_user_reaction] || 'Reaccionar';
                    } else {
                        triggerBtn.classList.remove('active');
                        if (iconEl) iconEl.innerHTML = reactionIcons.like;
                        if (labelEl) labelEl.textContent = 'Reaccionar';
                    }

                    // Micro-animación de rebote (bounce pop)
                    triggerBtn.style.transform = 'scale(1.18)';
                    setTimeout(() => { triggerBtn.style.transform = ''; }, 200);
                }

                // Actualizar resumen de pills de reacciones
                const summaryContainer = document.getElementById(`reactionsSummary-${postId}`);
                if (summaryContainer && data.summary) {
                    let html = '';
                    for (const [type, count] of Object.entries(data.summary)) {
                        if (count > 0) {
                            const isActive = data.current_user_reaction === type ? 'active' : '';
                            html += `<span class="reaction-pill ${isActive}" data-reaction="${type}">${reactionIcons[type]} ${count}</span>`;
                        }
                    }
                    summaryContainer.innerHTML = html;
                }

                if (popover) {
                    popover.classList.remove('show');
                }
            }
        })
        .catch(err => console.error('Error al reaccionar:', err));
    }

    // Manejar clics en el popover flotante
    document.querySelectorAll('.reaction-choice-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const container = btn.closest('.lounge-reactions-container');
            const postId = container?.getAttribute('data-post-id');
            const triggerBtn = container?.querySelector('.reaction-trigger-btn');
            const popover = container?.querySelector('.reaction-picker-popover');
            const type = btn.getAttribute('data-reaction') || 'like';

            sendReaction(postId, type, triggerBtn, popover);
        });
    });

    // Manejar clic directo en el botón principal
    document.querySelectorAll('.reaction-trigger-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const container = btn.closest('.lounge-reactions-container');
            const postId = container?.getAttribute('data-post-id');
            const popover = container?.querySelector('.reaction-picker-popover');

            if (window.innerWidth < 768) {
                if (popover) popover.classList.toggle('show');
            } else {
                sendReaction(postId, 'like', btn, popover);
            }
        });
    });

    // Manejar clic en las pastillas resumen
    document.addEventListener('click', (e) => {
        const pill = e.target.closest('.reaction-pill');
        if (pill) {
            const postWrapper = pill.closest('.card-custom');
            const container = postWrapper?.querySelector('.lounge-reactions-container');
            const postId = container?.getAttribute('data-post-id');
            const triggerBtn = container?.querySelector('.reaction-trigger-btn');
            const type = pill.getAttribute('data-reaction') || 'like';

            sendReaction(postId, type, triggerBtn, null);
        }
    });
}

function initLoungeComments() {
    document.querySelectorAll('.lounge-comment-form').forEach(form => {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const postId = form.getAttribute('data-post-id');
            const input = form.querySelector('.comment-input-text');
            const content = input?.value?.trim();
            const submitBtn = form.querySelector('button[type="submit"]');

            if (!content || !postId) return;

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
            }

            const formData = new FormData(form);

            fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Enviar';
                }

                if (data.success && data.comment) {
                    const list = document.getElementById(`commentsList-${postId}`);
                    const emptyMsg = list?.querySelector('.empty-comments-msg');
                    if (emptyMsg) emptyMsg.remove();

                    // Crear elemento de comentario con animación suave
                    const item = document.createElement('div');
                    item.className = 'd-flex gap-2 align-items-start comment-item';
                    item.style.animation = 'fadeIn 0.3s ease';
                    item.innerHTML = `
                        <img src="${data.comment.user_avatar}" class="rounded-circle border border-secondary flex-shrink-0" width="32" height="32" alt="${data.comment.user_name}">
                        <div class="comment-bubble">
                            <div class="d-flex justify-content-between align-items-center mb-1 gap-2">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <span class="fw-bold small text-white">${data.comment.user_name}</span>
                                    <span class="badge ${data.comment.user_role === 'Administrador' || data.comment.user_role === 'Docente' ? 'bg-danger' : 'bg-emerald'} p-1" style="font-size: 0.6rem;">${data.comment.user_role}</span>
                                    ${data.comment.user_sede ? `<span class="badge-sede" style="font-size: 0.6rem; padding: 1px 5px;">${data.comment.user_sede}</span>` : ''}
                                </div>
                                <span class="text-secondary small font-monospace" style="font-size: 0.68rem;">${data.comment.created_at}</span>
                            </div>
                            <div class="text-secondary small" style="line-height: 1.45;">${data.comment.content}</div>
                        </div>
                    `;
                    list.appendChild(item);

                    // Actualizar contadores
                    const counterBadge = document.querySelector(`#post-${postId} .comments-counter-badge`);
                    if (counterBadge && data.comments_count) {
                        counterBadge.textContent = data.comments_count;
                    }

                    if (input) input.value = '';
                } else if (data.message) {
                    alert(data.message);
                }
            })
            .catch(err => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Enviar';
                }
                console.error('Error al comentar:', err);
            });
        });
    });
}

function initLoungeLinkPreview() {
    const linkInput = document.getElementById('loungeLinkInput');
    const urlField = document.getElementById('loungeUrlField');
    const previewContainer = document.getElementById('linkLivePreview');
    const previewSkeleton = document.getElementById('linkPreviewSkeleton');
    const previewCard = document.getElementById('linkLivePreviewCard');
    const clearBtn = document.getElementById('btnClearPreview');
    const status = document.getElementById('loungePreviewStatus');
    const spinner = document.getElementById('loungePreviewSpinner');
    const fallbackAlert = document.getElementById('loungeAutofillAlert');
    const fallbackAlertText = document.getElementById('loungeAutofillAlertText');
    const hiddenTitle = document.getElementById('hiddenLinkTitle');
    const hiddenDesc = document.getElementById('hiddenLinkDesc');
    const titleInput = document.getElementById('postTitleInput');
    const contextInput = document.getElementById('loungeContext');
    const sourceInput = document.getElementById('postSourceInput');
    const imageInput = document.getElementById('postImageInput');
    const categoryInput = document.getElementById('loungeCategory');
    const composerForm = document.getElementById('loungeComposerForm');
    const composerModal = document.getElementById('composerModal');
    if (!linkInput || !previewContainer || !previewCard) return;

    let debounceTimer = null;
    let requestVersion = 0;
    let lastFetchedUrl = '';
    const autofillFields = [titleInput, contextInput, sourceInput, imageInput].filter(Boolean);

    const setStatus = text => { if (status) status.textContent = text; };

    const showFallbackAlert = (message) => {
        if (!fallbackAlert) return;
        if (fallbackAlertText && message) fallbackAlertText.textContent = message;
        fallbackAlert.classList.remove('d-none');
    };

    const hideFallbackAlert = () => {
        fallbackAlert?.classList.add('d-none');
    };

    const setLoadingState = (isLoading) => {
        urlField?.classList.toggle('is-loading', isLoading);
        spinner?.classList.toggle('d-none', !isLoading);
        autofillFields.forEach(field => field.classList.toggle('is-loading', isLoading));
        if (isLoading) {
            previewContainer.classList.remove('d-none');
            previewSkeleton?.classList.remove('d-none');
            previewCard.classList.add('d-none');
            hideFallbackAlert();
        } else {
            previewSkeleton?.classList.add('d-none');
            previewCard.classList.remove('d-none');
        }
    };

    const classify = text => {
        const value = text.toLocaleLowerCase();
        if (/security|seguridad|vulnerab|ciber|malware|owasp/.test(value)) return 'servers_infra';
        if (/data|datos|inteligencia artificial|machine learning|anal[ií]tica|modelo|\bia\b/.test(value)) return 'data_analytics';
        if (/cloud|nube|aws|azure|kubernetes|docker|devops|infraestructura/.test(value)) return 'cloud_devops';
        if (/arquitectura|producto|experiencia de usuario|diseño/.test(value)) return 'idea';
        if (/tutorial|gu[ií]a|buenas pr[aá]cticas|consejos/.test(value)) return 'tip';
        return 'software_dev';
    };

    const appendText = (parent, tag, className, text) => {
        const element = document.createElement(tag);
        if (className) element.className = className;
        element.textContent = text || '';
        parent.appendChild(element);
        return element;
    };

    function drawPreview(data) {
        previewCard.replaceChildren();
        const imageUrl = /^https?:\/\//i.test(data.image || '') ? data.image : '';
        if (imageUrl) {
            const image = document.createElement('img');
            image.src = imageUrl;
            image.alt = data.title || 'Imagen del recurso';
            image.loading = 'lazy';
            image.referrerPolicy = 'no-referrer';
            image.addEventListener('error', () => image.remove(), { once: true });
            previewCard.appendChild(image);
        }
        const body = document.createElement('div');
        body.className = 'lounge-preview-copy';
        const domain = appendText(body, 'span', 'lounge-preview-domain', data.domain || 'RECURSO EXTERNO');
        domain.setAttribute('aria-label', `Fuente: ${data.domain || 'recurso'}`);
        appendText(body, 'strong', 'lounge-preview-title', data.title || 'Añade un título para esta publicación');
        appendText(body, 'span', 'lounge-preview-description', data.description || 'Puedes editar la descripción o extracto manualmente.');
        previewCard.appendChild(body);
    }

    function syncPreviewFromInputs() {
        if (!linkInput.value.trim()) return;
        const currentTitle = titleInput?.value.trim() || '';
        const currentDesc = contextInput?.value.trim() || '';
        const currentSource = sourceInput?.value.trim() || '';
        const currentImage = imageInput?.value.trim() || '';

        if (hiddenTitle) hiddenTitle.value = currentTitle;
        if (hiddenDesc) hiddenDesc.value = currentDesc;

        drawPreview({
            title: currentTitle,
            description: currentDesc,
            domain: currentSource || 'RECURSO EXTERNO',
            image: currentImage,
        });
        previewContainer.classList.remove('d-none');
    }

    async function fetchPreview(url) {
        if (!/^https?:\/\//i.test(url)) return;
        if (url === lastFetchedUrl) return;
        lastFetchedUrl = url;
        const version = ++requestVersion;
        setStatus('Extrayendo metadatos…');
        setLoadingState(true);

        try {
            const response = await fetch(appUrl(`/lounge/preview-link?url=${encodeURIComponent(url)}`), { headers: apiFetchHeaders() });
            const data = await response.json();
            if (version !== requestVersion || linkInput.value.trim() !== url) return;
            if (!response.ok || !data.success || !data.preview) {
                throw new Error(data.message || 'No pudimos extraer los metadatos de la URL.');
            }

            const preview = data.preview;
            setLoadingState(false);

            if (hiddenTitle) hiddenTitle.value = preview.title || '';
            if (hiddenDesc) hiddenDesc.value = preview.description || '';

            if (titleInput && (!titleInput.value.trim() || titleInput.dataset.autofilled === 'true')) {
                titleInput.value = preview.title || '';
                titleInput.dataset.autofilled = 'true';
            }
            if (contextInput && (!contextInput.value.trim() || contextInput.dataset.autofilled === 'true')) {
                contextInput.value = preview.description || '';
                contextInput.dataset.autofilled = 'true';
            }
            if (sourceInput && (!sourceInput.value.trim() || sourceInput.dataset.autofilled === 'true')) {
                sourceInput.value = preview.domain || '';
                sourceInput.dataset.autofilled = 'true';
            }
            if (imageInput && (!imageInput.value.trim() || imageInput.dataset.autofilled === 'true')) {
                imageInput.value = preview.image || '';
                imageInput.dataset.autofilled = 'true';
            }
            if (categoryInput && categoryInput.dataset.manuallyChanged !== 'true') {
                categoryInput.value = classify(`${preview.title || ''} ${preview.description || ''} ${preview.domain || ''}`);
            }

            syncPreviewFromInputs();

            // Fallback manual sutil si los metadatos fueron parciales o el sitio bloqueó el scraping
            if (preview.fetch_failed || !preview.metadata_complete) {
                showFallbackAlert('No pudimos extraer toda la información automáticamente. Puedes completarla o editarla manualmente.');
                setStatus('Metadatos parciales · editable');
            } else {
                hideFallbackAlert();
                setStatus('Metadatos completados · puedes editarlos');
            }
        } catch (error) {
            if (version !== requestVersion) return;
            setLoadingState(false);
            previewContainer.classList.add('d-none');

            // Autocompletar al menos el dominio desde la URL para agilizar el fallback manual
            try {
                const parsedHost = new URL(url).hostname.replace(/^www\./i, '');
                if (sourceInput && (!sourceInput.value.trim() || sourceInput.dataset.autofilled === 'true')) {
                    sourceInput.value = parsedHost;
                    sourceInput.dataset.autofilled = 'true';
                }
            } catch (_) {
                // URL no parseable por el navegador
            }

            showFallbackAlert('No pudimos extraer toda la información automáticamente. Puedes completarla o editarla manualmente.');
            setStatus('Completa los campos manualmente');
            console.warn('No se pudieron detectar los metadatos del enlace:', error);
        }
    }

    categoryInput?.addEventListener('change', () => { categoryInput.dataset.manuallyChanged = 'true'; });

    [titleInput, contextInput, sourceInput, imageInput].forEach(field => {
        field?.addEventListener('input', () => {
            field.dataset.autofilled = 'false';
            syncPreviewFromInputs();
        });
    });

    linkInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        ++requestVersion;
        lastFetchedUrl = '';
        const url = linkInput.value.trim();
        setLoadingState(false);
        hideFallbackAlert();
        previewContainer.classList.add('d-none');
        previewCard.replaceChildren();
        if (hiddenTitle) hiddenTitle.value = '';
        if (hiddenDesc) hiddenDesc.value = '';
        autofillFields.forEach(field => {
            if (field.dataset.autofilled === 'true') field.value = '';
        });
        clearBtn?.classList.toggle('d-none', !url);
        if (/^https?:\/\//i.test(url)) {
            debounceTimer = setTimeout(() => fetchPreview(url), 420);
        } else {
            setStatus('Autocompletado por URL');
        }
    });

    linkInput.addEventListener('paste', () => {
        setTimeout(() => {
            const url = linkInput.value.trim();
            if (/^https?:\/\//i.test(url)) {
                clearTimeout(debounceTimer);
                fetchPreview(url);
            }
        }, 50);
    });

    linkInput.addEventListener('blur', () => {
        const url = linkInput.value.trim();
        if (/^https?:\/\//i.test(url)) fetchPreview(url);
    });

    const resetComposerState = () => {
        clearTimeout(debounceTimer);
        ++requestVersion;
        lastFetchedUrl = '';
        setLoadingState(false);
        hideFallbackAlert();
        clearBtn?.classList.add('d-none');
        previewContainer.classList.add('d-none');
        previewCard.replaceChildren();
        if (hiddenTitle) hiddenTitle.value = '';
        if (hiddenDesc) hiddenDesc.value = '';
        autofillFields.forEach(field => {
            field.value = '';
            field.dataset.autofilled = 'false';
        });
        if (categoryInput) {
            categoryInput.value = 'software_dev';
            categoryInput.dataset.manuallyChanged = 'false';
        }
        setStatus('Autocompletado por URL');
    };

    clearBtn?.addEventListener('click', () => {
        linkInput.value = '';
        resetComposerState();
        linkInput.focus();
    });

    composerModal?.addEventListener('hidden.bs.modal', () => {
        composerForm?.reset();
        resetComposerState();
        document.querySelector('#composerModal .lounge-advanced-fields')?.removeAttribute('open');
    });
}
/**
 * 11. CONFETTI DE CELEBRACIÓN
 */
function triggerConfetti() {
    if (typeof confetti === 'function') {
        confetti({
            particleCount: 80,
            spread: 70,
            origin: { y: 0.6 },
            colors: ['#10b981', '#3b82f6', '#f59e0b', '#ffffff']
        });
    }
}

function checkForCelebration() {
    const successAlert = document.querySelector('.alert-success');
    if (successAlert && (successAlert.textContent.includes('Aprobado') || successAlert.textContent.includes('completado todos los hitos'))) {
        triggerConfetti();
    }
}

/**
 * 12. Helpers Previos (Previews, Confirmaciones, Copy, Chart)
 */
function initFileUploadPreviews() {
    const fileInputs = document.querySelectorAll('input[type="file"][data-preview]');
    fileInputs.forEach((input) => {
        const previewTargetId = input.getAttribute('data-preview');
        const previewTarget = document.getElementById(previewTargetId);
        const fileNameTarget = document.getElementById(input.getAttribute('data-file-name'));
        if (!previewTarget) return;

        input.addEventListener('change', () => {
            const file = input.files[0];
            if (fileNameTarget) fileNameTarget.textContent = file ? file.name : 'Se conserva la portada actual';
            if (file && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    previewTarget.src = e.target.result;
                    previewTarget.classList.remove('d-none');
                };
                reader.readAsDataURL(file);
            }
        });
    });
}

function initConfirmDialogs() {
    document.querySelectorAll('[data-confirm]').forEach((element) => {
        element.addEventListener('click', (e) => {
            const message = element.getAttribute('data-confirm') || '¿Estás seguro de continuar con esta acción?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
}

function initCopyButtons() {
    document.querySelectorAll('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const textToCopy = btn.getAttribute('data-copy');
            if (!textToCopy) return;

            navigator.clipboard.writeText(textToCopy).then(() => {
                const originalHtml = btn.innerHTML;
                btn.innerHTML = `<span class="text-success">¡Copiado!</span>`;
                setTimeout(() => {
                    btn.innerHTML = originalHtml;
                }, 1800);
            });
        });
    });
}

let dashboardChartInstance = null;

function getChartThemePalette() {
    const cs = getComputedStyle(document.documentElement);
    const isDark = document.documentElement.getAttribute('data-theme') !== 'light';
    return {
        accent: (cs.getPropertyValue('--ds-accent') || '').trim() || '#84CC16',
        accentSoft: (cs.getPropertyValue('--ds-accent-soft') || '').trim() || 'rgba(132, 204, 22, 0.14)',
        text: (cs.getPropertyValue('--ds-text') || '').trim() || (isDark ? '#F1F5F9' : '#18212F'),
        muted: (cs.getPropertyValue('--ds-text-muted') || '').trim() || (isDark ? '#A1AAB8' : '#475569'),
        grid: isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(24, 33, 47, 0.08)',
        surface: (cs.getPropertyValue('--ds-surface') || '').trim() || (isDark ? '#20242B' : '#FFFFFF'),
        border: (cs.getPropertyValue('--ds-border') || '').trim() || (isDark ? '#30363F' : '#DCE1E8'),
    };
}

window.refreshDashboardChartTheme = function () {
    if (!dashboardChartInstance) return;
    const p = getChartThemePalette();
    const ds = dashboardChartInstance.data?.datasets?.[0];
    if (ds) {
        ds.borderColor = p.accent;
        ds.backgroundColor = p.accentSoft;
        ds.pointBackgroundColor = p.accent;
        ds.pointBorderColor = p.surface;
    }
    if (dashboardChartInstance.options?.scales?.y) {
        dashboardChartInstance.options.scales.y.grid.color = p.grid;
        dashboardChartInstance.options.scales.y.ticks.color = p.muted;
    }
    if (dashboardChartInstance.options?.scales?.x) {
        dashboardChartInstance.options.scales.x.ticks.color = p.muted;
    }
    if (dashboardChartInstance.options?.plugins?.tooltip) {
        dashboardChartInstance.options.plugins.tooltip.backgroundColor = p.surface;
        dashboardChartInstance.options.plugins.tooltip.titleColor = p.text;
        dashboardChartInstance.options.plugins.tooltip.bodyColor = p.muted;
        dashboardChartInstance.options.plugins.tooltip.borderColor = p.border;
        dashboardChartInstance.options.plugins.tooltip.borderWidth = 1;
    }
    dashboardChartInstance.update('none');
};

function renderDashboardActivityChart(canvas, labels, hours) {
    if (dashboardChartInstance) {
        dashboardChartInstance.destroy();
    }

    const p = getChartThemePalette();
    dashboardChartInstance = new Chart(canvas, {
        type: 'line',
        data: {
            labels: (labels && labels.length) ? labels : ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'],
            datasets: [
                {
                    label: 'Horas Trabajadas Reportadas',
                    data: (hours && hours.length) ? hours : [4, 6, 7.5, 5, 8, 3, 2],
                    borderColor: p.accent,
                    backgroundColor: p.accentSoft,
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2.5,
                    pointRadius: 4,
                    pointBackgroundColor: p.accent,
                    pointBorderColor: p.surface,
                    pointBorderWidth: 2,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: p.surface,
                    titleColor: p.text,
                    bodyColor: p.muted,
                    borderColor: p.border,
                    borderWidth: 1,
                    callbacks: {
                        label: (ctx) => ` ${ctx.parsed.y} hrs de actividad`
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: p.grid },
                    ticks: { color: p.muted },
                },
                x: {
                    grid: { display: false },
                    ticks: { color: p.muted },
                },
            },
        },
    });
}

function loadDashboardPeriodStats(period, label) {
    const canvas = document.getElementById('dashboardActivityChart');
    if (!canvas || typeof Chart === 'undefined') return;

    const urlParams = new URLSearchParams(window.location.search);
    const effectivePeriod = period || urlParams.get('period') || '30d';

    fetch(appUrl(`/api/stats?period=${encodeURIComponent(effectivePeriod)}`))
        .then((res) => {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then((data) => {
            const rawActivity = data.activity || [];
            if (rawActivity.length > 0) {
                const labels = rawActivity.map((item) => {
                    const rawDate = item.check_in_date || '';
                    const parts = rawDate.split('-');
                    return parts.length === 3 ? `${parts[2]}/${parts[1]}` : rawDate;
                });
                const hours = rawActivity.map((item) => parseFloat(item.total_hours || 0));
                renderDashboardActivityChart(canvas, labels, hours);
            } else {
                renderDashboardActivityChart(canvas, null, null);
            }

            // Actualizar subtítulos e indicadores visuales de periodo
            const resolvedLabel = label || data.periodLabel || '30 días';
            const chartPeriodSub = document.getElementById('dashboardActivityPeriodLabel');
            if (chartPeriodSub) chartPeriodSub.textContent = `Últimos ${resolvedLabel}`;
            const feedPeriodLbl = document.getElementById('feedPeriodLabel');
            if (feedPeriodLbl) feedPeriodLbl.textContent = resolvedLabel;

            // Actualizar feed de actividad en tiempo real si el contenedor existe
            if (Array.isArray(data.feed)) {
                updateDashboardActivityFeed(data.feed, resolvedLabel);
            }
        })
        .catch((err) => {
            console.warn(`[${window.APP_NAME || 'Devioz Store'}] Error cargando estadísticas del periodo:`, err);
            renderDashboardActivityChart(canvas, null, null);
        });
}

function updateDashboardActivityFeed(feedItems, periodLabel) {
    const streamContainer = document.getElementById('activityStreamList');
    if (!streamContainer) return;

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));

    const badge = document.getElementById('feedCountBadge');
    if (badge) {
        badge.textContent = `${feedItems.length} actividades`;
    }

    if (!feedItems.length) {
        streamContainer.innerHTML = `
            <div class="p-4 text-center text-secondary small" id="feedEmptyMessage">
                No hay actividad registrada en los últimos ${esc(periodLabel || '30 días')}.
            </div>
        `;
        return;
    }

    let html = '';
    feedItems.forEach((ci) => {
        const devName = ci.dev_name || 'Desarrollador';
        const avatar = ci.avatar || 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=256&h=256&auto=format&fit=crop&crop=faces&q=80';
        const content = ci.content || 'Reporte de avance';
        const hours = parseFloat(ci.hours_worked || 0).toFixed(1);
        const dateStr = ci.check_in_date || '';
        const windowLabel = ci.window === 'morning' ? 'Mañana' : (ci.window === 'afternoon' ? 'Tarde' : 'Mediodía');

        html += `
            <div class="list-group-item border-bottom p-3" style="border-color: var(--border-color) !important;">
                <div class="d-flex align-items-center justify-content-between mb-1 gap-2">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <img src="${esc(avatar)}" class="rounded-circle flex-shrink-0" width="22" height="22" loading="lazy" alt="Avatar" style="object-fit: cover;">
                        <span class="fw-medium small text-truncate" style="color: var(--text-primary);">${esc(devName)}</span>
                    </div>
                    <span class="badge bg-secondary p-1 flex-shrink-0 text-nowrap" style="font-size: 0.65rem;">${esc(windowLabel)}</span>
                </div>
                <p class="text-secondary small mb-1 text-truncate" title="${esc(content)}">${esc(content)}</p>
                <div class="d-flex justify-content-between text-muted" style="font-size: 0.72rem;">
                    <span><i class="fas fa-clock text-info me-1"></i>${hours} hrs</span>
                    <span>${esc(dateStr)}</span>
                </div>
            </div>
        `;
    });

    streamContainer.innerHTML = html;
}

function initStatsChart() {
    const canvas = document.getElementById('dashboardActivityChart');
    if (!canvas || typeof Chart === 'undefined') return;

    const dropdown = document.getElementById('dashboardPeriodDropdown');
    const initialPeriod = dropdown ? (dropdown.dataset.currentPeriod || '30d') : '30d';
    const textSpan = document.getElementById('dashboardPeriodText');
    const initialLabel = textSpan ? textSpan.textContent.trim() : '30 días';

    loadDashboardPeriodStats(initialPeriod, initialLabel);
}

function initDeviozPeriodDropdown() {
    const dropdowns = document.querySelectorAll('.devioz-period-dropdown');
    if (!dropdowns.length) return;

    dropdowns.forEach((dropdown) => {
        const trigger = dropdown.querySelector('.devioz-period-trigger');
        const menu = dropdown.querySelector('.devioz-period-menu');
        const textSpan = dropdown.querySelector('.devioz-period-selected-text');
        const items = dropdown.querySelectorAll('.devioz-period-item');
        if (!trigger || !menu) return;

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = menu.classList.contains('show');

            // Cerrar otros menús abiertos
            document.querySelectorAll('.devioz-period-menu.show').forEach((m) => {
                if (m !== menu) m.classList.remove('show');
            });
            document.querySelectorAll('.devioz-period-trigger.open').forEach((t) => {
                if (t !== trigger) t.classList.remove('open');
            });

            if (!isOpen) {
                menu.classList.add('show');
                trigger.classList.add('open');
                trigger.setAttribute('aria-expanded', 'true');
            } else {
                menu.classList.remove('show');
                trigger.classList.remove('open');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });

        items.forEach((item) => {
            item.addEventListener('mouseenter', () => {
                items.forEach((it) => it.classList.remove('highlighted'));
                item.classList.add('highlighted');
            });

            item.addEventListener('click', (e) => {
                const period = item.dataset.period;
                const label = item.textContent.trim();

                // Si es un enlace (como en lounge o developer), navegación estándar
                if (item.tagName.toLowerCase() === 'a') {
                    return;
                }

                e.preventDefault();
                menu.classList.remove('show');
                trigger.classList.remove('open');
                trigger.setAttribute('aria-expanded', 'false');

                // Actualizar texto en trigger
                if (textSpan) textSpan.textContent = label;

                // Actualizar estado activo
                items.forEach((it) => {
                    it.classList.remove('active');
                    it.classList.remove('highlighted');
                });
                item.classList.add('active');

                // Reflejar parámetro en la URL sin forzar recarga
                try {
                    const currentUrl = new URL(window.location.href);
                    currentUrl.searchParams.set('period', period);
                    window.history.replaceState({}, '', currentUrl.toString());
                } catch (err) {}

                // Recargar estadísticas del feed y gráfica en tiempo real
                loadDashboardPeriodStats(period, label);
            });
        });
    });

    // Cerrar al pulsar fuera del menú
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.devioz-period-dropdown')) {
            document.querySelectorAll('.devioz-period-menu.show').forEach((m) => m.classList.remove('show'));
            document.querySelectorAll('.devioz-period-trigger.open').forEach((t) => {
                t.classList.remove('open');
                t.setAttribute('aria-expanded', 'false');
            });
        }
    });

    // Cerrar con Escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.devioz-period-menu.show').forEach((m) => m.classList.remove('show'));
            document.querySelectorAll('.devioz-period-trigger.open').forEach((t) => {
                t.classList.remove('open');
                t.setAttribute('aria-expanded', 'false');
            });
        }
    });
}

/**
 * ==============================================================================
 * DEVIOZ ENTERPRISE SUITE (CHAT 1 A 1, DOCK, MEET, NOTIFICACIONES Y TRACKER)
 * ==============================================================================
 */
function initDeviozSuite() {
    const appUrlMeta = document.querySelector('meta[name="app-url"]');
    const baseUrl = appUrlMeta ? appUrlMeta.getAttribute('content').replace(/\/+$/, '') : '';

    let activeContactId = null;
    let activeProjectId = null;
    let chatPollInterval = null;
    let currentCallRoomUrl = '';

    // Elementos del Chat Drawer
    const chatDrawer = document.getElementById('deviozChatDrawer');
    const chatBackdrop = document.getElementById('deviozChatBackdrop');
    const chatCloseBtn = document.getElementById('deviozChatCloseBtn');
    const chatForm = document.getElementById('deviozChatForm');
    const chatInput = document.getElementById('deviozChatInput');
    const chatMessagesBody = document.getElementById('deviozChatMessagesBody');
    const chatContactName = document.getElementById('deviozChatContactName');
    const chatContactRole = document.getElementById('deviozChatContactRole');
    const chatContactAvatar = document.getElementById('deviozChatContactAvatar');
    const chatProjectBanner = document.getElementById('deviozChatProjectBanner');
    const chatProjectCode = document.getElementById('deviozChatProjectCode');
    const chatProjectName = document.getElementById('deviozChatProjectName');

    // Botones de Apertura de Chat
    const dockChatBtn = document.getElementById('deviozDockChatBtn');
    const topbarChatBtn = document.getElementById('topbarChatBtn');
    const projectOpenChatBtn = document.getElementById('projectOpenChatBtn');

    // Elementos de Videollamada Devioz Meet
    const videoModalEl = document.getElementById('deviozVideoModal');
    const videoContainer = document.getElementById('deviozVideoContainer');
    const dockVideoBtn = document.getElementById('deviozDockVideoBtn');
    const chatHeaderVideoBtn = document.getElementById('deviozChatHeaderVideoBtn');
    const projectLaunchVideoBtn = document.getElementById('projectLaunchVideoBtn');
    const copyMeetingLinkBtn = document.getElementById('copyMeetingLinkBtn');

    // Elementos de Solicitud de Llamada
    const dockCallBtn = document.getElementById('deviozDockCallBtn');
    const chatHeaderCallBtn = document.getElementById('deviozChatHeaderCallBtn');
    const projectRequestCallBtn = document.getElementById('projectRequestCallBtn');
    const requestCallModalEl = document.getElementById('deviozRequestCallModal');
    const requestCallForm = document.getElementById('deviozRequestCallForm');
    const callRequestReason = document.getElementById('callRequestReason');
    const callRequestQuickSelect = document.getElementById('callRequestQuickSelect');
    const callRequestFeedback = document.getElementById('callRequestFeedback');

    // Elementos de Notificaciones
    const notifCountBadge = document.getElementById('topbarNotificationsCount');
    const notifListEl = document.getElementById('deviozNotificationsList');
    const notifMarkReadBtn = document.getElementById('markAllNotificationsReadBtn');
    const dockChatBadge = document.getElementById('deviozDockChatBadge');
    const topbarChatBadge = document.getElementById('topbarChatBadge');

    // --------------------------------------------------------------------------
    // 1. CHAT DIRECTO 1 A 1
    // --------------------------------------------------------------------------

    function openChat(contactId = null, projectId = null) {
        if (!chatDrawer) return;
        activeContactId = contactId || activeContactId;
        activeProjectId = projectId || activeProjectId;

        chatDrawer.classList.add('active');
        if (chatBackdrop) chatBackdrop.classList.add('active');

        loadConversation(activeContactId, activeProjectId);

        if (!chatPollInterval) {
            // El SSE ya notifica mensajes nuevos al instante; el polling es solo respaldo.
            chatPollInterval = setInterval(() => {
                if (document.hidden) return;
                loadConversation(activeContactId, activeProjectId, false);
            }, 20000);
        }
    }

    function closeChat() {
        if (!chatDrawer) return;
        chatDrawer.classList.remove('active');
        if (chatBackdrop) chatBackdrop.classList.remove('active');
        if (chatPollInterval) {
            clearInterval(chatPollInterval);
            chatPollInterval = null;
        }
    }

    function loadConversation(contactId, projectId, showSpinner = true) {
        if (!chatMessagesBody) return;

        let queryParams = [];
        if (contactId) queryParams.push(`contact_id=${contactId}`);
        if (projectId) queryParams.push(`project_id=${projectId}`);
        const queryString = queryParams.length ? `?${queryParams.join('&')}` : '';

        if (showSpinner && chatMessagesBody.children.length === 0) {
            chatMessagesBody.innerHTML = `
                <div class="text-center py-4 text-muted small">
                    <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                    <div>Cargando conversación...</div>
                </div>`;
        }

        fetch(`${baseUrl}/api/chat/conversation${queryString}`, {
            headers: apiFetchHeaders()
        })
            .then(readApiResponse)
            .then(data => {
                if (!data.success) return;

                // Actualizar datos del interlocutor
                if (data.contact) {
                    activeContactId = data.contact.id;
                    if (chatContactName) chatContactName.textContent = data.contact.name;
                    if (chatContactRole) chatContactRole.textContent = data.contact.role_label;
                    if (chatContactAvatar) chatContactAvatar.src = data.contact.avatar;
                }

                // Actualizar banner de proyecto
                if (data.project && chatProjectBanner) {
                    chatProjectBanner.classList.remove('d-none');
                    if (chatProjectCode) chatProjectCode.textContent = data.project.code;
                    if (chatProjectName) chatProjectName.textContent = data.project.name;
                }

                // Guardar link de reunión
                if (data.call_room) {
                    currentCallRoomUrl = data.call_room.room_url;
                }

                // Renderizar mensajes
                renderMessages(data.messages);

                // Actualizar badges
                updateBadges(data.unread_total);
            })
            .catch(err => console.error('Error cargando chat:', err));
    }

    function renderMessages(messages) {
        if (!chatMessagesBody) return;

        if (!messages || messages.length === 0) {
            chatMessagesBody.innerHTML = `
                <div class="text-center py-5 text-muted small">
                    <div class="mb-2"><i class="fa-solid fa-comments fs-2 text-secondary opacity-50"></i></div>
                    <div class="fw-semibold">Canal Directo de Comunicación</div>
                    <p class="small text-secondary mb-0">Escribe tu primer mensaje o consulta técnica con la administración.</p>
                </div>`;
            return;
        }

        const isScrolledToBottom = (chatMessagesBody.scrollHeight - chatMessagesBody.clientHeight) <= (chatMessagesBody.scrollTop + 50);

        let html = '';
        messages.forEach(msg => {
            const wrapClass = msg.is_mine ? 'mine' : 'theirs';
            const alertClass = (msg.type === 'alert') ? 'bubble-alert' : '';

            html += `
                <div class="devioz-chat-bubble-wrap ${wrapClass}">
                    <div class="devioz-chat-bubble ${alertClass}">
                        ${escapeHtml(msg.body)}
                    </div>
                    <div class="devioz-chat-time">
                        ${msg.date_label} ${msg.is_mine ? (msg.is_read ? '<span class="text-whatsapp-blue ms-1" title="Leído"><i class="fa-solid fa-check-double"></i></span>' : '<span class="text-muted ms-1" title="Entregado"><i class="fa-solid fa-check-double"></i></span>') : ''}
                    </div>
                </div>`;
        });

        chatMessagesBody.innerHTML = html;

        if (isScrolledToBottom || !chatMessagesBody.dataset.scrolledOnce) {
            chatMessagesBody.scrollTop = chatMessagesBody.scrollHeight;
            chatMessagesBody.dataset.scrolledOnce = 'true';
        }
    }

    function sendChatMessage() {
        if (!chatInput) return;
        const text = chatInput.value.trim();
        if (!text) return;

        chatInput.value = '';

        fetch(`${baseUrl}/api/chat/send`, {
            method: 'POST',
            headers: apiFetchHeaders({
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            }),
            body: JSON.stringify({
                receiver_id: activeContactId,
                project_id: activeProjectId,
                body: text,
                type: 'general',
                priority: 'normal'
            })
        })
        .then(readApiResponse)
        .then(data => {
            if (data.success) {
                loadConversation(activeContactId, activeProjectId, false);
            }
        })
        .catch(err => console.error('Error enviando mensaje:', err));
    }

    // Eventos de apertura de chat
    if (dockChatBtn) dockChatBtn.addEventListener('click', () => openChat());
    if (topbarChatBtn) {
        topbarChatBtn.addEventListener('click', () => {
            const role = topbarChatBtn.getAttribute('data-user-role');
            if (role === 'admin') {
                window.location.href = appUrl('/chat');
            } else {
                openChat();
            }
        });
    }

    if (chatBackdrop) chatBackdrop.addEventListener('click', closeChat);
    if (chatCloseBtn) chatCloseBtn.addEventListener('click', closeChat);

    if (projectOpenChatBtn) {
        projectOpenChatBtn.addEventListener('click', () => {
            const contactId = projectOpenChatBtn.getAttribute('data-contact-id');
            openChat(contactId);
        });
    }

    // Envío del chat
    if (chatForm) {
        chatForm.addEventListener('submit', (e) => {
            e.preventDefault();
            sendChatMessage();
        });
    }

    if (chatInput) {
        chatInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendChatMessage();
            }
        });
    }

    // Chips de preguntas frecuentes
    document.querySelectorAll('.devioz-chip-btn').forEach(chip => {
        chip.addEventListener('click', () => {
            if (chatInput) {
                chatInput.value = chip.getAttribute('data-chat-text') || '';
                chatInput.focus();
            }
        });
    });

    // --------------------------------------------------------------------------
    // 2. VIDEOLLAMADA HD DEVIOZ MEET (SIN SALIR DE LA PLATAFORMA)
    // --------------------------------------------------------------------------

    function launchDeviozVideoMeet(customRoomUrl = null) {
        if (!videoContainer || !videoModalEl) return;
        const roomUrl = customRoomUrl || currentCallRoomUrl || `https://meet.jit.si/Devioz-Meet-Room`;

        videoContainer.innerHTML = `
            <iframe
                src="${roomUrl}#config.prejoinPageEnabled=false&config.startWithAudioMuted=false&config.disableDeepLinking=true&config.toolbarButtons=%5B%22microphone%22%2C%22camera%22%2C%22desktop%22%2C%22chat%22%2C%22hangup%22%2C%22tileview%22%2C%22fullscreen%22%2C%22raisehand%22%5D"
                allow="camera; microphone; fullscreen; display-capture; autoplay"
                class="devioz-video-iframe">
            </iframe>`;

        const modal = bootstrap.Modal.getOrCreateInstance(videoModalEl);
        modal.show();
    }

    if (dockVideoBtn) {
        dockVideoBtn.addEventListener('click', () => launchDeviozVideoMeet());
    }

    if (chatHeaderVideoBtn) {
        chatHeaderVideoBtn.addEventListener('click', () => launchDeviozVideoMeet());
    }

    if (projectLaunchVideoBtn) {
        projectLaunchVideoBtn.addEventListener('click', () => {
            const pCode = projectLaunchVideoBtn.getAttribute('data-project-code') || 'DEV';
            const cleanCode = pCode.replace(/[^a-zA-Z0-9]/g, '');
            launchDeviozVideoMeet(`https://meet.jit.si/Devioz-Meet-${cleanCode}`);
        });
    }

    if (videoModalEl) {
        videoModalEl.addEventListener('hidden.bs.modal', () => {
            if (videoContainer) videoContainer.innerHTML = '';
        });
    }

    if (copyMeetingLinkBtn) {
        copyMeetingLinkBtn.addEventListener('click', () => {
            const url = currentCallRoomUrl || 'https://meet.jit.si/Devioz-Meet-Room';
            navigator.clipboard.writeText(url).then(() => {
                copyMeetingLinkBtn.innerHTML = '<i class="fa-solid fa-check me-1 text-success"></i> Copiado!';
                setTimeout(() => {
                    copyMeetingLinkBtn.innerHTML = '<i class="fa-solid fa-link me-1"></i> Copiar Link';
                }, 2200);
            });
        });
    }

    // --------------------------------------------------------------------------
    // 3. SOLICITUD DE LLAMADA / CONTACTO URGENTE
    // --------------------------------------------------------------------------

    function openRequestCallModal(contactId = null, projectId = null) {
        if (!requestCallModalEl) return;
        activeContactId = contactId || activeContactId;
        activeProjectId = projectId || activeProjectId;
        const modal = bootstrap.Modal.getOrCreateInstance(requestCallModalEl);
        modal.show();
    }

    if (dockCallBtn) dockCallBtn.addEventListener('click', () => openRequestCallModal());
    if (chatHeaderCallBtn) chatHeaderCallBtn.addEventListener('click', () => openRequestCallModal());

    if (projectRequestCallBtn) {
        projectRequestCallBtn.addEventListener('click', () => {
            const cId = projectRequestCallBtn.getAttribute('data-contact-id');
            const pId = projectRequestCallBtn.getAttribute('data-project-id');
            openRequestCallModal(cId, pId);
        });
    }

    if (callRequestQuickSelect && callRequestReason) {
        callRequestQuickSelect.addEventListener('change', () => {
            if (callRequestQuickSelect.value !== 'Otro motivo personalizado') {
                callRequestReason.value = callRequestQuickSelect.value;
            } else {
                callRequestReason.value = '';
                callRequestReason.focus();
            }
        });
    }

    if (requestCallForm) {
        requestCallForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!activeContactId) {
                if (callRequestFeedback) {
                    callRequestFeedback.className = 'small text-danger';
                    callRequestFeedback.textContent = 'Selecciona un contacto o inicia la solicitud desde un proyecto asignado.';
                }
                return;
            }
            const reason = callRequestReason ? callRequestReason.value.trim() : '';

            if (callRequestFeedback) {
                callRequestFeedback.className = 'small text-secondary';
                callRequestFeedback.textContent = 'Enviando invitación y creando la sala…';
            }
            fetch(`${baseUrl}/api/chat/request-call`, {
                method: 'POST',
                headers: apiFetchHeaders({
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                }),
                body: JSON.stringify({
                    receiver_id: activeContactId,
                    project_id: activeProjectId,
                    reason: reason || 'Revisión técnica urgente'
                })
            })
            .then(async res => {
                const data = await readApiResponse(res);
                if (!res.ok || !data.success || !data.room_url) {
                    throw new Error(data.message || data.error || 'No se pudo enviar la solicitud.');
                }
                return data;
            })
            .then(data => {
                if (data.success) {
                    const modal = bootstrap.Modal.getInstance(requestCallModalEl);
                    if (modal) modal.hide();

                    currentCallRoomUrl = data.room_url;

                    // Abrir la sala de video de inmediato
                    launchDeviozVideoMeet(data.room_url);

                    // Si el chat estaba abierto, refrescar
                    if (chatDrawer && chatDrawer.classList.contains('active')) {
                        loadConversation(activeContactId, activeProjectId, false);
                    }
                }
            })
            .catch(err => {
                console.error('Error enviando solicitud de llamada:', err);
                if (callRequestFeedback) {
                    callRequestFeedback.className = 'small text-danger';
                    callRequestFeedback.textContent = err.message || 'No se pudo enviar la solicitud.';
                }
            });
        });
    }

    // --------------------------------------------------------------------------
    // 4. CENTRO DE NOTIFICACIONES EN VIVO (TOPBAR)
    // --------------------------------------------------------------------------

    function fetchNotifications() {
        fetch(`${baseUrl}/api/notifications`, { headers: apiFetchHeaders() })
            .then(readApiResponse)
            .then(data => {
                if (!data.success) return;

                updateBadges(data.unread_count);

                if (notifListEl) {
                    if (!data.notifications || data.notifications.length === 0) {
                        notifListEl.innerHTML = '<div class="p-3 text-center text-muted small">No tienes notificaciones pendientes.</div>';
                        return;
                    }

                    let html = '';
                    data.notifications.forEach(n => {
                        const urgentClass = n.is_urgent ? 'urgent' : '';
                        html += `
                            <div class="devioz-notification-item ${urgentClass}" data-contact-id="${n.contact_id || ''}" data-action="${n.action_url}">
                                <img src="${n.avatar}" class="rounded-circle border flex-shrink-0" width="34" height="34" style="object-fit: cover;">
                                <div class="min-w-0 flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <div class="fw-bold small text-truncate text-dark" style="font-size: 0.80rem;">${escapeHtml(n.title)}</div>
                                        <span class="text-muted" style="font-size: 0.65rem;">${n.time}</span>
                                    </div>
                                    <div class="text-secondary small text-truncate" style="font-size: 0.75rem;">${escapeHtml(n.body)}</div>
                                </div>
                            </div>`;
                    });

                    notifListEl.innerHTML = html;

                    // Click en notificación abre chat si aplica
                    notifListEl.querySelectorAll('.devioz-notification-item').forEach(item => {
                        item.addEventListener('click', () => {
                            const cId = item.getAttribute('data-contact-id');
                            const action = item.getAttribute('data-action');
                            if (action && action.startsWith('https://meet.jit.si/')) {
                                launchDeviozVideoMeet(action);
                            } else if (action === '#chat-open' || cId) {
                                openChat(cId);
                            } else if (action && !action.startsWith('#')) {
                                window.location.href = action;
                            }
                        });
                    });
                }
            })
            .catch(err => console.error('Error cargando notificaciones:', err));
    }

    function updateBadges(count) {
        const cnt = parseInt(count, 10) || 0;

        if (notifCountBadge) {
            if (cnt > 0) {
                notifCountBadge.textContent = cnt;
                notifCountBadge.classList.remove('d-none');
            } else {
                notifCountBadge.classList.add('d-none');
            }
        }

        if (dockChatBadge) {
            if (cnt > 0) {
                dockChatBadge.textContent = cnt;
                dockChatBadge.classList.remove('d-none');
            } else {
                dockChatBadge.classList.add('d-none');
            }
        }

        if (topbarChatBadge) {
            if (cnt > 0) {
                topbarChatBadge.textContent = cnt;
                topbarChatBadge.classList.remove('d-none');
            } else {
                topbarChatBadge.classList.add('d-none');
            }
        }
    }

    if (notifMarkReadBtn) {
        notifMarkReadBtn.addEventListener('click', (e) => {
            e.preventDefault();
            fetch(`${baseUrl}/api/notifications/mark-read`, {
                method: 'POST',
                headers: apiFetchHeaders({
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                })
            })
            .then(readApiResponse)
                .then(data => {
                    if (data.success) {
                        updateBadges(0);
                        if (notifListEl) {
                            notifListEl.innerHTML = '<div class="p-3 text-center text-muted small">Todas las notificaciones leídas.</div>';
                        }
                    }
                });
        });
    }

    // --------------------------------------------------------------------------
    // Motor en Tiempo Real (Devioz SSE)
    // --------------------------------------------------------------------------
    let sseSource = null;
    let lastMsgId = 0;

    function initSSE() {
        if (sseSource) sseSource.close();

        sseSource = new EventSource(appUrl('/api/chat/stream?last_msg_id=' + lastMsgId));

        sseSource.onmessage = function(event) {
            const data = JSON.parse(event.data);

            // Actualizar Badge global
            if (data.unread_count !== undefined) {
                if (dockChatBadge) {
                    if (data.unread_count > 0) {
                        dockChatBadge.textContent = data.unread_count;
                        dockChatBadge.classList.remove('d-none');
                    } else {
                        dockChatBadge.classList.add('d-none');
                    }
                }
            }

            if (data.messages && data.messages.length > 0) {
                lastMsgId = data.messages[data.messages.length - 1].id;

                // Si el chat drawer lateral esta abierto, recargarlo
                if (chatDrawer && chatDrawer.classList.contains('active')) {
                    loadConversation(activeContactId, activeProjectId, false);
                }

                // Si la vista Messenger (/chat) está abierta con ese contacto activo, sincronizar en vivo
                if (window.DeviozMessengerActiveContactId && data.messages.some(m => m.sender_id == window.DeviozMessengerActiveContactId)) {
                    if (typeof window.refreshDeviozDirectConversation === 'function') {
                        window.refreshDeviozDirectConversation();
                    }
                }

                // Actualizar notificaciones en la campana
                fetchNotifications();
            }
        };

        sseSource.onerror = function() {
            sseSource.close();
            setTimeout(initSSE, 5000); // Reconectar tras 5s
        };

        sseSource.addEventListener('close', function() {
            sseSource.close();
            initSSE();
        });
    }

    // Iniciar SSE
    initSSE();

    // Liberar la conexión PHP cuando la pestaña está oculta y reconectar al volver
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            if (sseSource) { sseSource.close(); sseSource = null; }
        } else if (!sseSource) {
            initSSE();
            fetchNotifications();
        }
    });

    window.addEventListener('beforeunload', () => {
        if (sseSource) {
            sseSource.close();
            sseSource = null;
        }
    });

    // --------------------------------------------------------------------------
    // 5. ALTERNADOR DE VISTAS DE HITOS (LISTA, GANTT, CALENDARIO)
    // --------------------------------------------------------------------------

    const viewSwitcher = document.getElementById('milestoneViewSwitcher');
    const timelineView = document.getElementById('milestonesTimelineView');
    const ganttView = document.getElementById('milestonesGanttView');
    const calendarView = document.getElementById('milestonesCalendarView');

    if (viewSwitcher && timelineView && ganttView && calendarView) {
        viewSwitcher.querySelectorAll('button').forEach(btn => {
            btn.addEventListener('click', () => {
                const targetView = btn.getAttribute('data-view');

                viewSwitcher.querySelectorAll('button').forEach(b => {
                    b.classList.remove('active', 'text-white');
                    b.classList.add('text-secondary');
                });
                btn.classList.add('active');
                btn.classList.remove('text-secondary');

                timelineView.classList.add('d-none');
                ganttView.classList.add('d-none');
                calendarView.classList.add('d-none');

                if (targetView === 'gantt') {
                    ganttView.classList.remove('d-none');
                } else if (targetView === 'calendar') {
                    calendarView.classList.remove('d-none');
                } else {
                    timelineView.classList.remove('d-none');
                }
            });
        });
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
}

/**
 * 10. Búsqueda Predictiva Reactiva y Selección Automática en Tiempo Real
 * Filtra en vivo en /gallery, /team y /projects, autoselecciona la mejor coincidencia y permite abrir con Enter
 */
function initReactiveLiveSearch() {
    const searchInputs = document.querySelectorAll('input[name="q"], .reactive-search-input');
    if (!searchInputs.length) return;

    searchInputs.forEach(input => {
        const container = document.querySelector('.row.g-4, .row.g-3');
        if (!container) return;

        const cards = Array.from(container.querySelectorAll('.col-md-6, .col-lg-4, .col-xl-4'));
        if (!cards.length) return;

        let debounceTimeout = null;

        // Auto-seleccionar y filtrar en tiempo real
        input.addEventListener('input', () => {
            clearTimeout(debounceTimeout);
            debounceTimeout = setTimeout(() => {
                const query = input.value.trim().toLowerCase();
                let bestMatchCard = null;
                let highestScore = -1;
                let visibleCount = 0;

                cards.forEach(cardCol => {
                    cardCol.classList.remove('is-auto-selected');
                    const text = (cardCol.textContent || '').toLowerCase();

                    if (!query) {
                        cardCol.classList.remove('d-none');
                        visibleCount++;
                        return;
                    }

                    if (text.includes(query)) {
                        cardCol.classList.remove('d-none');
                        visibleCount++;

                        // Relevancia: coincidencia en títulos/nombres
                        const titleEl = cardCol.querySelector('h4, h5, h6, .card-title, .fw-bold');
                        const titleText = titleEl ? (titleEl.textContent || '').toLowerCase() : '';
                        let score = 1;
                        if (titleText.startsWith(query)) score = 10;
                        else if (titleText.includes(query)) score = 5;

                        if (score > highestScore) {
                            highestScore = score;
                            bestMatchCard = cardCol;
                        }
                    } else {
                        cardCol.classList.add('d-none');
                    }
                });

                // Auto-seleccionar visualmente el resultado más relevante
                if (bestMatchCard && query) {
                    bestMatchCard.classList.add('is-auto-selected');
                }

                // Manejo de mensaje si no hay resultados
                let noResultEl = container.querySelector('.search-no-results');
                if (query && visibleCount === 0) {
                    if (!noResultEl) {
                        noResultEl = document.createElement('div');
                        noResultEl.className = 'col-12 search-no-results';
                        container.appendChild(noResultEl);
                    }
                    noResultEl.innerHTML = `<i class="fa-solid fa-magnifying-glass mb-2 fs-4 text-secondary"></i><div class="fw-semibold">No se encontraron resultados para "${input.value}"</div><div class="small text-muted">Prueba con otro término o tecnología.</div>`;
                    noResultEl.classList.remove('d-none');
                } else if (noResultEl) {
                    noResultEl.classList.add('d-none');
                }
            }, 80);
        });

        // Al presionar Enter, abrir directamente la mejor coincidencia sin esperar recarga
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                const autoSelected = container.querySelector('.is-auto-selected');
                if (autoSelected) {
                    e.preventDefault();
                    const targetLink = autoSelected.querySelector('a.btn, a[href]');
                    if (targetLink && targetLink.href) {
                        window.location.href = targetLink.href;
                    }
                }
            }
        });
    });
}

/**
 * 11. Previsualización Automática de Enlaces (Open Graph Previews)
 * Detecta cuando un usuario escribe o pega una URL y genera tarjeta visual interactiva
 */
function initLinkPreviewListeners() {
    const urlInputs = document.querySelectorAll('input[type="url"], input[data-link-preview], #repository_url, #live_url, #video_url');
    if (!urlInputs.length) return;

    urlInputs.forEach(input => {
        let debounceTimer = null;
        let previewContainer = input.parentElement.querySelector('.link-preview-slot');
        if (!previewContainer) {
            previewContainer = document.createElement('div');
            previewContainer.className = 'link-preview-slot';
            input.parentElement.appendChild(previewContainer);
        }

        function checkAndPreview() {
            const rawUrl = input.value.trim();
            if (!rawUrl || !/^https?:\/\//i.test(rawUrl)) {
                previewContainer.innerHTML = '';
                return;
            }

            previewContainer.innerHTML = `
                <div class="d-flex align-items-center gap-2 py-2 text-muted small">
                    <span class="spinner-border spinner-border-sm text-primary" role="status"></span>
                    <span>Obteniendo tarjeta de vista previa...</span>
                </div>
            `;

            fetch(appUrl(`/api/link-preview?url=${encodeURIComponent(rawUrl)}`))
                .then(res => res.json())
                .then(data => {
                    if (!data.success) {
                        previewContainer.innerHTML = '';
                        return;
                    }

                    function esc(s) {
                        if (!s) return '';
                        return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                    }

                    previewContainer.innerHTML = `
                        <a href="${esc(data.url)}" target="_blank" rel="noopener noreferrer" class="link-preview-card">
                            ${data.image ? `<img src="${esc(data.image)}" alt="Preview" class="link-preview-image" loading="lazy" onerror="this.style.display='none'">` : ''}
                            <div class="link-preview-body">
                                <div class="link-preview-site">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                    <span>${esc(data.site_name || 'Enlace Externo')}</span>
                                </div>
                                <div class="link-preview-title text-truncate">${esc(data.title || data.url)}</div>
                                <div class="link-preview-desc">${esc(data.description || 'Recurso oficial vinculado')}</div>
                            </div>
                        </a>
                    `;
                })
                .catch(() => {
                    previewContainer.innerHTML = '';
                });
        }

        input.addEventListener('paste', () => {
            setTimeout(checkAndPreview, 150);
        });

        input.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(checkAndPreview, 350);
        });

        if (input.value.trim().startsWith('http')) {
            checkAndPreview();
        }
    });
}

/**
 * ==============================================================================
 * Devioz SIDEPANEL SLIDER (CAJÓN LATERAL DESLIZANTE)
 * ==============================================================================
 */
function initSidePanel() {
    const backdrop = document.getElementById('deviozSidepanelBackdrop');
    const slider = document.getElementById('deviozSidepanelSlider');
    const closeBtn = document.getElementById('spCloseBtn');

    if (!backdrop || !slider) return;

    window.DeviozSidePanel = {
        isOpen: false,
        activeProjectId: null,

        open: function(projectId) {
            if (!projectId) return;
            this.activeProjectId = projectId;
            this.isOpen = true;

            backdrop.classList.add('active');
            slider.classList.add('active');
            slider.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';

            const loading = document.getElementById('spLoadingState');
            const content = document.getElementById('spContentState');
            if (loading) loading.classList.remove('d-none');
            if (content) content.classList.add('d-none');

            const iframe = document.getElementById('spVideoIframe');
            if (iframe) iframe.src = '';

            fetch(appUrl(`/api/projects/${projectId}/preview`))
                .then(res => {
                    if (!res.ok) throw new Error('Error al consultar proyecto: ' + res.status);
                    return res.json();
                })
                .then(res => {
                    if (!res.success || !res.data) throw new Error(res.error || 'Datos no disponibles');
                    this.render(res.data);
                })
                .catch(err => {
                    console.error('[Devioz SidePanel] Error:', err);
                    if (loading) loading.classList.add('d-none');
                    if (content) {
                        content.classList.remove('d-none');
                        content.innerHTML = `
                            <div class="alert alert-danger my-4 text-center">
                                <i class="fa-solid fa-circle-exclamation me-2 fs-5"></i>
                                <strong>No se pudo cargar la vista previa del proyecto.</strong>
                                <div class="small mt-1 text-muted">${err.message || 'Error de conexión'}</div>
                            </div>
                        `;
                    }
                });
        },

        render: function(p) {
            const loading = document.getElementById('spLoadingState');
            const content = document.getElementById('spContentState');

            const codeEl = document.getElementById('spProjectCode');
            if (codeEl) codeEl.textContent = '#' + (p.code || 'DEV-000');

            const badgeEl = document.getElementById('spProjectStatusBadge');
            if (badgeEl) badgeEl.innerHTML = p.status_badge_html || '';

            const clientEl = document.getElementById('spClientNameText');
            if (clientEl) clientEl.textContent = p.client_name || 'Cliente Corporativo';

            const fullLink = document.getElementById('spFullPageLink');
            if (fullLink) fullLink.href = p.url;
            const primaryBtn = document.getElementById('spPrimaryActionBtn');
            if (primaryBtn) primaryBtn.href = p.url;

            const titleEl = document.getElementById('spProjectTitle');
            if (titleEl) titleEl.textContent = p.name;

            const stackEl = document.getElementById('spTechStack');
            if (stackEl) {
                stackEl.innerHTML = '';
                if (Array.isArray(p.tech_stack) && p.tech_stack.length > 0) {
                    p.tech_stack.forEach(tech => {
                        const span = document.createElement('span');
                        span.className = 'badge text-dark border';
                        span.style.background = '#F1F5F9';
                        span.style.fontSize = '0.72rem';
                        span.style.borderColor = '#DBE2E8';
                        span.textContent = tech;
                        stackEl.appendChild(span);
                    });
                }
            }

            const progressText = document.getElementById('spProgressText');
            if (progressText) progressText.textContent = `${p.progress || 0}%`;
            const progressBar = document.getElementById('spProgressBar');
            if (progressBar) progressBar.style.width = `${p.progress || 0}%`;

            const scoreText = document.getElementById('spScoreText');
            if (scoreText) scoreText.textContent = p.final_score ? `${p.final_score}/100` : 'En Auditoría';
            const scoreBadge = document.getElementById('spScoreBadge');
            if (scoreBadge) {
                if (p.final_score) {
                    scoreBadge.textContent = p.final_score >= 80 ? 'ISO 25010 PASS' : 'REVISIONES QA';
                    scoreBadge.className = p.final_score >= 80 ? 'badge bg-success-subtle text-success p-0 px-1 font-monospace' : 'badge bg-warning-subtle text-warning p-0 px-1 font-monospace';
                } else {
                    scoreBadge.textContent = 'PENDIENTE';
                    scoreBadge.className = 'badge bg-secondary-subtle text-secondary p-0 px-1 font-monospace';
                }
            }

            const sedeText = document.getElementById('spSedeText');
            if (sedeText) sedeText.textContent = p.sede || 'Cercado Central';

            const videoWrap = document.getElementById('spVideoWrapper');
            const videoIframe = document.getElementById('spVideoIframe');
            if (videoWrap && videoIframe) {
                if (p.video_url) {
                    videoIframe.src = p.video_url;
                    videoWrap.classList.remove('d-none');
                } else {
                    videoIframe.src = '';
                    videoWrap.classList.add('d-none');
                }
            }

            const devWrap = document.getElementById('spDeveloperWrapper');
            if (devWrap) {
                if (p.developer) {
                    devWrap.classList.remove('d-none');
                    const devAvatar = document.getElementById('spDevAvatar');
                    if (devAvatar) devAvatar.src = p.developer.avatar || '';
                    const devName = document.getElementById('spDevName');
                    if (devName) devName.textContent = p.developer.name || 'Desarrollador Asignado';
                    const devEmail = document.getElementById('spDevEmail');
                    if (devEmail) devEmail.textContent = p.developer.email || '';
                    const devSede = document.getElementById('spDevSede');
                    if (devSede) devSede.textContent = p.developer.sede || p.sede || 'Devioz Hub';
                } else {
                    devWrap.classList.add('d-none');
                }
            }

            const descEl = document.getElementById('spDescriptionContent');
            if (descEl) {
                descEl.innerHTML = p.description || '<p class="text-muted">Sin descripción detallada registrada.</p>';
            }

            const milestonesWrap = document.getElementById('spMilestonesContainer');
            if (milestonesWrap) {
                milestonesWrap.innerHTML = '';
                if (Array.isArray(p.milestones) && p.milestones.length > 0) {
                    p.milestones.forEach(m => {
                        const item = document.createElement('div');
                        const statusClass = m.status === 'completed' ? 'completed' : (m.status === 'in_progress' ? 'in_progress' : 'pending');
                        const iconHtml = m.status === 'completed'
                            ? '<i class="fa-solid fa-circle-check text-success me-2"></i>'
                            : (m.status === 'in_progress' ? '<i class="fa-solid fa-spinner fa-spin text-primary me-2"></i>' : '<i class="fa-regular fa-circle text-secondary me-2"></i>');

                        const badgeStatus = m.status === 'completed'
                            ? '<span class="badge bg-success-subtle text-success" style="font-size: 0.65rem;">Completado</span>'
                            : (m.status === 'in_progress' ? '<span class="badge bg-primary-subtle text-primary" style="font-size: 0.65rem;">En Curso</span>' : '<span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.65rem;">Pendiente</span>');

                        item.className = `sidepanel-milestone-item ${statusClass}`;
                        item.innerHTML = `
                            <div class="d-flex align-items-center min-w-0">
                                ${iconHtml}
                                <span class="fw-semibold text-dark text-truncate">${m.name}</span>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                <span class="text-muted font-monospace" style="font-size: 0.7rem;">${m.due_date || 'Sin fecha'}</span>
                                ${badgeStatus}
                            </div>
                        `;
                        milestonesWrap.appendChild(item);
                    });
                } else {
                    milestonesWrap.innerHTML = `
                        <div class="p-3 text-center text-muted small border rounded" style="background: #FAFAFA;">
                            <i class="fa-solid fa-clipboard-list me-1"></i> No se han registrado hitos para este ciclo SDLC.
                        </div>
                    `;
                }
            }

            const repoLink = document.getElementById('spRepoLink');
            if (repoLink) {
                if (p.repository_url) {
                    repoLink.href = p.repository_url;
                    repoLink.classList.remove('d-none');
                } else {
                    repoLink.classList.add('d-none');
                }
            }
            const demoLink = document.getElementById('spDemoLink');
            if (demoLink) {
                if (p.live_url) {
                    demoLink.href = p.live_url;
                    demoLink.classList.remove('d-none');
                } else {
                    demoLink.classList.add('d-none');
                }
            }

            if (loading) loading.classList.add('d-none');
            if (content) content.classList.remove('d-none');
        },

        close: function() {
            if (!this.isOpen) return;
            this.isOpen = false;
            this.activeProjectId = null;

            backdrop.classList.remove('active');
            slider.classList.remove('active');
            slider.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';

            const iframe = document.getElementById('spVideoIframe');
            if (iframe) iframe.src = '';
        }
    };

    if (closeBtn) closeBtn.addEventListener('click', () => window.DeviozSidePanel.close());
    backdrop.addEventListener('click', () => window.DeviozSidePanel.close());

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && window.DeviozSidePanel && window.DeviozSidePanel.isOpen) {
            window.DeviozSidePanel.close();
        }
    });

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-sidepanel-project]');
        if (trigger) {
            e.preventDefault();
            e.stopPropagation();
            const pid = trigger.getAttribute('data-sidepanel-project');
            if (pid && window.DeviozSidePanel) {
                window.DeviozSidePanel.open(pid);
            }
        }
    });
}

// ==============================================================================
// 10. CONTROLADOR DEL MÓDULO MESSENGER & CHATS Devioz (/chat & /online)
// ==============================================================================
function initDeviozMessenger() {
    const messengerWrapper = document.querySelector('.devioz-messenger-wrapper');
    if (!messengerWrapper) return;

    let activeChannelType = '';
    let activeContactId = null;

    const chatItems = document.querySelectorAll('.devioz-chat-item');
    const mainEl = document.getElementById('deviozChatMain');
    const chatTitle = document.getElementById('activeChatTitle');
    const chatSubtitle = document.getElementById('activeChatSubtitle');
    const chatAvatarImg = document.getElementById('activeChatAvatarImg');
    const chatBotBadge = document.getElementById('activeChatBotBadge');
    const composerForm = document.getElementById('deviozComposerForm');
    const messageInput = document.getElementById('deviozMessageInput');
    const actionStatus = document.getElementById('deviozChatActionStatus');
    const searchInput = document.getElementById('deviozChatSearchInput');
    const searchClear = document.getElementById('deviozChatSearchClear');
    const videocallBtn = document.getElementById('chatHeaderVideocallBtn');
    const directMessagesContainer = document.getElementById('directMessagesContainer');
    const directLoadingIndicator = document.getElementById('directLoadingIndicator');
    const railButtons = document.querySelectorAll('.ui-rail-btn[data-rail-filter]');
    const categoryHeader = document.querySelector('.devioz-chat-category-header');
    const chipButtons = document.querySelectorAll('.ui-msg-chip[data-read-filter]');

    function setActionStatus(message, isError = false) {
        if (!actionStatus) return;
        actionStatus.textContent = message;
        actionStatus.className = `small px-3 pt-2 ${isError ? 'text-danger' : 'text-secondary'}`;
    }

    function formatFileSize(bytes) {
        if (!bytes || isNaN(bytes)) return '0 KB';
        const num = parseInt(bytes, 10);
        if (num < 1024) return num + ' B';
        if (num < 1024 * 1024) return (num / 1024).toFixed(1) + ' KB';
        return (num / (1024 * 1024)).toFixed(1) + ' MB';
    }

    let activeCustomChannelId = null;
    let replyToMessage = null;
    let editingMessageId = null;
    let scheduledAtValue = '';
    let currentPinnedMessages = [];
    let currentSharedFiles = [];

    const teamsThreadTabs = document.getElementById('teamsThreadTabs');
    const teamsFilesCountBadge = document.getElementById('teamsFilesCountBadge');
    const sharedFilesList = document.getElementById('sharedFilesList');
    const threadSearchBtn = document.getElementById('chatSearchInThreadBtn');
    const threadSearchBar = document.getElementById('chatThreadSearchBar');
    const threadSearchInput = document.getElementById('chatThreadSearchInput');
    const threadSearchCount = document.getElementById('chatThreadSearchCount');
    const threadSearchClose = document.getElementById('chatThreadSearchClose');
    const pinnedBanner = document.getElementById('chatPinnedBanner');
    const pinnedPreview = document.getElementById('chatPinnedPreview');
    const pinnedCountBadge = document.getElementById('chatPinnedCountBadge');
    const replyBanner = document.getElementById('chatReplyBanner');
    const replyAuthorEl = document.getElementById('chatReplyAuthor');
    const replySnippetEl = document.getElementById('chatReplySnippet');
    const cancelContextBtn = document.getElementById('chatCancelContextBtn');
    const mentionPopover = document.getElementById('chatMentionPopover');
    const scheduleBtn = document.getElementById('composerScheduleBtn');
    const schedulePopover = document.getElementById('chatSchedulePopover');
    const scheduleDateTimeInput = document.getElementById('chatScheduleDateTime');
    const scheduleApplyBtn = document.getElementById('chatScheduleApplyBtn');
    const scheduleCancelBtn = document.getElementById('chatScheduleCancelBtn');
    const scheduleActiveBanner = document.getElementById('chatScheduleActiveBanner');
    const scheduleLabel = document.getElementById('chatScheduleLabel');
    const clearScheduleBtn = document.getElementById('chatClearScheduleBtn');
    const approvalBtn = document.getElementById('composerApprovalBtn');
    const approvalForm = document.getElementById('chatApprovalForm');
    const createChannelBtn = document.getElementById('openCreateChannelBtn');
    const createChannelForm = document.getElementById('createChannelForm');
    const newChannelVisibility = document.getElementById('newChannelVisibility');
    const newChannelMembersBox = document.getElementById('newChannelMembersBox');

    function formatChatBody(rawText) {
        let html = escapeHtml(rawText || '');
        html = html.replace(/`([^`]+)`/g, '<code class="teams-inline-code">$1</code>');
        html = html.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        html = html.replace(/\*([^*]+)\*/g, '<em>$1</em>');
        html = html.replace(/(https:\/\/meet\.jit\.si\/[A-Za-z0-9_-]+)/g, '<a href="$1" class="teams-meet-inline-link fw-semibold text-success" data-jitsi-url="$1"><i class="fa-solid fa-video me-1"></i>Unirse a la reunión aquí</a>');
        html = html.replace(/(^|\s)(@[A-Za-zÁÉÍÓÚÑáéíóúñ0-9._-]{2,32})/g, '$1<span class="chat-mention-tag">$2</span>');
        return html.replace(/\n/g, '<br>');
    }

    // Visor interno de Jitsi Meet (abre dentro del sistema sin sacar a otra pestaña)
    const meetModalEl = document.getElementById('deviozMeetModal');
    const meetIframe = document.getElementById('deviozMeetIframe');
    const meetTitleEl = document.getElementById('deviozMeetModalTitle');
    const meetExternalLink = document.getElementById('deviozMeetExternalLink');

    function openEmbeddedJitsi(roomUrl, title = 'Reunión Técnica en Vivo') {
        if (!roomUrl || !meetModalEl || !meetIframe) return;
        const cleanUrl = roomUrl.trim();
        const embedUrl = cleanUrl.includes('#')
            ? cleanUrl
            : `${cleanUrl}#config.prejoinPageEnabled=false&interfaceConfig.SHOW_JITSI_WATERMARK=false`;
        if (meetTitleEl) meetTitleEl.textContent = title;
        if (meetExternalLink) meetExternalLink.href = cleanUrl;
        meetIframe.src = embedUrl;
        if (window.bootstrap?.Modal) {
            bootstrap.Modal.getOrCreateInstance(meetModalEl).show();
        }
    }

    meetModalEl?.addEventListener('hidden.bs.modal', () => {
        if (meetIframe) meetIframe.src = 'about:blank';
    });

    // Visor interno de PDF (muestra el documento dentro del sistema en lugar de descargar)
    const pdfModalEl = document.getElementById('deviozPdfViewerModal');
    const pdfIframe = document.getElementById('deviozPdfIframe');
    const pdfTitleEl = document.getElementById('deviozPdfModalTitle');
    const pdfDownloadBtn = document.getElementById('deviozPdfDownloadBtn');

    function openInternalPdfViewer(pdfUrl, fileName = 'Documento PDF') {
        if (!pdfUrl || !pdfModalEl || !pdfIframe) return;
        if (pdfTitleEl) pdfTitleEl.textContent = fileName;
        if (pdfDownloadBtn) {
            pdfDownloadBtn.href = pdfUrl;
            pdfDownloadBtn.setAttribute('download', fileName);
        }
        pdfIframe.src = `${pdfUrl}#toolbar=1&navpanes=0`;
        if (window.bootstrap?.Modal) {
            bootstrap.Modal.getOrCreateInstance(pdfModalEl).show();
        }
    }

    pdfModalEl?.addEventListener('hidden.bs.modal', () => {
        if (pdfIframe) pdfIframe.src = 'about:blank';
    });

    // Delegación global dentro del chat para abrir PDFs y enlaces Jitsi internamente
    document.getElementById('deviozChatStream')?.addEventListener('click', (e) => {
        const pdfTrigger = e.target.closest('[data-pdf-preview-url]');
        if (pdfTrigger) {
            e.preventDefault();
            openInternalPdfViewer(
                pdfTrigger.getAttribute('data-pdf-preview-url'),
                pdfTrigger.getAttribute('data-pdf-preview-name') || 'Documento PDF'
            );
            return;
        }
        const jitsiTrigger = e.target.closest('[data-jitsi-url]');
        if (jitsiTrigger) {
            e.preventDefault();
            openEmbeddedJitsi(
                jitsiTrigger.getAttribute('data-jitsi-url'),
                chatTitle?.textContent?.trim() ? `Reunión — ${chatTitle.textContent.trim()}` : 'Reunión Devioz Meet'
            );
        }
    });

    function clearComposerContext() {
        replyToMessage = null;
        editingMessageId = null;
        if (replyBanner) replyBanner.classList.add('d-none');
    }

    function clearScheduleState() {
        scheduledAtValue = '';
        if (scheduleDateTimeInput) scheduleDateTimeInput.value = '';
        if (scheduleActiveBanner) scheduleActiveBanner.classList.add('d-none');
    }

    function renderPinnedBanner(pinnedList) {
        currentPinnedMessages = Array.isArray(pinnedList) ? pinnedList : [];
        if (!pinnedBanner) return;
        if (currentPinnedMessages.length === 0) {
            pinnedBanner.classList.add('d-none');
            return;
        }
        const latest = currentPinnedMessages[currentPinnedMessages.length - 1];
        if (pinnedPreview) pinnedPreview.textContent = `${latest.sender_name}: ${latest.body}`;
        if (pinnedCountBadge) pinnedCountBadge.textContent = String(currentPinnedMessages.length);
        pinnedBanner.dataset.targetMsgId = String(latest.id);
        pinnedBanner.classList.remove('d-none');
    }

    function renderSharedFiles(filesList) {
        currentSharedFiles = Array.isArray(filesList) ? filesList : [];
        if (teamsFilesCountBadge) teamsFilesCountBadge.textContent = String(currentSharedFiles.length);
        if (!sharedFilesList) return;
        if (currentSharedFiles.length === 0) {
            sharedFilesList.innerHTML = `
                <div class="text-center py-5 text-secondary small w-100">
                    <i class="fa-regular fa-folder-open fs-2 mb-2 d-block text-muted"></i>
                    Aún no se han compartido archivos en esta conversación.
                </div>`;
            return;
        }
        sharedFilesList.innerHTML = currentSharedFiles.map(f => {
            const isImg = f.type === 'image';
            const isAudio = f.type === 'audio';
            const isPdf = (f.name || '').toLowerCase().endsWith('.pdf') || (f.url || '').toLowerCase().endsWith('.pdf');
            const thumb = isImg
                ? `<img src="${escapeHtml(f.url)}" alt="${escapeHtml(f.name)}" class="teams-file-thumb" loading="lazy">`
                : `<div class="teams-file-icon-box"><i class="fa-solid ${isPdf ? 'fa-file-pdf text-danger' : (isAudio ? 'fa-microphone text-success' : 'fa-file-lines text-primary')}"></i></div>`;
            const pdfAttrs = isPdf
                ? `data-pdf-preview-url="${escapeHtml(f.url)}" data-pdf-preview-name="${escapeHtml(f.name)}"`
                : 'target="_blank" rel="noopener noreferrer"';
            const metaParts = [f.sender_name, f.date_label, f.size ? formatFileSize(f.size) : ''].filter(Boolean).join(' • ');
            return `
                <a href="${escapeHtml(f.url)}" ${pdfAttrs} class="teams-file-card text-decoration-none" title="${escapeHtml(f.name)}">
                    ${thumb}
                    <div class="teams-file-info">
                        <div class="teams-file-name" title="${escapeHtml(f.name)}">${escapeHtml(f.name)}</div>
                        <div class="teams-file-meta" title="${escapeHtml(metaParts)}">${escapeHtml(metaParts)}</div>
                    </div>
                    <span class="teams-file-action-icon" title="${isPdf ? 'Ver PDF' : 'Abrir archivo'}">
                        <i class="fa-solid ${isPdf ? 'fa-eye text-danger' : 'fa-arrow-up-right-from-square text-secondary'}"></i>
                    </span>
                </a>`;
        }).join('');
    }

    function setThreadSubTab(tabName) {
        document.querySelectorAll('.teams-thread-tab').forEach(btn => {
            const isAct = btn.getAttribute('data-thread-tab') === tabName;
            btn.classList.toggle('active', isAct);
            btn.setAttribute('aria-selected', String(isAct));
        });
        const vDirect = document.getElementById('viewDirect');
        const vFiles = document.getElementById('viewSharedFiles');
        if (tabName === 'files') {
            vDirect?.classList.add('d-none');
            vFiles?.classList.remove('d-none');
        } else {
            vFiles?.classList.add('d-none');
            vDirect?.classList.remove('d-none');
        }
    }

    function switchChatView(type, contactId = null, title = '', subtitle = '', avatarUrl = '', isBot = false, customChannelId = null) {
        activeChannelType = type;
        activeContactId = type === 'direct' ? contactId : null;
        activeCustomChannelId = type === 'custom_channel' ? customChannelId : null;
        window.DeviozMessengerActiveContactId = activeContactId;
        setActionStatus('');
        clearComposerContext();
        clearScheduleState();
        if (threadSearchBar) threadSearchBar.classList.add('d-none');
        if (threadSearchInput) threadSearchInput.value = '';
        if (threadSearchCount) threadSearchCount.textContent = '';

        if (mainEl) mainEl.classList.remove('is-empty');
        document.querySelector('.devioz-messenger-container')?.classList.add('mobile-thread-open');

        document.querySelectorAll('.chat-view-container').forEach(el => el.classList.add('d-none'));

        if (chatTitle) chatTitle.innerHTML = title;
        if (chatSubtitle) {
            chatSubtitle.textContent = subtitle;
            chatSubtitle.classList.toggle('d-none', !subtitle);
        }
        if (chatAvatarImg && avatarUrl) chatAvatarImg.src = avatarUrl;
        if (chatBotBadge) {
            if (isBot) chatBotBadge.classList.remove('d-none');
            else chatBotBadge.classList.add('d-none');
        }

        const supportsTeamsTabs = (type === 'direct' || type === 'custom_channel');
        if (teamsThreadTabs) teamsThreadTabs.classList.toggle('d-none', !supportsTeamsTabs);
        if (!supportsTeamsTabs) {
            renderPinnedBanner([]);
            renderSharedFiles([]);
        }

        if (type === 'notes') {
            const v = document.getElementById('viewNotes');
            if (v) v.classList.remove('d-none');
        } else if (type === 'news') {
            const v = document.getElementById('viewNews');
            if (v) v.classList.remove('d-none');
        } else if (type === 'general') {
            const v = document.getElementById('viewGeneral');
            if (v) v.classList.remove('d-none');
        } else if (type === 'direct') {
            setThreadSubTab('messages');
            loadDirectConversation(contactId, null);
        } else if (type === 'custom_channel') {
            setThreadSubTab('messages');
            loadDirectConversation(null, customChannelId);
        }

        const stream = document.getElementById('deviozChatStream');
        if (stream) stream.scrollTop = stream.scrollHeight;
    }

    function loadDirectConversation(contactId, channelId = null) {
        if ((!contactId && !channelId) || !directMessagesContainer) return;
        window.DeviozMessengerActiveContactId = contactId;
        window.refreshDeviozDirectConversation = () => loadDirectConversation(contactId, channelId);
        if (directLoadingIndicator) directLoadingIndicator.classList.remove('d-none');

        const query = channelId
            ? `channel_id=${encodeURIComponent(channelId)}`
            : `contact_id=${encodeURIComponent(contactId)}`;

        return fetch(appUrl(`/api/chat/conversation?${query}`), {
            headers: apiFetchHeaders()
        })
            .then(async res => {
                const data = await readApiResponse(res);
                if (!res.ok || !data.success) {
                    throw new Error(data.message || data.error || 'No se pudo cargar la conversación.');
                }
                return data;
            })
            .then(data => {
                if (directLoadingIndicator) directLoadingIndicator.classList.add('d-none');
                directMessagesContainer.innerHTML = '';
                renderPinnedBanner(data.pinned_messages || []);
                renderSharedFiles(data.shared_files || []);
                if (data.messages && data.messages.length > 0) {
                    data.messages.forEach(m => {
                        appendDirectBubble(m);
                    });
                } else {
                    directMessagesContainer.innerHTML = `
                        <div class="text-center py-5 text-muted small chat-empty-notice">
                            <i class="fa-regular fa-comment-dots fs-3 mb-2 d-block text-secondary"></i>
                            <div class="chat-empty-title">${channelId ? 'Aún no hay publicaciones en este canal.' : 'No hay mensajes anteriores con este contacto.'}</div>
                            <div class="chat-empty-subtitle text-secondary" style="font-size: 0.75rem;">Envía un mensaje, @mención, aprobación, archivo o audio para comenzar.</div>
                        </div>`;
                }
                const stream = document.getElementById('deviozChatStream');
                if (stream) stream.scrollTop = stream.scrollHeight;
            })
            .catch(err => {
                console.error(err);
                if (directLoadingIndicator) directLoadingIndicator.classList.add('d-none');
                directMessagesContainer.innerHTML = `
                    <div class="alert alert-danger small m-3" role="alert">
                        No se pudo cargar esta conversación. ${escapeHtml(err.message)}
                    </div>`;
            });
    }

    function appendDirectBubble(msgOrText, isMine = false, time = 'Ahora', attachment = null) {
        if (!directMessagesContainer) return;

        let msgId = null;
        let senderName = '';
        let text = '';
        let attUrl = null;
        let attType = null;
        let attName = null;
        let attSize = null;
        let isRead = false;
        let isEdited = false;
        let isPinned = false;
        let scheduledAt = null;
        let isScheduledPending = false;
        let replyTo = null;
        let reactions = [];
        let approval = null;

        if (typeof msgOrText === 'object' && msgOrText !== null) {
            msgId = msgOrText.id || msgOrText.message_id || null;
            senderName = msgOrText.sender_name || (msgOrText.is_mine ? 'Tú' : 'Usuario');
            text = msgOrText.body || '';
            isMine = msgOrText.is_mine !== undefined ? !!msgOrText.is_mine : isMine;
            isRead = !!msgOrText.is_read;
            isEdited = !!msgOrText.is_edited;
            isPinned = !!msgOrText.is_pinned;
            scheduledAt = msgOrText.scheduled_at || null;
            isScheduledPending = !!msgOrText.is_scheduled_pending;
            replyTo = msgOrText.reply_to || null;
            reactions = Array.isArray(msgOrText.reactions) ? msgOrText.reactions : [];
            approval = msgOrText.approval || null;
            time = msgOrText.date_label || 'Ahora';
            attUrl = msgOrText.attachment_url || null;
            attType = msgOrText.attachment_type || null;
            attName = msgOrText.attachment_name || null;
            attSize = msgOrText.attachment_size || null;
        } else {
            text = msgOrText || '';
            senderName = isMine ? 'Tú' : 'Usuario';
            if (attachment) {
                attUrl = attachment.url || null;
                attType = attachment.type || null;
                attName = attachment.name || null;
                attSize = attachment.size || null;
            }
        }

        const bubble = document.createElement('div');
        bubble.className = `devioz-msg-bubble ${isMine ? 'outgoing' : 'incoming'}`;
        if (msgId) {
            bubble.dataset.messageId = String(msgId);
        }
        bubble.dataset.rawBody = text;
        bubble.dataset.senderName = senderName;

        // Indicador de estado de entrega y lectura estilo WhatsApp
        const statusCheckHtml = isMine
            ? (isRead
                ? `<span class="msg-status-check text-whatsapp-blue ms-1" title="Leído"><i class="fa-solid fa-check-double"></i></span>`
                : `<span class="msg-status-check text-muted ms-1" title="Entregado"><i class="fa-solid fa-check-double"></i></span>`)
            : '';

        let mediaHtml = '';
        const isImageOnly = (attType === 'image' && attUrl && !text);

        // 1. Nota de voz / Audio
        if (attType === 'audio' && attUrl) {
            mediaHtml += `
                <div class="devioz-voice-player mb-1" data-audio-url="${escapeHtml(attUrl)}">
                    <button type="button" class="voice-play-toggle-btn" title="Reproducir nota de voz">
                        <i class="fa-solid fa-play"></i>
                    </button>
                    <div class="voice-track-info">
                        <div class="voice-track-bar">
                            <div class="voice-track-progress"></div>
                        </div>
                        <div class="d-flex justify-content-between voice-time-label">
                            <span class="voice-current-time">0:00</span>
                            <span class="voice-duration">Nota de voz</span>
                        </div>
                    </div>
                    <audio src="${escapeHtml(attUrl)}" preload="metadata" class="d-none"></audio>
                </div>`;
        }
        // 2. Imagen
        else if (attType === 'image' && attUrl) {
            mediaHtml += `
                <div class="devioz-chat-image-wrapper">
                    <a href="${escapeHtml(attUrl)}" target="_blank" rel="noopener noreferrer">
                        <img src="${escapeHtml(attUrl)}" alt="${escapeHtml(attName || 'Imagen adjunta')}" loading="lazy">
                    </a>
                    ${isImageOnly ? `
                        <div class="devioz-chat-image-overlay-badge">
                            <span>${time || 'Ahora'}</span>
                            ${statusCheckHtml}
                        </div>
                    ` : ''}
                </div>`;
        }
        // 3. Sticker
        else if (attType === 'sticker') {
            const stickerIcon = attUrl || '🚀';
            const stickerCaption = attName || text || '';
            mediaHtml += `
                <div class="devioz-chat-sticker-bubble">
                    <div class="sticker-big-icon">${escapeHtml(stickerIcon)}</div>
                    <div class="sticker-badge-title">${escapeHtml(stickerCaption)}</div>
                </div>`;
            text = ''; // No duplicar texto en stickers
        }
        // 4. Archivo genérico (PDF, DOC, ZIP, XLS, etc.)
        else if (attUrl) {
            const isPdf = attName && attName.toLowerCase().endsWith('.pdf');
            const isZip = attName && (attName.toLowerCase().endsWith('.zip') || attName.toLowerCase().endsWith('.rar'));
            const isDoc = attName && (attName.toLowerCase().endsWith('.doc') || attName.toLowerCase().endsWith('.docx'));
            const isXls = attName && (attName.toLowerCase().endsWith('.xls') || attName.toLowerCase().endsWith('.xlsx'));
            let fileIcon = 'fa-file-lines text-secondary';
            if (isPdf) fileIcon = 'fa-file-pdf text-danger';
            else if (isZip) fileIcon = 'fa-file-zipper text-warning';
            else if (isDoc) fileIcon = 'fa-file-word text-primary';
            else if (isXls) fileIcon = 'fa-file-excel text-success';

            if (isPdf) {
                mediaHtml += `
                    <div class="devioz-chat-file-card devioz-chat-pdf-card">
                        <a href="${escapeHtml(attUrl)}" data-pdf-preview-url="${escapeHtml(attUrl)}" data-pdf-preview-name="${escapeHtml(attName || 'Documento.pdf')}" class="d-flex align-items-center gap-2 text-decoration-none flex-grow-1 min-w-0" title="Abrir PDF en el visor interno">
                            <div class="devioz-chat-file-icon">
                                <i class="fa-solid fa-file-pdf text-danger"></i>
                            </div>
                            <div class="min-w-0 flex-grow-1 overflow-hidden">
                                <div class="devioz-chat-file-name">${escapeHtml(attName || 'Documento.pdf')}</div>
                                <div class="devioz-chat-file-meta">${formatFileSize(attSize)} &bull; <span class="text-danger fw-semibold"><i class="fa-regular fa-eye me-1"></i>Ver PDF</span></div>
                            </div>
                        </a>
                        <a href="${escapeHtml(attUrl)}" download="${escapeHtml(attName || 'documento.pdf')}" class="btn btn-sm btn-light border text-secondary ms-1 px-2 py-1" title="Descargar PDF" aria-label="Descargar PDF">
                            <i class="fa-solid fa-download" style="font-size: 0.72rem;"></i>
                        </a>
                    </div>`;
            } else {
                mediaHtml += `
                    <a href="${escapeHtml(attUrl)}" target="_blank" download="${escapeHtml(attName || 'archivo')}" class="devioz-chat-file-card text-decoration-none" title="${escapeHtml(attName || 'Archivo adjunto')}">
                        <div class="devioz-chat-file-icon">
                            <i class="fa-solid ${fileIcon}"></i>
                        </div>
                        <div class="min-w-0 flex-grow-1 overflow-hidden">
                            <div class="devioz-chat-file-name">${escapeHtml(attName || 'Archivo adjunto')}</div>
                            <div class="devioz-chat-file-meta">${formatFileSize(attSize)} &bull; Descargar</div>
                        </div>
                    </a>`;
            }
        }

        const authorHtml = (activeChannelType === 'custom_channel' && !isMine && senderName)
            ? `<div class="fw-bold text-primary mb-1" style="font-size: 0.72rem;">${escapeHtml(senderName)}</div>`
            : '';

        const replyQuoteHtml = replyTo
            ? `<div class="teams-reply-quote" data-jump-msg="${escapeHtml(String(replyTo.id))}">
                    <div class="fw-bold text-success">${escapeHtml(replyTo.sender_name || 'Mensaje')}</div>
                    <div class="text-secondary text-truncate">${escapeHtml(replyTo.body || '')}</div>
               </div>`
            : '';

        let approvalHtml = '';
        if (approval && approval.status && approval.status !== 'none') {
            const stMap = {
                pending:  { cls: 'bg-warning-subtle text-warning-emphasis', label: 'Pendiente' },
                approved: { cls: 'bg-success-subtle text-success', label: 'Aprobado' },
                rejected: { cls: 'bg-danger-subtle text-danger', label: 'Rechazado' }
            };
            const st = stMap[approval.status] || stMap.pending;
            const decisionMeta = approval.decided_by_name
                ? `<div class="text-secondary mt-1" style="font-size: 0.7rem;">Por ${escapeHtml(approval.decided_by_name)}</div>`
                : '';
            const actionBtns = approval.status === 'pending'
                ? `<div class="teams-approval-actions">
                        <button type="button" class="btn btn-xs btn-success px-2 py-1 teams-approval-btn" data-decision="approved"><i class="fa-solid fa-check me-1"></i>Aprobar</button>
                        <button type="button" class="btn btn-xs btn-outline-danger px-2 py-1 teams-approval-btn" data-decision="rejected"><i class="fa-solid fa-xmark me-1"></i>Rechazar</button>
                   </div>`
                : '';
            approvalHtml = `
                <div class="teams-approval-card">
                    <div class="teams-approval-header">
                        <span class="fw-bold small"><i class="fa-solid fa-file-signature text-primary me-1"></i>${escapeHtml(approval.title || 'Aprobación')}</span>
                        <span class="badge ${st.cls}" style="font-size: 0.65rem;">${st.label}</span>
                    </div>
                    ${decisionMeta}
                    ${actionBtns}
                </div>`;
        }

        const bodyHtml = text ? `<div class="msg-body">${formatChatBody(text)}</div>` : '';
        const editedBadge = isEdited ? `<span class="text-muted fst-italic me-1" style="font-size: 0.66rem;">(editado)</span>` : '';
        const pinnedIcon = isPinned ? `<i class="fa-solid fa-thumbtack text-success me-1" style="font-size: 0.65rem;" title="Mensaje fijado"></i>` : '';
        const scheduledBadge = isScheduledPending && scheduledAt
            ? `<span class="badge bg-info-subtle text-info-emphasis me-1" style="font-size: 0.64rem;" title="Se entregará al destinatario a la hora programada"><i class="fa-regular fa-clock me-1"></i>${escapeHtml(scheduledAt)}</span>`
            : '';

        const renderReactionsHtml = (list) => {
            if (!Array.isArray(list) || list.length === 0) return '';
            return list.map(r => `<button type="button" class="teams-reaction-chip ${r.reacted ? 'reacted' : ''}" data-react-emoji="${escapeHtml(r.emoji)}">${escapeHtml(r.emoji)} <span>${r.count}</span></button>`).join('');
        };

        const footerHtml = isImageOnly ? '' : `
            <div class="msg-footer text-end">
                ${scheduledBadge}${pinnedIcon}${editedBadge}<span class="msg-time">${time || 'Ahora'}</span>
                ${statusCheckHtml}
            </div>`;

        const toolbarHtml = msgId ? `
            <div class="teams-msg-toolbar">
                <button type="button" class="teams-tb-btn" data-quick-react="👍" title="Me gusta">👍</button>
                <button type="button" class="teams-tb-btn" data-quick-react="❤️" title="Me encanta">❤️</button>
                <button type="button" class="teams-tb-btn" data-quick-react="😂" title="Divertido">😂</button>
                <button type="button" class="teams-tb-btn" data-quick-react="🚀" title="Excelente">🚀</button>
                <span class="teams-tb-sep"></span>
                <button type="button" class="teams-tb-btn" data-action="reply" title="Responder / Citar"><i class="fa-solid fa-reply"></i></button>
                <button type="button" class="teams-tb-btn ${isPinned ? 'is-active' : ''}" data-action="pin" title="${isPinned ? 'Desfijar' : 'Fijar mensaje'}"><i class="fa-solid fa-thumbtack"></i></button>
                ${(isMine && text) ? `<button type="button" class="teams-tb-btn" data-action="edit" title="Editar mensaje"><i class="fa-solid fa-pen"></i></button>` : ''}
                ${isMine ? `<button type="button" class="teams-tb-btn is-danger" data-action="delete" title="Eliminar mensaje"><i class="fa-solid fa-trash-can"></i></button>` : ''}
            </div>` : '';

        bubble.innerHTML = `
            ${toolbarHtml}
            <div class="msg-content">
                ${authorHtml}
                ${replyQuoteHtml}
                ${approvalHtml}
                ${mediaHtml}
                ${bodyHtml}
                <div class="teams-reactions-bar">${renderReactionsHtml(reactions)}</div>
                ${footerHtml}
            </div>`;

        // Eventos de la burbuja estilo Teams (Reaccionar, Responder, Fijar, Editar, Eliminar, Aprobar)
        if (msgId) {
            const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

            const toggleReaction = async (emoji) => {
                try {
                    const res = await fetch(appUrl('/api/chat/react'), {
                        method: 'POST',
                        headers: apiFetchHeaders({ 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() }),
                        body: JSON.stringify({ message_id: Number(msgId), emoji })
                    });
                    const resData = await readApiResponse(res);
                    if (res.ok && resData.success) {
                        const bar = bubble.querySelector('.teams-reactions-bar');
                        if (bar) bar.innerHTML = renderReactionsHtml(resData.reactions || []);
                    }
                } catch (_) {}
            };

            bubble.querySelectorAll('[data-quick-react]').forEach(btn => {
                btn.addEventListener('click', (ev) => {
                    ev.stopPropagation();
                    toggleReaction(btn.getAttribute('data-quick-react'));
                });
            });

            bubble.querySelector('.teams-reactions-bar')?.addEventListener('click', (ev) => {
                const chip = ev.target.closest('[data-react-emoji]');
                if (chip) {
                    ev.stopPropagation();
                    toggleReaction(chip.getAttribute('data-react-emoji'));
                }
            });

            bubble.querySelector('[data-jump-msg]')?.addEventListener('click', () => {
                const jumpId = bubble.querySelector('[data-jump-msg]')?.getAttribute('data-jump-msg');
                const target = directMessagesContainer?.querySelector(`[data-message-id="${jumpId}"]`);
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    target.classList.add('teams-msg-highlight');
                    setTimeout(() => target.classList.remove('teams-msg-highlight'), 1400);
                }
            });

            bubble.querySelector('[data-action="reply"]')?.addEventListener('click', (ev) => {
                ev.stopPropagation();
                clearComposerContext();
                replyToMessage = {
                    id: Number(msgId),
                    sender_name: bubble.dataset.senderName || 'Mensaje',
                    body: bubble.dataset.rawBody || attName || 'Archivo adjunto'
                };
                if (replyAuthorEl) replyAuthorEl.textContent = `Respondiendo a ${replyToMessage.sender_name}`;
                if (replySnippetEl) replySnippetEl.textContent = replyToMessage.body;
                if (replyBanner) replyBanner.classList.remove('d-none');
                messageInput?.focus();
            });

            bubble.querySelector('[data-action="edit"]')?.addEventListener('click', (ev) => {
                ev.stopPropagation();
                clearComposerContext();
                editingMessageId = Number(msgId);
                if (replyAuthorEl) replyAuthorEl.textContent = 'Editando mensaje';
                if (replySnippetEl) replySnippetEl.textContent = bubble.dataset.rawBody || '';
                if (replyBanner) replyBanner.classList.remove('d-none');
                if (messageInput) {
                    messageInput.value = bubble.dataset.rawBody || '';
                    messageInput.focus();
                }
            });

            bubble.querySelector('[data-action="pin"]')?.addEventListener('click', async (ev) => {
                ev.stopPropagation();
                try {
                    const res = await fetch(appUrl('/api/chat/pin'), {
                        method: 'POST',
                        headers: apiFetchHeaders({ 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() }),
                        body: JSON.stringify({ message_id: Number(msgId) })
                    });
                    const resData = await readApiResponse(res);
                    if (res.ok && resData.success) {
                        loadDirectConversation(activeContactId, activeCustomChannelId);
                        if (typeof window.showToast === 'function') {
                            window.showToast(resData.is_pinned ? 'Mensaje fijado en la conversación' : 'Mensaje desfijado', 'success');
                        }
                    }
                } catch (_) {}
            });

            bubble.querySelector('[data-action="delete"]')?.addEventListener('click', async (ev) => {
                ev.stopPropagation();
                if (!window.confirm('¿Eliminar este mensaje?')) return;
                try {
                    const res = await fetch(appUrl('/api/chat/delete'), {
                        method: 'POST',
                        headers: apiFetchHeaders({ 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() }),
                        body: JSON.stringify({ message_id: Number(msgId) })
                    });
                    const resData = await readApiResponse(res);
                    if (!res.ok || !resData.success) throw new Error(resData.message || 'No se pudo eliminar el mensaje.');
                    bubble.classList.add('is-deleting');
                    setTimeout(() => bubble.remove(), 180);
                    if (typeof window.showToast === 'function') window.showToast('Mensaje eliminado', 'success');
                } catch (err) {
                    setActionStatus(err.message || 'Error al eliminar el mensaje.', true);
                }
            });

            bubble.querySelectorAll('.teams-approval-btn').forEach(btn => {
                btn.addEventListener('click', async (ev) => {
                    ev.stopPropagation();
                    const decision = btn.getAttribute('data-decision');
                    btn.disabled = true;
                    try {
                        const res = await fetch(appUrl('/api/chat/approval'), {
                            method: 'POST',
                            headers: apiFetchHeaders({ 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() }),
                            body: JSON.stringify({ message_id: Number(msgId), decision })
                        });
                        const resData = await readApiResponse(res);
                        if (res.ok && resData.success) {
                            loadDirectConversation(activeContactId, activeCustomChannelId);
                            if (typeof window.showToast === 'function') {
                                window.showToast(decision === 'approved' ? 'Solicitud aprobada' : 'Solicitud rechazada', 'success');
                            }
                        }
                    } catch (_) {
                        btn.disabled = false;
                    }
                });
            });
        }

        // Inicializar reproductor de audio si existe en esta burbuja
        const voicePlayerEl = bubble.querySelector('.devioz-voice-player');
        if (voicePlayerEl) {
            initSingleVoicePlayer(voicePlayerEl);
        }

        directMessagesContainer.appendChild(bubble);
        const stream = document.getElementById('deviozChatStream');
        if (stream) stream.scrollTop = stream.scrollHeight;
    }

    function initSingleVoicePlayer(playerEl) {
        const audio = playerEl.querySelector('audio');
        const playBtn = playerEl.querySelector('.voice-play-toggle-btn');
        const progressBar = playerEl.querySelector('.voice-track-progress');
        const trackBar = playerEl.querySelector('.voice-track-bar');
        const currentTimeEl = playerEl.querySelector('.voice-current-time');
        const durationEl = playerEl.querySelector('.voice-duration');

        if (!audio || !playBtn) return;

        function formatAudioSecs(seconds) {
            if (isNaN(seconds)) return '0:00';
            const m = Math.floor(seconds / 60);
            const s = Math.floor(seconds % 60);
            return m + ':' + (s < 10 ? '0' : '') + s;
        }

        audio.addEventListener('loadedmetadata', () => {
            if (durationEl && audio.duration && !isNaN(audio.duration) && isFinite(audio.duration)) {
                durationEl.textContent = formatAudioSecs(audio.duration);
            }
        });

        audio.addEventListener('timeupdate', () => {
            if (audio.duration && !isNaN(audio.duration) && isFinite(audio.duration)) {
                const percent = (audio.currentTime / audio.duration) * 100;
                if (progressBar) progressBar.style.width = percent + '%';
            }
            if (currentTimeEl) currentTimeEl.textContent = formatAudioSecs(audio.currentTime);
        });

        audio.addEventListener('ended', () => {
            playBtn.innerHTML = '<i class="fa-solid fa-play"></i>';
            if (progressBar) progressBar.style.width = '0%';
            if (currentTimeEl) currentTimeEl.textContent = '0:00';
        });

        playBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            // Pausar todos los demás audios
            document.querySelectorAll('.devioz-voice-player audio').forEach(otherAudio => {
                if (otherAudio !== audio && !otherAudio.paused) {
                    otherAudio.pause();
                    const otherBtn = otherAudio.closest('.devioz-voice-player')?.querySelector('.voice-play-toggle-btn');
                    if (otherBtn) otherBtn.innerHTML = '<i class="fa-solid fa-play"></i>';
                }
            });

            if (audio.paused) {
                audio.play().then(() => {
                    playBtn.innerHTML = '<i class="fa-solid fa-pause"></i>';
                }).catch(err => {
                    console.warn('Audio play error:', err);
                });
            } else {
                audio.pause();
                playBtn.innerHTML = '<i class="fa-solid fa-play"></i>';
            }
        });

        if (trackBar) {
            trackBar.addEventListener('click', (e) => {
                if (!audio.duration || isNaN(audio.duration)) return;
                const rect = trackBar.getBoundingClientRect();
                const clickX = e.clientX - rect.left;
                const ratio = Math.max(0, Math.min(1, clickX / rect.width));
                audio.currentTime = ratio * audio.duration;
            });
        }
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Click delegado en item del listado de chats (soporta canales creados dinámicamente)
    const chatListEl = document.getElementById('deviozChatList');
    if (chatListEl) {
        chatListEl.addEventListener('click', (e) => {
            const item = e.target.closest('.devioz-chat-item');
            if (!item) return;
            chatListEl.querySelectorAll('.devioz-chat-item').forEach(i => i.classList.remove('active'));
            item.classList.add('active');

            const type = item.getAttribute('data-channel-type');
            const contactId = item.getAttribute('data-contact-id');
            const customChannelId = item.getAttribute('data-custom-channel-id');
            const title = item.getAttribute('data-channel-title') || '';
            const subtitle = item.getAttribute('data-channel-subtitle') || '';
            const avatar = item.getAttribute('data-contact-avatar') || (item.querySelector('img') ? item.querySelector('img').src : '');
            const isBot = false;

            switchChatView(type, contactId, title, subtitle, avatar, isBot, customChannelId);
        });
    }

    // Botón volver a la lista de chats en móvil (< 768px)
    document.getElementById('chatMobileBackBtn')?.addEventListener('click', () => {
        document.querySelector('.devioz-messenger-container')?.classList.remove('mobile-thread-open');
    });

    // Sub-pestañas Chat | Archivos
    document.querySelectorAll('.teams-thread-tab').forEach(tabBtn => {
        tabBtn.addEventListener('click', () => {
            setThreadSubTab(tabBtn.getAttribute('data-thread-tab') || 'messages');
        });
    });

    // Búsqueda dentro de la conversación activa
    threadSearchBtn?.addEventListener('click', () => {
        if (!threadSearchBar) return;
        threadSearchBar.classList.toggle('d-none');
        if (!threadSearchBar.classList.contains('d-none')) {
            threadSearchInput?.focus();
        } else {
            if (threadSearchInput) threadSearchInput.value = '';
            if (threadSearchCount) threadSearchCount.textContent = '';
            directMessagesContainer?.querySelectorAll('.devioz-msg-bubble').forEach(b => {
                b.style.display = '';
                b.classList.remove('teams-msg-highlight');
            });
        }
    });

    threadSearchClose?.addEventListener('click', () => {
        threadSearchBar?.classList.add('d-none');
        if (threadSearchInput) threadSearchInput.value = '';
        if (threadSearchCount) threadSearchCount.textContent = '';
        directMessagesContainer?.querySelectorAll('.devioz-msg-bubble').forEach(b => {
            b.style.display = '';
            b.classList.remove('teams-msg-highlight');
        });
    });

    threadSearchInput?.addEventListener('input', () => {
        const q = (threadSearchInput.value || '').trim().toLowerCase();
        const bubbles = directMessagesContainer ? Array.from(directMessagesContainer.querySelectorAll('.devioz-msg-bubble')) : [];
        let matches = 0;
        bubbles.forEach(b => {
            const content = (b.textContent || '').toLowerCase();
            if (!q || content.includes(q)) {
                b.style.display = '';
                b.classList.toggle('teams-msg-highlight', Boolean(q));
                if (q) matches++;
            } else {
                b.style.display = 'none';
                b.classList.remove('teams-msg-highlight');
            }
        });
        if (threadSearchCount) threadSearchCount.textContent = q ? `${matches} coincidencias` : '';
    });

    // Salto rápido al mensaje fijado
    pinnedBanner?.addEventListener('click', () => {
        const targetId = pinnedBanner.dataset.targetMsgId;
        if (!targetId) return;
        setThreadSubTab('messages');
        const target = directMessagesContainer?.querySelector(`[data-message-id="${targetId}"]`);
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            target.classList.add('teams-msg-highlight');
            setTimeout(() => target.classList.remove('teams-msg-highlight'), 1400);
        }
    });

    cancelContextBtn?.addEventListener('click', () => {
        clearComposerContext();
        if (messageInput && editingMessageId) messageInput.value = '';
    });

    // Autocompletado de menciones @usuario
    const contactDirectory = Array.from(document.querySelectorAll('.devioz-chat-item[data-channel-type="direct"]')).map(el => ({
        id: el.getAttribute('data-contact-id'),
        name: el.getAttribute('data-channel-title') || '',
        avatar: el.getAttribute('data-contact-avatar') || ''
    }));

    messageInput?.addEventListener('input', () => {
        if (!mentionPopover) return;
        const val = messageInput.value;
        const caret = messageInput.selectionStart || val.length;
        const beforeCaret = val.slice(0, caret);
        const match = beforeCaret.match(/(?:^|\s)@([A-Za-zÁÉÍÓÚÑáéíóúñ0-9._-]{0,24})$/);
        if (!match) {
            mentionPopover.classList.add('d-none');
            return;
        }
        const term = match[1].toLowerCase();
        const hits = contactDirectory.filter(c => c.name.toLowerCase().includes(term)).slice(0, 6);
        if (hits.length === 0) {
            mentionPopover.classList.add('d-none');
            return;
        }
        mentionPopover.innerHTML = hits.map(c => `
            <button type="button" class="teams-mention-item" data-mention-name="${escapeHtml(c.name.replace(/\s+/g, '.'))}">
                <img src="${escapeHtml(c.avatar)}" width="24" height="24" class="rounded-circle" alt="">
                <span class="fw-semibold">${escapeHtml(c.name)}</span>
            </button>`).join('');
        mentionPopover.classList.remove('d-none');
    });

    mentionPopover?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-mention-name]');
        if (!btn || !messageInput) return;
        const handle = btn.getAttribute('data-mention-name');
        const val = messageInput.value;
        const caret = messageInput.selectionStart || val.length;
        const before = val.slice(0, caret).replace(/@[A-Za-zÁÉÍÓÚÑáéíóúñ0-9._-]*$/, `@${handle} `);
        messageInput.value = before + val.slice(caret);
        mentionPopover.classList.add('d-none');
        messageInput.focus();
    });

    // Programación de mensajes
    scheduleBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        schedulePopover?.classList.toggle('d-none');
    });
    scheduleCancelBtn?.addEventListener('click', () => schedulePopover?.classList.add('d-none'));
    scheduleApplyBtn?.addEventListener('click', () => {
        const dt = (scheduleDateTimeInput?.value || '').trim();
        if (!dt) return;
        scheduledAtValue = dt;
        if (scheduleLabel) scheduleLabel.textContent = `Programado para: ${dt.replace('T', ' ')}`;
        scheduleActiveBanner?.classList.remove('d-none');
        schedulePopover?.classList.add('d-none');
    });
    clearScheduleBtn?.addEventListener('click', clearScheduleState);

    // Solicitud de Aprobación (Approvals)
    approvalBtn?.addEventListener('click', () => {
        if (activeChannelType !== 'direct' && activeChannelType !== 'custom_channel') {
            setActionStatus('Abre un chat directo o un canal de equipo para enviar una aprobación.', true);
            return;
        }
        const modalEl = document.getElementById('chatApprovalModal');
        if (modalEl && window.bootstrap?.Modal) bootstrap.Modal.getOrCreateInstance(modalEl).show();
    });

    approvalForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const title = (document.getElementById('approvalTitleInput')?.value || '').trim();
        const details = (document.getElementById('approvalDetailsInput')?.value || '').trim();
        if (!title) return;
        const modalEl = document.getElementById('chatApprovalModal');
        if (modalEl && window.bootstrap?.Modal) bootstrap.Modal.getInstance(modalEl)?.hide();
        approvalForm.reset();
        await sendDirectMessageWithPayload({
            body: details || title,
            approval_title: title
        });
    });

    // Crear Canal de Equipo
    createChannelBtn?.addEventListener('click', () => {
        const modalEl = document.getElementById('createChannelModal');
        if (modalEl && window.bootstrap?.Modal) bootstrap.Modal.getOrCreateInstance(modalEl).show();
    });
    newChannelVisibility?.addEventListener('change', () => {
        newChannelMembersBox?.classList.toggle('d-none', newChannelVisibility.value !== 'private');
    });
    createChannelForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const name = (document.getElementById('newChannelName')?.value || '').trim();
        const description = (document.getElementById('newChannelDesc')?.value || '').trim();
        const visibility = newChannelVisibility?.value || 'public';
        const memberIds = Array.from(document.querySelectorAll('.new-channel-member-cb:checked')).map(cb => Number(cb.value));
        if (!name) return;

        try {
            const res = await fetch(appUrl('/api/chat/channels'), {
                method: 'POST',
                headers: apiFetchHeaders({
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                }),
                body: JSON.stringify({ name, description, visibility, member_ids: memberIds })
            });
            const data = await readApiResponse(res);
            if (!res.ok || !data.success || !data.channel) throw new Error(data.message || 'No se pudo crear el canal.');

            const ch = data.channel;
            const list = document.getElementById('deviozCustomChannelsList');
            if (list) {
                const div = document.createElement('div');
                div.className = 'devioz-chat-item';
                div.setAttribute('data-rail-group', 'channels');
                div.setAttribute('data-channel-type', 'custom_channel');
                div.setAttribute('data-custom-channel-id', String(ch.id));
                div.setAttribute('data-channel-title', ch.name);
                div.setAttribute('data-channel-subtitle', (ch.visibility === 'private' ? 'Canal privado' : 'Canal estándar') + (ch.description ? ' • ' + ch.description : ''));
                div.innerHTML = `
                    <div class="devioz-chat-avatar">
                        <div class="channel-icon-box ${ch.visibility === 'private' ? 'bg-amber-box' : 'bg-indigo-box'}">
                            <i class="fa-solid ${ch.visibility === 'private' ? 'fa-lock' : 'fa-hashtag'}"></i>
                        </div>
                    </div>
                    <div class="devioz-chat-info">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="chat-title text-truncate"><strong>${escapeHtml(ch.name)}</strong></span>
                            <span class="badge bg-light text-secondary border" style="font-size: 0.6rem;">${ch.visibility === 'private' ? 'Privado' : 'Público'}</span>
                        </div>
                        <div class="chat-snippet text-truncate">${escapeHtml(ch.description || 'Canal colaborativo de equipo')}</div>
                    </div>`;
                list.prepend(div);
                div.click();
            }

            const modalEl = document.getElementById('createChannelModal');
            if (modalEl && window.bootstrap?.Modal) bootstrap.Modal.getInstance(modalEl)?.hide();
            createChannelForm.reset();
            newChannelMembersBox?.classList.add('d-none');
            if (typeof window.showToast === 'function') window.showToast(`Canal "${ch.name}" creado`, 'success');
        } catch (err) {
            setActionStatus(err.message || 'Error al crear canal.', true);
        }
    });

    // Filtros del Rail Vertical (All / CoPilot / Canales / Equipo / Notas)
    railButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            railButtons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const filter = btn.getAttribute('data-rail-filter');

            chatItems.forEach(item => {
                const group = item.getAttribute('data-rail-group') || item.getAttribute('data-channel-type');
                if (filter === 'all') {
                    item.classList.remove('ui-hidden');
                    item.style.display = 'flex';
                } else if (filter === group) {
                    item.classList.remove('ui-hidden');
                    item.style.display = 'flex';
                } else {
                    item.classList.add('ui-hidden');
                    item.style.display = 'none';
                }
            });

            if (categoryHeader) {
                categoryHeader.style.display = (filter === 'all' || filter === 'direct') ? 'flex' : 'none';
            }

            if (filter === 'notes') {
                const notesItem = document.querySelector('.devioz-chat-item[data-channel-type="notes"]');
                if (notesItem) notesItem.click();
            }
        });
    });

    // Chips All / Unread
    chipButtons.forEach(chip => {
        chip.addEventListener('click', () => {
            chipButtons.forEach(c => c.classList.remove('active'));
            chip.classList.add('active');
            const readFilter = chip.getAttribute('data-read-filter');

            chatItems.forEach(item => {
                if (item.classList.contains('ui-hidden')) return;
                if (readFilter === 'all') {
                    item.style.display = 'flex';
                } else if (readFilter === 'unread') {
                    const hasBadge = item.querySelector('.badge-devioz-bot, .badge, .ui-counter') !== null;
                    item.style.display = hasBadge ? 'flex' : 'none';
                }
            });
        });
    });

    // Botones del Estado Vacío
    const emptyNewChatBtn = document.getElementById('uiEmptyNewChatBtn');
    if (emptyNewChatBtn) {
        emptyNewChatBtn.addEventListener('click', () => {
            const el = document.getElementById('newChatModal');
            if (el) bootstrap.Modal.getOrCreateInstance(el).show();
        });
    }

    // Buscador en lista de chats
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.toLowerCase().trim();
            if (searchClear) {
                if (query.length > 0) searchClear.classList.remove('d-none');
                else searchClear.classList.add('d-none');
            }
            chatItems.forEach(item => {
                const text = item.textContent.toLowerCase();
                if (text.includes(query)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    }

    if (searchClear && searchInput) {
        searchClear.addEventListener('click', () => {
            searchInput.value = '';
            searchClear.classList.add('d-none');
            chatItems.forEach(item => {
                if (!item.classList.contains('ui-hidden')) {
                    item.style.display = 'flex';
                }
            });
        });
    }

    // Elementos Multimedia & Compositor Devioz (TikTok / WhatsApp Style)
    const attachBtn = document.getElementById('composerAttachBtn');
    const fileInput = document.getElementById('deviozChatFileInput');
    const attachmentPreview = document.getElementById('deviozAttachmentPreview');
    const attachmentThumb = document.getElementById('attachmentPreviewThumb');
    const attachmentName = document.getElementById('attachmentPreviewName');
    const attachmentSize = document.getElementById('attachmentPreviewSize');
    const cancelAttachmentBtn = document.getElementById('deviozCancelAttachmentBtn');

    const emojiBtn = document.getElementById('composerEmojiBtn');
    const emojiStickerPopover = document.getElementById('deviozEmojiStickerPopover');
    const closePickerBtn = document.getElementById('closePickerBtn');
    const tabEmojisBtn = document.getElementById('tabEmojisBtn');
    const tabStickersBtn = document.getElementById('tabStickersBtn');
    const pickerTabEmojis = document.getElementById('pickerTabEmojis');
    const pickerTabStickers = document.getElementById('pickerTabStickers');

    const templatesBtn = document.getElementById('composerTemplatesBtn');
    const templatesPopover = document.getElementById('deviozTemplatesPopover');
    const closeTemplatesBtn = document.getElementById('closeTemplatesBtn');

    const micBtn = document.getElementById('composerMicBtn');
    const voiceRecordingBar = document.getElementById('deviozVoiceRecordingBar');
    const voiceTimerEl = document.getElementById('voiceRecordingTimer');
    const btnCancelVoice = document.getElementById('btnCancelVoiceRecording');
    const btnSendVoice = document.getElementById('btnSendVoiceRecording');

    let stagedFile = null;

    // Grabación de voz con MediaRecorder
    let mediaRecorder = null;
    let audioChunks = [];
    let recordingTimerInterval = null;
    let recordingSeconds = 0;
    let mediaStream = null;

    // Función universal para enviar mensajes con o sin adjunto (Chat 1:1 o Canal de Equipo)
    async function sendDirectMessageWithPayload(payload) {
        const hasTarget = (activeChannelType === 'custom_channel' && activeCustomChannelId) || activeContactId;
        if (!hasTarget) {
            setActionStatus('Selecciona un contacto o canal antes de enviar el mensaje.', true);
            return;
        }

        const sendButton = composerForm ? composerForm.querySelector('[type="submit"]') : null;
        if (sendButton) sendButton.disabled = true;
        setActionStatus('Enviando...');

        try {
            let response;
            if (payload.file) {
                const formData = new FormData();
                if (activeChannelType === 'custom_channel' && activeCustomChannelId) {
                    formData.append('channel_id', activeCustomChannelId);
                } else {
                    formData.append('receiver_id', activeContactId);
                }
                formData.append('body', payload.body || '');
                formData.append('attachment', payload.file);
                if (payload.attachment_type) formData.append('attachment_type', payload.attachment_type);
                if (replyToMessage?.id) formData.append('reply_to_id', String(replyToMessage.id));
                if (scheduledAtValue) formData.append('scheduled_at', scheduledAtValue);

                response = await fetch(appUrl('/api/chat/send'), {
                    method: 'POST',
                    headers: apiFetchHeaders({
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }),
                    body: formData
                });
            } else {
                const bodyObj = {
                    body: payload.body || '',
                    attachment_url: payload.attachment_url || null,
                    attachment_type: payload.attachment_type || null,
                    attachment_name: payload.attachment_name || null,
                    attachment_size: payload.attachment_size || null,
                    reply_to_id: replyToMessage?.id || null,
                    scheduled_at: scheduledAtValue || null,
                    approval_title: payload.approval_title || null
                };
                if (activeChannelType === 'custom_channel' && activeCustomChannelId) {
                    bodyObj.channel_id = Number(activeCustomChannelId);
                } else {
                    bodyObj.receiver_id = Number(activeContactId);
                }
                response = await fetch(appUrl('/api/chat/send'), {
                    method: 'POST',
                    headers: apiFetchHeaders({
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }),
                    body: JSON.stringify(bodyObj)
                });
            }

            const data = await readApiResponse(response);
            if (!response.ok || !data.success) {
                throw new Error(data.message || data.error || 'El servidor rechazó el mensaje.');
            }

            // Limpieza y reseteo
            if (messageInput) messageInput.value = '';
            stagedFile = null;
            if (fileInput) fileInput.value = '';
            if (attachmentPreview) attachmentPreview.classList.add('d-none');
            clearComposerContext();
            clearScheduleState();
            setActionStatus('');

            appendDirectBubble(data);
            if (data.attachment_url && data.attachment_type !== 'sticker') {
                loadDirectConversation(activeContactId, activeCustomChannelId);
            }

        } catch (error) {
            console.error('Error enviando mensaje:', error);
            setActionStatus(error.message || 'No se pudo enviar el mensaje. Intenta nuevamente.', true);
        } finally {
            if (sendButton) sendButton.disabled = false;
        }
    }

    // 1. Selector de archivos (Clip)
    if (attachBtn && fileInput) {
        attachBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const canAttach = (activeChannelType === 'direct' && activeContactId)
                || (activeChannelType === 'custom_channel' && activeCustomChannelId);
            if (!canAttach) {
                setActionStatus('Abre una conversación directa o canal de equipo para adjuntar archivos.', true);
                return;
            }
            fileInput.click();
        });
    }

    if (fileInput) {
        fileInput.addEventListener('change', () => {
            if (fileInput.files && fileInput.files.length > 0) {
                stagedFile = fileInput.files[0];
                if (attachmentPreview && attachmentName && attachmentSize) {
                    attachmentName.textContent = stagedFile.name;
                    attachmentSize.textContent = formatFileSize(stagedFile.size);

                    if (stagedFile.type.startsWith('image/')) {
                        const previewUrl = URL.createObjectURL(stagedFile);
                        attachmentThumb.innerHTML = `<img src="${previewUrl}" alt="Preview">`;
                    } else if (stagedFile.type.startsWith('audio/')) {
                        attachmentThumb.innerHTML = `<i class="fa-solid fa-microphone text-danger fs-5"></i>`;
                    } else if (stagedFile.name.toLowerCase().endsWith('.pdf')) {
                        attachmentThumb.innerHTML = `<i class="fa-solid fa-file-pdf text-danger fs-5"></i>`;
                    } else if (stagedFile.name.toLowerCase().endsWith('.zip') || stagedFile.name.toLowerCase().endsWith('.rar')) {
                        attachmentThumb.innerHTML = `<i class="fa-solid fa-file-zipper text-warning fs-5"></i>`;
                    } else {
                        attachmentThumb.innerHTML = `<i class="fa-solid fa-file-lines text-primary fs-5"></i>`;
                    }

                    attachmentPreview.classList.remove('d-none');
                }
            }
        });
    }

    if (cancelAttachmentBtn) {
        cancelAttachmentBtn.addEventListener('click', () => {
            stagedFile = null;
            if (fileInput) fileInput.value = '';
            if (attachmentPreview) attachmentPreview.classList.add('d-none');
        });
    }

    // 2. Grabación de Notas de Voz (Estilo TikTok / WhatsApp)
    if (micBtn) {
        micBtn.addEventListener('click', async (e) => {
            e.preventDefault();
            if (activeChannelType !== 'direct' || !activeContactId) {
                setActionStatus('Abre una conversación directa con un contacto antes de grabar notas de voz.', true);
                return;
            }

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                setActionStatus('Tu navegador o conexión actual no permite acceso al micrófono.', true);
                return;
            }

            try {
                mediaStream = await navigator.mediaDevices.getUserMedia({ audio: true });
                audioChunks = [];
                recordingSeconds = 0;
                if (voiceTimerEl) voiceTimerEl.textContent = '0:00';

                if (composerForm) composerForm.classList.add('d-none');
                if (voiceRecordingBar) voiceRecordingBar.classList.remove('d-none');

                let mimeType = 'audio/webm';
                if (window.MediaRecorder && MediaRecorder.isTypeSupported('audio/webm;codecs=opus')) {
                    mimeType = 'audio/webm;codecs=opus';
                } else if (window.MediaRecorder && MediaRecorder.isTypeSupported('audio/ogg;codecs=opus')) {
                    mimeType = 'audio/ogg;codecs=opus';
                } else if (window.MediaRecorder && MediaRecorder.isTypeSupported('audio/mp4')) {
                    mimeType = 'audio/mp4';
                }

                mediaRecorder = new MediaRecorder(mediaStream, { mimeType });
                mediaRecorder.ondataavailable = (event) => {
                    if (event.data && event.data.size > 0) {
                        audioChunks.push(event.data);
                    }
                };

                mediaRecorder.start(200);

                clearInterval(recordingTimerInterval);
                recordingTimerInterval = setInterval(() => {
                    recordingSeconds++;
                    const m = Math.floor(recordingSeconds / 60);
                    const s = recordingSeconds % 60;
                    if (voiceTimerEl) voiceTimerEl.textContent = m + ':' + (s < 10 ? '0' : '') + s;
                }, 1000);

            } catch (micErr) {
                console.error('Error al acceder al micrófono:', micErr);
                setActionStatus('Permite el permiso de micrófono en tu navegador para grabar notas de voz.', true);
            }
        });
    }

    if (btnCancelVoice) {
        btnCancelVoice.addEventListener('click', () => {
            if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                mediaRecorder.stop();
            }
            if (mediaStream) {
                mediaStream.getTracks().forEach(track => track.stop());
                mediaStream = null;
            }
            clearInterval(recordingTimerInterval);
            audioChunks = [];
            if (voiceRecordingBar) voiceRecordingBar.classList.add('d-none');
            if (composerForm) composerForm.classList.remove('d-none');
            setActionStatus('Grabación de voz descartada.');
            setTimeout(() => setActionStatus(''), 2500);
        });
    }

    if (btnSendVoice) {
        btnSendVoice.addEventListener('click', () => {
            if (!mediaRecorder || mediaRecorder.state === 'inactive') return;
            const durationTxt = voiceTimerEl ? voiceTimerEl.textContent : '0:00';

            mediaRecorder.onstop = async () => {
                if (mediaStream) {
                    mediaStream.getTracks().forEach(track => track.stop());
                    mediaStream = null;
                }
                clearInterval(recordingTimerInterval);
                if (voiceRecordingBar) voiceRecordingBar.classList.add('d-none');
                if (composerForm) composerForm.classList.remove('d-none');

                if (audioChunks.length === 0) {
                    setActionStatus('No se grabó ningún audio.', true);
                    return;
                }

                const finalMime = mediaRecorder.mimeType || 'audio/webm';
                const audioBlob = new Blob(audioChunks, { type: finalMime });
                const ext = finalMime.includes('ogg') ? 'ogg' : (finalMime.includes('mp4') ? 'm4a' : 'webm');
                const audioFile = new File([audioBlob], `nota_voz_${Date.now()}.${ext}`, { type: finalMime });

                await sendDirectMessageWithPayload({
                    file: audioFile,
                    attachment_type: 'audio',
                    body: `Nota de voz (${durationTxt})`
                });
            };

            mediaRecorder.stop();
        });
    }

    // 3. Panel Flotante de Emojis & Stickers
    if (emojiBtn && emojiStickerPopover) {
        emojiBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (templatesPopover) templatesPopover.classList.add('d-none');
            emojiStickerPopover.classList.toggle('d-none');
        });
    }

    if (closePickerBtn && emojiStickerPopover) {
        closePickerBtn.addEventListener('click', () => {
            emojiStickerPopover.classList.add('d-none');
        });
    }

    if (tabEmojisBtn && tabStickersBtn && pickerTabEmojis && pickerTabStickers) {
        tabEmojisBtn.addEventListener('click', () => {
            tabEmojisBtn.classList.add('active');
            tabStickersBtn.classList.remove('active');
            pickerTabEmojis.classList.remove('d-none');
            pickerTabStickers.classList.add('d-none');
        });
        tabStickersBtn.addEventListener('click', () => {
            tabStickersBtn.classList.add('active');
            tabEmojisBtn.classList.remove('active');
            pickerTabStickers.classList.remove('d-none');
            pickerTabEmojis.classList.add('d-none');
        });
    }

    // Inserción de emoji en el cursor
    document.querySelectorAll('.emoji-cell').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const emoji = btn.getAttribute('data-emoji');
            if (!emoji || !messageInput) return;

            const start = messageInput.selectionStart || 0;
            const end = messageInput.selectionEnd || 0;
            const val = messageInput.value;
            messageInput.value = val.substring(0, start) + emoji + val.substring(end);
            messageInput.selectionStart = messageInput.selectionEnd = start + emoji.length;
            messageInput.focus();
        });
    });

    // Envío inmediato de Sticker estilo TikTok / WhatsApp
    document.querySelectorAll('.sticker-card').forEach(card => {
        card.addEventListener('click', async (e) => {
            e.stopPropagation();
            const stickerTag = card.getAttribute('data-sticker') || 'Sticker';
            const stickerIcon = card.getAttribute('data-sticker-icon') || '🚀';

            if (activeChannelType !== 'direct' || !activeContactId) {
                setActionStatus('Abre una conversación directa con un usuario antes de enviar stickers.', true);
                return;
            }

            if (emojiStickerPopover) emojiStickerPopover.classList.add('d-none');

            await sendDirectMessageWithPayload({
                body: stickerTag,
                attachment_url: stickerIcon,
                attachment_type: 'sticker',
                attachment_name: stickerTag
            });
        });
    });

    // 4. Panel de Plantillas Rápidas y Comandos
    if (templatesBtn && templatesPopover) {
        templatesBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (emojiStickerPopover) emojiStickerPopover.classList.add('d-none');
            templatesPopover.classList.toggle('d-none');
        });
    }

    if (closeTemplatesBtn && templatesPopover) {
        closeTemplatesBtn.addEventListener('click', () => {
            templatesPopover.classList.add('d-none');
        });
    }

    document.querySelectorAll('.quick-template-item').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const tmpl = btn.getAttribute('data-template');
            if (tmpl && messageInput) {
                messageInput.value = tmpl;
                messageInput.focus();
            }
            if (templatesPopover) templatesPopover.classList.add('d-none');
        });
    });

    // Cerrar popovers al hacer click fuera
    document.addEventListener('click', (e) => {
        if (emojiStickerPopover && !emojiStickerPopover.contains(e.target) && e.target !== emojiBtn && !emojiBtn.contains(e.target)) {
            emojiStickerPopover.classList.add('d-none');
        }
        if (templatesPopover && !templatesPopover.contains(e.target) && e.target !== templatesBtn && !templatesBtn.contains(e.target)) {
            templatesPopover.classList.add('d-none');
        }
    });

    // Formulario de envío
    if (composerForm && messageInput) {
        composerForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const text = messageInput.value.trim();

            if (activeChannelType === 'direct' || activeChannelType === 'custom_channel') {
                if (editingMessageId) {
                    if (!text) return;
                    try {
                        const res = await fetch(appUrl('/api/chat/edit'), {
                            method: 'POST',
                            headers: apiFetchHeaders({
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                            }),
                            body: JSON.stringify({ message_id: editingMessageId, body: text })
                        });
                        const resData = await readApiResponse(res);
                        if (!res.ok || !resData.success) throw new Error(resData.message || 'No se pudo editar el mensaje.');
                        if (messageInput) messageInput.value = '';
                        clearComposerContext();
                        loadDirectConversation(activeContactId, activeCustomChannelId);
                    } catch (err) {
                        setActionStatus(err.message || 'Error al editar el mensaje.', true);
                    }
                    return;
                }
                if (!text && !stagedFile) return;

                await sendDirectMessageWithPayload({
                    body: text,
                    file: stagedFile
                });
                return;
            }

            if (!text) return;

            messageInput.value = '';
            const now = new Date();
            const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

            if (activeChannelType === 'notes') {
                const notesContainer = document.getElementById('notesMessagesContainer');
                if (notesContainer) {
                    const bubble = document.createElement('div');
                    bubble.className = 'devioz-msg-bubble outgoing';
                    bubble.innerHTML = `
                        <div class="msg-content">
                            <div class="msg-body">${escapeHtml(text).replace(/\n/g, '<br>')}</div>
                            <div class="msg-footer text-end"><span class="msg-time">${timeStr}</span></div>
                        </div>`;
                    notesContainer.appendChild(bubble);
                }
            } else if (activeChannelType === 'general') {
                const gContainer = document.getElementById('generalMessagesContainer');
                if (gContainer) {
                    const bubble = document.createElement('div');
                    bubble.className = 'devioz-msg-bubble outgoing';
                    bubble.innerHTML = `
                        <div class="msg-content">
                            <div class="msg-body">${escapeHtml(text).replace(/\n/g, '<br>')}</div>
                            <div class="msg-footer text-end"><span class="msg-time">${timeStr}</span></div>
                        </div>`;
                    gContainer.appendChild(bubble);
                }
            }
        });

        messageInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                composerForm.dispatchEvent(new Event('submit'));
            }
        });
    }

    if (videocallBtn) {
        videocallBtn.addEventListener('click', async () => {
            const isDirect = activeChannelType === 'direct' && activeContactId;
            const isChannel = activeChannelType === 'custom_channel' && activeCustomChannelId;
            if (!isDirect && !isChannel) {
                setActionStatus('Abre una conversación directa o un canal antes de iniciar la videollamada.', true);
                return;
            }

            setActionStatus('Preparando la sala Devioz Meet dentro del sistema…');
            try {
                let roomUrl = '';
                const titleLabel = chatTitle?.textContent?.trim() ? `Reunión — ${chatTitle.textContent.trim()}` : 'Reunión Devioz Meet';

                if (isDirect) {
                    const response = await fetch(appUrl('/api/chat/request-call'), {
                        method: 'POST',
                        headers: apiFetchHeaders({
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        }),
                        body: JSON.stringify({
                            receiver_id: activeContactId,
                            reason: 'Videollamada directa desde Messenger'
                        })
                    });
                    const data = await readApiResponse(response);
                    if (!response.ok || !data.success || !data.room_url) {
                        throw new Error(data.message || data.error || 'No se pudo crear la sala de llamada.');
                    }
                    roomUrl = data.room_url;
                } else {
                    const rand = Math.random().toString(36).slice(2, 10) + Date.now().toString(36);
                    roomUrl = `https://meet.jit.si/Devioz-Canal-${activeCustomChannelId}-${rand}`;
                    await sendDirectMessageWithPayload({
                        body: `Reunión de canal iniciada. Entrar aquí: ${roomUrl}`
                    });
                }

                setActionStatus('');
                openEmbeddedJitsi(roomUrl, titleLabel);
            } catch (error) {
                console.error('Error iniciando videollamada:', error);
                setActionStatus(error.message || 'No se pudo iniciar la videollamada.', true);
            }
        });
    }

    document.querySelectorAll('.start-contact-direct-btn').forEach(b => {
        b.addEventListener('click', () => {
            const cid = b.getAttribute('data-contact-id');
            const target = document.querySelector(`.devioz-chat-item[data-contact-id="${cid}"]`);
            if (target) {
                target.click();
                const m = bootstrap.Modal.getInstance(document.getElementById('newChatModal'));
                if (m) m.hide();
            }
        });
    });

    const newChatBtn = document.getElementById('chatNewConversationBtn');
    if (newChatBtn) {
        newChatBtn.addEventListener('click', () => {
            const el = document.getElementById('newChatModal');
            if (el) bootstrap.Modal.getOrCreateInstance(el).show();
        });
    }

    // Inicialización según parámetros de URL o estado vacío Devioz
    const initialChannel = messengerWrapper.getAttribute('data-initial-channel') || '';
    const initialContact = messengerWrapper.getAttribute('data-initial-contact') || '0';

    if (initialContact && parseInt(initialContact, 10) > 0) {
        const contactItem = document.querySelector(`.devioz-chat-item[data-contact-id="${initialContact}"]`);
        if (contactItem) contactItem.click();
    } else if (initialChannel && initialChannel !== '') {
        const channelItem = document.querySelector(`.devioz-chat-item[data-channel-type="${initialChannel}"]`);
        if (channelItem) {
            channelItem.click();
            const railTarget = document.querySelector(`.ui-rail-btn[data-rail-filter="${initialChannel}"]`);
            if (railTarget) {
                railButtons.forEach(b => b.classList.remove('active'));
                railTarget.classList.add('active');
            }
        }
    } else {
        // Estado vacío exacto a Devioz
        if (mainEl) mainEl.classList.add('is-empty');
        chatItems.forEach(i => i.classList.remove('active'));
    }
}
