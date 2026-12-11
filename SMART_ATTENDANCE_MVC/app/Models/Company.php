<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

final class Company extends Model
{
    public function all(): array
    {
        return $this->db->query('SELECT id, name, code, status, created_at FROM companies ORDER BY id DESC')->fetchAll();
    }
    public function create(string $name, string $code): void
    {
        $stmt = $this->db->prepare('INSERT INTO companies(name,code,status) VALUES(?,?, "active")');
        $stmt->execute([$name,$code]);
    }
}
