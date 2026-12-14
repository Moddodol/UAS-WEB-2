<?php
class TransaksiModel extends BaseModel
{
    protected string $table = 'transaksi';

    public function getEntityName(): string
    {
        return 'Transaksi';
    }

    public function validate(array $data, ?int $id = null): bool
    {
        $this->clearErrors();

        $metode = (string)($data['metode_pembayaran'] ?? 'Tunai');
        if (!in_array($metode, ['Tunai', 'Non-Tunai'], true)) {
            $this->addError('Metode pembayaran harus Tunai atau Non-Tunai.');
        }

        $diskon = (float)($data['diskon'] ?? 0);
        if ($diskon < 0) {
            $this->addError('Diskon tidak boleh bernilai negatif.');
        }

        return empty($this->errors);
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

    public function getAllFiltered(string $search = '', string $statusBayar = '', string $metode = '', string $tglAwal = '', string $tglAkhir = ''): array
    {
        $sql = "SELECT t.*,
                       p.nomor_pesanan,
                       p.nomor_meja,
                       p.jenis_pesanan,
                       p.status_pesanan,
                       COALESCE(pl.nama_pelanggan, 'Pelanggan Umum') AS nama_pelanggan,
                       u.nama_lengkap AS nama_kasir
                FROM transaksi t
                INNER JOIN pesanan p ON p.id = t.pesanan_id
                LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id
                INNER JOIN users u ON u.id = t.user_id
                WHERE 1 = 1";
        $params = [];

        $search = trim($search);
        if ($search !== '') {
            $sql .= ' AND (t.kode_transaksi LIKE :q1 OR p.nomor_pesanan LIKE :q2 OR pl.nama_pelanggan LIKE :q3 OR p.nomor_meja LIKE :q4)';
            $params['q1'] = '%' . $search . '%';
            $params['q2'] = '%' . $search . '%';
            $params['q3'] = '%' . $search . '%';
            $params['q4'] = '%' . $search . '%';
        }

        if (in_array($statusBayar, ['Belum Lunas', 'Lunas', 'Dibatalkan'], true)) {
            $sql .= ' AND t.status_pembayaran = :status_bayar';
            $params['status_bayar'] = $statusBayar;
        }

        if (in_array($metode, ['Tunai', 'Non-Tunai'], true)) {
            $sql .= ' AND t.metode_pembayaran = :metode';
            $params['metode'] = $metode;
        }

        if ($tglAwal !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAwal)) {
            $sql .= ' AND DATE(t.tanggal_transaksi) >= :tgl_awal';
            $params['tgl_awal'] = $tglAwal;
        }

        if ($tglAkhir !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAkhir)) {
            $sql .= ' AND DATE(t.tanggal_transaksi) <= :tgl_akhir';
            $params['tgl_akhir'] = $tglAkhir;
        }

