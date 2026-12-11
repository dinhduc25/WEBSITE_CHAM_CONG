<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/Core/Bootstrap.php';

use App\Models\User;

if ($argc < 4) {
    fwrite(STDERR, "Usage: php scripts/create_super_admin.php email password full_name\n");
    exit(1);
}
$email = filter_var($argv[1], FILTER_VALIDATE_EMAIL);
$password = $argv[2];
$name = trim($argv[3]);
if (!$email || strlen($password) < 12 || $name === '') {
    fwrite(STDERR, "Email không hợp lệ, tên không được trống, mật khẩu tối thiểu 12 ký tự.\n");
    exit(1);
}

$id = (new User())->createUser(null, $name, $email, $password, 'super_admin');
echo "Đã tạo Super Admin #{$id}: {$email}\n";
