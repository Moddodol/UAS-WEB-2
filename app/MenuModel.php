<?php
class MenuModel extends BaseModel
{
    protected string $table = 'menu';

    public function getEntityName(): string
    {
        return 'Data Menu';
    }

    public function validate(array $data, ?int $id = null): bool
    {
        $this->clearErrors();

        $nama = trim((string)($data['nama_menu'] ?? ''));
        $kategoriId = (int)($data['kategori_id'] ?? 0);
        $hargaRaw = $data['harga'] ?? '';
        $status = (string)($data['status_ketersediaan'] ?? '');

        if ($nama === '') {
            $this->addError('Nama menu wajib diisi.');
        } elseif (mb_strlen($nama) > 120) {
            $this->addError('Nama menu maksimal 120 karakter.');
        }

        if ($kategoriId <= 0) {
            $this->addError('Kategori menu wajib dipilih.');
        } else {
            $stmt = $this->db->prepare('SELECT id FROM kategori_menu WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $kategoriId]);
            if ($stmt->fetch() === false) {
                $this->addError('Kategori menu yang dipilih tidak valid.');
            }
        }

        if ($hargaRaw === '' || !is_numeric($hargaRaw) || (float)$hargaRaw <= 0) {
            $this->addError('Harga menu harus berupa angka lebih dari 0.');
        }

        if (!in_array($status, ['tersedia', 'habis'], true)) {
            $this->addError('Status ketersediaan menu tidak valid.');
        }

        return empty($this->errors);
    }

    public function getAllFiltered(string $search = '', int $kategoriId = 0, string $status = ''): array
    {
        $sql = 'SELECT m.*, k.nama_kategori
                FROM menu m
                INNER JOIN kategori_menu k ON k.id = m.kategori_id
                WHERE 1 = 1';
        $params = [];

        $search = trim($search);
        if ($search !== '') {
            $sql .= ' AND (m.nama_menu LIKE :q1 OR m.deskripsi LIKE :q2 OR k.nama_kategori LIKE :q3)';
            $params['q1'] = '%' . $search . '%';
            $params['q2'] = '%' . $search . '%';
            $params['q3'] = '%' . $search . '%';
        }

        if ($kategoriId > 0) {
            $sql .= ' AND m.kategori_id = :kategori_id';
            $params['kategori_id'] = $kategoriId;
        }

        if (in_array($status, ['tersedia', 'habis'], true)) {
            $sql .= ' AND m.status_ketersediaan = :status';
            $params['status'] = $status;
        }

        $sql .= ' ORDER BY m.status_ketersediaan ASC, k.nama_kategori ASC, m.nama_menu ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countAvailable(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM menu WHERE status_ketersediaan = 'tersedia'")->fetchColumn();
    }

    public function create(array $data, ?array $file = null): bool
    {
        if (!$this->validate($data)) {
            return false;
        }

        $gambarPath = null;
        if ($file !== null && isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploader = new FileUploader('uploads/menu');
            $gambarPath = $uploader->uploadImage($file);
            if ($gambarPath === null) {
                foreach ($uploader->getErrors() as $err) {
                    $this->addError($err);
                }
                return false;
            }
        }

        $sql = 'INSERT INTO menu (kategori_id, nama_menu, harga, deskripsi, gambar, status_ketersediaan)
                VALUES (:kategori_id, :nama_menu, :harga, :deskripsi, :gambar, :status)';
        $stmt = $this->db->prepare($sql);

        $ok = $stmt->execute([
            'kategori_id' => (int)$data['kategori_id'],
            'nama_menu'   => trim((string)$data['nama_menu']),
            'harga'       => round((float)$data['harga'], 2),
            'deskripsi'   => trim((string)($data['deskripsi'] ?? '')),
            'gambar'      => $gambarPath,
            'status'      => (string)$data['status_ketersediaan'],
        ]);

        if (!$ok && $gambarPath !== null) {
            (new FileUploader('uploads/menu'))->deleteFile($gambarPath);
        }

        return $ok;
    }

    public function update(int $id, array $data, ?array $file = null, bool $hapusGambar = false): bool
    {
        $existing = $this->findById($id);
        if (!$existing) {
            $this->addError('Data menu tidak ditemukan.');
            return false;
        }

        if (!$this->validate($data, $id)) {
            return false;
        }

        $uploader = new FileUploader('uploads/menu');
        $gambarPath = $existing['gambar'];

        if ($file !== null && isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            $newImage = $uploader->uploadImage($file);
            if ($newImage === null) {
                foreach ($uploader->getErrors() as $err) {
                    $this->addError($err);
                }
                return false;
            }
            if (!empty($existing['gambar'])) {
                $uploader->deleteFile($existing['gambar']);
            }
            $gambarPath = $newImage;
        } elseif ($hapusGambar && !empty($existing['gambar'])) {
            $uploader->deleteFile($existing['gambar']);
            $gambarPath = null;
        }

        $sql = 'UPDATE menu
                SET kategori_id = :kategori_id,
                    nama_menu = :nama_menu,
                    harga = :harga,
                    deskripsi = :deskripsi,
                    gambar = :gambar,
                    status_ketersediaan = :status
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'kategori_id' => (int)$data['kategori_id'],
            'nama_menu'   => trim((string)$data['nama_menu']),
            'harga'       => round((float)$data['harga'], 2),
            'deskripsi'   => trim((string)($data['deskripsi'] ?? '')),
            'gambar'      => $gambarPath,
            'status'      => (string)$data['status_ketersediaan'],
            'id'          => $id,
        ]);
    }

    public function deleteMenu(int $id): bool
    {
        $existing = $this->findById($id);
        if (!$existing) {
            $this->addError('Data menu tidak ditemukan.');
            return false;
        }

        if (!empty($existing['gambar'])) {
            (new FileUploader('uploads/menu'))->deleteFile($existing['gambar']);
        }

        return $this->deleteById($id);
    }
}
