<?php
class PelangganModel extends BaseModel
{
    protected string $table = 'pelanggan';

    public function getEntityName(): string
    {
        return 'Data Pelanggan';
    }

    public function validate(array $data, ?int $id = null): bool
    {
        $this->clearErrors();

        $nama = trim((string)($data['nama_pelanggan'] ?? ''));
        $noHp = trim((string)($data['no_hp'] ?? ''));
        $email = trim((string)($data['email'] ?? ''));

        if ($nama === '') {
            $this->addError('Nama pelanggan wajib diisi.');
        } elseif (mb_strlen($nama) > 100) {
            $this->addError('Nama pelanggan maksimal 100 karakter.');
        }

        if ($noHp !== '' && !preg_match('/^[0-9+\-\s]{6,25}$/', $noHp)) {
            $this->addError('Format nomor HP tidak valid (gunakan angka 6-25 karakter).');
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->addError('Format email pelanggan tidak valid.');
        }

        return empty($this->errors);
    }

    public function getAllWithOrderStats(string $search = ''): array
    {
        $sql = 'SELECT p.*, COUNT(ps.id) AS total_pesanan
                FROM pelanggan p
                LEFT JOIN pesanan ps ON ps.pelanggan_id = p.id';
        $params = [];

        $search = trim($search);
        if ($search !== '') {
            $sql .= ' WHERE p.nama_pelanggan LIKE :q1 OR p.no_hp LIKE :q2 OR p.email LIKE :q3 OR p.alamat LIKE :q4';
            $params['q1'] = '%' . $search . '%';
            $params['q2'] = '%' . $search . '%';
            $params['q3'] = '%' . $search . '%';
            $params['q4'] = '%' . $search . '%';
        }

        $sql .= ' GROUP BY p.id ORDER BY p.nama_pelanggan ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function create(array $data): bool
    {
        if (!$this->validate($data)) {
            return false;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO pelanggan (nama_pelanggan, no_hp, email, alamat, catatan)
             VALUES (:nama, :no_hp, :email, :alamat, :catatan)'
        );
        return $stmt->execute([
            'nama'    => trim((string)$data['nama_pelanggan']),
            'no_hp'   => trim((string)($data['no_hp'] ?? '')) ?: null,
            'email'   => trim((string)($data['email'] ?? '')) ?: null,
            'alamat'  => trim((string)($data['alamat'] ?? '')) ?: null,
            'catatan' => trim((string)($data['catatan'] ?? '')) ?: null,
        ]);
    }

    public function update(int $id, array $data): bool
    {
        if (!$this->validate($data, $id)) {
            return false;
        }

        $stmt = $this->db->prepare(
            'UPDATE pelanggan
             SET nama_pelanggan = :nama, no_hp = :no_hp, email = :email, alamat = :alamat, catatan = :catatan
             WHERE id = :id'
        );
        return $stmt->execute([
            'nama'    => trim((string)$data['nama_pelanggan']),
            'no_hp'   => trim((string)($data['no_hp'] ?? '')) ?: null,
            'email'   => trim((string)($data['email'] ?? '')) ?: null,
            'alamat'  => trim((string)($data['alamat'] ?? '')) ?: null,
            'catatan' => trim((string)($data['catatan'] ?? '')) ?: null,
            'id'      => $id,
        ]);
    }
}
