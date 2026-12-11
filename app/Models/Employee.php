<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

final class Employee extends Model
{
    public function allForCompany(int $companyId, array $filters = [], bool $respectBranchScope = true): array
    {
        $sql = 'SELECT e.*, b.name AS branch_name, d.name AS department_name, p.name AS position_name,
                       u.email, u.role AS user_role, u.status AS user_status
                FROM employees e
                LEFT JOIN users u ON u.id = e.user_id
                LEFT JOIN branches b ON b.company_id = e.company_id AND b.id = e.branch_id
                LEFT JOIN departments d ON d.company_id = e.company_id AND d.id = e.department_id
                LEFT JOIN positions p ON p.company_id = e.company_id AND p.id = e.position_id
                WHERE e.company_id = ?';
        $params = [$companyId];

        if ($respectBranchScope) {
            [$scopeSql, $scopeParams] = $this->branchScopeSql('e', 'branch_id');
            $sql .= $scopeSql;
            $params = array_merge($params, $scopeParams);
        }
        if (!empty($filters['branch_id'])) {
            $sql .= ' AND e.branch_id = ?';
            $params[] = (int)$filters['branch_id'];
        }
        if (!empty($filters['department_id'])) {
            $sql .= ' AND e.department_id = ?';
            $params[] = (int)$filters['department_id'];
        }
        if (!empty($filters['status'])) {
            $sql .= ' AND e.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $q = '%' . $filters['search'] . '%';
            $sql .= ' AND (e.employee_code LIKE ? OR e.full_name LIKE ? OR u.email LIKE ? OR e.phone LIKE ?)';
            array_push($params, $q, $q, $q, $q);
        }

        $sql .= ' ORDER BY e.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findByCode(int $companyId, string $code): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT e.*, u.email FROM employees e LEFT JOIN users u ON u.id = e.user_id WHERE e.company_id = ? AND e.employee_code = ? LIMIT 1'
        );
        $stmt->execute([$companyId, $code]);
        return $stmt->fetch() ?: null;
    }

    public function findAccountCreator(int $companyId, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.name AS actor_name, u.role AS actor_role, a.created_at
             FROM audit_logs a
             JOIN users u ON u.id = a.actor_user_id
             WHERE a.company_id = ? AND a.entity_type = "user" AND a.entity_id = ?
               AND a.action IN ("create_account", "create")
             ORDER BY a.id DESC LIMIT 1'
        );
        $stmt->execute([$companyId, $userId]);
        $row = $stmt->fetch();
        if ($row) {
            return $row;
        }
        $fallback = $this->db->prepare(
            'SELECT u.name AS actor_name, u.role AS actor_role, ur.created_at
             FROM user_roles ur
             JOIN users u ON u.id = ur.granted_by
             WHERE ur.company_id = ? AND ur.user_id = ?
             ORDER BY ur.id DESC LIMIT 1'
        );
        $fallback->execute([$companyId, $userId]);
        return $fallback->fetch() ?: null;
    }

    public function attachUser(int $companyId, int $employeeId, int $userId): void
    {
        $this->db->prepare('UPDATE employees SET user_id = ? WHERE company_id = ? AND id = ?')
            ->execute([$userId, $companyId, $employeeId]);
    }

    public function findForCompany(int $companyId, int $employeeId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT e.*, b.name AS branch_name, d.name AS department_name, p.name AS position_name,
                    m.full_name AS manager_name, u.email, u.role AS user_role, u.status AS user_status
             FROM employees e
             LEFT JOIN users u ON u.id = e.user_id
             LEFT JOIN branches b ON b.company_id = e.company_id AND b.id = e.branch_id
             LEFT JOIN departments d ON d.company_id = e.company_id AND d.id = e.department_id
             LEFT JOIN positions p ON p.company_id = e.company_id AND p.id = e.position_id
             LEFT JOIN employees m ON m.company_id = e.company_id AND m.id = e.manager_id
             WHERE e.company_id = ? AND e.id = ? LIMIT 1'
        );
        $stmt->execute([$companyId, $employeeId]);
        return $stmt->fetch() ?: null;
    }

    public function createWithUser(int $companyId, array $data, int $actorId): int
    {
        $userId = null;
        if (!empty($data['email']) && !empty($data['password'])) {
            $userId = (new User())->createUser($companyId, $data['full_name'], $data['email'], $data['password'], 'employee');
        }

        $stmt = $this->db->prepare(
            'INSERT INTO employees(company_id, user_id, branch_id, department_id, position_id, manager_id,
                                   employee_code, full_name, phone, personal_email, date_of_birth, gender, address,
                                   job_title, employment_type, hire_date, salary_mode, base_salary, daily_rate, hourly_rate,
                                   bank_name, bank_account, status)
             VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $companyId,
            $userId,
            (int)$data['branch_id'],
            !empty($data['department_id']) ? (int)$data['department_id'] : null,
            !empty($data['position_id']) ? (int)$data['position_id'] : null,
            !empty($data['manager_id']) ? (int)$data['manager_id'] : null,
            $data['employee_code'],
            $data['full_name'],
            $data['phone'] ?: null,
            $data['personal_email'] ?: null,
            $data['date_of_birth'] ?: null,
            $data['gender'] ?: null,
            $data['address'] ?: null,
            $data['job_title'] ?: null,
            $data['employment_type'] ?: 'full_time',
            $data['hire_date'] ?: date('Y-m-d'),
            $data['salary_mode'] ?: 'monthly',
            (float)($data['base_salary'] ?? 0),
            (float)($data['daily_rate'] ?? 0),
            (float)($data['hourly_rate'] ?? 0),
            $data['bank_name'] ?: null,
            $data['bank_account'] ?: null,
            $data['status'] ?: 'active',
        ]);
        $empId = (int)$this->db->lastInsertId();

        // Initial branch history & employment history
        $effectiveDate = $data['hire_date'] ?: date('Y-m-d');
        $this->db->prepare(
            'INSERT INTO employee_branches(company_id, employee_id, branch_id, effective_from, changed_by, note) VALUES(?,?,?,?,?,?)'
        )->execute([$companyId, $empId, (int)$data['branch_id'], $effectiveDate, $actorId, 'Khởi tạo hồ sơ nhân viên']);

        $this->addHistory($companyId, $empId, 'hire', [], [
            'branch_id' => (int)$data['branch_id'],
            'department_id' => !empty($data['department_id']) ? (int)$data['department_id'] : null,
            'position_id' => !empty($data['position_id']) ? (int)$data['position_id'] : null,
            'base_salary' => (float)($data['base_salary'] ?? 0),
        ], 'Tiếp nhận nhân viên mới', $effectiveDate, $actorId);

        // Seed default leave balances for current year
        $year = (int)date('Y');
        $ltStmt = $this->db->prepare('SELECT id, default_days_per_year FROM leave_types WHERE company_id = ? AND status = "active"');
        $ltStmt->execute([$companyId]);
        $lbIns = $this->db->prepare(
            'INSERT IGNORE INTO leave_balances(company_id, employee_id, leave_type_id, balance_year, entitled_days, used_days) VALUES(?,?,?,?,?,0)'
        );
        foreach ($ltStmt->fetchAll() as $lt) {
            $lbIns->execute([$companyId, $empId, (int)$lt['id'], $year, (float)$lt['default_days_per_year']]);
        }

        return $empId;
    }

    public function updateProfile(int $companyId, int $employeeId, array $data, int $actorId): void
    {
        $old = $this->findForCompany($companyId, $employeeId);
        if (!$old) {
            throw new \RuntimeException('Không tìm thấy nhân viên.');
        }

        $newBranchId = (int)$data['branch_id'];
        $newDeptId = !empty($data['department_id']) ? (int)$data['department_id'] : null;
        $newPosId = !empty($data['position_id']) ? (int)$data['position_id'] : null;
        $newBaseSalary = (float)($data['base_salary'] ?? 0);
        $newDailyRate = (float)($data['daily_rate'] ?? 0);
        $newHourlyRate = (float)($data['hourly_rate'] ?? 0);
        $newStatus = $data['status'] ?: $old['status'];

        $stmt = $this->db->prepare(
            'UPDATE employees
             SET branch_id = ?, department_id = ?, position_id = ?, manager_id = ?,
                 full_name = ?, phone = ?, personal_email = ?, date_of_birth = ?, gender = ?, address = ?,
                 job_title = ?, employment_type = ?, hire_date = ?, salary_mode = ?,
                 base_salary = ?, daily_rate = ?, hourly_rate = ?, bank_name = ?, bank_account = ?, status = ?
             WHERE company_id = ? AND id = ?'
        );
        $stmt->execute([
            $newBranchId, $newDeptId, $newPosId, !empty($data['manager_id']) ? (int)$data['manager_id'] : null,
            $data['full_name'], $data['phone'] ?: null, $data['personal_email'] ?: null,
            $data['date_of_birth'] ?: null, $data['gender'] ?: null, $data['address'] ?: null,
            $data['job_title'] ?: null, $data['employment_type'] ?: 'full_time', $data['hire_date'] ?: null,
            $data['salary_mode'] ?: 'monthly', $newBaseSalary, $newDailyRate, $newHourlyRate,
            $data['bank_name'] ?: null, $data['bank_account'] ?: null, $newStatus,
            $companyId, $employeeId,
        ]);

        if (!empty($old['user_id'])) {
            $userStatus = $newStatus === 'resigned' ? 'inactive' : 'active';
            $this->db->prepare('UPDATE users SET name = ?, status = ? WHERE company_id = ? AND id = ?')
                ->execute([$data['full_name'], $userStatus, $companyId, (int)$old['user_id']]);
        }

        $today = date('Y-m-d');
        $note = trim((string)($data['change_note'] ?? '')) ?: 'Cập nhật hồ sơ nhân sự';

        if ((int)$old['branch_id'] !== $newBranchId) {
            $this->db->prepare('UPDATE employee_branches SET effective_to = ? WHERE company_id = ? AND employee_id = ? AND effective_to IS NULL')
                ->execute([$today, $companyId, $employeeId]);
            $this->db->prepare('INSERT INTO employee_branches(company_id, employee_id, branch_id, effective_from, changed_by, note) VALUES(?,?,?,?,?,?)')
                ->execute([$companyId, $empId = $employeeId, $newBranchId, $today, $actorId, $note]);
            $this->addHistory($companyId, $employeeId, 'branch', ['branch_id' => (int)$old['branch_id']], ['branch_id' => $newBranchId], $note, $today, $actorId);
        }
        if ((int)($old['department_id'] ?? 0) !== (int)($newDeptId ?? 0)) {
            $this->addHistory($companyId, $employeeId, 'department', ['department_id' => $old['department_id']], ['department_id' => $newDeptId], $note, $today, $actorId);
        }
        if ((int)($old['position_id'] ?? 0) !== (int)($newPosId ?? 0)) {
            $this->addHistory($companyId, $employeeId, 'position', ['position_id' => $old['position_id']], ['position_id' => $newPosId], $note, $today, $actorId);
        }
        if ((float)$old['base_salary'] !== $newBaseSalary || (float)$old['daily_rate'] !== $newDailyRate || (float)$old['hourly_rate'] !== $newHourlyRate) {
            $this->addHistory($companyId, $employeeId, 'salary', [
                'salary_mode' => $old['salary_mode'],
                'base_salary' => (float)$old['base_salary'],
                'daily_rate' => (float)$old['daily_rate'],
                'hourly_rate' => (float)$old['hourly_rate'],
            ], [
                'salary_mode' => $data['salary_mode'] ?: 'monthly',
                'base_salary' => $newBaseSalary,
                'daily_rate' => $newDailyRate,
                'hourly_rate' => $newHourlyRate,
            ], $note, $today, $actorId);
        }
        if ($old['status'] !== $newStatus) {
            $this->addHistory($companyId, $employeeId, 'status', ['status' => $old['status']], ['status' => $newStatus], $note, $today, $actorId);
        }
    }

    public function addHistory(int $companyId, int $employeeId, string $eventType, array $oldVal, array $newVal, string $note, string $effectiveAt, int $createdBy): void
    {
        $this->db->prepare(
            'INSERT INTO employee_employment_histories(company_id, employee_id, event_type, old_value, new_value, note, effective_at, created_by)
             VALUES(?,?,?,?,?,?,?,?)'
        )->execute([
            $companyId,
            $employeeId,
            $eventType,
            $oldVal ? json_encode($oldVal, JSON_UNESCAPED_UNICODE) : null,
            $newVal ? json_encode($newVal, JSON_UNESCAPED_UNICODE) : null,
            $note,
            $effectiveAt,
            $createdBy,
        ]);
    }

    public function histories(int $companyId, int $employeeId): array
    {
        $stmt = $this->db->prepare(
            'SELECT h.*, u.name AS actor_name
             FROM employee_employment_histories h
             LEFT JOIN users u ON u.id = h.created_by
             WHERE h.company_id = ? AND h.employee_id = ?
             ORDER BY h.effective_at DESC, h.id DESC'
        );
        $stmt->execute([$companyId, $employeeId]);
        return $stmt->fetchAll();
    }

    public function branchHistories(int $companyId, int $employeeId): array
    {
        $stmt = $this->db->prepare(
            'SELECT eb.*, b.name AS branch_name, u.name AS changed_by_name
             FROM employee_branches eb
             JOIN branches b ON b.company_id = eb.company_id AND b.id = eb.branch_id
             LEFT JOIN users u ON u.id = eb.changed_by
             WHERE eb.company_id = ? AND eb.employee_id = ?
             ORDER BY eb.effective_from DESC, eb.id DESC'
        );
        $stmt->execute([$companyId, $employeeId]);
        return $stmt->fetchAll();
    }
}
