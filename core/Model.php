<?php
/**
 * Model - abstract base class for every table.
 *
 * A child Model only declares:
 *   $table      the table name
 *   $primaryKey the PK column (default "id"; Module 2 uses e.g. "room_id")
 *   $fillable   the columns a form is allowed to write
 *   validate()  its own validation rules
 * and gets all(), find(), create(), update(), delete() for free.
 */
abstract class Model
{
    protected string $table;
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // Every child MUST write its own rules. Returns ['field' => 'message'].
    abstract public function validate(array $data, ?int $id = null): array;

    public function all(string $orderBy = ''): array
    {
        $order = $orderBy !== '' ? $orderBy : $this->primaryKey . ' DESC';
        return $this->db->query("SELECT * FROM {$this->table} ORDER BY {$order}")->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function create(array $data): int
    {
        $data = $this->onlyFillable($data);
        $columns = implode(', ', array_keys($data));
        $holders = implode(', ', array_map(fn($c) => ':' . $c, array_keys($data)));
        $stmt = $this->db->prepare("INSERT INTO {$this->table} ($columns) VALUES ($holders)");
        $stmt->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $data = $this->onlyFillable($data);
        $set = implode(', ', array_map(fn($c) => "$c = :$c", array_keys($data)));
        $data['pk_id'] = $id;
        $stmt = $this->db->prepare("UPDATE {$this->table} SET $set WHERE {$this->primaryKey} = :pk_id");
        return $stmt->execute($data);
    }

    // Returns false when no row has this id (nothing was deleted)
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Is $value already used in $column by ANOTHER row? (for UNIQUE columns)
     * On update we pass $exceptId so the row does not clash with itself.
     */
    protected function existsValue(string $column, string $value, ?int $exceptId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE $column = ?";
        $params = [$value];
        if ($exceptId !== null) {
            $sql .= " AND {$this->primaryKey} <> ?";
            $params[] = $exceptId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    // Column names come from $fillable (our code), never from the user,
    // so building them into SQL is safe. Values always go through placeholders.
    private function onlyFillable(array $data): array
    {
        return array_intersect_key($data, array_flip($this->fillable));
    }
}
