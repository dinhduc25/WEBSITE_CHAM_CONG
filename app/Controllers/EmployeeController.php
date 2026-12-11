<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Models\Employee;

final class EmployeeController extends Controller
{
    public function index(): void
    {
        Auth::requireRoles(['company_admin','hr']);
        $companyId = Auth::companyId();
        if (!$companyId) { http_response_code(403); exit('Tài khoản chưa được gán công ty.'); }
        $employees = (new Employee())->allForCompany($companyId);
        $this->view('employees/index', compact('employees'));
    }
}
