<?php
$pesan = "";

// ==========================================
// 1. LOGIKA HAPUS DATA PERMINTAAN (BATCH / ITEM)
// ==========================================
if (isset($_GET['hapus'])) {
    $target = mysqli_real_escape_string($conn, $_GET['hapus']);
    try {
        // Cek apakah target adalah kode_pengajuan
        $cek_kode = mysqli_query($conn, "SELECT COUNT(*) as c FROM permintaan_barang WHERE kode_pengajuan = '$target'");
        $r_cek = mysqli_fetch_assoc($cek_kode);
        if ($r_cek && (int)$r_cek['c'] > 0) {
            mysqli_query($conn, "DELETE FROM permintaan_barang WHERE kode_pengajuan = '$target'");
        } else {
            $id_num = (int)str_replace('ID_', '', $target);
            mysqli_query($conn, "DELETE FROM permintaan_barang WHERE id = '$id_num'");
        }
        if (function_exists('catat_log')) {
            catat_log($conn, 'Permintaan Barang Dihapus', "Pengajuan permintaan barang (Target: $target) telah dihapus.", 'danger', 'Permintaan Barang', 'HAPUS', 'index.php?page=permintaan');
        }
        $_SESSION['swal_flash'] = ['type' => 'success', 'title' => 'Berhasil!', 'text' => 'Data pengajuan permintaan barang berhasil dihapus!'];
        header("Location: index.php?page=permintaan");
        exit;
    } catch (Exception $e) {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal menghapus data: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}

// ==========================================
// 2. LOGIKA EDIT PERMINTAAN BATCH (SEKALIGUS BANYAK ITEM)
// ==========================================
if (isset($_POST['edit_permintaan_batch'])) {
    $batch_key      = mysqli_real_escape_string($conn, $_POST['batch_key'] ?? '');
    $kode_pengajuan = mysqli_real_escape_string($conn, $_POST['kode_pengajuan'] ?? '');
    $pemohon        = mysqli_real_escape_string($conn, $_POST['nama_pemohon'] ?? '');
    $unit           = mysqli_real_escape_string($conn, $_POST['unit_kerja'] ?? '');
    $no_hp          = mysqli_real_escape_string($conn, $_POST['no_hp'] ?? '');
    $tanggal        = !empty($_POST['tanggal']) ? mysqli_real_escape_string($conn, $_POST['tanggal']) : date('Y-m-d');
    $ket            = mysqli_real_escape_string($conn, $_POST['keterangan'] ?? '');

    // Fallback jika no_hp kosong di input, ambil dari master pegawai
    if (empty($no_hp) && !empty($pemohon)) {
        $q_chk_hp = mysqli_query($conn, "SELECT no_hp FROM pegawai WHERE nama_pegawai = '$pemohon' LIMIT 1");
        if ($r_chk_hp = mysqli_fetch_assoc($q_chk_hp)) {
            $no_hp = $r_chk_hp['no_hp'];
        }
    }

    $kode_arr       = $_POST['kode_barang'] ?? [];
    $qty_arr        = $_POST['jumlah'] ?? [];

    if (!is_array($kode_arr)) $kode_arr = [$kode_arr];
    if (!is_array($qty_arr)) $qty_arr = [$qty_arr];

    mysqli_begin_transaction($conn);
    try {
        $target_kode = !empty($kode_pengajuan) ? $kode_pengajuan : '';
        if (!empty($target_kode)) {
            mysqli_query($conn, "DELETE FROM permintaan_barang WHERE kode_pengajuan = '$target_kode' AND status = 'pending'");
        } else {
            $id_num = (int)str_replace('ID_', '', $batch_key);
            mysqli_query($conn, "DELETE FROM permintaan_barang WHERE id = '$id_num' AND status = 'pending'");
            $target_kode = "REQ-" . date('Ymd') . "-" . str_pad($id_num, 3, "0", STR_PAD_LEFT);
        }

        $count = 0;
        for ($i = 0; $i < count($kode_arr); $i++) {
            $kb = mysqli_real_escape_string($conn, $kode_arr[$i] ?? '');
            $qt = (int)($qty_arr[$i] ?? 0);
            if (!empty($kb) && $qt > 0) {
                mysqli_query($conn, "INSERT INTO permintaan_barang 
                    (tanggal, kode_pengajuan, nama_pemohon, unit_kerja, no_hp, kode_barang, jumlah, keterangan, status) 
                    VALUES 
                    ('$tanggal', '$target_kode', '$pemohon', '$unit', '$no_hp', '$kb', '$qt', '$ket', 'pending')");
                $count++;
            }
        }

        if ($count > 0) {
            mysqli_commit($conn);
            if (function_exists('catat_log')) {
                catat_log($conn, 'Permintaan Barang Diperbarui', "Pengajuan permintaan untuk $pemohon ($target_kode) diperbarui ($count item barang).", 'info', 'Permintaan Barang', 'EDIT', 'index.php?page=permintaan');
            }
            $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3'>
                <i class='fa-solid fa-circle-check me-2'></i> Pengajuan permintaan untuk <b>$pemohon</b> (Kode: <code>$target_kode</code>) berhasil diperbarui (<b>$count item barang</b>)!
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
        } else {
            mysqli_rollback($conn);
            $pesan = "<div class='alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3'>
                <i class='fa-solid fa-triangle-exclamation me-2'></i> Tidak ada item barang yang dipilih atau kuantitas bernilai 0.
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
        }
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>
            Gagal memperbarui pengajuan: " . $e->getMessage() . "
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
        </div>";
    }
}

// ==========================================
// 3. LOGIKA TAMBAH PERMINTAAN BARU (BANYAK ITEM DALAM 1 NAMA)
// ==========================================
if (isset($_POST['simpan_permintaan'])) {
    $pemohon   = mysqli_real_escape_string($conn, $_POST['nama_pemohon'] ?? '');
    $unit      = mysqli_real_escape_string($conn, $_POST['unit_kerja'] ?? '');
    $no_hp     = mysqli_real_escape_string($conn, $_POST['no_hp'] ?? '');
    $tanggal   = !empty($_POST['tanggal']) ? mysqli_real_escape_string($conn, $_POST['tanggal']) : date('Y-m-d');
    $ket       = mysqli_real_escape_string($conn, $_POST['keterangan'] ?? '');

    // Fallback jika no_hp kosong di input, ambil dari master pegawai
    if (empty($no_hp) && !empty($pemohon)) {
        $q_chk_hp = mysqli_query($conn, "SELECT no_hp FROM pegawai WHERE nama_pegawai = '$pemohon' LIMIT 1");
        if ($r_chk_hp = mysqli_fetch_assoc($q_chk_hp)) {
            $no_hp = $r_chk_hp['no_hp'];
        }
    }

    $kode_arr  = $_POST['kode_barang'] ?? [];
    $qty_arr   = $_POST['jumlah'] ?? [];

    if (!is_array($kode_arr)) {
        $kode_arr = [$kode_arr];
    }
    if (!is_array($qty_arr)) {
        $qty_arr = [$qty_arr];
    }

    // Generate Kode Pengajuan Unik untuk batch permintaan ini
    $q_max = mysqli_query($conn, "SELECT MAX(id) as max_id FROM permintaan_barang");
    $r_max = mysqli_fetch_assoc($q_max);
    $next_id = ($r_max['max_id'] ? $r_max['max_id'] : 0) + 1;
    $kode_pengajuan = "REQ-" . date('Ymd') . "-" . str_pad($next_id, 3, "0", STR_PAD_LEFT);

    mysqli_begin_transaction($conn);
    try {
        $count = 0;
        for ($i = 0; $i < count($kode_arr); $i++) {
            $kb = mysqli_real_escape_string($conn, $kode_arr[$i]);
            $qt = (int)($qty_arr[$i] ?? 0);
            if (!empty($kb) && $qt > 0) {
                mysqli_query($conn, "INSERT INTO permintaan_barang 
                    (tanggal, kode_pengajuan, nama_pemohon, unit_kerja, no_hp, kode_barang, jumlah, keterangan, status) 
                    VALUES 
                    ('$tanggal', '$kode_pengajuan', '$pemohon', '$unit', '$no_hp', '$kb', '$qt', '$ket', 'pending')");
                $count++;
            }
        }
        
        if ($count > 0) {
            mysqli_commit($conn);
            if (function_exists('catat_log')) {
                catat_log($conn, 'Permintaan Barang Baru Diajukan', "Pengajuan permintaan baru oleh $pemohon ($unit) sebanyak $count item barang (Kode: $kode_pengajuan). Menunggu persetujuan.", 'warning', 'Permintaan Barang', 'TAMBAH', 'index.php?page=persetujuan');
            }
            $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3'>
                <i class='fa-solid fa-circle-check me-2'></i> Berhasil mengajukan <b>$count item barang</b> sekaligus untuk <b>$pemohon</b> (Kode: <code>$kode_pengajuan</code>). Menunggu evaluasi & persetujuan!
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
        } else {
            mysqli_rollback($conn);
            $pesan = "<div class='alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3'>
                <i class='fa-solid fa-triangle-exclamation me-2'></i> Tidak ada item barang yang dipilih atau kuantitas bernilai 0.
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
        }
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>
            Gagal menyimpan pengajuan: " . $e->getMessage() . "
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
        </div>";
    }
}

// Ambil Daftar Stok Barang untuk Modal Tambah & Edit (Lengkap dengan Kategori)
$stok_master_list = [];
$q_stok_all = mysqli_query($conn, "SELECT kode_barang, nama_barang, kategori, jumlah_stok, satuan FROM stok_barang ORDER BY nama_barang ASC");
if ($q_stok_all) {
    while ($s = mysqli_fetch_assoc($q_stok_all)) {
        $stok_master_list[] = $s;
    }
}

// ==========================================
// 4. FILTER PENCARIAN TANGGAL, BULAN, TAHUN, KATEGORI & NAMA (LIVE BULAN INI)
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
    $where[] = "(p.nama_pemohon LIKE '%$cari%' OR p.unit_kerja LIKE '%$cari%' OR p.kode_pengajuan LIKE '%$cari%' OR s.nama_barang LIKE '%$cari%' OR s.kategori LIKE '%$cari%' OR p.keterangan LIKE '%$cari%')";
}
if (!empty($f_tanggal)) {
    // Jika tanggal spesifik dipilih, prioritaskan tanggal tersebut
    $where[] = "DATE(p.tanggal) = '$f_tanggal'";
} else {
    $is_live_month = false;
    if ($f_bulan === 'live') {
        $where[] = "MONTH(p.tanggal) = '$cur_month'";
        if ($f_tahun <= 0) {
            $where[] = "YEAR(p.tanggal) = '$cur_year'";
        }
        $is_live_month = true;
    } elseif ($f_bulan === 'all') {
        $is_live_month = false;
    } elseif (is_numeric($f_bulan) && (int)$f_bulan >= 1 && (int)$f_bulan <= 12) {
        $b_int = (int)$f_bulan;
        $where[] = "MONTH(p.tanggal) = '$b_int'";
    }

    if ($f_tahun > 0) {
        $where[] = "YEAR(p.tanggal) = '$f_tahun'";
    }
}
$where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Ambil seluruh data dengan LEFT JOIN stok_barang untuk mendapatkan kategori & stok
$query = "SELECT p.*, s.nama_barang, s.satuan, s.kategori, s.jumlah_stok 
          FROM permintaan_barang p 
          LEFT JOIN stok_barang s ON p.kode_barang = s.kode_barang 
          $where_sql
          ORDER BY p.id DESC";
$tampil = mysqli_query($conn, $query);

// ========================================================
// 5. GROUPING DATA BERDASARKAN KODE PENGAJUAN & REKAP KALKULASI DI-ACC
// ========================================================
$groups_permintaan    = [];
$total_item_count     = 0;
$grand_total_acc_qty  = 0;   // Akumulasi seluruh kuantitas barang yang telah disetujui (ACC / hasil evaluasi)
$grand_total_all_qty  = 0;   // Akumulasi seluruh kuantitas barang yang diajukan
$rekap_barang_acc     = [];  // Rekapitulasi per barang yang di-ACC (Kalkulasi Otomatis Sesuai Filter)
$set_pengajuan_acc    = [];  // Pengajuan yang memiliki item di-ACC

if ($tampil) {
    while ($row = mysqli_fetch_array($tampil)) {
        $total_item_count++;
        $qty = (int)$row['jumlah'];
        $st  = strtolower($row['status'] ?? 'pending');
        $grand_total_all_qty += $qty;

        // Kunci kelompok: kode_pengajuan jika ada, atau fallback ke ID_{id}
        $grp_key = !empty($row['kode_pengajuan']) ? $row['kode_pengajuan'] : ('ID_' . $row['id']);
        
        if (!isset($groups_permintaan[$grp_key])) {
            $groups_permintaan[$grp_key] = [
                'key'               => $grp_key,
                'kode_pengajuan'    => $row['kode_pengajuan'] ?? '',
                'tanggal'           => $row['tanggal'],
                'nama_pemohon'      => $row['nama_pemohon'],
                'unit_kerja'        => $row['unit_kerja'],
                'no_hp'             => $row['no_hp'] ?? '',
                'keterangan'        => $row['keterangan'],
                'items'             => [],
                'total_qty'         => 0,
                'total_qty_acc'     => 0,
                'total_qty_pending' => 0,
                'total_qty_ditolak' => 0,
                'satuan_display'    => $row['satuan'] ?? 'Pcs',
                'status_counts'     => [
                    'pending'   => 0,
                    'disetujui' => 0,
                    'ditolak'   => 0
                ]
            ];
        }

        $groups_permintaan[$grp_key]['items'][] = $row;
        $groups_permintaan[$grp_key]['total_qty'] += $qty;
        
        if (isset($groups_permintaan[$grp_key]['status_counts'][$st])) {
            $groups_permintaan[$grp_key]['status_counts'][$st]++;
        } else {
            $groups_permintaan[$grp_key]['status_counts']['pending']++;
        }

        if ($st === 'disetujui') {
            $groups_permintaan[$grp_key]['total_qty_acc'] += $qty;
            $grand_total_acc_qty += $qty;
            $set_pengajuan_acc[$grp_key] = true;

            // Masukkan ke rekapitulasi kalkulasi barang di-ACC untuk periode filter ini
            $kb = $row['kode_barang'];
            if (!isset($rekap_barang_acc[$kb])) {
                $rekap_barang_acc[$kb] = [
                    'kode_barang' => $kb,
                    'nama_barang' => $row['nama_barang'] ?? $kb,
                    'kategori'    => $row['kategori'] ?? 'Umum',
                    'satuan'      => $row['satuan'] ?? 'Unit',
                    'total_qty'   => 0,
                    'pemohon'     => []
                ];
            }
            $rekap_barang_acc[$kb]['total_qty'] += $qty;
            $rekap_barang_acc[$kb]['pemohon'][] = $row['nama_pemohon'] . ' (' . $qty . ' ' . ($row['satuan'] ?? 'Unit') . ')';
        } elseif ($st === 'ditolak') {
            $groups_permintaan[$grp_key]['total_qty_ditolak'] += $qty;
        } else {
            $groups_permintaan[$grp_key]['total_qty_pending'] += $qty;
        }
    }
}
$is_filtered = (!empty($cari) || !empty($f_tanggal) || $f_bulan !== 'live' || !empty($f_tahun));

// Pagination Setup (20 Data Pengajuan per Halaman)
$limit = 20;
$cur_page = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$total_data = count($groups_permintaan);
$total_pages = ceil($total_data / $limit);
$offset = ($cur_page - 1) * $limit;
$groups_permintaan_paged = array_slice($groups_permintaan, $offset, $limit, true);

// Deteksi URL form publik & IP server
$protocol_pub = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 0) == 443) ? "https://" : "http://";
$host_pub = $_SERVER['HTTP_HOST'] ?? 'localhost';
$base_path_pub = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
$public_form_url = $protocol_pub . $host_pub . ($base_path_pub ? $base_path_pub : '') . '/public_permintaan.php';
$server_ip_pub = gethostbyname(gethostname());
?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<style>
    .lv-card { border-radius: 0.75rem; border: 1px solid #E5E7EB; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06); }
    .lv-thead th { background-color: #F9FAFB !important; color: #6B7280 !important; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; padding-top: 0.85rem; padding-bottom: 0.85rem; border-top: 1px solid #E5E7EB; border-bottom: 1px solid #E5E7EB !important; }
    .lv-tbody td { padding: 0.95rem 0.75rem; color: #374151; font-size: 0.85rem; border-bottom: 1px solid #E5E7EB; vertical-align: middle; }
    .lv-input { border-radius: 0.5rem; border: 1px solid #D1D5DB; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); font-size: 0.85rem; padding: 0.55rem 0.85rem; width: 100%; }
    .lv-input:focus { border-color: #6366F1; box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2); outline: none; }
    .modal-content.lv-modal { border-radius: 1rem; border: none; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); overflow: hidden; }
    .lv-modal-header { background-color: #ffffff; border-bottom: 1px solid #E5E7EB; padding: 1.15rem 1.5rem; }
    .lv-modal-footer { background-color: #F9FAFB; border-top: 1px solid #E5E7EB; padding: 0.9rem 1.5rem; }
    .item-chip { background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 0.5rem; transition: all 0.2s; }
    .item-chip:hover { border-color: #CBD5E1; background-color: #F1F5F9; }
    .btn-action-group { gap: 8px !important; }
    .btn-action-pill { width: 34px !important; height: 34px !important; border-radius: 8px !important; transition: all 0.18s ease; }
    .btn-action-pill:hover { transform: translateY(-2px); }

    /* ========================================================
       PENGATURAN MODAL FORM AUTO-ADJUST (TANPA PERLU ZOOM-OUT)
       ======================================================== */
    .modal-dialog-scrollable {
        height: calc(100vh - 2.5rem) !important;
        height: calc(100dvh - 2.5rem) !important;
        max-height: calc(100vh - 2.5rem) !important;
        max-height: calc(100dvh - 2.5rem) !important;
        margin: 1.25rem auto !important;
    }
    .modal-dialog-scrollable .modal-content {
        max-height: 100% !important;
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        overflow: hidden !important;
    }
    .modal-dialog-scrollable .lv-modal-header {
        flex-shrink: 0 !important;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    .modal-dialog-scrollable .modal-body {
        flex: 1 1 auto !important;
        min-height: 0 !important;
        overflow-y: auto !important;
        scroll-behavior: smooth;
    }
    .modal-dialog-scrollable .lv-modal-footer {
        flex-shrink: 0 !important;
        position: sticky;
        bottom: 0;
        z-index: 10;
    }

    /* Pembungkus Tabel Daftar Item agar Responsif dan Auto-Scroll */
    .modal-table-items-wrapper {
        min-height: 280px;
        max-height: min(380px, 50vh);
        overflow-y: auto;
        border: 1px solid #E5E7EB;
        border-radius: 0.5rem;
    }
    .modal-table-items-wrapper thead th {
        position: sticky;
        top: 0;
        background-color: #F8FAFC !important;
        z-index: 3;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
    }

    /* Scrollbar Halus & Rapi */
    .modal-dialog-scrollable .modal-body::-webkit-scrollbar,
    .modal-table-items-wrapper::-webkit-scrollbar {
        width: 7px;
        height: 7px;
    }
    .modal-dialog-scrollable .modal-body::-webkit-scrollbar-track,
    .modal-table-items-wrapper::-webkit-scrollbar-track {
        background: #F1F5F9;
        border-radius: 4px;
    }
    .modal-dialog-scrollable .modal-body::-webkit-scrollbar-thumb,
    .modal-table-items-wrapper::-webkit-scrollbar-thumb {
        background: #CBD5E1;
        border-radius: 4px;
    }
    .modal-dialog-scrollable .modal-body::-webkit-scrollbar-thumb:hover,
    .modal-table-items-wrapper::-webkit-scrollbar-thumb:hover {
        background: #94A3B8;
    }

    /* Style Tombol Switch Mode Per-Baris */
    .btn-switch-row-mode {
        border-color: #D1D5DB;
        background-color: #F9FAFB;
        color: #4B5563;
        transition: all 0.15s ease;
    }
    .btn-switch-row-mode:hover {
        background-color: #EEF2FF;
        border-color: #6366F1;
        color: #4F46E5;
    }

    /* Style Mode Ketik Manual & Autocomplete Floating */
    .wrap-mode-manual {
        position: relative !important;
        width: 100%;
    }

    .autocomplete-results-box {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        z-index: 1055;
        background: #ffffff;
        border: 1px solid #CBD5E1;
        border-radius: 8px;
        max-height: 230px;
        overflow-y: auto;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.2), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
    }

    .autocomplete-item {
        padding: 8px 12px;
        cursor: pointer;
        border-bottom: 1px solid #F1F5F9;
        transition: background-color 0.15s ease;
        text-align: left;
    }
    .autocomplete-item:last-child {
        border-bottom: none;
    }
    .autocomplete-item:hover,
    .autocomplete-item.active {
        background-color: #EEF2FF;
    }
</style>

<div class="container-fluid py-4 px-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h3 class="fw-bold m-0" style="color: #111827; font-size: 1.5rem;">Permintaan Barang</h3>
            <p class="mt-1 mb-0" style="color: #6B7280; font-size: 0.875rem;">Ajukan dan pantau status permintaan barang / inventaris (1 pemohon dapat mengajukan banyak item & dilengkapi kategori).</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-outline-dark fw-semibold d-flex align-items-center shadow-sm" data-bs-toggle="modal" data-bs-target="#modalBarcodePublik" style="border-radius: 8px; padding: 0.55rem 1rem; border-color: #D1D5DB; background: #fff;">
                <i class="fa-solid fa-qrcode me-2 text-primary fs-5"></i> Barcode Form Publik
            </button>
            <button type="button" class="lv-btn-primary d-flex align-items-center shadow" data-bs-toggle="modal" data-bs-target="#modalTambahPermintaan">
                <i class="fa-solid fa-plus me-2"></i> Ajukan Permintaan Baru
            </button>
        </div>
    </div>

    <?= $pesan; ?>

    <!-- FILTER PENCARIAN TANGGAL, BULAN, TAHUN & NAMA / KATEGORI -->
    <div class="card lv-card bg-white mb-4 border shadow-sm">
        <div class="card-body p-3.5">
            <form method="GET" action="index.php" class="row g-2.5 align-items-end" id="form-filter-permintaan">
                <input type="hidden" name="page" value="permintaan">
                
                <div class="<?= $is_filtered ? 'col-lg-3 col-md-6 col-12' : 'col-lg-4 col-md-6 col-12'; ?>">
                    <label class="form-label fw-semibold text-dark small mb-1">
                        <i class="fa-solid fa-magnifying-glass me-1 text-primary"></i> Cari Nama / Barang / Kategori
                    </label>
                    <input type="text" name="cari" class="form-control lv-input" placeholder="Nama pemohon, kode, kategori, atau barang..." value="<?= htmlspecialchars($cari); ?>">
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

                <div class="<?= $is_filtered ? 'col-lg-1 col-md-3 col-6' : 'col-lg-2 col-md-3 col-6'; ?>">
                    <label class="form-label fw-semibold text-dark small mb-1">
                        <i class="fa-solid fa-calendar-week me-1 text-primary"></i> Tahun
                    </label>
                    <select name="tahun" class="form-select lv-input">
                        <option value="0">Semua</option>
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

                <!-- GRUP TOMBOL FILTER, RESET & KALKULASI BARANG (DIRAPIKAN DENGAN JARAK PAS) -->
                <div class="<?= $is_filtered ? 'col-lg-4 col-md-9 col-12' : 'col-lg-2 col-md-3 col-6'; ?> d-flex gap-2.5 align-items-end">
                    <button type="submit" class="btn btn-primary lv-btn-primary px-3.5 py-2 text-nowrap d-inline-flex align-items-center justify-content-center gap-1.5 <?= $is_filtered ? '' : 'w-100'; ?>" title="Terapkan Filter" style="min-height: 40px; border-radius: 0.5rem;">
                        <i class="fa-solid fa-filter"></i> Filter
                    </button>
                    <?php if ($is_filtered): ?>
                        <a href="index.php?page=permintaan" class="btn btn-outline-secondary lv-btn-outline px-3 py-2 text-nowrap d-inline-flex align-items-center justify-content-center gap-1.5" title="Reset Filter" style="min-height: 40px; border-radius: 0.5rem;">
                            <i class="fa-solid fa-rotate-left"></i> Reset
                        </a>
                        <a href="cetak_kalkulasi_vendor.php?tanggal=<?= urlencode($f_tanggal); ?>&bulan=<?= urlencode($f_bulan); ?>&tahun=<?= $f_tahun; ?>&cari=<?= urlencode($cari); ?>" 
                           target="_blank" 
                           id="btn-kalkulasi-vendor" 
                           class="btn text-white fw-bold px-3.5 py-2 text-nowrap d-inline-flex align-items-center justify-content-center gap-1.5 shadow-sm" 
                           style="background-color: #059669; border-color: #059669; min-height: 40px; border-radius: 0.5rem;" 
                           title="Kalkulasi Kebutuhan Barang yang di-ACC & Ekspor PDF untuk Vendor">
                            <i class="fa-solid fa-calculator"></i> Kalkulasi Barang
                        </a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($is_filtered): ?>
                <div class="mt-3 pt-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-2.5">
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-3 py-2" style="font-size: 0.78rem;">
                        <i class="fa-solid fa-filter me-1.5"></i> Filter Aktif: 
                        <?= !empty($cari) ? "Keyword: '<b>" . htmlspecialchars($cari) . "</b>' " : ''; ?>
                        <?= !empty($f_tanggal) ? "Tanggal: <b>" . date('d/m/Y', strtotime($f_tanggal)) . "</b> " : ''; ?>
                        <?= empty($f_tanggal) && ($f_bulan === 'all') ? "<b>Semua Bulan</b> " : ''; ?>
                        <?= empty($f_tanggal) && ($f_bulan !== 'live' && is_numeric($f_bulan)) ? "Bulan: <b>" . $daftar_bulan[(int)$f_bulan] . "</b> " : ''; ?>
                        <?= empty($f_tanggal) && !empty($f_tahun) ? "Tahun: <b>" . $f_tahun . "</b> " : ''; ?>
                        &bull; (<b><?= count($groups_permintaan); ?></b> pengajuan &bull; <b><?= $total_item_count; ?></b> item barang)
                        &bull; <span class="text-success fw-bold"><i class="fa-solid fa-circle-check me-1"></i>Total di-ACC: <?= $grand_total_acc_qty; ?> unit</span>
                    </span>
                    <a href="index.php?page=permintaan" class="btn btn-sm btn-outline-danger px-3 py-1.5 rounded-2 d-inline-flex align-items-center gap-1.5 fw-semibold text-decoration-none" style="font-size: 0.78rem;">
                        <i class="fa-solid fa-xmark"></i> Hapus Filter
                    </a>
                </div>
            <?php elseif ($f_bulan === 'live'): ?>
                <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="small text-muted d-flex align-items-center flex-wrap gap-2">
                        <span class="badge bg-success bg-opacity-10 text-success border border-success px-2.5 py-1">
                            <i class="fa-solid fa-circle-dot me-1"></i> Live Bulan Ini (<?= $nama_bulan_ini; ?> <?= $cur_year; ?>)
                        </span>
                        <span>Otomatis berganti bulan berikutnya saat masuk bulan baru &bull; Ditemukan <b><?= count($groups_permintaan); ?></b> pengajuan (<b><?= $total_item_count; ?></b> item)</span>
                    </div>
                    <a href="index.php?page=permintaan&bulan=all" class="small text-primary text-decoration-none fw-semibold">
                        <i class="fa-solid fa-clock-rotate-left me-1"></i> Tampilkan Semua Riwayat Bulan
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($is_filtered): ?>
    <!-- KARTU REKAPITULASI TOTAL BARANG YANG TELAH DI-ACC (HANYA MUNCUL KETIKA SELESAI DIFILTER) -->
    <div class="card lv-card mb-4 border-0 shadow-sm" style="background: linear-gradient(135deg, #ECFDF5 0%, #FFFFFF 100%); border-left: 5px solid #10B981 !important;">
        <div class="card-body p-3.5">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px; background-color: #059669 !important;">
                        <i class="fa-solid fa-calculator fs-5"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h6 class="fw-bold text-dark m-0" style="font-size: 0.98rem;">
                                Rekapitulasi Total Barang yang Telah di-ACC
                            </h6>
                            <span class="badge bg-success bg-opacity-15 text-success border border-success rounded-pill px-2.5 py-0.5 fw-semibold" style="font-size: 0.72rem;">
                                <?= !empty($f_tanggal) ? 'Filter Tanggal: ' . date('d M Y', strtotime($f_tanggal)) : ($f_bulan === 'live' ? 'Periode: Bulan Ini (' . $nama_bulan_ini . ' ' . $cur_year . ')' : 'Sesuai Filter'); ?>
                            </span>
                        </div>
                        <div class="text-muted small mt-1" style="font-size: 0.78rem;">
                            Menampilkan seluruh item dan kuantitas barang yang disetujui (ACC / hasil evaluasi) yang otomatis mengikuti filter tanggal.
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-3">
                    <div class="bg-white px-3.5 py-1.5 rounded-3 border border-success border-opacity-30 shadow-2xs text-end">
                        <div class="text-secondary small fw-semibold" style="font-size: 0.7rem; text-transform: uppercase;">Total Kuantitas di-ACC</div>
                        <div class="d-flex align-items-baseline gap-1 justify-content-end">
                            <span class="fw-bold fs-4 text-success" style="line-height: 1.1;"><?= $grand_total_acc_qty; ?></span>
                            <span class="text-muted fw-semibold small">Unit/Pcs</span>
                        </div>
                    </div>
                    <a href="cetak_kalkulasi_vendor.php?tanggal=<?= urlencode($f_tanggal); ?>&bulan=<?= urlencode($f_bulan); ?>&tahun=<?= $f_tahun; ?>&cari=<?= urlencode($cari); ?>" 
                       target="_blank" 
                       class="btn text-white fw-bold px-3.5 py-2 text-nowrap d-inline-flex align-items-center gap-2 shadow-sm" 
                       style="background-color: #059669; border-color: #059669; border-radius: 0.5rem; min-height: 40px;" 
                       title="Cetak/Ekspor PDF Kalkulasi Barang yang di-ACC ke Vendor">
                        <i class="fa-solid fa-file-invoice"></i> Cetak Rekap Vendor (PDF)
                    </a>
                </div>
            </div>

            <!-- DAFTAR CHIP ITEM HASIL ACC SESUAI FILTER TANGGAL -->
            <?php if (!empty($rekap_barang_acc)): ?>
                <div class="mt-3 pt-2.5 border-top border-success border-opacity-15 d-flex align-items-center gap-2 flex-wrap">
                    <span class="text-secondary fw-semibold small me-1">
                        <i class="fa-solid fa-boxes-stacked text-success me-1"></i> Rincian Item di-ACC (<?= count($rekap_barang_acc); ?> Jenis):
                    </span>
                    <?php foreach ($rekap_barang_acc as $item_acc): ?>
                        <div class="badge bg-white text-dark border border-success border-opacity-25 px-2.5 py-1.5 rounded-2 d-inline-flex align-items-center gap-2 shadow-2xs" style="font-size: 0.8rem;">
                            <span class="fw-bold text-dark"><?= htmlspecialchars($item_acc['nama_barang']); ?></span>
                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary rounded-pill px-1.5 py-0.5" style="font-size: 0.68rem;">
                                <?= htmlspecialchars($item_acc['kategori']); ?>
                            </span>
                            <span class="badge text-white fw-bold px-2 py-0.5 rounded" style="background-color: #059669 !important;">
                                <?= $item_acc['total_qty']; ?> <?= htmlspecialchars($item_acc['satuan']); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="mt-2 pt-2 border-top border-success border-opacity-15 text-muted small fst-italic">
                    <i class="fa-solid fa-circle-info text-secondary me-1"></i> Belum ada barang yang berstatus disetujui (ACC) pada filter ini.
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- TABEL UTAMA (1 NAMA 1 BARIS UNTUK BANYAK ITEM) -->
    <div class="card lv-card bg-white mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-borderless align-middle mb-0">
                    <thead class="lv-thead">
                        <tr>
                            <th class="ps-4" style="width: 140px;">Tanggal & Kode</th>
                            <th style="width: 210px;">Pemohon & Unit</th>
                            <th>Barang yang Diminta & Kategori</th>
                            <th class="text-center" style="width: 110px;">Total Qty</th>
                            <th class="text-center" style="width: 170px;">Status</th>
                            <th class="text-end pe-4" style="width: 175px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="lv-tbody">
                        <?php
                        foreach($groups_permintaan_paged as $grp):
                            $tot_items   = count($grp['items']);
                            $n_pending   = $grp['status_counts']['pending'] ?? 0;
                            $n_disetujui = $grp['status_counts']['disetujui'] ?? 0;
                            $n_ditolak   = $grp['status_counts']['ditolak'] ?? 0;

                            // Evaluasi status agregat untuk grup ini
                            if ($n_pending == $tot_items) {
                                $badge_style = "bg-warning bg-opacity-10 text-warning border-warning";
                                $icon_status = "fa-clock";
                                $status_text = "Menunggu Persetujuan";
                                $can_edit    = true;
                            } elseif ($n_disetujui == $tot_items) {
                                $badge_style = "bg-success bg-opacity-10 text-success border-success";
                                $icon_status = "fa-circle-check";
                                $status_text = "Disetujui";
                                $can_edit    = false;
                            } elseif ($n_ditolak == $tot_items) {
                                $badge_style = "bg-danger bg-opacity-10 text-danger border-danger";
                                $icon_status = "fa-circle-xmark";
                                $status_text = "Ditolak";
                                $can_edit    = false;
                            } else {
                                $badge_style = "bg-info bg-opacity-10 text-info border-info";
                                $icon_status = "fa-list-check";
                                $status_text = "$n_disetujui/$tot_items Disetujui";
                                $can_edit    = ($n_pending > 0);
                            }

                            $safe_id = preg_replace('/[^a-zA-Z0-9_-]/', '_', $grp['key']);
                        ?>
                        <tr>
                            <!-- 1. TANGGAL & KODE PENGAJUAN -->
                            <td class="ps-4 text-nowrap align-top pt-3">
                                <div style="color: #6B7280; font-size: 0.8rem; font-weight: 600;">
                                    <?= date('d M Y', strtotime($grp['tanggal'])); ?>
                                </div>
                                <?php if (!empty($grp['kode_pengajuan'])): ?>
                                    <div class="mt-1">
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary font-monospace" style="font-size: 0.68rem;">
                                            <?= htmlspecialchars($grp['kode_pengajuan']); ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                <div class="mt-1">
                                    <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">
                                        <i class="fa-solid fa-boxes-stacked me-1"></i><?= $tot_items; ?> Jenis Barang
                                    </span>
                                </div>
                            </td>

                            <!-- 2. PEMOHON & UNIT KERJA -->
                            <td class="align-top pt-3">
                                <div class="fw-bold text-dark" style="font-size: 0.9rem;"><?= htmlspecialchars($grp['nama_pemohon']); ?></div>
                                <div class="text-muted small mt-0.5">
                                    <i class="fa-solid fa-building me-1 opacity-50 text-secondary"></i> <?= htmlspecialchars($grp['unit_kerja']); ?>
                                </div>
                                <?php if (!empty($grp['keterangan'])): ?>
                                    <div class="text-truncate text-muted small mt-1.5 fst-italic" style="max-width: 220px;" title="<?= htmlspecialchars($grp['keterangan']); ?>">
                                        <i class="fa-regular fa-comment-dots me-1 text-primary"></i> <?= htmlspecialchars($grp['keterangan']); ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <!-- 3. BARANG YANG DIMINTA BESERTA KATEGORI (HANYA MUNCUL 1 ITEM, SISANYA MELALUI CETAK PDF) -->
                            <td class="align-top py-3">
                                <?php 
                                $first_item = $grp['items'][0]; 
                                ?>
                                <div class="item-chip p-2 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <!-- Nama Barang -->
                                        <span class="fw-semibold text-dark" style="font-size: 0.86rem;">
                                            <i class="fa-solid fa-box text-secondary opacity-60 me-1"></i><?= htmlspecialchars($first_item['nama_barang'] ?? $first_item['kode_barang']); ?>
                                        </span>
                                        <!-- Kategori Badge -->
                                        <?php if (!empty($first_item['kategori'])): ?>
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary rounded-pill px-2 py-0.5" style="font-size: 0.7rem; font-weight: 600;">
                                                <i class="fa-solid fa-layer-group me-1"></i><?= htmlspecialchars($first_item['kategori']); ?>
                                            </span>
                                        <?php endif; ?>
                                        <!-- Kode Barang -->
                                        <?php if (!empty($first_item['kode_barang'])): ?>
                                            <span class="badge bg-white text-muted border px-1.5 py-0.5 font-monospace" style="font-size: 0.68rem;">
                                                <?= htmlspecialchars($first_item['kode_barang']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="d-flex align-items-center gap-2">
                                        <!-- Qty & Satuan -->
                                        <span class="badge bg-white text-dark border px-2 py-1 fw-bold shadow-2xs" style="font-size: 0.8rem;">
                                            <?= $first_item['jumlah']; ?> <span class="fw-normal text-muted"><?= htmlspecialchars($first_item['satuan'] ?? ''); ?></span>
                                        </span>
                                    </div>
                                </div>

                                <?php if ($tot_items > 1): ?>
                                    <div class="mt-1.5 d-flex align-items-center gap-2 flex-wrap">
                                        <button type="button" class="btn btn-sm btn-light border px-2 py-0.5 d-inline-flex align-items-center gap-1 text-secondary" style="font-size: 0.72rem; font-weight: 600;" data-bs-toggle="collapse" data-bs-target="#collapseItems_<?= $safe_id; ?>" aria-expanded="false" title="Klik untuk melihat/sembunyikan seluruh <?= $tot_items; ?> item di layar">
                                            <i class="fa-solid fa-list-ul text-primary"></i> + <?= ($tot_items - 1); ?> Item Lainnya <i class="fa-solid fa-chevron-down ms-1" style="font-size: 0.65rem;"></i>
                                        </button>
                                        <a href="cetak_permintaan.php?kode=<?= urlencode(!empty($grp['kode_pengajuan']) ? $grp['kode_pengajuan'] : $grp['key']); ?>" 
                                           target="_blank" 
                                           class="small text-decoration-none text-primary fw-semibold d-inline-flex align-items-center" 
                                           style="font-size: 0.76rem;" 
                                           title="Lihat semua <?= $tot_items; ?> item di Dokumen PDF">
                                            <i class="fa-solid fa-file-pdf me-1 text-danger"></i> Rincian Lengkap di PDF
                                        </a>
                                    </div>

                                    <!-- Collapse Item List -->
                                    <div class="collapse mt-2" id="collapseItems_<?= $safe_id; ?>">
                                        <div class="p-2 bg-light rounded border">
                                            <div class="small fw-bold text-secondary mb-1.5" style="font-size: 0.72rem;">Daftar Seluruh <?= $tot_items; ?> Item:</div>
                                            <div class="d-flex flex-column gap-1.5">
                                                <?php foreach ($grp['items'] as $idx => $it): ?>
                                                    <div class="d-flex align-items-center justify-content-between p-1.5 bg-white rounded border border-light-subtle" style="font-size: 0.78rem;">
                                                        <div class="d-flex align-items-center gap-1.5">
                                                            <span class="text-muted small"><?= ($idx + 1); ?>.</span>
                                                            <span class="fw-semibold text-dark"><?= htmlspecialchars($it['nama_barang'] ?? $it['kode_barang']); ?></span>
                                                            <?php if (!empty($it['kategori'])): ?>
                                                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-1.5 py-0.5 rounded-pill" style="font-size: 0.65rem;">
                                                                    <?= htmlspecialchars($it['kategori']); ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div>
                                                            <span class="badge <?= ($it['status'] === 'disetujui') ? 'bg-success bg-opacity-10 text-success border border-success' : (($it['status'] === 'ditolak') ? 'bg-danger bg-opacity-10 text-danger border border-danger' : 'bg-warning bg-opacity-10 text-warning border border-warning'); ?> px-2 py-0.5 fw-bold">
                                                                <?= $it['jumlah']; ?> <?= htmlspecialchars($it['satuan'] ?? ''); ?> (<?= ucfirst($it['status']); ?>)
                                                            </span>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <!-- 4. TOTAL JUMLAH QTY -->
                            <td class="text-center align-top pt-3">
                                <span class="fw-bold fs-6 text-dark"><?= ($grp['total_qty_acc'] > 0) ? $grp['total_qty_acc'] : $grp['total_qty']; ?></span> 
                                <div class="text-muted" style="font-size: 0.72rem;"><?= $tot_items; ?> macam barang</div>
                            </td>

                            <!-- 5. STATUS -->
                            <td class="text-center align-top pt-3">
                                <span class="lv-badge border <?= $badge_style; ?>">
                                    <i class="fa-regular <?= $icon_status; ?> me-1" style="font-size: 0.8rem;"></i> <?= $status_text; ?>
                                </span>
                            </td>

                            <!-- 6. AKSI (DETAILS, CETAK PDF, EDIT BATCH, HAPUS BATCH) -->
                            <td class="text-end pe-4 text-nowrap align-top pt-3">
                                <div class="btn-action-group justify-content-end">
                                    <!-- TOMBOL DETAILS (LIHAT LENGKAP DETAILS ITEM) -->
                                    <button type="button" 
                                            class="btn-action-pill btn-action-view" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalDetailPermintaan_<?= $safe_id; ?>" 
                                            title="Lihat Rincian Lengkap Seluruh Item">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>

                                    <!-- TOMBOL CETAK FORMULIR PERMINTAAN (PDF ARSIP) -->
                                    <a href="cetak_permintaan.php?kode=<?= urlencode(!empty($grp['kode_pengajuan']) ? $grp['kode_pengajuan'] : $grp['key']); ?>" 
                                       target="_blank" 
                                       class="btn-action-pill btn-action-pdf" 
                                       title="Cetak Formulir Permintaan (PDF Arsip)">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </a>

                                    <?php if ($can_edit): ?>
                                        <button type="button" class="btn-action-pill btn-action-edit" title="Edit Pengajuan (Bisa ubah/tambah barang)" data-bs-toggle="modal" data-bs-target="#modalEditBatch_<?= $safe_id; ?>">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn-action-pill" title="Pengajuan telah diproses" disabled style="opacity: 0.35; cursor: not-allowed;">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <a href="index.php?page=permintaan&hapus=<?= urlencode(!empty($grp['kode_pengajuan']) ? $grp['kode_pengajuan'] : $grp['key']); ?>" 
                                       class="btn-action-pill btn-action-delete" 
                                       title="Hapus Pengajuan Ini" 
                                       onclick="return confirm('Yakin ingin menghapus seluruh pengajuan permintaan ini (<?= $tot_items; ?> item barang)?');">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                        <?php if(count($groups_permintaan) == 0): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5" style="color: #6B7280;">
                                <?php if ($f_bulan === 'live'): ?>
                                    <i class="fa-regular fa-calendar-xmark fs-1 text-muted opacity-50 mb-3 d-block"></i>
                                    <div>Belum ada pengajuan permintaan barang untuk bulan ini (<b><?= $nama_bulan_ini; ?> <?= $cur_year; ?></b>).</div>
                                    <div class="mt-2">
                                        <a href="index.php?page=permintaan&bulan=all" class="btn btn-sm btn-outline-primary">
                                            <i class="fa-solid fa-clock-rotate-left me-1"></i> Tampilkan Semua Riwayat Bulan
                                        </a>
                                    </div>
                                <?php elseif ($is_filtered): ?>
                                    <i class="fa-solid fa-filter-circle-xmark fs-1 text-muted opacity-50 mb-3 d-block"></i>
                                    Tidak ada data permintaan barang yang cocok dengan filter yang dipilih.
                                    <div class="mt-2">
                                        <a href="index.php?page=permintaan" class="btn btn-sm btn-outline-secondary">Reset ke Bulan Ini</a>
                                    </div>
                                <?php else: ?>
                                    <i class="fa-solid fa-clipboard-list fs-1 mb-2 text-muted opacity-50 d-block"></i>
                                    Belum ada pengajuan permintaan barang.
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                    <?php if ($is_filtered && count($groups_permintaan) > 0): ?>
                    <tfoot class="border-top border-2" style="background-color: #F8FAFC !important;">
                        <tr>
                            <th colspan="3" class="ps-4 py-3 text-start">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-success text-white p-1.5 rounded" style="background-color: #059669 !important;">
                                        <i class="fa-solid fa-calculator"></i>
                                    </span>
                                    <div>
                                        <span class="fw-bold text-dark" style="font-size: 0.88rem;">
                                            TOTAL BARANG YANG TELAH DI-ACC (HASIL EVALUASI)
                                        </span>
                                        <div class="text-muted fw-normal" style="font-size: 0.75rem;">
                                            Otomatis mengikuti filter aktif &bull; <?= !empty($f_tanggal) ? 'Tanggal: <b>' . date('d/m/Y', strtotime($f_tanggal)) . '</b>' : ($f_bulan === 'live' ? 'Bulan Ini (' . $nama_bulan_ini . ' ' . $cur_year . ')' : 'Semua Periode'); ?>
                                        </div>
                                    </div>
                                </div>
                            </th>
                            <th class="text-center py-3">
                                <div class="d-inline-flex flex-column align-items-center">
                                    <span class="fw-bold text-success fs-5">
                                        <?= $grand_total_acc_qty; ?>
                                    </span>
                                    <span class="badge bg-success bg-opacity-15 text-success border border-success px-1.5 py-0.5" style="font-size: 0.7rem;">
                                        <?= count($rekap_barang_acc); ?> Jenis Barang
                                    </span>
                                </div>
                            </th>
                            <th class="text-center py-3">
                                <span class="badge bg-success text-white px-2.5 py-1 rounded-pill" style="background-color: #059669 !important; font-size: 0.75rem;">
                                    <i class="fa-solid fa-check-double me-1"></i> Ter-ACC
                                </span>
                            </th>
                            <th class="text-end pe-4 py-3">
                                <a href="cetak_kalkulasi_vendor.php?tanggal=<?= urlencode($f_tanggal); ?>&bulan=<?= urlencode($f_bulan); ?>&tahun=<?= $f_tahun; ?>&cari=<?= urlencode($cari); ?>" 
                                   target="_blank" 
                                   class="btn btn-sm btn-outline-success fw-bold text-nowrap" 
                                   title="Ekspor Kalkulasi PDF Vendor">
                                    <i class="fa-solid fa-print me-1"></i> PDF Vendor
                                </a>
                            </th>
                        </tr>
                    </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
        <?= render_pagination($cur_page, $total_pages, $total_data, $limit); ?>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL-MODAL DETAILS LENGKAP ITEM PERMINTAAN              -->
<!-- ======================================================== -->
<?php 
foreach($groups_permintaan_paged as $grp):
    $safe_id = preg_replace('/[^a-zA-Z0-9_-]/', '_', $grp['key']);
    $tot_items = count($grp['items']);
    $n_pending = $grp['status_counts']['pending'] ?? 0;
    $n_disetujui = $grp['status_counts']['disetujui'] ?? 0;
    $n_ditolak = $grp['status_counts']['ditolak'] ?? 0;

    if ($n_pending == $tot_items) {
        $modal_status_badge = '<span class="badge bg-warning bg-opacity-10 text-warning border border-warning px-2.5 py-1"><i class="fa-regular fa-clock me-1"></i> Menunggu Persetujuan</span>';
    } elseif ($n_disetujui == $tot_items) {
        $modal_status_badge = '<span class="badge bg-success bg-opacity-10 text-success border border-success px-2.5 py-1"><i class="fa-solid fa-circle-check me-1"></i> Disetujui (di-ACC)</span>';
    } elseif ($n_ditolak == $tot_items) {
        $modal_status_badge = '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger px-2.5 py-1"><i class="fa-solid fa-circle-xmark me-1"></i> Ditolak</span>';
    } else {
        $modal_status_badge = '<span class="badge bg-info bg-opacity-10 text-info border border-info px-2.5 py-1"><i class="fa-solid fa-list-check me-1"></i> ' . $n_disetujui . '/' . $tot_items . ' Disetujui</span>';
    }
?>
<div class="modal fade" id="modalDetailPermintaan_<?= $safe_id; ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="modal-title fw-bold m-0 text-dark d-flex align-items-center gap-2" style="font-size: 1.15rem;">
                        <i class="fa-solid fa-circle-info text-primary"></i> Detail Pengajuan Permintaan Barang
                    </h5>
                    <p class="text-muted small m-0 mt-1">
                        Kode: <code class="fw-bold"><?= !empty($grp['kode_pengajuan']) ? $grp['kode_pengajuan'] : $grp['key']; ?></code> &bull; Tanggal: <?= date('d M Y', strtotime($grp['tanggal'])); ?>
                    </p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            
            <div class="modal-body p-4" style="background-color: #ffffff;">
                <!-- 1. IDENTITAS PEMOHON -->
                <div class="card p-3 mb-4 bg-light border-0 rounded-3">
                    <div class="row g-2">
                        <div class="col-sm-4">
                            <span class="text-muted small d-block">Nama Pemohon:</span>
                            <span class="fw-bold text-dark fs-6"><?= htmlspecialchars($grp['nama_pemohon']); ?></span>
                        </div>
                        <div class="col-sm-4">
                            <span class="text-muted small d-block">Unit Kerja:</span>
                            <span class="fw-semibold text-dark"><i class="fa-solid fa-building opacity-50 me-1"></i><?= htmlspecialchars($grp['unit_kerja']); ?></span>
                        </div>
                        <div class="col-sm-4">
                            <span class="text-muted small d-block">Status Pengajuan:</span>
                            <div class="mt-0.5"><?= $modal_status_badge; ?></div>
                        </div>
                        <?php if (!empty($grp['keterangan'])): ?>
                            <div class="col-12 mt-2 pt-2 border-top">
                                <span class="text-muted small d-block">Alasan / Keperluan Permintaan:</span>
                                <span class="text-dark fst-italic"><i class="fa-regular fa-comment-dots me-1 text-primary"></i><?= htmlspecialchars($grp['keterangan']); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 2. TABEL RINCIAN LENGKAP SELURUH ITEM BARANG -->
                <div class="d-flex justify-content-between align-items-center mb-2.5 flex-wrap gap-2">
                    <h6 class="fw-bold text-dark m-0">
                        <i class="fa-solid fa-boxes-stacked me-1.5 text-primary"></i> Rincian Seluruh Item Barang (<?= $tot_items; ?> Macam Item)
                    </h6>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-light text-secondary border px-2.5 py-1">
                            Total Diminta: <b><?= $grp['total_qty']; ?></b> <?= htmlspecialchars($grp['satuan_display']); ?>
                        </span>
                        <?php if ($grp['total_qty_acc'] > 0): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success px-2.5 py-1 fw-bold">
                                Total di-ACC: <?= $grp['total_qty_acc']; ?> <?= htmlspecialchars($grp['satuan_display']); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="table-responsive border rounded-3 mb-3">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr style="font-size: 0.78rem; text-transform: uppercase;">
                                <th class="text-center" style="width: 45px;">No</th>
                                <th style="width: 110px;">Kode Barang</th>
                                <th>Nama Barang / Spesifikasi</th>
                                <th class="text-center" style="width: 130px;">Kategori</th>
                                <th class="text-center" style="width: 90px;">Jumlah</th>
                                <th class="text-center" style="width: 75px;">Satuan</th>
                                <th class="text-center" style="width: 130px;">Status Item</th>
                                <th class="text-center" style="width: 115px;">Stok Gudang</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no_it = 1;
                            foreach($grp['items'] as $it): 
                                $st_it = strtolower($it['status'] ?? 'pending');
                                if ($st_it === 'disetujui') {
                                    $st_badge = '<span class="badge bg-success bg-opacity-10 text-success border border-success px-2 py-1"><i class="fa-solid fa-check me-1"></i> Disetujui</span>';
                                } elseif ($st_it === 'ditolak') {
                                    $st_badge = '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger px-2 py-1"><i class="fa-solid fa-xmark me-1"></i> Ditolak</span>';
                                } else {
                                    $st_badge = '<span class="badge bg-warning bg-opacity-10 text-warning border border-warning px-2 py-1"><i class="fa-regular fa-clock me-1"></i> Menunggu</span>';
                                }
                                $stok_gudang = (int)($it['jumlah_stok'] ?? 0);
                            ?>
                            <tr>
                                <td class="text-center fw-bold text-muted small"><?= $no_it++; ?></td>
                                <td class="font-monospace small text-muted text-center"><?= htmlspecialchars($it['kode_barang']); ?></td>
                                <td>
                                    <div class="fw-semibold text-dark" style="font-size: 0.88rem;">
                                        <?= htmlspecialchars($it['nama_barang'] ?? $it['kode_barang']); ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <?php if (!empty($it['kategori'])): ?>
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary rounded-pill px-2 py-0.5" style="font-size: 0.7rem;">
                                            <?= htmlspecialchars($it['kategori']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center fw-bold fs-6 <?= ($st_it === 'disetujui') ? 'text-success' : 'text-dark'; ?>">
                                    <?= $it['jumlah']; ?>
                                </td>
                                <td class="text-center text-muted small"><?= htmlspecialchars($it['satuan'] ?? '-'); ?></td>
                                <td class="text-center"><?= $st_badge; ?></td>
                                <td class="text-center">
                                    <?php if ($stok_gudang > 0): ?>
                                        <span class="badge bg-light text-success border border-success border-opacity-25 px-2 py-1" style="font-size: 0.72rem;">
                                            Sisa: <?= $stok_gudang; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-danger border border-danger border-opacity-25 px-2 py-1" style="font-size: 0.72rem;">
                                            Habis
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="lv-modal-footer d-flex justify-content-between align-items-center">
                <button type="button" class="btn btn-secondary px-3.5 py-2 text-nowrap rounded-2" data-bs-dismiss="modal">
                    <i class="fa-solid fa-xmark me-1"></i> Tutup
                </button>
                <div class="d-flex align-items-center gap-2">
                    <a href="cetak_permintaan.php?kode=<?= urlencode(!empty($grp['kode_pengajuan']) ? $grp['kode_pengajuan'] : $grp['key']); ?>" 
                       target="_blank" 
                       class="btn btn-outline-primary px-3.5 py-2 text-nowrap rounded-2 d-inline-flex align-items-center gap-1.5 fw-semibold" 
                       title="Cetak Formulir Permintaan PDF">
                        <i class="fa-solid fa-file-pdf text-danger"></i> Cetak Dokumen PDF
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<!-- ======================================================== -->
<!-- MODAL-MODAL EDIT BATCH (DITEMPATKAN DI LUAR TABEL)      -->
<!-- ======================================================== -->
<?php 
foreach($groups_permintaan_paged as $grp):
    $safe_id = preg_replace('/[^a-zA-Z0-9_-]/', '_', $grp['key']);
    $n_pending = $grp['status_counts']['pending'] ?? 0;
    if ($n_pending > 0):
?>
<div class="modal fade" id="modalEditBatch_<?= $safe_id; ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="" id="formEditBatch_<?= $safe_id; ?>" class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="modal-title fw-bold m-0" style="color: #111827; font-size: 1.15rem;">
                        <i class="fa-solid fa-pen-to-square me-2 text-primary"></i> Edit Pengajuan Permintaan Barang
                    </h5>
                    <p class="text-muted small m-0 mt-1">
                        Kode: <code class="fw-bold"><?= !empty($grp['kode_pengajuan']) ? $grp['kode_pengajuan'] : $grp['key']; ?></code> &bull; Kelola item barang dan pemohon.
                    </p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            <input type="hidden" name="batch_key" value="<?= htmlspecialchars($grp['key']); ?>">
            <input type="hidden" name="kode_pengajuan" value="<?= htmlspecialchars($grp['kode_pengajuan']); ?>">

            <div class="modal-body p-3 p-md-4" style="background-color: #ffffff;">
                <!-- 1. IDENTITAS PEMOHON -->
                <div class="card p-3 mb-3 bg-light border-0 rounded-3">
                        <div class="row">
                            <div class="col-md-3 mb-2">
                                <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">
                                    <i class="fa-solid fa-user me-1 text-primary"></i> Nama Pemohon
                                </label>
                                <select name="nama_pemohon" class="form-select lv-input bg-white select-pemohon-edit" required>
                                    <?php
                                    $q_peg_edit = mysqli_query($conn, "SELECT nama_pegawai, jabatan, no_hp FROM pegawai ORDER BY nama_pegawai ASC");
                                    while ($p_edit = mysqli_fetch_array($q_peg_edit)) {
                                        $selected = ($grp['nama_pemohon'] == $p_edit['nama_pegawai']) ? 'selected' : '';
                                        echo "<option value='{$p_edit['nama_pegawai']}' data-unit='{$p_edit['jabatan']}' data-nohp='{$p_edit['no_hp']}' $selected>{$p_edit['nama_pegawai']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">
                                    <i class="fa-solid fa-building me-1 text-primary"></i> Asal Unit Kerja
                                </label>
                                <select name="unit_kerja" class="form-select lv-input bg-white input-unit-edit" required>
                                    <?php
                                    $q_unit_edit = mysqli_query($conn, "SELECT * FROM unit_kerja ORDER BY nama_unit ASC");
                                    while ($u = mysqli_fetch_array($q_unit_edit)) {
                                        $sel = ($grp['unit_kerja'] == $u['nama_unit']) ? 'selected' : '';
                                        echo "<option value='{$u['nama_unit']}' $sel>{$u['nama_unit']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">
                                    <i class="fa-brands fa-whatsapp me-1 text-success"></i> No. WA Pemohon
                                </label>
                                <input type="tel" name="no_hp" class="form-control lv-input bg-white input-nohp-edit" value="<?= htmlspecialchars($grp['no_hp'] ?? ''); ?>" placeholder="08...">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">
                                    <i class="fa-solid fa-calendar me-1 text-primary"></i> Tanggal Pengajuan
                                </label>
                                <input type="date" name="tanggal" class="form-control lv-input bg-white" value="<?= htmlspecialchars($grp['tanggal']); ?>" required>
                            </div>
                        </div>

                        <div class="mt-2">
                            <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">
                                <i class="fa-solid fa-file-pen me-1 text-primary"></i> Catatan / Alasan Permintaan
                            </label>
                            <textarea name="keterangan" class="form-control lv-input bg-white" rows="2" required><?= htmlspecialchars($grp['keterangan']); ?></textarea>
                        </div>
                    </div>

                    <!-- 2. DAFTAR ITEM BARANG DINAMIS DI MODAL EDIT -->
                    <div class="d-flex justify-content-between align-items-center mb-2.5 flex-wrap gap-2">
                        <div>
                            <h6 class="fw-bold m-0 text-dark">
                                <i class="fa-solid fa-boxes-stacked me-1 text-primary"></i> Daftar Item Barang
                            </h6>
                            <span class="text-muted small">Ubah jumlah, ganti jenis barang, atau tambahkan item baru.</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <!-- SWITCH METODE INPUT: BERSIH & JELAS -->
                            <div class="d-flex align-items-center bg-light px-2.5 py-1 rounded-3 border">
                                <span class="text-muted small me-2 fw-semibold" style="font-size: 0.78rem;">Metode:</span>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-sm btn-primary active btn-global-mode" data-mode="dropdown">
                                        <i class="fa-solid fa-list-ul me-1"></i> Dropdown
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-global-mode" data-mode="manual">
                                        <i class="fa-solid fa-keyboard me-1"></i> Ketik Manual / Cari
                                    </button>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary fw-semibold shadow-sm px-3 btn-tambah-baris-edit" data-target="#tbody-edit-<?= $safe_id; ?>">
                                <i class="fa-solid fa-plus me-1"></i> + Tambah Item Barang
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive modal-table-items-wrapper">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light" style="position: sticky; top: 0; z-index: 2;">
                                <tr style="font-size: 0.8rem; text-transform: uppercase;">
                                    <th class="text-center" style="width: 45px;">No</th>
                                    <th>Nama Barang / Item Stok</th>
                                    <th class="text-center" style="width: 170px;">Kategori</th>
                                    <th class="text-center" style="width: 140px;">Sisa Stok</th>
                                    <th class="text-center" style="width: 130px;">Jumlah Qty</th>
                                    <th class="text-center" style="width: 100px;">Satuan</th>
                                    <th class="text-center" style="width: 60px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-edit-<?= $safe_id; ?>" class="tbody-edit-batch">
                                <?php 
                                $it_no = 0;
                                foreach($grp['items'] as $item): 
                                    $it_no++;
                                ?>
                                <tr class="row-item-permintaan-edit">
                                    <td class="text-center text-muted fw-bold row-num-edit"><?= $it_no; ?></td>
                                    <td class="td-barang-cell" style="min-width: 280px;">
                                        <!-- 1. Mode Dropdown -->
                                        <div class="wrap-mode-dropdown">
                                            <div class="input-group">
                                                <select class="form-select lv-input select-barang-req-edit">
                                                    <option value="" disabled>-- Pilih Barang dari Master Stok --</option>
                                                    <?php foreach ($stok_master_list as $s): ?>
                                                        <?php $sel_s = ($item['kode_barang'] == $s['kode_barang']) ? 'selected' : ''; ?>
                                                        <option value="<?= htmlspecialchars($s['kode_barang']); ?>" 
                                                                data-stok="<?= (int)$s['jumlah_stok']; ?>" 
                                                                data-satuan="<?= htmlspecialchars($s['satuan']); ?>"
                                                                data-kategori="<?= htmlspecialchars($s['kategori'] ?? ''); ?>"
                                                                data-nama="<?= htmlspecialchars($s['nama_barang']); ?>"
                                                                <?= $sel_s; ?>>
                                                            <?= htmlspecialchars($s['nama_barang']); ?> <?= !empty($s['kategori']) ? '[' . htmlspecialchars($s['kategori']) . ']' : ''; ?> (Sisa: <?= $s['jumlah_stok']; ?> <?= $s['satuan']; ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="button" class="btn btn-outline-secondary btn-switch-row-mode" data-to="manual" title="Beralih ke mode Ketik Manual">
                                                    <i class="fa-solid fa-keyboard text-primary"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- 2. Mode Ketik Manual & Filter Pencarian (Autocomplete Floating) -->
                                        <div class="wrap-mode-manual" style="display: none; position: relative;">
                                            <div class="input-group">
                                                <span class="input-group-text bg-white text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                                                <input type="text" class="form-control lv-input input-barang-manual" value="<?= htmlspecialchars($item['nama_barang'] ?? ''); ?>" placeholder="Ketik 1-2 kata nama atau kode barang..." autocomplete="off">
                                                <button type="button" class="btn btn-outline-secondary btn-clear-manual" style="<?= !empty($item['nama_barang']) ? 'display: inline-block;' : 'display: none;'; ?>" title="Hapus"><i class="fa-solid fa-xmark"></i></button>
                                                <button type="button" class="btn btn-outline-secondary btn-switch-row-mode" data-to="dropdown" title="Beralih ke mode Dropdown">
                                                    <i class="fa-solid fa-list-ul text-primary"></i>
                                                </button>
                                            </div>
                                            <!-- Box Dropdown Hasil Pencarian Live -->
                                            <div class="autocomplete-results-box shadow" style="display: none;"></div>
                                        </div>

                                        <!-- Hidden Input resmi yang dikirim ke server -->
                                        <input type="hidden" name="kode_barang[]" class="hidden-kode-barang" value="<?= htmlspecialchars($item['kode_barang']); ?>">
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary rounded-pill px-2 py-1 badge-kategori-edit" style="font-size: 0.72rem;">
                                            <i class="fa-solid fa-layer-group me-1"></i><?= htmlspecialchars($item['kategori'] ?? '-'); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success badge-stok-info-edit">
                                            Sisa: <?= $item['jumlah_stok']; ?> <?= $item['satuan']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <input type="number" name="jumlah[]" class="form-control lv-input text-center fw-bold input-qty-req-edit" required min="1" value="<?= $item['jumlah']; ?>">
                                    </td>
                                    <td class="text-center text-muted fw-semibold span-satuan-req-edit" style="font-size: 0.825rem;">
                                        <?= htmlspecialchars($item['satuan'] ?? '-'); ?>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn-action-pill btn-action-delete btn-hapus-item-edit" title="Hapus baris item">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                </div>
                <div class="lv-modal-footer d-flex justify-content-between align-items-center">
                    <button type="button" class="lv-btn-outline m-0" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="edit_permintaan_batch" class="btn btn-primary fw-bold px-4 py-2 rounded-3 shadow">
                        <i class="fa-solid fa-check me-1"></i> Simpan Perubahan Pengajuan
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php 
    endif;
endforeach; 
?>

<!-- ======================================================== -->
<!-- MODAL TAMBAH: BISA MEMILIH BANYAK ITEM DALAM 1 NAMA      -->
<!-- ======================================================== -->
<div class="modal fade" id="modalTambahPermintaan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="" id="formTambahPermintaan" class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="modal-title fw-bold m-0" style="color: #111827; font-size: 1.15rem;">
                        <i class="fa-solid fa-clipboard-list me-2 text-primary"></i> Form Permintaan Barang
                    </h5>
                    <p class="text-muted small m-0 mt-1">Ajukan beberapa item barang sekaligus dalam satu pengajuan atas nama pemohon yang sama (lengkap kategori).</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            <div class="modal-body p-3 p-md-4" style="background-color: #ffffff;">
                
                <!-- BANNER PEMBERITAHUAN FORM PUBLIK / BARCODE -->
                <div class="alert alert-light border border-primary border-opacity-25 rounded-3 d-flex align-items-center justify-content-between p-2.5 mb-3 shadow-xs" style="background: linear-gradient(135deg, #F0FDF4 0%, #EFF6FF 100%);">
                    <div class="d-flex align-items-center gap-2.5">
                        <div class="d-flex align-items-center justify-content-center bg-white rounded-circle shadow-xs border border-primary border-opacity-20" style="width: 36px; height: 36px; min-width: 36px;">
                            <i class="fa-solid fa-qrcode text-primary fs-6"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0" style="font-size: 0.85rem;">Ingin Pemohon Mengisi Sendiri Lewat HP?</h6>
                            <p class="text-muted small mb-0" style="font-size: 0.75rem;">
                                Tampilkan Barcode/QR Code ke pemohon untuk membuka form publik tanpa perlu login ke sistem SI-RT.
                            </p>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary fw-semibold px-2.5 py-1 rounded-pill text-nowrap shadow-xs" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#modalBarcodePublik" style="font-size: 0.75rem;">
                        <i class="fa-solid fa-expand me-1"></i> Buka Barcode
                    </button>
                </div>

                <!-- 1. DATA PEMOHON & UNIT -->
                <div class="card p-3 mb-3 bg-light border-0 rounded-3">
                        <div class="row">
                            <div class="col-md-3 mb-2">
                                <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">
                                    <i class="fa-solid fa-user me-1 text-primary"></i> Nama Pemohon
                                </label>
                                <select name="nama_pemohon" class="form-select lv-input bg-white" id="select-pemohon-add" required>
                                    <option value="" selected disabled>-- Pilih Pegawai Pemohon --</option>
                                    <?php
                                    $q_pegawai = mysqli_query($conn, "SELECT nama_pegawai, jabatan, no_hp FROM pegawai ORDER BY nama_pegawai ASC");
                                    while ($p = mysqli_fetch_array($q_pegawai)) {
                                        echo "<option value='{$p['nama_pegawai']}' data-unit='{$p['jabatan']}' data-nohp='{$p['no_hp']}'>{$p['nama_pegawai']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">
                                    <i class="fa-solid fa-building me-1 text-primary"></i> Asal Unit Kerja
                                </label>
                                <select name="unit_kerja" id="input-unit-add" class="form-select lv-input bg-white" required>
                                    <option value="" selected disabled>Pilih pemohon dahulu</option>
                                    <?php
                                    $q_unit = mysqli_query($conn, "SELECT * FROM unit_kerja ORDER BY nama_unit ASC");
                                    while ($u = mysqli_fetch_array($q_unit)) {
                                        echo "<option value='{$u['nama_unit']}'>{$u['nama_unit']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">
                                    <i class="fa-brands fa-whatsapp me-1 text-success"></i> No. WA Pemohon
                                </label>
                                <input type="tel" name="no_hp" id="input-nohp-add" class="form-control lv-input bg-white" placeholder="Contoh: 081234567890">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">
                                    <i class="fa-solid fa-calendar me-1 text-primary"></i> Tanggal Pengajuan
                                </label>
                                <input type="date" name="tanggal" class="form-control lv-input bg-white" value="<?= date('Y-m-d'); ?>" required>
                            </div>
                        </div>

                        <div class="mt-2">
                            <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">
                                <i class="fa-solid fa-file-pen me-1 text-primary"></i> Catatan / Alasan Permintaan
                            </label>
                            <textarea name="keterangan" class="form-control lv-input bg-white" rows="2" placeholder="Contoh: Kebutuhan operasional kebersihan lingkungan gedung" required></textarea>
                        </div>
                    </div>

                    <!-- 2. DAFTAR ITEM BARANG DINAMIS (BANYAK ITEM) -->
                    <div class="d-flex justify-content-between align-items-center mb-2.5 flex-wrap gap-2">
                        <div>
                            <h6 class="fw-bold m-0 text-dark">
                                <i class="fa-solid fa-boxes-stacked me-1.5 text-success"></i> Daftar Barang yang Diminta
                            </h6>
                            <span class="text-muted small">Pilih barang menggunakan Menu Dropdown atau Ketik Manual.</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <!-- SWITCH METODE INPUT: BERSIH & JELAS -->
                            <div class="d-flex align-items-center bg-light px-2.5 py-1 rounded-3 border">
                                <span class="text-muted small me-2 fw-semibold" style="font-size: 0.78rem;">Metode:</span>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-sm btn-primary active btn-global-mode" data-mode="dropdown">
                                        <i class="fa-solid fa-list-ul me-1"></i> Dropdown
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-global-mode" data-mode="manual">
                                        <i class="fa-solid fa-keyboard me-1"></i> Ketik Manual / Cari
                                    </button>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-success fw-semibold shadow-sm px-3" id="btn-tambah-baris-item">
                                <i class="fa-solid fa-plus me-1"></i> + Tambah Item Barang
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive modal-table-items-wrapper">
                        <table class="table table-bordered table-hover align-middle mb-0" id="table-items-permintaan">
                            <thead class="table-light" style="position: sticky; top: 0; z-index: 2;">
                                <tr style="font-size: 0.8rem; text-transform: uppercase;">
                                    <th class="text-center" style="width: 45px;">No</th>
                                    <th>Nama Barang / Item Stok</th>
                                    <th class="text-center" style="width: 170px;">Kategori</th>
                                    <th class="text-center" style="width: 140px;">Sisa Stok Gudang</th>
                                    <th class="text-center" style="width: 130px;">Jumlah Qty</th>
                                    <th class="text-center" style="width: 100px;">Satuan</th>
                                    <th class="text-center" style="width: 60px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-items-permintaan">
                                <tr class="row-item-permintaan">
                                    <td class="text-center text-muted fw-bold row-num">1</td>
                                    <td class="td-barang-cell" style="min-width: 280px;">
                                        <!-- 1. Mode Dropdown -->
                                        <div class="wrap-mode-dropdown">
                                            <div class="input-group">
                                                <select class="form-select lv-input select-barang-req">
                                                    <option value="" selected disabled>-- Pilih Barang dari Master Stok --</option>
                                                    <?php foreach ($stok_master_list as $s): ?>
                                                        <option value="<?= htmlspecialchars($s['kode_barang']); ?>" 
                                                                data-stok="<?= (int)$s['jumlah_stok']; ?>" 
                                                                data-satuan="<?= htmlspecialchars($s['satuan']); ?>"
                                                                data-kategori="<?= htmlspecialchars($s['kategori'] ?? ''); ?>"
                                                                data-nama="<?= htmlspecialchars($s['nama_barang']); ?>">
                                                            <?= htmlspecialchars($s['nama_barang']); ?> <?= !empty($s['kategori']) ? '[' . htmlspecialchars($s['kategori']) . ']' : ''; ?> (Sisa: <?= $s['jumlah_stok']; ?> <?= $s['satuan']; ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="button" class="btn btn-outline-secondary btn-switch-row-mode" data-to="manual" title="Beralih ke mode Ketik Manual">
                                                    <i class="fa-solid fa-keyboard text-primary"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- 2. Mode Ketik Manual & Filter Pencarian (Autocomplete Floating) -->
                                        <div class="wrap-mode-manual" style="display: none; position: relative;">
                                            <div class="input-group">
                                                <span class="input-group-text bg-white text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                                                <input type="text" class="form-control lv-input input-barang-manual" placeholder="Ketik 1-2 kata nama atau kode barang..." autocomplete="off">
                                                <button type="button" class="btn btn-outline-secondary btn-clear-manual" style="display: none;" title="Hapus"><i class="fa-solid fa-xmark"></i></button>
                                                <button type="button" class="btn btn-outline-secondary btn-switch-row-mode" data-to="dropdown" title="Beralih ke mode Dropdown">
                                                    <i class="fa-solid fa-list-ul text-primary"></i>
                                                </button>
                                            </div>
                                            <!-- Box Dropdown Hasil Pencarian Live -->
                                            <div class="autocomplete-results-box shadow" style="display: none;"></div>
                                        </div>

                                        <!-- Hidden Input resmi yang dikirim ke server -->
                                        <input type="hidden" name="kode_barang[]" class="hidden-kode-barang" value="">
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-secondary border badge-kategori-info">-</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-secondary border badge-stok-info">Pilih barang</span>
                                    </td>
                                    <td>
                                        <input type="number" name="jumlah[]" class="form-control lv-input text-center fw-bold input-qty-req" placeholder="0" required min="1" value="1">
                                    </td>
                                    <td class="text-center text-muted fw-semibold span-satuan-req" style="font-size: 0.825rem;">
                                        -
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn-action-pill btn-action-delete btn-hapus-item-req" title="Hapus baris item" disabled style="opacity: 0.35; cursor: not-allowed;">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                        <span class="text-muted small">
                            <i class="fa-solid fa-circle-info me-1"></i> Total jenis barang yang diajukan: <b id="total-jenis-item" class="text-dark">1</b> jenis
                        </span>
                        <button type="button" class="btn btn-sm btn-outline-success fw-semibold" id="btn-tambah-baris-bawah">
                            <i class="fa-solid fa-plus me-1"></i> + Tambah Item Lainnya
                        </button>
                    </div>

                </div>
                <div class="lv-modal-footer d-flex justify-content-between align-items-center">
                    <button type="button" class="lv-btn-outline m-0" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="simpan_permintaan" class="btn btn-success fw-bold px-4 py-2 rounded-3 shadow">
                        <i class="fa-solid fa-paper-plane me-1"></i> Ajukan Permintaan Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>

<!-- ======================================================== -->
<!-- MODAL BARCODE FORM PERMINTAAN PUBLIK                    -->
<!-- ======================================================== -->
<div class="modal fade" id="modalBarcodePublik" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center bg-white">
                <div>
                    <h5 class="modal-title fw-bold m-0" style="color: #111827; font-size: 1.2rem;">
                        <i class="fa-solid fa-qrcode me-2 text-primary"></i> Barcode Form Permintaan Publik
                    </h5>
                    <p class="text-muted small m-0 mt-1">Scan menggunakan kamera HP atau bagikan link untuk mengisi form pengajuan barang secara mandiri tanpa login.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            <div class="modal-body p-4" style="background-color: #F8FAFC;">
                <div class="row g-4 align-items-center">
                    <!-- SISI KIRI: DISPLAY QR CODE -->
                    <div class="col-md-5 text-center">
                        <div class="bg-white p-3 rounded-4 shadow-sm border text-center d-inline-block w-100" style="max-width: 280px;">
                            <div class="p-2 border rounded-3 bg-white d-flex align-items-center justify-content-center" style="min-height: 220px;">
                                <div id="qrcode-container" class="d-flex justify-content-center align-items-center"></div>
                            </div>
                            <div class="mt-3">
                                <span class="badge bg-success bg-opacity-10 text-success border border-success px-2.5 py-1.5 rounded-pill fw-semibold" style="font-size: 0.75rem;">
                                    <i class="fa-solid fa-check-circle me-1"></i> Siap Di-Scan
                                </span>
                                <div class="small text-muted mt-1" style="font-size: 0.78rem;">
                                    Arahkan kamera smartphone ke kode di atas
                                </div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <a id="btnPosterPrint" href="cetak_barcode_permintaan.php" target="_blank" class="btn btn-sm btn-outline-dark fw-semibold rounded-pill px-3 py-1.5 shadow-sm">
                                <i class="fa-solid fa-print me-1.5 text-primary"></i> Cetak Poster Barcode (A4)
                            </a>
                        </div>
                    </div>

                    <!-- SISI KANAN: LINK, PANDUAN & PENGATURAN HOST -->
                    <div class="col-md-7">
                        <div class="card border-0 bg-white shadow-sm rounded-3 p-3.5 mb-3">
                            <label class="form-label fw-bold text-dark small mb-1.5 d-flex align-items-center justify-content-between">
                                <span><i class="fa-solid fa-link me-1.5 text-primary"></i> Link Langsung Form Publik:</span>
                                <span class="text-success small" id="copySuccessBadge" style="display: none; font-size: 0.75rem;">
                                    <i class="fa-solid fa-check me-1"></i> Tersalin!
                                </span>
                            </label>
                            <div class="input-group">
                                <input type="text" id="publicFormUrlInput" class="form-control lv-input bg-light" value="<?= htmlspecialchars($public_form_url); ?>" readonly style="font-size: 0.82rem;">
                                <button type="button" class="btn btn-primary px-3 fw-semibold" id="btnCopyPublicUrl" onclick="copyPublicUrl()" title="Salin Link">
                                    <i class="fa-solid fa-copy me-1"></i> Salin
                                </button>
                                <a id="btnOpenPublicTab" href="<?= htmlspecialchars($public_form_url); ?>" target="_blank" class="btn btn-outline-secondary px-3" title="Buka di tab baru">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                </a>
                            </div>
                            <div class="form-text text-muted small mt-1.5" style="font-size: 0.76rem;">
                                Link dapat dibagikan via WhatsApp, Email, atau grup kerja unit.
                            </div>
                        </div>

                        <!-- PANDUAN PENGGUNAAN -->
                        <div class="card border-0 bg-white shadow-sm rounded-3 p-3.5 mb-3">
                            <h6 class="fw-bold text-dark small mb-2">
                                <i class="fa-solid fa-circle-info text-info me-1.5"></i> Cara Kerja Form Publik:
                            </h6>
                            <ul class="list-unstyled mb-0 text-muted small" style="font-size: 0.8rem; line-height: 1.6;">
                                <li class="d-flex align-items-start mb-1.5">
                                    <span class="badge bg-primary rounded-circle me-2 px-1.5 py-0.5" style="font-size: 0.65rem;">1</span>
                                    <span>Pemohon membuka link / scan QR Code tanpa login.</span>
                                </li>
                                <li class="d-flex align-items-start mb-1.5">
                                    <span class="badge bg-primary rounded-circle me-2 px-1.5 py-0.5" style="font-size: 0.65rem;">2</span>
                                    <span>Mengisi nama pemohon, unit kerja, dan memilih barang dari stok.</span>
                                </li>
                                <li class="d-flex align-items-start">
                                    <span class="badge bg-primary rounded-circle me-2 px-1.5 py-0.5" style="font-size: 0.65rem;">3</span>
                                    <span>Pengajuan otomatis tersimpan dengan status <strong>Pending</strong> di sistem ini untuk di-ACC administrator.</span>
                                </li>
                            </ul>
                        </div>

                        <!-- COLLAPSIBLE PENGATURAN HOST / IP JARINGAN WIFI -->
                        <div class="accordion accordion-flush border rounded-3 bg-white" id="accSettingHost">
                            <div class="accordion-item border-0 rounded-3">
                                <h2 class="accordion-header" id="headingHost">
                                    <button class="accordion-button collapsed py-2 px-3 small fw-semibold text-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#collapseHost" style="font-size: 0.8rem; background: #fff;">
                                        <i class="fa-solid fa-network-wired me-2 text-warning"></i> Scan lewat HP di Wi-Fi yang sama? (Ganti Host/IP)
                                    </button>
                                </h2>
                                <div id="collapseHost" class="accordion-collapse collapse p-3 pt-0" data-bs-parent="#accSettingHost">
                                    <div class="alert alert-warning border-0 p-2 mb-2" style="font-size: 0.75rem;">
                                        <i class="fa-solid fa-triangle-exclamation me-1"></i> HP tidak bisa membuka <code>localhost</code>. Masukkan IP Wi-Fi komputer ini agar HP dapat mengakses form.
                                    </div>
                                    <div class="d-flex gap-2">
                                        <input type="text" id="inputCustomHost" class="form-control form-control-sm" placeholder="Contoh: 192.168.1.100 atau <?= htmlspecialchars($server_ip_pub); ?>" value="<?= htmlspecialchars($host_pub); ?>">
                                        <button type="button" class="btn btn-sm btn-dark text-nowrap" onclick="updateQrHost()">
                                            Perbarui QR
                                        </button>
                                    </div>
                                    <?php if (!empty($server_ip_pub) && $server_ip_pub !== '127.0.0.1' && $server_ip_pub !== $host_pub): ?>
                                    <div class="mt-2 text-muted" style="font-size: 0.75rem;">
                                        Saran IP Terdeteksi: <a href="javascript:void(0)" onclick="applyPresetHost('<?= $server_ip_pub; ?>')" class="fw-bold text-primary text-decoration-none"><?= $server_ip_pub; ?></a>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
            <div class="lv-modal-footer d-flex justify-content-end bg-white">
                <button type="button" class="btn btn-secondary px-4 py-2 rounded-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="assets/js/qrcode.min.js"></script>
<script>
    // Data Master Stok Barang untuk cloning baris baru
    const masterStokData = <?= json_encode($stok_master_list); ?>;

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function buildStokOptionsHtml(selectedKode = '') {
        let optHtml = '<option value="" disabled' + (!selectedKode ? ' selected' : '') + '>-- Pilih Barang dari Master Stok --</option>';
        masterStokData.forEach(function(s) {
            let sisa = parseInt(s.jumlah_stok) || 0;
            let nama = s.nama_barang || '';
            let sat  = s.satuan || '';
            let kode = s.kode_barang || '';
            let kat  = s.kategori || '';
            let katLabel = kat ? `[${kat}]` : '';
            let isSel = (kode === selectedKode) ? ' selected' : '';
            optHtml += `<option value="${kode}" data-stok="${sisa}" data-satuan="${sat}" data-kategori="${kat}" data-nama="${nama}"${isSel}>
                ${nama} ${katLabel} (Sisa: ${sisa} ${sat})
            </option>`;
        });
        return optHtml;
    }

    function buildRowItemHtml(type = 'add', prefill = null) {
        let isEdit = (type === 'edit');
        let selClass = isEdit ? 'select-barang-req-edit' : 'select-barang-req';
        let qtyClass = isEdit ? 'input-qty-req-edit' : 'input-qty-req';
        let btnHapusClass = isEdit ? 'btn-hapus-item-edit' : 'btn-hapus-item-req';
        let numClass = isEdit ? 'row-num-edit' : 'row-num';
        let rowClass = isEdit ? 'row-item-permintaan-edit' : 'row-item-permintaan';
        
        let kodeVal = prefill ? escapeHtml(prefill.kode_barang) : '';
        let namaVal = prefill ? escapeHtml(prefill.nama_barang) : '';
        let stokVal = prefill ? parseInt(prefill.jumlah_stok) : 0;
        let katVal = prefill ? escapeHtml(prefill.kategori || '') : '';
        let satVal = prefill ? escapeHtml(prefill.satuan || '-') : '-';
        let qtyVal = prefill ? parseInt(prefill.jumlah) : 1;

        let optionsHtml = buildStokOptionsHtml(prefill ? prefill.kode_barang : '');

        let badgeStokHtml = prefill 
            ? (stokVal > 0 
                ? `<span class="badge bg-success bg-opacity-10 text-success border border-success badge-stok-info">Sisa: ${stokVal} ${satVal}</span>`
                : `<span class="badge bg-danger bg-opacity-10 text-danger border border-danger badge-stok-info">Stok Habis (0)</span>`)
            : `<span class="badge bg-light text-secondary border badge-stok-info">Pilih barang</span>`;

        let badgeKatHtml = katVal 
            ? `<span class="badge bg-primary bg-opacity-10 text-primary border border-primary rounded-pill px-2 py-1 badge-kategori-info" style="font-size: 0.72rem;"><i class="fa-solid fa-layer-group me-1"></i>${katVal}</span>`
            : `<span class="badge bg-light text-secondary border badge-kategori-info">-</span>`;

        return `
            <tr class="${rowClass}">
                <td class="text-center text-muted fw-bold ${numClass}">1</td>
                <td class="td-barang-cell" style="min-width: 280px;">
                    <!-- 1. Mode Dropdown -->
                    <div class="wrap-mode-dropdown">
                        <div class="input-group">
                            <select class="form-select lv-input ${selClass}">
                                ${optionsHtml}
                            </select>
                            <button type="button" class="btn btn-outline-secondary btn-switch-row-mode" data-to="manual" title="Beralih ke mode Ketik Manual">
                                <i class="fa-solid fa-keyboard text-primary"></i>
                            </button>
                        </div>
                    </div>

                    <!-- 2. Mode Ketik Manual & Filter Pencarian (Autocomplete Floating) -->
                    <div class="wrap-mode-manual" style="display: none; position: relative;">
                        <div class="input-group">
                            <span class="input-group-text bg-white text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                            <input type="text" class="form-control lv-input input-barang-manual" value="${namaVal}" placeholder="Ketik 1-2 kata nama atau kode barang..." autocomplete="off">
                            <button type="button" class="btn btn-outline-secondary btn-clear-manual" style="${namaVal ? 'display: inline-block;' : 'display: none;'}" title="Hapus"><i class="fa-solid fa-xmark"></i></button>
                            <button type="button" class="btn btn-outline-secondary btn-switch-row-mode" data-to="dropdown" title="Beralih ke mode Dropdown">
                                <i class="fa-solid fa-list-ul text-primary"></i>
                            </button>
                        </div>
                        <!-- Box Dropdown Hasil Pencarian Live -->
                        <div class="autocomplete-results-box shadow" style="display: none;"></div>
                    </div>

                    <!-- Hidden Input resmi yang dikirim ke server -->
                    <input type="hidden" name="kode_barang[]" class="hidden-kode-barang" value="${kodeVal}">
                </td>
                <td class="text-center">
                    ${badgeKatHtml}
                </td>
                <td class="text-center">
                    ${badgeStokHtml}
                </td>
                <td>
                    <input type="number" name="jumlah[]" class="form-control lv-input text-center fw-bold ${qtyClass}" placeholder="0" required min="1" value="${qtyVal}">
                </td>
                <td class="text-center text-muted fw-semibold span-satuan-req" style="font-size: 0.825rem;">
                    ${satVal}
                </td>
                <td class="text-center">
                    <button type="button" class="btn-action-pill btn-action-delete ${btnHapusClass}" title="Hapus baris item">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </td>
            </tr>
        `;
    }

    // Fungsi Filter Master Stok berdasarkan 1 atau 2 kata kunci (Mencakup stok 0)
    function filterMasterStok(rawQuery) {
        let query = (rawQuery || '').trim().toLowerCase();
        if (!query) return [];
        let tokens = query.split(/\s+/).filter(t => t.length > 0);

        return masterStokData.filter(function(it) {
            if (!it) return false;
            let name = (it.nama_barang || '').toLowerCase();
            let code = (it.kode_barang || '').toLowerCase();
            let cat  = (it.kategori || '').toLowerCase();
            let haystack = name + ' ' + code + ' ' + cat;

            return tokens.every(tok => haystack.indexOf(tok) !== -1);
        });
    }

    // Render Box Hasil Autocomplete Floating (Menampilkan semua barang termasuk stok 0)
    function renderAutocompleteResults(box, matches, query = '') {
        if (!matches || matches.length === 0) {
            let emptyHtml = `
                <div class="p-3 text-center text-muted small">
                    <i class="fa-solid fa-triangle-exclamation text-warning me-1"></i> 
                    Tidak ada barang yang cocok dengan kata kunci <b>"${escapeHtml(query)}"</b>.
                    <div class="mt-1" style="font-size: 0.72rem; color: #6B7280;">
                        Coba ketik 1 kata kunci lain atau gunakan tombol <b class="text-primary">[ 📋 Dropdown ]</b> untuk melihat semua master stok.
                    </div>
                </div>`;
            box.html(emptyHtml).show();
            return;
        }

        let headerHtml = query 
            ? `<div class="p-1.5 px-2.5 text-muted small bg-light border-bottom d-flex justify-content-between align-items-center" style="font-size: 0.72rem;">
                   <span><i class="fa-solid fa-magnifying-glass me-1 text-primary"></i> Ditemukan <b>${matches.length}</b> barang cocok (termasuk stok 0):</span>
                   <span class="text-muted" style="font-size: 0.68rem;">Klik untuk memilih</span>
               </div>`
            : `<div class="p-1.5 px-2.5 text-muted small bg-light border-bottom d-flex justify-content-between align-items-center" style="font-size: 0.72rem;">
                   <span><i class="fa-solid fa-boxes-stacked me-1 text-primary"></i> Master Stok Barang (Ketik 1-2 kata untuk cari):</span>
                   <span class="text-muted" style="font-size: 0.68rem;">Klik untuk memilih</span>
               </div>`;

        let itemsHtml = '';
        let maxShow = Math.min(matches.length, 30);
        for (let i = 0; i < maxShow; i++) {
            let it = matches[i];
            let stok = parseInt(it.jumlah_stok) || 0;
            let sat = it.satuan || 'pcs';
            let kat = it.kategori || '-';

            let badgeStok = (stok > 0)
                ? `<span class="badge bg-success bg-opacity-10 text-success border border-success" style="font-size: 0.72rem;"><i class="fa-solid fa-check me-1"></i>Sisa: ${stok} ${escapeHtml(sat)}</span>`
                : `<span class="badge bg-danger bg-opacity-10 text-danger border border-danger" style="font-size: 0.72rem;"><i class="fa-solid fa-triangle-exclamation me-1"></i>Sisa: 0 ${escapeHtml(sat)}</span>`;

            itemsHtml += `
                <div class="autocomplete-item" data-kode="${escapeHtml(it.kode_barang)}">
                    <div class="d-flex justify-content-between align-items-center mb-0.5">
                        <strong class="text-dark small">${escapeHtml(it.nama_barang)}</strong>
                        ${badgeStok}
                    </div>
                    <div class="text-muted d-flex align-items-center gap-2 flex-wrap" style="font-size: 0.7rem;">
                        <span>Kode: <span class="text-primary font-monospace fw-semibold">${escapeHtml(it.kode_barang)}</span></span>
                        <span>&bull;</span>
                        <span>Kategori: <span class="badge bg-light text-secondary border px-1.5 py-0.5" style="font-size: 0.68rem;"><i class="fa-solid fa-layer-group me-1"></i>${escapeHtml(kat)}</span></span>
                    </div>
                </div>`;
        }

        box.html(headerHtml + itemsHtml).show();
    }

    function selectItemInRow(tr, item) {
        if (!item) return;
        let kode = item.kode_barang;
        let nama = item.nama_barang;
        let kat  = item.kategori || '';
        let stok = parseInt(item.jumlah_stok) || 0;
        let sat  = item.satuan || '-';

        // 1. Update hidden input
        tr.find('.hidden-kode-barang').val(kode);

        // 2. Update dropdown select
        tr.find('.select-barang-req, .select-barang-req-edit').val(kode);

        // 3. Update input manual
        tr.find('.input-barang-manual').val(nama);
        tr.find('.btn-clear-manual').show();

        // 4. Update badge stok (termasuk stok 0)
        let badgeStokHtml = (stok > 0) 
            ? `<span class="badge bg-success bg-opacity-10 text-success border border-success badge-stok-info"><i class="fa-solid fa-check me-1"></i>Sisa: ${stok} ${sat}</span>`
            : `<span class="badge bg-danger bg-opacity-10 text-danger border border-danger badge-stok-info"><i class="fa-solid fa-triangle-exclamation me-1"></i>Stok Habis (0 ${sat})</span>`;
        tr.find('.badge-stok-info, .badge-stok-info-edit').replaceWith(badgeStokHtml);

        // 5. Update badge kategori
        let badgeKatHtml = kat 
            ? `<span class="badge bg-primary bg-opacity-10 text-primary border border-primary rounded-pill px-2 py-1 badge-kategori-info" style="font-size: 0.72rem;"><i class="fa-solid fa-layer-group me-1"></i>${kat}</span>`
            : `<span class="badge bg-light text-secondary border badge-kategori-info">-</span>`;
        tr.find('.badge-kategori-info, .badge-kategori-edit').replaceWith(badgeKatHtml);

        // 6. Update satuan
        tr.find('.span-satuan-req, .span-satuan-req-edit').text(sat);

        // 7. Input qty (tanpa batasan max jika stok 0 agar pengajuan pengadaan barang kosong tetap bisa diajukan)
        tr.find('.input-qty-req, .input-qty-req-edit').removeAttr('max');
    }

    function resetItemInRow(tr) {
        tr.find('.hidden-kode-barang').val('');
        tr.find('.select-barang-req, .select-barang-req-edit').val('');
        tr.find('.input-barang-manual').val('');
        tr.find('.btn-clear-manual').hide();
        tr.find('.badge-stok-info, .badge-stok-info-edit').replaceWith('<span class="badge bg-light text-secondary border badge-stok-info">Pilih barang</span>');
        tr.find('.badge-kategori-info, .badge-kategori-edit').replaceWith('<span class="badge bg-light text-secondary border badge-kategori-info">-</span>');
        tr.find('.span-satuan-req, .span-satuan-req-edit').text('-');
        tr.find('.input-qty-req, .input-qty-req-edit').removeAttr('max');
        tr.find('.autocomplete-results-box').hide().empty();
    }

    // -------------------------------------------------------------
    // LOGIKA MODAL TAMBAH PERMINTAAN
    // -------------------------------------------------------------
    function reindexPermintaanRows() {
        let rows = $('#tbody-items-permintaan .row-item-permintaan');
        rows.each(function(index) {
            $(this).find('.row-num').text(index + 1);
        });
        $('#total-jenis-item').text(rows.length);

        if (rows.length <= 1) {
            rows.find('.btn-hapus-item-req').prop('disabled', true).css({'opacity': '0.35', 'cursor': 'not-allowed'});
        } else {
            rows.find('.btn-hapus-item-req').prop('disabled', false).css({'opacity': '1', 'cursor': 'pointer'});
        }
    }

    function tambahBarisItemPermintaan() {
        let modal = $('#modalTambahPermintaan');
        let isManualMode = modal.find('.btn-global-mode[data-mode="manual"]').hasClass('active');

        let newRowHtml = buildRowItemHtml('add');
        let $newRow = $(newRowHtml);

        if (isManualMode) {
            $newRow.find('.wrap-mode-dropdown').hide();
            $newRow.find('.wrap-mode-manual').show();
        } else {
            $newRow.find('.wrap-mode-manual').hide();
            $newRow.find('.wrap-mode-dropdown').show();
        }

        $('#tbody-items-permintaan').append($newRow);
        reindexPermintaanRows();

        // Otomatis scroll kontainer tabel ke baris item yang baru ditambahkan
        let wrapper = $('#table-items-permintaan').closest('.modal-table-items-wrapper');
        if (wrapper.length) {
            wrapper.stop().animate({ scrollTop: wrapper[0].scrollHeight }, 200);
        }
    }

    // -------------------------------------------------------------
    // LOGIKA MODAL EDIT BATCH
    // -------------------------------------------------------------
    function reindexEditRows(tbody) {
        let rows = $(tbody).find('.row-item-permintaan-edit');
        rows.each(function(index) {
            $(this).find('.row-num-edit').text(index + 1);
        });
        if (rows.length <= 1) {
            rows.find('.btn-hapus-item-edit').prop('disabled', true).css({'opacity': '0.35', 'cursor': 'not-allowed'});
        } else {
            rows.find('.btn-hapus-item-edit').prop('disabled', false).css({'opacity': '1', 'cursor': 'pointer'});
        }
    }

    function tambahBarisItemEdit(tbodySelector) {
        let tbody = $(tbodySelector);
        let modal = tbody.closest('.modal');
        let isManualMode = modal.find('.btn-global-mode[data-mode="manual"]').hasClass('active');

        let newRowHtml = buildRowItemHtml('edit');
        let $newRow = $(newRowHtml);

        if (isManualMode) {
            $newRow.find('.wrap-mode-dropdown').hide();
            $newRow.find('.wrap-mode-manual').show();
        } else {
            $newRow.find('.wrap-mode-manual').hide();
            $newRow.find('.wrap-mode-dropdown').show();
        }

        tbody.append($newRow);
        reindexEditRows(tbodySelector);

        // Otomatis scroll kontainer tabel ke baris item yang baru ditambahkan
        let wrapper = tbody.closest('.modal-table-items-wrapper');
        if (wrapper.length) {
            wrapper.stop().animate({ scrollTop: wrapper[0].scrollHeight }, 200);
        }
    }

    $(document).ready(function() {
        // Auto-fill Unit Kerja & No HP saat Pegawai dipilih (Tambah)
        $('#select-pemohon-add').on('change', function() {
            let opt = $(this).find(':selected');
            let unit = opt.data('unit') || '';
            let nohp = opt.data('nohp') || '';
            if (unit) {
                $('#input-unit-add').val(unit);
            }
            if (nohp) {
                $('#input-nohp-add').val(nohp);
            }
        });

        // Auto-fill Unit Kerja & No HP saat Pegawai dipilih (Edit)
        $(document).on('change', '.select-pemohon-edit', function() {
            let modal = $(this).closest('.modal');
            let opt = $(this).find(':selected');
            let unit = opt.data('unit') || '';
            let nohp = opt.data('nohp') || '';
            if (unit) {
                modal.find('.input-unit-edit').val(unit);
            }
            if (nohp) {
                modal.find('.input-nohp-edit').val(nohp);
            }
        });

        // Handler Tambah & Hapus Baris Item Permintaan (Modal Tambah)
        $('#btn-tambah-baris-item, #btn-tambah-baris-bawah').on('click', function() {
            tambahBarisItemPermintaan();
        });

        $(document).on('click', '.btn-hapus-item-req', function() {
            $(this).closest('tr').remove();
            reindexPermintaanRows();
        });

        // Handler Tambah & Hapus Baris Item Permintaan (Modal Edit)
        $(document).on('click', '.btn-tambah-baris-edit', function() {
            let target = $(this).data('target');
            tambahBarisItemEdit(target);
        });

        $(document).on('click', '.btn-hapus-item-edit', function() {
            let tbody = $(this).closest('tbody');
            $(this).closest('tr').remove();
            reindexEditRows(tbody);
        });

        // =========================================================
        // TOGGLE GLOBAL (DROPDOWN VS KETIK MANUAL) DI HEADER SECTION
        // =========================================================
        $(document).on('click', '.btn-global-mode', function() {
            let mode = $(this).data('mode');
            let modal = $(this).closest('.modal');

            modal.find('.btn-global-mode').removeClass('btn-primary active').addClass('btn-outline-primary');
            modal.find(`.btn-global-mode[data-mode="${mode}"]`).removeClass('btn-outline-primary').addClass('btn-primary active');

            if (mode === 'manual') {
                modal.find('tbody tr .wrap-mode-dropdown').hide();
                modal.find('tbody tr .wrap-mode-manual').show();
            } else {
                modal.find('tbody tr .wrap-mode-manual').hide();
                modal.find('tbody tr .wrap-mode-dropdown').show();
            }
        });

        // =========================================================
        // TOGGLE PER-BARIS (BERALIH KE MANUAL / DROPDOWN)
        // =========================================================
        $(document).on('click', '.btn-switch-row-mode', function(e) {
            e.preventDefault();
            let to = $(this).data('to');
            let tr = $(this).closest('tr');

            if (to === 'manual') {
                tr.find('.wrap-mode-dropdown').hide();
                tr.find('.wrap-mode-manual').show();
                tr.find('.input-barang-manual').focus();
            } else {
                tr.find('.wrap-mode-manual').hide();
                tr.find('.wrap-mode-dropdown').show();
                tr.find('.select-barang-req, .select-barang-req-edit').focus();
            }
        });

        // =========================================================
        // EVENT LIVE SEARCH & AUTOCOMPLETE PADA MODE KETIK MANUAL
        // =========================================================
        $(document).on('input focus', '.input-barang-manual', function() {
            let input = $(this);
            let tr = input.closest('tr');
            let query = input.val().trim();
            let box = tr.find('.autocomplete-results-box');

            // Tutup box autocomplete di baris lain
            $('.autocomplete-results-box').not(box).hide();

            if (!query) {
                tr.find('.btn-clear-manual').hide();
                let initialList = masterStokData.slice(0, 10);
                renderAutocompleteResults(box, initialList, '');
                return;
            }

            tr.find('.btn-clear-manual').show();

            // Cek jika pengguna mengetik nama/kode yang persis sama (exact match)
            let lowerVal = query.toLowerCase();
            let exact = masterStokData.find(function(it) {
                if (!it) return false;
                return (it.nama_barang || '').toLowerCase() === lowerVal || (it.kode_barang || '').toLowerCase() === lowerVal;
            });
            if (exact) {
                selectItemInRow(tr, exact);
            }

            // Filter master stok (mencakup semua barang, termasuk stok 0)
            let matches = filterMasterStok(query);
            renderAutocompleteResults(box, matches, query);
        });

        // Klik salah satu saran autocomplete
        $(document).on('click', '.autocomplete-item', function(e) {
            e.preventDefault();
            let kode = $(this).data('kode');
            let item = masterStokData.find(i => i.kode_barang === kode);
            let tr = $(this).closest('tr');
            if (item && tr.length) {
                selectItemInRow(tr, item);
                tr.find('.autocomplete-results-box').hide();
            }
        });

        // Tombol hapus/clear pada mode ketik manual
        $(document).on('click', '.btn-clear-manual', function(e) {
            e.preventDefault();
            let tr = $(this).closest('tr');
            resetItemInRow(tr);
            let input = tr.find('.input-barang-manual');
            input.val('').focus();
            let box = tr.find('.autocomplete-results-box');
            let initialList = masterStokData.slice(0, 10);
            renderAutocompleteResults(box, initialList, '');
        });

        // Tutup box autocomplete jika klik di luar
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.wrap-mode-manual').length) {
                $('.autocomplete-results-box').hide();
            }
        });

        // Tekan Enter untuk memilih saran pertama yang tampil
        $(document).on('keydown', '.input-barang-manual', function(e) {
            if (e.key === 'Enter') {
                let tr = $(this).closest('tr');
                let box = tr.find('.autocomplete-results-box');
                let firstItem = box.find('.autocomplete-item:first');
                if (firstItem.length && box.is(':visible')) {
                    e.preventDefault();
                    firstItem.trigger('click');
                }
            }
        });

        // Event Update saat barang dipilih dari Dropdown (Tambah & Edit Form)
        $(document).on('change', '.select-barang-req, .select-barang-req-edit', function() {
            let tr = $(this).closest('tr');
            let kode = $(this).val();
            if (!kode) {
                resetItemInRow(tr);
                return;
            }
            let item = masterStokData.find(i => i.kode_barang === kode);
            if (item) {
                selectItemInRow(tr, item);
            }
        });

        // Validasi Form Sebelum Submit: Pastikan setiap baris barang telah dipilih / terisi
        $('#formTambahPermintaan, form[id^="formEditBatch_"]').on('submit', function(e) {
            let form = $(this);
            let hiddenKodes = form.find('.hidden-kode-barang');
            if (hiddenKodes.length > 0) {
                let hasInvalid = false;
                hiddenKodes.each(function() {
                    let kode = $(this).val();
                    let tr = $(this).closest('tr');
                    let qty = parseInt(tr.find('.input-qty-req, .input-qty-req-edit').val()) || 0;
                    if (!kode || qty <= 0) {
                        hasInvalid = true;
                        tr.addClass('table-danger');
                        setTimeout(function() { tr.removeClass('table-danger'); }, 2500);
                    }
                });

                if (hasInvalid) {
                    e.preventDefault();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Pilihan Barang Belum Lengkap',
                            text: 'Pastikan semua baris barang telah dipilih dari dropdown atau dicari melalui ketik manual, serta kuantitas lebih dari 0!'
                        });
                    } else {
                        alert('Harap pastikan semua baris barang telah dipilih dari dropdown atau dicari melalui ketik manual, serta kuantitas lebih dari 0!');
                    }
                    return false;
                }
            }
        });

        // Reset form tambah saat modal dibuka
        $('#modalTambahPermintaan').on('show.bs.modal', function () {
            let rows = $('#tbody-items-permintaan .row-item-permintaan');
            if (rows.length > 1) {
                $('#tbody-items-permintaan tr:not(:first)').remove();
            }
            let firstRow = $('#tbody-items-permintaan tr:first');
            resetItemInRow(firstRow);
            reindexPermintaanRows();
        });

        // Pastikan dropdown autocomplete tertutup saat modal ditutup
        $('.modal').on('hidden.bs.modal', function () {
            $('.autocomplete-results-box').hide();
        });

        // Handler klik tombol Kalkulasi Barang ke Vendor:
        // Selalu ambil nilai input terkini dari form filter agar sinkron walaupun belum menekan tombol Filter
        $('#btn-kalkulasi-vendor').on('click', function(e) {
            let tgl = $('input[name="tanggal"]').val() || '';
            let bln = $('select[name="bulan"]').val() || '';
            let thn = $('select[name="tahun"]').val() || '';
            let cri = $('input[name="cari"]').val() || '';
            let url = 'cetak_kalkulasi_vendor.php?tanggal=' + encodeURIComponent(tgl) + 
                      '&bulan=' + encodeURIComponent(bln) + 
                      '&tahun=' + encodeURIComponent(thn) + 
                      '&cari=' + encodeURIComponent(cri);
            $(this).attr('href', url);
        });

        // -------------------------------------------------------------
        // LOGIKA MODAL BARCODE FORM PUBLIK
        // -------------------------------------------------------------
        let qrGenerator = null;
        const defaultProtocol = <?= json_encode($protocol_pub); ?>;
        const defaultBasePath = <?= json_encode($base_path_pub); ?>;
        let currentPublicUrl = <?= json_encode($public_form_url); ?>;

        window.renderPublicQr = function(url) {
            currentPublicUrl = url;
            $('#publicFormUrlInput').val(url);
            $('#btnOpenPublicTab').attr('href', url);

            // Update URL tombol cetak poster
            let currentHost = $('#inputCustomHost').val() ? $('#inputCustomHost').val().trim() : '';
            $('#btnPosterPrint').attr('href', 'cetak_barcode_permintaan.php?host=' + encodeURIComponent(currentHost));

            let container = document.getElementById("qrcode-container");
            if (!container) return;
            container.innerHTML = "";
            try {
                qrGenerator = new QRCode(container, {
                    text: url,
                    width: 200,
                    height: 200,
                    colorDark: "#0f172a",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.M
                });
            } catch (e) {
                console.error("QR Code Error: ", e);
            }
        };

        window.copyPublicUrl = function() {
            let input = document.getElementById('publicFormUrlInput');
            if (!input) return;
            input.select();
            input.setSelectionRange(0, 99999);
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(input.value).then(function() {
                    showCopyBadge();
                }).catch(function() {
                    document.execCommand('copy');
                    showCopyBadge();
                });
            } else {
                document.execCommand('copy');
                showCopyBadge();
            }
        };

        function showCopyBadge() {
            let badge = $('#copySuccessBadge');
            badge.stop(true, true).fadeIn(150);
            setTimeout(function() {
                badge.fadeOut(300);
            }, 2500);
        }

        window.updateQrHost = function() {
            let customHost = $('#inputCustomHost').val().trim();
            if (!customHost) return;
            let newUrl = defaultProtocol + customHost + (defaultBasePath ? defaultBasePath : '') + '/public_permintaan.php';
            renderPublicQr(newUrl);
        };

        window.applyPresetHost = function(host) {
            $('#inputCustomHost').val(host);
            updateQrHost();
        };

        $('#modalBarcodePublik').on('shown.bs.modal', function () {
            if (!qrGenerator) {
                renderPublicQr(currentPublicUrl);
            }
        });
    });
</script>
