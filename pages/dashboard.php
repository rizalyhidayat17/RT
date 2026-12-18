<?php
// Ambil data user dari session
$nama_user = $_SESSION['nama_lengkap'] ?? ($_SESSION['user'] ?? 'Administrator');
$role_user = $_SESSION['role'] ?? 'admin';

// Fungsi helper ambil total
function ambilTotal($conn, $query) {
    $result = @mysqli_query($conn, $query);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        return $row['total'] ?? 0;
    }
    return 0;
}

// Statistik Sistem
$total_pegawai = ambilTotal($conn, "SELECT COUNT(id) as total FROM pegawai");
$total_stok    = ambilTotal($conn, "SELECT COUNT(id) as total FROM stok_barang");
$total_stok_qty = ambilTotal($conn, "SELECT SUM(jumlah_stok) as total FROM stok_barang");
$total_arsip   = ambilTotal($conn, "SELECT COUNT(id) as total FROM arsip_file");
$total_rab     = ambilTotal($conn, "SELECT COUNT(id) as total FROM rab");
$total_nominal_rab = ambilTotal($conn, "SELECT SUM(grand_total) as total FROM rab");
$barang_masuk  = ambilTotal($conn, "SELECT SUM(jumlah) as total FROM transaksi_barang WHERE jenis_transaksi='masuk'");
$barang_keluar = ambilTotal($conn, "SELECT SUM(jumlah) as total FROM transaksi_barang WHERE jenis_transaksi='keluar'");
$total_st_vendor = ambilTotal($conn, "SELECT COUNT(id) as total FROM serah_terima");
$total_permintaan_pending = ambilTotal($conn, "SELECT COUNT(id) as total FROM permintaan_barang WHERE status='pending'");
?>

<!-- 1. HERO WELCOME BANNER (LARAVEL 11 / FILAMENT 3 MODERN SLATE) -->
<div class="card lv-card border-0 mb-4 position-relative overflow-hidden" style="background: linear-gradient(135deg, #090D16 0%, #1E293B 100%);">
    <div class="position-absolute end-0 top-0 h-100 d-none d-lg-block opacity-10 pe-5 pt-3" style="pointer-events: none;">
        <i class="fa-solid fa-layer-group" style="font-size: 11rem; color: #FFFFFF;"></i>
    </div>
    <div class="card-body p-4 p-md-5 position-relative" style="z-index: 1;">
        <div class="d-flex align-items-center gap-2 mb-2">
            <span class="badge bg-danger bg-opacity-25 text-danger border border-danger border-opacity-50 px-2.5 py-1 rounded-pill fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                <i class="fa-solid fa-bolt me-1"></i> SI-RT LARAVEL MODERN
            </span>
            <span class="text-white-50 small">• Universitas Jember</span>
        </div>
        <h2 class="fw-bold text-white mb-2" style="font-size: 1.75rem; letter-spacing: -0.02em;">
            Selamat Datang, <?= htmlspecialchars($nama_user); ?>! 👋
        </h2>
        <p class="text-white-50 mb-4" style="max-width: 620px; font-size: 0.92rem; line-height: 1.6;">
            Pantau pergerakan inventaris, pengajuan RAB pengadaan, riwayat serah terima vendor, dan alur persetujuan barang secara real-time dan terintegrasi.
        </p>
        <div class="d-flex flex-wrap gap-2">
            <a href="index.php?page=rab&act=tambah" class="btn btn-sm lv-btn-primary">
                <i class="fa-solid fa-plus me-1"></i> Buat RAB Baru
            </a>
            <a href="index.php?page=stok" class="btn btn-sm btn-outline-light rounded-3 px-3 py-2 fw-semibold" style="font-size: 0.84rem; border-color: rgba(255,255,255,0.2);">
                <i class="fa-solid fa-boxes-stacked me-1"></i> Cek Stok Barang
            </a>
            <a href="index.php?page=serah_terima" class="btn btn-sm btn-outline-light rounded-3 px-3 py-2 fw-semibold" style="font-size: 0.84rem; border-color: rgba(255,255,255,0.2);">
                <i class="fa-solid fa-truck-ramp-box me-1"></i> Serah Terima Vendor
            </a>
        </div>
    </div>
