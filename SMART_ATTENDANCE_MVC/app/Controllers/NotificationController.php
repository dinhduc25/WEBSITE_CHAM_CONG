<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;

final class NotificationController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $stmt = Database::connection()->prepare(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 80'
        );
        $stmt->execute([Auth::id()]);
        $notifications = $stmt->fetchAll();
        $this->view('notifications/index', compact('notifications'));
    }

    public function markRead(): void
    {
        Auth::requireLogin();
        Csrf::verify();
        $id = $this->postInt('notification_id');
        $pdo = Database::connection();
        if ($id) {
            $pdo->prepare('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND id = ?')->execute([Auth::id(), $id]);
        } else {
            $pdo->prepare('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL')->execute([Auth::id()]);
        }
        $this->redirect('/notifications');
    }
}
