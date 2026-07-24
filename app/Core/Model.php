<?php
/**
 * Base model providing convenient CRUD helpers on top of the PDO wrapper.
 * Subclasses set the $table and optionally $fillable columns.
 */

declare(strict_types=1);

namespace App\Core;

abstract class Model
{
    protected string $table = '';
    protected string $primaryKey = 'id';
    /** @var array<int,string> columns allowed for mass assignment */
    protected array $fillable = [];

    protected function db(): Database
    {
        return Database::instance();
    }

    public function find(int $id): ?array
    {
        return $this->db()->first(
            "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ? LIMIT 1",
            [$id]
        );
    }

    public function findBy(string $column, mixed $value): ?array
    {
        return $this->db()->first(
            "SELECT * FROM {$this->table} WHERE {$column} = ? LIMIT 1",
            [$value]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function all(string $orderBy = null): array
    {
        $sql = "SELECT * FROM {$this->table}";
        if ($orderBy) {
            $sql .= " ORDER BY {$orderBy}";
        }
        return $this->db()->select($sql);
    }

    /** @param array<string,mixed> $data */
    public function create(array $data): int
    {
        $data = $this->filterFillable($data);
        $columns = array_keys($data);
        $placeholders = array_map(static fn($c) => ':' . $c, $columns);
        $sql = "INSERT INTO {$this->table} (" . implode(',', $columns) . ') VALUES (' . implode(',', $placeholders) . ')';
        $params = [];
        foreach ($data as $k => $v) {
            $params[':' . $k] = $v;
        }
        return $this->db()->insert($sql, $params);
    }

    /** @param array<string,mixed> $data */
    public function update(int $id, array $data): int
    {
        $data = $this->filterFillable($data);
        if ($data === []) {
            return 0;
        }
        $sets = [];
        $params = [];
        foreach ($data as $k => $v) {
            $sets[] = "{$k} = :{$k}";
            $params[':' . $k] = $v;
        }
        $params[':id'] = $id;
        $sql = "UPDATE {$this->table} SET " . implode(',', $sets) . " WHERE {$this->primaryKey} = :id";
        return $this->db()->execute($sql, $params);
    }

    public function delete(int $id): int
    {
        return $this->db()->execute(
            "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?",
            [$id]
        );
    }

    public function count(string $where = '1', array $params = []): int
    {
        return (int) $this->db()->scalar(
            "SELECT COUNT(*) FROM {$this->table} WHERE {$where}",
            $params
        );
    }

    /** @param array<string,mixed> $data */
    protected function filterFillable(array $data): array
    {
        if ($this->fillable === []) {
            return $data;
        }
        return array_intersect_key($data, array_flip($this->fillable));
    }
}
