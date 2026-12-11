# 03 – Business Rules and Integrity

## Tenant isolation
- Each tenant-owned row carries `company_id`.
- Foreign keys and unique constraints should include tenant context where appropriate.
- Resolve tenant context from the authenticated account/session, never from an untrusted form field alone.
- Every service/repository query must apply tenant scope.
- Super Admin cross-tenant access must be explicit and audited.

## Attendance lifecycle
1. Employee must have an active account and applicable approved schedule or an allowed unscheduled-work policy.
2. Check-in is accepted only if no open attendance session exists for that employee/shift/date.
3. Check-out is accepted only when an open check-in exists.
4. Server timestamp is authoritative.
5. The selected method is stored independently for check-in and check-out.
6. Photo method requires an uploaded photo on each event.
7. GPS method requires coordinates and acceptable reported accuracy; server computes distance from the assigned work location.
8. GPS geofence default is 50 metres. Boundary and accuracy policy should be configurable by the company, while the confirmed initial setting is 50 metres.
9. Browser geolocation is not proof against spoofing. Use it as a location signal, not a guarantee of physical presence.
10. Camera photo is evidence capture, not automatic identity verification.

## Late and early rules
- Compare actual check-in with the approved scheduled start plus configured grace period.
- Compare actual check-out with scheduled end and configured early-leave tolerance.
- Support overnight shifts by storing full scheduled start/end datetimes, not only time-of-day.
- Handle approved leave, holidays, schedule changes, and approved attendance corrections before final monthly aggregation.
- Preserve both raw events and computed daily attendance summary.

## Correction workflow
- Employee submits a request with proposed value and reason.
- Request stores snapshot of original value and proposed value.
- Status: pending, approved, rejected, cancelled (where allowed).
- Reviewer identity, review timestamp, decision, and note are mandatory for approval/rejection.
- Requester cannot approve own request.
- Approval creates a separate adjustment record; do not delete or overwrite the raw event.
- Recalculation must be repeatable and traceable.

## Payroll policy
A branch policy should specify:
- base calculation model: `monthly_fixed_adjusted` OR `attendance_based`;
- fixed monthly salary or day/hour rate;
- standard monthly workdays or standard hours where applicable;
- overtime multipliers/rates;
- bonus and penalty treatment;
- rounding rules;
- effective dates.

Suggested formula:

`Net pay = Base pay (calculated by exactly one selected base model) + Overtime pay + Approved bonuses - Approved penalties`

For monthly fixed adjusted model, calculate the monthly base once and apply configured attendance deductions/additions. Do not add a full attendance-based base on top of the same fixed monthly base.

For attendance-based model, calculate base pay from eligible approved days/hours. Do not also add the monthly fixed base.

Payroll calculation must use a policy snapshot and immutable input snapshot for each payroll period. Locked payroll is not silently recalculated; corrections require a controlled adjustment or reopening workflow.

## Security and privacy
- PDO prepared statements for all SQL.
- CSRF tokens for state-changing forms.
- Password hashing with `password_hash()` and verification with `password_verify()`.
- Validate upload MIME using server-side file inspection; randomize filenames; enforce size limits; store outside public web root where possible.
- HTTPS for camera/geolocation in production.
- Restrict access to employee photos and payroll documents.
- Retention and deletion policy for personal data must be defined by the company and applicable law.
