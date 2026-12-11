<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

final class Role extends Model
{
    public function assignablePermissions(): array
    {
        return $this->db->query(
            'SELECT * FROM permissions WHERE module NOT IN ("platform", "self") AND code <> "audit.view" ORDER BY module ASC, id ASC'
        )->fetchAll();
    }

    public function userAccessMatrix(int $companyId): array
    {
        $users = $this->db->prepare(
            'SELECT u.id, u.name, u.email, u.role, u.branch_scope_mode, u.status,
                    e.id AS employee_id, e.employee_code, e.branch_id, b.name AS branch_name
             FROM users u
             LEFT JOIN employees e ON e.user_id = u.id
             LEFT JOIN branches b ON b.company_id = e.company_id AND b.id = e.branch_id
             WHERE u.company_id = ?
             ORDER BY u.id ASC'
        );
        $users->execute([$companyId]);
        $rows = $users->fetchAll();

        foreach ($rows as &$u) {
            $uid = (int)$u['id'];
            $rStmt = $this->db->prepare('SELECT r.code FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ?');
            $rStmt->execute([$uid]);
            $u['role_codes'] = $rStmt->fetchAll(\PDO::FETCH_COLUMN) ?: [$u['role']];

            $pStmt = $this->db->prepare('SELECT permission_id FROM user_permissions WHERE company_id = ? AND user_id = ?');
            $pStmt->execute([$companyId, $uid]);
            $u['granted_permission_ids'] = array_map('intval', $pStmt->fetchAll(\PDO::FETCH_COLUMN) ?: []);

            $bStmt = $this->db->prepare('SELECT branch_id FROM user_branch_scopes WHERE company_id = ? AND user_id = ?');
            $bStmt->execute([$companyId, $uid]);
            $u['branch_scope_ids'] = array_map('intval', $bStmt->fetchAll(\PDO::FETCH_COLUMN) ?: []);
        }
        return $rows;
    }

    public function saveUserHrAccess(
        int $companyId,
        int $targetUserId,
        bool $grantHrRole,
        array $permissionIds,
        string $branchScopeMode,
        array $branchIds,
        int $actorId
    ): void {
        $uStmt = $this->db->prepare('SELECT id, role FROM users WHERE company_id = ? AND id = ? LIMIT 1');
        $uStmt->execute([$companyId, $targetUserId]);
        $target = $uStmt->fetch();
        if (!$target) {
            throw new \RuntimeException('Không tìm thấy tài khoản trong công ty.');
        }
        if ($target['role'] === 'company_admin') {
            throw new \RuntimeException('Không cần chỉnh sửa quyền chi tiết cho Company Admin.');
        }

        $roleRows = [];
        foreach ($this->db->query('SELECT id, code FROM roles')->fetchAll() as $r) {
            $roleRows[$r['code']] = (int)$r['id'];
        }

        // Keep employee role intact! Add/remove hr role.
        $this->db->prepare('INSERT IGNORE INTO user_roles(user_id, role_id, company_id, granted_by) VALUES(?,?,?,?)')
            ->execute([$targetUserId, $roleRows['employee'], $companyId, $actorId]);

        if ($grantHrRole) {
            $this->db->prepare('INSERT IGNORE INTO user_roles(user_id, role_id, company_id, granted_by) VALUES(?,?,?,?)')
                ->execute([$targetUserId, $roleRows['hr'], $companyId, $actorId]);
            $this->db->prepare('UPDATE users SET role = "hr", branch_scope_mode = ? WHERE company_id = ? AND id = ?')
                ->execute([$branchScopeMode === 'selected' ? 'selected' : 'all', $companyId, $targetUserId]);
        } else {
            $this->db->prepare('DELETE FROM user_roles WHERE user_id = ? AND role_id = ?')
                ->execute([$targetUserId, $roleRows['hr']]);
            $this->db->prepare('UPDATE users SET role = "employee", branch_scope_mode = "all" WHERE company_id = ? AND id = ?')
                ->execute([$companyId, $targetUserId]);
        }

        // Replace user_permissions (only non-platform permissions allowed)
        $this->db->prepare('DELETE FROM user_permissions WHERE company_id = ? AND user_id = ?')
            ->execute([$companyId, $targetUserId]);

        if ($grantHrRole && $permissionIds) {
            $validPerms = $this->db->query('SELECT id FROM permissions WHERE module NOT IN ("platform", "self")')->fetchAll(\PDO::FETCH_COLUMN);
            $validSet = array_flip(array_map('intval', $validPerms));
            $ins = $this->db->prepare('INSERT INTO user_permissions(company_id, user_id, permission_id, granted_by) VALUES(?,?,?,?)');
            foreach ($permissionIds as $pid) {
                $pid = (int)$pid;
                if (isset($validSet[$pid])) {
                    $ins->execute([$companyId, $targetUserId, $pid, $actorId]);
                }
            }
        }

        // Replace branch scopes
        $this->db->prepare('DELETE FROM user_branch_scopes WHERE company_id = ? AND user_id = ?')
            ->execute([$companyId, $targetUserId]);

        if ($grantHrRole && $branchScopeMode === 'selected' && $branchIds) {
            $validBranches = $this->db->prepare('SELECT id FROM branches WHERE company_id = ?');
            $validBranches->execute([$companyId]);
            $validBSet = array_flip(array_map('intval', $validBranches->fetchAll(\PDO::FETCH_COLUMN)));
            $insB = $this->db->prepare('INSERT INTO user_branch_scopes(company_id, user_id, branch_id) VALUES(?,?,?)');
            foreach ($branchIds as $bid) {
                $bid = (int)$bid;
                if (isset($validBSet[$bid])) {
                    $insB->execute([$companyId, $targetUserId, $bid]);
                }
            }
        }
    }
}
