# MVC Request Lifecycle

1. Browser requests a route through `public/index.php`.
2. Front controller loads Composer autoloading, environment, session, and application bootstrap.
3. Router matches HTTP method and URI to a controller action.
4. Middleware checks authentication, CSRF (for state-changing requests), tenant context, role, and permission.
5. Controller validates request input and calls a service for business workflows.
6. Service applies domain rules and calls Models/Repositories.
7. Model executes tenant-scoped PDO prepared statements.
8. Database transaction commits related changes atomically.
9. Sensitive actions write audit records in the same transaction where practical.
10. Controller returns a View or structured response.

## Separation rules
- Views contain presentation only; no SQL.
- Controllers coordinate requests; avoid putting complex business rules directly in controllers.
- Models/repositories own persistence.
- Services implement workflows such as attendance validation, GPS distance checks, correction approval, and payroll calculation.
- Middleware enforces cross-cutting access rules.
- Tenant scope is mandatory at the data-access boundary, not merely a UI filter.
