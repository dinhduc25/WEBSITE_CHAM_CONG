<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

final class User extends Model
{
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT u.*, e.id AS employee_id FROM users u LEFT JOIN employees e ON e.user_id=u.id WHERE u.email=? AND u.status="active" LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }
}
