<?php
class UserModel extends BaseModel
{
    protected string $table = 'users';

    public function getEntityName(): string
    {
        return 'Data Pengguna';
    }

    public function validate(array $data, ?int $id = null): bool
    {
        $this->clearErrors();

        $nama = trim((string)($data['nama_lengkap'] ?? ''));
        $username = trim((string)($data['username'] ?? ''));
        $password = (string)($data['password'] ?? '');
        $role = (string)($data['role'] ?? 'kasir');
        $status = (string)($data['status'] ?? 'aktif');

        if ($nama === '') {
            $this->addError('Nama lengkap wajib diisi.');
        }

        if ($username === '' || !preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
            $this->addError('Username wajib diisi (3-50 karakter huruf, angka, titik, atau underscore).');
        } else {
            $sql = 'SELECT id FROM users WHERE LOWER(username) = LOWER(:username)';
            $params = ['username' => $username];
            if ($id !== null) {
                $sql .= ' AND id != :id';
                $params['id'] = $id;
            }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            if ($stmt->fetch() !== false) {
                $this->addError('Username "' . $username . '" sudah digunakan.');
            }
        }

        if ($id === null && strlen($password) < 6) {
            $this->addError('Password minimal 6 karakter.');
        } elseif ($id !== null && $password !== '' && strlen($password) < 6) {
            $this->addError('Password baru minimal 6 karakter.');
        }

        if (!in_array($role, ['admin', 'kasir', 'staf'], true)) {
            $this->addError('Role pengguna tidak valid.');
        }

        if (!in_array($status, ['aktif', 'nonaktif'], true)) {
            $this->addError('Status pengguna tidak valid.');
        }

        return empty($this->errors);
    }

    public function getAllSafe(): array
    {
        $sql = 'SELECT id, nama_lengkap, username, role, status, last_login, created_at
                FROM users ORDER BY role ASC, nama_lengkap ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function create(array $data): bool
    {
        if (!$this->validate($data)) {
            return false;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO users (nama_lengkap, username, password, role, status)
             VALUES (:nama, :username, :password, :role, :status)'
        );
        return $stmt->execute([
            'nama'     => trim((string)$data['nama_lengkap']),
            'username' => trim((string)$data['username']),
            'password' => password_hash((string)$data['password'], PASSWORD_DEFAULT),
            'role'     => (string)$data['role'],
            'status'   => (string)$data['status'],
        ]);
    }

    public function update(int $id, array $data): bool
    {
        if (!$this->validate($data, $id)) {
            return false;
        }

        $password = (string)($data['password'] ?? '');
        if ($password !== '') {
            $stmt = $this->db->prepare(
                'UPDATE users SET nama_lengkap = :nama, username = :username, password = :password, role = :role, status = :status WHERE id = :id'
            );
            return $stmt->execute([
                'nama'     => trim((string)$data['nama_lengkap']),
                'username' => trim((string)$data['username']),
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role'     => (string)$data['role'],
                'status'   => (string)$data['status'],
                'id'       => $id,
            ]);
        }

        $stmt = $this->db->prepare(
            'UPDATE users SET nama_lengkap = :nama, username = :username, role = :role, status = :status WHERE id = :id'
        );
        return $stmt->execute([
            'nama'     => trim((string)$data['nama_lengkap']),
            'username' => trim((string)$data['username']),
            'role'     => (string)$data['role'],
            'status'   => (string)$data['status'],
            'id'       => $id,
        ]);
    }

    public function safeDelete(int $id, int $currentUserId): bool
    {
        $this->clearErrors();

        if ($id === $currentUserId) {
            $this->addError('Anda tidak dapat menghapus akun yang sedang digunakan.');
            return false;
        }

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM pesanan WHERE user_id = :id1');
        $stmt->execute(['id1' => $id]);
        $usedInOrders = (int)$stmt->fetchColumn();

        $stmt2 = $this->db->prepare('SELECT COUNT(*) FROM transaksi WHERE user_id = :id2');
        $stmt2->execute(['id2' => $id]);
        $usedInTx = (int)$stmt2->fetchColumn();

        if ($usedInOrders > 0 || $usedInTx > 0) {
            $this->addError('Akun ini sudah memiliki riwayat pesanan/transaksi. Ubah statusnya menjadi Nonaktif saja.');
            return false;
        }

        return $this->deleteById($id);
    }
}
