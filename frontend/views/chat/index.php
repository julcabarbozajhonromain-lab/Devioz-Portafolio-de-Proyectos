<?php

declare(strict_types=1);

/** @var \App\Models\User $currentUser */
/** @var array $contacts */
/** @var int $selectedContactId */
/** @var string $selectedChannel */
/** @var array $companyNews */
/** @var array $generalMessages */
/** @var array $personalNotes */
?>
<?php
$isEmptyState = ($selectedChannel === '' && $selectedContactId === 0);
$directCount = count($contacts);
?>
<div class="devioz-messenger-wrapper" data-initial-channel="<?= e($selectedChannel) ?>" data-initial-contact="<?= (int)$selectedContactId ?>">
    <!-- Contenedor Principal (Estilo Devioz Messenger: Rail + Lista + Conversación) -->
    <div class="devioz-messenger-container has-rail">

        <!-- ===================================================================== -->
        <!-- RAIL VERTICAL DE CATEGORÍAS -->
        <!-- ===================================================================== -->
        <nav class="ui-msg-rail" aria-label="Categorías del Messenger">
            <button type="button" class="ui-rail-btn active" data-rail-filter="all" title="Todos los chats">
                <span class="ui-rail-icon"><i class="fa-solid fa-house"></i></span>
                <span class="ui-rail-label">Todos</span>
                <span class="ui-rail-badge d-none" id="uiRailUnreadBadge">0</span>
            </button>
            <button type="button" class="ui-rail-btn" data-rail-filter="channels" title="Canales">
                <span class="ui-rail-icon"><i class="fa-solid fa-bullhorn"></i></span>
                <span class="ui-rail-label">Canales</span>
            </button>
            <button type="button" class="ui-rail-btn" data-rail-filter="direct" title="Equipo técnico">
                <span class="ui-rail-icon"><i class="fa-solid fa-user-group"></i></span>
                <span class="ui-rail-label">Equipo</span>
            </button>
            <button type="button" class="ui-rail-btn" data-rail-filter="notes" title="Mis notas">
                <span class="ui-rail-icon"><i class="fa-solid fa-bookmark"></i></span>
                <span class="ui-rail-label">Notas</span>
            </button>
        </nav>

        <!-- ===================================================================== -->
        <!-- PANEL IZQUIERDO: LISTA DE CHATS, CANALES Y EMPLEADOS                 -->
        <!-- ===================================================================== -->
        <aside class="devioz-chat-sidebar">
            <!-- Barra Superior de Herramientas -->
            <div class="devioz-chat-sidebar-header">
                <button type="button" class="btn-icon-devioz" title="Directorio de Contactos" id="chatContactsDirectoryBtn">
                    <i class="fa-solid fa-address-book"></i>
                </button>
                <div class="devioz-chat-search-box flex-grow-1">
                    <i class="fa-solid fa-magnifying-glass search-icon"></i>
                    <input type="text" id="deviozChatSearchInput" placeholder="Buscar un empleado o chat" autocomplete="off">
                    <button type="button" class="clear-search-btn d-none" id="deviozChatSearchClear">&times;</button>
                </div>
                <button type="button" class="btn-icon-devioz text-primary" title="Nuevo Chat" id="chatNewConversationBtn">
                    <i class="fa-regular fa-pen-to-square"></i>
                </button>
            </div>

            <!-- Chips de Filtro (Devioz: All / Unread) -->
            <div class="ui-msg-chips">
                <button type="button" class="ui-msg-chip active" data-read-filter="all">Todos</button>
                <button type="button" class="ui-msg-chip" data-read-filter="unread">No leídos <span class="ui-chip-count d-none" id="uiUnreadChipCount">0</span></button>
            </div>

            <!-- Listado de Conversaciones & Canales -->
            <div class="devioz-chat-list" id="deviozChatList">

                <!-- 2. Canal Noticias de la Compañía -->
                <div class="devioz-chat-item <?= $selectedChannel === 'news' ? 'active' : '' ?>"
                     data-rail-group="channels" data-channel-type="news"
                     data-channel-id="news"
                     data-channel-title="Noticias de la compañía"
                     data-channel-subtitle="1 suscriptor &bull; Comunicados oficiales y arquitectura">
                    <div class="devioz-chat-avatar">
                        <div class="channel-icon-box bg-emerald-box">
                            <i class="fa-solid fa-newspaper"></i>
                        </div>
                    </div>
                    <div class="devioz-chat-info">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="chat-title"><strong>Noticias de la compañía</strong></span>
                            <span class="chat-time text-muted">Sáb</span>
                        </div>
                        <div class="chat-snippet text-truncate">
                            Comparta noticias e información importante. Sígalas para mantenerse al tanto...
                        </div>
                    </div>
                </div>

                <!-- 3. Canal Chat General -->
                <div class="devioz-chat-item <?= $selectedChannel === 'general' ? 'active' : '' ?>"
                     data-rail-group="channels" data-channel-type="general"
                     data-channel-id="general"
                     data-channel-title="Chat general"
                     data-channel-subtitle="Canal público de ingeniería &bull; Todo el equipo">
                    <div class="devioz-chat-avatar">
                        <div class="channel-icon-box bg-emerald-box">
                            <i class="fa-solid fa-comments"></i>
                        </div>
                    </div>
                    <div class="devioz-chat-info">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="chat-title"><strong>Chat general</strong></span>
                            <span class="chat-time text-muted">Sáb</span>
                        </div>
                        <div class="chat-snippet text-truncate">
                            Utilice el chat general para comunicarse, intercambiar ideas y compartir su...
                        </div>
                    </div>
                </div>

                <!-- 4. Canal Notas Personales -->
                <div class="devioz-chat-item <?= $selectedChannel === 'notes' ? 'active' : '' ?>"
                     data-rail-group="notes" data-channel-type="notes"
                     data-channel-id="notes"
                     data-channel-title="Notas"
                     data-channel-subtitle="Visible solamente para usted &bull; Bloc de notas personal">
                    <div class="devioz-chat-avatar">
                        <div class="channel-icon-box bg-blue-box">
                            <i class="fa-solid fa-bookmark"></i>
                        </div>
                    </div>
                    <div class="devioz-chat-info">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="chat-title"><strong>Notas</strong></span>
                            <span class="chat-time text-muted">0:23</span>
                        </div>
                        <div class="chat-snippet text-truncate">
                            Mis notas: Un bloc de notas para guardar mensajes, archivos y enlaces...
                        </div>
                    </div>
                </div>

                <!-- Separador de Canales de Equipo (Estilo Microsoft Teams) -->
                <div class="devioz-chat-category-header" data-rail-group-header="channels">
                    <span>CANALES DE EQUIPO</span>
                    <button type="button" class="btn btn-xs btn-teams-add-channel" id="openCreateChannelBtn" title="Crear nuevo canal público o privado">
                        <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Canal
                    </button>
                </div>
                <div id="deviozCustomChannelsList">
                    <?php if (!empty($customChannels)): ?>
                        <?php foreach ($customChannels as $ch): ?>
                            <div class="devioz-chat-item"
                                 data-rail-group="channels"
                                 data-channel-type="custom_channel"
                                 data-custom-channel-id="<?= (int)$ch['id'] ?>"
                                 data-channel-title="<?= e($ch['name']) ?>"
                                 data-channel-subtitle="<?= ($ch['visibility'] === 'private' ? 'Canal privado' : 'Canal estándar') . (!empty($ch['description']) ? ' • ' . e($ch['description']) : '') ?>">
                                <div class="devioz-chat-avatar">
                                    <div class="channel-icon-box <?= $ch['visibility'] === 'private' ? 'bg-amber-box' : 'bg-indigo-box' ?>">
                                        <i class="fa-solid <?= $ch['visibility'] === 'private' ? 'fa-lock' : 'fa-hashtag' ?>"></i>
                                    </div>
                                </div>
                                <div class="devioz-chat-info">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="chat-title text-truncate"><strong><?= e($ch['name']) ?></strong></span>
                                        <span class="badge bg-light text-secondary border" style="font-size: 0.6rem;">
                                            <?= $ch['visibility'] === 'private' ? 'Privado' : 'Público' ?>
                                        </span>
                                    </div>
                                    <div class="chat-snippet text-truncate">
                                        <?= e($ch['description'] ?: 'Canal colaborativo de equipo') ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Separador de Equipo Técnico -->
                <div class="devioz-chat-category-header">
                    <span>EQUIPO TÉCNICO & DIRECTO</span>
                    <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.65rem;"><?= count($contacts) ?></span>
                </div>

                <!-- Lista de Contactos Directos (Usuarios 1 a 1) -->
                <?php foreach ($contacts as $contact): ?>
                    <div class="devioz-chat-item <?= ($selectedContactId === (int)$contact->id) ? 'active' : '' ?>"
                         data-rail-group="direct" data-channel-type="direct"
                         data-contact-id="<?= (int)$contact->id ?>"
                         data-channel-title="<?= e($contact->name) ?>"
                         data-channel-subtitle="<?= e($contact->isAdmin() ? 'Administrador QA' : 'Ingeniero de Software') ?> &bull; <?= e($contact->sede ?: 'Central') ?>"
                         data-contact-avatar="<?= e($contact->avatarUrl()) ?>"
                         data-contact-role="<?= e($contact->role) ?>">
                        <div class="devioz-chat-avatar position-relative">
                            <img src="<?= e($contact->avatarUrl()) ?>" alt="<?= e($contact->name) ?>" class="rounded-circle" loading="lazy">
                            <span class="online-indicator-dot"></span>
                        </div>
                        <div class="devioz-chat-info">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="chat-title text-truncate">
                                    <strong><?= e($contact->name) ?></strong>
                                </span>
                                <span class="badge-sede" style="font-size: 0.60rem;"><?= e($contact->sede ?: 'Cercado') ?></span>
                            </div>
                            <div class="chat-snippet text-truncate">
                                <?= e($contact->isAdmin() ? 'Supervisión Técnica' : 'Desarrollo Activo') ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

            </div>
        </aside>

        <!-- ===================================================================== -->
        <!-- PANEL DERECHO: VENTANA DE CONVERSACIÓN ACTIVA                         -->
        <!-- ===================================================================== -->
        <main class="devioz-chat-main <?= $isEmptyState ? 'is-empty' : '' ?>" id="deviozChatMain">

            <!-- ESTADO VACÍO (Devioz: "Seleccione un chat para empezar a comunicarse") -->
            <div class="ui-msg-empty-state" id="uiMsgEmptyState">
                <div class="ui-empty-illustration">
                    <div class="ui-empty-card ui-empty-card-back"><i class="fa-solid fa-table-columns"></i></div>
                    <div class="ui-empty-card ui-empty-card-front">
                        <span></span><span></span><span></span>
                    </div>
                    <div class="ui-empty-bubble ui-empty-bubble-chat"><i class="fa-solid fa-comments"></i></div>
                    <div class="ui-empty-bubble ui-empty-bubble-video"><i class="fa-solid fa-video"></i></div>
                </div>
                <h5 class="ui-empty-title">Seleccione un chat para empezar a comunicarse</h5>
                <div class="ui-empty-or">o</div>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <button type="button" class="ui-empty-btn" id="uiEmptyNewChatBtn">
                        <i class="fa-regular fa-pen-to-square me-1"></i> Nuevo chat
                    </button>
                </div>
            </div>

            <!-- Cabecera de la Conversación Activa -->
            <header class="devioz-chat-header" id="activeChatHeader">
                <div class="d-flex align-items-center gap-2 gap-md-3 min-w-0">
                    <button type="button" class="btn-icon-devioz d-md-none flex-shrink-0" id="chatMobileBackBtn" title="Volver a la lista de chats" aria-label="Volver a la lista de chats">
                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    </button>
                    <div class="active-chat-avatar" id="activeChatAvatarBox">
                        <img src="<?= asset('images/devioz-icon.png') ?>" alt="Avatar" class="rounded-circle" id="activeChatAvatarImg">
                    </div>
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge-devioz-bot d-none" id="activeChatBotBadge">24</span>
                            <h6 class="fw-bold mb-0 text-dark text-truncate" id="activeChatTitle" style="font-size: 1rem;">
                                Messenger Devioz
                            </h6>
                        </div>
                        <div class="text-secondary small text-truncate d-none" id="activeChatSubtitle" style="font-size: 0.75rem;">
                        </div>
                    </div>
                </div>

                <!-- Acciones Rápidas del Header (Pestañas Teams, Videollamada Meet, Búsqueda) -->
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <!-- Sub-pestañas estilo Microsoft Teams: Chat | Archivos -->
                    <div class="teams-thread-tabs d-none" id="teamsThreadTabs" role="tablist">
                        <button type="button" class="teams-thread-tab active" data-thread-tab="messages" role="tab" aria-selected="true">
                            <i class="fa-regular fa-comments me-1" aria-hidden="true"></i>Chat
                        </button>
                        <button type="button" class="teams-thread-tab" data-thread-tab="files" role="tab" aria-selected="false">
                            <i class="fa-regular fa-folder-open me-1" aria-hidden="true"></i>Archivos
                            <span class="badge bg-secondary-subtle text-dark ms-1" id="teamsFilesCountBadge">0</span>
                        </button>
                    </div>
                    <!-- Botón Videollamada HD Devioz Meet -->
                    <button type="button" class="btn btn-sm btn-devioz-videocall d-flex align-items-center gap-2" id="chatHeaderVideocallBtn" title="Iniciar Videollamada HD Devioz Meet">
                        <i class="fa-solid fa-video"></i>
                        <span class="d-none d-md-inline">Reunión Meet</span>
                    </button>
                    <button type="button" class="btn-icon-devioz" title="Buscar en esta conversación" id="chatSearchInThreadBtn">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                    <button type="button" class="btn-icon-devioz" title="Alternar panel de información" id="chatToggleInfoPanelBtn">
                        <i class="fa-solid fa-table-columns"></i>
                    </button>
                </div>
            </header>

            <!-- Barra de Búsqueda en la Conversación (Estilo Teams) -->
            <div class="teams-thread-search-bar d-none" id="chatThreadSearchBar">
                <i class="fa-solid fa-magnifying-glass text-secondary" aria-hidden="true"></i>
                <input type="text" id="chatThreadSearchInput" class="form-control form-control-sm border-0 bg-transparent shadow-none" placeholder="Buscar mensajes, menciones o archivos en esta conversación…">
                <span class="small text-secondary font-monospace flex-shrink-0" id="chatThreadSearchCount"></span>
                <button type="button" class="btn btn-sm btn-ghost text-secondary p-1" id="chatThreadSearchClose" aria-label="Cerrar búsqueda">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <!-- Banner de Mensajes Fijados (Pin estilo Teams) -->
            <div class="teams-pinned-banner d-none" id="chatPinnedBanner" role="button" tabindex="0" title="Ir al mensaje fijado">
                <i class="fa-solid fa-thumbtack text-success" aria-hidden="true"></i>
                <div class="min-w-0 flex-grow-1">
                    <span class="fw-bold small text-dark me-1" id="chatPinnedLabel">Fijado:</span>
                    <span class="small text-secondary text-truncate d-inline-block align-bottom" id="chatPinnedPreview" style="max-width: 75%;"></span>
                </div>
                <span class="badge bg-success-subtle text-success" id="chatPinnedCountBadge">1</span>
            </div>

            <!-- Área de Mensajes Desplazable -->
            <div class="devioz-chat-stream" id="deviozChatStream">

                <!-- VISTA 2: Notas Personales -->
                <div class="chat-view-container <?= $selectedChannel === 'notes' ? '' : 'd-none' ?>" id="viewNotes">
                    <div class="chat-date-divider">
                        <span>hoy</span>
                    </div>

                    <!-- Placeholder Ilustrado de Mis Notas -->
                    <div class="devioz-channel-banner-card text-center my-4">
                        <div class="channel-banner-icon bg-blue-subtle text-primary mb-3">
                            <i class="fa-solid fa-bookmark fs-1"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-2">Mis notas</h5>
                        <p class="text-secondary small mx-auto" style="max-width: 460px;">
                            Un bloc de notas para guardar mensajes, archivos y enlaces importantes en un solo lugar. Solo tú tienes acceso a este espacio.
                        </p>
                    </div>

                    <div id="notesMessagesContainer">
                        <?php foreach ($personalNotes as $note): ?>
                            <div class="devioz-msg-bubble outgoing">
                                <div class="msg-content">
                                    <div class="msg-body">
                                        <?= nl2br(e($note['body'])) ?>
                                    </div>
                                    <div class="msg-footer text-end">
                                        <span class="msg-time"><?= date('H:i', strtotime($note['created_at'])) ?></span>
                                        <span class="msg-status-check text-whatsapp-blue ms-1" title="Guardado en notas"><i class="fa-solid fa-check-double"></i></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- VISTA 3: Noticias de la Compañía -->
                <div class="chat-view-container <?= $selectedChannel === 'news' ? '' : 'd-none' ?>" id="viewNews">
                    <div class="chat-date-divider">
                        <span>ayer</span>
                    </div>

                    <!-- Banner Informativo de Noticias -->
                    <div class="devioz-channel-banner-card text-center my-4">
                        <div class="channel-banner-icon bg-emerald-subtle text-emerald mb-3">
                            <i class="fa-solid fa-newspaper fs-1"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-2">Noticias de la compañía</h5>
                        <ul class="text-secondary small list-unstyled d-flex flex-column gap-1 mx-auto" style="max-width: 440px;">
                            <li><i class="fa-solid fa-share text-emerald me-2"></i> Publique noticias y anuncios de la compañía</li>
                            <li><i class="fa-regular fa-eye text-info me-2"></i> Manténgase informado sobre los acontecimientos</li>
                            <li><i class="fa-regular fa-thumbs-up text-primary me-2"></i> Deje comentarios y Me gusta</li>
                        </ul>
                    </div>

                    <!-- Listado de Noticias Corporativas -->
                    <div class="d-flex flex-column gap-3" id="companyNewsFeed">
                        <?php foreach ($companyNews as $news): ?>
                            <?php $author = $news->user(); ?>
                            <div class="devioz-feed-post-card">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <img src="<?= e($author ? $author->avatarUrl() : '') ?>" class="rounded-circle" width="32" height="32" alt="Avatar">
                                    <div>
                                        <strong class="text-dark small"><?= e($author ? $author->name : 'Administración Devioz') ?></strong>
                                        <div class="text-muted" style="font-size: 0.70rem;"><?= format_date($news->created_at) ?></div>
                                    </div>
                                </div>
                                <h6 class="fw-bold text-dark mb-1"><?= e($news->title) ?></h6>
                                <p class="text-secondary small mb-2"><?= nl2br(e($news->content)) ?></p>
                                <?php if ($news->hasLinkPreview()): ?>
                                    <a href="<?= e($news->link_url) ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none d-block p-2 rounded bg-light border small text-primary mb-2">
                                        <i class="fa-solid fa-link me-1"></i> <?= e($news->link_title ?: $news->link_url) ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- VISTA 4: Chat General -->
                <div class="chat-view-container <?= $selectedChannel === 'general' ? '' : 'd-none' ?>" id="viewGeneral">
                    <div class="chat-date-divider">
                        <span>ayer</span>
                    </div>

                    <!-- Banner Informativo del Chat General -->
                    <div class="devioz-channel-banner-card text-center my-4">
                        <div class="channel-banner-icon bg-info-subtle text-info mb-3">
                            <i class="fa-solid fa-comments fs-1"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-2">Chat general</h5>
                        <ul class="text-secondary small list-unstyled d-flex flex-column gap-1 mx-auto" style="max-width: 440px;">
                            <li><i class="fa-solid fa-users text-info me-2"></i> Comuníquese y comparta su experiencia</li>
                            <li><i class="fa-solid fa-bolt text-warning me-2"></i> Intercambie ideas de arquitectura</li>
                            <li><i class="fa-solid fa-rotate text-success me-2"></i> Manténgase sincronizado con su equipo</li>
                        </ul>
                    </div>

                    <div id="generalMessagesContainer">
                        <?php foreach ($generalMessages as $gMsg): ?>
                            <div class="devioz-msg-bubble <?= ($gMsg['sender_id'] == $currentUser->id) ? 'outgoing' : 'incoming' ?>">
                                <?php if ($gMsg['sender_id'] != $currentUser->id): ?>
                                    <div class="msg-avatar">
                                        <img src="<?= e(!empty($gMsg['sender_avatar']) ? $gMsg['sender_avatar'] : 'https://ui-avatars.com/api/?name='.urlencode($gMsg['sender_name']).'&background=00ACE3&color=fff') ?>" alt="Avatar" class="rounded-circle">
                                    </div>
                                <?php endif; ?>
                                <div class="msg-content">
                                    <?php if ($gMsg['sender_id'] != $currentUser->id): ?>
                                        <div class="msg-author">
                                            <strong><?= e($gMsg['sender_name']) ?></strong>
                                        </div>
                                    <?php endif; ?>
                                    <div class="msg-body">
                                        <?= nl2br(e($gMsg['body'])) ?>
                                    </div>
                                    <div class="msg-footer text-end">
                                        <span class="msg-time"><?= date('H:i', strtotime($gMsg['created_at'])) ?></span>
                                        <?php if ($gMsg['sender_id'] == $currentUser->id): ?>
                                            <span class="msg-status-check text-whatsapp-blue ms-1" title="Entregado al canal"><i class="fa-solid fa-check-double"></i></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- VISTA 5: Conversación Directa 1 a 1 o Canal de Equipo -->
                <div class="chat-view-container <?= $selectedContactId > 0 ? '' : 'd-none' ?>" id="viewDirect">
                    <div class="chat-date-divider">
                        <span id="directChatDateLabel">hoy</span>
                    </div>
                    <div id="directMessagesContainer" class="d-flex flex-column gap-1">
                        <!-- Mensajes cargados dinámicamente vía AJAX desde /api/chat/conversation -->
                        <div class="text-center py-4 text-muted small" id="directLoadingIndicator">
                            <i class="fa-solid fa-spinner fa-spin me-2"></i> Cargando conversación segura...
                        </div>
                    </div>
                </div>

                <!-- VISTA 6: Pestaña de Archivos Compartidos (Estilo Teams) -->
                <div class="chat-view-container d-none" id="viewSharedFiles">
                    <div class="p-3">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h6 class="fw-bold text-dark mb-0"><i class="fa-regular fa-folder-open text-success me-2"></i>Archivos compartidos</h6>
                                <small class="text-secondary">Documentos, imágenes y audios enviados en esta conversación o canal.</small>
                            </div>
                        </div>
                        <div id="sharedFilesList" class="teams-files-grid"></div>
                    </div>
                </div>

            </div>

            <!-- ================================================================= -->
            <!-- PIE FLOTANTE: COMPOSITOR DE MENSAJE Devioz                  -->
            <!-- ================================================================= -->
            <footer class="devioz-chat-footer position-relative">
                <!-- Input de archivo oculto para adjuntar cualquier archivo/imagen -->
                <input type="file" id="deviozChatFileInput" class="d-none" accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.txt,.json">

                <!-- 1. BANNER PREVISUALIZADOR DE ARCHIVO ADJUNTO (Estilo WhatsApp) -->
                <div id="deviozAttachmentPreview" class="devioz-attachment-preview d-none mb-2">
                    <div class="d-flex align-items-center gap-2 p-2 bg-light border rounded-3 position-relative">
                        <div id="attachmentPreviewThumb" class="attachment-preview-thumb d-flex align-items-center justify-content-center bg-white border rounded">
                            <i class="fa-solid fa-file text-primary"></i>
                        </div>
                        <div class="attachment-preview-meta min-w-0 flex-grow-1">
                            <div id="attachmentPreviewName" class="fw-semibold small text-dark text-truncate">archivo.pdf</div>
                            <div id="attachmentPreviewSize" class="text-secondary" style="font-size: 0.70rem;">0 KB</div>
                        </div>
                        <button type="button" class="btn btn-sm btn-ghost text-danger p-1 rounded-circle" id="deviozCancelAttachmentBtn" title="Quitar archivo adjunto">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>

                <!-- 2. BARRA DE GRABACIÓN DE VOZ EN VIVO (Estilo WhatsApp / TikTok) -->
                <div id="deviozVoiceRecordingBar" class="devioz-voice-recording-bar d-none">
                    <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0">
                        <div class="voice-pulse-dot"></div>
                        <span class="voice-recording-text text-danger fw-semibold small">Grabando nota de voz</span>
                        <span class="voice-timer badge bg-danger-subtle text-danger font-monospace px-2 py-1" id="voiceRecordingTimer">0:00</span>
                        
                        <!-- Ondas de audio animadas estilo TikTok / WhatsApp -->
                        <div class="voice-wave-animation d-none d-sm-flex align-items-center gap-1 ms-2">
                            <span class="voice-wave-bar"></span>
                            <span class="voice-wave-bar"></span>
                            <span class="voice-wave-bar"></span>
                            <span class="voice-wave-bar"></span>
                            <span class="voice-wave-bar"></span>
                            <span class="voice-wave-bar"></span>
                            <span class="voice-wave-bar"></span>
                            <span class="voice-wave-bar"></span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <button type="button" class="btn-voice-cancel" id="btnCancelVoiceRecording" title="Cancelar y descartar grabación">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                        <button type="button" class="btn-voice-send" id="btnSendVoiceRecording" title="Finalizar y enviar nota de voz">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </div>
                </div>

                <!-- 3. POPOVER FLOTANTE DE EMOJIS Y STICKERS (Estilo WhatsApp / TikTok) -->
                <div id="deviozEmojiStickerPopover" class="devioz-picker-popover shadow-lg border d-none">
                    <div class="picker-popover-header d-flex align-items-center justify-content-between p-2 border-bottom bg-light">
                        <ul class="nav nav-pills picker-nav-pills gap-1" id="pickerTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active py-1 px-3 small" id="tabEmojisBtn" data-picker-tab="emojis" type="button">
                                    😀 Emojis
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link py-1 px-3 small" id="tabStickersBtn" data-picker-tab="stickers" type="button">
                                    🎨 Stickers
                                </button>
                            </li>
                        </ul>
                        <button type="button" class="btn-close btn-close-sm" id="closePickerBtn" aria-label="Cerrar"></button>
                    </div>

                    <div class="picker-popover-body p-2" style="max-height: 280px; overflow-y: auto;">
                        <!-- Contenedor Emojis -->
                        <div id="pickerTabEmojis" class="picker-tab-content">
                            <div class="small fw-bold text-muted mb-1 px-1">Reacciones & Expresiones</div>
                            <div class="emoji-grid mb-2">
                                <button type="button" class="emoji-cell" data-emoji="😀">😀</button>
                                <button type="button" class="emoji-cell" data-emoji="😃">😃</button>
                                <button type="button" class="emoji-cell" data-emoji="😄">😄</button>
                                <button type="button" class="emoji-cell" data-emoji="😁">😁</button>
                                <button type="button" class="emoji-cell" data-emoji="😆">😆</button>
                                <button type="button" class="emoji-cell" data-emoji="😅">😅</button>
                                <button type="button" class="emoji-cell" data-emoji="😂">😂</button>
                                <button type="button" class="emoji-cell" data-emoji="🤣">🤣</button>
                                <button type="button" class="emoji-cell" data-emoji="😊">😊</button>
                                <button type="button" class="emoji-cell" data-emoji="😇">😇</button>
                                <button type="button" class="emoji-cell" data-emoji="🙂">🙂</button>
                                <button type="button" class="emoji-cell" data-emoji="🙃">🙃</button>
                                <button type="button" class="emoji-cell" data-emoji="😉">😉</button>
                                <button type="button" class="emoji-cell" data-emoji="😌">😌</button>
                                <button type="button" class="emoji-cell" data-emoji="😍">😍</button>
                                <button type="button" class="emoji-cell" data-emoji="🥰">🥰</button>
                                <button type="button" class="emoji-cell" data-emoji="😘">😘</button>
                                <button type="button" class="emoji-cell" data-emoji="😗">😗</button>
                                <button type="button" class="emoji-cell" data-emoji="😋">😋</button>
                                <button type="button" class="emoji-cell" data-emoji="😛">😛</button>
                                <button type="button" class="emoji-cell" data-emoji="😜">😜</button>
                                <button type="button" class="emoji-cell" data-emoji="🤪">🤪</button>
                                <button type="button" class="emoji-cell" data-emoji="🤨">🤨</button>
                                <button type="button" class="emoji-cell" data-emoji="🧐">🧐</button>
                                <button type="button" class="emoji-cell" data-emoji="🤓">🤓</button>
                                <button type="button" class="emoji-cell" data-emoji="😎">😎</button>
                                <button type="button" class="emoji-cell" data-emoji="🤩">🤩</button>
                                <button type="button" class="emoji-cell" data-emoji="🥳">🥳</button>
                                <button type="button" class="emoji-cell" data-emoji="😏">😏</button>
                                <button type="button" class="emoji-cell" data-emoji="🤔">🤔</button>
                                <button type="button" class="emoji-cell" data-emoji="🤫">🤫</button>
                                <button type="button" class="emoji-cell" data-emoji="🤭">🤭</button>
                            </div>

                            <div class="small fw-bold text-muted mb-1 px-1">Gestos & Aprobación</div>
                            <div class="emoji-grid mb-2">
                                <button type="button" class="emoji-cell" data-emoji="👍">👍</button>
                                <button type="button" class="emoji-cell" data-emoji="👏">👏</button>
                                <button type="button" class="emoji-cell" data-emoji="🙌">🙌</button>
                                <button type="button" class="emoji-cell" data-emoji="🤝">🤝</button>
                                <button type="button" class="emoji-cell" data-emoji="✌️">✌️</button>
                                <button type="button" class="emoji-cell" data-emoji="🤞">🤞</button>
                                <button type="button" class="emoji-cell" data-emoji="👌">👌</button>
                                <button type="button" class="emoji-cell" data-emoji="🤙">🤙</button>
                                <button type="button" class="emoji-cell" data-emoji="💪">💪</button>
                                <button type="button" class="emoji-cell" data-emoji="🫡">🫡</button>
                                <button type="button" class="emoji-cell" data-emoji="🔥">🔥</button>
                                <button type="button" class="emoji-cell" data-emoji="✨">✨</button>
                                <button type="button" class="emoji-cell" data-emoji="💯">💯</button>
                                <button type="button" class="emoji-cell" data-emoji="⭐">⭐</button>
                                <button type="button" class="emoji-cell" data-emoji="❤️">❤️</button>
                                <button type="button" class="emoji-cell" data-emoji="💖">💖</button>
                            </div>

                            <div class="small fw-bold text-muted mb-1 px-1">Ingeniería & Dev</div>
                            <div class="emoji-grid">
                                <button type="button" class="emoji-cell" data-emoji="💻">💻</button>
                                <button type="button" class="emoji-cell" data-emoji="🚀">🚀</button>
                                <button type="button" class="emoji-cell" data-emoji="⚡">⚡</button>
                                <button type="button" class="emoji-cell" data-emoji="🎯">🎯</button>
                                <button type="button" class="emoji-cell" data-emoji="🛠️">🛠️</button>
                                <button type="button" class="emoji-cell" data-emoji="⚙️">⚙️</button>
                                <button type="button" class="emoji-cell" data-emoji="🐛">🐛</button>
                                <button type="button" class="emoji-cell" data-emoji="🔍">🔍</button>
                                <button type="button" class="emoji-cell" data-emoji="📊">📊</button>
                                <button type="button" class="emoji-cell" data-emoji="📝">📝</button>
                                <button type="button" class="emoji-cell" data-emoji="☕">☕</button>
                                <button type="button" class="emoji-cell" data-emoji="🍕">🍕</button>
                                <button type="button" class="emoji-cell" data-emoji="🎧">🎧</button>
                                <button type="button" class="emoji-cell" data-emoji="🔐">🔐</button>
                                <button type="button" class="emoji-cell" data-emoji="🛡️">🛡️</button>
                                <button type="button" class="emoji-cell" data-emoji="✅">✅</button>
                            </div>
                        </div>

                        <!-- Contenedor Stickers Estilo TikTok / WhatsApp / Dev -->
                        <div id="pickerTabStickers" class="picker-tab-content d-none">
                            <div class="small text-muted mb-2 px-1">Haz clic en un sticker para enviarlo de inmediato:</div>
                            <div class="stickers-grid">
                                <div class="sticker-card" data-sticker="🚀 SHIP IT!" data-sticker-icon="🚀" data-sticker-color="#3B82F6">
                                    <div class="sticker-emoji">🚀</div>
                                    <div class="sticker-title">Ship It!</div>
                                    <span class="sticker-tag">Release</span>
                                </div>
                                <div class="sticker-card" data-sticker="🔥 EN LLAMAS" data-sticker-icon="🔥" data-sticker-color="#EF4444">
                                    <div class="sticker-emoji">🔥</div>
                                    <div class="sticker-title">On Fire</div>
                                    <span class="sticker-tag">Top Tier</span>
                                </div>
                                <div class="sticker-card" data-sticker="🐱‍💻 HACKER MODE" data-sticker-icon="🐱‍💻" data-sticker-color="#10B981">
                                    <div class="sticker-emoji">🐱‍💻</div>
                                    <div class="sticker-title">Dev Pro</div>
                                    <span class="sticker-tag">Coding</span>
                                </div>
                                <div class="sticker-card" data-sticker="🐛 BUG CAUGHT" data-sticker-icon="🐛" data-sticker-color="#F59E0B">
                                    <div class="sticker-emoji">🐛</div>
                                    <div class="sticker-title">Bug Fix</div>
                                    <span class="sticker-tag">QA Team</span>
                                </div>
                                <div class="sticker-card" data-sticker="☕ MÁS CAFÉ POR FAVOR" data-sticker-icon="☕" data-sticker-color="#8B5CF6">
                                    <div class="sticker-emoji">☕</div>
                                    <div class="sticker-title">Need Coffee</div>
                                    <span class="sticker-tag">Sprint</span>
                                </div>
                                <div class="sticker-card" data-sticker="💯 QA 10/10 EXCELENTE" data-sticker-icon="💯" data-sticker-color="#10B981">
                                    <div class="sticker-emoji">💯</div>
                                    <div class="sticker-title">10/10 Score</div>
                                    <span class="sticker-tag">Audit</span>
                                </div>
                                <div class="sticker-card" data-sticker="🎉 CELEBRACIÓN ÉXITO" data-sticker-icon="🎉" data-sticker-color="#EC4899">
                                    <div class="sticker-emoji">🎉</div>
                                    <div class="sticker-title">Party Dev</div>
                                    <span class="sticker-tag">Sprint Done</span>
                                </div>
                                <div class="sticker-card" data-sticker="🤝 DE ACUERDO COMPAÑERO" data-sticker-icon="🤝" data-sticker-color="#06B6D4">
                                    <div class="sticker-emoji">🤝</div>
                                    <div class="sticker-title">Trato Hecho</div>
                                    <span class="sticker-tag">Teamwork</span>
                                </div>
                                <div class="sticker-card" data-sticker="✨ MAGIA PURA" data-sticker-icon="✨" data-sticker-color="#F59E0B">
                                    <div class="sticker-emoji">✨</div>
                                    <div class="sticker-title">Pura Magia</div>
                                    <span class="sticker-tag">Creatividad</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Banner de Respuesta (Reply) o Edición activa -->
                <div id="chatReplyBanner" class="teams-context-banner d-none mb-2">
                    <div class="teams-context-bar"></div>
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-bold small text-success" id="chatReplyAuthor">Respondiendo a</div>
                        <div class="small text-secondary text-truncate" id="chatReplySnippet"></div>
                    </div>
                    <button type="button" class="btn btn-sm btn-ghost text-secondary p-1" id="chatCancelContextBtn" aria-label="Cancelar">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <!-- Banner de Mensaje Programado activo -->
                <div id="chatScheduleActiveBanner" class="teams-schedule-banner d-none mb-2">
                    <i class="fa-regular fa-clock text-primary" aria-hidden="true"></i>
                    <span class="small fw-semibold text-dark" id="chatScheduleLabel">Programado para:</span>
                    <button type="button" class="btn btn-sm btn-ghost text-danger ms-auto p-0 px-1" id="chatClearScheduleBtn" title="Quitar programación">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <!-- Popover de Autocompletado de Menciones @usuario -->
                <div id="chatMentionPopover" class="teams-mention-popover shadow-lg border d-none"></div>

                <!-- Popover de Programación de Mensaje -->
                <div id="chatSchedulePopover" class="teams-schedule-popover shadow-lg border d-none">
                    <div class="fw-bold small text-dark mb-2"><i class="fa-regular fa-clock text-primary me-1"></i> Programar envío</div>
                    <input type="datetime-local" id="chatScheduleDateTime" class="form-control form-control-sm mb-2">
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-sm btn-light" id="chatScheduleCancelBtn">Cancelar</button>
                        <button type="button" class="btn btn-sm btn-brand" id="chatScheduleApplyBtn">Aplicar</button>
                    </div>
                </div>

                <!-- 5. COMPOSITOR PRINCIPAL Devioz -->
                <form id="deviozComposerForm" class="devioz-composer-box">
                    <!-- Botón Clip Adjuntos (Archivos, Fotos, Documentos) -->
                    <button type="button" class="composer-icon-btn" id="composerAttachBtn" title="Adjuntar archivo, imagen o documento">
                        <i class="fa-solid fa-paperclip"></i>
                    </button>

                    <!-- Campo de Entrada Principal -->
                    <div class="composer-input-wrapper flex-grow-1">
                        <textarea id="deviozMessageInput"
                                  rows="1"
                                  placeholder="Escriba un mensaje, @mención, **negrita** o `código`..."
                                  autocomplete="off"></textarea>
                    </div>

                    <!-- Botones de Acción Derecha: Aprobación, Programar, Plantillas, Emojis, Micrófono y Enviar -->
                    <div class="composer-actions-right d-flex align-items-center gap-1">
                        <button type="button" class="composer-icon-btn d-none d-sm-flex" title="Enviar solicitud de Aprobación (Approvals)" id="composerApprovalBtn">
                            <i class="fa-solid fa-file-signature"></i>
                        </button>
                        <button type="button" class="composer-icon-btn d-none d-sm-flex" title="Programar envío del mensaje" id="composerScheduleBtn">
                            <i class="fa-regular fa-clock"></i>
                        </button>
                        <button type="button" class="composer-icon-btn" title="Insertar Emojis y Stickers" id="composerEmojiBtn">
                            <i class="fa-regular fa-face-smile"></i>
                        </button>
                        <button type="button" class="composer-icon-btn d-flex" title="Grabar nota de voz" id="composerMicBtn">
                            <i class="fa-solid fa-microphone"></i>
                        </button>
                        <button type="submit" class="composer-send-btn" id="composerSendBtn" title="Enviar mensaje (Enter)">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </div>
                </form>
                <div id="deviozChatActionStatus" class="small px-3 pt-2" role="status" aria-live="polite"></div>
            </footer>

        </main>

    </div>
