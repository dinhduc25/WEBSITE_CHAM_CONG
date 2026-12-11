<?php
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();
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
$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $_ENV['DB_HOST'] ?? '127.0.0.1', $_ENV['DB_PORT'] ?? '3306', $_ENV['DB_DATABASE'] ?? 'smart_attendance');
$pdo = new PDO($dsn, $_ENV['DB_USERNAME'] ?? 'root', $_ENV['DB_PASSWORD'] ?? '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$stmt = $pdo->prepare('INSERT INTO users(company_id,name,email,password_hash,role,status) VALUES(NULL,?,?,?,"super_admin","active")');
$stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
echo "Đã tạo Super Admin: {$email}\n";
