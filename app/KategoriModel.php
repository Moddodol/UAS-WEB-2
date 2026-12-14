<?php
class KategoriModel extends BaseModel
{
    protected string $table = 'kategori_menu';

    public function getEntityName(): string
    {
        return 'Kategori Menu';
    }

    public function validate(array $data, ?int $id = null): bool
    {
        $this->clearErrors();
        $nama = trim((string)($data['nama_kategori'] ?? ''));

        if ($nama === '') {
            $this->addError('Nama kategori wajib diisi.');
        } elseif (mb_strlen($nama) > 80) {
            $this->addError('Nama kategori maksimal 80 karakter.');
        } else {
            $sql = 'SELECT id FROM kategori_menu WHERE LOWER(nama_kategori) = LOWER(:nama)';
            $params = ['nama' => $nama];
            if ($id !== null) {
                $sql .= ' AND id != :id';
                $params['id'] = $id;
            }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            if ($stmt->fetch() !== false) {
                $this->addError('Nama kategori "' . $nama . '" sudah terdaftar.');
            }
        }

        return empty($this->errors);
    }

    public function getAllWithMenuCount(string $search = ''): array
    {
        $sql = 'SELECT k.*, COUNT(m.id) AS total_menu
                FROM kategori_menu k
                LEFT JOIN menu m ON m.kategori_id = k.id';
        $params = [];

        $search = trim($search);
        if ($search !== '') {
            $sql .= ' WHERE k.nama_kategori LIKE :q1 OR k.deskripsi LIKE :q2';
            $params['q1'] = '%' . $search . '%';
            $params['q2'] = '%' . $search . '%';
        }

        $sql .= ' GROUP BY k.id ORDER BY k.nama_kategori ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function create(array $data): bool
    {
        if (!$this->validate($data)) {
            return false;
        }

        $stmt = $this->db->prepare('INSERT INTO kategori_menu (nama_kategori, deskripsi) VALUES (:nama, :deskripsi)');
        return $stmt->execute([
            'nama'      => trim((string)$data['nama_kategori']),
            'deskripsi' => trim((string)($data['deskripsi'] ?? '')),
        ]);
    }

    public function update(int $id, array $data): bool
    {
        if (!$this->validate($data, $id)) {
            return false;
        }

        $stmt = $this->db->prepare('UPDATE kategori_menu SET nama_kategori = :nama, deskripsi = :deskripsi WHERE id = :id');
        return $stmt->execute([
            'nama'      => trim((string)$data['nama_kategori']),
            'deskripsi' => trim((string)($data['deskripsi'] ?? '')),
            'id'        => $id,
        ]);
    }

    public function safeDelete(int $id): bool
    {
        $this->clearErrors();

        $check = $this->db->prepare('SELECT COUNT(*) FROM menu WHERE kategori_id = :id');
        $check->execute(['id' => $id]);
        if ((int)$check->fetchColumn() > 0) {
            $this->addError('Kategori tidak dapat dihapus karena masih digunakan oleh data menu.');
            return false;
        }

        return $this->deleteById($id);
    }
}
