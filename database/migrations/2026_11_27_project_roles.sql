-- Add a project-scoped administrator without changing global users.role.
ALTER TABLE `project_members`
    MODIFY `project_role` ENUM('lead', 'admin', 'member', 'observer') NOT NULL DEFAULT 'member';

-- Keep the project owner represented as project lead when a membership row exists.
UPDATE `project_members` pm
JOIN `projects` p ON p.`id` = pm.`project_id`
SET pm.`project_role` = 'lead'
WHERE pm.`user_id` = p.`developer_id`
  AND pm.`project_role` = 'member';
