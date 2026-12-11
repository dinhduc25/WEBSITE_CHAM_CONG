<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;

final class NotificationService
{
    public static function notifyUser(?int $companyId, int $userId, string $category, string $title, string $message, ?string $link = null): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO notifications(company_id,user_id,category,title,message,link) VALUES(?,?,?,?,?,?)'
        );
        $stmt->execute([$companyId, $userId, $category, $title, $message, $link]);
    }

    public static function notifyCompanyReviewers(int $companyId, string $permissionCode, string $category, string $title, string $message, ?string $link = null, ?int $excludeUserId = null): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT DISTINCT u.id
             FROM users u
             LEFT JOIN user_roles ur ON ur.user_id = u.id
             LEFT JOIN roles r ON r.id = ur.role_id
             LEFT JOIN role_permissions rp ON rp.role_id = r.id
             LEFT JOIN permissions p1 ON p1.id = rp.permission_id
             LEFT JOIN user_permissions up ON up.user_id = u.id
             LEFT JOIN permissions p2 ON p2.id = up.permission_id
             WHERE u.company_id = ? AND u.status = "active"
               AND (u.role = "company_admin" OR p1.code = ? OR p2.code = ?)'
        );
        $stmt->execute([$companyId, $permissionCode, $permissionCode]);
        foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $uid) {
            $uid = (int)$uid;
            if ($excludeUserId !== null && $uid === $excludeUserId) {
                continue;
            }
            self::notifyUser($companyId, $uid, $category, $title, $message, $link);
        }
    }

    public static function notifyAdminsAndHrs(
        int $companyId,
        string $category,
        string $title,
        string $message,
        ?string $link = null,
        ?int $excludeUserId = null
    ): void {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT DISTINCT u.id
             FROM users u
             LEFT JOIN user_roles ur ON ur.user_id = u.id
             LEFT JOIN roles r ON r.id = ur.role_id
             WHERE u.company_id = ? AND u.status = "active"
               AND (u.role IN ("company_admin", "hr") OR r.code IN ("company_admin", "hr"))'
        );
        $stmt->execute([$companyId]);
        foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $uid) {
            $uid = (int)$uid;
            if ($excludeUserId !== null && $uid === $excludeUserId) {
                continue;
            }
            self::notifyUser($companyId, $uid, $category, $title, $message, $link);
        }
    }

    public static function unreadCount(int $userId): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL');
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }
}
