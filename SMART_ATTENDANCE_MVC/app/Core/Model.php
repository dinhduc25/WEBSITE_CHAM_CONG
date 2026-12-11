<?php
declare(strict_types=1);
namespace App\Core;

use PDO;

abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    protected function branchScopeSql(string $alias, string $column = 'branch_id'): array
    {
        $allowed = Auth::allowedBranchIds();
        if ($allowed === null) {
            return ['', []];
        }
        if ($allowed === []) {
            return [' AND 1=0 ', []];
        }
        $placeholders = implode(',', array_fill(0, count($allowed), '?'));
        return [" AND {$alias}.{$column} IN ({$placeholders}) ", $allowed];
    }
}
