<?php
$pesan = "";

// Helper untuk parsing file bukti BAST (mendukung format JSON array atau format string tunggal lama)
if (!function_exists('parse_bast_files')) {
    function parse_bast_files($raw) {
        if (empty($raw)) return [];
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_values(array_filter($decoded));
        }
        $trimmed = trim($raw);
        return !empty($trimmed) ? [$trimmed] : [];
    }
}

// ==========================================
// 1. LOGIKA HAPUS BAST & KEMBALIKAN STOK
// ==========================================
if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    mysqli_begin_transaction($conn);
    try {
        // Cek dan hapus file bukti (jika ada)
        $q_file = mysqli_query($conn, "SELECT file_bukti FROM serah_terima_internal WHERE id = '$id_hapus'");
        if($d_file = mysqli_fetch_assoc($q_file)){
            $del_files = parse_bast_files($d_file['file_bukti']);
            foreach ($del_files as $df) {
                $file_path = 'uploads/bast/' . $df;
                if(!empty($df) && file_exists($file_path)){
                    @unlink($file_path);
                }
            }
        }

        // Kembalikan stok barang sebelum datanya dihapus
        $q_det = mysqli_query($conn, "SELECT kode_barang, qty FROM serah_terima_internal_detail WHERE id_st = '$id_hapus'");
        while($d = mysqli_fetch_assoc($q_det)){
            $kb = $d['kode_barang'];
            $qt = $d['qty'];
            mysqli_query($conn, "UPDATE stok_barang SET jumlah_stok = jumlah_stok + $qt WHERE kode_barang = '$kb'");
        }

        // Ambil info kode bast
        $q_binfo = mysqli_query($conn, "SELECT kode_bast, nama_penerima FROM serah_terima_internal WHERE id = '$id_hapus'");
        $d_binfo = mysqli_fetch_assoc($q_binfo);
        $kbast_del = $d_binfo['kode_bast'] ?? "ID $id_hapus";

        mysqli_query($conn, "DELETE FROM serah_terima_internal_detail WHERE id_st = '$id_hapus'");
        mysqli_query($conn, "DELETE FROM serah_terima_internal WHERE id = '$id_hapus'");
        
        mysqli_commit($conn);

        if (function_exists('catat_log')) {
            catat_log($conn, 'BAST Internal Dihapus', "BAST Internal $kbast_del dihapus dan stok barang telah dikembalikan ke inventaris.", 'danger', 'BAST Internal', 'HAPUS', 'index.php?page=bast_internal');
        }

        $_SESSION['swal_flash'] = ['type' => 'success', 'title' => 'Berhasil!', 'text' => 'Data BAST berhasil dihapus dan stok barang telah dikembalikan!']; header("Location: index.php?page=bast_internal"); exit;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal menghapus: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}

