<?php
$pesan = "";

// ==========================================
// 1. LOGIKA HAPUS DATA & BANYAK FOTO
// ==========================================
if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    // Cari data & nama file foto untuk dihapus dari penyimpanan
    $q_foto = mysqli_query($conn, "SELECT nama_vendor, nama_penerima, foto_bukti FROM serah_terima WHERE id = '$id_hapus'");
    $vendor_del = "ID $id_hapus";
    if($d_foto = mysqli_fetch_assoc($q_foto)) {
        $vendor_del = $d_foto['nama_vendor'] ?? "ID $id_hapus";
        // Cek apakah data berupa array JSON (fitur baru) atau string biasa (fitur lama)
        $foto_data = $d_foto['foto_bukti'];
        $fotos = json_decode($foto_data, true);
        if (!is_array($fotos)) {
            $fotos = [$foto_data]; 
        }

        // Hapus fisik semua foto yang berkaitan
        foreach ($fotos as $f) {
            $file_foto = "uploads/" . $f;
            if(file_exists($file_foto) && !empty($f)) {
                unlink($file_foto); 
            }
        }
    }

    try {
        mysqli_query($conn, "DELETE FROM serah_terima WHERE id = '$id_hapus'");
        if (function_exists('catat_log')) {
            catat_log($conn, 'BAST Vendor Dihapus', "Dokumentasi Serah Terima Vendor '$vendor_del' (ID: $id_hapus) berhasil dihapus.", 'danger', 'Serah Terima Vendor', 'HAPUS', 'index.php?page=serah_terima');
        }
        $_SESSION['swal_flash'] = ['type' => 'success', 'title' => 'Berhasil!', 'text' => 'Data Serah Terima beserta semua fotonya berhasil dihapus!']; header("Location: index.php?page=serah_terima"); exit;
    } catch (Exception $e) {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal menghapus data: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}

