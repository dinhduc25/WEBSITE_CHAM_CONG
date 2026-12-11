-- ============================================================================
-- SMART ATTENDANCE MVC - COMPLETE MULTI-TENANT DATABASE SCHEMA (MySQL 8.0+)
-- Architecture: Multi-tenant SaaS HRM, Scheduling, Attendance & Payroll
-- Tenant Isolation: company_id + composite foreign keys preventing cross-tenant refs
-- ============================================================================

CREATE DATABASE IF NOT EXISTS smart_attendance
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE smart_attendance;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS
  payroll_adjustments,
  payroll_line_items,
  payroll_details,
  payrolls,
  penalties,
  bonuses,
  branch_payroll_policies,
  overtime_requests,
  holidays,
  leave_requests,
  leave_balances,
  leave_types,
  attendance_adjustments,
  attendance_correction_requests,
  location_logs,
  attendance_events,
  attendances,
  schedule_change_requests,
  work_schedules,
  employee_shifts,
  shifts,
  employee_employment_histories,
  employee_branches,
  employees,
  positions,
  departments,
  user_branch_scopes,
  user_permissions,
  role_permissions,
  user_roles,
  permissions,
  roles,
  password_resets,
  work_locations,
  branch_settings,
  branches,
  company_subscriptions,
  audit_logs,
  notifications,
  system_settings,
  users,
  companies;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. PLATFORM & TENANT MASTER TABLES
-- ----------------------------------------------------------------------------

CREATE TABLE companies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  code VARCHAR(30) NOT NULL,
  tax_code VARCHAR(50) NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(30) NULL,
  address VARCHAR(255) NULL,
  timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Ho_Chi_Minh',
  currency VARCHAR(10) NOT NULL DEFAULT 'VND',
  status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_companies_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE company_subscriptions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  plan_code VARCHAR(50) NOT NULL DEFAULT 'standard',
  plan_name VARCHAR(120) NOT NULL DEFAULT 'Standard SaaS',
  max_branches INT UNSIGNED NOT NULL DEFAULT 10,
  max_employees INT UNSIGNED NOT NULL DEFAULT 100,
  price_monthly DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  status ENUM('trial','active','past_due','suspended','cancelled') NOT NULL DEFAULT 'active',
  starts_at DATE NOT NULL,
  ends_at DATE NULL,
  notes VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_sub_company_status (company_id, status),
  CONSTRAINT fk_sub_company FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE branches (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(190) NOT NULL,
  code VARCHAR(30) NOT NULL,
  address VARCHAR(255) NULL,
  phone VARCHAR(30) NULL,
  timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Ho_Chi_Minh',
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  gps_radius_m INT UNSIGNED NOT NULL DEFAULT 50,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_branches_company_id (company_id, id),
  UNIQUE KEY uq_branches_company_code (company_id, code),
  CONSTRAINT fk_branches_company FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NULL,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('super_admin','company_admin','hr','employee') NOT NULL DEFAULT 'employee',
  branch_scope_mode ENUM('all','selected') NOT NULL DEFAULT 'all',
  status ENUM('active','inactive','locked') NOT NULL DEFAULT 'active',
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_company_id (company_id, id),
  KEY idx_users_company_role (company_id, role, status),
  CONSTRAINT fk_users_company FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE branch_settings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  allow_manual_checkin TINYINT(1) NOT NULL DEFAULT 1,
  allow_photo_checkin TINYINT(1) NOT NULL DEFAULT 1,
  allow_gps_checkin TINYINT(1) NOT NULL DEFAULT 1,
  allow_unscheduled_checkin TINYINT(1) NOT NULL DEFAULT 1,
  max_gps_accuracy_m INT UNSIGNED NOT NULL DEFAULT 150,
  require_checkout_photo TINYINT(1) NOT NULL DEFAULT 1,
  auto_absent_after_hours SMALLINT UNSIGNED NOT NULL DEFAULT 4,
  updated_by BIGINT UNSIGNED NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_bs_branch (company_id, branch_id),
  CONSTRAINT fk_bs_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_bs_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id),
  CONSTRAINT fk_bs_user FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE work_locations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  address VARCHAR(255) NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  radius_m INT UNSIGNED NOT NULL DEFAULT 50,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_wl_company_id (company_id, id),
  KEY idx_wl_branch (company_id, branch_id, status),
  CONSTRAINT fk_wl_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_wl_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. IDENTITY, PASSWORD RESET & RBAC (SUPPORTS EMPLOYEE + HR DUAL ROLES)
