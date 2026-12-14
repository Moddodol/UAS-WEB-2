<?php
abstract class BaseModel
{
    protected PDO $db;
    protected string $table;
    protected string $primaryKey = 'id';
    protected array $errors = [];

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getFirstError(): string
    {
        return $this->errors[0] ?? '';
    }

    protected function clearErrors(): void
    {
        $this->errors = [];
    }

    protected function addError(string $message): void
    {
        $this->errors[] = $message;
    }

    public function findAll(string $orderBy = 'id DESC'): array
    {
        $allowedColumns = ['id ASC', 'id DESC', 'created_at DESC', 'nama_kategori ASC', 'nama_menu ASC', 'nama_pelanggan ASC', 'nama_lengkap ASC'];
        $safeOrder = in_array($orderBy, $allowedColumns, true) ? $orderBy : 'id DESC';

        $sql = "SELECT * FROM {$this->table} ORDER BY {$safeOrder}";
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function countAll(): int
    {
        $sql = "SELECT COUNT(*) FROM {$this->table}";
        return (int)$this->db->query($sql)->fetchColumn();
    }

    public function deleteById(int $id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    abstract public function validate(array $data, ?int $id = null): bool;

    abstract public function getEntityName(): string;
}
