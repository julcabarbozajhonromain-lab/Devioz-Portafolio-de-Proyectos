<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Models\Message;
use App\Models\Project;
use App\Models\User;
use PDO;

class ChatController extends BaseController
{
    private static bool $schemaChecked = false;

    /**
     * Garantiza de forma idempotente las tablas y columnas avanzadas de Chat estilo Teams.
     */
    private function ensureTeamsSchema(): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        try {
            $db = Database::getInstance();
            $db->query("
                CREATE TABLE IF NOT EXISTS `chat_channels` (
                    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `name` VARCHAR(100) NOT NULL,
                    `description` VARCHAR(255) NULL DEFAULT NULL,
                    `visibility` ENUM('public', 'private') NOT NULL DEFAULT 'public',
                    `created_by` BIGINT UNSIGNED NOT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX `idx_chat_channels_visibility` (`visibility`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $db->query("
                CREATE TABLE IF NOT EXISTS `chat_channel_members` (
                    `channel_id` BIGINT UNSIGNED NOT NULL,
                    `user_id` BIGINT UNSIGNED NOT NULL,
                    `role` ENUM('owner', 'member') NOT NULL DEFAULT 'member',
                    `joined_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`channel_id`, `user_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $db->query("
                CREATE TABLE IF NOT EXISTS `chat_message_reactions` (
                    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `message_id` BIGINT UNSIGNED NOT NULL,
                    `user_id` BIGINT UNSIGNED NOT NULL,
                    `emoji` VARCHAR(16) NOT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY `uq_msg_user_emoji` (`message_id`, `user_id`, `emoji`),
                    INDEX `idx_cmr_message` (`message_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $columns = $db->fetchAll("SHOW COLUMNS FROM `messages`");
            $existing = array_map(static fn (array $col): string => (string)$col['Field'], $columns);
            $needed = [
                'channel_id'          => "ALTER TABLE `messages` ADD COLUMN `channel_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `project_id`",
                'reply_to_id'         => "ALTER TABLE `messages` ADD COLUMN `reply_to_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `channel_id`",
                'is_pinned'           => "ALTER TABLE `messages` ADD COLUMN `is_pinned` TINYINT(1) NOT NULL DEFAULT 0 AFTER `read_at`",
                'edited_at'           => "ALTER TABLE `messages` ADD COLUMN `edited_at` TIMESTAMP NULL DEFAULT NULL AFTER `is_pinned`",
                'scheduled_at'        => "ALTER TABLE `messages` ADD COLUMN `scheduled_at` TIMESTAMP NULL DEFAULT NULL AFTER `edited_at`",
                'approval_status'     => "ALTER TABLE `messages` ADD COLUMN `approval_status` ENUM('none','pending','approved','rejected') NOT NULL DEFAULT 'none' AFTER `scheduled_at`",
                'approval_title'      => "ALTER TABLE `messages` ADD COLUMN `approval_title` VARCHAR(255) NULL DEFAULT NULL AFTER `approval_status`",
                'approval_decided_by' => "ALTER TABLE `messages` ADD COLUMN `approval_decided_by` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `approval_title`",
                'approval_decided_at' => "ALTER TABLE `messages` ADD COLUMN `approval_decided_at` TIMESTAMP NULL DEFAULT NULL AFTER `approval_decided_by`",
            ];
            foreach ($needed as $colName => $sql) {
                if (!in_array($colName, $existing, true)) {
                    $db->query($sql);
                }
            }
        } catch (\Throwable) {
            // Ignorar si ya existen o si no hay permisos DDL en entornos restringidos
        }
    }

    private function canCommunicate(User $sender, User $receiver): bool
    {
        return $sender->isAdmin()
            || $receiver->isAdmin()
            || ($sender->sede !== null && $sender->sede === $receiver->sede);
    }

    private function canAccessChannel(User $user, int $channelId): ?array
    {
        $db = Database::getInstance();
        $channel = $db->fetch("SELECT * FROM `chat_channels` WHERE `id` = :id LIMIT 1", ['id' => $channelId]);
        if (!$channel) {
            return null;
        }
        if ($channel['visibility'] === 'public' || $user->isAdmin() || (int)$channel['created_by'] === (int)$user->id) {
            return $channel;
        }
        $member = $db->fetch(
            "SELECT `channel_id` FROM `chat_channel_members` WHERE `channel_id` = :cid AND `user_id` = :uid LIMIT 1",
            ['cid' => $channelId, 'uid' => $user->id]
        );
        return $member ? $channel : null;
    }

    private function fetchAccessibleChannels(User $user): array
    {
        $db = Database::getInstance();
        if ($user->isAdmin()) {
            return $db->fetchAll(
                "SELECT c.*, (SELECT COUNT(*) FROM `chat_channel_members` m WHERE m.`channel_id` = c.`id`) AS members_count
                 FROM `chat_channels` c
                 ORDER BY c.`created_at` DESC"
            );
        }
        return $db->fetchAll(
            "SELECT c.*, (SELECT COUNT(*) FROM `chat_channel_members` m WHERE m.`channel_id` = c.`id`) AS members_count
             FROM `chat_channels` c
             WHERE c.`visibility` = 'public'
                OR c.`created_by` = :uid
                OR EXISTS (SELECT 1 FROM `chat_channel_members` cm WHERE cm.`channel_id` = c.`id` AND cm.`user_id` = :uid2)
             ORDER BY c.`created_at` DESC",
            ['uid' => $user->id, 'uid2' => $user->id]
        );
    }

    public function index(): string
    {
        $this->ensureTeamsSchema();
        $user = $this->user();
        $db = Database::getInstance();

        $sedeFiltro = $user->isLider() ? " AND `sede` = :sede" : "";
        $params = $user->isLider() ? ['sede' => $user->sede, 'my_id' => $user->id] : ['my_id' => $user->id];

        $contacts = User::whereRaw("`id` != :my_id AND `active` = 1 AND `deleted_at` IS NULL {$sedeFiltro}", $params, 'name ASC');

        $selectedContactId = isset($_GET['contact_id']) ? (int)$_GET['contact_id'] : 0;
        $allowedChannels = ['news', 'general', 'notes', 'direct'];
        $requestedChannel = isset($_GET['channel']) ? (string)$_GET['channel'] : '';
        $selectedChannel = $selectedContactId > 0
            ? 'direct'
            : (in_array($requestedChannel, $allowedChannels, true) ? $requestedChannel : '');

        $companyNews = \App\Models\LoungePost::whereRaw("1=1", [], 'created_at DESC', 10);

        $generalMessages = $db->fetchAll(
            "SELECT m.*, u.name as sender_name, u.avatar as sender_avatar, u.role as sender_role
             FROM messages m
             LEFT JOIN users u ON m.sender_id = u.id
             WHERE (m.type = 'general_channel' OR (m.receiver_id = 0 AND m.type = 'general')) AND m.channel_id IS NULL
             ORDER BY m.created_at ASC LIMIT 50"
        );

        $personalNotes = $db->fetchAll(
            "SELECT * FROM messages
             WHERE sender_id = :uid AND receiver_id = :ruid AND channel_id IS NULL
             ORDER BY created_at ASC LIMIT 50",
            ['uid' => $user->id, 'ruid' => $user->id]
        );

        $customChannels = [];
        try {
            $customChannels = $this->fetchAccessibleChannels($user);
        } catch (\Throwable) {
            $customChannels = [];
        }

        return $this->view('chat/index', [
            'title'             => 'Chats & Messenger — ' . app_name(),
            'currentUser'       => $user,
            'contacts'          => $contacts,
            'customChannels'    => $customChannels,
            'selectedContactId' => $selectedContactId,
            'selectedChannel'   => $selectedChannel,
            'companyNews'       => $companyNews,
            'generalMessages'   => $generalMessages,
            'personalNotes'     => $personalNotes,
        ]);
    }

    public function stream(): never
    {
        if (function_exists('apache_setenv')) {
            @apache_setenv('no-gzip', '1');
        }
        @ini_set('zlib.output_compression', '0');
        @ini_set('implicit_flush', '1');

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        $user = $this->user();
        $db = Database::getInstance();

        session_write_close();

        $lastCheckedId = isset($_GET['last_msg_id']) ? (int)$_GET['last_msg_id'] : 0;
        $maxIterations = 50;

        for ($i = 0; $i < $maxIterations; $i++) {
            $stmt = $db->getConnection()->prepare(
                "SELECT id, sender_id, type, body, attachment_url, attachment_type, attachment_name, attachment_size, created_at, project_id 
                 FROM messages 
                 WHERE receiver_id = :uid AND read_at IS NULL AND id > :lastId
                   AND (scheduled_at IS NULL OR scheduled_at <= NOW())
                 ORDER BY id ASC LIMIT 5"
            );
            $stmt->execute(['uid' => $user->id, 'lastId' => $lastCheckedId]);
            $newMessages = $stmt->fetchAll();

            if (!empty($newMessages)) {
                $lastCheckedId = end($newMessages)['id'];
                $countStmt = $db->getConnection()->prepare(
                    "SELECT COUNT(*) FROM messages WHERE receiver_id = :uid AND read_at IS NULL AND (scheduled_at IS NULL OR scheduled_at <= NOW())"
                );
                $countStmt->execute(['uid' => $user->id]);
                $unreadCount = (int)$countStmt->fetchColumn();

                $formattedMessages = array_map(function ($m) {
                    $m['date_label'] = date('H:i', strtotime($m['created_at']));
                    return $m;
                }, $newMessages);

                $payload = json_encode(['messages' => $formattedMessages, 'unread_count' => $unreadCount]);
                echo "data: {$payload}\n\n";
                if (ob_get_level() > 0) ob_flush();
                flush();
            }
            echo ": heartbeat\n\n";
            if (ob_get_level() > 0) ob_flush();
            flush();
            sleep(2);
        }
        echo "event: close\ndata: refresh\n\n";
        exit;
    }

    public function conversation(): never
    {
        $this->ensureTeamsSchema();
        $user = $this->user();
        $db = Database::getInstance();
        $contactId = isset($_GET['contact_id']) ? (int)$_GET['contact_id'] : 0;
        $channelId = isset($_GET['channel_id']) ? (int)$_GET['channel_id'] : 0;
        $projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

        $channel = null;
        $contact = null;
        $project = null;

        if ($channelId > 0) {
            $channel = $this->canAccessChannel($user, $channelId);
            if (!$channel) {
                $this->json(['success' => false, 'message' => 'No tienes acceso a este canal o no existe.'], 403);
            }
            $stmt = $db->getConnection()->prepare(
                "SELECT m.*, u.name AS sender_name, u.avatar AS sender_avatar,
                        rm.body AS reply_body, ru.name AS reply_sender_name,
                        du.name AS approval_decided_by_name
                 FROM messages m
                 LEFT JOIN users u ON m.sender_id = u.id
                 LEFT JOIN messages rm ON m.reply_to_id = rm.id
                 LEFT JOIN users ru ON rm.sender_id = ru.id
                 LEFT JOIN users du ON m.approval_decided_by = du.id
                 WHERE m.channel_id = :cid
                   AND (m.scheduled_at IS NULL OR m.scheduled_at <= NOW() OR m.sender_id = :uid)
                 ORDER BY m.created_at ASC, m.id ASC
                 LIMIT 120"
            );
            $stmt->execute(['cid' => $channelId, 'uid' => $user->id]);
            $messages = $stmt->fetchAll();
        } else {
            if ($projectId > 0) {
                $project = Project::find($projectId);
            } elseif ($user->isDeveloper()) {
                $project = $user->activeProject();
            }

            if ($contactId > 0) {
                $contact = User::find($contactId);
            }
            if ($contactId > 0 && (!$contact || !$contact->active || $contact->deleted_at !== null)) {
                $this->json(['success' => false, 'message' => 'El contacto no está disponible.'], 404);
            }
            if (!$contact && $user->isDeveloper()) {
                if ($project && $project->assignedBy()) {
                    $contact = $project->assignedBy();
                } else {
                    $admins = User::where('role', 'admin');
                    $contact = !empty($admins) ? $admins[0] : null;
                }
            }

            if ($contact && !$this->canCommunicate($user, $contact)) {
                $this->json(['error' => 'Violacion de seguridad 007: Inter-sede bloqueada.'], 403);
            }

            $contactIdForQuery = $contact ? (int)$contact->id : 0;
            $stmt = $db->getConnection()->prepare(
                "SELECT m.*, u.name AS sender_name, u.avatar AS sender_avatar,
                        rm.body AS reply_body, ru.name AS reply_sender_name,
                        du.name AS approval_decided_by_name
                 FROM messages m
                 LEFT JOIN users u ON m.sender_id = u.id
                 LEFT JOIN messages rm ON m.reply_to_id = rm.id
                 LEFT JOIN users ru ON rm.sender_id = ru.id
                 LEFT JOIN users du ON m.approval_decided_by = du.id
                 WHERE m.channel_id IS NULL
                   AND (
                       (m.sender_id = :sender_a AND m.receiver_id = :receiver_a)
                       OR (m.sender_id = :sender_b AND m.receiver_id = :receiver_b)
                   )
                   AND (m.scheduled_at IS NULL OR m.scheduled_at <= NOW() OR m.sender_id = :uid)
                 ORDER BY m.created_at ASC, m.id ASC
                 LIMIT 120"
            );
            $stmt->execute([
                'sender_a'   => $user->id,
                'receiver_a' => $contactIdForQuery,
                'sender_b'   => $contactIdForQuery,
                'receiver_b' => $user->id,
                'uid'        => $user->id,
            ]);
            $messages = $stmt->fetchAll();

            if ($contact) {
                $db->query(
                    "UPDATE messages SET read_at = NOW()
                     WHERE channel_id IS NULL AND receiver_id = :uid AND sender_id = :cid AND read_at IS NULL
                       AND (scheduled_at IS NULL OR scheduled_at <= NOW())",
                    ['uid' => $user->id, 'cid' => $contactIdForQuery]
                );
            }
        }

        // Cargar reacciones agrupadas para los mensajes recuperados
        $reactionsByMsg = $this->loadReactionsMap($messages, (int)$user->id);

        $formatted = [];
        $pinnedMessages = [];
        $sharedFiles = [];
        $nowTs = time();

        foreach ($messages as $m) {
            $msgId = (int)$m['id'];
            $scheduledAt = !empty($m['scheduled_at']) ? (string)$m['scheduled_at'] : null;
            $isScheduledPending = $scheduledAt !== null && strtotime($scheduledAt) > $nowTs;

            $item = [
                'id'                   => $msgId,
                'sender_id'            => (int)$m['sender_id'],
                'sender_name'          => (string)($m['sender_name'] ?? 'Usuario'),
                'body'                 => (string)($m['body'] ?? ''),
                'type'                 => $m['type'] ?? 'general',
                'channel_id'           => !empty($m['channel_id']) ? (int)$m['channel_id'] : null,
                'attachment_url'       => $m['attachment_url'] ?? null,
                'attachment_type'      => $m['attachment_type'] ?? null,
                'attachment_name'      => $m['attachment_name'] ?? null,
                'attachment_size'      => $m['attachment_size'] ?? null,
                'is_mine'              => (int)$m['sender_id'] === (int)$user->id,
                'is_read'              => !empty($m['read_at']),
                'is_edited'            => !empty($m['edited_at']),
                'is_pinned'            => !empty($m['is_pinned']),
                'scheduled_at'         => $scheduledAt ? date('d/m H:i', strtotime($scheduledAt)) : null,
                'is_scheduled_pending' => $isScheduledPending,
                'reply_to'             => !empty($m['reply_to_id']) ? [
                    'id'          => (int)$m['reply_to_id'],
                    'sender_name' => (string)($m['reply_sender_name'] ?? 'Mensaje'),
                    'body'        => mb_substr((string)($m['reply_body'] ?? 'Mensaje eliminado'), 0, 120, 'UTF-8'),
                ] : null,
                'reactions'            => $reactionsByMsg[$msgId] ?? [],
                'approval'             => (!empty($m['approval_status']) && $m['approval_status'] !== 'none') ? [
                    'status'          => (string)$m['approval_status'],
                    'title'           => (string)($m['approval_title'] ?? 'Solicitud de aprobación'),
                    'decided_by_name' => $m['approval_decided_by_name'] ?? null,
                ] : null,
                'date_label'           => date('H:i', strtotime($m['created_at'])),
            ];

            $formatted[] = $item;

            if ($item['is_pinned']) {
                $pinnedMessages[] = [
                    'id'          => $msgId,
                    'sender_name' => $item['sender_name'],
                    'body'        => mb_substr($item['body'] ?: ($item['attachment_name'] ?? 'Archivo adjunto'), 0, 110, 'UTF-8'),
                ];
            }

            if (!empty($item['attachment_url']) && ($item['attachment_type'] ?? '') !== 'sticker') {
                $sharedFiles[] = [
                    'message_id'  => $msgId,
                    'url'         => $item['attachment_url'],
                    'type'        => $item['attachment_type'] ?: 'file',
                    'name'        => $item['attachment_name'] ?: 'Archivo compartido',
                    'size'        => $item['attachment_size'],
                    'sender_name' => $item['sender_name'],
                    'date_label'  => date('d/m/Y H:i', strtotime($m['created_at'])),
                ];
            }
        }

        $unreadStmt = $db->getConnection()->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = :uid AND read_at IS NULL AND (scheduled_at IS NULL OR scheduled_at <= NOW())");
        $unreadStmt->execute(['uid' => $user->id]);

        $this->json([
            'success' => true,
            'channel' => $channel ? [
                'id'          => (int)$channel['id'],
                'name'        => $channel['name'],
                'description' => $channel['description'] ?? '',
                'visibility'  => $channel['visibility'],
            ] : null,
            'contact' => $contact ? [
                'id'         => (int)$contact->id,
                'name'       => $contact->name,
                'role_label' => $contact->role === 'admin' ? 'Lead Técnico & Auditor QA' : 'Desarrollador',
                'avatar'     => $contact->avatarUrl(),
            ] : null,
            'project' => $project ? [
                'id'   => (int)$project->id,
                'code' => $project->code,
                'name' => $project->name,
            ] : null,
            'messages'        => $formatted,
            'pinned_messages' => $pinnedMessages,
            'shared_files'    => array_reverse($sharedFiles),
            'unread_total'    => (int)$unreadStmt->fetchColumn(),
        ]);
    }

    private function loadReactionsMap(array $messages, int $currentUserId): array
    {
        if (empty($messages)) {
            return [];
        }
        $ids = array_values(array_unique(array_map(static fn (array $m): int => (int)$m['id'], $messages)));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $db = Database::getInstance();
        $stmt = $db->getConnection()->prepare(
            "SELECT message_id, emoji, COUNT(*) AS cnt, MAX(CASE WHEN user_id = ? THEN 1 ELSE 0 END) AS reacted
             FROM chat_message_reactions
             WHERE message_id IN ({$placeholders})
             GROUP BY message_id, emoji"
        );
        $stmt->execute(array_merge([$currentUserId], $ids));
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $mid = (int)$row['message_id'];
            $map[$mid][] = [
                'emoji'   => (string)$row['emoji'],
                'count'   => (int)$row['cnt'],
                'reacted' => (int)$row['reacted'] === 1,
            ];
        }
        return $map;
    }

    public function send(): never
    {
        try {
            $this->ensureTeamsSchema();
            $user = $this->user();
            $rawInput = file_get_contents('php://input');
            $input = json_decode($rawInput, true) ?: $_POST;
            $receiverId = (int)($input['receiver_id'] ?? ($_POST['receiver_id'] ?? 0));
            $channelId = (int)($input['channel_id'] ?? ($_POST['channel_id'] ?? 0));
            $replyToId = (int)($input['reply_to_id'] ?? ($_POST['reply_to_id'] ?? 0));
            $scheduledAtRaw = trim((string)($input['scheduled_at'] ?? ($_POST['scheduled_at'] ?? '')));
            $approvalTitle = trim((string)($input['approval_title'] ?? ($_POST['approval_title'] ?? '')));
            $body = trim((string)($input['body'] ?? ($_POST['body'] ?? '')));
            $attachmentUrl = $input['attachment_url'] ?? ($_POST['attachment_url'] ?? null);
            $attachmentType = $input['attachment_type'] ?? ($_POST['attachment_type'] ?? null);
            $attachmentName = $input['attachment_name'] ?? ($_POST['attachment_name'] ?? null);
            $attachmentSize = isset($input['attachment_size']) ? (int)$input['attachment_size'] : (isset($_POST['attachment_size']) ? (int)$_POST['attachment_size'] : null);

            $uploadedFile = $_FILES['attachment'] ?? ($_FILES['file'] ?? ($_FILES['audio'] ?? null));
            if ($uploadedFile && !empty($uploadedFile['name']) && ($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $origName = (string)$uploadedFile['name'];
                $isVoice = ($attachmentType === 'audio'
                    || str_starts_with($uploadedFile['type'] ?? '', 'audio')
                    || preg_match('/\.(webm|ogg|wav|mp3|m4a)$/i', $origName));

                $subDir = $isVoice ? 'chat/audio' : 'chat';
                $meta = \App\Core\Uploader::upload($uploadedFile, $subDir, 50 * 1024 * 1024);
                $attachmentUrl = url($meta['path']);
                $attachmentName = $meta['original_name'];
                $attachmentSize = (int)$meta['size'];

                if (!$attachmentType) {
                    if ($isVoice) {
                        $attachmentType = 'audio';
                    } elseif (str_starts_with($meta['mime_type'], 'image/')) {
                        $attachmentType = 'image';
                    } elseif (str_starts_with($meta['mime_type'], 'video/')) {
                        $attachmentType = 'video';
                    } else {
                        $attachmentType = 'file';
                    }
                }
            }

            if ($body === '' && empty($attachmentUrl) && $approvalTitle === '') {
                $this->json(['success' => false, 'message' => 'El mensaje debe contener texto, aprobación o un archivo adjunto.'], 422);
            }

            if ($channelId > 0) {
                $channel = $this->canAccessChannel($user, $channelId);
                if (!$channel) {
                    $this->json(['success' => false, 'message' => 'No tienes acceso a este canal.'], 403);
                }
                // Cumplir FK receiver_id -> users(id) en mensajes de canal
                $receiverId = (int)$user->id;
            } else {
                if ($receiverId <= 0) {
                    $this->json(['success' => false, 'message' => 'Falta indicar el destinatario o canal del mensaje.'], 422);
                }
                $receiver = User::find($receiverId);
                if (!$receiver || !$receiver->active || $receiver->deleted_at !== null) {
                    $this->json(['success' => false, 'message' => 'El destinatario no existe o no está activo.'], 404);
                }
                if (!$this->canCommunicate($user, $receiver)) {
                    $this->json(['success' => false, 'message' => 'Violación de seguridad: Comunicación inter-sede restringida.'], 403);
                }
            }

            $scheduledAtSql = null;
            $isScheduledPending = false;
            if ($scheduledAtRaw !== '') {
                $ts = strtotime($scheduledAtRaw);
                if ($ts !== false && $ts > time()) {
                    $scheduledAtSql = date('Y-m-d H:i:s', $ts);
                    $isScheduledPending = true;
                }
            }

            $approvalStatus = $approvalTitle !== '' ? 'pending' : 'none';
            if ($approvalTitle !== '' && $body === '') {
                $body = 'Solicitud de aprobación enviada para revisión.';
            }

            $db = Database::getInstance();
            $db->query(
                "INSERT INTO messages (sender_id, receiver_id, channel_id, reply_to_id, body, attachment_url, attachment_type, attachment_name, attachment_size, type, scheduled_at, approval_status, approval_title, created_at)
                 VALUES (:sid, :rid, :cid, :reply_id, :b, :att_url, :att_type, :att_name, :att_size, 'general', :sched, :app_status, :app_title, NOW())",
                [
                    'sid'        => $user->id,
                    'rid'        => $receiverId,
                    'cid'        => $channelId > 0 ? $channelId : null,
                    'reply_id'   => $replyToId > 0 ? $replyToId : null,
                    'b'          => $body,
                    'att_url'    => $attachmentUrl,
                    'att_type'   => $attachmentType,
                    'att_name'   => $attachmentName,
                    'att_size'   => $attachmentSize,
                    'sched'      => $scheduledAtSql,
                    'app_status' => $approvalStatus,
                    'app_title'  => $approvalTitle !== '' ? mb_substr($approvalTitle, 0, 255, 'UTF-8') : null,
                ]
            );
            $msgId = (int)$db->lastInsertId();

            $replyData = null;
            if ($replyToId > 0) {
                $rm = $db->fetch(
                    "SELECT m.id, m.body, u.name AS sender_name FROM messages m LEFT JOIN users u ON m.sender_id = u.id WHERE m.id = :id LIMIT 1",
                    ['id' => $replyToId]
                );
                if ($rm) {
                    $replyData = [
                        'id'          => (int)$rm['id'],
                        'sender_name' => (string)($rm['sender_name'] ?? 'Mensaje'),
                        'body'        => mb_substr((string)$rm['body'], 0, 120, 'UTF-8'),
                    ];
                }
            }

            $this->json([
                'success'              => true,
                'id'                   => $msgId,
                'message_id'           => $msgId,
                'sender_id'            => (int)$user->id,
                'sender_name'          => $user->name,
                'receiver_id'          => $receiverId,
                'channel_id'           => $channelId > 0 ? $channelId : null,
                'body'                 => $body,
                'attachment_url'       => $attachmentUrl,
                'attachment_type'      => $attachmentType,
                'attachment_name'      => $attachmentName,
                'attachment_size'      => $attachmentSize,
                'is_mine'              => true,
                'is_read'              => false,
                'is_edited'            => false,
                'is_pinned'            => false,
                'scheduled_at'         => $scheduledAtSql ? date('d/m H:i', strtotime($scheduledAtSql)) : null,
                'is_scheduled_pending' => $isScheduledPending,
                'reply_to'             => $replyData,
                'reactions'            => [],
                'approval'             => $approvalStatus !== 'none' ? [
                    'status'          => $approvalStatus,
                    'title'           => $approvalTitle,
                    'decided_by_name' => null,
                ] : null,
                'date_label'           => date('H:i'),
            ]);
        } catch (\Throwable $e) {
            $this->json([
                'success' => false,
                'message' => 'Error al guardar el mensaje: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function editMessage(): never
    {
        try {
            $this->ensureTeamsSchema();
            $user = $this->user();
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $messageId = (int)($input['message_id'] ?? 0);
            $body = trim((string)($input['body'] ?? ''));

            if ($messageId <= 0 || $body === '') {
                $this->json(['success' => false, 'message' => 'El texto editado no puede estar vacío.'], 422);
            }

            $db = Database::getInstance();
            $msg = $db->fetch("SELECT id, sender_id FROM messages WHERE id = :id LIMIT 1", ['id' => $messageId]);
            if (!$msg) {
                $this->json(['success' => false, 'message' => 'Mensaje no encontrado.'], 404);
            }
            if ((int)$msg['sender_id'] !== (int)$user->id) {
                $this->json(['success' => false, 'message' => 'Solo puedes editar tus propios mensajes.'], 403);
            }

            $db->query("UPDATE messages SET body = :body, edited_at = NOW() WHERE id = :id", [
                'body' => $body,
                'id'   => $messageId,
            ]);

            $this->json([
                'success'    => true,
                'message_id' => $messageId,
                'body'       => $body,
                'is_edited'  => true,
            ]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'No se pudo editar el mensaje: ' . $e->getMessage()], 500);
        }
    }

    public function reactMessage(): never
    {
        try {
            $this->ensureTeamsSchema();
            $user = $this->user();
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $messageId = (int)($input['message_id'] ?? 0);
            $emoji = trim((string)($input['emoji'] ?? ''));
            $allowedEmojis = ['👍', '❤️', '😂', '😮', '🙏', '🚀'];

            if ($messageId <= 0 || !in_array($emoji, $allowedEmojis, true)) {
                $this->json(['success' => false, 'message' => 'Reacción inválida.'], 422);
            }

            $db = Database::getInstance();
            $existing = $db->fetch(
                "SELECT id FROM chat_message_reactions WHERE message_id = :mid AND user_id = :uid AND emoji = :emoji LIMIT 1",
                ['mid' => $messageId, 'uid' => $user->id, 'emoji' => $emoji]
            );

            if ($existing) {
                $db->query("DELETE FROM chat_message_reactions WHERE id = :id", ['id' => $existing['id']]);
            } else {
                $db->query(
                    "INSERT INTO chat_message_reactions (message_id, user_id, emoji) VALUES (:mid, :uid, :emoji)",
                    ['mid' => $messageId, 'uid' => $user->id, 'emoji' => $emoji]
                );
            }

            $map = $this->loadReactionsMap([['id' => $messageId]], (int)$user->id);
            $this->json([
                'success'    => true,
                'message_id' => $messageId,
                'reactions'  => $map[$messageId] ?? [],
            ]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'Error al reaccionar: ' . $e->getMessage()], 500);
        }
    }

    public function pinMessage(): never
    {
        try {
            $this->ensureTeamsSchema();
            $user = $this->user();
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $messageId = (int)($input['message_id'] ?? 0);

            if ($messageId <= 0) {
                $this->json(['success' => false, 'message' => 'Mensaje inválido.'], 422);
            }

            $db = Database::getInstance();
            $msg = $db->fetch("SELECT id, sender_id, receiver_id, channel_id, is_pinned FROM messages WHERE id = :id LIMIT 1", ['id' => $messageId]);
            if (!$msg) {
                $this->json(['success' => false, 'message' => 'Mensaje no encontrado.'], 404);
            }

            $isParticipant = (int)$msg['sender_id'] === (int)$user->id
                || (int)$msg['receiver_id'] === (int)$user->id
                || $user->isAdmin()
                || (!empty($msg['channel_id']) && $this->canAccessChannel($user, (int)$msg['channel_id']) !== null);

            if (!$isParticipant) {
                $this->json(['success' => false, 'message' => 'No tienes permiso para fijar este mensaje.'], 403);
            }

            $newPinned = empty($msg['is_pinned']) ? 1 : 0;
            $db->query("UPDATE messages SET is_pinned = :p WHERE id = :id", ['p' => $newPinned, 'id' => $messageId]);

            $this->json([
                'success'    => true,
                'message_id' => $messageId,
                'is_pinned'  => $newPinned === 1,
            ]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'Error al fijar mensaje: ' . $e->getMessage()], 500);
        }
    }

    public function decideApproval(): never
    {
        try {
            $this->ensureTeamsSchema();
            $user = $this->user();
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $messageId = (int)($input['message_id'] ?? 0);
            $decision = trim((string)($input['decision'] ?? ''));

            if ($messageId <= 0 || !in_array($decision, ['approved', 'rejected'], true)) {
                $this->json(['success' => false, 'message' => 'Decisión de aprobación inválida.'], 422);
            }

            $db = Database::getInstance();
            $msg = $db->fetch("SELECT id, approval_status, approval_title FROM messages WHERE id = :id LIMIT 1", ['id' => $messageId]);
            if (!$msg || ($msg['approval_status'] ?? 'none') === 'none') {
                $this->json(['success' => false, 'message' => 'La solicitud de aprobación no existe.'], 404);
            }

            $db->query(
                "UPDATE messages SET approval_status = :st, approval_decided_by = :uid, approval_decided_at = NOW() WHERE id = :id",
                ['st' => $decision, 'uid' => $user->id, 'id' => $messageId]
            );

            $this->json([
                'success'         => true,
                'message_id'      => $messageId,
                'status'          => $decision,
                'title'           => (string)($msg['approval_title'] ?? 'Solicitud de aprobación'),
                'decided_by_name' => $user->name,
            ]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'No se pudo procesar la aprobación: ' . $e->getMessage()], 500);
        }
    }

    public function listChannels(): never
    {
        $this->ensureTeamsSchema();
        $user = $this->user();
        $this->json([
            'success'  => true,
            'channels' => $this->fetchAccessibleChannels($user),
        ]);
    }

    public function createChannel(): never
    {
        try {
            $this->ensureTeamsSchema();
            $user = $this->user();
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $name = trim((string)($input['name'] ?? ''));
            $description = trim((string)($input['description'] ?? ''));
            $visibility = ($input['visibility'] ?? 'public') === 'private' ? 'private' : 'public';
            $memberIds = is_array($input['member_ids'] ?? null) ? $input['member_ids'] : [];

            if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
                $this->json(['success' => false, 'message' => 'El nombre del canal debe tener entre 2 y 80 caracteres.'], 422);
            }

            $db = Database::getInstance();
            $db->query(
                "INSERT INTO `chat_channels` (`name`, `description`, `visibility`, `created_by`, `created_at`)
                 VALUES (:name, :desc, :vis, :uid, NOW())",
                [
                    'name' => $name,
                    'desc' => $description !== '' ? mb_substr($description, 0, 255, 'UTF-8') : null,
                    'vis'  => $visibility,
                    'uid'  => $user->id,
                ]
            );
            $channelId = (int)$db->lastInsertId();

            // Añadir creador como owner y miembros seleccionados
            $db->query(
                "INSERT IGNORE INTO `chat_channel_members` (`channel_id`, `user_id`, `role`) VALUES (:cid, :uid, 'owner')",
                ['cid' => $channelId, 'uid' => $user->id]
            );
            foreach ($memberIds as $mid) {
                $midInt = (int)$mid;
                if ($midInt > 0 && $midInt !== (int)$user->id) {
                    $db->query(
                        "INSERT IGNORE INTO `chat_channel_members` (`channel_id`, `user_id`, `role`) VALUES (:cid, :uid, 'member')",
                        ['cid' => $channelId, 'uid' => $midInt]
                    );
                }
            }

            $this->json([
                'success' => true,
                'channel' => [
                    'id'          => $channelId,
                    'name'        => $name,
                    'description' => $description,
                    'visibility'  => $visibility,
                ],
            ]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'No se pudo crear el canal: ' . $e->getMessage()], 500);
        }
    }

    public function requestCall(): never
    {
        try {
            $user = $this->user();
            $rawInput = file_get_contents('php://input');
            $input = json_decode($rawInput, true) ?: $_POST;
            $receiverId = (int)($input['receiver_id'] ?? 0);
            $reason = trim((string)($input['reason'] ?? 'Reunión técnica'));

            if ($receiverId <= 0) {
                $this->json(['success' => false, 'message' => 'Selecciona a la persona que recibirá la invitación.'], 422);
            }

            $receiver = User::find($receiverId);
            if (!$receiver || !$receiver->active || $receiver->deleted_at !== null) {
                $this->json(['success' => false, 'message' => 'El destinatario no existe o no está activo.'], 404);
            }
            if (!$this->canCommunicate($user, $receiver)) {
                $this->json(['success' => false, 'message' => 'Violación de seguridad: Comunicación inter-sede restringida.'], 403);
            }

            $roomUrl = 'https://meet.jit.si/Devioz-Meet-' . bin2hex(random_bytes(16));
            $body = "Solicitud de llamada urgente: {$reason}. Entrar aquí: {$roomUrl}";
            Database::getInstance()->query(
                "INSERT INTO messages (sender_id, receiver_id, body, type, priority, created_at) VALUES (:sid, :rid, :b, 'alert', 'urgent', NOW())",
                ['sid' => $user->id, 'rid' => $receiverId, 'b' => $body]
            );

            $this->json(['success' => true, 'room_url' => $roomUrl]);
        } catch (\Throwable $e) {
            $this->json([
                'success' => false,
                'message' => 'Error al crear la sala de videollamada: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function notifications(): never
    {
        $user = $this->user();
        $db = Database::getInstance();
        $stmt = $db->getConnection()->prepare("
            SELECT m.*, u.name as sender_name, u.avatar as sender_avatar
            FROM messages m
            LEFT JOIN users u ON m.sender_id = u.id
            WHERE m.receiver_id = :uid AND m.type = 'alert'
            ORDER BY m.created_at DESC LIMIT 10
        ");
        $stmt->execute(['uid' => $user->id]);

        $notifications = [];
        $unreadCount = 0;
        foreach ($stmt->fetchAll() as $row) {
            if (empty($row['read_at'])) $unreadCount++;
            $time = date('H:i', strtotime($row['created_at']));
            $avatarUrl = !empty($row['sender_avatar'])
                ? (str_starts_with($row['sender_avatar'], 'http') ? $row['sender_avatar'] : '/' . $row['sender_avatar'])
                : 'https://ui-avatars.com/api/?name=' . urlencode($row['sender_name'] ?? 'Sys') . '&background=00ACE3&color=fff';

            $roomUrl = preg_match('~https://meet\.jit\.si/[A-Za-z0-9_-]+~', (string)$row['body'], $roomMatch)
                ? $roomMatch[0]
                : '';

            $notifications[] = [
                'id'         => $row['id'],
                'contact_id' => $row['sender_id'],
                'avatar'     => $avatarUrl,
                'title'      => $row['sender_name'] ?? 'Notificación del Sistema',
                'time'       => $time,
                'body'       => $row['body'],
                'is_urgent'  => ($row['priority'] === 'urgent'),
                'action_url' => $roomUrl,
            ];
        }

        $this->json([
            'success'       => true,
            'unread_count'  => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    public function markRead(): never
    {
        $user = $this->user();
        Database::getInstance()->query("UPDATE messages SET read_at = NOW() WHERE receiver_id = :uid AND read_at IS NULL", ['uid' => $user->id]);
        $this->json(['success' => true]);
    }

    public function deleteMessage(): never
    {
        try {
            $user = $this->user();
            $rawInput = file_get_contents('php://input');
            $input = json_decode($rawInput, true) ?: $_POST;
            $messageId = (int)($input['message_id'] ?? ($input['id'] ?? 0));

            if ($messageId <= 0) {
                $this->json(['success' => false, 'message' => 'Identificador de mensaje inválido.'], 422);
            }

            $db = Database::getInstance();
            $msg = $db->fetch(
                "SELECT id, sender_id, attachment_url FROM messages WHERE id = :id LIMIT 1",
                ['id' => $messageId]
            );

            if (!$msg) {
                $this->json(['success' => false, 'message' => 'El mensaje ya no existe.'], 404);
            }

            if ((int)$msg['sender_id'] !== (int)$user->id && !$user->isAdmin()) {
                $this->json(['success' => false, 'message' => 'Solo puedes eliminar tus propios mensajes.'], 403);
            }

            $attUrl = trim((string)($msg['attachment_url'] ?? ''));
            if ($attUrl !== '' && preg_match('#(/uploads/chat/[^\s?"\'<>]+)$#i', $attUrl, $match)) {
                $relPath = rawurldecode($match[1]);
                $chatRoot = realpath(DEVIOZ_PUBLIC . '/uploads/chat');
                $targetFile = realpath(DEVIOZ_PUBLIC . $relPath);
                if ($chatRoot !== false && $targetFile !== false && str_starts_with($targetFile, $chatRoot . DIRECTORY_SEPARATOR) && is_file($targetFile)) {
                    @unlink($targetFile);
                }
            }

            $db->query("DELETE FROM messages WHERE id = :id", ['id' => $messageId]);

            $this->json([
                'success'    => true,
                'message_id' => $messageId,
            ]);
        } catch (\Throwable $e) {
            $this->json([
                'success' => false,
                'message' => 'No se pudo eliminar el mensaje: ' . $e->getMessage(),
            ], 500);
        }
    }
}
