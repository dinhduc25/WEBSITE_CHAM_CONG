# 01 – Functional Scope

## A. Platform administration
- Create, activate, suspend, and manage tenant companies.
- View tenant subscription/service status.
- Manage platform-wide settings and audit events.
- Platform Super Admin must not be confused with Company Admin.

## B. Company and branch management
- A company can have multiple branches.
- Each branch has address, timezone, map coordinates, geofence radius, departments, and payroll policy.
- Employees are assigned to a company and a primary branch; branch transfer history is retained.
- Company data is scoped by `company_id`; branch-specific data is additionally scoped by `branch_id`.

## C. Employee and access management
- Create, edit, deactivate employee accounts.
- Maintain employee code, contact details, department, position, branch, employment status, hire date, and salary profile.
- Assign HR permissions to an employee account without removing employee self-service functionality.
- Record employment changes and salary changes as history.

## D. Shift and schedule management
- Define shifts with start/end times, break duration, grace period, and applicable days.
- Assign shifts to employees or teams.
- Support recurring and date-specific schedules.
- Employee can submit a schedule-change request.
- Authorized Admin/HR reviews and approves/rejects requests.
- Preserve old and new schedule values in audit history.

## E. Attendance
- Manual: employee presses Check-in and Check-out.
- Photo: camera capture required at both Check-in and Check-out.
- GPS: server validates submitted coordinates against the assigned branch/work location; allowed radius is 50 metres.
- Record server timestamp, method, event, device/request metadata as appropriate, photo path, GPS coordinates, and reported accuracy.
- Compare attendance against the approved schedule to classify on-time, late, early leave, absent, or incomplete.
- Prevent duplicate check-in and invalid check-out sequences.
- Do not trust client-submitted time as the authoritative attendance time.

## F. Attendance corrections
- Employee submits proposed corrected time and reason.
- Original attendance event remains immutable.
- Request has pending/approved/rejected status and reviewer metadata.
- Only authorized reviewer can approve.
- Requester cannot approve their own request.
- Approved correction creates an adjustment record and recalculates derived attendance summary; original evidence remains available.

## G. Leave and overtime
- Leave types, balances, requests, partial-day leave, approval workflow.
- Overtime request, approval, actual hours, and payroll treatment.
- Holiday calendar and branch/company applicability.

## H. Payroll
- Branch-level payroll policy.
- Support monthly fixed salary, attendance/day/hour-based calculation, overtime, bonuses, penalties.
- Select one base-pay calculation model per policy to prevent double-counting.
- Freeze policy snapshot and calculation inputs for each payroll period.
- Draft, reviewed, approved, locked, and paid statuses.
- Employee can view only their own payslips; Admin/authorized HR can view permitted company payroll data.

## I. Reporting and notifications
- Daily attendance, late/early, absence, overtime, leave, monthly timesheet, payroll reports.
- Export XLSX/PDF in a later implementation stage.
- Notifications for schedule changes, approval outcomes, and payroll publication.
- Audit logs for sensitive actions.
