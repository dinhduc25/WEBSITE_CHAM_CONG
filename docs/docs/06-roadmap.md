# 06 – Staged Implementation Roadmap

## Phase 1 – Foundation
- Project bootstrap, Composer, environment configuration.
- MVC core: Router, Controller, Model, Database.
- Authentication, sessions, CSRF, validation.
- Tenant middleware and company isolation.
- Company, branch, users, roles, permissions.
- First Super Admin setup and seeders.
- Acceptance: users from tenant A cannot read or modify tenant B data.

## Phase 2 – HR and employee records
- Employee CRUD, departments, positions.
- HR role assignment as an additional role.
- Employee profile and employment history.
- Branch assignment history.
- Acceptance: HR user retains all employee self-service features.

## Phase 3 – Shifts and schedules
- Shift CRUD, recurring/date-specific schedules.
- Employee schedule view.
- Schedule-change request and approval.
- Audit history.
- Acceptance: approved schedule changes retain old and new values.

## Phase 4 – Attendance
- Manual, photo, GPS check-in/out.
- 50m geofence server validation.
- Attendance event ledger and daily summary.
- Late/early/absent/incomplete rules.
- Acceptance: invalid check-out and duplicate check-in are rejected; source events remain immutable.

## Phase 5 – Corrections and approvals
- Employee attendance correction requests.
- Admin/authorized HR review.
- Self-approval prevention.
- Audit logs and recalculation.
- Acceptance: every approved correction is traceable and original evidence remains.

## Phase 6 – Leave and overtime
- Leave types/balances/workflows.
- Overtime request and approval.
- Holidays.
- Acceptance: approved leave/overtime feeds timesheet and payroll correctly.

## Phase 7 – Payroll
- Branch-specific payroll policy.
- Monthly fixed adjusted and attendance-based base-pay models.
- Overtime, bonus, penalty.
- Payroll snapshots, review, lock, payslips.
- Acceptance: no duplicate base pay; locked periods remain stable.

## Phase 8 – Reports and production readiness
- Dashboards, reports, exports, notifications.
- Security review, tenant-isolation tests, upload tests.
- Backups, retention policy, monitoring, deployment.
- Acceptance: documented backup/restore and production security checklist complete.
