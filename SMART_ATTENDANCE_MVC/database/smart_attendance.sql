CREATE DATABASE IF NOT EXISTS smart_attendance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_attendance;

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS payroll_details, payrolls, branch_payroll_policies, audit_logs, notifications,
 attendance_correction_requests, schedule_change_requests, attendance_events, attendances,
 employee_shifts, work_schedules, shifts, holidays, overtime_requests, leave_requests,
 employee_employment_histories, employee_branches, employees, positions, departments,
 work_locations, branches, users, companies;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE companies (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(190) NOT NULL,
 code VARCHAR(30) NOT NULL UNIQUE,
 status ENUM('active','suspended') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE branches (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(190) NOT NULL,
 code VARCHAR(30) NOT NULL,
 address VARCHAR(255) NULL,
 latitude DECIMAL(10,7) NULL,
 longitude DECIMAL(10,7) NULL,
 gps_radius_m INT UNSIGNED NOT NULL DEFAULT 50,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_branch_code(company_id,code),
 CONSTRAINT fk_branches_company FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB;

CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NULL,
 name VARCHAR(150) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('super_admin','company_admin','hr','employee') NOT NULL DEFAULT 'employee',
 status ENUM('active','inactive','locked') NOT NULL DEFAULT 'active',
 last_login_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_users_company FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB;

CREATE TABLE departments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_department(company_id,name),
 CONSTRAINT fk_departments_company FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB;

CREATE TABLE positions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL,
 CONSTRAINT fk_positions_company FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB;

CREATE TABLE employees (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NULL UNIQUE,
 branch_id BIGINT UNSIGNED NULL,
 department_id BIGINT UNSIGNED NULL,
 position_id BIGINT UNSIGNED NULL,
 manager_id BIGINT UNSIGNED NULL,
 employee_code VARCHAR(50) NOT NULL,
 full_name VARCHAR(150) NOT NULL,
 phone VARCHAR(30) NULL,
 job_title VARCHAR(150) NULL,
 employment_type ENUM('full_time','part_time','contract') NOT NULL DEFAULT 'full_time',
 hire_date DATE NULL,
 status ENUM('active','on_leave','resigned') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_employee_code(company_id,employee_code),
 KEY idx_employee_company(company_id),
 CONSTRAINT fk_employees_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_employees_user FOREIGN KEY(user_id) REFERENCES users(id),
 CONSTRAINT fk_employees_branch FOREIGN KEY(branch_id) REFERENCES branches(id),
 CONSTRAINT fk_employees_department FOREIGN KEY(department_id) REFERENCES departments(id),
 CONSTRAINT fk_employees_position FOREIGN KEY(position_id) REFERENCES positions(id),
 CONSTRAINT fk_employees_manager FOREIGN KEY(manager_id) REFERENCES employees(id)
) ENGINE=InnoDB;

CREATE TABLE employee_branches (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 employee_id BIGINT UNSIGNED NOT NULL,
 branch_id BIGINT UNSIGNED NOT NULL,
 effective_from DATE NOT NULL,
 effective_to DATE NULL,
 changed_by BIGINT UNSIGNED NULL,
 note VARCHAR(500) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_eb_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_eb_employee FOREIGN KEY(employee_id) REFERENCES employees(id),
 CONSTRAINT fk_eb_branch FOREIGN KEY(branch_id) REFERENCES branches(id),
 CONSTRAINT fk_eb_user FOREIGN KEY(changed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE employee_employment_histories (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 employee_id BIGINT UNSIGNED NOT NULL,
 event_type ENUM('hire','position','department','branch','salary','status','other') NOT NULL,
 old_value JSON NULL,
 new_value JSON NULL,
 note TEXT NULL,
 effective_at DATE NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_eh_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_eh_employee FOREIGN KEY(employee_id) REFERENCES employees(id),
 CONSTRAINT fk_eh_user FOREIGN KEY(created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE shifts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 branch_id BIGINT UNSIGNED NULL,
 name VARCHAR(100) NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 break_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 late_grace_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 early_leave_grace_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 crosses_midnight TINYINT(1) NOT NULL DEFAULT 0,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 CONSTRAINT fk_shifts_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_shifts_branch FOREIGN KEY(branch_id) REFERENCES branches(id)
) ENGINE=InnoDB;

CREATE TABLE work_schedules (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 employee_id BIGINT UNSIGNED NOT NULL,
 shift_id BIGINT UNSIGNED NOT NULL,
 work_date DATE NOT NULL,
 scheduled_start DATETIME NOT NULL,
 scheduled_end DATETIME NOT NULL,
 status ENUM('scheduled','cancelled') NOT NULL DEFAULT 'scheduled',
 created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_employee_schedule(employee_id,work_date,shift_id),
 KEY idx_schedule_company_date(company_id,work_date),
 CONSTRAINT fk_ws_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_ws_employee FOREIGN KEY(employee_id) REFERENCES employees(id),
 CONSTRAINT fk_ws_shift FOREIGN KEY(shift_id) REFERENCES shifts(id),
 CONSTRAINT fk_ws_user FOREIGN KEY(created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE employee_shifts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 employee_id BIGINT UNSIGNED NOT NULL,
 shift_id BIGINT UNSIGNED NOT NULL,
 effective_from DATE NOT NULL,
 effective_to DATE NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 CONSTRAINT fk_es_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_es_employee FOREIGN KEY(employee_id) REFERENCES employees(id),
 CONSTRAINT fk_es_shift FOREIGN KEY(shift_id) REFERENCES shifts(id),
 CONSTRAINT fk_es_user FOREIGN KEY(created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE schedule_change_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 employee_id BIGINT UNSIGNED NOT NULL,
 work_schedule_id BIGINT UNSIGNED NULL,
 requested_by BIGINT UNSIGNED NOT NULL,
 old_data JSON NULL,
 requested_data JSON NOT NULL,
 reason TEXT NOT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 reviewed_by BIGINT UNSIGNED NULL,
 reviewed_at DATETIME NULL,
 review_note TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_scr_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_scr_employee FOREIGN KEY(employee_id) REFERENCES employees(id),
 CONSTRAINT fk_scr_schedule FOREIGN KEY(work_schedule_id) REFERENCES work_schedules(id),
 CONSTRAINT fk_scr_requester FOREIGN KEY(requested_by) REFERENCES users(id),
 CONSTRAINT fk_scr_reviewer FOREIGN KEY(reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE work_locations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 branch_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL,
 latitude DECIMAL(10,7) NOT NULL,
 longitude DECIMAL(10,7) NOT NULL,
 radius_m INT UNSIGNED NOT NULL DEFAULT 50,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 CONSTRAINT fk_locations_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_locations_branch FOREIGN KEY(branch_id) REFERENCES branches(id)
) ENGINE=InnoDB;

CREATE TABLE attendances (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 employee_id BIGINT UNSIGNED NOT NULL,
 work_schedule_id BIGINT UNSIGNED NULL,
 work_date DATE NOT NULL,
 check_in_at DATETIME NULL,
 check_out_at DATETIME NULL,
 check_in_method ENUM('manual','photo','gps') NULL,
 check_out_method ENUM('manual','photo','gps') NULL,
 check_in_lat DECIMAL(10,7) NULL,
 check_in_lng DECIMAL(10,7) NULL,
 check_out_lat DECIMAL(10,7) NULL,
 check_out_lng DECIMAL(10,7) NULL,
 check_in_photo VARCHAR(255) NULL,
 check_out_photo VARCHAR(255) NULL,
 late_minutes INT UNSIGNED NOT NULL DEFAULT 0,
 early_leave_minutes INT UNSIGNED NOT NULL DEFAULT 0,
 status ENUM('incomplete','present','late','early_leave','late_and_early','absent','approved_adjustment') NOT NULL DEFAULT 'incomplete',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_attendance_employee_date_schedule(employee_id,work_date,work_schedule_id),
 KEY idx_attendance_company_date(company_id,work_date),
 CONSTRAINT fk_att_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_att_employee FOREIGN KEY(employee_id) REFERENCES employees(id),
 CONSTRAINT fk_att_schedule FOREIGN KEY(work_schedule_id) REFERENCES work_schedules(id)
) ENGINE=InnoDB;

CREATE TABLE attendance_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 attendance_id BIGINT UNSIGNED NOT NULL,
 employee_id BIGINT UNSIGNED NOT NULL,
 event_type ENUM('check_in','check_out') NOT NULL,
 occurred_at DATETIME NOT NULL,
 method ENUM('manual','photo','gps') NOT NULL,
 latitude DECIMAL(10,7) NULL,
 longitude DECIMAL(10,7) NULL,
 photo_path VARCHAR(255) NULL,
 device_info VARCHAR(500) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY idx_event_attendance(attendance_id),
 CONSTRAINT fk_ae_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_ae_attendance FOREIGN KEY(attendance_id) REFERENCES attendances(id),
 CONSTRAINT fk_ae_employee FOREIGN KEY(employee_id) REFERENCES employees(id)
) ENGINE=InnoDB;

CREATE TABLE attendance_correction_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 attendance_id BIGINT UNSIGNED NOT NULL,
 employee_id BIGINT UNSIGNED NOT NULL,
 requested_by BIGINT UNSIGNED NOT NULL,
 field_name ENUM('check_in_at','check_out_at') NOT NULL,
 old_value DATETIME NULL,
 requested_value DATETIME NOT NULL,
 reason TEXT NOT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 reviewed_by BIGINT UNSIGNED NULL,
 reviewed_at DATETIME NULL,
 review_note TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_acr_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_acr_attendance FOREIGN KEY(attendance_id) REFERENCES attendances(id),
 CONSTRAINT fk_acr_employee FOREIGN KEY(employee_id) REFERENCES employees(id),
 CONSTRAINT fk_acr_requester FOREIGN KEY(requested_by) REFERENCES users(id),
 CONSTRAINT fk_acr_reviewer FOREIGN KEY(reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE leave_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 employee_id BIGINT UNSIGNED NOT NULL,
 leave_type VARCHAR(80) NOT NULL,
 start_at DATETIME NOT NULL,
 end_at DATETIME NOT NULL,
 reason TEXT NULL,
 status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
 reviewed_by BIGINT UNSIGNED NULL,
 reviewed_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_leave_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_leave_employee FOREIGN KEY(employee_id) REFERENCES employees(id),
 CONSTRAINT fk_leave_reviewer FOREIGN KEY(reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE overtime_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 employee_id BIGINT UNSIGNED NOT NULL,
 work_date DATE NOT NULL,
 start_at DATETIME NOT NULL,
 end_at DATETIME NOT NULL,
 reason TEXT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 approved_minutes INT UNSIGNED NULL,
 reviewed_by BIGINT UNSIGNED NULL,
 reviewed_at DATETIME NULL,
 CONSTRAINT fk_ot_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_ot_employee FOREIGN KEY(employee_id) REFERENCES employees(id),
 CONSTRAINT fk_ot_reviewer FOREIGN KEY(reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE holidays (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL,
 holiday_date DATE NOT NULL,
 is_paid TINYINT(1) NOT NULL DEFAULT 1,
 CONSTRAINT fk_holiday_company FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB;

CREATE TABLE branch_payroll_policies (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 branch_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL,
 fixed_salary_mode ENUM('monthly','daily','hourly') NOT NULL DEFAULT 'monthly',
 fixed_salary_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
 standard_workdays DECIMAL(5,2) NOT NULL DEFAULT 26,
 standard_hours_per_day DECIMAL(5,2) NOT NULL DEFAULT 8,
 attendance_pay_mode ENUM('included_in_fixed','prorated_fixed','additional_daily') NOT NULL DEFAULT 'prorated_fixed',
 overtime_multiplier DECIMAL(5,2) NOT NULL DEFAULT 1.5,
 late_penalty_mode ENUM('none','per_minute','fixed') NOT NULL DEFAULT 'none',
 late_penalty_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
 early_leave_penalty_mode ENUM('none','per_minute','fixed') NOT NULL DEFAULT 'none',
 early_leave_penalty_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
 effective_from DATE NOT NULL,
 effective_to DATE NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_policy_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_policy_branch FOREIGN KEY(branch_id) REFERENCES branches(id),
 CONSTRAINT fk_policy_user FOREIGN KEY(created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE payrolls (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 branch_id BIGINT UNSIGNED NOT NULL,
 period_month TINYINT UNSIGNED NOT NULL,
 period_year SMALLINT UNSIGNED NOT NULL,
 status ENUM('draft','review','approved','paid') NOT NULL DEFAULT 'draft',
 created_by BIGINT UNSIGNED NOT NULL,
 approved_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_payroll_period(company_id,branch_id,period_month,period_year),
 CONSTRAINT fk_payroll_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_payroll_branch FOREIGN KEY(branch_id) REFERENCES branches(id),
 CONSTRAINT fk_payroll_creator FOREIGN KEY(created_by) REFERENCES users(id),
 CONSTRAINT fk_payroll_approver FOREIGN KEY(approved_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE payroll_details (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 payroll_id BIGINT UNSIGNED NOT NULL,
 company_id BIGINT UNSIGNED NOT NULL,
 employee_id BIGINT UNSIGNED NOT NULL,
 policy_snapshot JSON NOT NULL,
 fixed_salary DECIMAL(14,2) NOT NULL DEFAULT 0,
 attendance_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
 overtime_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
 bonus_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
 penalty_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
 payable_days DECIMAL(6,2) NOT NULL DEFAULT 0,
 overtime_minutes INT UNSIGNED NOT NULL DEFAULT 0,
 gross_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
 net_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
 note TEXT NULL,
 CONSTRAINT fk_pd_payroll FOREIGN KEY(payroll_id) REFERENCES payrolls(id),
 CONSTRAINT fk_pd_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_pd_employee FOREIGN KEY(employee_id) REFERENCES employees(id)
) ENGINE=InnoDB;

CREATE TABLE notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(190) NOT NULL,
 message TEXT NOT NULL,
 read_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_notifications_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_notifications_user FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NULL,
 actor_user_id BIGINT UNSIGNED NULL,
 action VARCHAR(80) NOT NULL,
 entity_type VARCHAR(100) NOT NULL,
 entity_id BIGINT UNSIGNED NULL,
 before_data JSON NULL,
 after_data JSON NULL,
 ip_address VARCHAR(45) NULL,
 user_agent VARCHAR(500) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY idx_audit_company_time(company_id,created_at),
 CONSTRAINT fk_audit_company FOREIGN KEY(company_id) REFERENCES companies(id),
 CONSTRAINT fk_audit_user FOREIGN KEY(actor_user_id) REFERENCES users(id)
) ENGINE=InnoDB;