</div>

<!-- Modal para Crear Nuevo Chat / Contacto -->
<div class="modal fade" id="newChatModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-light border-bottom py-3">
                <h6 class="modal-title fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="fa-regular fa-comment-dots text-primary"></i>
                    <span>Iniciar Nueva Conversación</span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-3">
                <p class="text-secondary small mb-3">Selecciona un miembro del equipo técnico para iniciar una conversación 1 a 1:</p>
                <div class="list-group list-group-flush" style="max-height: 280px; overflow-y: auto;">
                    <?php foreach ($contacts as $c): ?>
                        <button type="button" class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-2 start-contact-direct-btn" data-contact-id="<?= $c->id ?>">
                            <img src="<?= e($c->avatarUrl()) ?>" class="rounded-circle" width="32" height="32" alt="Avatar">
                            <div class="flex-grow-1 text-start">
                                <div class="fw-semibold small text-dark"><?= e($c->name) ?></div>
                                <div class="text-muted" style="font-size: 0.70rem;"><?= e($c->role) ?> &bull; <?= e($c->sede ?: 'Central') ?></div>
                            </div>
                            <span class="badge bg-primary-subtle text-primary" style="font-size: 0.65rem;">Chatear</span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Crear Canal de Equipo (Estilo Microsoft Teams) -->
