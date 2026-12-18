<?php
$pesan = "";

// Buat folder 'uploads/arsip' secara otomatis jika belum ada di dalam project Laragon Anda
$target_dir = "uploads/arsip/";
if (!file_exists($target_dir)) {
    mkdir($target_dir, 0777, true);
}

// Fungsi mengubah ukuran byte menjadi KB / MB
if (!function_exists('formatSizeUnits')) {
    function formatSizeUnits($bytes) {
        if ($bytes >= 1048576) { return number_format($bytes / 1048576, 2) . ' MB'; }
        elseif ($bytes >= 1024) { return number_format($bytes / 1024, 2) . ' KB'; }
        elseif ($bytes > 1) { return $bytes . ' bytes'; }
        return '0 bytes';
    }
}

// ==========================================
// 1. LOGIKA HAPUS FILE
// ==========================================
if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    // Cari nama file di database untuk dihapus fisik filenya
    $q_cari = mysqli_query($conn, "SELECT nama_file, nama_asli FROM arsip_file WHERE id = '$id_hapus'");
    $data_file = mysqli_fetch_assoc($q_cari);
    
    if($data_file) {
        $nama_arsip_del = $data_file['nama_asli'] ?? ($data_file['nama_file'] ?? "ID $id_hapus");
        $path_file = $target_dir . $data_file['nama_file'];
        // Hapus file fisik jika ada di folder
        if (file_exists($path_file)) {
            unlink($path_file);
        }
        
        // Hapus data dari database
        mysqli_query($conn, "DELETE FROM arsip_file WHERE id = '$id_hapus'");

        if (function_exists('catat_log')) {
            catat_log($conn, 'Arsip Dokumen Dihapus', "Dokumen '$nama_arsip_del' berhasil dihapus dari arsip.", 'danger', 'Arsip Dokumen', 'HAPUS', 'index.php?page=arsip');
        }

        $_SESSION['swal_flash'] = ['type' => 'success', 'title' => 'Berhasil!', 'text' => 'File berhasil dihapus dari arsip!']; header("Location: index.php?page=arsip"); exit;
    }
}

