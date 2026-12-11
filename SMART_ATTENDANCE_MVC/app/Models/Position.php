<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

final class Position extends Model
{
    public function allForCompany(int $companyId): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*,
                    (SELECT COUNT(*) FROM employees e WHERE e.company_id = p.company_id AND e.position_id = p.id) AS employee_count
             FROM positions p
             WHERE p.company_id = ?
             ORDER BY p.level_order ASC, p.name ASC'
        );
        $stmt->execute([$companyId]);
        return $stmt->fetchAll();
    }

    public function create(int $companyId, string $name, ?string $code, int $levelOrder): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO positions(company_id, name, code, level_order, status) VALUES(?,?,?,?,"active")'
        );
        $stmt->execute([$companyId, $name, $code ?: null, $levelOrder]);
        return (int)$this->db->lastInsertId();
    }

    public function toggleStatus(int $companyId, int $id, string $status): void
    {
        $this->db->prepare('UPDATE positions SET status = ? WHERE company_id = ? AND id = ?')
            ->execute([$status, $companyId, $id]);
    }
}
