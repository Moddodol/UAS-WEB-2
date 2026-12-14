<?php
class PesananModel extends BaseModel
{
    public const STATUS_LIST = [
        'Waiting',
        'Processed',
        'Ready to Serve',
        'Completed',
    ];

    protected string $table = 'pesanan';

    public function getEntityName(): string
    {
        return 'Pesanan';
    }

    public function validate(array $data, ?int $id = null): bool
    {
        $this->clearErrors();

        $jenis = (string)($data['jenis_pesanan'] ?? 'dine_in');
        $meja = trim((string)($data['nomor_meja'] ?? ''));

        if (!in_array($jenis, ['dine_in', 'take_away'], true)) {
            $this->addError('Jenis pesanan tidak valid.');
        }

        if ($jenis === 'dine_in' && $meja === '') {
            $this->addError('Nomor meja wajib diisi untuk pesanan Dine-In.');
        }

        if ($id === null) {
            $items = $data['items'] ?? [];
            if (!is_array($items) || empty($items)) {
                $this->addError('Keranjang pesanan masih kosong. Pilih minimal 1 menu.');
            }
        } else {
            $status = (string)($data['status_pesanan'] ?? '');
            if ($status !== '' && !in_array($status, self::STATUS_LIST, true)) {
                $this->addError('Status pesanan tidak valid.');
            }
        }

        return empty($this->errors);
    }

