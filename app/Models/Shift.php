<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

final class Shift extends Model
{
    public function allForCompany(int $companyId): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, b.name AS branch_name
             FROM shifts s
             LEFT JOIN branches b ON b.company_id = s.company_id AND b.id = s.branch_id
             WHERE s.company_id = ?
             ORDER BY s.id ASC'
        );
        $stmt->execute([$companyId]);
        return $stmt->fetchAll();
    }

    public function findForCompany(int $companyId, int $shiftId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM shifts WHERE company_id = ? AND id = ? LIMIT 1');
        $stmt->execute([$companyId, $shiftId]);
        return $stmt->fetch() ?: null;
    }

    public function create(int $companyId, array $data): int
    {
        $start = $data['start_time'];
        $end = $data['end_time'];
        $crosses = !empty($data['crosses_midnight']) || ($end <= $start) ? 1 : 0;

        $stmt = $this->db->prepare(
            'INSERT INTO shifts(company_id, branch_id, name, code, start_time, end_time, break_minutes, late_grace_minutes, early_leave_grace_minutes, crosses_midnight, applicable_days, status)
             VALUES(?,?,?,?,?,?,?,?,?,?,?,"active")'
        );
        $stmt->execute([
            $companyId,
            !empty($data['branch_id']) ? (int)$data['branch_id'] : null,
            $data['name'],
            $data['code'] ?: null,
            $start,
            $end,
            (int)($data['break_minutes'] ?? 0),
            (int)($data['late_grace_minutes'] ?? 15),
            (int)($data['early_leave_grace_minutes'] ?? 10),
            $crosses,
            $data['applicable_days'] ?: '1,2,3,4,5,6',
        ]);
        return (int)$this->db->lastInsertId();
    }
}
