<?php
$pesan = "";

// ==========================================
// 1. LOGIKA SIMPAN TRANSAKSI (SINKRON KE STOK)
// ==========================================
if (isset($_POST['simpan_transaksi'])) {
    $tgl    = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $kode   = mysqli_real_escape_string($conn, $_POST['kode_barang']);
    $jenis  = mysqli_real_escape_string($conn, $_POST['jenis_transaksi']);
    $qty    = (int)$_POST['jumlah'];
    $ket    = mysqli_real_escape_string($conn, $_POST['keterangan']);

    // Mulai Database Transaction agar data konsisten
    mysqli_begin_transaction($conn);

    try {
        // A. Masukkan ke tabel transaksi_barang
        mysqli_query($conn, "INSERT INTO transaksi_barang (tanggal, kode_barang, jenis_transaksi, jumlah, keterangan) 
                             VALUES ('$tgl', '$kode', '$jenis', '$qty', '$ket')");

        // B. Update stok di tabel stok_barang
        if ($jenis == 'masuk') {
            mysqli_query($conn, "UPDATE stok_barang SET jumlah_stok = jumlah_stok + $qty WHERE kode_barang = '$kode'");
        } else {
            // Cek dulu apakah stok cukup jika barang keluar
            $cek_stok = mysqli_query($conn, "SELECT jumlah_stok FROM stok_barang WHERE kode_barang = '$kode'");
            $s = mysqli_fetch_assoc($cek_stok);
            if ($s['jumlah_stok'] < $qty) {
                throw new Exception("Stok tidak mencukupi untuk pengeluaran ini!");
            }
            mysqli_query($conn, "UPDATE stok_barang SET jumlah_stok = jumlah_stok - $qty WHERE kode_barang = '$kode'");
        }

        mysqli_commit($conn);
        if (function_exists('catat_log')) {
            $q_nb = mysqli_query($conn, "SELECT nama_barang, satuan FROM stok_barang WHERE kode_barang = '$kode'");
            $d_nb = mysqli_fetch_assoc($q_nb);
            $nama_brg_trx = $d_nb['nama_barang'] ?? $kode;
            $sat_trx = $d_nb['satuan'] ?? 'unit';
            $judul_trx = ($jenis == 'masuk') ? "Barang Masuk Dicatat" : "Barang Keluar Dicatat";
            $tipe_trx  = ($jenis == 'masuk') ? "success" : "warning";
            $aksi_trx  = ($jenis == 'masuk') ? "MASUK" : "KELUAR";
            $pesan_trx = "Transaksi barang $jenis: '$nama_brg_trx' (Kode: $kode) sebanyak $qty $sat_trx. Ket: " . ($ket ?: '-');
            catat_log($conn, $judul_trx, $pesan_trx, $tipe_trx, 'Mutasi Barang', $aksi_trx, 'index.php?page=barang');
        }
        $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                    Transaksi berhasil dicatat dan stok telah diperbarui!
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                    Gagal: " . $e->getMessage() . "
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
    }
}

// ==========================================
// 2. LOGIKA FILTER & PENCARIAN
// ==========================================
$tgl_awal  = $_GET['tgl_awal'] ?? date('Y-m-01'); // Default awal bulan ini
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-d');
$search_kode = $_GET['search_kode'] ?? '';

$where = "WHERE t.tanggal BETWEEN '$tgl_awal' AND '$tgl_akhir'";
if (!empty($search_kode)) {
    $where .= " AND t.kode_barang LIKE '%$search_kode%'";
}

// ==========================================
// 3. HITUNG RINGKASAN (SUMMARY)
// ==========================================
$sum_masuk = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(jumlah) as total FROM transaksi_barang t $where AND jenis_transaksi='masuk'"))['total'] ?? 0;
$sum_keluar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(jumlah) as total FROM transaksi_barang t $where AND jenis_transaksi='keluar'"))['total'] ?? 0;
?>

<style>
    .lv-card { border-radius: 0.75rem; border: 1px solid #E5E7EB; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06); }
    .lv-thead th { background-color: #F9FAFB !important; color: #6B7280 !important; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; padding-top: 0.75rem; padding-bottom: 0.75rem; border-top: 1px solid #E5E7EB; border-bottom: 1px solid #E5E7EB !important; }
    .lv-tbody td { padding: 1rem 0.75rem; color: #374151; font-size: 0.875rem; border-bottom: 1px solid #E5E7EB; vertical-align: middle; }
    .lv-btn-dark { background-color: #111827; color: white; border-radius: 0.375rem; padding: 0.5rem 1rem; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; border: none;}
    .lv-btn-dark:hover { background-color: #374151; color: white; }
    .lv-btn-outline { background-color: #ffffff; color: #374151; border: 1px solid #D1D5DB; border-radius: 0.375rem; padding: 0.5rem 1rem; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); }
    .lv-btn-outline:hover { background-color: #F9FAFB; color: #111827; }
    .lv-badge { padding: 0.25rem 0.75rem; border-radius: 9999px; font-weight: 600; font-size: 0.75rem; display: inline-flex; align-items: center;}
    .lv-input { border-radius: 0.375rem; border: 1px solid #D1D5DB; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); font-size: 0.875rem; padding: 0.5rem 0.75rem; width: 100%; }
    .lv-input:focus { border-color: #6366F1; box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2); outline: none; }
    .modal-content.lv-modal { border-radius: 1rem; border: none; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); overflow: hidden; }
    .lv-modal-header { background-color: #ffffff; border-bottom: 1px solid #E5E7EB; padding: 1.25rem 1.5rem; }
    .lv-modal-footer { background-color: #F9FAFB; border-top: 1px solid #E5E7EB; padding: 1rem 1.5rem; }
</style>

<div class="container-fluid py-4 px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold m-0" style="color: #111827; font-size: 1.5rem;">Log Mutasi Barang</h3>
            <p class="mt-1 mb-0" style="color: #6B7280; font-size: 0.875rem;">Monitoring transaksi masuk dan keluar inventaris secara real-time.</p>
        </div>
        <button type="button" class="lv-btn-dark d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#modalTransaksi">
            <i data-feather="plus" class="me-2" style="width: 16px;"></i> Catat Transaksi
        </button>
    </div>

    <?= $pesan; ?>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card lv-card border-0 bg-success bg-opacity-10 p-4" style="border: 1px solid #A7F3D0 !important;">
                <div class="d-flex align-items-center">
                    <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 48px; height: 48px;">
                        <i data-feather="download"></i>
                    </div>
                    <div>
                        <h6 class="mb-1 fw-bold text-success" style="font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.05em;">Total Barang Masuk</h6>
                        <h3 class="mb-0 fw-bold text-success" style="font-size: 1.75rem;"><?= $sum_masuk; ?> <span class="fw-medium" style="font-size: 0.875rem;">Unit/Pcs</span></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card lv-card border-0 bg-danger bg-opacity-10 p-4" style="border: 1px solid #FECACA !important;">
                <div class="d-flex align-items-center">
                    <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 48px; height: 48px;">
                        <i data-feather="upload"></i>
                    </div>
                    <div>
                        <h6 class="mb-1 fw-bold text-danger" style="font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.05em;">Total Barang Keluar</h6>
                        <h3 class="mb-0 fw-bold text-danger" style="font-size: 1.75rem;"><?= $sum_keluar; ?> <span class="fw-medium" style="font-size: 0.875rem;">Unit/Pcs</span></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card lv-card mb-4 bg-white">
        <div class="card-body p-4">
            <form method="GET" action="index.php" class="row g-3 align-items-end">
                <input type="hidden" name="page" value="barang">
                <div class="col-md-3">
                    <label class="form-label fw-medium" style="color: #374151; font-size: 0.8rem;">Dari Tanggal</label>
                    <input type="date" name="tgl_awal" class="form-control lv-input py-2" value="<?= $tgl_awal; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-medium" style="color: #374151; font-size: 0.8rem;">Sampai Tanggal</label>
                    <input type="date" name="tgl_akhir" class="form-control lv-input py-2" value="<?= $tgl_akhir; ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-medium" style="color: #374151; font-size: 0.8rem;">Cari Kode Barang</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0" style="border-color: #D1D5DB;"><i data-feather="search" style="width: 14px; color: #9CA3AF;"></i></span>
                        <input type="text" name="search_kode" class="form-control lv-input border-start-0 ps-0 py-2" placeholder="Contoh: HW-0001" value="<?= $search_kode; ?>">
                    </div>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="lv-btn-outline py-2 d-flex align-items-center justify-content-center">
                        <i data-feather="filter" class="me-2" style="width:14px;"></i> Tampilkan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card lv-card bg-white mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-borderless align-middle mb-0">
                    <thead class="lv-thead">
                        <tr>
                            <th class="ps-4">Tanggal</th>
                            <th>Item / Perangkat</th>
                            <th>Kode</th>
                            <th>Jenis Transaksi</th>
                            <th>Jumlah</th>
                            <th class="pe-4">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="lv-tbody">
                        <?php
                        $query = "SELECT t.*, s.nama_barang, s.satuan 
                                  FROM transaksi_barang t 
                                  JOIN stok_barang s ON t.kode_barang = s.kode_barang 
                                  $where ORDER BY t.tanggal DESC, t.id DESC";
                        $res = mysqli_query($conn, $query);
                        while($row = mysqli_fetch_assoc($res)):
                            // Logika Styling Badge
                            if($row['jenis_transaksi'] == 'masuk'){
                                $badge_class = 'bg-success bg-opacity-10 text-success border border-success';
                                $icon = 'arrow-down-left';
                            } else {
                                $badge_class = 'bg-danger bg-opacity-10 text-danger border border-danger';
                                $icon = 'arrow-up-right';
                            }
                        ?>
                        <tr>
                            <td class="ps-4" style="color: #6B7280; font-size: 0.8rem;"><?= date('d M Y', strtotime($row['tanggal'])); ?></td>
                            <td>
                                <div class="fw-semibold" style="color: #111827;"><?= $row['nama_barang']; ?></div>
                            </td>
                            <td><span class="lv-badge bg-light text-muted border border-light" style="font-family: monospace; font-size: 0.7rem;"><?= $row['kode_barang']; ?></span></td>
                            <td>
                                <span class="lv-badge <?= $badge_class; ?>">
                                    <i data-feather="<?= $icon; ?>" style="width:12px;" class="me-1"></i> <?= strtoupper($row['jenis_transaksi']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold" style="color: #111827;">
                                    <?= $row['jumlah']; ?> <span class="fw-normal text-muted ms-1" style="font-size: 0.75rem;"><?= $row['satuan']; ?></span>
                                </div>
                            </td>
                            <td class="pe-4" style="color: #6B7280; font-size: 0.8rem;">
                                <?= $row['keterangan'] ? htmlspecialchars($row['keterangan']) : '<i class="text-muted">Tidak ada catatan</i>'; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        
                        <?php if(mysqli_num_rows($res) == 0): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5" style="color: #6B7280;">Tidak ditemukan riwayat transaksi.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTransaksi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title fw-bold m-0" style="color: #111827; font-size: 1.125rem;">Catat Mutasi Barang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4" style="background-color: #ffffff;">
                    <div class="mb-3">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Tanggal Transaksi</label>
                        <input type="date" name="tanggal" class="form-control lv-input" value="<?= date('Y-m-d'); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Pilih Barang / Perangkat</label>
                        <select name="kode_barang" class="form-select lv-input" required>
                            <option value="" selected disabled>-- Cari Barang di Inventaris --</option>
                            <?php
                            $stok_list = mysqli_query($conn, "SELECT kode_barang, nama_barang, jumlah_stok, satuan FROM stok_barang ORDER BY nama_barang ASC");
                            while($s = mysqli_fetch_assoc($stok_list)):
                            ?>
                            <option value="<?= $s['kode_barang']; ?>"><?= $s['nama_barang']; ?> (Sisa: <?= $s['jumlah_stok']; ?> <?= $s['satuan']; ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Jenis Transaksi</label>
                            <select name="jenis_transaksi" class="form-select lv-input fw-semibold" required>
                                <option value="masuk" class="text-success">BARANG MASUK (+)</option>
                                <option value="keluar" class="text-danger">BARANG KELUAR (-)</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Jumlah (Qty)</label>
                            <input type="number" name="jumlah" class="form-control lv-input" placeholder="0" min="1" required>
                        </div>
                    </div>

                    <div class="mb-1">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Keterangan / Keperluan</label>
                        <textarea name="keterangan" class="form-control lv-input" rows="2" placeholder="Contoh: Penggantian switch gedung A"></textarea>
                    </div>
                </div>
                <div class="lv-modal-footer d-flex justify-content-end gap-2">
                    <button type="button" class="lv-btn-outline m-0" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="simpan_transaksi" class="lv-btn-dark m-0">
                        Simpan Transaksi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    if(typeof feather !== 'undefined') {
        feather.replace();
    }
</script>