-- ----------------------------------------------------------------------------

CREATE TABLE password_resets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  email VARCHAR(190) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pr_token (token_hash),
  KEY idx_pr_email (email),
  CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE roles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL,
  name VARCHAR(100) NOT NULL,
  scope ENUM('platform','company') NOT NULL DEFAULT 'company',
  description VARCHAR(255) NULL,
  UNIQUE KEY uq_roles_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(80) NOT NULL,
  name VARCHAR(150) NOT NULL,
  module VARCHAR(60) NOT NULL,
  description VARCHAR(255) NULL,
  UNIQUE KEY uq_permissions_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_roles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  role_id BIGINT UNSIGNED NOT NULL,
  company_id BIGINT UNSIGNED NULL,
  granted_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_role (user_id, role_id),
  KEY idx_ur_company (company_id),
  CONSTRAINT fk_ur_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_ur_role FOREIGN KEY (role_id) REFERENCES roles(id),
  CONSTRAINT fk_ur_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_ur_granter FOREIGN KEY (granted_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE role_permissions (
  role_id BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id),
  CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES permissions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_permissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  granted_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_perm (user_id, permission_id),
  CONSTRAINT fk_up_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_up_user FOREIGN KEY (company_id, user_id) REFERENCES users(company_id, id),
  CONSTRAINT fk_up_perm FOREIGN KEY (permission_id) REFERENCES permissions(id),
  CONSTRAINT fk_up_granter FOREIGN KEY (granted_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_branch_scopes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ubs_user_branch (user_id, branch_id),
  CONSTRAINT fk_ubs_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_ubs_user FOREIGN KEY (company_id, user_id) REFERENCES users(company_id, id),
  CONSTRAINT fk_ubs_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. ORGANIZATION & EMPLOYEE PROFILE / HISTORY
-- ----------------------------------------------------------------------------

CREATE TABLE departments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NULL,
  name VARCHAR(150) NOT NULL,
  code VARCHAR(30) NULL,
  description VARCHAR(255) NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_dept_company_id (company_id, id),
  UNIQUE KEY uq_dept_company_name (company_id, name),
  CONSTRAINT fk_dept_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_dept_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE positions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  code VARCHAR(30) NULL,
  level_order INT NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pos_company_id (company_id, id),
  UNIQUE KEY uq_pos_company_name (company_id, name),
  CONSTRAINT fk_pos_company FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE employees (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  department_id BIGINT UNSIGNED NULL,
  position_id BIGINT UNSIGNED NULL,
  manager_id BIGINT UNSIGNED NULL,
  employee_code VARCHAR(50) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NULL,
  personal_email VARCHAR(190) NULL,
  date_of_birth DATE NULL,
  gender ENUM('male','female','other') NULL,
  address VARCHAR(255) NULL,
  job_title VARCHAR(150) NULL,
  employment_type ENUM('full_time','part_time','contract','intern') NOT NULL DEFAULT 'full_time',
  hire_date DATE NULL,
  salary_mode ENUM('monthly','daily','hourly') NOT NULL DEFAULT 'monthly',
  base_salary DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  daily_rate DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  hourly_rate DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  bank_name VARCHAR(100) NULL,
  bank_account VARCHAR(60) NULL,
  status ENUM('active','on_leave','resigned') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_employees_company_id (company_id, id),
  UNIQUE KEY uq_employees_user (user_id),
  UNIQUE KEY uq_employees_code (company_id, employee_code),
  KEY idx_emp_company_branch (company_id, branch_id, status),
  CONSTRAINT fk_emp_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_emp_user FOREIGN KEY (company_id, user_id) REFERENCES users(company_id, id),
  CONSTRAINT fk_emp_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id),
  CONSTRAINT fk_emp_dept FOREIGN KEY (company_id, department_id) REFERENCES departments(company_id, id),
  CONSTRAINT fk_emp_pos FOREIGN KEY (company_id, position_id) REFERENCES positions(company_id, id),
  CONSTRAINT fk_emp_manager FOREIGN KEY (company_id, manager_id) REFERENCES employees(company_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE employee_branches (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  effective_from DATE NOT NULL,
  effective_to DATE NULL,
  changed_by BIGINT UNSIGNED NULL,
  note VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_eb_emp (company_id, employee_id, effective_from),
  CONSTRAINT fk_eb_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_eb_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id),
  CONSTRAINT fk_eb_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id),
  CONSTRAINT fk_eb_user FOREIGN KEY (changed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_eh_emp_date (company_id, employee_id, effective_at),
  CONSTRAINT fk_eh_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_eh_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id),
  CONSTRAINT fk_eh_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. SHIFTS & WORK SCHEDULES
-- ----------------------------------------------------------------------------

CREATE TABLE shifts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NULL,
  name VARCHAR(100) NOT NULL,
  code VARCHAR(30) NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  break_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  late_grace_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 15,
  early_leave_grace_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  crosses_midnight TINYINT(1) NOT NULL DEFAULT 0,
  applicable_days VARCHAR(30) NOT NULL DEFAULT '1,2,3,4,5,6',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_shifts_company_id (company_id, id),
  CONSTRAINT fk_shifts_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_shifts_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE employee_shifts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  shift_id BIGINT UNSIGNED NOT NULL,
  weekdays VARCHAR(30) NOT NULL DEFAULT '1,2,3,4,5',
  effective_from DATE NOT NULL,
  effective_to DATE NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_es_emp (company_id, employee_id, effective_from),
  CONSTRAINT fk_es_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_es_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id),
  CONSTRAINT fk_es_shift FOREIGN KEY (company_id, shift_id) REFERENCES shifts(company_id, id),
  CONSTRAINT fk_es_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE work_schedules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  shift_id BIGINT UNSIGNED NOT NULL,
  work_date DATE NOT NULL,
  scheduled_start DATETIME NOT NULL,
  scheduled_end DATETIME NOT NULL,
  status ENUM('scheduled','cancelled','completed') NOT NULL DEFAULT 'scheduled',
  source ENUM('manual','recurring','change_request') NOT NULL DEFAULT 'manual',
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ws_company_id (company_id, id),
  UNIQUE KEY uq_employee_schedule (company_id, employee_id, work_date, shift_id),
  KEY idx_ws_company_branch_date (company_id, branch_id, work_date),
  KEY idx_ws_company_emp_date (company_id, employee_id, work_date),
  CONSTRAINT fk_ws_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_ws_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id),
  CONSTRAINT fk_ws_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id),
  CONSTRAINT fk_ws_shift FOREIGN KEY (company_id, shift_id) REFERENCES shifts(company_id, id),
  CONSTRAINT fk_ws_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE schedule_change_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  work_schedule_id BIGINT UNSIGNED NULL,
  requested_by BIGINT UNSIGNED NOT NULL,
  request_type ENUM('change_shift','add_shift','cancel_shift') NOT NULL DEFAULT 'change_shift',
  target_work_date DATE NOT NULL,
  proposed_shift_id BIGINT UNSIGNED NULL,
  old_data JSON NULL,
  requested_data JSON NOT NULL,
  reason TEXT NOT NULL,
  status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  review_note TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_scr_status_created (company_id, status, created_at),
  CONSTRAINT fk_scr_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_scr_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id),
  CONSTRAINT fk_scr_schedule FOREIGN KEY (company_id, work_schedule_id) REFERENCES work_schedules(company_id, id),
  CONSTRAINT fk_scr_shift FOREIGN KEY (company_id, proposed_shift_id) REFERENCES shifts(company_id, id),
  CONSTRAINT fk_scr_requester FOREIGN KEY (requested_by) REFERENCES users(id),
  CONSTRAINT fk_scr_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. ATTENDANCE, RAW EVENTS, LOCATION LOGS & CORRECTIONS
