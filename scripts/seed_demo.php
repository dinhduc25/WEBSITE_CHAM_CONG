<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/Core/Bootstrap.php';

use App\Core\Database;

$pdo = Database::connection();

$count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($count > 0 && !in_array('--force', $argv, true)) {
    fwrite(STDERR, "Database đã có dữ liệu. Chạy lại với --force nếu muốn reset & seed lại (sẽ xóa dữ liệu cũ).\n");
    exit(1);
}

$schemaFile = dirname(__DIR__) . '/database/smart_attendance.sql';
if (in_array('--force', $argv, true)) {
    $sql = file_get_contents($schemaFile);
    // Strip USE / CREATE DATABASE statements to execute directly on current DB or execute multi-statement
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $t) {
        $pdo->exec("DROP TABLE IF EXISTS `{$t}`");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    // Split statements safely for schema import
    $lines = preg_split('/\R/', $sql);
    $buffer = '';
    foreach ($lines as $line) {
        $trim = trim($line);
        if ($trim === '' || str_starts_with($trim, '--')) continue;
        if (stripos($trim, 'CREATE DATABASE') === 0 || stripos($trim, 'USE ') === 0) continue;
        $buffer .= $line . "\n";
        if (str_ends_with($trim, ';')) {
            $pdo->exec($buffer);
            $buffer = '';
        }
    }
}

