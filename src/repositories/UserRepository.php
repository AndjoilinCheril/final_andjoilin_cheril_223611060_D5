<?php

namespace Src\Repositories;

use PDO;
use Src\Config\Database;

class UserRepository
{
    private PDO $db;

    public function __construct(array $cfg)
    {
        $this->db = Database::conn($cfg);
    }

    /**
     * Paginate, sort, and search users.
     */
    public function paginate($page, $per, $search = '', $sortBy = 'id', $sortDir = 'DESC')
    {
        $off = ($page - 1) * $per;

        // Validasi kolom sort agar aman
        $allowedSort = ['id', 'name', 'email', 'role', 'created_at'];
        if (!in_array($sortBy, $allowedSort)) {
            $sortBy = 'id';
        }

        // Validasi arah sort (ASC/DESC)
        $sortDir = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';

        // Filter search
        $where = '';
        $params = [];

        if (!empty($search)) {
            $where = 'WHERE name LIKE :search OR email LIKE :search';
            $params[':search'] = '%' . $search . '%';
        }

        // Hitung total data
        $sqlCount = 'SELECT COUNT(*) FROM users ' . $where;
        $stmtCount = $this->db->prepare($sqlCount);
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        // Query data dengan pagination + sort
        $sql = "SELECT id, name, email, role, created_at, updated_at 
                FROM users 
                $where 
                ORDER BY $sortBy $sortDir 
                LIMIT :per OFFSET :off";

        $stmt = $this->db->prepare($sql);

        // Bind parameter search
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }

        // Bind limit dan offset
        $stmt->bindValue(':per', (int)$per, PDO::PARAM_INT);
        $stmt->bindValue(':off', (int)$off, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(),
            'meta' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $per,
                'last_page' => max(1, (int)ceil($total / $per)),
                'sort_by' => $sortBy,
                'sort_dir' => $sortDir,
                'search' => $search
            ]
        ];
    }

    public function find($id)
    {
        $s = $this->db->prepare('SELECT id, name, email, role, created_at, updated_at 
                                 FROM users WHERE id=?');
        $s->execute([$id]);
        return $s->fetch();
    }

    public function create($name, $email, $hash, $role = 'user')
    {
        $this->db->beginTransaction();
        try {
            $s = $this->db->prepare('INSERT INTO users (name, email, password_hash, role) 
                                     VALUES (?, ?, ?, ?)');
            $s->execute([$name, $email, $hash, $role]);
            $id = (int)$this->db->lastInsertId();
            $this->db->commit();
            return $this->find($id);
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update($id, $name, $email, $role)
    {
        $s = $this->db->prepare('UPDATE users SET name=?, email=?, role=? WHERE id=?');
        $s->execute([$name, $email, $role, $id]);
        return $this->find($id);
    }

    public function delete($id)
    {
        $s = $this->db->prepare('DELETE FROM users WHERE id=?');
        $s->execute([$id]);
        return $s->rowCount() > 0;
    }
}