// ==========================================
// 2. LOGIKA UPLOAD FILE BARU
// ==========================================
if (isset($_POST['upload'])) {
    $nama_asli = $_FILES['file_arsip']['name'];
    $tmp_file  = $_FILES['file_arsip']['tmp_name'];
    $ukuran    = $_FILES['file_arsip']['size'];
    
    $file_ext = strtolower(pathinfo($nama_asli, PATHINFO_EXTENSION));
    $ekstensi_diizinkan = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];

    if (in_array($file_ext, $ekstensi_diizinkan)) {
        if ($ukuran <= 5000000) { // Maksimal 5MB
            // Buat nama baru agar tidak bentrok jika ada file bernama sama
            $nama_file_baru = time() . '_' . rand(100,999) . '.' . $file_ext;
            
            if (move_uploaded_file($tmp_file, $target_dir . $nama_file_baru)) {
                mysqli_query($conn, "INSERT INTO arsip_file (nama_file, nama_asli, tipe_file, ukuran) 
                                     VALUES ('$nama_file_baru', '$nama_asli', '$file_ext', '$ukuran')");
                if (function_exists('catat_log')) {
                    catat_log($conn, 'Arsip Dokumen Diunggah', "Dokumen '$nama_asli' (" . formatSizeUnits($ukuran) . ") berhasil diunggah ke arsip.", 'success', 'Arsip Dokumen', 'UPLOAD', 'index.php?page=arsip');
                }
                $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3'>
                            File <b>$nama_asli</b> berhasil diunggah ke arsip!
                            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                          </div>";
            } else {
                $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal memindahkan file ke folder tujuan. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            }
        } else {
            $pesan = "<div class='alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3'>Ukuran file terlalu besar! Maksimal 5 MB. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        }
    } else {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Ekstensi <b>.$file_ext</b> tidak diizinkan! Hanya PDF, Word, Excel, atau Gambar. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}
// ==========================================
// 3. FILTER PENCARIAN (TANGGAL, BULAN, TAHUN, NAMA DOKUMEN)
// ==========================================
$daftar_bulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$cari      = isset($_GET['cari']) ? trim(mysqli_real_escape_string($conn, $_GET['cari'])) : '';
$f_tanggal = isset($_GET['tanggal']) ? trim(mysqli_real_escape_string($conn, $_GET['tanggal'])) : '';
$f_bulan   = isset($_GET['bulan']) ? (int)$_GET['bulan'] : 0;
$f_tahun   = isset($_GET['tahun']) ? (int)$_GET['tahun'] : 0;

$where = [];
if (!empty($cari)) {
    $where[] = "(nama_asli LIKE '%$cari%' OR nama_file LIKE '%$cari%' OR tipe_file LIKE '%$cari%')";
}
if (!empty($f_tanggal)) {
    $where[] = "DATE(tanggal_upload) = '$f_tanggal'";
}
if ($f_bulan > 0 && $f_bulan <= 12) {
    $where[] = "MONTH(tanggal_upload) = '$f_bulan'";
}
if ($f_tahun > 0) {
    $where[] = "YEAR(tanggal_upload) = '$f_tahun'";
}
$where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$limit = 20;
$cur_page = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$q_count = mysqli_query($conn, "SELECT COUNT(*) as total FROM arsip_file $where_sql");
$total_data = (int)(mysqli_fetch_assoc($q_count)['total'] ?? 0);
$total_pages = ceil($total_data / $limit);
$offset = ($cur_page - 1) * $limit;

$tampil = mysqli_query($conn, "SELECT * FROM arsip_file $where_sql ORDER BY id DESC LIMIT $limit OFFSET $offset");
$is_filtered = (!empty($cari) || !empty($f_tanggal) || !empty($f_bulan) || !empty($f_tahun));
?>

<style>
    .lv-card { border-radius: 0.75rem; border: 1px solid #E5E7EB; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06); }
    .lv-thead th { background-color: #F9FAFB !important; color: #6B7280 !important; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; padding-top: 0.75rem; padding-bottom: 0.75rem; border-top: 1px solid #E5E7EB; border-bottom: 1px solid #E5E7EB !important; }
    .lv-tbody td { padding: 1rem 0.75rem; color: #374151; font-size: 0.875rem; border-bottom: 1px solid #E5E7EB; vertical-align: middle; }
    .lv-btn-dark { background-color: #111827; color: white; border-radius: 0.375rem; padding: 0.5rem 1rem; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; border: none;}
    .lv-btn-dark:hover { background-color: #374151; color: white; }
    .lv-btn-outline { background-color: #ffffff; color: #374151; border: 1px solid #D1D5DB; border-radius: 0.375rem; padding: 0.5rem 1rem; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); }
    .lv-btn-outline:hover { background-color: #F9FAFB; color: #111827; }
    .lv-input { border-radius: 0.375rem; border: 1px solid #D1D5DB; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); font-size: 0.875rem; padding: 0.5rem 0.75rem; width: 100%; }
    .lv-input:focus { border-color: #6366F1; box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2); outline: none; }
    .lv-action-btn { color: #9CA3AF; transition: color 0.2s; padding: 0.25rem; background: none; border: none; }
    .lv-action-btn:hover { color: #111827; }
    .lv-action-btn.delete:hover { color: #EF4444; }
    .lv-action-btn.preview:hover { color: #3B82F6; }
    .lv-action-btn.download:hover { color: #10B981; }
    
    .file-icon { width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 8px; font-weight: bold; font-size: 0.7rem; color: white; }
    .icon-pdf { background-color: #EF4444; } /* Merah PDF */
    .icon-word { background-color: #3B82F6; } /* Biru Word */
    .icon-excel { background-color: #10B981; } /* Hijau Excel */
    .icon-img { background-color: #8B5CF6; } /* Ungu Image */
</style>

<div class="container-fluid py-4 px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold m-0" style="color: #111827; font-size: 1.5rem;">Arsip File Dokumen</h3>
            <p class="mt-1 mb-0" style="color: #6B7280; font-size: 0.875rem;">Simpan, kelola, dan pratinjau dokumen penting pendukung kegiatan.</p>
        </div>
    </div>

    <?= $pesan; ?>

    <div class="card lv-card bg-white mb-4">
        <div class="card-body p-4">
            <form method="POST" action="" enctype="multipart/form-data" class="d-flex align-items-end gap-3">
                <div class="flex-grow-1">
                    <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Upload File Dokumen Baru</label>
                    <input type="file" name="file_arsip" class="form-control lv-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" required>
                    <small class="text-muted d-block mt-2" style="font-size: 0.75rem;">Format diizinkan: PDF, Word, Excel, JPG, PNG (Maks 5 MB).</small>
                </div>
                <div>
                    <button type="submit" name="upload" class="lv-btn-dark d-flex align-items-center py-2" style="height: 42px; margin-bottom: 24px;">
                        <i data-feather="upload-cloud" class="me-2" style="width:16px;"></i> Unggah File
                    </button>
                </div>
            </form>
        </div>
    </div>

    
    <!-- FILTER PENCARIAN TANGGAL, BULAN, TAHUN & NAMA -->
    <div class="card lv-card bg-white mb-4 border shadow-sm">
        <div class="card-body p-3">
            <form method="GET" action="index.php" class="row g-2 align-items-end">
                <input type="hidden" name="page" value="arsip">
                
                <div class="col-lg-4 col-md-6">
                    <label class="form-label fw-semibold text-dark small mb-1">
                        <i class="fa-solid fa-magnifying-glass me-1 text-primary"></i> Cari Nama / Kata Kunci
                    </label>
                    <input type="text" name="cari" class="form-control lv-input" placeholder="Nama dokumen asli, format file (pdf/word/excel/jpg)..." value="<?= htmlspecialchars($cari); ?>">
                </div>

                <div class="col-lg-2 col-md-3 col-6">
                    <label class="form-label fw-semibold text-dark small mb-1">
                        <i class="fa-regular fa-calendar me-1 text-primary"></i> Tanggal
                    </label>
                    <input type="date" name="tanggal" class="form-control lv-input" value="<?= htmlspecialchars($f_tanggal); ?>">
                </div>

                <div class="col-lg-2 col-md-3 col-6">
                    <label class="form-label fw-semibold text-dark small mb-1">
                        <i class="fa-solid fa-calendar-days me-1 text-primary"></i> Bulan
                    </label>
                    <select name="bulan" class="form-select lv-input">
                        <option value="">Semua Bulan</option>
                        <?php foreach ($daftar_bulan as $m_num => $m_name): ?>
                            <option value="<?= $m_num; ?>" <?= ($f_bulan == $m_num) ? 'selected' : ''; ?>>
                                <?= $m_name; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-3 col-6">
                    <label class="form-label fw-semibold text-dark small mb-1">
                        <i class="fa-solid fa-calendar-week me-1 text-primary"></i> Tahun
                    </label>
                    <select name="tahun" class="form-select lv-input">
                        <option value="">Semua Tahun</option>
                        <?php 
                        $thn_skr = date('Y') + 1;
                        for ($y = $thn_skr; $y >= 2023; $y--): 
                        ?>
                            <option value="<?= $y; ?>" <?= ($f_tahun == $y) ? 'selected' : ''; ?>>
                                <?= $y; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6 col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary lv-btn-primary flex-grow-1 d-flex align-items-center justify-content-center" style="height: 38px;">
                        <i class="fa-solid fa-filter me-1"></i> Filter
                    </button>
                    <?php if ($is_filtered): ?>
                        <a href="index.php?page=arsip" class="btn btn-outline-secondary lv-btn-outline d-flex align-items-center justify-content-center" style="height: 38px;" title="Reset Filter">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($is_filtered): ?>
                <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="small text-muted">
                        <i class="fa-solid fa-circle-info text-primary me-1"></i>
                        Menampilkan hasil filter: 
                        <?php if (!empty($cari)): ?><strong>"<?= htmlspecialchars($cari); ?>"</strong> <?php endif; ?>
                        <?php if (!empty($f_tanggal)): ?> tanggal <strong><?= date('d M Y', strtotime($f_tanggal)); ?></strong><?php endif; ?>
                        <?php if ($f_bulan > 0): ?> bulan <strong><?= $daftar_bulan[$f_bulan] ?? $f_bulan; ?></strong><?php endif; ?>
                        <?php if ($f_tahun > 0): ?> tahun <strong><?= $f_tahun; ?></strong><?php endif; ?>
                        — Ditemukan <b><?= $total_data; ?></b> data.
                    </div>
                    <a href="index.php?page=arsip" class="small text-danger text-decoration-none fw-semibold">
                        <i class="fa-solid fa-xmark me-1"></i> Hapus Filter
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card lv-card bg-white mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-borderless align-middle mb-0">
                    <thead class="lv-thead">
                        <tr>
                            <th class="ps-4">Tipe</th>
                            <th>Nama Dokumen</th>
                            <th>Ukuran</th>
                            <th>Tanggal Diunggah</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="lv-tbody">
                        <?php
                        // Query telah dieksekusi di atas bersama filter pencarian
                        while($data = mysqli_fetch_array($tampil)):
                            
                            // Logika Warna Icon berdasarkan Ekstensi
                            $ext = $data['tipe_file'];
                            $icon_class = 'icon-img';
                            if ($ext == 'pdf') $icon_class = 'icon-pdf';
                            else if ($ext == 'doc' || $ext == 'docx') $icon_class = 'icon-word';
                            else if ($ext == 'xls' || $ext == 'xlsx') $icon_class = 'icon-excel';
                            
                            $file_path = $target_dir . $data['nama_file'];
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="file-icon <?= $icon_class; ?> shadow-sm">
                                    <?= strtoupper($ext); ?>
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold text-truncate" style="color: #111827; max-width: 250px;" title="<?= $data['nama_asli']; ?>">
                                    <?= $data['nama_asli']; ?>
                                </div>
                            </td>
                            <td style="color: #6B7280;"><?= formatSizeUnits($data['ukuran']); ?></td>
                            <td style="color: #6B7280; font-size: 0.8rem;"><?= date('d M Y, H:i', strtotime($data['tanggal_upload'])); ?> WIB</td>
                            <td class="text-end pe-4 text-nowrap">
                                <div class="btn-action-group justify-content-end">
                                    <a href="<?= $file_path; ?>" target="_blank" class="btn-action-pill btn-action-view" title="Preview / Lihat">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    <a href="<?= $file_path; ?>" download="<?= $data['nama_asli']; ?>" class="btn-action-pill btn-action-download" title="Unduh File">
                                        <i class="fa-solid fa-download"></i>
                                    </a>
                                    <a href="index.php?page=arsip&hapus=<?= $data['id']; ?>" class="btn-action-pill btn-action-delete" title="Hapus Dokumen" onclick="return confirm('Yakin ingin menghapus file <?= $data['nama_asli']; ?>?');">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        
                                                <?php if($total_data == 0): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5" style="color: #6B7280;">
                                <?php if ($is_filtered): ?>
                                    <i class="fa-solid fa-filter-circle-xmark fa-2x mb-2 d-block opacity-50"></i>
                                    Tidak ada dokumen arsip yang sesuai dengan kriteria filter.
                                    <div class="mt-2">
                                        <a href="index.php?page=arsip" class="btn btn-sm btn-outline-secondary">Reset Filter</a>
                                    </div>
                                <?php else: ?>
                                    Belum ada dokumen yang diarsipkan.
                                <?php endif; ?>
                            </td>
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