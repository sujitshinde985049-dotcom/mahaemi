<?php
namespace App\Core;

/**
 * Base Model — PDO query helpers with society_id scoping
 */
class Model
{
    protected static string $table = '';
    protected static ?int $globalSocietyId = null;

    /**
     * Set global scope for society isolation
     */
    public static function setGlobalScope(string $column, ?int $value): void
    {
        if ($column === 'society_id') {
            self::$globalSocietyId = $value;
        }
    }

    protected static function db(): \PDO
    {
        return App::db();
    }

    /**
     * Find record by ID
     */
    public static function find(int $id): ?array
    {
        $sql = "SELECT * FROM " . static::$table . " WHERE id = :id";
        $params = [':id' => $id];

        // Apply society scope if set
        if (self::$globalSocietyId !== null && static::hasSocietyId()) {
            $sql .= " AND society_id = :society_id";
            $params[':society_id'] = self::$globalSocietyId;
        }

        $sql .= " LIMIT 1";
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Find record by ID (alias for find)
     */
    public static function findById(int $id): ?array
    {
        return static::find($id);
    }

    /**
     * Get all records with optional conditions
     */
    public static function all(array $conditions = [], string $orderBy = 'id DESC', int $limit = 1000, int $offset = 0): array
    {
        $sql = "SELECT * FROM " . static::$table;
        $params = [];

        // Build WHERE clause
        $where = [];
        if (self::$globalSocietyId !== null && static::hasSocietyId()) {
            $where[] = "society_id = :scope_society_id";
            $params[':scope_society_id'] = self::$globalSocietyId;
        }
        foreach ($conditions as $key => $value) {
            $paramKey = ':cond_' . $key;
            if ($value === null) {
                $where[] = "`{$key}` IS NULL";
            } else {
                $where[] = "`{$key}` = {$paramKey}";
                $params[$paramKey] = $value;
            }
        }
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }

        $sql .= " ORDER BY {$orderBy} LIMIT :limit OFFSET :offset";

        $stmt = self::db()->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Count records
     */
    public static function count(array $conditions = []): int
    {
        $sql = "SELECT COUNT(*) as cnt FROM " . static::$table;
        $params = [];

        $where = [];
        if (self::$globalSocietyId !== null && static::hasSocietyId()) {
            $where[] = "society_id = :scope_society_id";
            $params[':scope_society_id'] = self::$globalSocietyId;
        }
        foreach ($conditions as $key => $value) {
            $paramKey = ':cond_' . $key;
            $where[] = "`{$key}` = {$paramKey}";
            $params[$paramKey] = $value;
        }
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }

        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Insert a new record
     */
    public static function create(array $data): int
    {
        // Auto-set society_id if scoped
        if (self::$globalSocietyId !== null && static::hasSocietyId() && !isset($data['society_id'])) {
            $data['society_id'] = self::$globalSocietyId;
        }

        $columns = array_keys($data);
        $placeholders = array_map(fn($c) => ':' . $c, $columns);

        $sql = "INSERT INTO " . static::$table . " (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $placeholders) . ")";

        $stmt = self::db()->prepare($sql);
        foreach ($data as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->execute();
        return (int)self::db()->lastInsertId();
    }

    /**
     * Update a record by ID
     */
    public static function update(int $id, array $data): bool
    {
        $sets = [];
        $params = [':id' => $id];
        foreach ($data as $key => $value) {
            $sets[] = "`{$key}` = :{$key}";
            $params[":{$key}"] = $value;
        }

        $sql = "UPDATE " . static::$table . " SET " . implode(', ', $sets) . " WHERE id = :id";

        // Society scope
        if (self::$globalSocietyId !== null && static::hasSocietyId()) {
            $sql .= " AND society_id = :scope_society_id";
            $params[':scope_society_id'] = self::$globalSocietyId;
        }

        $stmt = self::db()->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete a record by ID
     */
    public static function delete(int $id): bool
    {
        $sql = "DELETE FROM " . static::$table . " WHERE id = :id";
        $params = [':id' => $id];

        if (self::$globalSocietyId !== null && static::hasSocietyId()) {
            $sql .= " AND society_id = :scope_society_id";
            $params[':scope_society_id'] = self::$globalSocietyId;
        }

        $stmt = self::db()->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Run raw query with params
     */
    public static function query(string $sql, array $params = []): array
    {
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Run raw query returning single row
     */
    public static function queryOne(string $sql, array $params = []): ?array
    {
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Check if this table has a society_id column
     */
    protected static function hasSocietyId(): bool
    {
        return true; // Override in models without society_id (e.g., settings)
    }
}
