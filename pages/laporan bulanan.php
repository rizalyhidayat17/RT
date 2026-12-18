<?php
// Set default bulan dan tahun saat ini jika tidak ada filter yang dipilih
$bulan_pilih = $_GET['bulan'] ?? date('m');
$tahun_pilih = $_GET['tahun'] ?? date('Y');

// Array nama bulan untuk kemudahan display
$nama_bulan = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
    '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

// ==========================================
// MENGHITUNG RINGKASAN DATA (Bulan & Tahun terpilih)
// ==========================================
// 1. Total Barang Masuk
$q_masuk = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM transaksi_barang WHERE MONTH(tanggal) = '$bulan_pilih' AND YEAR(tanggal) = '$tahun_pilih' AND jenis_transaksi = 'masuk'");
$tot_masuk = mysqli_fetch_assoc($q_masuk)['total'] ?? 0;

// 2. Total Barang Keluar (Pemakaian)
$q_keluar = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM transaksi_barang WHERE MONTH(tanggal) = '$bulan_pilih' AND YEAR(tanggal) = '$tahun_pilih' AND jenis_transaksi = 'keluar'");
$tot_keluar = mysqli_fetch_assoc($q_keluar)['total'] ?? 0;

// 3. Permintaan Disetujui
$q_acc = mysqli_query($conn, "SELECT COUNT(id) as total FROM permintaan_barang WHERE MONTH(tanggal) = '$bulan_pilih' AND YEAR(tanggal) = '$tahun_pilih' AND status = 'disetujui'");
$tot_acc = mysqli_fetch_assoc($q_acc)['total'] ?? 0;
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
    
    /* Konfigurasi Khusus saat halaman di Print (Ctrl+P) */
    @media print {
        body { background: #fff !important; }
        .no-print, .sidebar, .top-navbar { display: none !important; }
        .main-content { margin: 0 !important; padding: 0 !important; width: 100% !important; }
        .lv-card { border: none !important; box-shadow: none !important; }
    }
</style>

<div class="container-fluid py-4 px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold m-0" style="color: #111827; font-size: 1.5rem;">Laporan Bulanan</h3>
            <p class="mt-1 mb-0" style="color: #6B7280; font-size: 0.875rem;">Rekapitulasi transaksi dan penggunaan barang periode <b><?= $nama_bulan[$bulan_pilih]; ?> <?= $tahun_pilih; ?></b>.</p>
        </div>
        <button type="button" class="lv-btn-outline d-flex align-items-center no-print" onclick="window.print()">
            <i data-feather="printer" class="me-2" style="width: 16px;"></i> Cetak Laporan
        </button>
    </div>

    <div class="card lv-card mb-4 bg-white no-print">
        <div class="card-body p-4">
            <form method="GET" action="index.php" class="row g-3 align-items-end">
                <input type="hidden" name="page" value="laporan">
                <div class="col-md-3">
                    <label class="form-label fw-medium" style="color: #374151; font-size: 0.8rem;">Pilih Bulan</label>
                    <select name="bulan" class="form-select lv-input py-2">
                        <?php foreach($nama_bulan as $num => $nama): ?>
                            <option value="<?= $num; ?>" <?= ($bulan_pilih == $num) ? 'selected' : ''; ?>><?= $nama; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-medium" style="color: #374151; font-size: 0.8rem;">Pilih Tahun</label>
                    <select name="tahun" class="form-select lv-input py-2">
                        <?php 
                        $thn_skr = date('Y');
                        for ($i = $thn_skr; $i >= 2024; $i--): 
                        ?>
                            <option value="<?= $i; ?>" <?= ($tahun_pilih == $i) ? 'selected' : ''; ?>><?= $i; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="lv-btn-dark py-2 d-flex align-items-center justify-content-center">
                        <i data-feather="search" class="me-2" style="width:14px;"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card lv-card border-0 bg-white p-4">
                <div class="d-flex align-items-center">
                    <div class="bg-success bg-opacity-10 text-success rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 48px; height: 48px;">
                        <i data-feather="arrow-down-left"></i>
                    </div>
                    <div>
                        <h6 class="mb-1 fw-bold text-muted" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Barang Masuk</h6>
                        <h3 class="mb-0 fw-bold" style="color: #111827; font-size: 1.5rem;"><?= $tot_masuk; ?> <span class="fw-normal text-muted" style="font-size: 0.875rem;">Unit</span></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card lv-card border-0 bg-white p-4">
                <div class="d-flex align-items-center">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 48px; height: 48px;">
                        <i data-feather="arrow-up-right"></i>
                    </div>
                    <div>
                        <h6 class="mb-1 fw-bold text-muted" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Barang Keluar</h6>
                        <h3 class="mb-0 fw-bold" style="color: #111827; font-size: 1.5rem;"><?= $tot_keluar; ?> <span class="fw-normal text-muted" style="font-size: 0.875rem;">Unit</span></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card lv-card border-0 bg-white p-4">
                <div class="d-flex align-items-center">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 48px; height: 48px;">
                        <i data-feather="check-square"></i>
                    </div>
                    <div>
                        <h6 class="mb-1 fw-bold text-muted" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Permintaan ACC</h6>
                        <h3 class="mb-0 fw-bold" style="color: #111827; font-size: 1.5rem;"><?= $tot_acc; ?> <span class="fw-normal text-muted" style="font-size: 0.875rem;">Pengajuan</span></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <h5 class="fw-bold mb-3 mt-2" style="color: #111827; font-size: 1.1rem;">Rincian Log Transaksi</h5>
    <div class="card lv-card bg-white mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-borderless align-middle mb-0">
                    <thead class="lv-thead">
                        <tr>
                            <th class="ps-4">Tanggal</th>
                            <th>Item Barang</th>
                            <th>Jenis Mutasi</th>
                            <th class="text-center">Jumlah</th>
                            <th class="pe-4">Keterangan / Tujuan</th>
                        </tr>
                    </thead>
                    <tbody class="lv-tbody">
                        <?php
                        // Hitung Total Data untuk Pagination
                        $q_count = mysqli_query($conn, "SELECT COUNT(*) as total 
                                                        FROM transaksi_barang t 
                                                        JOIN stok_barang s ON t.kode_barang = s.kode_barang 
                                                        WHERE MONTH(t.tanggal) = '$bulan_pilih' AND YEAR(t.tanggal) = '$tahun_pilih'");
                        $total_data = (int)(mysqli_fetch_assoc($q_count)['total'] ?? 0);
                        $limit = 20;
                        $cur_page = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
                        $total_pages = ceil($total_data / $limit);
                        $offset = ($cur_page - 1) * $limit;

                        $query = "SELECT t.*, s.nama_barang, s.satuan 
                                  FROM transaksi_barang t 
                                  JOIN stok_barang s ON t.kode_barang = s.kode_barang 
                                  WHERE MONTH(t.tanggal) = '$bulan_pilih' AND YEAR(t.tanggal) = '$tahun_pilih'
                                  ORDER BY t.tanggal DESC, t.id DESC 
                                  LIMIT $limit OFFSET $offset";
                        $res = mysqli_query($conn, $query);
                        
                        while($row = mysqli_fetch_assoc($res)):
                            if($row['jenis_transaksi'] == 'masuk'){
                                $text_color = 'text-success';
                                $icon = 'arrow-down-left';
                            } else {
                                $text_color = 'text-danger';
                                $icon = 'arrow-up-right';
                            }
                        ?>
                        <tr>
                            <td class="ps-4" style="color: #6B7280; font-size: 0.875rem;"><?= date('d M Y', strtotime($row['tanggal'])); ?></td>
                            <td>
                                <div class="fw-semibold" style="color: #111827;"><?= $row['nama_barang']; ?></div>
                                <div style="color: #9CA3AF; font-size: 0.75rem; font-family: monospace;"><?= $row['kode_barang']; ?></div>
                            </td>
                            <td>
                                <span class="fw-bold <?= $text_color; ?> d-flex align-items-center" style="font-size: 0.8rem;">
                                    <i data-feather="<?= $icon; ?>" style="width:14px;" class="me-1"></i> <?= strtoupper($row['jenis_transaksi']); ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="fw-bold" style="color: #111827;">
                                    <?= $row['jumlah']; ?> <span class="fw-normal text-muted ms-1" style="font-size: 0.75rem;"><?= $row['satuan']; ?></span>
                                </div>
                            </td>
                            <td class="pe-4" style="color: #6B7280; font-size: 0.875rem;">
                                <?= $row['keterangan'] ? htmlspecialchars($row['keterangan']) : '-'; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        
                        <?php if(mysqli_num_rows($res) == 0): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5" style="color: #6B7280;">Tidak ada pergerakan barang pada bulan ini.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?= render_pagination($cur_page, $total_pages, $total_data, $limit); ?>
    </div>
</div>

<script>
    if(typeof feather !== 'undefined') {
        feather.replace();
    }
</script>