    public function generateNomorPesanan(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $kode = 'ORD-' . date('ymd') . '-' . str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
            $stmt = $this->db->prepare('SELECT id FROM pesanan WHERE nomor_pesanan = :kode LIMIT 1');
            $stmt->execute(['kode' => $kode]);
            if ($stmt->fetch() === false) {
                return $kode;
            }
        }
        return 'ORD-' . date('ymdHis');
    }

    private function generateKodeTransaksi(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $kode = 'TRX-' . date('ymd') . '-' . str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
            $stmt = $this->db->prepare('SELECT id FROM transaksi WHERE kode_transaksi = :kode LIMIT 1');
            $stmt->execute(['kode' => $kode]);
            if ($stmt->fetch() === false) {
                return $kode;
            }
        }
        return 'TRX-' . date('ymdHis');
    }

    public function createOrderFromCart(array $orderData, array $cartItems, int $userId): array
    {
        $validationPayload = $orderData;
        $validationPayload['items'] = $cartItems;

        if (!$this->validate($validationPayload)) {
            return ['success' => false, 'message' => $this->getFirstError()];
        }

        if ($userId <= 0) {
            return ['success' => false, 'message' => 'Sesi staf tidak valid. Silakan login kembali.'];
        }

        $pelangganId = !empty($orderData['pelanggan_id']) ? (int)$orderData['pelanggan_id'] : null;
        $jenis = (string)$orderData['jenis_pesanan'];
        $nomorMeja = $jenis === 'dine_in' ? trim((string)$orderData['nomor_meja']) : (trim((string)($orderData['nomor_meja'] ?? '')) ?: null);
        $catatan = trim((string)($orderData['catatan'] ?? '')) ?: null;

        $bayarSekarang = !empty($orderData['bayar_sekarang']);
        $metode = (string)($orderData['metode_pembayaran'] ?? 'Tunai');
        if (!in_array($metode, ['Tunai', 'Non-Tunai'], true)) {
            $metode = 'Tunai';
        }
        $diskonInput = max(0.0, (float)($orderData['diskon'] ?? 0));
        $uangBayarInput = max(0.0, (float)($orderData['uang_bayar'] ?? 0));
        $keteranganBayar = trim((string)($orderData['keterangan_pembayaran'] ?? ''));

        try {
            $this->db->beginTransaction();

            if ($pelangganId !== null) {
                $cekPelanggan = $this->db->prepare('SELECT id FROM pelanggan WHERE id = :pid LIMIT 1');
                $cekPelanggan->execute(['pid' => $pelangganId]);
                if ($cekPelanggan->fetch() === false) {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => 'Data pelanggan yang dipilih tidak ditemukan.'];
                }
            }

            $verifiedItems = [];
            $subtotalPesanan = 0.0;
            $stmtMenu = $this->db->prepare('SELECT id, nama_menu, harga, status_ketersediaan FROM menu WHERE id = :id LIMIT 1');

            foreach ($cartItems as $item) {
                $menuId = (int)($item['menu_id'] ?? 0);
                $qty = (int)($item['jumlah'] ?? 0);
                if ($menuId <= 0 || $qty <= 0) {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => 'Jumlah pesanan tiap menu minimal 1.'];
                }

                $stmtMenu->execute(['id' => $menuId]);
                $menuRow = $stmtMenu->fetch();

                if (!$menuRow) {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => 'Salah satu menu di keranjang sudah dihapus dari katalog.'];
                }

                if ($menuRow['status_ketersediaan'] !== 'tersedia') {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => 'Menu "' . $menuRow['nama_menu'] . '" sedang habis dan tidak dapat dipesan.'];
                }

                $hargaSatuan = (float)$menuRow['harga'];
                $subtotalItem = round($hargaSatuan * $qty, 2);
                $subtotalPesanan += $subtotalItem;

                $verifiedItems[] = [
                    'menu_id'            => (int)$menuRow['id'],
                    'nama_menu_snapshot' => (string)$menuRow['nama_menu'],
                    'harga_satuan'       => $hargaSatuan,
                    'jumlah'             => $qty,
                    'subtotal'           => $subtotalItem,
                    'catatan_item'       => trim((string)($item['catatan'] ?? '')) ?: null,
                ];
            }

            $pembayaranObj = MetodePembayaran::buat($metode, DEFAULT_PAJAK_PERSEN);
            $ringkasan = $pembayaranObj->hitungRingkasan($subtotalPesanan, $diskonInput);

            if ($diskonInput > ($ringkasan['subtotal'] + $ringkasan['pajak'])) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Diskon tidak boleh melebihi total tagihan sebelum diskon.'];
            }

            $uangBayarFinal = 0.0;
            $kembalianFinal = 0.0;
            $statusBayar = 'Belum Lunas';
            $ketFinal = $keteranganBayar !== '' ? $keteranganBayar : 'Menunggu pembayaran';

            if ($bayarSekarang) {
                $hasilBayar = $pembayaranObj->prosesPembayaran($ringkasan['total_bayar'], $uangBayarInput, $keteranganBayar);
                if (!$hasilBayar['valid']) {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => $hasilBayar['message']];
                }
                $uangBayarFinal = $hasilBayar['uang_bayar'];
                $kembalianFinal = $hasilBayar['kembalian'];
                $ketFinal = $hasilBayar['keterangan'];
                $statusBayar = 'Lunas';
            }

            $nomorPesanan = $this->generateNomorPesanan();
            $stmtOrder = $this->db->prepare(
                'INSERT INTO pesanan (nomor_pesanan, pelanggan_id, user_id, nomor_meja, jenis_pesanan, status_pesanan, catatan, tanggal_pesanan)
                 VALUES (:nomor, :pelanggan_id, :user_id, :nomor_meja, :jenis, :status, :catatan, NOW())'
            );
            $stmtOrder->execute([
                'nomor'        => $nomorPesanan,
                'pelanggan_id' => $pelangganId,
                'user_id'      => $userId,
                'nomor_meja'   => $nomorMeja,
                'jenis'        => $jenis,
                'status'       => 'Waiting',
                'catatan'      => $catatan,
            ]);
            $pesananId = (int)$this->db->lastInsertId();

            $stmtDetail = $this->db->prepare(
                'INSERT INTO detail_pesanan (pesanan_id, menu_id, nama_menu_snapshot, harga_satuan, jumlah, subtotal, catatan_item)
                 VALUES (:pesanan_id, :menu_id, :nama, :harga, :jumlah, :subtotal, :catatan_item)'
            );
            foreach ($verifiedItems as $vItem) {
                $stmtDetail->execute([
                    'pesanan_id'   => $pesananId,
                    'menu_id'      => $vItem['menu_id'],
                    'nama'         => $vItem['nama_menu_snapshot'],
                    'harga'        => $vItem['harga_satuan'],
                    'jumlah'       => $vItem['jumlah'],
                    'subtotal'     => $vItem['subtotal'],
                    'catatan_item' => $vItem['catatan_item'],
                ]);
            }

            $kodeTransaksi = $this->generateKodeTransaksi();
            $stmtTrx = $this->db->prepare(
                'INSERT INTO transaksi (kode_transaksi, pesanan_id, user_id, subtotal, persen_pajak, pajak, diskon, total_bayar, uang_bayar, kembalian, metode_pembayaran, keterangan_pembayaran, status_pembayaran, tanggal_transaksi)
                 VALUES (:kode, :pesanan_id, :user_id, :subtotal, :persen_pajak, :pajak, :diskon, :total_bayar, :uang_bayar, :kembalian, :metode, :keterangan, :status_bayar, NOW())'
            );
            $stmtTrx->execute([
                'kode'         => $kodeTransaksi,
                'pesanan_id'   => $pesananId,
                'user_id'      => $userId,
                'subtotal'     => $ringkasan['subtotal'],
                'persen_pajak' => $ringkasan['persen_pajak'],
                'pajak'        => $ringkasan['pajak'],
                'diskon'       => $ringkasan['diskon'],
                'total_bayar'  => $ringkasan['total_bayar'],
                'uang_bayar'   => $uangBayarFinal,
                'kembalian'    => $kembalianFinal,
                'metode'       => $pembayaranObj->getNamaMetode(),
                'keterangan'   => $ketFinal,
                'status_bayar' => $statusBayar,
            ]);
            $transaksiId = (int)$this->db->lastInsertId();

            $this->db->commit();

            return [
                'success'        => true,
                'message'        => $bayarSekarang
                    ? 'Pesanan ' . $nomorPesanan . ' berhasil dibuat & dibayar Lunas!'
                    : 'Pesanan ' . $nomorPesanan . ' berhasil dibuat dan masuk antrean dapur.',
                'pesanan_id'     => $pesananId,
                'transaksi_id'   => $transaksiId,
                'nomor_pesanan'  => $nomorPesanan,
                'kode_transaksi' => $kodeTransaksi,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['success' => false, 'message' => 'Terjadi kesalahan saat menyimpan pesanan: ' . $e->getMessage()];
        }
    }

    public function getAllWithSummary(string $search = '', string $status = '', string $tanggal = '', int $limit = 0): array
    {
        $sql = "SELECT p.*,
                       COALESCE(pl.nama_pelanggan, 'Pelanggan Umum') AS nama_pelanggan,
                       u.nama_lengkap AS nama_staf,
                       t.id AS transaksi_id,
                       t.kode_transaksi,
                       t.total_bayar,
                       t.status_pembayaran,
                       t.metode_pembayaran,
                       (SELECT COALESCE(SUM(dp.jumlah), 0) FROM detail_pesanan dp WHERE dp.pesanan_id = p.id) AS total_item,
                       (SELECT COALESCE(SUM(dp.subtotal), 0) FROM detail_pesanan dp WHERE dp.pesanan_id = p.id) AS subtotal_items
                FROM pesanan p
                LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id
                INNER JOIN users u ON u.id = p.user_id
                LEFT JOIN transaksi t ON t.pesanan_id = p.id
                WHERE 1 = 1";
        $params = [];

        $search = trim($search);
        if ($search !== '') {
            $sql .= ' AND (p.nomor_pesanan LIKE :q1 OR p.nomor_meja LIKE :q2 OR pl.nama_pelanggan LIKE :q3)';
            $params['q1'] = '%' . $search . '%';
            $params['q2'] = '%' . $search . '%';
            $params['q3'] = '%' . $search . '%';
        }

        if ($status !== '' && in_array($status, self::STATUS_LIST, true)) {
            $sql .= ' AND p.status_pesanan = :status';
            $params['status'] = $status;
        }

        if ($tanggal !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $sql .= ' AND DATE(p.tanggal_pesanan) = :tanggal';
            $params['tanggal'] = $tanggal;
        }

        $sql .= ' ORDER BY p.tanggal_pesanan DESC, p.id DESC';
        if ($limit > 0) {
            $sql .= ' LIMIT :limit';
        }

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        if ($limit > 0) {
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getDetailWithItems(int $pesananId): ?array
    {
        $sql = "SELECT p.*,
                       COALESCE(pl.nama_pelanggan, 'Pelanggan Umum') AS nama_pelanggan,
                       pl.no_hp AS pelanggan_hp,
                       u.nama_lengkap AS nama_staf
                FROM pesanan p
                LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id
                INNER JOIN users u ON u.id = p.user_id
                WHERE p.id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $pesananId]);
        $pesanan = $stmt->fetch();

        if (!$pesanan) {
            return null;
        }

        $stmtItems = $this->db->prepare('SELECT * FROM detail_pesanan WHERE pesanan_id = :pid ORDER BY id ASC');
        $stmtItems->execute(['pid' => $pesananId]);
        $pesanan['items'] = $stmtItems->fetchAll();

        $stmtTrx = $this->db->prepare('SELECT * FROM transaksi WHERE pesanan_id = :pid LIMIT 1');
        $stmtTrx->execute(['pid' => $pesananId]);
        $trx = $stmtTrx->fetch();
        $pesanan['transaksi'] = $trx !== false ? $trx : null;

        return $pesanan;
    }

    public function updateStatus(int $pesananId, string $status): bool
    {
        $this->clearErrors();
        if (!in_array($status, self::STATUS_LIST, true)) {
            $this->addError('Status pesanan tidak valid.');
            return false;
        }

        $stmt = $this->db->prepare('UPDATE pesanan SET status_pesanan = :status WHERE id = :id');
        return $stmt->execute([
            'status' => $status,
            'id'     => $pesananId,
        ]);
    }

    public function updateOrderHeader(int $pesananId, array $data): bool
    {
        if (!$this->validate($data, $pesananId)) {
            return false;
        }

        $jenis = (string)$data['jenis_pesanan'];
        $nomorMeja = $jenis === 'dine_in' ? trim((string)$data['nomor_meja']) : (trim((string)($data['nomor_meja'] ?? '')) ?: null);
        $pelangganId = !empty($data['pelanggan_id']) ? (int)$data['pelanggan_id'] : null;

        $stmt = $this->db->prepare(
            'UPDATE pesanan
             SET pelanggan_id = :pelanggan_id,
                 jenis_pesanan = :jenis,
                 nomor_meja = :nomor_meja,
                 status_pesanan = :status,
                 catatan = :catatan
             WHERE id = :id'
        );

        return $stmt->execute([
            'pelanggan_id' => $pelangganId,
            'jenis'        => $jenis,
            'nomor_meja'   => $nomorMeja,
            'status'       => (string)$data['status_pesanan'],
            'catatan'      => trim((string)($data['catatan'] ?? '')) ?: null,
            'id'           => $pesananId,
        ]);
    }
}
