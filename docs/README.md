# SMART ATTENDANCE – MVC Architecture Blueprint

**Version:** 1.0  
**Type:** Multi-tenant SaaS HRM / Attendance / Payroll  
**Architecture:** PHP MVC + OOP + MySQL  
**Status:** Architecture and functional specification (not executable source code)

## Product objective
A shared web platform used by multiple companies. Each company has isolated business data and can manage multiple branches, employees, schedules, attendance, leave, overtime, and payroll.

## Confirmed requirements
- Multiple companies use one website.
- Company Admin can configure a distinct payroll method for each branch.
- Payroll combines fixed salary, attendance-based pay, overtime, bonuses, and penalties, with safeguards against double-counting base pay.
- HR remains a normal employee account and receives additional HR permissions when assigned.
- Admin and authorized HR can open employee profiles, view employment history, schedules, and attendance records.
- Employees can check in/out using a manual button, photo, or GPS.
- Photo method requires a photo for both check-in and check-out.
- GPS geofence radius: 50 metres, validated server-side against the assigned work location.
- Employees may submit requests to correct schedules and attendance times. They cannot overwrite original records.
- Admin/authorized HR review, approve, or reject correction requests.
- All sensitive changes are audited.
- UI palette: ocean blue, white, and green.

## Main roles
1. **Platform Super Admin** – platform-wide company and subscription administration.
2. **Company Admin** – manages only their company, branches, users, policies, and approvals.
3. **HR** – employee account plus explicitly granted HR permissions.
4. **Employee** – self-service attendance, schedule requests, leave, overtime, and personal payroll views.

## Suggested technology baseline
- PHP 8.2+
- MySQL 8+
- PDO prepared statements
- Composer autoloading (PSR-4)
- PHP sessions with secure cookie settings
- Apache/Laragon or Nginx; web root points to `public/`
- HTTPS required in production, especially for camera and geolocation access

## Documents
- `docs/01-functional-scope.md` – modules and use cases
- `docs/02-permissions.md` – role and permission matrix
- `docs/03-business-rules.md` – attendance, corrections, payroll, tenant isolation
- `docs/04-database-design.md` – proposed tables and relationships
- `docs/05-ui-guidelines.md` – visual system and screens
- `docs/06-roadmap.md` – staged implementation plan
- `architecture/mvc-structure.txt` – proposed project structure
- `architecture/request-flow.md` – MVC request lifecycle

## Important status note
This ZIP is the complete **MVC design/specification package**, not a ready-to-run PHP application. PHP controllers, models, views, migrations, and deployment configuration must be implemented and tested in the staged development process.