        $sql .= ' ORDER BY t.tanggal_transaksi DESC, t.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getDetailForReceipt(int $transaksiId): ?array
    {
        $sql = "SELECT t.*,
                       p.nomor_pesanan,
                       p.nomor_meja,
                       p.jenis_pesanan,
                       p.status_pesanan,
                       p.catatan AS catatan_pesanan,
                       p.tanggal_pesanan,
                       COALESCE(pl.nama_pelanggan, 'Pelanggan Umum') AS nama_pelanggan,
                       pl.no_hp AS pelanggan_hp,
                       u.nama_lengkap AS nama_kasir
                FROM transaksi t
                INNER JOIN pesanan p ON p.id = t.pesanan_id
                LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id
                INNER JOIN users u ON u.id = t.user_id
                WHERE t.id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $transaksiId]);
        $trx = $stmt->fetch();

        if (!$trx) {
            return null;
        }

        $stmtItems = $this->db->prepare('SELECT * FROM detail_pesanan WHERE pesanan_id = :pid ORDER BY id ASC');
        $stmtItems->execute(['pid' => (int)$trx['pesanan_id']]);
        $trx['items'] = $stmtItems->fetchAll();

        return $trx;
    }

    public function processPaymentByPesananId(int $pesananId, int $userId, array $input): array
    {
        if (!$this->validate($input)) {
            return ['success' => false, 'message' => $this->getFirstError()];
        }

        $metode = (string)($input['metode_pembayaran'] ?? 'Tunai');
        $diskonInput = max(0.0, (float)($input['diskon'] ?? 0));
        $uangBayarInput = max(0.0, (float)($input['uang_bayar'] ?? 0));
        $keterangan = trim((string)($input['keterangan_pembayaran'] ?? ''));
        $selesaikanPesanan = !empty($input['selesaikan_pesanan']);

        try {
            $this->db->beginTransaction();

            $stmtOrder = $this->db->prepare('SELECT * FROM pesanan WHERE id = :pid LIMIT 1');
            $stmtOrder->execute(['pid' => $pesananId]);
            $pesanan = $stmtOrder->fetch();

            if (!$pesanan) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Data pesanan tidak ditemukan.'];
            }

            $stmtSub = $this->db->prepare('SELECT COALESCE(SUM(subtotal), 0) FROM detail_pesanan WHERE pesanan_id = :pid');
            $stmtSub->execute(['pid' => $pesananId]);
            $subtotal = (float)$stmtSub->fetchColumn();

            if ($subtotal <= 0) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Pesanan tidak memiliki item yang valid.'];
            }

            $pembayaranObj = MetodePembayaran::buat($metode, DEFAULT_PAJAK_PERSEN);
            $ringkasan = $pembayaranObj->hitungRingkasan($subtotal, $diskonInput);

            if ($diskonInput > ($ringkasan['subtotal'] + $ringkasan['pajak'])) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Diskon tidak boleh melebihi total tagihan sebelum diskon.'];
            }

            $hasilBayar = $pembayaranObj->prosesPembayaran($ringkasan['total_bayar'], $uangBayarInput, $keterangan);
            if (!$hasilBayar['valid']) {
                $this->db->rollBack();
                return ['success' => false, 'message' => $hasilBayar['message']];
            }

            $cekTrx = $this->db->prepare('SELECT id, kode_transaksi FROM transaksi WHERE pesanan_id = :pid LIMIT 1');
            $cekTrx->execute(['pid' => $pesananId]);
            $existingTrx = $cekTrx->fetch();

            if ($existingTrx) {
                $transaksiId = (int)$existingTrx['id'];
                $kodeTransaksi = (string)$existingTrx['kode_transaksi'];
                $upd = $this->db->prepare(
                    "UPDATE transaksi
                     SET user_id = :user_id,
                         subtotal = :subtotal,
                         persen_pajak = :persen_pajak,
                         pajak = :pajak,
                         diskon = :diskon,
                         total_bayar = :total_bayar,
                         uang_bayar = :uang_bayar,
                         kembalian = :kembalian,
                         metode_pembayaran = :metode,
                         keterangan_pembayaran = :keterangan,
                         status_pembayaran = 'Lunas',
                         tanggal_transaksi = NOW()
                     WHERE id = :id"
                );
                $upd->execute([
                    'user_id'      => $userId,
                    'subtotal'     => $ringkasan['subtotal'],
                    'persen_pajak' => $ringkasan['persen_pajak'],
                    'pajak'        => $ringkasan['pajak'],
                    'diskon'       => $ringkasan['diskon'],
                    'total_bayar'  => $ringkasan['total_bayar'],
                    'uang_bayar'   => $hasilBayar['uang_bayar'],
                    'kembalian'    => $hasilBayar['kembalian'],
                    'metode'       => $pembayaranObj->getNamaMetode(),
                    'keterangan'   => $hasilBayar['keterangan'],
                    'id'           => $transaksiId,
                ]);
            } else {
                $kodeTransaksi = $this->generateKodeTransaksi();
                $ins = $this->db->prepare(
                    "INSERT INTO transaksi (kode_transaksi, pesanan_id, user_id, subtotal, persen_pajak, pajak, diskon, total_bayar, uang_bayar, kembalian, metode_pembayaran, keterangan_pembayaran, status_pembayaran, tanggal_transaksi)
                     VALUES (:kode, :pesanan_id, :user_id, :subtotal, :persen_pajak, :pajak, :diskon, :total_bayar, :uang_bayar, :kembalian, :metode, :keterangan, 'Lunas', NOW())"
                );
                $ins->execute([
                    'kode'         => $kodeTransaksi,
                    'pesanan_id'   => $pesananId,
                    'user_id'      => $userId,
                    'subtotal'     => $ringkasan['subtotal'],
                    'persen_pajak' => $ringkasan['persen_pajak'],
                    'pajak'        => $ringkasan['pajak'],
                    'diskon'       => $ringkasan['diskon'],
                    'total_bayar'  => $ringkasan['total_bayar'],
                    'uang_bayar'   => $hasilBayar['uang_bayar'],
                    'kembalian'    => $hasilBayar['kembalian'],
                    'metode'       => $pembayaranObj->getNamaMetode(),
                    'keterangan'   => $hasilBayar['keterangan'],
                ]);
                $transaksiId = (int)$this->db->lastInsertId();
            }

            if ($selesaikanPesanan) {
                $updPesanan = $this->db->prepare("UPDATE pesanan SET status_pesanan = 'Completed' WHERE id = :pid");
                $updPesanan->execute(['pid' => $pesananId]);
            }

            $this->db->commit();

            return [
                'success'        => true,
                'message'        => 'Pembayaran transaksi ' . $kodeTransaksi . ' berhasil dicatat (Lunas).',
                'transaksi_id'   => $transaksiId,
                'kode_transaksi' => $kodeTransaksi,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['success' => false, 'message' => 'Gagal memproses pembayaran: ' . $e->getMessage()];
        }
    }

    public function updateTransaksi(int $id, array $data): bool
    {
        $existing = $this->findById($id);
        if (!$existing) {
            $this->addError('Transaksi tidak ditemukan.');
            return false;
        }

        if (!$this->validate($data, $id)) {
            return false;
        }

        $statusBayar = (string)($data['status_pembayaran'] ?? 'Belum Lunas');
        if (!in_array($statusBayar, ['Belum Lunas', 'Lunas', 'Dibatalkan'], true)) {
            $this->addError('Status pembayaran tidak valid.');
            return false;
        }

        $metode = (string)$data['metode_pembayaran'];
        $diskonInput = max(0.0, (float)($data['diskon'] ?? 0));
        $uangBayarInput = max(0.0, (float)($data['uang_bayar'] ?? 0));
        $keterangan = trim((string)($data['keterangan_pembayaran'] ?? ''));

        $pembayaranObj = MetodePembayaran::buat($metode, (float)$existing['persen_pajak']);
        $ringkasan = $pembayaranObj->hitungRingkasan((float)$existing['subtotal'], $diskonInput);

        if ($diskonInput > ($ringkasan['subtotal'] + $ringkasan['pajak'])) {
            $this->addError('Diskon tidak boleh melebihi subtotal + pajak.');
            return false;
        }

        $uangBayarFinal = $uangBayarInput;
        $kembalianFinal = 0.0;

        if ($statusBayar === 'Lunas') {
            $hasilBayar = $pembayaranObj->prosesPembayaran($ringkasan['total_bayar'], $uangBayarInput, $keterangan);
            if (!$hasilBayar['valid']) {
                $this->addError($hasilBayar['message']);
                return false;
            }
            $uangBayarFinal = $hasilBayar['uang_bayar'];
            $kembalianFinal = $hasilBayar['kembalian'];
            $keterangan = $hasilBayar['keterangan'];
        } elseif ($statusBayar === 'Belum Lunas') {
            $uangBayarFinal = 0.0;
            $kembalianFinal = 0.0;
        }

        $stmt = $this->db->prepare(
            'UPDATE transaksi
             SET diskon = :diskon,
                 pajak = :pajak,
                 total_bayar = :total_bayar,
                 uang_bayar = :uang_bayar,
                 kembalian = :kembalian,
                 metode_pembayaran = :metode,
                 keterangan_pembayaran = :keterangan,
                 status_pembayaran = :status_bayar
             WHERE id = :id'
        );

        return $stmt->execute([
            'diskon'       => $ringkasan['diskon'],
            'pajak'        => $ringkasan['pajak'],
            'total_bayar'  => $ringkasan['total_bayar'],
            'uang_bayar'   => $uangBayarFinal,
            'kembalian'    => $kembalianFinal,
            'metode'       => $pembayaranObj->getNamaMetode(),
            'keterangan'   => $keterangan !== '' ? $keterangan : null,
            'status_bayar' => $statusBayar,
            'id'           => $id,
        ]);
    }

    public function getDashboardStats(): array
    {
        $totalMenu = (int)$this->db->query('SELECT COUNT(*) FROM menu')->fetchColumn();
        $menuTersedia = (int)$this->db->query("SELECT COUNT(*) FROM menu WHERE status_ketersediaan = 'tersedia'")->fetchColumn();
        $totalTransaksi = (int)$this->db->query('SELECT COUNT(*) FROM transaksi')->fetchColumn();
        $transaksiLunas = (int)$this->db->query("SELECT COUNT(*) FROM transaksi WHERE status_pembayaran = 'Lunas'")->fetchColumn();
        $totalPenjualan = (float)$this->db->query("SELECT COALESCE(SUM(total_bayar), 0) FROM transaksi WHERE status_pembayaran = 'Lunas'")->fetchColumn();
        $pesananHariIni = (int)$this->db->query('SELECT COUNT(*) FROM pesanan WHERE DATE(tanggal_pesanan) = CURDATE()')->fetchColumn();
        $pesananAktif = (int)$this->db->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan != 'Completed'")->fetchColumn();
        $penjualanHariIni = (float)$this->db->query("SELECT COALESCE(SUM(total_bayar), 0) FROM transaksi WHERE status_pembayaran = 'Lunas' AND DATE(tanggal_transaksi) = CURDATE()")->fetchColumn();

        return [
            'total_menu'         => $totalMenu,
            'menu_tersedia'      => $menuTersedia,
            'total_transaksi'    => $totalTransaksi,
            'transaksi_lunas'    => $transaksiLunas,
            'total_penjualan'    => $totalPenjualan,
            'pesanan_hari_ini'   => $pesananHariIni,
            'pesanan_aktif'      => $pesananAktif,
            'penjualan_hari_ini' => $penjualanHariIni,
        ];
    }

    public function getDailySalesLast7Days(): array
    {
        $sql = "SELECT DATE(tanggal_transaksi) AS tgl,
                       COALESCE(SUM(total_bayar), 0) AS total,
                       COUNT(*) AS jumlah
                FROM transaksi
                WHERE status_pembayaran = 'Lunas'
                  AND DATE(tanggal_transaksi) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                GROUP BY DATE(tanggal_transaksi)
                ORDER BY tgl ASC";
        $rows = $this->db->query($sql)->fetchAll();

        $byDate = [];
        foreach ($rows as $row) {
            $byDate[$row['tgl']] = $row;
        }

        $result = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $result[] = [
                'tanggal' => $date,
                'label'   => date('d/m', strtotime($date)),
                'total'   => (float)($byDate[$date]['total'] ?? 0),
                'jumlah'  => (int)($byDate[$date]['jumlah'] ?? 0),
            ];
        }

        return $result;
    }

    public function getReportSummaryByPeriod(string $startDate, string $endDate, string $metode = '', string $status = 'Lunas'): array
    {
        $sql = 'SELECT COUNT(*) AS jumlah_transaksi,
                       COALESCE(SUM(subtotal), 0) AS total_subtotal,
                       COALESCE(SUM(pajak), 0) AS total_pajak,
                       COALESCE(SUM(diskon), 0) AS total_diskon,
                       COALESCE(SUM(total_bayar), 0) AS total_penjualan
                FROM transaksi
                WHERE DATE(tanggal_transaksi) BETWEEN :start AND :end';
        $params = [
            'start' => $startDate,
            'end'   => $endDate,
        ];

        if (in_array($status, ['Belum Lunas', 'Lunas', 'Dibatalkan'], true)) {
            $sql .= ' AND status_pembayaran = :status';
            $params['status'] = $status;
        }

        if (in_array($metode, ['Tunai', 'Non-Tunai'], true)) {
            $sql .= ' AND metode_pembayaran = :metode';
            $params['metode'] = $metode;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row ?: [
            'jumlah_transaksi' => 0,
            'total_subtotal'   => 0,
            'total_pajak'      => 0,
            'total_diskon'     => 0,
            'total_penjualan'  => 0,
        ];
    }

    public function getMethodBreakdownByPeriod(string $startDate, string $endDate): array
    {
        $sql = "SELECT metode_pembayaran,
                       COUNT(*) AS jumlah,
                       COALESCE(SUM(total_bayar), 0) AS total
                FROM transaksi
                WHERE status_pembayaran = 'Lunas'
                  AND DATE(tanggal_transaksi) BETWEEN :start AND :end
                GROUP BY metode_pembayaran";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['start' => $startDate, 'end' => $endDate]);
        return $stmt->fetchAll();
    }

    public function getTopMenusByPeriod(string $startDate, string $endDate, int $limit = 5): array
    {
        $sql = "SELECT dp.nama_menu_snapshot,
                       SUM(dp.jumlah) AS total_terjual,
                       SUM(dp.subtotal) AS total_pendapatan
                FROM detail_pesanan dp
                INNER JOIN pesanan p ON p.id = dp.pesanan_id
                INNER JOIN transaksi t ON t.pesanan_id = p.id
                WHERE t.status_pembayaran = 'Lunas'
                  AND DATE(t.tanggal_transaksi) BETWEEN :start AND :end
                GROUP BY dp.nama_menu_snapshot
                ORDER BY total_terjual DESC, total_pendapatan DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':start', $startDate);
        $stmt->bindValue(':end', $endDate);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