// ==========================================
// 2. LOGIKA UPLOAD BUKTI BAST TTD (MULTI-FILE)
// ==========================================
if (isset($_POST['upload_bukti'])) {
    $id_st = mysqli_real_escape_string($conn, $_POST['id_st']);
    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf', 'webp', 'gif'];
    
    // Ambil bukti yang sudah ada sebelumnya
    $q_cur = mysqli_query($conn, "SELECT file_bukti FROM serah_terima_internal WHERE id = '$id_st'");
    $d_cur = mysqli_fetch_assoc($q_cur);
    $existing_files = parse_bast_files($d_cur['file_bukti'] ?? '');

    $uploaded_count = 0;
    if (isset($_FILES['file_bukti'])) {
        $names  = is_array($_FILES['file_bukti']['name']) ? $_FILES['file_bukti']['name'] : [$_FILES['file_bukti']['name']];
        $tmps   = is_array($_FILES['file_bukti']['tmp_name']) ? $_FILES['file_bukti']['tmp_name'] : [$_FILES['file_bukti']['tmp_name']];
        $errs   = is_array($_FILES['file_bukti']['error']) ? $_FILES['file_bukti']['error'] : [$_FILES['file_bukti']['error']];

        if (!is_dir('uploads/bast')) {
            mkdir('uploads/bast', 0777, true);
        }

        for ($i = 0; $i < count($names); $i++) {
            if ($errs[$i] === UPLOAD_ERR_OK && !empty($names[$i])) {
                $ext = strtolower(pathinfo($names[$i], PATHINFO_EXTENSION));
                if (in_array($ext, $allowed_ext)) {
                    $new_filename = "BAST_TTD_" . time() . "_" . uniqid() . "_" . $i . "." . $ext;
                    if (move_uploaded_file($tmps[$i], "uploads/bast/" . $new_filename)) {
                        $existing_files[] = $new_filename;
                        $uploaded_count++;
                    }
                }
            }
        }
    }

    if ($uploaded_count > 0) {
        $json_db = mysqli_real_escape_string($conn, json_encode(array_values($existing_files)));
        mysqli_query($conn, "UPDATE serah_terima_internal SET file_bukti = '$json_db' WHERE id = '$id_st'");
        if (function_exists('catat_log')) {
            catat_log($conn, 'Bukti BAST Diunggah', "Mengunggah $uploaded_count dokumen/foto bukti tanda tangan untuk BAST ID $id_st.", 'info', 'BAST Internal', 'UPLOAD', 'index.php?page=bast_internal');
        }
        $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3'>Berhasil mengunggah <b>$uploaded_count dokumen/foto bukti</b> BAST! <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } else {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Tidak ada file yang berhasil diunggah. Pastikan format file sesuai (PDF, JPG, PNG, WEBP). <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}

// ==========================================
// 3. LOGIKA SIMPAN BAST BARU
// ==========================================
if (isset($_POST['simpan_bast'])) {
    $tanggal   = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $penerima  = mysqli_real_escape_string($conn, $_POST['nama_penerima']);
    $unit      = mysqli_real_escape_string($conn, $_POST['unit_kerja']);
    $penyerah  = mysqli_real_escape_string($conn, $_POST['nama_penyerah']);
    
    // Generate Kode BAST
    $q_max = mysqli_query($conn, "SELECT MAX(id) as max_id FROM serah_terima_internal");
    $r_max = mysqli_fetch_assoc($q_max);
    $kode_bast = "BAST-" . date('Ym') . "-" . str_pad(($r_max['max_id'] + 1), 3, "0", STR_PAD_LEFT);

    // Proses upload bukti jika langsung dilampirkan
    $uploaded_tambah = [];
    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf', 'webp', 'gif'];
    if (isset($_FILES['file_bukti_tambah'])) {
        $names  = is_array($_FILES['file_bukti_tambah']['name']) ? $_FILES['file_bukti_tambah']['name'] : [$_FILES['file_bukti_tambah']['name']];
        $tmps   = is_array($_FILES['file_bukti_tambah']['tmp_name']) ? $_FILES['file_bukti_tambah']['tmp_name'] : [$_FILES['file_bukti_tambah']['tmp_name']];
        $errs   = is_array($_FILES['file_bukti_tambah']['error']) ? $_FILES['file_bukti_tambah']['error'] : [$_FILES['file_bukti_tambah']['error']];

        if (!is_dir('uploads/bast')) {
            mkdir('uploads/bast', 0777, true);
        }

        for ($i = 0; $i < count($names); $i++) {
            if ($errs[$i] === UPLOAD_ERR_OK && !empty($names[$i])) {
                $ext = strtolower(pathinfo($names[$i], PATHINFO_EXTENSION));
                if (in_array($ext, $allowed_ext)) {
                    $new_filename = "BAST_TTD_" . time() . "_" . uniqid() . "_" . $i . "." . $ext;
                    if (move_uploaded_file($tmps[$i], "uploads/bast/" . $new_filename)) {
                        $uploaded_tambah[] = $new_filename;
                    }
                }
            }
        }
    }
    $file_bukti_val = !empty($uploaded_tambah) ? "'" . mysqli_real_escape_string($conn, json_encode(array_values($uploaded_tambah))) . "'" : "NULL";

    mysqli_begin_transaction($conn);
    try {
        mysqli_query($conn, "INSERT INTO serah_terima_internal (kode_bast, tanggal, nama_penerima, unit_kerja, nama_penyerah, file_bukti) 
                             VALUES ('$kode_bast', '$tanggal', '$penerima', '$unit', '$penyerah', $file_bukti_val)");
        $id_st = mysqli_insert_id($conn); 

        $kode_barang_arr = $_POST['kode_barang'] ?? [];
        $qty_arr         = $_POST['qty'] ?? [];

        for ($i = 0; $i < count($kode_barang_arr); $i++) {
            $kb = mysqli_real_escape_string($conn, $kode_barang_arr[$i] ?? '');
            $qt = (int)($qty_arr[$i] ?? 0);

            if ($kb != "" && $qt > 0) {
                // Insert detail
                mysqli_query($conn, "INSERT INTO serah_terima_internal_detail (id_st, kode_barang, qty) VALUES ('$id_st', '$kb', '$qt')");
                // Potong stok barang
                mysqli_query($conn, "UPDATE stok_barang SET jumlah_stok = jumlah_stok - $qt WHERE kode_barang = '$kb'");
            }
        }

        mysqli_commit($conn);
        if (function_exists('catat_log')) {
            catat_log($conn, 'BAST Internal Baru Dibuat', "BAST Internal '$kode_bast' dibuat untuk penerima $penerima ($unit) dengan " . count($kode_barang_arr) . " rincian barang.", 'success', 'BAST Internal', 'TAMBAH', 'index.php?page=bast_internal');
        }
        $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3'>BAST <b>$kode_bast</b> berhasil dibuat & stok telah dipotong!" . (!empty($uploaded_tambah) ? " Dilampirkan " . count($uploaded_tambah) . " bukti dokumen/foto." : "") . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal menyimpan BAST: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}
// ==========================================
// 3.5. LOGIKA EDIT BAST & KELOLA BUKTI (MULTI-FILE) / ITEM
// ==========================================
if (isset($_POST['simpan_edit_bast'])) {
    $id_st    = mysqli_real_escape_string($conn, $_POST['id_st']);
    $tanggal  = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $penerima = mysqli_real_escape_string($conn, $_POST['nama_penerima']);
    $unit     = mysqli_real_escape_string($conn, $_POST['unit_kerja']);
    $penyerah = mysqli_real_escape_string($conn, $_POST['nama_penyerah']);

    // Ambil bukti lama dari database
    $q_cur = mysqli_query($conn, "SELECT file_bukti FROM serah_terima_internal WHERE id = '$id_st'");
    $d_cur = mysqli_fetch_assoc($q_cur);
    $current_files = parse_bast_files($d_cur['file_bukti'] ?? '');

    // Cek apakah user mencentang hapus bukti
    $ganti_semua = isset($_POST['ganti_semua_bukti']) && $_POST['ganti_semua_bukti'] == '1';
    $hapus_files = $_POST['hapus_file_bukti'] ?? [];
    if (!is_array($hapus_files)) $hapus_files = [$hapus_files];

    $kept_files = [];
    foreach ($current_files as $cf) {
        if ($ganti_semua || in_array($cf, $hapus_files)) {
            $f_path = 'uploads/bast/' . $cf;
            if (!empty($cf) && file_exists($f_path)) {
                @unlink($f_path);
            }
        } else {
            $kept_files[] = $cf;
        }
    }

    // Cek apakah ada file bukti baru yang diunggah
    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf', 'webp', 'gif'];
    if (isset($_FILES['file_bukti_edit'])) {
        $names  = is_array($_FILES['file_bukti_edit']['name']) ? $_FILES['file_bukti_edit']['name'] : [$_FILES['file_bukti_edit']['name']];
        $tmps   = is_array($_FILES['file_bukti_edit']['tmp_name']) ? $_FILES['file_bukti_edit']['tmp_name'] : [$_FILES['file_bukti_edit']['tmp_name']];
        $errs   = is_array($_FILES['file_bukti_edit']['error']) ? $_FILES['file_bukti_edit']['error'] : [$_FILES['file_bukti_edit']['error']];

        if (!is_dir('uploads/bast')) {
            mkdir('uploads/bast', 0777, true);
        }

        for ($i = 0; $i < count($names); $i++) {
            if ($errs[$i] === UPLOAD_ERR_OK && !empty($names[$i])) {
                $ext = strtolower(pathinfo($names[$i], PATHINFO_EXTENSION));
                if (in_array($ext, $allowed_ext)) {
                    $new_filename = "BAST_TTD_" . time() . "_" . uniqid() . "_" . $i . "." . $ext;
                    if (move_uploaded_file($tmps[$i], "uploads/bast/" . $new_filename)) {
                        $kept_files[] = $new_filename;
                    }
                }
            }
        }
    }

    mysqli_begin_transaction($conn);
    try {
        // 1. Kembalikan stok lama
        $q_det_old = mysqli_query($conn, "SELECT kode_barang, qty FROM serah_terima_internal_detail WHERE id_st = '$id_st'");
        while ($d_old = mysqli_fetch_assoc($q_det_old)) {
            $kb_old = $d_old['kode_barang'];
            $qt_old = (int)$d_old['qty'];
            mysqli_query($conn, "UPDATE stok_barang SET jumlah_stok = jumlah_stok + $qt_old WHERE kode_barang = '$kb_old'");
        }

        // 2. Hapus detail lama
        mysqli_query($conn, "DELETE FROM serah_terima_internal_detail WHERE id_st = '$id_st'");

        // 3. Simpan detail baru & potong stok
        $kode_barang_arr = $_POST['kode_barang'] ?? [];
        $qty_arr         = $_POST['qty'] ?? [];

        for ($i = 0; $i < count($kode_barang_arr); $i++) {
            $kb = mysqli_real_escape_string($conn, $kode_barang_arr[$i] ?? '');
            $qt = (int)($qty_arr[$i] ?? 0);

            if ($kb != "" && $qt > 0) {
                mysqli_query($conn, "INSERT INTO serah_terima_internal_detail (id_st, kode_barang, qty) VALUES ('$id_st', '$kb', '$qt')");
                mysqli_query($conn, "UPDATE stok_barang SET jumlah_stok = jumlah_stok - $qt WHERE kode_barang = '$kb'");
            }
        }

        // 4. Update data header BAST
        $file_sql = !empty($kept_files) ? "'" . mysqli_real_escape_string($conn, json_encode(array_values($kept_files))) . "'" : "NULL";
        mysqli_query($conn, "UPDATE serah_terima_internal SET 
                             tanggal = '$tanggal',
                             nama_penerima = '$penerima',
                             unit_kerja = '$unit',
                             nama_penyerah = '$penyerah',
                             file_bukti = $file_sql
                             WHERE id = '$id_st'");

        mysqli_commit($conn);
        if (function_exists('catat_log')) {
            catat_log($conn, 'BAST Internal Diperbarui', "BAST Internal ID $id_st (Penerima: $penerima, Unit: $unit) berhasil diperbarui dan stok disesuaikan.", 'info', 'BAST Internal', 'EDIT', 'index.php?page=bast_internal');
        }
        $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3'>Data BAST berhasil diperbarui dan stok telah disesuaikan! <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal memperbarui BAST: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}

// ==========================================
// 4. FILTER PENCARIAN (TANGGAL, BULAN, TAHUN, NAMA) - DEFAULT LIVE BULAN INI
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
    $where[] = "(nama_penerima LIKE '%$cari%' OR kode_bast LIKE '%$cari%' OR unit_kerja LIKE '%$cari%' OR nama_penyerah LIKE '%$cari%')";
}
if (!empty($f_tanggal)) {
    $where[] = "tanggal = '$f_tanggal'";
}

$is_live_month = false;
if ($f_bulan === 'live') {
    $where[] = "MONTH(tanggal) = '$cur_month'";
    if ($f_tahun <= 0) {
        $where[] = "YEAR(tanggal) = '$cur_year'";
    }
    $is_live_month = true;
} elseif ($f_bulan === 'all') {
    $is_live_month = false;
} elseif (is_numeric($f_bulan) && (int)$f_bulan >= 1 && (int)$f_bulan <= 12) {
    $b_int = (int)$f_bulan;
    $where[] = "MONTH(tanggal) = '$b_int'";
}

if ($f_tahun > 0) {
    $where[] = "YEAR(tanggal) = '$f_tahun'";
}

$where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
$tampil = mysqli_query($conn, "SELECT * FROM serah_terima_internal $where_sql ORDER BY id DESC");

$rows_bast = [];
if ($tampil) {
    while ($row = mysqli_fetch_array($tampil)) {
        $rows_bast[] = $row;
    }
}
$is_filtered = (!empty($cari) || !empty($f_tanggal) || $f_bulan !== 'live' || !empty($f_tahun));

// Pagination Setup (20 Data per Halaman)
$limit = 20;
$cur_page = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$total_data = count($rows_bast);
$total_pages = ceil($total_data / $limit);
$offset = ($cur_page - 1) * $limit;
$rows_bast_paged = array_slice($rows_bast, $offset, $limit);

// Query master stok barang untuk BAST (Mode Dropdown & Mode Ketik Manual)
$q_all_stok_bast = mysqli_query($conn, "SELECT kode_barang, nama_barang, jumlah_stok, satuan, kategori FROM stok_barang ORDER BY nama_barang ASC");
$master_stok_all = [];
$master_stok_ready = [];
while ($sb = mysqli_fetch_assoc($q_all_stok_bast)) {
    $item_arr = [
        'kode_barang' => $sb['kode_barang'],
        'nama_barang' => $sb['nama_barang'],
        'jumlah_stok' => (int)$sb['jumlah_stok'],
        'satuan'      => $sb['satuan'] ?? 'pcs',
        'kategori'    => $sb['kategori'] ?? '-'
    ];
    $master_stok_all[] = $item_arr;
    if ((int)$sb['jumlah_stok'] > 0) {
        $master_stok_ready[] = $item_arr;
    }
}
$master_stok_bast = $master_stok_ready;
?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<style>
    .lv-card { border-radius: 0.75rem; border: 1px solid #E5E7EB; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1); }
    .lv-thead th { background-color: #F9FAFB !important; color: #6B7280 !important; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; border-bottom: 1px solid #E5E7EB !important; }
    .lv-tbody td { padding: 1rem 0.75rem; color: #374151; font-size: 0.875rem; border-bottom: 1px solid #E5E7EB; vertical-align: middle; }
    .lv-btn-dark { background-color: #111827; color: white; border-radius: 0.375rem; padding: 0.5rem 1rem; font-size: 0.875rem; transition: all 0.2s; border: none;}
    .lv-btn-dark:hover { background-color: #374151; color: white; }
    .lv-btn-outline { background-color: #ffffff; color: #374151; border: 1px solid #D1D5DB; border-radius: 0.375rem; padding: 0.5rem 1rem; font-size: 0.875rem; font-weight: 500;}
    .lv-input { border-radius: 0.375rem; border: 1px solid #D1D5DB; font-size: 0.875rem; padding: 0.5rem 0.75rem; width: 100%; }
    .modal-content.lv-modal { border-radius: 1rem; border: none; overflow: hidden; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); }

    /* Custom Style Action Upload Bukti */
    .btn-action-upload {
        background: #ECFDF5;
        color: #059669;
        border-color: #A7F3D0;
    }
    .btn-action-upload:hover {
        background: #059669;
        color: #FFFFFF;
        border-color: #059669;
        box-shadow: 0 4px 10px rgba(5, 150, 105, 0.35);
    }

    /* Style Mode Ketik Manual & Autocomplete */
    .autocomplete-results-box {
        position: absolute;
        top: calc(100% + 2px);
        left: 0;
        right: 0;
        z-index: 1060;
        background: #ffffff;
        border: 1px solid #CBD5E1;
        border-radius: 8px;
        max-height: 220px;
        overflow-y: auto;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    }
    .autocomplete-item {
        padding: 8px 12px;
        cursor: pointer;
        border-bottom: 1px solid #F1F5F9;
        transition: background-color 0.15s ease;
    }
    .autocomplete-item:last-child {
        border-bottom: none;
    }
    .autocomplete-item:hover,
    .autocomplete-item.active {
        background-color: #EFF6FF;
    }
    .btn-xs {
        padding: 0.2rem 0.55rem;
        font-size: 0.72rem;
        border-radius: 6px;
    }

    /* Pengaturan Scroll Pop-up Modal Form Serah Terima */
    .modal-dialog-scrollable {
        height: calc(100vh - 3rem) !important;
        max-height: calc(100vh - 3rem) !important;
    }
    .modal-dialog-scrollable .modal-content {
        max-height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        overflow: hidden !important;
    }
    .modal-dialog-scrollable .modal-body {
        flex: 1 1 auto !important;
        overflow-y: auto !important;
        max-height: calc(100vh - 11.5rem) !important;
        -webkit-overflow-scrolling: touch;
    }
    /* Kustomisasi scrollbar pop up agar rapi & mudah di-scroll */
    .modal-dialog-scrollable .modal-body::-webkit-scrollbar {
        width: 8px;
    }
    .modal-dialog-scrollable .modal-body::-webkit-scrollbar-track {
        background: #F3F4F6;
        border-radius: 4px;
    }
    .modal-dialog-scrollable .modal-body::-webkit-scrollbar-thumb {
        background: #CBD5E1;
        border-radius: 4px;
    }
    .modal-dialog-scrollable .modal-body::-webkit-scrollbar-thumb:hover {
        background: #94A3B8;
    }
</style>

<div class="container-fluid py-4 px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold m-0" style="color: #111827; font-size: 1.5rem;">Serah Terima Barang (Internal)</h3>
            <p class="mt-1 mb-0" style="color: #6B7280; font-size: 0.875rem;">Distribusi barang ke pegawai dan cetak Berita Acara (BAST).</p>
        </div>
        <button type="button" class="lv-btn-dark d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#modalTambahBAST">
            <i class="fa-solid fa-boxes-packing me-2"></i> Buat BAST Baru
        </button>
    </div>

    <?= $pesan; ?>

    <!-- FILTER PENCARIAN TANGGAL, BULAN, TAHUN & NAMA -->
    <div class="card lv-card bg-white mb-4 border shadow-sm">
        <div class="card-body p-3">
            <form method="GET" action="index.php" class="row g-2 align-items-end">
                <input type="hidden" name="page" value="bast_internal">
                
                <div class="col-lg-4 col-md-6">
                    <label class="form-label fw-semibold text-dark small mb-1">
                        <i class="fa-solid fa-magnifying-glass me-1 text-primary"></i> Cari Nama / Kata Kunci
                    </label>
                    <input type="text" name="cari" class="form-control lv-input" placeholder="Nama penerima, kode BAST, unit, atau penyerah..." value="<?= htmlspecialchars($cari); ?>">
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
                        <a href="index.php?page=bast_internal" class="btn btn-outline-secondary lv-btn-outline d-flex align-items-center justify-content-center" style="height: 38px;" title="Reset Filter">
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
                        — Ditemukan <b><?= count($rows_bast); ?></b> data.
                    </div>
                    <a href="index.php?page=bast_internal" class="small text-danger text-decoration-none fw-semibold">
                        <i class="fa-solid fa-xmark me-1"></i> Hapus Filter
                    </a>
                </div>
            <?php elseif ($f_bulan === 'live'): ?>
                <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="small text-muted d-flex align-items-center">
                        <span class="badge bg-success bg-opacity-10 text-success border border-success me-2 px-2 py-1">
                            <i class="fa-solid fa-circle-dot me-1"></i> Live Bulan Ini (<?= $nama_bulan_ini; ?> <?= $cur_year; ?>)
                        </span>
                        <span>Otomatis berganti bulan berikutnya saat masuk bulan baru &bull; Ditemukan <b><?= count($rows_bast); ?></b> data</span>
                    </div>
                    <a href="index.php?page=bast_internal&bulan=all" class="small text-primary text-decoration-none fw-semibold">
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
                            <th class="ps-4">Tanggal</th>
                            <th>Kode BAST</th>
                            <th>Nama Penerima</th>
                            <th>Unit Kerja</th>
                            <th>Diserahkan Oleh</th>
                            <th class="text-end pe-4" style="min-width: 230px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="lv-tbody">
                        <?php
                        // Query telah dieksekusi di atas bersama filter pencarian
                        foreach($rows_bast_paged as $data):
                            $b_files = parse_bast_files($data['file_bukti'] ?? '');
                            $count_bf = count($b_files);
                        ?>
                        <tr>
                            <td class="ps-4 text-muted" style="font-size: 0.8rem;"><?= date('d M Y', strtotime($data['tanggal'])); ?></td>
                            <td><span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-2 py-1"><?= $data['kode_bast']; ?></span></td>
                            <td class="fw-semibold text-dark"><?= $data['nama_penerima']; ?></td>
                            <td class="text-muted"><?= $data['unit_kerja']; ?></td>
                            <td class="text-muted"><?= $data['nama_penyerah']; ?></td>
                            <td class="text-end pe-4 text-nowrap">
                                <div class="btn-action-group justify-content-end">
                                    <!-- 1. CETAK BAST (PDF) -->
                                    <a href="cetak_serah_terima.php?id=<?= $data['id']; ?>" target="_blank" class="btn-action-pill btn-action-pdf" title="Cetak Formulir BAST (PDF)">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </a>

                                    <!-- 2. UPLOAD BUKTI GAMBAR (Barang Sudah Dibawa Pemohon) -->
                                    <button type="button" class="btn-action-pill btn-action-upload" data-bs-toggle="modal" data-bs-target="#modalUploadBAST<?= $data['id']; ?>" title="Upload Bukti Foto Barang Dibawa">
                                        <i class="fa-solid fa-cloud-arrow-up"></i>
                                    </button>

                                    <!-- 3. LIHAT BUKTI GAMBAR -->
                                    <?php if ($count_bf > 0): ?>
                                        <button type="button" class="btn-action-pill btn-action-view position-relative" data-bs-toggle="modal" data-bs-target="#modalLihatBuktiBAST<?= $data['id']; ?>" title="Lihat Bukti Foto Barang Dibawa (<?= $count_bf; ?> berkas)">
                                            <i class="fa-solid fa-images"></i>
                                            <?php if ($count_bf > 1): ?>
                                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem; padding: 2px 4px;">
                                                    <?= $count_bf; ?>
                                                </span>
                                            <?php endif; ?>
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn-action-pill" disabled style="opacity: 0.35; cursor: not-allowed;" title="Belum ada bukti foto barang dibawa">
                                            <i class="fa-solid fa-image"></i>
                                        </button>
                                    <?php endif; ?>

                                    <!-- 4. UNDUH GAMBAR BUKTI -->
                                    <?php if ($count_bf > 0): ?>
                                        <?php if ($count_bf == 1): ?>
                                            <a href="unduh_bukti_bast.php?id=<?= $data['id']; ?>" class="btn-action-pill btn-action-download" title="Unduh Gambar Bukti">
                                                <i class="fa-solid fa-download"></i>
                                            </a>
                                        <?php else: ?>
                                            <button type="button" class="btn-action-pill btn-action-download" data-bs-toggle="modal" data-bs-target="#modalUnduhBAST<?= $data['id']; ?>" title="Unduh Gambar Bukti (<?= $count_bf; ?> Berkas)">
                                                <i class="fa-solid fa-download"></i>
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <button type="button" class="btn-action-pill" disabled style="opacity: 0.35; cursor: not-allowed;" title="Belum ada gambar bukti untuk diunduh">
                                            <i class="fa-solid fa-download"></i>
                                        </button>
                                    <?php endif; ?>

                                    <!-- 5. EDIT DATA BAST -->
                                    <button type="button" class="btn-action-pill btn-action-edit" data-bs-toggle="modal" data-bs-target="#modalEditBAST<?= $data['id']; ?>" title="Edit Data BAST & Bukti">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>

                                    <!-- 6. HAPUS BAST -->
                                    <a href="index.php?page=bast_internal&hapus=<?= $data['id']; ?>" class="btn-action-pill btn-action-delete" onclick="return confirm('Hapus BAST ini? Stok barang akan dikembalikan otomatis.');" title="Hapus BAST">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
<?php endforeach; ?>

                        <?php if(count($rows_bast) == 0): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <?php if ($f_bulan === 'live'): ?>
                                    <i class="fa-regular fa-calendar-xmark fa-2x mb-2 d-block opacity-50 text-secondary"></i>
                                    <div>Belum ada data BAST untuk bulan ini (<b><?= $nama_bulan_ini; ?> <?= $cur_year; ?></b>).</div>
                                    <div class="mt-2">
                                        <a href="index.php?page=bast_internal&bulan=all" class="btn btn-sm btn-outline-primary">
                                            <i class="fa-solid fa-clock-rotate-left me-1"></i> Tampilkan Semua Riwayat Bulan
                                        </a>
                                    </div>
                                <?php elseif ($is_filtered): ?>
                                    <i class="fa-solid fa-filter-circle-xmark fa-2x mb-2 d-block opacity-50"></i>
                                    Tidak ada data BAST yang cocok dengan filter yang dipilih.
                                    <div class="mt-2">
                                        <a href="index.php?page=bast_internal" class="btn btn-sm btn-outline-secondary">Reset ke Bulan Ini</a>
                                    </div>
                                <?php else: ?>
                                    Belum ada data distribusi barang internal.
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

<!-- MODAL POPUP PER ITEM (UPLOAD BUKTI & EDIT BAST) -->
<?php foreach($rows_bast_paged as $data):
?>
<!-- MODAL UPLOAD BUKTI BAST -->
                        <div class="modal fade" id="modalUploadBAST<?= $data['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content lv-modal">
                                    <div class="modal-header bg-light p-3 border-bottom d-flex justify-content-between align-items-center">
                                        <h6 class="modal-title fw-bold m-0 text-dark">
                                            <i class="fa-solid fa-cloud-arrow-up me-2 text-success"></i> Upload Bukti Foto Barang Dibawa (<?= $data['kode_bast']; ?>)
                                        </h6>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="" enctype="multipart/form-data">
                                        <div class="modal-body p-4 bg-white">
                                            <input type="hidden" name="id_st" value="<?= $data['id']; ?>">
                                            <div class="alert alert-light border small text-muted mb-3">
                                                <i class="fa-solid fa-circle-info text-primary me-1"></i> Unggah foto dokumentasi / bukti serah terima bahwa barang sudah diambil dan dibawa oleh <b><?= htmlspecialchars($data['nama_penerima']); ?></b> (Unit: <?= htmlspecialchars($data['unit_kerja']); ?>).
                                            </div>
                                            <label class="form-label fw-semibold text-dark small mb-1">
                                                Pilih Foto / Dokumen Bukti (Bisa pilih lebih dari 1 gambar):
                                            </label>
                                            <input type="file" name="file_bukti[]" class="form-control lv-input" accept=".pdf, image/*" multiple required onchange="previewSelectedFiles(this, 'preview_upload_bast_<?= $data['id']; ?>')">
                                            <div id="preview_upload_bast_<?= $data['id']; ?>" class="row g-2 mt-2" style="display: none;"></div>
                                        </div>
                                        <div class="modal-footer bg-light p-3">
                                            <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="upload_bukti" class="btn btn-sm btn-success fw-semibold"><i class="fa-solid fa-cloud-arrow-up me-1"></i> Simpan & Upload Foto Bukti</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- MODAL LIHAT BUKTI BAST -->
                        <?php 
                        $b_files_modal = parse_bast_files($data['file_bukti'] ?? '');
                        $count_bf_modal = count($b_files_modal);
                        if ($count_bf_modal > 0): 
                        ?>
                        <div class="modal fade" id="modalLihatBuktiBAST<?= $data['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                                <div class="modal-content lv-modal">
                                    <div class="modal-header bg-light p-3 border-bottom d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="modal-title fw-bold m-0 text-dark">
                                                <i class="fa-solid fa-images text-primary me-2"></i> Bukti Dokumentasi Barang Dibawa: <?= $data['kode_bast']; ?>
                                            </h6>
                                            <div class="small text-muted mt-1">
                                                Penerima: <b><?= htmlspecialchars($data['nama_penerima']); ?></b> (<?= htmlspecialchars($data['unit_kerja']); ?>) &bull; <?= $count_bf_modal; ?> Berkas/Foto Terlampir
                                            </div>
                                        </div>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body p-3 bg-white">
                                        <div class="row g-3">
                                            <?php 
                                            $f_no = 1;
                                            foreach ($b_files_modal as $bf): 
                                                $bf_path = "uploads/bast/" . $bf;
                                                $ext_bf = strtolower(pathinfo($bf, PATHINFO_EXTENSION));
                                                $is_img = in_array($ext_bf, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
                                                $size_bf = file_exists($bf_path) ? round(filesize($bf_path) / 1024) : 0;
                                                $size_str = ($size_bf > 1024) ? round($size_bf / 1024, 1) . ' MB' : $size_bf . ' KB';
                                            ?>
                                            <div class="<?= ($count_bf_modal == 1) ? 'col-12' : 'col-sm-6'; ?>">
                                                <div class="border rounded-3 p-3 bg-light h-100 d-flex flex-column justify-content-between shadow-sm">
                                                    <div>
                                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                                            <span class="badge bg-secondary bg-opacity-10 text-secondary border fw-medium small">
                                                                Foto #<?= $f_no++; ?> (<?= strtoupper($ext_bf); ?>)
                                                            </span>
                                                            <span class="small text-muted"><?= $size_str; ?></span>
                                                        </div>
                                                        <?php if ($is_img): ?>
                                                            <div class="text-center bg-white p-2 border rounded-2 mb-2" style="max-height: 280px; overflow: hidden;">
                                                                <a href="<?= $bf_path; ?>" target="_blank" title="Klik untuk perbesar foto">
                                                                    <img src="<?= $bf_path; ?>" class="img-fluid rounded" style="max-height: 260px; object-fit: contain;" alt="Bukti BAST">
                                                                </a>
                                                            </div>
                                                        <?php else: ?>
                                                            <div class="text-center bg-white p-4 border rounded-2 mb-2 text-danger">
                                                                <i class="fa-solid fa-file-pdf display-4 mb-2"></i>
                                                                <div class="fw-semibold text-dark text-truncate small"><?= htmlspecialchars($bf); ?></div>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="d-flex gap-2 mt-2">
                                                        <a href="<?= $bf_path; ?>" target="_blank" class="btn btn-sm btn-primary flex-grow-1">
                                                            <i class="fa-solid fa-up-right-from-square me-1"></i> Buka Ukuran Penuh
                                                        </a>
                                                        <a href="unduh_bukti_bast.php?id=<?= $data['id']; ?>&file=<?= urlencode($bf); ?>" class="btn btn-sm btn-outline-success">
                                                            <i class="fa-solid fa-download me-1"></i> Unduh Foto
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <div class="modal-footer bg-light p-3 border-top d-flex justify-content-between flex-wrap gap-2">
                                        <div class="d-flex gap-2">
                                            <a href="unduh_bukti_bast.php?id=<?= $data['id']; ?>" class="btn btn-sm btn-success">
                                                <i class="fa-solid fa-download me-1"></i> Unduh Semua Foto (<?= $count_bf_modal; ?> Berkas)
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditBAST<?= $data['id']; ?>">
                                                <i class="fa-solid fa-pen-to-square me-1"></i> Kelola / Tambah Foto
                                            </button>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- MODAL OPSI UNDUH BUKTI BAST (JIKA LEBIH DARI 1 FILE) -->
                        <?php if ($count_bf_modal > 1): ?>
                        <div class="modal fade" id="modalUnduhBAST<?= $data['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content lv-modal">
                                    <div class="modal-header bg-light p-3 border-bottom d-flex justify-content-between align-items-center">
                                        <h6 class="modal-title fw-bold m-0 text-dark">
                                            <i class="fa-solid fa-download text-success me-2"></i> Unduh Bukti Gambar (<?= $data['kode_bast']; ?>)
                                        </h6>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body p-4 bg-white">
                                        <div class="mb-3 text-center">
                                            <a href="unduh_bukti_bast.php?id=<?= $data['id']; ?>" class="btn btn-success btn-lg w-100 py-3 shadow-sm d-flex align-items-center justify-content-center gap-2">
                                                <i class="fa-solid fa-file-zipper fs-4"></i>
                                                <div class="text-start">
                                                    <div class="fw-bold">Unduh Semua Foto Sekaligus (.ZIP)</div>
                                                    <small class="opacity-75" style="font-size: 0.75rem;">Total <?= $count_bf_modal; ?> file foto/dokumen dijadikan satu file zip</small>
                                                </div>
                                            </a>
                                        </div>

                                        <div class="d-flex align-items-center my-3">
                                            <hr class="flex-grow-1 m-0">
                                            <span class="px-2 text-muted small fw-medium">atau unduh per gambar</span>
                                            <hr class="flex-grow-1 m-0">
                                        </div>

                                        <div class="vstack gap-2" style="max-height: 220px; overflow-y: auto;">
                                            <?php 
                                            $u_no = 1;
                                            foreach ($b_files_modal as $u_f): 
                                                $u_path = "uploads/bast/" . $u_f;
                                                $u_ext = strtolower(pathinfo($u_f, PATHINFO_EXTENSION));
                                                $u_is_img = in_array($u_ext, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
                                                $u_size = file_exists($u_path) ? round(filesize($u_path) / 1024) : 0;
                                                $u_size_str = ($u_size > 1024) ? round($u_size / 1024, 1) . ' MB' : $u_size . ' KB';
                                            ?>
                                            <div class="d-flex align-items-center justify-content-between p-2 border rounded-3 bg-light">
                                                <div class="d-flex align-items-center gap-2 overflow-hidden">
                                                    <?php if ($u_is_img): ?>
                                                        <img src="<?= $u_path; ?>" class="rounded" style="width: 40px; height: 40px; object-fit: cover;" alt="Thumb">
                                                    <?php else: ?>
                                                        <div class="bg-danger bg-opacity-10 text-danger rounded d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                            <i class="fa-solid fa-file-pdf"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="text-truncate" style="max-width: 220px;">
                                                        <div class="fw-semibold text-dark small text-truncate">#<?= $u_no++; ?> - <?= htmlspecialchars($u_f); ?></div>
                                                        <div class="text-muted" style="font-size: 0.7rem;"><?= $u_size_str; ?></div>
                                                    </div>
                                                </div>
                                                <a href="unduh_bukti_bast.php?id=<?= $data['id']; ?>&file=<?= urlencode($u_f); ?>" class="btn btn-sm btn-outline-success px-3">
                                                    <i class="fa-solid fa-download me-1"></i> Unduh
                                                </a>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <div class="modal-footer bg-light p-2 px-3">
                                        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Tutup</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php endif; ?>

                        <!-- MODAL EDIT DATA BAST & KELOLA BUKTI / BARANG -->
                        <div class="modal fade" id="modalEditBAST<?= $data['id']; ?>" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
                            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                                <form method="POST" action="" enctype="multipart/form-data" class="modal-content lv-modal">
                                    <input type="hidden" name="id_st" value="<?= $data['id']; ?>">
                                    <div class="modal-header bg-light p-4 border-bottom">
                                        <h5 class="modal-title fw-bold m-0 text-dark"><i class="fa-solid fa-pen-to-square me-2 text-primary"></i> Edit Serah Terima Barang (<?= $data['kode_bast']; ?>)</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    
                                    <div class="modal-body p-4 bg-white">
                                            <div class="row mb-3">
                                                <div class="col-md-3 mb-3">
                                                    <label class="form-label fw-medium text-muted small">Tanggal Penyerahan</label>
                                                    <input type="date" name="tanggal" class="form-control lv-input" value="<?= $data['tanggal']; ?>" required>
                                                </div>
                                                <div class="col-md-3 mb-3">
                                                    <label class="form-label fw-medium text-muted small">Pihak Pertama (Penyerah)</label>
                                                    <select name="nama_penyerah" class="form-select lv-input" required>
                                                        <?php
                                                        $q_peg_ed = mysqli_query($conn, "SELECT nama_pegawai FROM pegawai ORDER BY nama_pegawai ASC");
                                                        while ($ped = mysqli_fetch_array($q_peg_ed)) { 
                                                            $sel_p = ($data['nama_penyerah'] == $ped['nama_pegawai']) ? 'selected' : '';
                                                            echo "<option value='{$ped['nama_pegawai']}' $sel_p>{$ped['nama_pegawai']}</option>"; 
                                                        }
                                                        ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-3 mb-3">
                                                    <label class="form-label fw-medium text-muted small">Pihak Kedua (Penerima)</label>
                                                    <select name="nama_penerima" class="form-select lv-input select-penerima-edit" data-target="input-unit-edit-<?= $data['id']; ?>" required>
                                                        <?php
                                                        $q_peg2_ed = mysqli_query($conn, "SELECT nama_pegawai, jabatan FROM pegawai ORDER BY nama_pegawai ASC");
                                                        while ($p2ed = mysqli_fetch_array($q_peg2_ed)) { 
                                                            $sel_p2 = ($data['nama_penerima'] == $p2ed['nama_pegawai']) ? 'selected' : '';
                                                            echo "<option value='{$p2ed['nama_pegawai']}' data-unit='{$p2ed['jabatan']}' $sel_p2>{$p2ed['nama_pegawai']}</option>"; 
                                                        }
                                                        ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-3 mb-3">
                                                    <label class="form-label fw-medium text-muted small">Unit Kerja Penerima</label>
                                                    <input type="text" name="unit_kerja" id="input-unit-edit-<?= $data['id']; ?>" class="form-control lv-input bg-light" value="<?= htmlspecialchars($data['unit_kerja']); ?>" required>
                                                </div>
                                            </div>

                                            <!-- KELOLA DOKUMEN / FOTO BUKTI BAST -->
                                            <div class="mb-4 p-3 border rounded-3 bg-light">
                                                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                                    <label class="form-label fw-bold text-dark small m-0 d-flex align-items-center">
                                                        <i class="fa-solid fa-file-signature text-primary me-2"></i> Kelola Dokumen / Foto Bukti TTD:
                                                        <?php 
                                                        $edit_files = parse_bast_files($data['file_bukti'] ?? '');
                                                        $cnt_edit = count($edit_files);
                                                        ?>
                                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary ms-2"><?= $cnt_edit; ?> Berkas Tersimpan</span>
                                                    </label>
                                                    <?php if ($cnt_edit > 0): ?>
                                                        <div class="form-check form-switch m-0">
                                                            <input class="form-check-input ms-0 me-2" type="checkbox" name="ganti_semua_bukti" value="1" id="switch_ganti_bast_<?= $data['id']; ?>" onchange="toggleGantiSemuaBast(this, '<?= $data['id']; ?>')">
                                                            <label class="form-check-label small fw-semibold text-danger cursor-pointer" for="switch_ganti_bast_<?= $data['id']; ?>">
                                                                <i class="fa-solid fa-arrows-rotate me-1"></i> Hapus SEMUA bukti lama
                                                            </label>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <?php if ($cnt_edit > 0): ?>
                                                    <div class="row g-2 mb-2">
                                                        <?php foreach ($edit_files as $fidx => $ef): 
                                                            $card_key = $data['id'] . '_' . $fidx;
                                                            $ext_ef = strtolower(pathinfo($ef, PATHINFO_EXTENSION));
                                                            $is_img_ef = in_array($ext_ef, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
                                                            $f_path = "uploads/bast/" . $ef;
                                                            $f_size = file_exists($f_path) ? round(filesize($f_path) / 1024) : 0;
                                                            $f_size_str = ($f_size > 1024) ? round($f_size / 1024, 1) . ' MB' : $f_size . ' KB';
                                                        ?>
                                                        <div class="col-6 col-sm-4 col-md-3">
                                                            <div class="card border rounded-3 p-2 position-relative bg-white shadow-sm text-center h-100" id="card_bast_file_<?= $card_key; ?>" style="transition: all 0.2s ease;">
                                                                <div class="position-absolute top-0 start-0 m-1 badge bg-danger text-white badge-dihapus d-none shadow-sm" style="font-size: 0.65rem; z-index: 2;">
                                                                    <i class="fa-solid fa-trash me-1"></i> Dihapus
                                                                </div>
                                                                <div style="height: 75px; overflow: hidden; border-radius: 0.35rem;" class="d-flex align-items-center justify-content-center bg-light">
                                                                    <?php if ($is_img_ef): ?>
                                                                        <img src="uploads/bast/<?= $ef; ?>" style="width:100%; height:100%; object-fit: cover;" alt="Bukti">
                                                                    <?php else: ?>
                                                                        <i class="fa-solid fa-file-pdf text-danger fs-1"></i>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <div class="mt-2 text-truncate small fw-semibold text-dark" title="<?= htmlspecialchars($ef); ?>" style="font-size: 0.72rem;">
                                                                    <?= htmlspecialchars($ef); ?>
                                                                </div>
                                                                <div class="text-muted" style="font-size: 0.65rem;"><?= $f_size_str; ?></div>
                                                                <div class="d-flex justify-content-between align-items-center mt-2 pt-1 border-top gap-1">
                                                                    <a href="uploads/bast/<?= $ef; ?>" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-1" style="font-size: 0.7rem;" title="Buka file">
                                                                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                                                    </a>
                                                                    <label class="form-check-label text-danger small fw-semibold m-0" style="cursor: pointer; font-size: 0.7rem;">
                                                                        <input type="checkbox" name="hapus_file_bukti[]" value="<?= $ef; ?>" class="form-check-input me-1 del-checkbox-bast" onchange="toggleCardBastFile('<?= $card_key; ?>', this.checked)">
                                                                        Hapus
                                                                    </label>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                    <div class="small text-muted mb-2">
                                                        <i class="fa-solid fa-circle-info text-primary me-1"></i> Centang "Hapus" pada foto/file yang ingin dibuang saat disimpan.
                                                    </div>
                                                    <label class="form-label text-dark small fw-semibold mb-1">
                                                        <i class="fa-solid fa-cloud-arrow-up me-1 text-primary"></i> Tambah Foto / Dokumen Bukti Baru (bisa pilih lebih dari 1 file):
                                                    </label>
                                                <?php else: ?>
                                                    <p class="text-muted small mb-2">Belum ada dokumen / bukti bertanda tangan yang tersimpan.</p>
                                                    <label class="form-label text-dark small mb-1 fw-semibold">
                                                        <i class="fa-solid fa-cloud-arrow-up me-1 text-primary"></i> Unggah File / Foto Bukti TTD (bisa lebih dari 1 gambar / PDF):
                                                    </label>
                                                <?php endif; ?>
                                                <input type="file" name="file_bukti_edit[]" class="form-control lv-input" accept=".pdf, image/*" multiple onchange="previewSelectedFiles(this, 'preview_edit_bast_<?= $data['id']; ?>')">
                                                <div id="preview_edit_bast_<?= $data['id']; ?>" class="row g-2 mt-2" style="display: none;"></div>
                                            </div>

                                            <h6 class="fw-bold mb-3 border-bottom pb-2">Rincian Barang yang Diserahkan</h6>
                                            <div class="table-responsive">
                                                <table class="table align-middle table-bast-edit" id="table-bast-edit-<?= $data['id']; ?>">
                                                    <thead class="bg-light text-muted small">
                                                        <tr>
                                                            <th width="45%" class="ps-3">
                                                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                                                    <span class="fw-bold text-dark">Nama Barang</span>
                                                                    <div class="btn-group btn-group-sm" role="group">
                                                                        <button type="button" class="btn btn-xs btn-primary active btn-global-mode" data-mode="dropdown">
                                                                            <i class="fa-solid fa-list-ul me-1"></i> Mode Dropdown
                                                                        </button>
                                                                        <button type="button" class="btn btn-xs btn-outline-primary btn-global-mode" data-mode="manual">
                                                                            <i class="fa-solid fa-keyboard me-1"></i> Mode Ketik Manual
                                                                        </button>
                                                                    </div>
                                                                </div>
                                                            </th>
                                                            <th width="20%">Sisa Stok Ready</th>
                                                            <th width="15%">Satuan</th>
                                                            <th width="15%">Qty Diberikan</th>
                                                            <th width="5%" class="text-center">Aksi</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="tbody-bast-edit" id="tbody-bast-edit-<?= $data['id']; ?>">
                                                        <?php
                                                        $q_items_ed = mysqli_query($conn, "SELECT d.*, s.nama_barang, s.satuan, s.jumlah_stok, s.kategori 
                                                                                            FROM serah_terima_internal_detail d 
                                                                                            JOIN stok_barang s ON d.kode_barang = s.kode_barang 
                                                                                            WHERE d.id_st = '{$data['id']}'");
                                                        $row_ed_count = 0;
                                                        while ($ied = mysqli_fetch_assoc($q_items_ed)):
                                                            $row_ed_count++;
                                                            // Total stok yang bisa dipilih adalah stok gudang saat ini + stok yang saat ini dipinjam di baris ini
                                                            $stok_tersedia_edit = (int)$ied['jumlah_stok'] + (int)$ied['qty'];
                                                        ?>
                                                        <tr>
                                                            <td class="ps-3 td-barang-cell" style="position: relative;">
                                                                <!-- 1. Mode Dropdown -->
                                                                <div class="wrap-mode-dropdown">
                                                                    <select class="form-select lv-input select-barang">
                                                                        <option value="" data-stok="0" data-satuan="" data-nama="">Pilih Barang...</option>
                                                                        <?php
                                                                        $q_all_b = mysqli_query($conn, "SELECT * FROM stok_barang WHERE jumlah_stok > 0 OR kode_barang = '{$ied['kode_barang']}' ORDER BY nama_barang ASC");
                                                                        while ($ab = mysqli_fetch_array($q_all_b)) {
                                                                            $is_sel = ($ab['kode_barang'] == $ied['kode_barang']) ? 'selected' : '';
                                                                            $ready_stok = ($ab['kode_barang'] == $ied['kode_barang']) ? $stok_tersedia_edit : $ab['jumlah_stok'];
                                                                            echo "<option value='{$ab['kode_barang']}' data-stok='{$ready_stok}' data-satuan='{$ab['satuan']}' data-nama='" . htmlspecialchars($ab['nama_barang'], ENT_QUOTES) . "' data-kategori='" . htmlspecialchars($ab['kategori'] ?? '', ENT_QUOTES) . "' $is_sel>{$ab['nama_barang']}</option>";
                                                                        }
                                                                        ?>
                                                                    </select>
                                                                    <div class="d-flex justify-content-between align-items-center mt-1">
                                                                        <span class="text-muted" style="font-size: 0.72rem;"><i class="fa-solid fa-list-ul me-1 text-primary"></i>Mode Dropdown</span>
                                                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none btn-switch-row-mode" data-to="manual" style="font-size: 0.74rem;">
                                                                            <i class="fa-solid fa-keyboard me-1"></i>Beralih ke Ketik Manual
                                                                        </button>
                                                                    </div>
                                                                </div>

                                                                <!-- 2. Mode Ketik Manual -->
                                                                <div class="wrap-mode-manual" style="display: none; position: relative;">
                                                                    <div class="input-group">
                                                                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                                                                        <input type="text" class="form-control lv-input border-start-0 input-barang-manual" value="<?= htmlspecialchars($ied['nama_barang']); ?>" placeholder="Ketik nama atau kode barang..." autocomplete="off">
                                                                        <button type="button" class="btn btn-outline-secondary btn-clear-manual" style="display: inline-block;" title="Hapus"><i class="fa-solid fa-xmark"></i></button>
                                                                    </div>
                                                                    <!-- Box Hasil Autocomplete Floating -->
                                                                    <div class="autocomplete-results-box shadow-sm" style="display: none;"></div>
                                                                    
                                                                    <div class="feedback-stok-match mt-1" style="min-height: 18px;">
                                                                        <span class="badge bg-success bg-opacity-10 text-success border border-success" style="font-size: 0.72rem;">
                                                                            <i class="fa-solid fa-circle-check me-1"></i> Cocok: <b><?= htmlspecialchars($ied['nama_barang']); ?></b> (Sisa: <?= $stok_tersedia_edit; ?> <?= htmlspecialchars($ied['satuan']); ?>)
                                                                        </span>
                                                                    </div>
                                                                    <div class="d-flex justify-content-end align-items-center mt-1">
                                                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-secondary btn-switch-row-mode" data-to="dropdown" style="font-size: 0.74rem;">
                                                                            <i class="fa-solid fa-list-ul me-1"></i>Beralih ke Dropdown
                                                                        </button>
                                                                    </div>
                                                                </div>

                                                                <!-- Input Hidden resmi yang dikirim ke server -->
                                                                <input type="hidden" name="kode_barang[]" class="hidden-kode-barang" value="<?= $ied['kode_barang']; ?>" required>
                                                            </td>
                                                            <td><input type="text" class="form-control lv-input bg-light border-0 input-stok" value="<?= $stok_tersedia_edit; ?>" readonly></td>
                                                            <td><input type="text" class="form-control lv-input bg-light border-0 input-satuan" value="<?= htmlspecialchars($ied['satuan']); ?>" readonly></td>
                                                            <td><input type="number" name="qty[]" class="form-control lv-input input-qty" value="<?= $ied['qty']; ?>" min="1" max="<?= $stok_tersedia_edit; ?>" required></td>
                                                            <td class="text-center">
                                                                <button type="button" class="btn btn-link text-danger p-0 btn-hapus" <?= ($row_ed_count == 1) ? 'disabled' : ''; ?>>
                                                                    <i class="fa-solid fa-circle-xmark fs-5"></i>
                                                                </button>
                                                            </td>
                                                        </tr>
                                                        <?php endwhile; ?>
                                                    </tbody>
                                                    <tfoot>
                                                        <tr>
                                                            <td colspan="5" class="text-end p-3">
                                                                <button type="button" class="lv-btn-outline text-success border-success py-1 btn-tambah-baris-edit" data-target="tbody-bast-edit-<?= $data['id']; ?>">
                                                                    <i class="fa-solid fa-plus me-1"></i> Tambah Baris Barang
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light p-3 border-top">
                                            <button type="button" class="lv-btn-outline" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="simpan_edit_bast" class="btn btn-success fw-semibold"><i class="fa-solid fa-floppy-disk me-1"></i> Simpan Perubahan BAST</button>
                                        </div>
                                    </form>
                                </div>
                            </div>

<?php endforeach; ?>

<!-- MODAL TAMBAH BAST -->
<div class="modal fade" id="modalTambahBAST" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="" enctype="multipart/form-data" class="modal-content lv-modal">
            <div class="modal-header bg-light p-4 border-bottom">
                <h5 class="modal-title fw-bold m-0 text-dark"><i class="fa-solid fa-file-signature me-2"></i> Form Serah Terima Barang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-4 bg-white">
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <label class="form-label fw-medium text-muted small">Tanggal Penyerahan</label>
                            <input type="date" name="tanggal" class="form-control lv-input" value="<?= date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label fw-medium text-muted small">Pihak Pertama (Penyerah)</label>
                            <select name="nama_penyerah" class="form-select lv-input" required>
                                <option value="" selected disabled>-- Pilih Petugas --</option>
                                <?php
                                $q_peg = mysqli_query($conn, "SELECT nama_pegawai FROM pegawai ORDER BY nama_pegawai ASC");
                                while ($p = mysqli_fetch_array($q_peg)) { echo "<option value='{$p['nama_pegawai']}'>{$p['nama_pegawai']}</option>"; }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label fw-medium text-muted small">Pihak Kedua (Penerima)</label>
                            <select name="nama_penerima" class="form-select lv-input" id="select-penerima" required>
                                <option value="" selected disabled>-- Pilih Penerima --</option>
                                <?php
                                $q_peg2 = mysqli_query($conn, "SELECT nama_pegawai, jabatan FROM pegawai ORDER BY nama_pegawai ASC");
                                while ($p2 = mysqli_fetch_array($q_peg2)) { echo "<option value='{$p2['nama_pegawai']}' data-unit='{$p2['jabatan']}'>{$p2['nama_pegawai']}</option>"; }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label fw-medium text-muted small">Unit Kerja Penerima</label>
                            <input type="text" name="unit_kerja" id="input-unit" class="form-control lv-input bg-light" readonly required>
                        </div>
                    </div>

                    <h6 class="fw-bold mb-3 border-bottom pb-2">Rincian Barang <small class="text-danger fw-normal">(Hanya stok tersedia yang muncul)</small></h6>
                    <div class="table-responsive">
                        <table class="table align-middle" id="table-bast">
                            <thead class="bg-light text-muted small">
                                <tr>
                                    <th width="45%" class="ps-3">
                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                            <span class="fw-bold text-dark">Nama Barang</span>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-xs btn-primary active btn-global-mode" data-mode="dropdown">
                                                    <i class="fa-solid fa-list-ul me-1"></i> Mode Dropdown
                                                </button>
                                                <button type="button" class="btn btn-xs btn-outline-primary btn-global-mode" data-mode="manual">
                                                    <i class="fa-solid fa-keyboard me-1"></i> Mode Ketik Manual
                                                </button>
                                            </div>
                                        </div>
                                    </th>
                                    <th width="20%">Sisa Stok Ready</th>
                                    <th width="15%">Satuan</th>
                                    <th width="15%">Qty Diberikan</th>
                                    <th width="5%" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-bast">
                                <tr>
                                    <td class="ps-3 td-barang-cell" style="position: relative;">
                                        <!-- 1. Mode Dropdown -->
                                        <div class="wrap-mode-dropdown">
                                            <select class="form-select lv-input select-barang">
                                                <option value="" data-stok="0" data-satuan="" data-nama="">Pilih Barang...</option>
                                                <?php
                                                foreach ($master_stok_bast as $b) {
                                                    if ($b['jumlah_stok'] > 0) {
                                                        echo "<option value='{$b['kode_barang']}' data-stok='{$b['jumlah_stok']}' data-satuan='{$b['satuan']}' data-nama='" . htmlspecialchars($b['nama_barang'], ENT_QUOTES) . "' data-kategori='" . htmlspecialchars($b['kategori'] ?? '', ENT_QUOTES) . "'>{$b['nama_barang']}</option>";
                                                    }
                                                }
                                                ?>
                                            </select>
                                            <div class="d-flex justify-content-between align-items-center mt-1">
                                                <span class="text-muted" style="font-size: 0.72rem;"><i class="fa-solid fa-list-ul me-1 text-primary"></i>Mode Dropdown</span>
                                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none btn-switch-row-mode" data-to="manual" style="font-size: 0.74rem;">
                                                    <i class="fa-solid fa-keyboard me-1"></i>Beralih ke Ketik Manual
                                                </button>
                                            </div>
                                        </div>

                                        <!-- 2. Mode Ketik Manual -->
                                        <div class="wrap-mode-manual" style="display: none; position: relative;">
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                                                <input type="text" class="form-control lv-input border-start-0 input-barang-manual" placeholder="Ketik nama atau kode barang..." autocomplete="off">
                                                <button type="button" class="btn btn-outline-secondary btn-clear-manual" style="display: none;" title="Hapus"><i class="fa-solid fa-xmark"></i></button>
                                            </div>
                                            <!-- Box Hasil Autocomplete Floating -->
                                            <div class="autocomplete-results-box shadow-sm" style="display: none;"></div>
                                            
                                            <div class="feedback-stok-match mt-1" style="min-height: 18px;">
                                                <span class="text-muted" style="font-size: 0.72rem;">
                                                    <i class="fa-solid fa-circle-info me-1 text-primary"></i>Ketik nama/kode barang dari master stok yang sudah diinput
                                                </span>
                                            </div>
                                            <div class="d-flex justify-content-end align-items-center mt-1">
                                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-secondary btn-switch-row-mode" data-to="dropdown" style="font-size: 0.74rem;">
                                                    <i class="fa-solid fa-list-ul me-1"></i>Beralih ke Dropdown
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Input Hidden resmi yang dikirim ke server -->
                                        <input type="hidden" name="kode_barang[]" class="hidden-kode-barang" value="" required>
                                    </td>
                                    <td><input type="text" class="form-control lv-input bg-light border-0 input-stok" readonly></td>
                                    <td><input type="text" class="form-control lv-input bg-light border-0 input-satuan" readonly></td>
                                    <td><input type="number" name="qty[]" class="form-control lv-input input-qty" min="1" required placeholder="Jml"></td>
                                    <td class="text-center"><button type="button" class="btn btn-link text-danger p-0 btn-hapus" disabled><i class="fa-solid fa-circle-xmark fs-5"></i></button></td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="5" class="text-end p-3">
                                        <button type="button" id="btn-tambah-baris" class="lv-btn-outline text-success border-success py-1"><i class="fa-solid fa-plus me-1"></i> Tambah Baris Barang</button>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- UNGGAH BUKTI TTD (OPSIONAL) -->
                    <div class="mt-4 p-3 border rounded-3 bg-light">
                        <label class="form-label fw-bold text-dark small mb-1 d-flex align-items-center">
                            <i class="fa-solid fa-cloud-arrow-up text-primary me-2"></i> Dokumen / Foto Bukti TTD (Opsional):
                        </label>
                        <div class="text-muted small mb-2">Jika dokumen fisik BAST sudah ditandatangani, Anda dapat langsung mengunggah foto / scan dokumen di sini (Bisa pilih lebih dari 1 file: PDF, JPG, PNG, WEBP).</div>
                        <input type="file" name="file_bukti_tambah[]" class="form-control lv-input" accept=".pdf, image/*" multiple onchange="previewSelectedFiles(this, 'preview_tambah_bast')">
                        <div id="preview_tambah_bast" class="row g-2 mt-2" style="display: none;"></div>
                    </div>
                </div>
                <div class="modal-footer bg-light p-3 border-top">
                    <button type="button" class="lv-btn-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="simpan_bast" class="lv-btn-dark"><i class="fa-solid fa-floppy-disk me-2"></i> Proses & Kurangi Stok</button>
                </div>
            </form>
        </div>
    </div>

<script>
    // Preview gambar / file PDF yang baru dipilih sebelum upload
    function previewSelectedFiles(input, containerId) {
        let container = document.getElementById(containerId);
        if (!container) return;
        container.innerHTML = '';
        if (!input.files || input.files.length === 0) {
            container.style.display = 'none';
            return;
        }
        container.style.display = 'flex';
        container.style.flexWrap = 'wrap';

        Array.from(input.files).forEach((file) => {
            let col = document.createElement('div');
            col.className = 'col-6 col-sm-4 col-md-3';

            let isImg = file.type.startsWith('image/') || /\.(jpe?g|png|webp|gif)$/i.test(file.name);
            let card = document.createElement('div');
            card.className = 'border rounded-3 p-2 bg-white shadow-sm text-center h-100 position-relative';
            card.style.fontSize = '0.75rem';

            if (isImg) {
                let img = document.createElement('img');
                img.className = 'rounded mb-1';
                img.style.width = '100%';
                img.style.height = '70px';
                img.style.objectFit = 'cover';
                img.src = URL.createObjectURL(file);
                card.appendChild(img);
            } else {
                let iconBox = document.createElement('div');
                iconBox.className = 'bg-danger bg-opacity-10 text-danger rounded mb-1 d-flex align-items-center justify-content-center';
                iconBox.style.width = '100%';
                iconBox.style.height = '70px';
                iconBox.innerHTML = '<i class="fa-solid fa-file-pdf fs-2"></i>';
                card.appendChild(iconBox);
            }

            let nameDiv = document.createElement('div');
            nameDiv.className = 'text-truncate fw-semibold text-dark';
            nameDiv.style.maxWidth = '100%';
            nameDiv.title = file.name;
            nameDiv.textContent = file.name;
            card.appendChild(nameDiv);

            let sizeDiv = document.createElement('div');
            sizeDiv.className = 'text-muted';
            sizeDiv.style.fontSize = '0.65rem';
            let kb = Math.round(file.size / 1024);
            sizeDiv.textContent = (kb > 1024 ? (kb / 1024).toFixed(1) + ' MB' : kb + ' KB');
            card.appendChild(sizeDiv);

            col.appendChild(card);
            container.appendChild(col);
        });
    }

    // Toggle card style saat checkbox hapus dicentang
    function toggleCardBastFile(key, isChecked) {
        let card = document.getElementById('card_bast_file_' + key);
        if (!card) return;
        let badge = card.querySelector('.badge-dihapus');
        if (isChecked) {
            card.style.opacity = '0.4';
            card.style.borderColor = '#dc3545';
            card.style.backgroundColor = '#fff5f5';
            if (badge) badge.classList.remove('d-none');
        } else {
            card.style.opacity = '1';
            card.style.borderColor = '';
            card.style.backgroundColor = '#ffffff';
            if (badge) badge.classList.add('d-none');
        }
    }

    // Toggle semua checkbox hapus pada modal edit
    function toggleGantiSemuaBast(checkbox, modalId) {
        let isChecked = checkbox.checked;
        let modal = document.getElementById('modalEditBAST' + modalId);
        if (!modal) return;
        let checkboxes = modal.querySelectorAll('.del-checkbox-bast');
        checkboxes.forEach(cb => {
            cb.checked = isChecked;
            let cardElem = cb.closest('.card');
            if (cardElem && cardElem.id) {
                let cardKey = cardElem.id.replace('card_bast_file_', '');
                toggleCardBastFile(cardKey, isChecked);
            }
        });
    }

    // Master Stok Barang Data untuk Mode Ketik Manual & Autocomplete
    const masterStokData = <?= json_encode($master_stok_all); ?>;

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Fungsi memilih item di dalam baris (Sinkronisasi Mode Ketik Manual & Dropdown)
    function selectItemInRow(tr, item) {
        if (!tr || !item) return;

        let kode = item.kode_barang || '';
        let nama = item.nama_barang || '';
        let stok = parseInt(item.jumlah_stok) || 0;
        let sat  = item.satuan || 'pcs';
        let kat  = item.kategori || '-';

        // 1. Set Hidden Input Kode Barang & Text Input Manual
        tr.find('.hidden-kode-barang').val(kode);
        tr.find('.input-barang-manual').val(nama);
        tr.find('.btn-clear-manual').show();

        // 2. Set Dropdown Select
        let select = tr.find('.select-barang');
        select.val(kode);
        // Jika kode belum ada di select (misal di edit modal), tambahkan option baru
        if (kode && !select.val()) {
            select.append(new Option(nama + ' (Sisa: ' + stok + ' ' + sat + ')', kode, true, true));
            select.find('option:last').attr('data-stok', stok).attr('data-satuan', sat).attr('data-nama', nama);
        }

        // 3. Set Input Stok Ready & Satuan
        tr.find('.input-stok').val(stok);
        tr.find('.input-satuan').val(sat);

        // 4. Set Maximum Qty Input
        let inputQty = tr.find('.input-qty');
        inputQty.attr('max', stok > 0 ? stok : 1);
        if (!inputQty.val() || parseInt(inputQty.val()) < 1) {
            inputQty.val(1);
        } else if (parseInt(inputQty.val()) > stok && stok > 0) {
            inputQty.val(stok);
        }

        // 5. Update Feedback Badge
        let badgeHtml = stok > 0
            ? '<span class="badge bg-success bg-opacity-10 text-success border border-success" style="font-size:0.72rem;"><i class="fa-solid fa-circle-check me-1"></i> Cocok: <b>' + escapeHtml(nama) + '</b> [' + escapeHtml(kat) + '] (Sisa: ' + stok + ' ' + escapeHtml(sat) + ')</span>'
            : '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger" style="font-size:0.72rem;"><i class="fa-solid fa-triangle-exclamation me-1"></i> <b>' + escapeHtml(nama) + '</b> (Stok Gudang Habis)</span>';
        
        tr.find('.feedback-stok-match').html(badgeHtml);
        tr.find('.autocomplete-results-box').hide();
    }

    // Fungsi Reset Item di dalam baris
    function resetItemInRow(tr) {
        tr.find('.hidden-kode-barang').val('');
        tr.find('.select-barang').val('');
        tr.find('.input-barang-manual').val('');
        tr.find('.btn-clear-manual').hide();
        tr.find('.input-stok').val('');
        tr.find('.input-satuan').val('');
        tr.find('.input-qty').removeAttr('max').val('');
        tr.find('.autocomplete-results-box').hide().html('');
        tr.find('.feedback-stok-match').html('<span class="text-muted" style="font-size:0.72rem;"><i class="fa-solid fa-circle-info me-1 text-primary"></i>Ketik nama/kode barang dari master stok yang sudah diinput</span>');
    }

    $(document).ready(function() {
        // Auto-fill Unit Kerja Tambah BAST
        $('#select-penerima').change(function() {
            var unit = $(this).find(':selected').data('unit');
            $('#input-unit').val(unit || '');
        });

        // Auto-fill Unit Kerja Edit BAST
        $(document).on('change', '.select-penerima-edit', function() {
            let targetId = $(this).data('target');
            let unit = $(this).find(':selected').data('unit');
            $('#' + targetId).val(unit || '');
        });

        // =========================================================
        // 1. EVENT SAAT BARANG DIPILIH DARI MODE DROPDOWN
        // =========================================================
        $(document).on('change', '.select-barang', function() {
            let tr = $(this).closest('tr');
            let sel = $(this).find('option:selected');
            let kode = sel.val();

            if (!kode) {
                resetItemInRow(tr);
                return;
            }

            let nama = sel.data('nama') || sel.text();
            let stokMax = sel.data('stok');
            let satuan = sel.data('satuan');
            let kategori = sel.data('kategori') || '-';

            let item = {
                kode_barang: kode,
                nama_barang: nama,
                jumlah_stok: stokMax,
                satuan: satuan,
                kategori: kategori
            };
            selectItemInRow(tr, item);
        });

        // =========================================================
        // 2. EVENT KETIK MANUAL & AUTOCOMPLETE LIVE
        // =========================================================
        $(document).on('input focus', '.input-barang-manual', function() {
            let input = $(this);
            let tr = input.closest('tr');
            let query = input.val().trim().toLowerCase();
            let box = tr.find('.autocomplete-results-box');

            if (!query) {
                tr.find('.btn-clear-manual').hide();
                // Tampilkan beberapa barang ready saat input kosong dan fokus
                let resultsHtml = '<div class="p-1 text-muted small border-bottom bg-light px-2" style="font-size: 0.7rem;"><i class="fa-solid fa-boxes-stacked me-1"></i>Pilih barang dari master stok:</div>';
                let displayed = 0;
                for (let i = 0; i < masterStokData.length && displayed < 8; i++) {
                    let it = masterStokData[i];
                    resultsHtml += `
                        <div class="autocomplete-item" data-kode="${escapeHtml(it.kode_barang)}">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="text-dark small">${escapeHtml(it.nama_barang)}</strong>
                                <span class="badge ${it.jumlah_stok > 0 ? 'bg-success bg-opacity-10 text-success border border-success' : 'bg-danger bg-opacity-10 text-danger border border-danger'}" style="font-size: 0.7rem;">Sisa: ${it.jumlah_stok} ${escapeHtml(it.satuan)}</span>
                            </div>
                            <div class="text-muted" style="font-size: 0.68rem;">Kode: <span class="text-primary font-monospace">${escapeHtml(it.kode_barang)}</span> &bull; Kat: ${escapeHtml(it.kategori)}</div>
                        </div>`;
                    displayed++;
                }
                box.html(resultsHtml).show();
                return;
            }

            tr.find('.btn-clear-manual').show();

            // Cek apakah query persis sama (exact match) dengan kode atau nama
            let exact = masterStokData.find(i => i.nama_barang.toLowerCase() === query || i.kode_barang.toLowerCase() === query);
            if (exact) {
                selectItemInRow(tr, exact);
                return;
            }

            // Filter pencarian
            let matches = masterStokData.filter(function(it) {
                return it.nama_barang.toLowerCase().indexOf(query) !== -1 ||
                       it.kode_barang.toLowerCase().indexOf(query) !== -1 ||
                       (it.kategori && it.kategori.toLowerCase().indexOf(query) !== -1);
            });

            if (matches.length > 0) {
                let resultsHtml = '';
                let maxShow = Math.min(matches.length, 12);
                for (let i = 0; i < maxShow; i++) {
                    let it = matches[i];
                    resultsHtml += `
                        <div class="autocomplete-item" data-kode="${escapeHtml(it.kode_barang)}">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="text-dark small">${escapeHtml(it.nama_barang)}</strong>
                                <span class="badge ${it.jumlah_stok > 0 ? 'bg-success bg-opacity-10 text-success border border-success' : 'bg-danger bg-opacity-10 text-danger border border-danger'}" style="font-size: 0.7rem;">Sisa: ${it.jumlah_stok} ${escapeHtml(it.satuan)}</span>
                            </div>
                            <div class="text-muted" style="font-size: 0.68rem;">Kode: <span class="text-primary font-monospace">${escapeHtml(it.kode_barang)}</span> &bull; Kat: ${escapeHtml(it.kategori)}</div>
                        </div>`;
                }
                box.html(resultsHtml).show();
                tr.find('.feedback-stok-match').html('<span class="text-primary small" style="font-size:0.72rem;"><i class="fa-solid fa-magnifying-glass me-1"></i> Ditemukan ' + matches.length + ' barang cocok. Sentuh/klik barang yang dimaksud.</span>');
            } else {
                box.html('<div class="p-2 text-center text-muted small"><i class="fa-solid fa-triangle-exclamation text-warning me-1"></i> Barang tidak ditemukan di Master Stok Barang</div>').show();
                tr.find('.hidden-kode-barang').val('');
                tr.find('.select-barang').val('');
                tr.find('.input-stok').val('');
                tr.find('.input-satuan').val('');
                tr.find('.input-qty').removeAttr('max');
                tr.find('.feedback-stok-match').html('<span class="text-danger small" style="font-size:0.72rem;"><i class="fa-solid fa-circle-xmark me-1"></i> Tidak ditemukan barang yang cocok di master stok!</span>');
            }
        });

        // Klik salah satu saran autocomplete
        $(document).on('click', '.autocomplete-item', function(e) {
            e.preventDefault();
            let kode = $(this).data('kode');
            let item = masterStokData.find(i => i.kode_barang === kode);
            let tr = $(this).closest('tr');
            if (item && tr.length) {
                selectItemInRow(tr, item);
            }
        });

        // Tombol hapus/clear pada mode ketik manual
        $(document).on('click', '.btn-clear-manual', function(e) {
            e.preventDefault();
            let tr = $(this).closest('tr');
            resetItemInRow(tr);
            tr.find('.input-barang-manual').focus();
        });

        // Tutup box autocomplete jika klik di luar
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.wrap-mode-manual').length) {
                $('.autocomplete-results-box').hide();
            }
        });

        // =========================================================
        // 3. TOGGLE GLOBAL MODE (DROPDOWN VS KETIK MANUAL) DI HEADER
        // =========================================================
        $(document).on('click', '.btn-global-mode', function() {
            let mode = $(this).data('mode');
            let table = $(this).closest('table');

            table.find('.btn-global-mode').removeClass('btn-primary active').addClass('btn-outline-primary');
            $(this).removeClass('btn-outline-primary').addClass('btn-primary active');

            if (mode === 'manual') {
                table.find('tbody tr .wrap-mode-dropdown').hide();
                table.find('tbody tr .wrap-mode-manual').show();
            } else {
                table.find('tbody tr .wrap-mode-manual').hide();
                table.find('tbody tr .wrap-mode-dropdown').show();
            }
        });

        // =========================================================
        // 4. TOGGLE PER-BARIS (GANTI KE MANUAL / GANTI KE DROPDOWN)
        // =========================================================
        $(document).on('click', '.btn-switch-row-mode', function(e) {
            e.preventDefault();
            let to = $(this).data('to');
            let tr = $(this).closest('tr');

            if (to === 'manual') {
                tr.find('.wrap-mode-dropdown').hide();
                tr.find('.wrap-mode-manual').fadeIn(150);
                tr.find('.input-barang-manual').focus();
            } else {
                tr.find('.wrap-mode-manual').hide();
                tr.find('.wrap-mode-dropdown').fadeIn(150);
                tr.find('.select-barang').focus();
            }
        });

        // Validasi Manual Qty melebihi stok
        $(document).on('input', '.input-qty', function() {
            let max = parseInt($(this).attr('max'));
            let val = parseInt($(this).val());
            if (max && val > max) {
                alert('Maaf, jumlah diminta melebihi stok yang tersedia (' + max + ')!');
                $(this).val(max);
            }
        });

        // =========================================================
        // 5. TAMBAH BARIS BARU DI FORM TAMBAH BAST
        // =========================================================
        $('#btn-tambah-baris').click(function() {
            let table = $('#table-bast');
            let barisBaru = $('#tbody-bast tr:first').clone(); 

            // Reset seluruh nilai baris baru
            resetItemInRow(barisBaru);
            barisBaru.find('.btn-hapus').prop('disabled', false); 

            // Cek mode header yang sedang aktif
            let isManualMode = table.find('.btn-global-mode[data-mode="manual"]').hasClass('active');
            if (isManualMode) {
                barisBaru.find('.wrap-mode-dropdown').hide();
                barisBaru.find('.wrap-mode-manual').show();
            } else {
                barisBaru.find('.wrap-mode-manual').hide();
                barisBaru.find('.wrap-mode-dropdown').show();
            }

            $('#tbody-bast').append(barisBaru); 

            // Scroll otomatis ke bawah agar baris baru langsung terlihat
            let modalBody = $(this).closest('.modal-body');
            modalBody.animate({ scrollTop: modalBody[0].scrollHeight }, 200);
        });

        // =========================================================
        // 6. TAMBAH BARIS BARU DI FORM EDIT BAST
        // =========================================================
        $(document).on('click', '.btn-tambah-baris-edit', function() {
            let targetId = $(this).data('target');
            let tbody = $('#' + targetId);
            let table = tbody.closest('table');
            let barisBaru = tbody.find('tr:first').clone();

            // Reset seluruh nilai baris baru
            resetItemInRow(barisBaru);
            barisBaru.find('.btn-hapus').prop('disabled', false);

            // Cek mode header yang sedang aktif
            let isManualMode = table.find('.btn-global-mode[data-mode="manual"]').hasClass('active');
            if (isManualMode) {
                barisBaru.find('.wrap-mode-dropdown').hide();
                barisBaru.find('.wrap-mode-manual').show();
            } else {
                barisBaru.find('.wrap-mode-manual').hide();
                barisBaru.find('.wrap-mode-dropdown').show();
            }

            tbody.append(barisBaru);

            // Scroll otomatis ke bawah
            let modalBody = $(this).closest('.modal-body');
            modalBody.animate({ scrollTop: modalBody[0].scrollHeight }, 200);
        });

        // Hapus Baris
        $(document).on('click', '.btn-hapus', function() {
            let tbody = $(this).closest('tbody');
            if (tbody.find('tr').length > 1) {
                $(this).closest('tr').remove();
            }
        });

        // =========================================================
        // 7. VALIDASI FORM SEBELUM SUBMIT
        // =========================================================
        $('form').on('submit', function(e) {
            let form = $(this);
            let hiddenKodes = form.find('.hidden-kode-barang');
            if (hiddenKodes.length > 0) {
                let hasInvalid = false;
                hiddenKodes.each(function() {
                    let kode = $(this).val();
                    let tr = $(this).closest('tr');
                    let qty = parseInt(tr.find('.input-qty').val()) || 0;
                    if (!kode || qty <= 0) {
                        hasInvalid = true;
                        tr.addClass('table-danger');
                        setTimeout(function() { tr.removeClass('table-danger'); }, 2500);
                    }
                });

                if (hasInvalid) {
                    alert('Harap pastikan semua baris barang telah dipilih atau diketik dengan nama barang yang valid dari master stok serta jumlah kuantitas lebih dari 0!');
                    e.preventDefault();
                    return false;
                }
            }
        });
    });
</script>