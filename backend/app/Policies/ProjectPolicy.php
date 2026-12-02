<?php

declare(strict_types=1);

namespace App\Policies;

use App\Core\Database;
use App\Models\Project;
use App\Models\User;

/** Central authorization rules for project-scoped resources. */
final class ProjectPolicy
{
    private const VIEWER_ACTIONS = [
        'view',
        'preview',
        'download',
    ];

    private const COLLABORATOR_ACTIONS = [
        'wizard',
        'submit',
        'submit_delivery',
        'complete_milestone',
        'comment',
    ];

    private const ADMIN_ACTIONS = [
        'create',
        'update',
        'delete',
        'assign',
        'archive',
        'audit',
        'approve',
        'change_status',
    ];

    public static function allows(?User $user, string $action, Project $project): bool
    {
        if ($user === null || $project->deleted_at !== null) {
            return false;
        }

        if (in_array($action, self::ADMIN_ACTIONS, true)) {
            return $user->role === 'admin';
        }

        $isViewerAction = in_array($action, self::VIEWER_ACTIONS, true);
        $isCollaboratorAction = in_array($action, self::COLLABORATOR_ACTIONS, true);

        if (!$isViewerAction && !$isCollaboratorAction) {
            return false;
        }

        if ($user->role === 'admin') {
            return true;
        }

        if ((int)$project->developer_id === (int)$user->id) {
            return true;
        }

        $memberRole = self::projectMemberRole((int)$project->id, (int)$user->id);
        if ($memberRole === null) {
            return false;
        }

        if ($isViewerAction) {
            return true;
        }

        return in_array($memberRole, ['lead', 'admin', 'member'], true);
    }

    public static function projectMemberRole(int $projectId, int $userId): ?string
    {
        try {
            $role = Database::getInstance()->fetchColumn(
                'SELECT project_role FROM project_members WHERE project_id = :project_id AND user_id = :user_id LIMIT 1',
                ['project_id' => $projectId, 'user_id' => $userId]
            );
            return $role !== false && $role !== null ? (string)$role : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