<div class="modal fade" id="createChannelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-light border-bottom py-3">
                <h6 class="modal-title fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="fa-solid fa-hashtag text-success"></i>
                    <span>Crear Canal de Equipo</span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="createChannelForm">
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark" for="newChannelName">Nombre del canal *</label>
                        <input type="text" id="newChannelName" class="form-control form-control-sm" placeholder="Ej. Arquitectura Cloud, QA Sprint 4" required maxlength="80">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark" for="newChannelDesc">Descripción</label>
                        <input type="text" id="newChannelDesc" class="form-control form-control-sm" placeholder="Objetivo o alcance del canal (opcional)" maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark" for="newChannelVisibility">Privacidad</label>
                        <select id="newChannelVisibility" class="form-select form-select-sm">
                            <option value="public">Estándar (visible para todo el equipo)</option>
                            <option value="private">Privado (solo miembros seleccionados)</option>
                        </select>
                    </div>
                    <div class="mb-2 d-none" id="newChannelMembersBox">
                        <label class="form-label small fw-bold text-dark">Miembros del canal privado</label>
                        <div class="border rounded p-2" style="max-height: 160px; overflow-y: auto;">
                            <?php foreach ($contacts as $c): ?>
                                <label class="d-flex align-items-center gap-2 py-1 small text-dark" style="cursor: pointer;">
                                    <input type="checkbox" class="form-check-input mt-0 new-channel-member-cb" value="<?= (int)$c->id ?>">
                                    <span><?= e($c->name) ?></span>
                                    <span class="text-secondary ms-auto" style="font-size: 0.68rem;"><?= e($c->sede ?: 'Central') ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sm btn-brand px-3" id="createChannelSubmitBtn">Crear Canal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Solicitud de Aprobación Rápida (Approvals estilo Teams) -->
