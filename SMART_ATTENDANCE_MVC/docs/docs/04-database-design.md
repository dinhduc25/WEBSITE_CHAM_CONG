# 04 – Proposed Database Design

This is a logical schema inventory. Exact column types, indexes, foreign keys, migrations, and seed data are part of implementation.

## Platform and tenant
- `companies`: tenant master data, status, timezone, subscription reference.
- `company_subscriptions`: plan, limits, status, start/end dates.
- `branches`: company, name, address, latitude, longitude, geofence radius, status.
- `branch_settings`: branch-specific configuration.

## Identity and authorization
- `users`: login identity, password hash, account status, company scope.
- `employees`: employee profile linked to user, employee code, department, position, branch, hire date, employment status.
- `roles`: role definitions.
- `permissions`: permission definitions.
- `user_roles`: role assignments; supports employee + HR roles on one user.
- `role_permissions`: permission mapping.

## Organization and history
- `departments`
- `positions`
- `employee_histories`: employment, position, department, salary, and status changes.
- `employee_branches`: branch assignment history.

## Work schedules
- `shifts`: shift definition, start/end, break, grace period.
- `work_schedules`: employee/branch/date or recurring schedule.
- `schedule_change_requests`: original schedule snapshot, proposed schedule, reason, status, reviewer.

## Attendance
- `attendance`: daily/shift attendance summary, employee, schedule, check-in/out references and computed status.
- `attendance_events`: immutable raw check-in/check-out events, server timestamp, method, photo path, coordinates, accuracy, request metadata.
- `attendance_correction_requests`: proposed corrections, reason, status, reviewer.
- `attendance_adjustments`: approved adjustments, original reference, corrected value, approval metadata.
- `work_locations`: branch/worksite coordinates and geofence configuration.
- `location_logs`: optional location evidence records with strict access and retention.

## Leave and overtime
- `leave_types`
- `leave_balances`
- `leave_requests`
- `holidays`
- `overtime_requests`

## Payroll
- `branch_payroll_policies`: branch policy and effective dates.
- `payroll`: employee, period, status, policy snapshot, totals.
- `payroll_details`: line items for base pay, attendance, overtime, bonus, penalty, deductions.
- `bonuses`
- `penalties`
- `payroll_adjustments`: controlled post-lock adjustments.

## Platform operations
- `notifications`
- `audit_logs`
- `system_settings`

## Relationship overview
- Company 1:N Branches, Users, Employees, Departments, Positions.
- Branch 1:N Employees, Shifts/Work Schedules, Payroll Policies, Work Locations.
- Employee 1:N Work Schedules, Attendance summaries, Attendance events, correction requests, leave requests, overtime requests, payroll records.
- Payroll 1:N Payroll Details.
- User 1:N Audit Logs.
- User N:M Roles through `user_roles`; Role N:M Permissions through `role_permissions`.

## Data constraints to implement
- Unique `(company_id, employee_code)`.
- Unique tenant-scoped email policy, depending on whether the same email may join multiple companies.
- Foreign keys must prevent cross-company references.
- Index `(company_id, branch_id, work_date)` for schedules/attendance.
- Index `(company_id, employee_id, work_date)` for attendance.
- Index correction status and creation date for review queues.
- Use DECIMAL for money; avoid floating point for payroll.
- Use DATETIME/TIMESTAMP consistently and store timezone policy explicitly.
