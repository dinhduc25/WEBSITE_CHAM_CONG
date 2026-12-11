<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

final class Company extends Model
{
    public function all(): array
    {
        return $this->db->query(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM branches b WHERE b.company_id = c.id) AS branch_count,
                    (SELECT COUNT(*) FROM employees e WHERE e.company_id = c.id) AS employee_count,
                    (SELECT cs.plan_name FROM company_subscriptions cs WHERE cs.company_id = c.id ORDER BY cs.id DESC LIMIT 1) AS plan_name,
                    (SELECT cs.status FROM company_subscriptions cs WHERE cs.company_id = c.id ORDER BY cs.id DESC LIMIT 1) AS sub_status
             FROM companies c
             ORDER BY c.id DESC'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM companies WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO companies(name, code, tax_code, email, phone, address, timezone, currency, status)
             VALUES(?,?,?,?,?,?,?,?,"active")'
        );
        $stmt->execute([
            $data['name'],
            $data['code'],
            $data['tax_code'] ?: null,
            $data['email'] ?: null,
            $data['phone'] ?: null,
            $data['address'] ?: null,
            $data['timezone'] ?: 'Asia/Ho_Chi_Minh',
            $data['currency'] ?: 'VND',
        ]);
        $cid = (int)$this->db->lastInsertId();

        // Create default subscription and baseline leave types
        $this->db->prepare(
            'INSERT INTO company_subscriptions(company_id, plan_code, plan_name, max_branches, max_employees, price_monthly, status, starts_at)
             VALUES(?,?,?,?,?,?,?,?)'
        )->execute([$cid, 'standard', 'Standard SaaS', 10, 100, 0, 'active', date('Y-m-d')]);

        $this->db->prepare('INSERT INTO leave_types(company_id,code,name,is_paid,default_days_per_year) VALUES(?,"ANNUAL","Nghỉ phép năm",1,12)')->execute([$cid]);
        $this->db->prepare('INSERT INTO leave_types(company_id,code,name,is_paid,default_days_per_year) VALUES(?,"SICK","Nghỉ ốm",1,5)')->execute([$cid]);
        $this->db->prepare('INSERT INTO leave_types(company_id,code,name,is_paid,default_days_per_year) VALUES(?,"UNPAID","Nghỉ không lương",0,30)')->execute([$cid]);

        return $cid;
    }

    public function updateProfile(int $companyId, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE companies SET name = ?, tax_code = ?, email = ?, phone = ?, address = ?, timezone = ?, currency = ? WHERE id = ?'
        );
        $stmt->execute([
            $data['name'],
            $data['tax_code'] ?: null,
            $data['email'] ?: null,
            $data['phone'] ?: null,
            $data['address'] ?: null,
            $data['timezone'] ?: 'Asia/Ho_Chi_Minh',
            $data['currency'] ?: 'VND',
            $companyId,
        ]);
    }

    public function setStatus(int $companyId, string $status): void
    {
        $this->db->prepare('UPDATE companies SET status = ? WHERE id = ?')->execute([$status, $companyId]);
    }

    public function allSubscriptions(): array
    {
        return $this->db->query(
            'SELECT cs.*, c.name AS company_name, c.code AS company_code,
                    (SELECT COUNT(*) FROM employees e WHERE e.company_id = c.id) AS current_employees,
                    (SELECT COUNT(*) FROM branches b WHERE b.company_id = c.id) AS current_branches
             FROM company_subscriptions cs
             JOIN companies c ON c.id = cs.company_id
             ORDER BY cs.id DESC'
        )->fetchAll();
    }

    public function saveSubscription(array $data): void
    {
        if (!empty($data['id'])) {
            $stmt = $this->db->prepare(
                'UPDATE company_subscriptions
                 SET plan_code = ?, plan_name = ?, max_branches = ?, max_employees = ?, price_monthly = ?, status = ?, starts_at = ?, ends_at = ?, notes = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $data['plan_code'], $data['plan_name'], $data['max_branches'], $data['max_employees'],
                $data['price_monthly'], $data['status'], $data['starts_at'], $data['ends_at'] ?: null, $data['notes'] ?: null, (int)$data['id'],
            ]);
            return;
        }
        $stmt = $this->db->prepare(
            'INSERT INTO company_subscriptions(company_id, plan_code, plan_name, max_branches, max_employees, price_monthly, status, starts_at, ends_at, notes)
             VALUES(?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            (int)$data['company_id'], $data['plan_code'], $data['plan_name'], $data['max_branches'], $data['max_employees'],
            $data['price_monthly'], $data['status'], $data['starts_at'], $data['ends_at'] ?: null, $data['notes'] ?: null,
        ]);
    }
}