<div class="modal fade" id="chatApprovalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-light border-bottom py-3">
                <h6 class="modal-title fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="fa-solid fa-file-signature text-primary"></i>
                    <span>Nueva Solicitud de Aprobación</span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="chatApprovalForm">
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark" for="approvalTitleInput">Título de la solicitud *</label>
                        <input type="text" id="approvalTitleInput" class="form-control form-control-sm" placeholder="Ej. Despliegue a Producción v2.4" required maxlength="200">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold text-dark" for="approvalDetailsInput">Detalles / Justificación</label>
                        <textarea id="approvalDetailsInput" rows="3" class="form-control form-control-sm" placeholder="Describe qué requiere aprobación del equipo o supervisor…"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sm btn-brand px-3">Enviar Aprobación</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Integrado de Videollamada Jitsi Meet (Dentro del Sistema) -->
<div class="modal fade" id="deviozMeetModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl devioz-meet-dialog">
        <div class="modal-content border-0 shadow-lg overflow-hidden" style="border-radius: 14px;">
            <div class="modal-header bg-white border-bottom py-2 px-3 d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">
                        <i class="fa-solid fa-video me-1"></i>Devioz Meet
                    </span>
                    <h6 class="modal-title fw-bold text-dark text-truncate mb-0" id="deviozMeetModalTitle" style="font-size: 0.92rem;">
                        Reunión Técnica en Vivo
                    </h6>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <a href="#" target="_blank" rel="noopener noreferrer" id="deviozMeetExternalLink" class="btn btn-sm btn-light border text-dark d-none d-sm-inline-flex align-items-center gap-1" title="Abrir sala en pestaña externa si el navegador restringe cámara/micrófono">
                        <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.72rem;"></i>
                        <span class="small">Pestaña nueva</span>
                    </a>
                    <button type="button" class="btn btn-sm btn-danger d-inline-flex align-items-center gap-1 px-3" data-bs-dismiss="modal" id="deviozMeetHangupBtn">
                        <i class="fa-solid fa-phone-slash"></i>
                        <span>Salir</span>
                    </button>
                </div>
            </div>
            <div class="modal-body p-0 bg-dark position-relative devioz-meet-body">
                <iframe
                    id="deviozMeetIframe"
                    src="about:blank"
                    title="Videollamada Devioz Meet"
                    allow="camera; microphone; fullscreen; display-capture; autoplay; clipboard-write"
                    allowfullscreen
                    class="devioz-meet-iframe"
                ></iframe>
            </div>
        </div>
    </div>