</div>

<!-- 2. STATS GRID CARDS (MODERN LARAVEL FILAMENT METRIC TILES) -->
<div class="row g-3 mb-4">
    <!-- Stat 1: Total Pegawai -->
    <div class="col-sm-6 col-xl-3">
        <div class="card lv-card h-100 p-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted fw-semibold" style="font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em;">Total Pegawai</span>
                <div class="btn-action-pill btn-action-view" style="width: 36px; height: 36px;">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>
            <div class="d-flex align-items-baseline gap-2">
                <h3 class="fw-bold mb-0 text-dark" style="font-size: 1.8rem;"><?= number_format($total_pegawai); ?></h3>
                <span class="text-muted small">orang</span>
            </div>
            <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center text-muted small" style="font-size: 0.74rem;">
                <span>Unit Kerja Terdaftar</span>
                <a href="index.php?page=pegawai" class="text-primary text-decoration-none fw-semibold">Kelola <i class="fa-solid fa-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>

    <!-- Stat 2: Master Stok Barang -->
    <div class="col-sm-6 col-xl-3">
        <div class="card lv-card h-100 p-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted fw-semibold" style="font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em;">Katalog Stok</span>
                <div class="btn-action-pill btn-action-stock" style="width: 36px; height: 36px;">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
            </div>
            <div class="d-flex align-items-baseline gap-2">
                <h3 class="fw-bold mb-0 text-dark" style="font-size: 1.8rem;"><?= number_format($total_stok); ?></h3>
                <span class="text-muted small">item (<?= number_format($total_stok_qty); ?> unit)</span>
            </div>
            <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center text-muted small" style="font-size: 0.74rem;">
                <span>Inventaris Siap Pakai</span>
                <a href="index.php?page=stok" class="text-primary text-decoration-none fw-semibold">Detail <i class="fa-solid fa-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>

    <!-- Stat 3: RAB Pengadaan -->
    <div class="col-sm-6 col-xl-3">
        <div class="card lv-card h-100 p-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted fw-semibold" style="font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em;">RAB Pengadaan</span>
                <div class="btn-action-pill btn-action-pdf" style="width: 36px; height: 36px;">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                </div>
            </div>
            <div class="d-flex align-items-baseline gap-2">
                <h3 class="fw-bold mb-0 text-dark" style="font-size: 1.8rem;"><?= number_format($total_rab); ?></h3>
                <span class="text-muted small">dokumen</span>
            </div>
            <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center text-muted small" style="font-size: 0.74rem;">
                <span class="text-success fw-bold">Rp <?= number_format($total_nominal_rab, 0, ',', '.'); ?></span>
                <a href="index.php?page=rab" class="text-primary text-decoration-none fw-semibold">RAB <i class="fa-solid fa-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>

    <!-- Stat 4: Serah Terima Vendor -->
    <div class="col-sm-6 col-xl-3">
        <div class="card lv-card h-100 p-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted fw-semibold" style="font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em;">Serah Terima Vendor</span>
                <div class="btn-action-pill btn-action-download" style="width: 36px; height: 36px;">
                    <i class="fa-solid fa-truck-ramp-box"></i>
                </div>
            </div>
            <div class="d-flex align-items-baseline gap-2">
                <h3 class="fw-bold mb-0 text-dark" style="font-size: 1.8rem;"><?= number_format($total_st_vendor); ?></h3>
                <span class="text-muted small">transaksi</span>
            </div>
            <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center text-muted small" style="font-size: 0.74rem;">
                <span>Bukti Foto Terunggah</span>
                <a href="index.php?page=serah_terima" class="text-primary text-decoration-none fw-semibold">Lihat <i class="fa-solid fa-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>
</div>

