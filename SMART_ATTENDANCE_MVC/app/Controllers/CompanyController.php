<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Models\Company;
use App\Services\AuditService;

final class CompanyController extends Controller
{
    public function index(): void
    {
        Auth::requireRoles(['super_admin']);
        $companies = (new Company())->all();
        $this->view('companies/index', compact('companies'));
    }

    public function store(): void
    {
        Auth::requireRoles(['super_admin']);
        Csrf::verify();
        $name = trim((string)($_POST['name'] ?? ''));
        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        if ($name === '' || !preg_match('/^[A-Z0-9_-]{2,30}$/', $code)) {
            $_SESSION['flash_error'] = 'Tên công ty hoặc mã công ty không hợp lệ.';
            $this->redirect('/companies');
        }
        (new Company())->create($name, $code);
        AuditService::log(null, Auth::id(), 'create', 'company', null, [], ['name'=>$name,'code'=>$code]);
        $_SESSION['flash_success'] = 'Đã tạo công ty.';
        $this->redirect('/companies');
    }
}