// ==========================================
// 2. LOGIKA TAMBAH DATA SERAH TERIMA
// ==========================================
if (isset($_POST['simpan_st'])) {
    $tanggal  = mysqli_real_escape_string($conn, $_POST['tanggal_terima']);
    $vendor   = mysqli_real_escape_string($conn, $_POST['nama_vendor']);
    $penerima = mysqli_real_escape_string($conn, $_POST['nama_penerima']);
    $ket      = mysqli_real_escape_string($conn, $_POST['keterangan']);
    
    // Proses Upload Multi-Foto (Mendukung banyak foto)
    $uploaded_files = [];
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $error_upload = false;

    if (isset($_FILES['foto_bukti'])) {
        $file_names  = is_array($_FILES['foto_bukti']['name']) ? $_FILES['foto_bukti']['name'] : [$_FILES['foto_bukti']['name']];
        $file_tmps   = is_array($_FILES['foto_bukti']['tmp_name']) ? $_FILES['foto_bukti']['tmp_name'] : [$_FILES['foto_bukti']['tmp_name']];
        $file_errors = is_array($_FILES['foto_bukti']['error']) ? $_FILES['foto_bukti']['error'] : [$_FILES['foto_bukti']['error']];

        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true); 
        }

        $total_files = count($file_names);
        for ($i = 0; $i < $total_files; $i++) {
            if ($file_errors[$i] === UPLOAD_ERR_OK && !empty($file_names[$i])) {
                $foto = $file_names[$i];
                $tmp  = $file_tmps[$i];
                $ext  = strtolower(pathinfo($foto, PATHINFO_EXTENSION));
                
                if (in_array($ext, $allowed)) {
                    $nama_foto = "ST_" . time() . "_" . bin2hex(random_bytes(4)) . "_" . $i . "." . $ext;
                    if (move_uploaded_file($tmp, "uploads/" . $nama_foto)) {
                        $uploaded_files[] = $nama_foto;
                    }
                } else {
                    $error_upload = true;
                }
            }
        }
    }

    if (empty($uploaded_files)) {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal: Harap lampirkan minimal 1 foto bukti (Format: JPG, JPEG, PNG, WEBP). <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } else {
        if ($error_upload) {
            $pesan = "<div class='alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3'>Beberapa file tidak terupload karena bukan format foto yang diizinkan. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        }
        $foto_json = json_encode(array_values($uploaded_files));
        try {
            mysqli_query($conn, "INSERT INTO serah_terima (tanggal_terima, nama_vendor, nama_penerima, keterangan, foto_bukti) 
                                 VALUES ('$tanggal', '$vendor', '$penerima', '$ket', '$foto_json')");
            if (function_exists('catat_log')) {
                catat_log($conn, 'Serah Terima Vendor Dicatat', "Penerimaan barang dari vendor '$vendor' oleh $penerima (" . count($uploaded_files) . " foto bukti).", 'success', 'Serah Terima Vendor', 'TAMBAH', 'index.php?page=serah_terima');
            }
            $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3'>Dokumentasi serah terima berhasil disimpan dengan <b>" . count($uploaded_files) . " foto bukti</b>! <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        } catch (Exception $e) {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal menyimpan database: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        }
    }
}

// ==========================================
// 3. LOGIKA EDIT DATA SERAH TERIMA & KELOLA FOTO
// ==========================================
if (isset($_POST['edit_st'])) {
    $id_edit  = mysqli_real_escape_string($conn, $_POST['id_st']);
    $tanggal  = mysqli_real_escape_string($conn, $_POST['tanggal_terima']);
    $vendor   = mysqli_real_escape_string($conn, $_POST['nama_vendor']);
    $penerima = mysqli_real_escape_string($conn, $_POST['nama_penerima']);
    $ket      = mysqli_real_escape_string($conn, $_POST['keterangan']);
    
    // Ambil foto yang ada saat ini dari database
    $q_cur = mysqli_query($conn, "SELECT foto_bukti FROM serah_terima WHERE id = '$id_edit'");
    $d_cur = mysqli_fetch_assoc($q_cur);
    $current_fotos = json_decode($d_cur['foto_bukti'] ?? '', true);
    if (!is_array($current_fotos)) {
        $current_fotos = !empty($d_cur['foto_bukti']) ? [$d_cur['foto_bukti']] : [];
    }

    // Cek apakah user memilih ganti semua foto lama atau mencentang foto tertentu
    $ganti_semua = isset($_POST['ganti_semua_foto']) && $_POST['ganti_semua_foto'] == '1';
    $hapus_foto  = $_POST['hapus_foto'] ?? [];
    if (!is_array($hapus_foto)) $hapus_foto = [$hapus_foto];
    
    $kept_fotos = [];
    foreach ($current_fotos as $cf) {
        if ($ganti_semua || in_array($cf, $hapus_foto)) {
            $file_del = "uploads/" . $cf;
            if (file_exists($file_del) && !empty($cf)) {
                unlink($file_del);
            }
        } else {
            $kept_fotos[] = $cf;
        }
    }

    // Upload foto tambahan jika ada
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (isset($_FILES['foto_bukti_baru'])) {
        $file_names  = is_array($_FILES['foto_bukti_baru']['name']) ? $_FILES['foto_bukti_baru']['name'] : [$_FILES['foto_bukti_baru']['name']];
        $file_tmps   = is_array($_FILES['foto_bukti_baru']['tmp_name']) ? $_FILES['foto_bukti_baru']['tmp_name'] : [$_FILES['foto_bukti_baru']['tmp_name']];
        $file_errors = is_array($_FILES['foto_bukti_baru']['error']) ? $_FILES['foto_bukti_baru']['error'] : [$_FILES['foto_bukti_baru']['error']];

        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }

        $total_files = count($file_names);
        for ($i = 0; $i < $total_files; $i++) {
            if ($file_errors[$i] === UPLOAD_ERR_OK && !empty($file_names[$i])) {
                $foto = $file_names[$i];
                $tmp  = $file_tmps[$i];
                $ext  = strtolower(pathinfo($foto, PATHINFO_EXTENSION));

                if (in_array($ext, $allowed)) {
                    $nama_foto = "ST_" . time() . "_" . bin2hex(random_bytes(4)) . "_" . $i . "." . $ext;
                    if (move_uploaded_file($tmp, "uploads/" . $nama_foto)) {
                        $kept_fotos[] = $nama_foto;
                    }
                }
            }
        }
    }

    $foto_json = json_encode(array_values($kept_fotos));
    try {
        mysqli_query($conn, "UPDATE serah_terima SET 
                             tanggal_terima = '$tanggal',
                             nama_vendor = '$vendor',
                             nama_penerima = '$penerima',
                             keterangan = '$ket',
                             foto_bukti = '$foto_json'
                             WHERE id = '$id_edit'");
        if (function_exists('catat_log')) {
            catat_log($conn, 'Serah Terima Vendor Diperbarui', "Data Serah Terima ID $id_edit (Vendor: $vendor, Penerima: $penerima) diperbarui.", 'info', 'Serah Terima Vendor', 'EDIT', 'index.php?page=serah_terima');
        }
        $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3'>Data serah terima berhasil diperbarui! Kini memiliki <b>" . count($kept_fotos) . " foto bukti</b>. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } catch (Exception $e) {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal memperbarui data: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}
// ==========================================
// 4. FILTER PENCARIAN (TANGGAL, BULAN, TAHUN, NAMA/VENDOR) - DEFAULT LIVE BULAN INI
// ==========================================
$daftar_bulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$cur_month = (int)date('m');
$cur_year  = (int)date('Y');
$nama_bulan_ini = $daftar_bulan[$cur_month];

$cari      = isset($_GET['cari']) ? trim(mysqli_real_escape_string($conn, $_GET['cari'])) : '';
$f_tanggal = isset($_GET['tanggal']) ? trim(mysqli_real_escape_string($conn, $_GET['tanggal'])) : '';
$f_bulan   = isset($_GET['bulan']) ? $_GET['bulan'] : 'live';
$f_tahun   = isset($_GET['tahun']) ? (int)$_GET['tahun'] : 0;

$where = [];
if (!empty($cari)) {
    $where[] = "(nama_vendor LIKE '%$cari%' OR nama_penerima LIKE '%$cari%' OR keterangan LIKE '%$cari%')";
}
if (!empty($f_tanggal)) {
    $where[] = "tanggal_terima = '$f_tanggal'";
}

$is_live_month = false;
if ($f_bulan === 'live') {
    $where[] = "MONTH(tanggal_terima) = '$cur_month'";
    if ($f_tahun <= 0) {
        $where[] = "YEAR(tanggal_terima) = '$cur_year'";
    }
    $is_live_month = true;
} elseif ($f_bulan === 'all') {
    $is_live_month = false;
} elseif (is_numeric($f_bulan) && (int)$f_bulan >= 1 && (int)$f_bulan <= 12) {
    $b_int = (int)$f_bulan;
    $where[] = "MONTH(tanggal_terima) = '$b_int'";
}

if ($f_tahun > 0) {
    $where[] = "YEAR(tanggal_terima) = '$f_tahun'";
}

$where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
$tampil = mysqli_query($conn, "SELECT * FROM serah_terima $where_sql ORDER BY id DESC");

$rows_st = [];
if ($tampil) {
    while ($row = mysqli_fetch_array($tampil)) {
        $rows_st[] = $row;
    }
}
$is_filtered = (!empty($cari) || !empty($f_tanggal) || $f_bulan !== 'live' || !empty($f_tahun));

// Pagination Setup (20 Data per Halaman)
$limit = 20;
$cur_page = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$total_data = count($rows_st);
$total_pages = ceil($total_data / $limit);
$offset = ($cur_page - 1) * $limit;
$rows_st_paged = array_slice($rows_st, $offset, $limit);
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
    
    /* Thumbnail Foto & Lightbox Custom */
    .foto-thumbnail-container { position: relative; width: 55px; height: 55px; cursor: pointer; transition: transform 0.2s; }
    .foto-thumbnail-container:hover { transform: scale(1.05); z-index: 10; }
    .foto-thumbnail { width: 100%; height: 100%; object-fit: cover; border-radius: 0.5rem; border: 2px solid #E5E7EB; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
    .foto-badge { position: absolute; bottom: -5px; right: -5px; background-color: #111827; color: white; border-radius: 50%; width: 22px; height: 22px; display: flex; align-items: center; justify-content: center; font-size: 0.65rem; font-weight: bold; border: 2px solid #ffffff; }
    
    .modal-lightbox .modal-content { background-color: transparent !important; box-shadow: none !important; }
    .modal-lightbox .btn-close { filter: invert(1) grayscale(100%) brightness(200%); opacity: 1; }
    .carousel-item img { border-radius: 0.5rem; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); }

    /* Multi Photo Dropzone & Preview Styles */
    .dropzone-box {
        border: 2px dashed #D1D5DB;
        background-color: #F9FAFB;
        border-radius: 0.75rem;
        padding: 1.5rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease-in-out;
    }
    .dropzone-box:hover, .dropzone-box.dragover {
        border-color: #6366F1;
        background-color: #EEF2FF;
    }
    .preview-card {
        background: #ffffff;
        border: 1px solid #E5E7EB;
        border-radius: 0.5rem;
        padding: 0.35rem;
        position: relative;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        transition: transform 0.15s;
    }
    .preview-card:hover {
        transform: translateY(-2px);
    }
    .preview-card img {
        width: 100%;
        height: 85px;
        object-fit: cover;
        border-radius: 0.35rem;
    }
    .preview-card .btn-remove {
        position: absolute;
        top: -6px;
        right: -6px;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background-color: #EF4444;
        color: white;
        border: 2px solid #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.65rem;
        cursor: pointer;
        padding: 0;
        box-shadow: 0 2px 4px rgba(0,0,0,0.15);
    }
    .preview-card .btn-remove:hover {
        background-color: #DC2626;
    }
</style>

<div class="container-fluid py-4 px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold m-0" style="color: #111827; font-size: 1.5rem;">Serah Terima Vendor</h3>
            <p class="mt-1 mb-0" style="color: #6B7280; font-size: 0.875rem;">Dokumentasi penerimaan barang masuk dari rekanan/vendor.</p>
        </div>
        <div class="d-flex gap-2">
            <!-- Tombol Tambahan untuk Serah Terima Internal -->
            <a href="index.php?page=bast_internal" class="lv-btn-outline d-flex align-items-center text-decoration-none">
                <i class="fa-solid fa-boxes-packing me-2"></i> Serah Terima Internal
            </a>
            <button type="button" class="lv-btn-dark d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#modalTambahST">
                <i class="fa-solid fa-camera me-2"></i> Tambah Penerimaan
            </button>
        </div>
    </div>

    <?= $pesan; ?>

    <!-- FILTER PENCARIAN TANGGAL, BULAN, TAHUN & NAMA -->
    <div class="card lv-card bg-white mb-4 border shadow-sm">
        <div class="card-body p-3">
            <form method="GET" action="index.php" class="row g-2 align-items-end">
                <input type="hidden" name="page" value="serah_terima">
                
                <div class="col-lg-4 col-md-6">
                    <label class="form-label fw-semibold text-dark small mb-1">
                        <i class="fa-solid fa-magnifying-glass me-1 text-primary"></i> Cari Nama / Kata Kunci
                    </label>
                    <input type="text" name="cari" class="form-control lv-input" placeholder="Nama vendor, penerima, atau keterangan..." value="<?= htmlspecialchars($cari); ?>">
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
                        <option value="live" <?= ($f_bulan === 'live') ? 'selected' : ''; ?>>Live: Bulan Ini (<?= $nama_bulan_ini; ?>)</option>
                        <option value="all" <?= ($f_bulan === 'all') ? 'selected' : ''; ?>>Semua Bulan</option>
                        <?php foreach ($daftar_bulan as $m_num => $m_name): ?>
                            <option value="<?= $m_num; ?>" <?= ((string)$f_bulan === (string)$m_num) ? 'selected' : ''; ?>>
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
                        <option value="0">Semua Tahun</option>
                        <?php 
                        $thn_skr = date('Y') + 1;
                        for ($y = $thn_skr; $y >= 2023; $y--): 
                        ?>
                            <option value="<?= $y; ?>" <?= ($f_tahun == $y || ($f_bulan === 'live' && $f_tahun <= 0 && $y == $cur_year)) ? 'selected' : ''; ?>>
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
                        <a href="index.php?page=serah_terima" class="btn btn-outline-secondary lv-btn-outline d-flex align-items-center justify-content-center" style="height: 38px;" title="Reset Filter">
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
                        <?php if ($f_bulan === 'all'): ?> semua <strong>Bulan</strong><?php elseif ($f_bulan !== 'live' && is_numeric($f_bulan) && (int)$f_bulan > 0): ?> bulan <strong><?= $daftar_bulan[(int)$f_bulan] ?? $f_bulan; ?></strong><?php endif; ?>
                        <?php if ($f_tahun > 0): ?> tahun <strong><?= $f_tahun; ?></strong><?php endif; ?>
                        — Ditemukan <b><?= count($rows_st); ?></b> data.
                    </div>
                    <a href="index.php?page=serah_terima" class="small text-danger text-decoration-none fw-semibold">
                        <i class="fa-solid fa-xmark me-1"></i> Hapus Filter
                    </a>
                </div>
            <?php elseif ($f_bulan === 'live'): ?>
                <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="small text-muted d-flex align-items-center">
                        <span class="badge bg-success bg-opacity-10 text-success border border-success me-2 px-2 py-1">
                            <i class="fa-solid fa-circle-dot me-1"></i> Live Bulan Ini (<?= $nama_bulan_ini; ?> <?= $cur_year; ?>)
                        </span>
                        <span>Otomatis berganti bulan berikutnya saat masuk bulan baru &bull; Ditemukan <b><?= count($rows_st); ?></b> data</span>
                    </div>
                    <a href="index.php?page=serah_terima&bulan=all" class="small text-primary text-decoration-none fw-semibold">
                        <i class="fa-solid fa-clock-rotate-left me-1"></i> Tampilkan Semua Riwayat Bulan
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
                            <th class="ps-4" width="80px">Bukti</th>
                            <th>Tanggal Terima</th>
                            <th>Vendor Pengirim</th>
                            <th>Penerima (Pegawai)</th>
                            <th>Keterangan / Barang</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="lv-tbody">
                        <?php
                        // Query telah dieksekusi di atas bersama filter pencarian
                        foreach($rows_st_paged as $data): 
                            // Logika parsing foto (mendukung format JSON atau format lama string biasa)
                            $foto_data = $data['foto_bukti'] ?? '';
                            $fotos = json_decode($foto_data, true);
                            if (!is_array($fotos)) {
                                $fotos = !empty($foto_data) ? [$foto_data] : []; 
                            }
                            $fotos = array_filter($fotos); // Hapus elemen kosong
                            
                            $jumlah_foto = count($fotos);
                            $foto_pertama = (!empty($fotos)) ? "uploads/" . array_values($fotos)[0] : 'assets/img/no-image.png';
                        ?>
                        <tr>
                            <td class="ps-4">
                                <?php if($jumlah_foto > 0): ?>
                                <!-- Trigger Modal Slider -->
                                <div class="foto-thumbnail-container" data-bs-toggle="modal" data-bs-target="#modalSlider<?= $data['id']; ?>" title="Klik untuk melihat <?= $jumlah_foto; ?> foto">
                                    <img src="<?= $foto_pertama; ?>" class="foto-thumbnail" alt="Bukti ST">
                                    <?php if($jumlah_foto > 1): ?>
                                        <div class="foto-badge">+<?= $jumlah_foto - 1; ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="text-muted fw-semibold mt-1" style="font-size: 0.7rem;"><?= $jumlah_foto; ?> Foto</div>
                                <?php else: ?>
                                    <img src="assets/img/no-image.png" class="foto-thumbnail" alt="No Image">
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="lv-badge bg-primary bg-opacity-10 text-primary border border-primary">
                                    <i class="fa-regular fa-calendar me-1"></i> <?= date('d M Y', strtotime($data['tanggal_terima'])); ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold" style="color: #111827;"><i class="fa-solid fa-truck-moving text-muted me-1"></i> <?= htmlspecialchars($data['nama_vendor']); ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold" style="color: #374151;"><i class="fa-solid fa-user-check text-muted me-1"></i> <?= htmlspecialchars($data['nama_penerima']); ?></div>
                            </td>
                            <td>
                                <div class="text-truncate text-muted" style="max-width: 250px; font-size: 0.8rem;" title="<?= htmlspecialchars($data['keterangan']); ?>">
                                    <?= htmlspecialchars($data['keterangan']); ?>
                                </div>
                            </td>
                            <td class="text-end pe-4 text-nowrap">
                                <div class="btn-action-group justify-content-end">
                                    <?php if ($jumlah_foto > 0): ?>
                                        <?php if ($jumlah_foto == 1): ?>
                                            <a href="unduh_bukti_st.php?id=<?= $data['id']; ?>" class="btn-action-pill btn-action-download" title="Unduh Foto Bukti">
                                                <i class="fa-solid fa-download"></i>
                                            </a>
                                        <?php else: ?>
                                            <button type="button" class="btn-action-pill btn-action-download" data-bs-toggle="modal" data-bs-target="#modalUnduhST<?= $data['id']; ?>" title="Unduh Foto Bukti (<?= $jumlah_foto; ?> Foto)">
                                                <i class="fa-solid fa-download"></i>
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <button type="button" class="btn-action-pill" title="Tidak ada foto bukti" disabled style="opacity: 0.35; cursor: not-allowed;">
                                            <i class="fa-solid fa-download"></i>
                                        </button>
                                    <?php endif; ?>

                                    <button type="button" class="btn-action-pill btn-action-edit" data-bs-toggle="modal" data-bs-target="#modalEditST<?= $data['id']; ?>" title="Edit Data & Kelola Foto">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <a href="index.php?page=serah_terima&hapus=<?= $data['id']; ?>" class="btn-action-pill btn-action-delete" onclick="return confirm('Hapus data serah terima beserta semua fotonya secara permanen?');" title="Hapus Data">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
<?php endforeach; ?>

                        
                                                <?php if(count($rows_st) == 0): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5" style="color: #6B7280;">
                                <?php if ($f_bulan === 'live'): ?>
                                    <i class="fa-regular fa-calendar-xmark fs-1 text-muted opacity-50 mb-3 d-block"></i>
                                    <div>Belum ada dokumentasi serah terima untuk bulan ini (<b><?= $nama_bulan_ini; ?> <?= $cur_year; ?></b>).</div>
                                    <div class="mt-2">
                                        <a href="index.php?page=serah_terima&bulan=all" class="btn btn-sm btn-outline-primary">
                                            <i class="fa-solid fa-clock-rotate-left me-1"></i> Tampilkan Semua Riwayat Bulan
                                        </a>
                                    </div>
                                <?php elseif ($is_filtered): ?>
                                    <i class="fa-solid fa-filter-circle-xmark fs-1 text-muted opacity-50 mb-3 d-block"></i>
                                    Tidak ada dokumentasi serah terima yang sesuai dengan filter yang dipilih.
                                    <div class="mt-2">
                                        <a href="index.php?page=serah_terima" class="btn btn-sm btn-outline-secondary">Reset ke Bulan Ini</a>
                                    </div>
                                <?php else: ?>
                                    <i class="fa-solid fa-boxes-packing fs-1 text-muted opacity-50 mb-3 d-block"></i>
                                    Belum ada dokumentasi serah terima barang.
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

<!-- MODALS PER DATA (LIGHTBOX, UNDUH, & EDIT) -->
<?php foreach($rows_st_paged as $data):
    $fotos = json_decode($data['foto_bukti'] ?? '', true);
    if(!is_array($fotos)) { $fotos = !empty($data['foto_bukti']) ? [$data['foto_bukti']] : []; }
    $jumlah_foto = count($fotos);
?>
<!-- MODAL SLIDER FOTO (LIGHTBOX) -->
                        <?php if($jumlah_foto > 0): ?>
                        <div class="modal fade modal-lightbox" id="modalSlider<?= $data['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header border-0 justify-content-end p-2 pb-0">
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body p-0">
                                        <div id="carousel<?= $data['id']; ?>" class="carousel slide" data-bs-ride="false">
                                            <div class="carousel-inner text-center">
                                                <?php 
                                                $idx = 0;
                                                foreach($fotos as $f): 
                                                    $active = ($idx == 0) ? 'active' : '';
                                                ?>
                                                <div class="carousel-item <?= $active; ?> position-relative">
                                                    <a href="unduh_bukti_st.php?id=<?= $data['id']; ?>&file=<?= urlencode($f); ?>" class="btn btn-sm btn-dark bg-opacity-75 text-white border-0 position-absolute top-0 end-0 m-3 shadow rounded-pill px-3 py-1" style="z-index: 10;" title="Unduh foto ini">
                                                        <i class="fa-solid fa-download me-1"></i> Unduh Foto Ini
                                                    </a>
                                                    <img src="uploads/<?= $f; ?>" class="img-fluid" style="max-height: 70vh; object-fit: contain;" alt="Foto">
                                                </div>
                                                <?php 
                                                $idx++;
                                                endforeach; 
                                                ?>
                                            </div>
                                            
                                            <!-- Tombol Navigasi Slider (Tampil jika foto > 1) -->
                                            <?php if($jumlah_foto > 1): ?>
                                            <button class="carousel-control-prev" type="button" data-bs-target="#carousel<?= $data['id']; ?>" data-bs-slide="prev">
                                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                                <span class="visually-hidden">Previous</span>
                                            </button>
                                            <button class="carousel-control-next" type="button" data-bs-target="#carousel<?= $data['id']; ?>" data-bs-slide="next">
                                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                                <span class="visually-hidden">Next</span>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Strip Thumbnail Navigasi (Jika foto > 1) -->
                                    <?php if($jumlah_foto > 1): ?>
                                    <div class="d-flex justify-content-center gap-2 mt-2 px-3 pb-2 overflow-auto">
                                        <?php 
                                        $t_idx = 0;
                                        foreach($fotos as $f): 
                                        ?>
                                        <img src="uploads/<?= $f; ?>" 
                                             data-bs-target="#carousel<?= $data['id']; ?>" 
                                             data-bs-slide-to="<?= $t_idx; ?>" 
                                             class="rounded border border-2 border-white shadow-sm" 
                                             style="width: 44px; height: 44px; object-fit: cover; cursor: pointer; opacity: 0.85; transition: all 0.15s;" 
                                             onmouseover="this.style.opacity='1'; this.style.transform='scale(1.1)';" 
                                             onmouseout="this.style.opacity='0.85'; this.style.transform='scale(1)';" 
                                             alt="Thumb">
                                        <?php 
                                        $t_idx++;
                                        endforeach; 
                                        ?>
                                    </div>
                                    <div class="text-center text-white pb-2" style="font-size: 0.8rem;">
                                        <small><i class="fa-solid fa-images me-1"></i> Total <?= $jumlah_foto; ?> Foto Bukti</small>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- MODAL UNDUH FOTO BUKTI -->
                        <?php if($jumlah_foto > 1): ?>
                        <div class="modal fade" id="modalUnduhST<?= $data['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content lv-modal">
                                    <div class="lv-modal-header d-flex justify-content-between align-items-center" style="background-color: #F9FAFB;">
                                        <div>
                                            <h6 class="modal-title fw-bold m-0 text-dark"><i class="fa-solid fa-download me-2 text-success"></i> Unduh Foto Bukti</h6>
                                            <small class="text-muted"><?= htmlspecialchars($data['nama_vendor']); ?> • <?= date('d M Y', strtotime($data['tanggal_terima'])); ?></small>
                                        </div>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
                                    </div>
                                    <div class="modal-body p-4" style="background-color: #ffffff;">
                                        <!-- Opsi 1: Unduh Semua Sekaligus dalam file ZIP -->
                                        <div class="mb-3">
                                            <a href="unduh_bukti_st.php?id=<?= $data['id']; ?>" class="btn btn-success w-100 d-flex align-items-center justify-content-center py-2 fw-semibold shadow-sm rounded-3">
                                                <i class="fa-solid fa-file-zipper me-2 fs-5"></i> Unduh Semua Foto (Paket ZIP)
                                            </a>
                                            <div class="text-center text-muted small mt-1" style="font-size: 0.75rem;">Menggabungkan seluruh <?= $jumlah_foto; ?> foto ke dalam 1 file arsip ZIP</div>
                                        </div>

                                        <div class="d-flex align-items-center my-3">
                                            <hr class="flex-grow-1 m-0">
                                            <span class="px-2 text-muted small fw-medium">atau unduh foto tertentu</span>
                                            <hr class="flex-grow-1 m-0">
                                        </div>

                                        <!-- Opsi 2: Daftar Foto per file -->
                                        <div class="vstack gap-2" style="max-height: 240px; overflow-y: auto;">
                                            <?php 
                                            $u_no = 1;
                                            foreach($fotos as $u_foto): 
                                                $u_path = "uploads/" . $u_foto;
                                                $u_size = file_exists($u_path) ? round(filesize($u_path) / 1024) : 0;
                                                $u_size_str = ($u_size > 1024) ? round($u_size / 1024, 1) . ' MB' : $u_size . ' KB';
                                            ?>
                                            <div class="d-flex align-items-center justify-content-between p-2 border rounded-3 bg-light">
                                                <div class="d-flex align-items-center gap-2 overflow-hidden">
                                                    <img src="<?= $u_path; ?>" class="rounded" style="width: 42px; height: 42px; object-fit: cover;" alt="Thumb">
                                                    <div class="text-truncate" style="max-width: 220px;">
                                                        <div class="fw-semibold text-dark small text-truncate">Foto #<?= $u_no++; ?> - <?= htmlspecialchars($u_foto); ?></div>
                                                        <div class="text-muted" style="font-size: 0.7rem;"><?= $u_size_str; ?></div>
                                                    </div>
                                                </div>
                                                <a href="unduh_bukti_st.php?id=<?= $data['id']; ?>&file=<?= urlencode($u_foto); ?>" class="btn btn-sm lv-btn-outline px-3 d-flex align-items-center" title="Unduh foto ini">
                                                    <i class="fa-solid fa-download me-1 text-success"></i> Unduh
                                                </a>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <div class="lv-modal-footer d-flex justify-content-end p-2 px-3">
                                        <button type="button" class="lv-btn-outline m-0 py-1 px-3" data-bs-dismiss="modal">Tutup</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- MODAL EDIT DATA & KELOLA FOTO -->
                        <div class="modal fade" id="modalEditST<?= $data['id']; ?>" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content lv-modal">
                                    <div class="lv-modal-header d-flex justify-content-between align-items-center" style="background-color: #F9FAFB;">
                                        <h5 class="modal-title fw-bold m-0 text-dark"><i class="fa-solid fa-pen-to-square me-2"></i> Edit Serah Terima & Kelola Foto</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
                                    </div>
                                    
                                    <form method="POST" action="" enctype="multipart/form-data">
                                        <input type="hidden" name="id_st" value="<?= $data['id']; ?>">
                                        <div class="modal-body p-4" style="background-color: #ffffff;">
                                            <div class="row">
                                                <div class="col-md-4 mb-3">
                                                    <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Tanggal Diterima</label>
                                                    <input type="date" name="tanggal_terima" class="form-control lv-input" value="<?= $data['tanggal_terima']; ?>" required>
                                                </div>
                                                <div class="col-md-8 mb-3">
                                                    <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Nama Vendor / Pengirim</label>
                                                    <select name="nama_vendor" class="form-select lv-input" required>
                                                        <?php
                                                        $q_vendor2 = mysqli_query($conn, "SELECT nama_vendor FROM vendor ORDER BY nama_vendor ASC");
                                                        while ($v2 = mysqli_fetch_array($q_vendor2)) {
                                                            $sel = ($data['nama_vendor'] == $v2['nama_vendor']) ? 'selected' : '';
                                                            echo "<option value='{$v2['nama_vendor']}' $sel>{$v2['nama_vendor']}</option>";
                                                        }
                                                        ?>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-12 mb-3">
                                                    <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Nama Penerima</label>
                                                    <select name="nama_penerima" class="form-select lv-input" required>
                                                        <?php
                                                        $q_pegawai2 = mysqli_query($conn, "SELECT nama_pegawai, jabatan FROM pegawai ORDER BY nama_pegawai ASC");
                                                        while ($p2 = mysqli_fetch_array($q_pegawai2)) {
                                                            $sel = ($data['nama_penerima'] == $p2['nama_pegawai']) ? 'selected' : '';
                                                            echo "<option value='{$p2['nama_pegawai']}' $sel>{$p2['nama_pegawai']} - ({$p2['jabatan']})</option>";
                                                        }
                                                        ?>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Keterangan / Rincian Barang Diterima</label>
                                                <textarea name="keterangan" class="form-control lv-input" rows="2" required><?= htmlspecialchars($data['keterangan']); ?></textarea>
                                            </div>

                                            <!-- DAFTAR FOTO SAAT INI -->
                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <label class="form-label fw-bold text-dark small m-0 d-flex align-items-center">
                                                        <i class="fa-solid fa-images text-primary me-2"></i> Foto Bukti Saat Ini:
                                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary ms-2"><?= count($fotos); ?> Foto Tersimpan</span>
                                                    </label>
                                                    <?php if (!empty($fotos)): ?>
                                                    <div class="d-flex gap-1">
                                                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 0.75rem;" onclick="toggleHapusSemuaModal('<?= $data['id']; ?>', <?= count($fotos); ?>)">
                                                            <i class="fa-solid fa-trash-can me-1"></i> Tandai Hapus Semua
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.75rem;" onclick="toggleBatalSemuaModal('<?= $data['id']; ?>', <?= count($fotos); ?>)">
                                                            Batal
                                                        </button>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>

                                                <div class="p-3 border rounded-3 bg-light">
                                                    <?php if (empty($fotos)): ?>
                                                        <p class="text-muted small m-0 text-center py-2"><i class="fa-solid fa-image-slash me-1"></i> Belum ada foto bukti tersimpan.</p>
                                                    <?php else: ?>
                                                        <div class="form-check form-switch mb-3 p-2 bg-white rounded-2 border">
                                                            <input class="form-check-input ms-0 me-2" type="checkbox" name="ganti_semua_foto" value="1" id="switch_ganti_<?= $data['id']; ?>" onchange="toggleGantiSemua(this, '<?= $data['id']; ?>', <?= count($fotos); ?>)">
                                                            <label class="form-check-label small fw-semibold text-danger cursor-pointer" for="switch_ganti_<?= $data['id']; ?>">
                                                                <i class="fa-solid fa-arrows-rotate me-1"></i> Ganti SEMUA foto lama dengan foto baru
                                                            </label>
                                                        </div>

                                                        <div class="row g-2">
                                                            <?php foreach ($fotos as $fidx => $f): 
                                                                $card_key = $data['id'] . '_' . $fidx;
                                                            ?>
                                                            <div class="col-6 col-sm-4 col-md-3">
                                                                <div class="card border rounded-3 p-1 position-relative bg-white shadow-sm text-center transition-all" id="card_foto_<?= $card_key; ?>" style="transition: all 0.2s ease;">
                                                                    <div class="position-absolute top-0 start-0 m-1 badge bg-danger text-white badge-dihapus d-none shadow-sm" style="font-size: 0.65rem; z-index: 2;">
                                                                        <i class="fa-solid fa-trash me-1"></i> Dihapus
                                                                    </div>
                                                                    <div style="height: 85px; overflow: hidden; border-radius: 0.35rem; position: relative;">
                                                                        <img src="uploads/<?= $f; ?>" style="width:100%; height:100%; object-fit: cover;" alt="Foto">
                                                                    </div>
                                                                    <input type="checkbox" name="hapus_foto[]" value="<?= $f; ?>" id="del_foto_<?= $card_key; ?>" class="d-none" onchange="updateCardFotoState('<?= $card_key; ?>')">
                                                                    <div class="mt-2 px-1">
                                                                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 w-100 btn-toggle-del" style="font-size: 0.75rem;" onclick="toggleFotoHapus('<?= $card_key; ?>')">
                                                                            <i class="fa-solid fa-trash-can me-1"></i> Hapus Foto
                                                                        </button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                        <div class="form-text small text-muted mt-2">
                                                            <i class="fa-solid fa-circle-info me-1 text-primary"></i> Klik tombol <b>Hapus Foto</b> pada masing-masing foto untuk membuang foto tertentu saat disimpan.
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <!-- UPLOAD FOTO TAMBAHAN / PENGGANTI -->
                                            <div class="mb-1">
                                                <label class="form-label fw-bold text-dark small mb-1" style="font-size: 0.875rem;">
                                                    <i class="fa-solid fa-cloud-arrow-up me-1 text-primary"></i> Tambah / Ganti Foto Bukti Baru <small class="text-muted fw-normal">(Bisa pilih beberapa foto sekaligus)</small>
                                                </label>
                                                <input type="file" name="foto_bukti_baru[]" class="form-control lv-input" accept="image/*" multiple onchange="previewSelectedFotos(this, 'preview_box_<?= $data['id']; ?>')">
                                            </div>
                                        </div>
                                        <div class="lv-modal-footer d-flex justify-content-end gap-2">
                                            <button type="button" class="lv-btn-outline m-0" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="edit_st" class="lv-btn-dark m-0 d-flex align-items-center">
                                                <i class="fa-solid fa-floppy-disk me-2"></i> Simpan Perubahan
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
<?php endforeach; ?>

<!-- Modal Tambah Serah Terima -->
<div class="modal fade" id="modalTambahST" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center" style="background-color: #F9FAFB;">
                <h5 class="modal-title fw-bold m-0 text-dark"><i class="fa-solid fa-handshake-angle me-2"></i> Form Serah Terima Vendor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            
            <form method="POST" action="" enctype="multipart/form-data" id="formTambahST">
                <div class="modal-body p-4" style="background-color: #ffffff;">
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Tanggal Diterima</label>
                            <input type="date" name="tanggal_terima" class="form-control lv-input" value="<?= date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-8 mb-3">
                            <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Nama Vendor / Pengirim</label>
                            <select name="nama_vendor" class="form-select lv-input" required>
                                <option value="" selected disabled>-- Pilih Vendor --</option>
                                <?php
                                $q_vendor = mysqli_query($conn, "SELECT nama_vendor FROM vendor ORDER BY nama_vendor ASC");
                                while ($v = mysqli_fetch_array($q_vendor)) {
                                    echo "<option value='{$v['nama_vendor']}'>{$v['nama_vendor']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Nama Penerima (Otomatis dari Master Pegawai)</label>
                            <select name="nama_penerima" class="form-select lv-input" required>
                                <option value="" selected disabled>-- Klik & Pilih Nama Pegawai --</option>
                                <?php
                                $q_pegawai = mysqli_query($conn, "SELECT nama_pegawai, jabatan FROM pegawai ORDER BY nama_pegawai ASC");
                                while ($p = mysqli_fetch_array($q_pegawai)) {
                                    echo "<option value='{$p['nama_pegawai']}'>{$p['nama_pegawai']} - ({$p['jabatan']})</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Keterangan / Rincian Barang Diterima</label>
                        <textarea name="keterangan" class="form-control lv-input" rows="3" placeholder="Contoh: Telah diterima 5 unit Router Mikrotik dalam keadaan baik..." required></textarea>
                    </div>

                    <!-- MULTI FOTO UPLOADER -->
                    <div class="mb-1">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-medium m-0" style="color: #374151; font-size: 0.875rem;">
                                Foto Bukti Penerimaan <span class="text-danger">*</span>
                            </label>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border fw-medium" id="fotoCounterBadge">
                                0 Foto Terpilih
                            </span>
                        </div>
                        
                        <!-- Input aktual yang dikirim ke backend PHP -->
                        <input type="file" name="foto_bukti[]" id="inputFotoBuktiActual" multiple style="display: none;">
                        <!-- Input picker yang dipanggil berulang kali untuk menambah foto -->
                        <input type="file" id="inputFotoBuktiPicker" accept="image/*" multiple style="display: none;">

                        <!-- Dropzone Area Interaktif -->
                        <div id="dropzoneFoto" class="dropzone-box">
                            <i class="fa-solid fa-cloud-arrow-up text-primary fs-1 mb-2 d-block"></i>
                            <div class="fw-semibold text-dark mb-1" style="font-size: 0.95rem;">Klik di sini atau Seret Foto Bukti</div>
                            <div class="text-muted small mb-2">Bisa upload banyak foto sekaligus (JPG, PNG, WEBP). Anda dapat memilih foto berkali-kali untuk menambah foto lainnya.</div>
                            <button type="button" class="btn btn-sm lv-btn-outline" id="btnPilihFoto">
                                <i class="fa-solid fa-images me-1"></i> Pilih Foto dari Perangkat
                            </button>
                        </div>

                        <!-- Preview Galeri Foto yang Dipilih -->
                        <div id="previewFotoContainer" class="mt-3" style="display: none;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-semibold text-dark"><i class="fa-solid fa-camera me-1 text-primary"></i> Foto yang Siap Diupload:</span>
                                <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2" id="btnTambahFotoLagi" style="font-size: 0.75rem;">
                                    <i class="fa-solid fa-plus me-1"></i> Tambah Foto Lagi
                                </button>
                            </div>
                            <div class="row g-2" id="previewFotoGrid">
                                <!-- Kartu preview diisi oleh JavaScript -->
                            </div>
                        </div>
                    </div>

                </div>
                <div class="lv-modal-footer d-flex justify-content-end gap-2">
                    <button type="button" class="lv-btn-outline m-0" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="simpan_st" class="lv-btn-dark m-0 d-flex align-items-center">
                        <i class="fa-solid fa-cloud-arrow-up me-2"></i> Upload & Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // State penampung file yang dipilih (bisa bertambah berkali-kali)
    let stFiles = [];

    const picker = document.getElementById('inputFotoBuktiPicker');
    const actualInput = document.getElementById('inputFotoBuktiActual');
    const dropzone = document.getElementById('dropzoneFoto');
    const btnPilih = document.getElementById('btnPilihFoto');
    const btnTambahLagi = document.getElementById('btnTambahFotoLagi');
    const previewContainer = document.getElementById('previewFotoContainer');
    const previewGrid = document.getElementById('previewFotoGrid');
    const counterBadge = document.getElementById('fotoCounterBadge');
    const formST = document.getElementById('formTambahST');
    const modalST = document.getElementById('modalTambahST');

    if (dropzone && picker) {
        dropzone.addEventListener('click', function (e) {
            if (e.target.closest('#btnPilihFoto') || !e.target.closest('button')) {
                picker.click();
            }
        });

        // Drag & Drop
        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('dragover');
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('dragover');
            });
        });

        dropzone.addEventListener('drop', function (e) {
            const dt = e.dataTransfer;
            if (dt && dt.files && dt.files.length > 0) {
                tambahFiles(dt.files);
            }
        });
    }

    if (btnPilih && picker) {
        btnPilih.addEventListener('click', function (e) {
            e.stopPropagation();
            picker.click();
        });
    }

    if (btnTambahLagi && picker) {
        btnTambahLagi.addEventListener('click', function () {
            picker.click();
        });
    }

    if (picker) {
        picker.addEventListener('change', function () {
            if (this.files && this.files.length > 0) {
                tambahFiles(this.files);
                this.value = ''; // Reset agar bisa memilih foto lagi
            }
        });
    }

    function tambahFiles(files) {
        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            if (file.type.startsWith('image/') || /\.(jpe?g|png|gif|webp)$/i.test(file.name)) {
                // Mencegah duplikasi file yang sama persis
                const isDuplicate = stFiles.some(f => f.name === file.name && f.size === file.size && f.lastModified === file.lastModified);
                if (!isDuplicate) {
                    stFiles.push(file);
                }
            }
        }
        renderPreview();
        updateActualInput();
    }

    window.hapusFileSt = function (index) {
        stFiles.splice(index, 1);
        renderPreview();
        updateActualInput();
    };

    function renderPreview() {
        if (!previewContainer || !counterBadge || !previewGrid) return;

        if (stFiles.length === 0) {
            previewContainer.style.display = 'none';
            counterBadge.textContent = '0 Foto Terpilih';
            counterBadge.className = 'badge bg-secondary bg-opacity-10 text-secondary border fw-medium';
            return;
        }

        previewContainer.style.display = 'block';
        counterBadge.textContent = stFiles.length + ' Foto Terpilih';
        counterBadge.className = 'badge bg-success bg-opacity-10 text-success border border-success fw-medium';
        previewGrid.innerHTML = '';

        stFiles.forEach((file, idx) => {
            const col = document.createElement('div');
            col.className = 'col-6 col-sm-4 col-md-3';

            const sizeKb = (file.size / 1024).toFixed(0);
            const sizeStr = sizeKb > 1024 ? (sizeKb / 1024).toFixed(1) + ' MB' : sizeKb + ' KB';
            const url = URL.createObjectURL(file);

            col.innerHTML = `
                <div class="preview-card">
                    <span class="badge bg-dark position-absolute top-0 start-0 m-1 opacity-75" style="font-size:0.6rem;">#${idx + 1}</span>
                    <button type="button" class="btn-remove" onclick="window.hapusFileSt(${idx})" title="Hapus foto ini">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                    <img src="${url}" alt="Preview">
                    <div class="p-1 text-truncate small text-dark fw-medium mt-1" style="font-size: 0.725rem;" title="${file.name}">
                        ${file.name}
                    </div>
                    <div class="text-muted" style="font-size: 0.65rem; padding-left: 4px;">
                        ${sizeStr}
                    </div>
                </div>
            `;
            previewGrid.appendChild(col);
        });
    }

    function updateActualInput() {
        if (actualInput && window.DataTransfer) {
            const dt = new DataTransfer();
            stFiles.forEach(f => dt.items.add(f));
            actualInput.files = dt.files;
        }
    }

    if (formST) {
        formST.addEventListener('submit', function (e) {
            if (stFiles.length === 0) {
                e.preventDefault();
                alert('Harap pilih minimal 1 foto bukti penerimaan barang.');
                if (picker) picker.click();
                return false;
            }
        });
    }

    // Reset saat modal ditutup
    if (modalST) {
        modalST.addEventListener('hidden.bs.modal', function () {
            stFiles = [];
            renderPreview();
            updateActualInput();
            if (picker) picker.value = '';
        });
    }
});
</script>
<script>
    function toggleFotoHapus(key) {
        var chk = document.getElementById('del_foto_' + key);
        if (chk) {
            chk.checked = !chk.checked;
            updateCardFotoState(key);
        }
    }

    function updateCardFotoState(key) {
        var chk = document.getElementById('del_foto_' + key);
        var card = document.getElementById('card_foto_' + key);
        if (!chk || !card) return;

        var badge = card.querySelector('.badge-dihapus');
        var btn = card.querySelector('.btn-toggle-del');
        var img = card.querySelector('img');

        if (chk.checked) {
            card.classList.add('border-danger', 'bg-danger', 'bg-opacity-10');
            img.style.opacity = '0.35';
            if (badge) badge.classList.remove('d-none');
            if (btn) {
                btn.className = 'btn btn-sm btn-danger py-0 px-2 w-100 btn-toggle-del';
                btn.innerHTML = '<i class="fa-solid fa-rotate-left me-1"></i> Batal Hapus';
            }
        } else {
            card.classList.remove('border-danger', 'bg-danger', 'bg-opacity-10');
            img.style.opacity = '1';
            if (badge) badge.classList.add('d-none');
            if (btn) {
                btn.className = 'btn btn-sm btn-outline-danger py-0 px-2 w-100 btn-toggle-del';
                btn.innerHTML = '<i class="fa-solid fa-trash-can me-1"></i> Hapus Foto';
            }
        }
    }

    function toggleHapusSemuaModal(idST, total) {
        for (var i = 0; i < total; i++) {
            var chk = document.getElementById('del_foto_' + idST + '_' + i);
            if (chk) {
                chk.checked = true;
                updateCardFotoState(idST + '_' + i);
            }
        }
    }

    function toggleBatalSemuaModal(idST, total) {
        for (var i = 0; i < total; i++) {
            var chk = document.getElementById('del_foto_' + idST + '_' + i);
            if (chk) {
                chk.checked = false;
                updateCardFotoState(idST + '_' + i);
            }
        }
    }

    function toggleGantiSemua(chkElem, idST, total) {
        if (chkElem.checked) {
            toggleHapusSemuaModal(idST, total);
        } else {
            toggleBatalSemuaModal(idST, total);
        }
    }

    function previewSelectedFotos(input, containerId) {
        var container = document.getElementById(containerId);
        if (!container) return;
        container.innerHTML = '';
        if (input.files && input.files.length > 0) {
            Array.from(input.files).forEach(function(file) {
                if (file.type.match('image.*')) {
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        var col = document.createElement('div');
                        col.className = 'col-4 col-sm-3 col-md-2';
                        col.innerHTML = '<div class="card p-1 border rounded shadow-sm text-center bg-white"><img src="' + e.target.result + '" class="rounded" style="height: 60px; object-fit: cover;"><small class="text-truncate d-block mt-1 text-muted" style="font-size:0.65rem;">' + file.name + '</small></div>';
                        container.appendChild(col);
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
    }
</script>