<!-- 3. SECONDARY STATS & ACTIVITY SECTION -->
<div class="row g-3">
    <!-- Mutasi Barang Masuk & Keluar -->
    <div class="col-lg-6">
        <div class="card lv-card h-100">
            <div class="card-header bg-white border-bottom p-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                    <i class="fa-solid fa-right-left text-primary"></i> Ringkasan Mutasi Barang
                </h6>
                <a href="index.php?page=barang" class="btn btn-sm lv-btn-outline py-1 px-2" style="font-size: 0.75rem;">
                    Buka Riwayat
                </a>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 text-center">
                    <div class="col-6">
                        <div class="p-3 rounded-3" style="background: #F0FDF4; border: 1px solid #DCFCE7;">
                            <div class="text-success small fw-semibold mb-1"><i class="fa-solid fa-arrow-down-left me-1"></i> Barang Masuk</div>
                            <h3 class="fw-bold text-success mb-0"><?= number_format($barang_masuk); ?></h3>
                            <span class="text-muted small">Total item masuk</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3" style="background: #FEF2F2; border: 1px solid #FEE2E2;">
                            <div class="text-danger small fw-semibold mb-1"><i class="fa-solid fa-arrow-up-right me-1"></i> Barang Keluar</div>
                            <h3 class="fw-bold text-danger mb-0"><?= number_format($barang_keluar); ?></h3>
                            <span class="text-muted small">Total item keluar</span>
                        </div>
                    </div>
                </div>
                
                <div class="mt-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small fw-semibold">Status Pengajuan Permintaan Barang</span>
                        <?php if ($total_permintaan_pending > 0): ?>
                            <span class="badge bg-warning bg-opacity-25 text-dark border border-warning">
                                <?= $total_permintaan_pending; ?> Menunggu Persetujuan
                            </span>
                        <?php else: ?>
                            <span class="badge bg-success bg-opacity-25 text-success border border-success">
                                Semua Diproses
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: 70%;" aria-valuenow="70" aria-valuemin="0" aria-valuemax="100"></div>
                        <div class="progress-bar bg-warning" role="progressbar" style="width: 30%;" aria-valuenow="30" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Shortcuts & Info Sistem -->
    <div class="col-lg-6">
        <div class="card lv-card h-100">
            <div class="card-header bg-white border-bottom p-3">
                <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                    <i class="fa-solid fa-compass text-danger"></i> Navigasi Cepat Sistem
                </h6>
            </div>
            <div class="card-body p-3">
                <div class="list-group list-group-flush">
                    <a href="index.php?page=rab" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between px-2 py-2.5 border-0 rounded-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="btn-action-pill btn-action-pdf"><i class="fa-solid fa-file-invoice-dollar"></i></span>
                            <div>
                                <div class="fw-semibold text-dark" style="font-size: 0.85rem;">RAB & HPS Pengadaan Baru</div>
                                <div class="text-muted" style="font-size: 0.72rem;">Kalkulasi PPN dinamis, multi-unit kerja & cetak PDF resmi UNEJ</div>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-muted small"></i>
                    </a>

                    <a href="index.php?page=serah_terima" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between px-2 py-2.5 border-0 rounded-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="btn-action-pill btn-action-download"><i class="fa-solid fa-camera"></i></span>
                            <div>
                                <div class="fw-semibold text-dark" style="font-size: 0.85rem;">Serah Terima Vendor & Bukti Foto</div>
                                <div class="text-muted" style="font-size: 0.72rem;">Upload multi-foto bukti pengiriman vendor & unduh langsung</div>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-muted small"></i>
                    </a>

                    <a href="index.php?page=persetujuan" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between px-2 py-2.5 border-0 rounded-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="btn-action-pill btn-action-approve"><i class="fa-solid fa-stamp"></i></span>
                            <div>
                                <div class="fw-semibold text-dark" style="font-size: 0.85rem;">Persetujuan Permintaan (ACC)</div>
                                <div class="text-muted" style="font-size: 0.72rem;">Verifikasi pemohon barang & pemotongan stok otomatis</div>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-muted small"></i>
                    </a>

                    <a href="index.php?page=laporan" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between px-2 py-2.5 border-0 rounded-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="btn-action-pill btn-action-excel"><i class="fa-solid fa-chart-pie"></i></span>
                            <div>
                                <div class="fw-semibold text-dark" style="font-size: 0.85rem;">Laporan Bulanan & Cetak</div>
                                <div class="text-muted" style="font-size: 0.72rem;">Rekapitulasi berkala mutasi stok & pengadaan barang</div>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-muted small"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
