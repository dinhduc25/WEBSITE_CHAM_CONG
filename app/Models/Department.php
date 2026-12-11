<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

final class Department extends Model
{
    public function allForCompany(int $companyId): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, b.name AS branch_name,
                    (SELECT COUNT(*) FROM employees e WHERE e.company_id = d.company_id AND e.department_id = d.id) AS employee_count
             FROM departments d
             LEFT JOIN branches b ON b.company_id = d.company_id AND b.id = d.branch_id
             WHERE d.company_id = ?
             ORDER BY d.name ASC'
        );
        $stmt->execute([$companyId]);
        return $stmt->fetchAll();
    }

    public function create(int $companyId, ?int $branchId, string $name, ?string $code, ?string $description): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO departments(company_id, branch_id, name, code, description, status) VALUES(?,?,?,?,?,"active")'
        );
        $stmt->execute([$companyId, $branchId, $name, $code ?: null, $description ?: null]);
        return (int)$this->db->lastInsertId();
    }

    public function toggleStatus(int $companyId, int $id, string $status): void
    {
        $this->db->prepare('UPDATE departments SET status = ? WHERE company_id = ? AND id = ?')
            ->execute([$status, $companyId, $id]);
    }
}
