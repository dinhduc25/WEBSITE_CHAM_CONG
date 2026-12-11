# 02 – Roles and Permissions

## Role model
Use role-based access control (RBAC) with permissions. An employee account may have the `employee` role plus the `hr` role. Do not model HR as a separate identity that loses employee capabilities.

## Permission matrix

| Capability | Platform Super Admin | Company Admin | HR (granted) | Employee |
|---|---:|---:|---:|---:|
| Manage all tenant companies | Yes | No | No | No |
| Manage own company profile | No | Yes | Optional | No |
| Manage own company branches | No | Yes | If granted | No |
| Configure branch payroll policies | No | Yes | If granted | No |
| Manage employees in own company | No | Yes | If granted | No |
| Assign HR permissions | No | Yes | No | No |
| View employee profiles in scope | No | Yes | If granted | Own only |
| Manage shifts and schedules | No | Yes | If granted | Request changes |
| View team attendance | No | Yes | If granted | Own only |
| Check in/out | No | Optional test/admin account only | Yes, as employee | Yes |
| Submit attendance correction | No | As employee if applicable | Yes, as employee | Yes |
| Review attendance correction | No | Yes | If granted | No |
| Submit leave/overtime request | No | As employee if applicable | Yes, as employee | Yes |
| Review leave/overtime | No | Yes | If granted | No |
| View company payroll | No | Yes | If granted | No |
| View personal payslip | No | Yes | Yes, own | Yes, own |
| View audit history | Platform scope | Own company | If granted | Own request status only |

## Enforcement rules
- Never rely only on hiding menu items. Every controller action must authorize the permission.
- Every tenant-owned query must be scoped by the authenticated `company_id`.
- A branch-scoped user must also be checked against allowed branch IDs.
- Deny by default when a permission is absent.
- Record actor, tenant, target record, action, timestamp, and relevant before/after values in audit logs.