</div>

<!-- Modal Visor Interno de PDF (Sin descargar automáticamente) -->
<div class="modal fade" id="deviozPdfViewerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl devioz-pdf-dialog">
        <div class="modal-content border-0 shadow-lg overflow-hidden" style="border-radius: 14px;">
            <div class="modal-header bg-white border-bottom py-2 px-3 d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <i class="fa-solid fa-file-pdf text-danger fs-5" aria-hidden="true"></i>
                    <h6 class="modal-title fw-bold text-dark text-truncate mb-0" id="deviozPdfModalTitle" style="font-size: 0.92rem;">
                        Documento PDF
                    </h6>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <a href="#" download id="deviozPdfDownloadBtn" class="btn btn-sm btn-light border text-dark d-inline-flex align-items-center gap-1" title="Descargar PDF">
                        <i class="fa-solid fa-download" style="font-size: 0.75rem;"></i>
                        <span class="d-none d-sm-inline small">Descargar</span>
                    </a>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar visor"></button>
                </div>
            </div>
            <div class="modal-body p-0 bg-light devioz-pdf-body">
                <iframe
                    id="deviozPdfIframe"
                    src="about:blank"
                    title="Visor interno de PDF"
                    class="devioz-pdf-iframe"
                ></iframe>
            </div>
        </div>
    </div>
</div>


