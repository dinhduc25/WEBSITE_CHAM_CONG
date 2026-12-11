<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

final class Employee extends Model
{
    public function allForCompany(int $companyId): array
    {
        $stmt = $this->db->prepare('SELECT e.id,e.employee_code,e.full_name,e.phone,e.job_title,e.status,b.name AS branch_name,u.email FROM employees e LEFT JOIN users u ON u.id=e.user_id LEFT JOIN branches b ON b.id=e.branch_id WHERE e.company_id=? ORDER BY e.id DESC');
        $stmt->execute([$companyId]);
        return $stmt->fetchAll();
    }
}
