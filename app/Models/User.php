<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

final class User extends Model
{
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*, e.id AS employee_id
             FROM users u
             LEFT JOIN employees e ON e.user_id = u.id
             WHERE u.email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function updateLastLogin(int $id): void
    {
        $this->db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$id]);
    }

    public function updatePassword(int $userId, string $newPassword): void
    {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $userId]);
    }

    public function allForPlatform(?int $companyId = null, string $search = ''): array
    {
        $sql = 'SELECT u.id, u.company_id, u.name, u.email, u.role, u.status, u.last_login_at, u.created_at,
                       c.name AS company_name, c.code AS company_code
                FROM users u
                LEFT JOIN companies c ON c.id = u.company_id
                WHERE 1=1';
        $params = [];
        if ($companyId !== null) {
            $sql .= ' AND u.company_id = ?';
            $params[] = $companyId;
        }
        if ($search !== '') {
            $sql .= ' AND (u.name LIKE ? OR u.email LIKE ?)';
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        $sql .= ' ORDER BY u.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function allForCompany(int $companyId): array
    {
        $stmt = $this->db->prepare(
            'SELECT u.id, u.name, u.email, u.role, u.branch_scope_mode, u.status, u.last_login_at,
                    e.id AS employee_id, e.employee_code, e.branch_id, b.name AS branch_name
             FROM users u
             LEFT JOIN employees e ON e.user_id = u.id
             LEFT JOIN branches b ON b.id = e.branch_id
             WHERE u.company_id = ?
             ORDER BY u.id ASC'
        );
        $stmt->execute([$companyId]);
        return $stmt->fetchAll();
    }

    public function createUser(?int $companyId, string $name, string $email, string $password, string $role): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users(company_id, name, email, password_hash, role, status) VALUES(?,?,?,?,?,"active")'
        );
        $stmt->execute([$companyId, $name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        $uid = (int)$this->db->lastInsertId();

        $rStmt = $this->db->prepare('SELECT id FROM roles WHERE code = ? LIMIT 1');
        $rStmt->execute([$role]);
        $rid = $rStmt->fetchColumn();
        if ($rid) {
            $this->db->prepare('INSERT IGNORE INTO user_roles(user_id,role_id,company_id) VALUES(?,?,?)')
                ->execute([$uid, (int)$rid, $companyId]);
        }
        return $uid;
    }

    public function setStatus(int $userId, string $status): void
    {
        $this->db->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$status, $userId]);
    }

    public function createPasswordReset(int $userId, string $email): string
    {
        $rawToken = bin2hex(random_bytes(32));
        $hash = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', time() + 3600);
        $this->db->prepare('INSERT INTO password_resets(user_id, email, token_hash, expires_at) VALUES(?,?,?,?)')
            ->execute([$userId, $email, $hash, $expiresAt]);
        return $rawToken;
    }

    public function findValidResetToken(string $rawToken): ?array
    {
        $hash = hash('sha256', $rawToken);
        $stmt = $this->db->prepare(
            'SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at >= NOW() LIMIT 1'
        );
        $stmt->execute([$hash]);
        return $stmt->fetch() ?: null;
    }

    public function markResetUsed(int $resetId): void
    {
        $this->db->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')->execute([$resetId]);
    }
}