-- ----------------------------------------------------------------------------

CREATE TABLE attendances (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  work_schedule_id BIGINT UNSIGNED NULL,
  schedule_slot_key BIGINT UNSIGNED GENERATED ALWAYS AS (COALESCE(work_schedule_id, 0)) STORED,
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
  worked_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  late_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  early_leave_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  overtime_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  is_adjusted TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('incomplete','present','late','early_leave','late_and_early','absent','on_leave','holiday','approved_adjustment') NOT NULL DEFAULT 'incomplete',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_att_company_id (company_id, id),
  UNIQUE KEY uq_attendance_emp_date_slot (company_id, employee_id, work_date, schedule_slot_key),
  KEY idx_att_company_branch_date (company_id, branch_id, work_date),
  KEY idx_att_company_emp_date (company_id, employee_id, work_date),
  CONSTRAINT fk_att_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_att_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id),
  CONSTRAINT fk_att_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id),
  CONSTRAINT fk_att_schedule FOREIGN KEY (company_id, work_schedule_id) REFERENCES work_schedules(company_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attendance_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  attendance_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  event_type ENUM('check_in','check_out') NOT NULL,
  occurred_at DATETIME NOT NULL,
  method ENUM('manual','photo','gps') NOT NULL,
  work_location_id BIGINT UNSIGNED NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  gps_accuracy_m DECIMAL(8,2) NULL,
  distance_m DECIMAL(10,2) NULL,
  photo_path VARCHAR(255) NULL,
  ip_address VARCHAR(45) NULL,
  device_info VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ae_company_id (company_id, id),
  KEY idx_ae_attendance (company_id, attendance_id),
  KEY idx_ae_emp_time (company_id, employee_id, occurred_at),
  CONSTRAINT fk_ae_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_ae_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id),
  CONSTRAINT fk_ae_attendance FOREIGN KEY (company_id, attendance_id) REFERENCES attendances(company_id, id),
  CONSTRAINT fk_ae_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id),
  CONSTRAINT fk_ae_location FOREIGN KEY (company_id, work_location_id) REFERENCES work_locations(company_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE location_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  attendance_event_id BIGINT UNSIGNED NULL,
  work_location_id BIGINT UNSIGNED NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  reported_accuracy_m DECIMAL(8,2) NULL,
  distance_m DECIMAL(10,2) NOT NULL,
  allowed_radius_m INT UNSIGNED NOT NULL,
  within_geofence TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ll_company_emp (company_id, employee_id, created_at),
  CONSTRAINT fk_ll_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_ll_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id),
  CONSTRAINT fk_ll_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id),
  CONSTRAINT fk_ll_event FOREIGN KEY (company_id, attendance_event_id) REFERENCES attendance_events(company_id, id),
  CONSTRAINT fk_ll_location FOREIGN KEY (company_id, work_location_id) REFERENCES work_locations(company_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attendance_correction_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  attendance_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  requested_by BIGINT UNSIGNED NOT NULL,
  field_name ENUM('check_in_at','check_out_at','both') NOT NULL,
  old_check_in_at DATETIME NULL,
  old_check_out_at DATETIME NULL,
  requested_check_in_at DATETIME NULL,
  requested_check_out_at DATETIME NULL,
  reason TEXT NOT NULL,
  status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  review_note TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_acr_company_id (company_id, id),
  KEY idx_acr_status_created (company_id, status, created_at),
  CONSTRAINT fk_acr_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_acr_attendance FOREIGN KEY (company_id, attendance_id) REFERENCES attendances(company_id, id),
  CONSTRAINT fk_acr_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id),
  CONSTRAINT fk_acr_requester FOREIGN KEY (requested_by) REFERENCES users(id),
  CONSTRAINT fk_acr_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attendance_adjustments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  attendance_id BIGINT UNSIGNED NOT NULL,
  correction_request_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  field_name ENUM('check_in_at','check_out_at','both') NOT NULL,
  previous_check_in_at DATETIME NULL,
  previous_check_out_at DATETIME NULL,
  adjusted_check_in_at DATETIME NULL,
  adjusted_check_out_at DATETIME NULL,
  approved_by BIGINT UNSIGNED NOT NULL,
  approved_at DATETIME NOT NULL,
  note TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_aa_attendance (company_id, attendance_id),
  CONSTRAINT fk_aa_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_aa_attendance FOREIGN KEY (company_id, attendance_id) REFERENCES attendances(company_id, id),
  CONSTRAINT fk_aa_request FOREIGN KEY (company_id, correction_request_id) REFERENCES attendance_correction_requests(company_id, id),
  CONSTRAINT fk_aa_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id),
  CONSTRAINT fk_aa_approver FOREIGN KEY (approved_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. LEAVE, OVERTIME & HOLIDAYS
-- ----------------------------------------------------------------------------

CREATE TABLE leave_types (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(120) NOT NULL,
  is_paid TINYINT(1) NOT NULL DEFAULT 1,
  default_days_per_year DECIMAL(5,2) NOT NULL DEFAULT 12.00,
  requires_approval TINYINT(1) NOT NULL DEFAULT 1,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_lt_company_id (company_id, id),
  UNIQUE KEY uq_lt_company_code (company_id, code),
  CONSTRAINT fk_lt_company FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE leave_balances (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  leave_type_id BIGINT UNSIGNED NOT NULL,
  balance_year SMALLINT UNSIGNED NOT NULL,
  entitled_days DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  used_days DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  remaining_days DECIMAL(6,2) GENERATED ALWAYS AS (entitled_days - used_days) STORED,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_lb_emp_type_year (company_id, employee_id, leave_type_id, balance_year),
  CONSTRAINT fk_lb_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_lb_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id),
  CONSTRAINT fk_lb_type FOREIGN KEY (company_id, leave_type_id) REFERENCES leave_types(company_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE leave_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  leave_type_id BIGINT UNSIGNED NOT NULL,
  requested_by BIGINT UNSIGNED NOT NULL,
  start_at DATETIME NOT NULL,
  end_at DATETIME NOT NULL,
  total_days DECIMAL(5,2) NOT NULL DEFAULT 1.00,
  is_partial_day TINYINT(1) NOT NULL DEFAULT 0,
  reason TEXT NULL,
  status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  review_note TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_leave_status_created (company_id, status, created_at),
  KEY idx_leave_emp (company_id, employee_id, start_at),
  CONSTRAINT fk_lr_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_lr_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id),
  CONSTRAINT fk_lr_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id),
  CONSTRAINT fk_lr_type FOREIGN KEY (company_id, leave_type_id) REFERENCES leave_types(company_id, id),
  CONSTRAINT fk_lr_requester FOREIGN KEY (requested_by) REFERENCES users(id),
  CONSTRAINT fk_lr_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE holidays (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NULL,
  name VARCHAR(150) NOT NULL,
  holiday_date DATE NOT NULL,
  is_paid TINYINT(1) NOT NULL DEFAULT 1,
  overtime_multiplier DECIMAL(5,2) NOT NULL DEFAULT 3.00,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_holiday_company_date (company_id, holiday_date),
  CONSTRAINT fk_holiday_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_holiday_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE overtime_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  requested_by BIGINT UNSIGNED NOT NULL,
  work_date DATE NOT NULL,
  start_at DATETIME NOT NULL,
  end_at DATETIME NOT NULL,
  requested_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  approved_minutes INT UNSIGNED NULL,
  actual_minutes INT UNSIGNED NULL,
  reason TEXT NULL,
  status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  review_note TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_ot_status_created (company_id, status, created_at),
  KEY idx_ot_emp_date (company_id, employee_id, work_date),
  CONSTRAINT fk_ot_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_ot_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id),
  CONSTRAINT fk_ot_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id),
  CONSTRAINT fk_ot_requester FOREIGN KEY (requested_by) REFERENCES users(id),
  CONSTRAINT fk_ot_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. PAYROLL POLICIES, BONUSES, PENALTIES, PAYROLL RUNS & ADJUSTMENTS
