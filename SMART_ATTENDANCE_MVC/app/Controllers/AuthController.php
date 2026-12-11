<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use App\Services\AuditService;

final class AuthController extends Controller
{
    public function login(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        $error = null;
        $loginEmail = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify();
            $email = $this->postString('email');
            $loginEmail = $email;
            $password = (string)($_POST['password'] ?? '');
            $userModel = new User();
            $user = $userModel->findByEmail($email);

            if ($user && $user['status'] !== 'active') {
                $error = 'Tài khoản đã bị khóa hoặc ngừng hoạt động.';
            } elseif ($user && password_verify($password, $user['password_hash'])) {
                $userModel->updateLastLogin((int)$user['id']);
                Auth::login($user);
                if (!Auth::check()) {
                    $error = 'Không thể khởi tạo phiên đăng nhập.';
                } else {
                    AuditService::log(
                        $user['company_id'] !== null ? (int)$user['company_id'] : null,
                        (int)$user['id'],
                        'login',
                        'user',
                        (int)$user['id']
                    );
                    $this->redirect('/');
                }
            } else {
                $error = 'Email hoặc mật khẩu không chính xác.';
            }
        }
        $activeTab = 'login';
        $this->view('home/index', compact('error', 'loginEmail', 'activeTab'));
    }

    public function register(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        $regError = null;
        $oldReg = [];
        $activeTab = 'register';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify();
            $companyName = $this->postString('company_name');
            $companyCode = strtoupper($this->postString('company_code'));
            $branchName = $this->postString('branch_name', 'Trụ sở chính') ?: 'Trụ sở chính';
            $adminName = $this->postString('name');
            $email = $this->postString('email');
            $phone = $this->postString('phone');
            $password = (string)($_POST['password'] ?? '');
            $confirm = (string)($_POST['password_confirmation'] ?? '');

            $oldReg = [
                'company_name' => $companyName,
                'company_code' => $companyCode,
                'branch_name' => $branchName,
                'name' => $adminName,
                'email' => $email,
                'phone' => $phone,
            ];

            if ($companyCode === '' && $companyName !== '') {
                $slug = preg_replace('/[^A-Z0-9]+/', '', strtoupper(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $companyName) ?: ''));
                $companyCode = substr($slug ?: 'COMPANY', 0, 12) . random_int(10, 99);
                $oldReg['company_code'] = $companyCode;
            }

            $pdo = Database::connection();
            if ($companyName === '' || $adminName === '') {
                $regError = 'Vui lòng nhập đầy đủ Tên công ty và Họ tên người quản trị.';
            } elseif (!preg_match('/^[A-Z0-9_-]{2,30}$/', $companyCode)) {
                $regError = 'Mã công ty chỉ gồm chữ in hoa A-Z, số 0-9, _ hoặc - (2-30 ký tự).';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $regError = 'Email đăng ký không hợp lệ.';
            } elseif (strlen($password) < 8) {
                $regError = 'Mật khẩu phải có ít nhất 8 ký tự.';
            } elseif ($password !== $confirm) {
                $regError = 'Xác nhận mật khẩu không khớp.';
            } else {
                $userModel = new User();
                if ($userModel->findByEmail($email)) {
                    $regError = "Email {$email} đã tồn tại trong hệ thống. Vui lòng đăng nhập hoặc dùng email khác.";
                } else {
                    $dupCode = $pdo->prepare('SELECT id FROM companies WHERE code = ? LIMIT 1');
                    $dupCode->execute([$companyCode]);
                    if ($dupCode->fetchColumn()) {
                        $regError = "Mã công ty {$companyCode} đã tồn tại. Vui lòng chọn mã khác.";
                    }
                }
            }

            if ($regError === null) {
                try {
                    $userRow = Database::transaction(function () use ($companyName, $companyCode, $branchName, $adminName, $email, $phone, $password): array {
                        $companyId = (new Company())->create([
                            'name' => $companyName,
                            'code' => $companyCode,
                            'tax_code' => null,
                            'email' => $email,
                            'phone' => $phone,
                            'address' => null,
                            'timezone' => 'Asia/Ho_Chi_Minh',
                            'currency' => 'VND',
                        ]);

                        (new Branch())->create($companyId, [
                            'name' => $branchName,
                            'code' => 'HQ-01',
                            'address' => null,
                            'phone' => $phone,
                            'timezone' => 'Asia/Ho_Chi_Minh',
                            'latitude' => null,
                            'longitude' => null,
                            'gps_radius_m' => 50,
                        ]);

                        $userModel = new User();
                        $uid = $userModel->createUser($companyId, $adminName, $email, $password, 'company_admin');
                        $userModel->updateLastLogin($uid);
                        return $userModel->findById($uid) ?: ['id' => $uid];
                    });

                    Auth::login($userRow);
                    AuditService::log(
                        Auth::companyId(),
                        Auth::id(),
                        'register_company',
                        'company',
                        Auth::companyId(),
                        [],
                        ['company_code' => $companyCode, 'email' => $email]
                    );
                    $this->flash('success', "Đăng ký thành công không gian làm việc {$companyName}! Bạn có thể thêm nhân viên và cấp tài khoản ngay.");
                    $this->redirect('/');
                } catch (\Throwable $e) {
                    $regError = 'Không thể hoàn tất đăng ký: ' . $e->getMessage();
                }
            }
        }

        $this->view('home/index', compact('regError', 'oldReg', 'activeTab'));
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }
        Csrf::verify();
        $cid = Auth::companyId();
        $uid = Auth::id();
        if ($uid) {
            AuditService::log($cid, $uid, 'logout', 'user', $uid);
        }
        Auth::logout();
        $this->redirect('/');
    }

    public function forgotPassword(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        $message = null;
        $previewLink = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify();
            $email = $this->postString('email');
            $userModel = new User();
            $user = $userModel->findByEmail($email);
            if ($user && $user['status'] === 'active') {
                $token = $userModel->createPasswordReset((int)$user['id'], $user['email']);
                AuditService::log(
                    $user['company_id'] !== null ? (int)$user['company_id'] : null,
                    (int)$user['id'],
                    'request_password_reset',
                    'user',
                    (int)$user['id']
                );
                $allowPreview = Database::connection()
                    ->query("SELECT setting_value FROM system_settings WHERE setting_key='allow_password_reset_link_preview'")
                    ->fetchColumn();
                if ($allowPreview === '1' || ($_ENV['APP_ENV'] ?? 'local') === 'local') {
                    $previewLink = '/reset-password?token=' . urlencode($token);
                }
            }
            $message = 'Nếu email tồn tại trong hệ thống, liên kết đặt lại mật khẩu đã được tạo (hiệu lực 60 phút).';
        }

        $this->view('auth/forgot_password', compact('message', 'previewLink', 'error'));
    }

    public function resetPassword(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        $token = $this->queryString('token') ?: $this->postString('token');
        $userModel = new User();
        $resetRow = $token !== '' ? $userModel->findValidResetToken($token) : null;
        $error = $resetRow ? null : 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.';

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $resetRow) {
            Csrf::verify();
            $password = (string)($_POST['password'] ?? '');
            $confirm = (string)($_POST['password_confirmation'] ?? '');
            if (strlen($password) < 8) {
                $error = 'Mật khẩu mới phải có ít nhất 8 ký tự.';
            } elseif ($password !== $confirm) {
                $error = 'Xác nhận mật khẩu không khớp.';
            } else {
                Database::transaction(function () use ($userModel, $resetRow, $password): void {
                    $userModel->updatePassword((int)$resetRow['user_id'], $password);
                    $userModel->markResetUsed((int)$resetRow['id']);
                });
                AuditService::log(null, (int)$resetRow['user_id'], 'reset_password', 'user', (int)$resetRow['user_id']);
                $this->flash('success', 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập lại.');
                $this->redirect('/login');
            }
        }

        $this->view('auth/reset_password', compact('token', 'resetRow', 'error'));
    }

    public function profile(): void
    {
        Auth::requireLogin();
        $user = (new User())->findById((int)Auth::id());
        $employee = null;
        if (Auth::companyId() && Auth::employeeId()) {
            $employee = (new \App\Models\Employee())->findForCompany((int)Auth::companyId(), (int)Auth::employeeId());
        }
        $this->view('auth/profile', compact('user', 'employee'));
    }

    public function changePassword(): void
    {
        Auth::requireLogin();
        Csrf::verify();
        $current = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $userModel = new User();
        $user = $userModel->findById((int)Auth::id());
        if (!$user || !password_verify($current, $user['password_hash'])) {
            $this->flash('error', 'Mật khẩu hiện tại không đúng.');
            $this->redirect('/profile');
        }
        if (strlen($newPass) < 8 || $newPass !== $confirm) {
            $this->flash('error', 'Mật khẩu mới phải từ 8 ký tự trở lên và khớp xác nhận.');
            $this->redirect('/profile');
        }

        $userModel->updatePassword((int)$user['id'], $newPass);
        AuditService::log(Auth::companyId(), Auth::id(), 'change_password', 'user', Auth::id());
        $this->flash('success', 'Đã đổi mật khẩu thành công.');
        $this->redirect('/profile');
    }
}