$pdo->beginTransaction();
try {
    $roleIds = [];
    foreach ($pdo->query('SELECT id, code FROM roles')->fetchAll() as $r) {
        $roleIds[$r['code']] = (int)$r['id'];
    }
    $permIds = [];
    foreach ($pdo->query('SELECT id, code FROM permissions')->fetchAll() as $p) {
        $permIds[$p['code']] = (int)$p['id'];
    }

    $passHash = password_hash('Password@123', PASSWORD_DEFAULT);
    $superPassHash = password_hash('Admin@12345678', PASSWORD_DEFAULT);

    // 1. Super Admin
    $pdo->prepare('INSERT INTO users(company_id,name,email,password_hash,role,status) VALUES(NULL,?,?,?,?,?)')
        ->execute(['Platform Super Admin', 'superadmin@smartattendance.vn', $superPassHash, 'super_admin', 'active']);
    $superAdminId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO user_roles(user_id,role_id,company_id,granted_by) VALUES(?,?,NULL,?)')
        ->execute([$superAdminId, $roleIds['super_admin'], $superAdminId]);

    // 2. Company A: Công ty TNHH Công Nghệ Biển Xanh
    $pdo->prepare('INSERT INTO companies(name,code,tax_code,email,phone,address,timezone,currency,status) VALUES(?,?,?,?,?,?,?,?,?)')
        ->execute(['Công ty TNHH Công Nghệ Biển Xanh', 'BIENXANH', '0312345678', 'contact@bienxanh.vn', '02838221100', '123 Nguyễn Huệ, Quận 1, TP.HCM', 'Asia/Ho_Chi_Minh', 'VND', 'active']);
    $compA = (int)$pdo->lastInsertId();

    $pdo->prepare('INSERT INTO company_subscriptions(company_id,plan_code,plan_name,max_branches,max_employees,price_monthly,status,starts_at,ends_at,notes) VALUES(?,?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, 'enterprise', 'Enterprise Pro', 20, 500, 4900000, 'active', date('Y-01-01'), date('Y-12-31'), 'Gói doanh nghiệp đầy đủ tính năng']);

    // Branches for Company A
    $pdo->prepare('INSERT INTO branches(company_id,name,code,address,phone,timezone,latitude,longitude,gps_radius_m,status) VALUES(?,?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, 'Trụ sở Quận 1 - TP.HCM', 'HCM-Q1', '123 Nguyễn Huệ, Quận 1, TP.HCM', '02838221101', 'Asia/Ho_Chi_Minh', 10.7768890, 106.7008060, 50, 'active']);
    $branchA1 = (int)$pdo->lastInsertId();

    $pdo->prepare('INSERT INTO branches(company_id,name,code,address,phone,timezone,latitude,longitude,gps_radius_m,status) VALUES(?,?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, 'Chi nhánh Cầu Giấy - Hà Nội', 'HN-CG', '68 Duy Tân, Cầu Giấy, Hà Nội', '02437951102', 'Asia/Ho_Chi_Minh', 21.0306530, 105.7829440, 50, 'active']);
    $branchA2 = (int)$pdo->lastInsertId();

    foreach ([$branchA1, $branchA2] as $bid) {
        $pdo->prepare('INSERT INTO branch_settings(company_id,branch_id,allow_manual_checkin,allow_photo_checkin,allow_gps_checkin,allow_unscheduled_checkin,max_gps_accuracy_m,require_checkout_photo) VALUES(?,?,1,1,1,1,150,1)')
            ->execute([$compA, $bid]);
    }

    $pdo->prepare('INSERT INTO work_locations(company_id,branch_id,name,address,latitude,longitude,radius_m,is_primary,status) VALUES(?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, $branchA1, 'Cổng chính Tòa nhà Nguyễn Huệ', '123 Nguyễn Huệ, Q1, TP.HCM', 10.7768890, 106.7008060, 50, 1, 'active']);
    $pdo->prepare('INSERT INTO work_locations(company_id,branch_id,name,address,latitude,longitude,radius_m,is_primary,status) VALUES(?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, $branchA2, 'Tòa nhà Duy Tân HN', '68 Duy Tân, Cầu Giấy, Hà Nội', 21.0306530, 105.7829440, 50, 1, 'active']);

    // Departments & Positions
    $pdo->prepare('INSERT INTO departments(company_id,branch_id,name,code,status) VALUES(?,?,?,?,?)')
        ->execute([$compA, $branchA1, 'Kỹ thuật phần mềm', 'ENG', 'active']);
    $deptEng = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO departments(company_id,branch_id,name,code,status) VALUES(?,?,?,?,?)')
        ->execute([$compA, $branchA1, 'Nhân sự & Hành chính', 'HR', 'active']);
    $deptHr = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO departments(company_id,branch_id,name,code,status) VALUES(?,?,?,?,?)')
        ->execute([$compA, $branchA2, 'Kinh doanh miền Bắc', 'SALES', 'active']);
    $deptSales = (int)$pdo->lastInsertId();

    $pdo->prepare('INSERT INTO positions(company_id,name,code,level_order) VALUES(?,?,?,?)')->execute([$compA, 'Giám đốc vận hành', 'COO', 1]);
    $posDir = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO positions(company_id,name,code,level_order) VALUES(?,?,?,?)')->execute([$compA, 'Trưởng nhóm Nhân sự', 'HR-LEAD', 2]);
    $posHrLead = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO positions(company_id,name,code,level_order) VALUES(?,?,?,?)')->execute([$compA, 'Kỹ sư Phần mềm', 'SWE', 3]);
    $posSwe = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO positions(company_id,name,code,level_order) VALUES(?,?,?,?)')->execute([$compA, 'Chuyên viên Kinh doanh', 'SALE', 3]);
    $posSale = (int)$pdo->lastInsertId();

    // Users & Employees for Company A
    // 1) Company Admin
    $pdo->prepare('INSERT INTO users(company_id,name,email,password_hash,role,status) VALUES(?,?,?,?,?,?)')
        ->execute([$compA, 'Nguyễn Minh Quản Trị', 'admin@bienxanh.vn', $passHash, 'company_admin', 'active']);
    $adminAId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO user_roles(user_id,role_id,company_id,granted_by) VALUES(?,?,?,?)')
        ->execute([$adminAId, $roleIds['company_admin'], $compA, $superAdminId]);

    $pdo->prepare('INSERT INTO employees(company_id,user_id,branch_id,department_id,position_id,employee_code,full_name,phone,job_title,employment_type,hire_date,salary_mode,base_salary,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, $adminAId, $branchA1, $deptHr, $posDir, 'BX-001', 'Nguyễn Minh Quản Trị', '0901000001', 'Giám đốc vận hành', 'full_time', '2024-01-10', 'monthly', 35000000, 'active']);
    $empAdminA = (int)$pdo->lastInsertId();

    // 2) HR user (Employee + HR dual role + granted granular permissions!)
    $pdo->prepare('INSERT INTO users(company_id,name,email,password_hash,role,status) VALUES(?,?,?,?,?,?)')
        ->execute([$compA, 'Trần Thu Hà (HR)', 'hr@bienxanh.vn', $passHash, 'hr', 'active']);
    $hrAId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO user_roles(user_id,role_id,company_id,granted_by) VALUES(?,?,?,?)')
        ->execute([$hrAId, $roleIds['employee'], $compA, $adminAId]);
    $pdo->prepare('INSERT INTO user_roles(user_id,role_id,company_id,granted_by) VALUES(?,?,?,?)')
        ->execute([$hrAId, $roleIds['hr'], $compA, $adminAId]);

    $hrGrantedPerms = [
        'employees.view', 'employees.manage', 'shifts.manage', 'schedule_changes.review',
        'attendance.view_team', 'corrections.review', 'leaves.review', 'overtime.review',
        'payroll.view', 'reports.view'
    ];
    foreach ($hrGrantedPerms as $pCode) {
        $pdo->prepare('INSERT INTO user_permissions(company_id,user_id,permission_id,granted_by) VALUES(?,?,?,?)')
            ->execute([$compA, $hrAId, $permIds[$pCode], $adminAId]);
    }

    $pdo->prepare('INSERT INTO employees(company_id,user_id,branch_id,department_id,position_id,manager_id,employee_code,full_name,phone,job_title,employment_type,hire_date,salary_mode,base_salary,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, $hrAId, $branchA1, $deptHr, $posHrLead, $empAdminA, 'BX-002', 'Trần Thu Hà', '0901000002', 'Trưởng nhóm Nhân sự', 'full_time', '2024-03-01', 'monthly', 22000000, 'active']);
    $empHrA = (int)$pdo->lastInsertId();

    // 3) Employee 1 (Branch 1 - Monthly Fixed Adjusted)
    $pdo->prepare('INSERT INTO users(company_id,name,email,password_hash,role,status) VALUES(?,?,?,?,?,?)')
        ->execute([$compA, 'Lê Hoàng Nam', 'nv01@bienxanh.vn', $passHash, 'employee', 'active']);
    $emp1UserId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO user_roles(user_id,role_id,company_id,granted_by) VALUES(?,?,?,?)')
        ->execute([$emp1UserId, $roleIds['employee'], $compA, $adminAId]);

    $pdo->prepare('INSERT INTO employees(company_id,user_id,branch_id,department_id,position_id,manager_id,employee_code,full_name,phone,job_title,employment_type,hire_date,salary_mode,base_salary,daily_rate,hourly_rate,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, $emp1UserId, $branchA1, $deptEng, $posSwe, $empAdminA, 'BX-003', 'Lê Hoàng Nam', '0901000003', 'Kỹ sư Phần mềm', 'full_time', '2025-02-15', 'monthly', 18000000, 700000, 90000, 'active']);
    $emp1Id = (int)$pdo->lastInsertId();

    // 4) Employee 2 (Branch 2 - Attendance Based)
    $pdo->prepare('INSERT INTO users(company_id,name,email,password_hash,role,status) VALUES(?,?,?,?,?,?)')
        ->execute([$compA, 'Phạm Lan Anh', 'nv02@bienxanh.vn', $passHash, 'employee', 'active']);
    $emp2UserId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO user_roles(user_id,role_id,company_id,granted_by) VALUES(?,?,?,?)')
        ->execute([$emp2UserId, $roleIds['employee'], $compA, $adminAId]);

    $pdo->prepare('INSERT INTO employees(company_id,user_id,branch_id,department_id,position_id,manager_id,employee_code,full_name,phone,job_title,employment_type,hire_date,salary_mode,base_salary,daily_rate,hourly_rate,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, $emp2UserId, $branchA2, $deptSales, $posSale, $empAdminA, 'BX-004', 'Phạm Lan Anh', '0901000004', 'Chuyên viên Kinh doanh', 'full_time', '2025-05-01', 'daily', 0, 650000, 81250, 'active']);
    $emp2Id = (int)$pdo->lastInsertId();

    // Employee branches & employment history
    foreach ([[$empAdminA, $branchA1, '2024-01-10'], [$empHrA, $branchA1, '2024-03-01'], [$emp1Id, $branchA1, '2025-02-15'], [$emp2Id, $branchA2, '2025-05-01']] as [$eid, $bid, $hd]) {
        $pdo->prepare('INSERT INTO employee_branches(company_id,employee_id,branch_id,effective_from,changed_by,note) VALUES(?,?,?,?,?,?)')
            ->execute([$compA, $eid, $bid, $hd, $adminAId, 'Phân công cơ sở ban đầu']);
        $pdo->prepare('INSERT INTO employee_employment_histories(company_id,employee_id,event_type,old_value,new_value,note,effective_at,created_by) VALUES(?,?,?,?,?,?,?,?)')
            ->execute([$compA, $eid, 'hire', null, json_encode(['branch_id' => $bid, 'status' => 'active'], JSON_UNESCAPED_UNICODE), 'Tiếp nhận nhân sự mới', $hd, $adminAId]);
    }

    // Shifts
    $pdo->prepare('INSERT INTO shifts(company_id,branch_id,name,code,start_time,end_time,break_minutes,late_grace_minutes,early_leave_grace_minutes,crosses_midnight,status) VALUES(?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, null, 'Ca Hành chính', 'HC', '08:00:00', '17:00:00', 60, 15, 10, 0, 'active']);
    $shiftHC = (int)$pdo->lastInsertId();

    $pdo->prepare('INSERT INTO shifts(company_id,branch_id,name,code,start_time,end_time,break_minutes,late_grace_minutes,early_leave_grace_minutes,crosses_midnight,status) VALUES(?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, $branchA1, 'Ca Chiều tối', 'CA-CHIEU', '14:00:00', '22:00:00', 30, 10, 10, 0, 'active']);
    $shiftPM = (int)$pdo->lastInsertId();

    $pdo->prepare('INSERT INTO shifts(company_id,branch_id,name,code,start_time,end_time,break_minutes,late_grace_minutes,early_leave_grace_minutes,crosses_midnight,status) VALUES(?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, $branchA1, 'Ca Đêm (qua ngày)', 'CA-DEM', '22:00:00', '06:00:00', 30, 10, 10, 1, 'active']);
    $shiftNight = (int)$pdo->lastInsertId();

    // Generate schedules for current month (up to today + 7 days)
    $today = new DateTimeImmutable('today');
    $monthStart = new DateTimeImmutable(date('Y-m-01'));
    $endSchedule = $today->modify('+7 days');
    $empBranchMap = [$empAdminA => $branchA1, $empHrA => $branchA1, $emp1Id => $branchA1, $emp2Id => $branchA2];

    for ($d = $monthStart; $d <= $endSchedule; $d = $d->modify('+1 day')) {
        $dow = (int)$d->format('N'); // 1..7
        if ($dow >= 6) continue; // Mon-Fri
        $dateStr = $d->format('Y-m-d');
        foreach ($empBranchMap as $eid => $bid) {
            $pdo->prepare('INSERT IGNORE INTO work_schedules(company_id,branch_id,employee_id,shift_id,work_date,scheduled_start,scheduled_end,status,source,created_by) VALUES(?,?,?,?,?,?,?,?,?,?)')
                ->execute([$compA, $bid, $eid, $shiftHC, $dateStr, "{$dateStr} 08:00:00", "{$dateStr} 17:00:00", 'scheduled', 'recurring', $hrAId]);
        }
    }

    // Sample attendances for past days of this month for emp1 & empHrA & emp2
    $schedRows = $pdo->prepare('SELECT id, employee_id, branch_id, work_date, scheduled_start, scheduled_end FROM work_schedules WHERE company_id=? AND work_date < ? ORDER BY work_date ASC');
    $schedRows->execute([$compA, $today->format('Y-m-d')]);
    $lastEmp1AttId = null;
    foreach ($schedRows->fetchAll() as $idx => $ws) {
        $isLate = ((int)$ws['employee_id'] === $emp1Id && ($idx % 5 === 0));
        $ci = $isLate ? ($ws['work_date'] . ' 08:28:00') : ($ws['work_date'] . ' 07:56:00');
        $co = $ws['work_date'] . ' 17:05:00';
        $lateMin = $isLate ? 28 : 0;
        $status = $isLate ? 'late' : 'present';
        $pdo->prepare('INSERT INTO attendances(company_id,branch_id,employee_id,work_schedule_id,work_date,check_in_at,check_out_at,check_in_method,check_out_method,worked_minutes,late_minutes,early_leave_minutes,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$compA, $ws['branch_id'], $ws['employee_id'], $ws['id'], $ws['work_date'], $ci, $co, 'manual', 'manual', 480 - $lateMin, $lateMin, 0, $status]);
        $attId = (int)$pdo->lastInsertId();
        if ((int)$ws['employee_id'] === $emp1Id) $lastEmp1AttId = $attId;

        $pdo->prepare('INSERT INTO attendance_events(company_id,branch_id,attendance_id,employee_id,event_type,occurred_at,method,ip_address,device_info) VALUES(?,?,?,?,?,?,?,?,?)')
            ->execute([$compA, $ws['branch_id'], $attId, $ws['employee_id'], 'check_in', $ci, 'manual', '127.0.0.1', 'Seeded Demo']);
        $pdo->prepare('INSERT INTO attendance_events(company_id,branch_id,attendance_id,employee_id,event_type,occurred_at,method,ip_address,device_info) VALUES(?,?,?,?,?,?,?,?,?)')
            ->execute([$compA, $ws['branch_id'], $attId, $ws['employee_id'], 'check_out', $co, 'manual', '127.0.0.1', 'Seeded Demo']);
    }

    // Pending correction request from emp1
    if ($lastEmp1AttId) {
        $attRow = $pdo->query("SELECT work_date, check_in_at FROM attendances WHERE id={$lastEmp1AttId}")->fetch();
        $pdo->prepare('INSERT INTO attendance_correction_requests(company_id,attendance_id,employee_id,requested_by,field_name,old_check_in_at,requested_check_in_at,reason,status) VALUES(?,?,?,?,?,?,?,?,?)')
            ->execute([$compA, $lastEmp1AttId, $emp1Id, $emp1UserId, 'check_in_at', $attRow['check_in_at'], $attRow['work_date'] . ' 08:00:00', 'Quên bấm check-in lúc đến công ty, đã vào họp đầu giờ với team.', 'pending']);
    }

    // Leave types & balances
    $pdo->prepare('INSERT INTO leave_types(company_id,code,name,is_paid,default_days_per_year) VALUES(?,?,?,?,?)')->execute([$compA, 'ANNUAL', 'Nghỉ phép năm', 1, 12]);
    $ltAnnual = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO leave_types(company_id,code,name,is_paid,default_days_per_year) VALUES(?,?,?,?,?)')->execute([$compA, 'SICK', 'Nghỉ ốm (hưởng lương)', 1, 5]);
    $ltSick = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO leave_types(company_id,code,name,is_paid,default_days_per_year) VALUES(?,?,?,?,?)')->execute([$compA, 'UNPAID', 'Nghỉ không lương', 0, 30]);
    $ltUnpaid = (int)$pdo->lastInsertId();

    $year = (int)date('Y');
    foreach ([$empAdminA, $empHrA, $emp1Id, $emp2Id] as $eid) {
        foreach ([[$ltAnnual, 12], [$ltSick, 5], [$ltUnpaid, 30]] as [$ltId, $days]) {
            $pdo->prepare('INSERT INTO leave_balances(company_id,employee_id,leave_type_id,balance_year,entitled_days,used_days) VALUES(?,?,?,?,?,0)')
                ->execute([$compA, $eid, $ltId, $year, $days]);
        }
    }

    // Sample pending leave request & OT request
    $nextWeek = $today->modify('+3 days')->format('Y-m-d');
    $pdo->prepare('INSERT INTO leave_requests(company_id,branch_id,employee_id,leave_type_id,requested_by,start_at,end_at,total_days,is_partial_day,reason,status) VALUES(?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, $branchA1, $emp1Id, $ltAnnual, $emp1UserId, "{$nextWeek} 08:00:00", "{$nextWeek} 17:00:00", 1.0, 0, 'Giải quyết việc gia đình', 'pending']);

    $yesterday = $today->modify('-1 day')->format('Y-m-d');
    $pdo->prepare('INSERT INTO overtime_requests(company_id,branch_id,employee_id,requested_by,work_date,start_at,end_at,requested_minutes,reason,status) VALUES(?,?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, $branchA1, $emp1Id, $emp1UserId, $yesterday, "{$yesterday} 17:30:00", "{$yesterday} 19:30:00", 120, 'Triển khai bản vá hệ thống cuối ngày', 'pending']);

    // Holiday
    $pdo->prepare('INSERT INTO holidays(company_id,branch_id,name,holiday_date,is_paid,overtime_multiplier) VALUES(?,?,?,?,?,?)')
        ->execute([$compA, null, 'Tết Dương lịch', date('Y-01-01'), 1, 3.0]);

    // Branch Payroll Policies (Branch 1 = monthly_fixed_adjusted, Branch 2 = attendance_based)
    $pdo->prepare('INSERT INTO branch_payroll_policies(company_id,branch_id,name,base_calculation_model,default_fixed_salary,standard_workdays,standard_hours_per_day,overtime_multiplier,late_penalty_mode,late_penalty_amount,early_leave_penalty_mode,early_leave_penalty_amount,absence_deduction_mode,rounding_rule,effective_from,is_active,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, $branchA1, 'Chính sách lương cố định điều chỉnh - Trụ sở HCM', 'monthly_fixed_adjusted', 15000000, 22, 8, 1.5, 'per_minute', 2000, 'per_minute', 2000, 'prorated_day', 'nearest_1000', date('Y-01-01'), 1, $adminAId]);

    $pdo->prepare('INSERT INTO branch_payroll_policies(company_id,branch_id,name,base_calculation_model,default_fixed_salary,standard_workdays,standard_hours_per_day,overtime_multiplier,late_penalty_mode,late_penalty_amount,early_leave_penalty_mode,early_leave_penalty_amount,absence_deduction_mode,rounding_rule,effective_from,is_active,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, $branchA2, 'Chính sách lương theo ngày công - Chi nhánh HN', 'attendance_based', 600000, 22, 8, 1.5, 'fixed', 50000, 'none', 0, 'none', 'nearest_1000', date('Y-01-01'), 1, $adminAId]);

    // Bonus / Penalty sample for current month
    $curM = (int)date('n');
    $curY = (int)date('Y');
    $pdo->prepare('INSERT INTO bonuses(company_id,branch_id,employee_id,payroll_month,payroll_year,title,amount,status,note,created_by,approved_by) VALUES(?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$compA, $branchA1, $emp1Id, $curM, $curY, 'Phụ cấp ăn trưa & gửi xe', 1000000, 'approved', 'Phụ cấp hàng tháng', $hrAId, $adminAId]);

    // Notifications
    $pdo->prepare('INSERT INTO notifications(company_id,user_id,category,title,message,link) VALUES(?,?,?,?,?,?)')
        ->execute([$compA, $hrAId, 'correction', 'Có yêu cầu chỉnh sửa công mới', 'Nhân viên Lê Hoàng Nam vừa gửi yêu cầu điều chỉnh giờ check-in.', '/corrections']);

    // 3. Company B (to demonstrate strict Tenant Isolation)
    $pdo->prepare('INSERT INTO companies(name,code,tax_code,email,phone,address,status) VALUES(?,?,?,?,?,?,?)')
        ->execute(['Công ty CP Thực Phẩm Sài Gòn', 'SAIGONFOOD', '0398765432', 'hr@saigonfood.vn', '02839998888', '45 Lê Lợi, TP.HCM', 'active']);
    $compB = (int)$pdo->lastInsertId();

    $pdo->prepare('INSERT INTO company_subscriptions(company_id,plan_code,plan_name,max_branches,max_employees,price_monthly,status,starts_at) VALUES(?,?,?,?,?,?,?,?)')
        ->execute([$compB, 'starter', 'Starter', 3, 50, 1500000, 'active', date('Y-01-01')]);

    $pdo->prepare('INSERT INTO branches(company_id,name,code,address,latitude,longitude,gps_radius_m,status) VALUES(?,?,?,?,?,?,?,?)')
        ->execute([$compB, 'Nhà máy Bình Tân', 'SGF-BT', '100 Tân Tạo, Bình Tân, TP.HCM', 10.7450000, 106.5900000, 50, 'active']);
    $branchB1 = (int)$pdo->lastInsertId();

    $pdo->prepare('INSERT INTO branch_settings(company_id,branch_id) VALUES(?,?)')->execute([$compB, $branchB1]);

    $pdo->prepare('INSERT INTO users(company_id,name,email,password_hash,role,status) VALUES(?,?,?,?,?,?)')
        ->execute([$compB, 'Võ Văn Bình (Admin SGF)', 'admin@saigonfood.vn', $passHash, 'company_admin', 'active']);
    $adminBId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO user_roles(user_id,role_id,company_id,granted_by) VALUES(?,?,?,?)')
        ->execute([$adminBId, $roleIds['company_admin'], $compB, $superAdminId]);

    $pdo->prepare('INSERT INTO employees(company_id,user_id,branch_id,employee_code,full_name,job_title,hire_date,salary_mode,base_salary,status) VALUES(?,?,?,?,?,?,?,?,?,?)')
        ->execute([$compB, $adminBId, $branchB1, 'SGF-001', 'Võ Văn Bình', 'Giám đốc nhà máy', '2024-06-01', 'monthly', 28000000, 'active']);

    $pdo->commit();
    echo "Seed demo thành công!\n";
    echo "Tài khoản mẫu:\n";
    echo "- Super Admin:   superadmin@smartattendance.vn / Admin@12345678\n";
    echo "- Company Admin: admin@bienxanh.vn / Password@123\n";
    echo "- HR + Employee: hr@bienxanh.vn / Password@123\n";
    echo "- Employee (HCM): nv01@bienxanh.vn / Password@123\n";
    echo "- Employee (HN):  nv02@bienxanh.vn / Password@123\n";
    echo "- Tenant B Admin: admin@saigonfood.vn / Password@123\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Seed lỗi: ' . $e->getMessage() . "\n");
    exit(1);
}