-- ----------------------------------------------------------------------------

CREATE TABLE branch_payroll_policies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  base_calculation_model ENUM('monthly_fixed_adjusted','attendance_based') NOT NULL DEFAULT 'monthly_fixed_adjusted',
  default_fixed_salary DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  standard_workdays DECIMAL(5,2) NOT NULL DEFAULT 26.00,
  standard_hours_per_day DECIMAL(5,2) NOT NULL DEFAULT 8.00,
  overtime_multiplier DECIMAL(5,2) NOT NULL DEFAULT 1.50,
  weekend_overtime_multiplier DECIMAL(5,2) NOT NULL DEFAULT 2.00,
  holiday_overtime_multiplier DECIMAL(5,2) NOT NULL DEFAULT 3.00,
  late_penalty_mode ENUM('none','per_minute','fixed') NOT NULL DEFAULT 'per_minute',
  late_penalty_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  early_leave_penalty_mode ENUM('none','per_minute','fixed') NOT NULL DEFAULT 'per_minute',
  early_leave_penalty_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  absence_deduction_mode ENUM('none','prorated_day','fixed') NOT NULL DEFAULT 'prorated_day',
  absence_deduction_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  rounding_rule ENUM('none','nearest_1','nearest_100','nearest_1000') NOT NULL DEFAULT 'nearest_1000',
  effective_from DATE NOT NULL,
  effective_to DATE NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_bpp_company_id (company_id, id),
  KEY idx_bpp_branch_effective (company_id, branch_id, is_active, effective_from),
  CONSTRAINT fk_bpp_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_bpp_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id),
  CONSTRAINT fk_bpp_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bonuses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  payroll_month TINYINT UNSIGNED NOT NULL,
  payroll_year SMALLINT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  status ENUM('pending','approved','cancelled') NOT NULL DEFAULT 'approved',
  note TEXT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  approved_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_bonuses_period (company_id, branch_id, payroll_year, payroll_month),
  CONSTRAINT fk_bonus_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_bonus_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id),
  CONSTRAINT fk_bonus_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id),
  CONSTRAINT fk_bonus_creator FOREIGN KEY (created_by) REFERENCES users(id),
  CONSTRAINT fk_bonus_approver FOREIGN KEY (approved_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE penalties (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  payroll_month TINYINT UNSIGNED NOT NULL,
  payroll_year SMALLINT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  status ENUM('pending','approved','cancelled') NOT NULL DEFAULT 'approved',
  note TEXT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  approved_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_penalties_period (company_id, branch_id, payroll_year, payroll_month),
  CONSTRAINT fk_pen_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_pen_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id),
  CONSTRAINT fk_pen_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id),
  CONSTRAINT fk_pen_creator FOREIGN KEY (created_by) REFERENCES users(id),
  CONSTRAINT fk_pen_approver FOREIGN KEY (approved_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payrolls (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  policy_id BIGINT UNSIGNED NULL,
  period_month TINYINT UNSIGNED NOT NULL,
  period_year SMALLINT UNSIGNED NOT NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  policy_snapshot JSON NOT NULL,
  total_employees INT UNSIGNED NOT NULL DEFAULT 0,
  total_gross DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  total_net DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  status ENUM('draft','reviewed','approved','locked','paid') NOT NULL DEFAULT 'draft',
  created_by BIGINT UNSIGNED NOT NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  approved_by BIGINT UNSIGNED NULL,
  approved_at DATETIME NULL,
  locked_by BIGINT UNSIGNED NULL,
  locked_at DATETIME NULL,
  paid_by BIGINT UNSIGNED NULL,
  paid_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_payrolls_company_id (company_id, id),
  UNIQUE KEY uq_payroll_period (company_id, branch_id, period_month, period_year),
  CONSTRAINT fk_payroll_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_payroll_branch FOREIGN KEY (company_id, branch_id) REFERENCES branches(company_id, id),
  CONSTRAINT fk_payroll_policy FOREIGN KEY (company_id, policy_id) REFERENCES branch_payroll_policies(company_id, id),
  CONSTRAINT fk_payroll_creator FOREIGN KEY (created_by) REFERENCES users(id),
  CONSTRAINT fk_payroll_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id),
  CONSTRAINT fk_payroll_approver FOREIGN KEY (approved_by) REFERENCES users(id),
  CONSTRAINT fk_payroll_locker FOREIGN KEY (locked_by) REFERENCES users(id),
  CONSTRAINT fk_payroll_payer FOREIGN KEY (paid_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payroll_details (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payroll_id BIGINT UNSIGNED NOT NULL,
  company_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  policy_snapshot JSON NOT NULL,
  input_snapshot JSON NOT NULL,
  base_calculation_model ENUM('monthly_fixed_adjusted','attendance_based') NOT NULL DEFAULT 'monthly_fixed_adjusted',
  base_salary_rate DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  scheduled_days DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  worked_days DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  paid_leave_days DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  holiday_days DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  unpaid_leave_days DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  absent_days DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  payable_days DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  worked_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  late_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  early_leave_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  overtime_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  base_pay_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  attendance_adjustment_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  overtime_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  bonus_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  penalty_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  gross_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  net_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  note TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pd_company_id (company_id, id),
  UNIQUE KEY uq_pd_payroll_employee (payroll_id, employee_id),
  KEY idx_pd_company_emp (company_id, employee_id),
  CONSTRAINT fk_pd_payroll FOREIGN KEY (company_id, payroll_id) REFERENCES payrolls(company_id, id),
  CONSTRAINT fk_pd_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_pd_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payroll_line_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payroll_detail_id BIGINT UNSIGNED NOT NULL,
  payroll_id BIGINT UNSIGNED NOT NULL,
  company_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  item_type ENUM('base_pay','attendance','overtime','bonus','penalty','deduction','adjustment') NOT NULL,
  description VARCHAR(255) NOT NULL,
  quantity DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  unit_rate DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  source_type VARCHAR(60) NULL,
  source_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pli_detail (payroll_detail_id),
  CONSTRAINT fk_pli_detail FOREIGN KEY (company_id, payroll_detail_id) REFERENCES payroll_details(company_id, id),
  CONSTRAINT fk_pli_payroll FOREIGN KEY (company_id, payroll_id) REFERENCES payrolls(company_id, id),
  CONSTRAINT fk_pli_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_pli_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payroll_adjustments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  payroll_id BIGINT UNSIGNED NOT NULL,
  payroll_detail_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  adjustment_type ENUM('addition','deduction') NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  reason TEXT NOT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved',
  created_by BIGINT UNSIGNED NOT NULL,
  approved_by BIGINT UNSIGNED NULL,
  approved_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pa_payroll (company_id, payroll_id),
  CONSTRAINT fk_pa_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_pa_payroll FOREIGN KEY (company_id, payroll_id) REFERENCES payrolls(company_id, id),
  CONSTRAINT fk_pa_detail FOREIGN KEY (company_id, payroll_detail_id) REFERENCES payroll_details(company_id, id),
  CONSTRAINT fk_pa_employee FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id),
  CONSTRAINT fk_pa_creator FOREIGN KEY (created_by) REFERENCES users(id),
  CONSTRAINT fk_pa_approver FOREIGN KEY (approved_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. NOTIFICATIONS, IMMUTABLE AUDIT LOGS & SYSTEM SETTINGS
-- ----------------------------------------------------------------------------

CREATE TABLE notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  category VARCHAR(60) NOT NULL DEFAULT 'system',
  title VARCHAR(190) NOT NULL,
  message TEXT NOT NULL,
  link VARCHAR(255) NULL,
  read_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notif_user_read (user_id, read_at, created_at),
  CONSTRAINT fk_notif_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_company_time (company_id, created_at),
  KEY idx_audit_entity (entity_type, entity_id),
  CONSTRAINT fk_audit_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_audit_user FOREIGN KEY (actor_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE system_settings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(100) NOT NULL,
  setting_value TEXT NULL,
  value_type ENUM('string','int','bool','json') NOT NULL DEFAULT 'string',
  description VARCHAR(255) NULL,
  updated_by BIGINT UNSIGNED NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ss_key (setting_key),
  CONSTRAINT fk_ss_user FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. DEFAULT ROLES, PERMISSIONS & SYSTEM SETTINGS SEED
-- ----------------------------------------------------------------------------

INSERT INTO roles (code, name, scope, description) VALUES
  ('super_admin', 'Platform Super Admin', 'platform', 'Quản trị toàn nền tảng và các công ty tenant'),
  ('company_admin', 'Company Admin', 'company', 'Quản trị toàn bộ dữ liệu và chính sách của công ty'),
  ('hr', 'Human Resources', 'company', 'Nhân viên được cấp thêm quyền quản lý nhân sự, lịch và chấm công'),
  ('employee', 'Employee', 'company', 'Nhân viên tự phục vụ chấm công, lịch làm việc, nghỉ phép và bảng lương');

INSERT INTO permissions (code, name, module, description) VALUES
  ('platform.companies.manage', 'Quản lý công ty tenant', 'platform', 'Tạo, kích hoạt, tạm ngưng công ty'),
  ('platform.subscriptions.manage', 'Quản lý gói dịch vụ', 'platform', 'Quản lý gói đăng ký của các công ty'),
  ('platform.users.manage', 'Quản lý tài khoản nền tảng', 'platform', 'Quản lý tài khoản trên toàn hệ thống'),
  ('platform.settings.manage', 'Cài đặt hệ thống', 'platform', 'Cấu hình thông số nền tảng'),
  ('platform.audit.view', 'Xem nhật ký nền tảng', 'platform', 'Xem audit log toàn nền tảng'),

  ('company.profile.manage', 'Quản lý thông tin công ty', 'company', 'Cập nhật hồ sơ công ty'),
  ('branches.manage', 'Quản lý cơ sở & GPS', 'company', 'Tạo, sửa cơ sở, tọa độ GPS và cài đặt chấm công'),
  ('departments.manage', 'Quản lý phòng ban & chức vụ', 'company', 'CRUD phòng ban và chức vụ'),
  ('roles.assign', 'Phân quyền HR & phạm vi cơ sở', 'company', 'Gán vai trò HR và quyền chi tiết cho nhân viên'),

  ('employees.view', 'Xem danh sách & hồ sơ nhân viên', 'hr', 'Xem hồ sơ nhân viên trong phạm vi cho phép'),
  ('employees.manage', 'Quản lý nhân viên & lịch sử công tác', 'hr', 'Thêm, sửa nhân viên, chuyển cơ sở, cập nhật lương'),

  ('shifts.manage', 'Quản lý ca & phân lịch làm việc', 'schedule', 'CRUD ca làm việc và phân lịch cho nhân viên'),
  ('schedule_changes.review', 'Duyệt yêu cầu đổi lịch', 'schedule', 'Phê duyệt/từ chối yêu cầu đổi ca của nhân viên'),

  ('attendance.view_team', 'Giám sát chấm công nhân sự', 'attendance', 'Xem bảng công và ảnh/GPS chấm công của nhân viên'),
  ('corrections.review', 'Duyệt yêu cầu chỉnh sửa công', 'attendance', 'Duyệt/từ chối yêu cầu sửa giờ check-in/out'),

  ('leaves.manage_types', 'Quản lý loại phép & ngày lễ', 'leave', 'Cấu hình loại phép, số dư phép và lịch nghỉ lễ'),
  ('leaves.review', 'Duyệt đơn nghỉ phép', 'leave', 'Phê duyệt/từ chối đơn nghỉ phép'),
  ('overtime.review', 'Duyệt đơn tăng ca', 'leave', 'Phê duyệt/từ chối và chốt phút tăng ca'),

  ('payroll.policies.manage', 'Cấu hình chính sách lương cơ sở', 'payroll', 'Thiết lập công thức tính lương theo từng cơ sở'),
  ('payroll.manage', 'Tính lương, thưởng/phạt & khóa kỳ lương', 'payroll', 'Tạo bảng lương, duyệt, khóa và thanh toán'),
  ('payroll.view', 'Xem bảng lương công ty', 'payroll', 'Xem bảng lương tổng hợp của công ty'),

  ('reports.view', 'Xem báo cáo & xuất dữ liệu', 'reports', 'Xem báo cáo chấm công, nghỉ phép, lương và xuất CSV'),
  ('audit.view', 'Xem nhật ký hệ thống công ty', 'audit', 'Xem audit log của công ty'),

  ('self.attendance', 'Tự chấm công (Manual/Photo/GPS)', 'self', 'Check-in / Check-out cá nhân'),
  ('self.schedule', 'Xem lịch & gửi yêu cầu đổi lịch', 'self', 'Xem lịch cá nhân và đề xuất đổi lịch'),
  ('self.corrections', 'Gửi yêu cầu chỉnh sửa giờ công', 'self', 'Yêu cầu chỉnh sửa giờ chấm công cá nhân'),
  ('self.leaves', 'Gửi đơn nghỉ phép & xem số dư phép', 'self', 'Đăng ký nghỉ phép cá nhân'),
  ('self.overtime', 'Gửi đơn tăng ca', 'self', 'Đăng ký làm thêm giờ cá nhân'),
  ('self.payslips', 'Xem phiếu lương cá nhân', 'self', 'Xem bảng công và phiếu lương của bản thân');

-- Map permissions to roles
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.code = 'super_admin' AND p.module = 'platform';

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.code = 'company_admin' AND p.module <> 'platform';

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.code = 'employee' AND p.module = 'self';

-- HR role baseline: keeps all 'self' permissions + basic HR view permissions (additional HR permissions are granted per user in user_permissions)
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.code = 'hr' AND p.code IN (
  'self.attendance', 'self.schedule', 'self.corrections', 'self.leaves', 'self.overtime', 'self.payslips',
  'employees.view', 'attendance.view_team'
);

INSERT INTO system_settings (setting_key, setting_value, value_type, description) VALUES
  ('default_gps_radius_m', '50', 'int', 'Bán kính GPS mặc định khi tạo cơ sở mới (mét)'),
  ('max_upload_size_mb', '5', 'int', 'Dung lượng tối đa ảnh chấm công (MB)'),
  ('retention_days_photos', '365', 'int', 'Số ngày lưu trữ ảnh chấm công mặc định'),
  ('allow_password_reset_link_preview', '1', 'bool', 'Hiển thị link đặt lại mật khẩu trong môi trường nội bộ/local'),
  ('platform_name', 'SMART ATTENDANCE', 'string', 'Tên hiển thị nền tảng');
