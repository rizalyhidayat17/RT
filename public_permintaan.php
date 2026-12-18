<?php
session_start();

// Hubungkan ke Database
if (file_exists('config/db.php')) {
    include 'config/db.php';
} elseif (file_exists('db.php')) {
    include 'db.php';
} else {
    die("Koneksi database tidak ditemukan.");
}

$berhasil_kirim = false;
$pesan_error = "";
$kode_pengajuan = "";
$detail_pengajuan = [];

// ==========================================
// PROSES PENYIMPANAN PENGGAJUAN PERMINTAAN PUBLIK
// ==========================================
if (isset($_POST['submit_public_permintaan'])) {
    $pemohon_select = trim($_POST['nama_pemohon_select'] ?? '');
    $pemohon_custom = trim($_POST['nama_pemohon_custom'] ?? '');
    
    // Tentukan nama pemohon (dari dropdown atau ketik manual)
    if ($pemohon_select === '__custom__' || empty($pemohon_select)) {
        $pemohon = mysqli_real_escape_string($conn, $pemohon_custom);
    } else {
        $pemohon = mysqli_real_escape_string($conn, $pemohon_select);
    }

    $unit      = mysqli_real_escape_string($conn, trim($_POST['unit_kerja'] ?? ''));
    $no_hp     = mysqli_real_escape_string($conn, trim($_POST['no_hp'] ?? ''));
    $tanggal   = !empty($_POST['tanggal']) ? mysqli_real_escape_string($conn, $_POST['tanggal']) : date('Y-m-d');
    $ket       = mysqli_real_escape_string($conn, trim($_POST['keterangan'] ?? ''));

    // Jika no_hp kosong di input, coba ambil dari master pegawai
    if (empty($no_hp) && !empty($pemohon)) {
        $q_chk_hp = mysqli_query($conn, "SELECT no_hp FROM pegawai WHERE nama_pegawai = '$pemohon' LIMIT 1");
        if ($r_chk_hp = mysqli_fetch_assoc($q_chk_hp)) {
            $no_hp = $r_chk_hp['no_hp'];
        }
    }

    $kode_arr  = $_POST['kode_barang'] ?? [];
    $qty_arr   = $_POST['jumlah'] ?? [];

    if (!is_array($kode_arr)) $kode_arr = [$kode_arr];
    if (!is_array($qty_arr)) $qty_arr = [$qty_arr];

    if (empty($pemohon)) {
        $pesan_error = "Harap pilih atau masukkan nama pemohon pengajuan!";
    } elseif (empty($unit)) {
        $pesan_error = "Harap pilih atau masukkan asal unit kerja pemohon!";
    } elseif (empty($no_hp)) {
        $pesan_error = "Harap masukkan nomor WhatsApp / HP aktif untuk menerima notifikasi saat disetujui (ACC)!";
    } elseif (empty($ket)) {
        $pesan_error = "Harap berikan catatan / keperluan permintaan barang!";
    } else {
        // Generate Kode Pengajuan Unik
        $q_max = mysqli_query($conn, "SELECT MAX(id) as max_id FROM permintaan_barang");
        $r_max = mysqli_fetch_assoc($q_max);
        $next_id = ($r_max['max_id'] ? $r_max['max_id'] : 0) + 1;
        $kode_pengajuan = "REQ-" . date('Ymd') . "-" . str_pad($next_id, 3, "0", STR_PAD_LEFT);

        mysqli_begin_transaction($conn);
        try {
            $count = 0;
            $items_inserted = [];
            for ($i = 0; $i < count($kode_arr); $i++) {
                $kb = mysqli_real_escape_string($conn, $kode_arr[$i] ?? '');
                $qt = (int)($qty_arr[$i] ?? 0);
                if (!empty($kb) && $qt > 0) {
                    mysqli_query($conn, "INSERT INTO permintaan_barang 
                        (tanggal, kode_pengajuan, nama_pemohon, unit_kerja, no_hp, kode_barang, jumlah, keterangan, status) 
                        VALUES 
                        ('$tanggal', '$kode_pengajuan', '$pemohon', '$unit', '$no_hp', '$kb', '$qt', '$ket', 'pending')");
                    
                    // Ambil detail informasi barang untuk tampilan sukses
                    $q_info = mysqli_query($conn, "SELECT nama_barang, satuan, kategori FROM stok_barang WHERE kode_barang = '$kb'");
                    $d_info = mysqli_fetch_assoc($q_info);
                    $items_inserted[] = [
                        'nama_barang' => $d_info['nama_barang'] ?? $kb,
                        'kategori'    => $d_info['kategori'] ?? '-',
                        'jumlah'      => $qt,
                        'satuan'      => $d_info['satuan'] ?? 'pcs'
                    ];
                    $count++;
                }
            }

            if ($count > 0) {
                mysqli_commit($conn);
                if (function_exists('catat_log')) {
                    catat_log(
                        $conn,
                        'Permintaan Barang Baru (Online)',
                        "Pengajuan online baru dari $pemohon ($unit) sebanyak $count item barang (Kode: $kode_pengajuan).",
                        'warning',
                        'Permintaan Barang',
                        'TAMBAH',
                        'index.php?page=persetujuan',
                        $pemohon,
                        'Pegawai'
                    );
                }
                $berhasil_kirim = true;
                $detail_pengajuan = [
                    'kode'       => $kode_pengajuan,
                    'pemohon'    => $pemohon,
                    'unit'       => $unit,
                    'no_hp'      => $no_hp,
                    'tanggal'    => $tanggal,
                    'keterangan' => $ket,
                    'items'      => $items_inserted
                ];
            } else {
                mysqli_rollback($conn);
                $pesan_error = "Harap pilih minimal 1 item barang yang valid dengan jumlah lebih dari 0!";
            }
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $pesan_error = "Gagal memproses pengajuan: " . $e->getMessage();
        }
    }
}

// Ambil Master Data untuk Form
$q_peg = mysqli_query($conn, "SELECT nama_pegawai, jabatan, no_hp FROM pegawai ORDER BY nama_pegawai ASC");
$pegawai_list = [];
while ($p = mysqli_fetch_assoc($q_peg)) { $pegawai_list[] = $p; }

$q_unit = mysqli_query($conn, "SELECT nama_unit FROM unit_kerja ORDER BY nama_unit ASC");
$unit_list = [];
while ($u = mysqli_fetch_assoc($q_unit)) { $unit_list[] = $u['nama_unit']; }

$q_stok = mysqli_query($conn, "SELECT kode_barang, nama_barang, kategori, satuan, jumlah_stok FROM stok_barang ORDER BY nama_barang ASC");
$stok_list = [];
while ($s = mysqli_fetch_assoc($q_stok)) { $stok_list[] = $s; }

// Logo UNEJ
$logo_path = __DIR__ . '/assets/img/unej.png';
$logo_src = file_exists($logo_path) ? 'assets/img/unej.png' : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#1E3A8A">
    <title><?= $berhasil_kirim ? 'Pengajuan Berhasil - ' . $kode_pengajuan : 'Permintaan Barang - SI-RT Universitas Jember'; ?></title>
    
    <!-- PWA (Progressive Web App) Manifest & Meta -->
    <link rel="manifest" href="manifest.json">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SI-RT UNEJ">
    <link rel="apple-touch-icon" href="assets/img/icon-192.png">
    <link rel="icon" type="image/png" sizes="192x192" href="assets/img/icon-192.png">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #2563EB;
            --primary-dark: #1D4ED8;
            --primary-gradient: linear-gradient(135deg, #1E3A8A 0%, #2563EB 100%);
            --surface: #FFFFFF;
            --bg-page: #F1F5F9;
            --text-dark: #0F172A;
            --text-muted: #64748B;
            --border-color: #E2E8F0;
            --radius-lg: 18px;
            --radius-md: 12px;
            --radius-sm: 8px;
        }

        * {
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bg-page);
            color: var(--text-dark);
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }

        /* Responsive Wrapper */
        .app-shell {
            width: 100%;
            min-height: 100vh;
            margin: 0 auto;
            background: #ffffff;
            position: relative;
            padding-bottom: 95px; /* Ruang untuk Bottom Sticky Bar */
        }

        /* Desktop Adaptation */
        @media (min-width: 768px) {
            body {
                background: #E2E8F0;
                padding: 24px 16px 40px 16px;
            }
            .app-shell {
                max-width: 600px;
                border-radius: 28px;
                box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.18), 0 0 1px 1px rgba(0,0,0,0.06);
                overflow: hidden;
                min-height: auto;
            }
            .sticky-submit-bar {
                max-width: 600px;
                left: 50% !important;
                transform: translateX(-50%) !important;
                border-radius: 20px 20px 0 0;
            }
        }

        /* Top Mobile App Header */
        .mobile-header {
            background: var(--primary-gradient);
            color: #ffffff;
            padding: 1.5rem 1.25rem 1.75rem 1.25rem;
            position: relative;
            border-bottom-left-radius: 24px;
            border-bottom-right-radius: 24px;
            box-shadow: 0 10px 25px -5px rgba(30, 58, 138, 0.25);
        }

        .header-top-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
        }

        .brand-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(8px);
            padding: 4px 12px;
            border-radius: 30px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .public-badge {
            background: #10B981;
            color: white;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);
        }

        .header-title-box {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .header-logo {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background: #ffffff;
            padding: 4px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            flex-shrink: 0;
            object-fit: contain;
        }

        .header-headings h1 {
            font-size: 1.3rem;
            font-weight: 800;
            margin: 0;
            line-height: 1.25;
            color: #ffffff;
        }

        .header-headings p {
            margin: 4px 0 0 0;
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.8);
            line-height: 1.35;
        }

        /* Form Content Container */
        .form-content-wrap {
            padding: 1.25rem 1.15rem;
        }

        /* Section Cards */
        .section-card {
            background: #FFFFFF;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 1.15rem;
            margin-bottom: 1.15rem;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
        }

        .section-card-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid #F1F5F9;
        }

        .step-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            border-radius: 8px;
            background: #EFF6FF;
            color: var(--primary);
            font-weight: 800;
            font-size: 0.8rem;
            margin-right: 8px;
        }

        /* Mobile Touch Inputs */
        .mobile-label {
            display: block;
            font-size: 0.82rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }

        .mobile-input,
        .mobile-select,
        .mobile-textarea {
            width: 100%;
            height: 48px;
            border-radius: var(--radius-md);
            border: 1.5px solid var(--border-color);
            background-color: #F8FAFC;
            padding: 0 14px;
            font-size: 16px; /* 16px mencegah auto-zoom di iOS Safari */
            color: var(--text-dark);
            font-weight: 500;
            transition: all 0.2s ease;
            appearance: none;
            -webkit-appearance: none;
        }

        .mobile-select {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23475569' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 14px center;
            background-size: 14px 10px;
            padding-right: 36px;
        }

        .mobile-textarea {
            height: auto;
            min-height: 76px;
            padding: 12px 14px;
            line-height: 1.45;
        }

        .mobile-input:focus,
        .mobile-select:focus,
        .mobile-textarea:focus {
            outline: none;
            border-color: var(--primary);
            background-color: #FFFFFF;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        /* ITEM CARDS UNTUK MOBILE */
        .item-card {
            background: #F8FAFC;
            border: 1.5px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 14px;
            margin-bottom: 12px;
            position: relative;
            transition: all 0.2s ease;
        }

        .item-card:focus-within,
        .item-card:hover {
            background: #FFFFFF;
            border-color: #BFDBFE;
            box-shadow: 0 6px 14px -4px rgba(37, 99, 235, 0.08);
        }

        .item-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .item-pill-badge {
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--primary);
            background: #EFF6FF;
            padding: 4px 10px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-delete-card {
            background: #FEE2E2;
            color: #DC2626;
            border: none;
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            cursor: pointer;
            transition: all 0.15s;
        }

        .btn-delete-card:active {
            transform: scale(0.95);
            background: #FCA5A5;
        }

        .btn-delete-card:disabled {
            opacity: 0.3;
            cursor: not-allowed;
            pointer-events: none;
        }

        /* Chips Info Barang */
        .item-meta-chips {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 8px;
            margin-bottom: 10px;
        }

        .meta-chip {
            font-size: 0.74rem;
            padding: 3px 8px;
            border-radius: 6px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .chip-kategori {
            background: #EEF2F6;
            color: #475569;
            border: 1px solid #E2E8F0;
        }

        .chip-stok-ready {
            background: #ECFDF5;
            color: #059669;
            border: 1px solid #A7F3D0;
        }

        .chip-stok-habis {
            background: #FEF2F2;
            color: #DC2626;
            border: 1px solid #FECACA;
        }

        /* Stepper Qty Kuantitas */
        .qty-stepper-wrap {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-radius: 12px;
            padding: 4px 8px;
            margin-top: 6px;
        }

        .stepper-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: #475569;
        }

        .stepper-controls {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-stepper {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: 1px solid #CBD5E1;
            background: #F8FAFC;
            color: #1E293B;
            font-size: 1.1rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s;
        }

        .btn-stepper:active {
            background: #E2E8F0;
            transform: scale(0.92);
        }

        .input-qty-number {
            width: 54px;
            height: 36px;
            text-align: center;
            font-size: 16px;
            font-weight: 800;
            color: var(--primary);
            border: none;
            background: transparent;
            padding: 0;
        }

        .input-qty-number:focus {
            outline: none;
        }

        .unit-label-badge {
            font-size: 0.75rem;
            font-weight: 700;
            color: #64748B;
            padding: 0 4px;
        }

        /* Tombol Tambah Barang */
        .btn-add-item-dashed {
            width: 100%;
            height: 48px;
            border: 2px dashed #93C5FD;
            border-radius: var(--radius-md);
            background: #EFF6FF;
            color: var(--primary);
            font-size: 0.88rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-add-item-dashed:active {
            background: #DBEAFE;
            border-color: var(--primary);
            transform: scale(0.98);
        }

        /* STICKY BOTTOM SUBMISSION BAR */
        .sticky-submit-bar {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-top: 1px solid #E2E8F0;
            padding: 10px 16px;
            padding-bottom: calc(10px + env(safe-area-inset-bottom, 0px));
            z-index: 1050;
            box-shadow: 0 -8px 24px rgba(0, 0, 0, 0.08);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .submit-info-left {
            display: flex;
            flex-direction: column;
            min-width: 90px;
        }

        .submit-info-left .sub-label {
            font-size: 0.68rem;
            color: #64748B;
            text-transform: uppercase;
            font-weight: 600;
            line-height: 1.1;
        }

        .submit-info-left .sub-val {
            font-size: 0.95rem;
            font-weight: 800;
            color: var(--primary);
            line-height: 1.2;
        }

        .btn-submit-main {
            flex: 1;
            height: 50px;
            border: none;
            border-radius: var(--radius-md);
            background: var(--primary-gradient);
            color: #ffffff;
            font-size: 0.95rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.35);
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-submit-main:active {
            transform: scale(0.98);
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.25);
        }

        /* TAMPILAN SUKSES MOBILE */
        .success-box {
            padding: 1.75rem 1.25rem 2rem 1.25rem;
            text-align: center;
        }

        .success-circle-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #ECFDF5;
            color: #10B981;
            font-size: 2.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px auto;
            border: 4px solid #D1FAE5;
            box-shadow: 0 10px 20px -5px rgba(16, 185, 129, 0.2);
            animation: popIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        @keyframes popIn {
            0% { transform: scale(0.5); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }

        .code-card-mobile {
            background: #F8FAFC;
            border: 1.5px dashed #CBD5E1;
            border-radius: 16px;
            padding: 16px;
            margin: 18px 0;
            text-align: center;
        }

        .code-label-text {
            font-size: 0.75rem;
            color: #64748B;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.05em;
        }

        .code-number-display {
            font-size: 1.45rem;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: 0.03em;
            margin: 4px 0 8px 0;
            word-break: break-all;
        }

        .btn-copy-code {
            background: #EFF6FF;
            color: var(--primary);
            border: 1px solid #BFDBFE;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 5px 14px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.15s;
        }

        .btn-copy-code:active {
            transform: scale(0.95);
            background: #DBEAFE;
        }

        .summary-info-card {
            background: #FFFFFF;
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 14px;
            margin-bottom: 18px;
            text-align: left;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px solid #F1F5F9;
            font-size: 0.82rem;
        }

        .summary-row:last-child {
            border-bottom: none;
        }

        .summary-row .label-col {
            color: #64748B;
            font-weight: 500;
        }

        .summary-row .val-col {
            color: #0F172A;
            font-weight: 700;
            text-align: right;
            max-width: 60%;
        }

        .item-summary-card {
            background: #F8FAFC;
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.82rem;
        }

        .btn-action-mobile-success {
            width: 100%;
            height: 48px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 10px;
            text-decoration: none;
            transition: all 0.2s;
        }

        .toast-copy {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            background: #0F172A;
            color: white;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 8px 18px;
            border-radius: 30px;
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
            z-index: 2000;
            display: none;
        }
    </style>
</head>
<body>

<div class="app-shell">

    <?php if ($berhasil_kirim): ?>
    <!-- ======================================================== -->
    <!-- TAMPILAN SUKSES PENGAJUAN (MOBILE-FIRST)                 -->
    <!-- ======================================================== -->
    <div class="success-box">
        <div class="success-circle-icon">
            <i class="fa-solid fa-check"></i>
        </div>

        <span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-1.5 rounded-pill fw-bold small">
            <i class="fa-solid fa-circle-check me-1"></i> Pengajuan Berhasil Terkirim
        </span>

        <h3 class="fw-bold mt-2 mb-1" style="font-size: 1.35rem; color: #0F172A;">Permintaan Berhasil!</h3>
        <p class="text-muted small px-2 mb-3">
            Pengajuan barang Anda telah diterima dan masuk antrean persetujuan Bagian Rumah Tangga Universitas Jember.
        </p>

        <!-- KARTU KODE PENGAJUAN -->
        <div class="code-card-mobile">
            <div class="code-label-text">Kode Pengajuan Resmi Anda:</div>
            <div class="code-number-display" id="textKodeResmi"><?= $detail_pengajuan['kode']; ?></div>
            <button type="button" class="btn-copy-code" onclick="copyKodePengajuan()">
                <i class="fa-solid fa-copy me-1"></i> Salin Kode Pengajuan
            </button>
            <div class="mt-2.5 pt-2 border-top">
                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning px-2.5 py-1 rounded-pill small">
                    <i class="fa-solid fa-clock-rotate-left me-1"></i> Status: Menunggu Persetujuan (Pending)
                </span>
            </div>
        </div>

        <!-- RINGKASAN PEMOHON & KEPERLUAN -->
        <div class="summary-info-card">
            <div class="summary-row">
                <span class="label-col">Pemohon:</span>
                <span class="val-col"><?= htmlspecialchars($detail_pengajuan['pemohon']); ?></span>
            </div>
            <div class="summary-row">
                <span class="label-col">No. WhatsApp:</span>
                <span class="val-col">
                    <i class="fa-brands fa-whatsapp text-success me-1"></i><?= htmlspecialchars($detail_pengajuan['no_hp'] ?? '-'); ?>
                </span>
            </div>
            <div class="summary-row">
                <span class="label-col">Unit Kerja:</span>
                <span class="val-col"><?= htmlspecialchars($detail_pengajuan['unit']); ?></span>
            </div>
            <div class="summary-row">
                <span class="label-col">Tanggal:</span>
                <span class="val-col"><?= date('d F Y', strtotime($detail_pengajuan['tanggal'])); ?></span>
            </div>
            <div class="summary-row">
                <span class="label-col">Keperluan:</span>
                <span class="val-col"><?= htmlspecialchars($detail_pengajuan['keterangan']); ?></span>
            </div>
        </div>

        <!-- RINCIAN BARANG -->
        <div class="text-start mb-4">
            <div class="fw-bold small text-muted text-uppercase mb-2" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                Rincian Barang Diajukan (<?= count($detail_pengajuan['items']); ?> Jenis):
            </div>
            <?php foreach ($detail_pengajuan['items'] as $item): ?>
            <div class="item-summary-card">
                <div>
                    <strong class="text-dark d-block"><?= htmlspecialchars($item['nama_barang']); ?></strong>
                    <span class="text-muted small" style="font-size: 0.75rem;">
                        <i class="fa-solid fa-layer-group me-1"></i><?= htmlspecialchars($item['kategori']); ?>
                    </span>
                </div>
                <div class="text-end">
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-2.5 py-1.5 rounded-pill fw-bold" style="font-size: 0.8rem;">
                        <?= $item['jumlah']; ?> <?= htmlspecialchars($item['satuan']); ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- TOMBOL AKSI -->
        <div>
            <a href="cetak_permintaan.php?kode=<?= urlencode($detail_pengajuan['kode']); ?>&public=1" target="_blank" class="btn-action-mobile-success btn btn-danger">
                <i class="fa-solid fa-file-pdf"></i> Unduh / Cetak Bukti PDF
            </a>
            <a href="public_permintaan.php" class="btn-action-mobile-success btn btn-outline-primary">
                <i class="fa-solid fa-plus"></i> Ajukan Permintaan Lainnya
            </a>
        </div>

        <div class="text-center text-muted small mt-4" style="font-size: 0.72rem;">
            &copy; <?= date('Y'); ?> Bagian Umum & Rumah Tangga Universitas Jember
        </div>
    </div>

    <div id="toastCopy" class="toast-copy">
        <i class="fa-solid fa-check me-1.5 text-success"></i> Kode pengajuan berhasil disalin!
    </div>

    <?php else: ?>

    <!-- ======================================================== -->
    <!-- FORM PENGAJUAN PERMINTAAN PUBLIK (MOBILE FIRST)          -->
    <!-- ======================================================== -->

    <!-- TOP HEADER -->
    <div class="mobile-header">
        <div class="header-top-row">
            <div class="brand-pill">
                <i class="fa-solid fa-building-columns"></i> UNIVERSITAS JEMBER
            </div>
            <div class="d-flex align-items-center gap-1.5">
                <button type="button" id="btnInstallPwaPublic" class="btn btn-sm btn-light border d-none align-items-center gap-1 px-2.5 py-1 rounded-pill small fw-semibold text-primary" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-cloud-arrow-down"></i> <span>Install App</span>
                </button>
                <div class="public-badge">
                    <i class="fa-solid fa-bolt"></i> AKSES PUBLIK
                </div>
            </div>
        </div>

        <div class="header-title-box">
            <?php if (!empty($logo_src)): ?>
                <img src="<?= $logo_src; ?>" alt="Logo UNEJ" class="header-logo">
            <?php else: ?>
                <div class="header-logo d-flex align-items-center justify-content-center text-primary fs-3">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
            <?php endif; ?>
            <div class="header-headings">
                <h1>Permintaan Barang</h1>
                <p>Bagian Umum & Rumah Tangga &bull; Silakan ajukan kebutuhan barang langsung dari smartphone Anda.</p>
            </div>
        </div>
    </div>

    <form method="POST" action="" id="formPublicPermintaan" class="form-content-wrap">

        <?php if (!empty($pesan_error)): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-3 p-3" role="alert">
            <div class="d-flex align-items-center">
                <i class="fa-solid fa-circle-exclamation fs-5 me-2"></i>
                <div class="small fw-semibold"><?= $pesan_error; ?></div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <!-- STEP 1: IDENTITAS PEMOHON -->
        <div class="section-card">
            <div class="section-card-title">
                <span><span class="step-num">1</span> Data Pemohon & Unit</span>
                <span class="text-muted small" style="font-size: 0.72rem;">Wajib Diisi</span>
            </div>

            <!-- Nama Pemohon -->
            <div class="mb-3">
                <label class="mobile-label">
                    Nama Pegawai / Pemohon <span class="text-danger">*</span>
                </label>
                <select name="nama_pemohon_select" id="select-pemohon" class="mobile-select" required>
                    <option value="" selected disabled>-- Pilih Nama Anda --</option>
                    <?php foreach ($pegawai_list as $peg): ?>
                        <option value="<?= htmlspecialchars($peg['nama_pegawai']); ?>" data-unit="<?= htmlspecialchars($peg['jabatan']); ?>" data-nohp="<?= htmlspecialchars($peg['no_hp'] ?? ''); ?>">
                            <?= htmlspecialchars($peg['nama_pegawai']); ?> (<?= htmlspecialchars($peg['jabatan']); ?>)
                        </option>
                    <?php endforeach; ?>
                    <option value="__custom__">&#9997; Ketik Nama Manual (Jika Tidak Ada di Daftar)</option>
                </select>

                <!-- Input Manual jika nama belum ada di master -->
                <div id="wrapper-custom-pemohon" class="mt-2" style="display: none;">
                    <input type="text" name="nama_pemohon_custom" id="input-custom-pemohon" class="mobile-input" placeholder="Masukkan nama lengkap pemohon...">
                    <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-circle-info me-1 text-primary"></i> Tulis nama lengkap beserta gelar (jika ada).
                    </small>
                </div>
            </div>

            <!-- Asal Unit Kerja -->
            <div class="mb-3">
                <label class="mobile-label">
                    Asal Unit Kerja <span class="text-danger">*</span>
                </label>
                <select name="unit_kerja" id="select-unit" class="mobile-select" required>
                    <option value="" selected disabled>-- Pilih Asal Unit / Bagian --</option>
                    <?php foreach ($unit_list as $un): ?>
                        <option value="<?= htmlspecialchars($un); ?>"><?= htmlspecialchars($un); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- No. WhatsApp / HP Pemohon -->
            <div class="mb-3">
                <label class="mobile-label">
                    <i class="fa-brands fa-whatsapp text-success me-1"></i> No. WhatsApp Pemohon <span class="text-danger">*</span>
                </label>
                <input type="tel" name="no_hp" id="input-no-hp" class="mobile-input" placeholder="Contoh: 081234567890" required>
                <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-circle-info me-1 text-primary"></i> Notifikasi otomatis via WhatsApp akan dikirim ke nomor ini saat pengajuan Anda di-ACC.
                </small>
            </div>

            <!-- Tanggal Pengajuan -->
            <div class="mb-3">
                <label class="mobile-label">
                    Tanggal Pengajuan <span class="text-danger">*</span>
                </label>
                <input type="date" name="tanggal" class="mobile-input" value="<?= date('Y-m-d'); ?>" required>
            </div>

            <!-- Keperluan Permintaan -->
            <div class="mb-1">
                <label class="mobile-label">
                    Catatan / Keperluan Permintaan <span class="text-danger">*</span>
                </label>
                <textarea name="keterangan" class="mobile-textarea" placeholder="Contoh: Kebutuhan operasional kebersihan ruang seminar & aula..." required></textarea>
            </div>
        </div>

        <!-- STEP 2: DAFTAR BARANG YANG DIMINTA (CARD-BASED KHUSUS MOBILE) -->
        <div class="section-card">
            <div class="section-card-title">
                <span><span class="step-num">2</span> Rincian Barang Diminta</span>
                <span class="badge bg-primary bg-opacity-10 text-primary px-2.5 py-1 rounded-pill" id="badge-total-items" style="font-size: 0.72rem;">
                    1 Jenis Barang
                </span>
            </div>

            <!-- DAFTAR ITEM CARDS -->
            <div id="items-container">
                <!-- ITEM CARD PERTAMA (DEFAULT) -->
                <div class="item-card">
                    <div class="item-card-header">
                        <span class="item-pill-badge">
                            <i class="fa-solid fa-box-open"></i> <span class="card-item-title">Item #1</span>
                        </span>
                        <button type="button" class="btn-delete-card" disabled>
                            <i class="fa-solid fa-trash-can"></i> Hapus
                        </button>
                    </div>

                    <label class="mobile-label">Pilih Barang dari Stok Gudang:</label>
                    <select name="kode_barang[]" class="mobile-select select-item-barang" required>
                        <option value="" selected disabled>-- Sentuh untuk Pilih Barang --</option>
                        <?php foreach ($stok_list as $st): ?>
                            <option value="<?= htmlspecialchars($st['kode_barang']); ?>" 
                                    data-stok="<?= (int)$st['jumlah_stok']; ?>"
                                    data-kategori="<?= htmlspecialchars($st['kategori']); ?>"
                                    data-satuan="<?= htmlspecialchars($st['satuan']); ?>">
                                <?= htmlspecialchars($st['nama_barang']); ?> <?= !empty($st['kategori']) ? '[' . htmlspecialchars($st['kategori']) . ']' : ''; ?> (Stok: <?= $st['jumlah_stok']; ?> <?= $st['satuan']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Realtime Chips Info Barang -->
                    <div class="item-meta-chips">
                        <span class="meta-chip chip-kategori">
                            <i class="fa-solid fa-layer-group"></i> <span class="chip-kategori-text">-</span>
                        </span>
                        <span class="meta-chip chip-stok-ready">
                            <i class="fa-solid fa-cubes"></i> <span class="chip-stok-text">Pilih barang</span>
                        </span>
                    </div>

                    <!-- STEPPER KUANTITAS (TOUCH FRIENDLY) -->
                    <div class="qty-stepper-wrap">
                        <span class="stepper-label">Jumlah Diminta:</span>
                        <div class="stepper-controls">
                            <button type="button" class="btn-stepper btn-minus" title="Kurang">-</button>
                            <input type="number" name="jumlah[]" class="input-qty-number" value="1" min="1" required>
                            <button type="button" class="btn-stepper btn-plus" title="Tambah">+</button>
                            <span class="unit-label-badge badge-satuan-text">pcs</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TOMBOL TAMBAH BARIS BARANG -->
            <div class="mt-2.5">
                <button type="button" class="btn-add-item-dashed" id="btnAddItemCard">
                    <i class="fa-solid fa-circle-plus fs-6"></i> + Tambah Barang Lainnya
                </button>
            </div>
            <div class="text-muted small mt-2 text-center" style="font-size: 0.72rem;">
                <i class="fa-solid fa-circle-info text-primary me-1"></i> Anda dapat menambahkan beberapa jenis barang sekaligus dalam 1 formulir.
            </div>
        </div>

        <div class="text-center text-muted small py-2 mb-3" style="font-size: 0.72rem;">
            &copy; <?= date('Y'); ?> Bagian Umum & Rumah Tangga Universitas Jember
        </div>

        <!-- STICKY BOTTOM SUBMISSION BAR -->
        <div class="sticky-submit-bar">
            <div class="submit-info-left">
                <span class="sub-label">Total Item:</span>
                <span class="sub-val" id="bottomTotalCount">1 Jenis</span>
            </div>
            <button type="submit" name="submit_public_permintaan" class="btn-submit-main">
                <span>Kirim Permintaan</span>
                <i class="fa-solid fa-paper-plane"></i>
            </button>
        </div>

    </form>
    <?php endif; ?>

</div>

<!-- jQuery & Bootstrap 5 JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
$(document).ready(function() {
    // 1. Auto-fill Unit Kerja saat Pegawai Dipilih
    $('#select-pemohon').change(function() {
        let val = $(this).val();
        if (val === '__custom__') {
            $('#wrapper-custom-pemohon').slideDown(150);
            $('#input-custom-pemohon').attr('required', true).focus();
        } else {
            $('#wrapper-custom-pemohon').slideUp(150);
            $('#input-custom-pemohon').removeAttr('required').val('');
            
            let unit = $(this).find('option:selected').data('unit');
            if (unit) {
                let found = false;
                $('#select-unit option').each(function() {
                    if ($(this).val().toLowerCase() === unit.toLowerCase()) {
                        $('#select-unit').val($(this).val());
                        found = true;
                        return false;
                    }
                });
                if (!found && unit !== '') {
                    $('#select-unit').append(new Option(unit, unit, true, true));
                }
            }

            let nohp = $(this).find('option:selected').data('nohp');
            if (nohp) {
                $('#input-no-hp').val(nohp);
            }
        }
    });

    // 2. Event Handler saat Barang Dipilih di Item Card
    $(document).on('change', '.select-item-barang', function() {
        let card = $(this).closest('.item-card');
        let opt = $(this).find('option:selected');
        let stok = parseInt(opt.data('stok')) || 0;
        let kat  = opt.data('kategori') || '-';
        let sat  = opt.data('satuan') || 'pcs';

        card.find('.chip-kategori-text').text(kat);
        card.find('.badge-satuan-text').text(sat);

        let chipStok = card.find('.chip-stok-ready, .chip-stok-habis');
        if (stok > 0) {
            chipStok.removeClass('chip-stok-habis').addClass('chip-stok-ready');
            chipStok.html('<i class="fa-solid fa-cubes"></i> Sisa: ' + stok + ' ' + sat);
        } else {
            chipStok.removeClass('chip-stok-ready').addClass('chip-stok-habis');
            chipStok.html('<i class="fa-solid fa-triangle-exclamation"></i> Stok Habis (0)');
        }

        // Set batas input qty maksimal sesuai stok ready
        let inputQty = card.find('.input-qty-number');
        inputQty.attr('max', stok > 0 ? stok : 1);
        if (parseInt(inputQty.val()) > stok && stok > 0) {
            inputQty.val(stok);
        }
    });

    // 3. Stepper Touch Minus (-) & Plus (+)
    $(document).on('click', '.btn-stepper', function(e) {
        e.preventDefault();
    });

    $(document).on('click', '.btn-minus', function(e) {
        e.preventDefault();
        let input = $(this).closest('.stepper-controls').find('.input-qty-number');
        let cur = parseInt(input.val()) || 1;
        if (cur > 1) {
            input.val(cur - 1);
        }
    });

    $(document).on('click', '.btn-plus', function(e) {
        e.preventDefault();
        let input = $(this).closest('.stepper-controls').find('.input-qty-number');
        let cur = parseInt(input.val()) || 1;
        let max = parseInt(input.attr('max'));
        if (max && cur >= max) {
            alert('Jumlah diminta sudah mencapai batas sisa stok yang tersedia (' + max + ')!');
            input.val(max);
            return;
        }
        input.val(cur + 1);
    });

    // Validasi manual input Qty
    $(document).on('input', '.input-qty-number', function() {
        let max = parseInt($(this).attr('max'));
        let val = parseInt($(this).val());
        if (val < 1 || isNaN(val)) {
            $(this).val(1);
        } else if (max && val > max) {
            alert('Jumlah diminta melebihi sisa stok di gudang (' + max + ')!');
            $(this).val(max);
        }
    });

    // 4. Tambah Item Card Baru
    $('#btnAddItemCard').click(function() {
        let cardBaru = $('#items-container .item-card:first').clone();
        
        // Reset nilai
        cardBaru.find('select').prop('selectedIndex', 0);
        cardBaru.find('.chip-kategori-text').text('-');
        
        let chipStok = cardBaru.find('.chip-stok-ready, .chip-stok-habis');
        chipStok.removeClass('chip-stok-habis').addClass('chip-stok-ready');
        chipStok.html('<i class="fa-solid fa-cubes"></i> Pilih barang');

        cardBaru.find('.badge-satuan-text').text('pcs');
        cardBaru.find('.input-qty-number').val(1).removeAttr('max');
        cardBaru.find('.btn-delete-card').prop('disabled', false);

        $('#items-container').append(cardBaru);
        renumberItemCards();

        // Smooth scroll ke card baru
        $('html, body').animate({
            scrollTop: cardBaru.offset().top - 80
        }, 300);
    });

    // 5. Hapus Item Card
    $(document).on('click', '.btn-delete-card', function() {
        let total = $('#items-container .item-card').length;
        if (total > 1) {
            $(this).closest('.item-card').fadeOut(200, function() {
                $(this).remove();
                renumberItemCards();
            });
        }
    });

    function renumberItemCards() {
        let cards = $('#items-container .item-card');
        let total = cards.length;

        cards.each(function(idx) {
            $(this).find('.card-item-title').text('Item #' + (idx + 1));
            let btnDel = $(this).find('.btn-delete-card');
            if (total === 1) {
                btnDel.prop('disabled', true);
            } else {
                btnDel.prop('disabled', false);
            }
        });

        let textCount = total + ' Jenis';
        $('#badge-total-items').text(total + ' Jenis Barang');
        $('#bottomTotalCount').text(textCount);
    }

    // 6. Validasi Form Sebelum Submit
    $('#formPublicPermintaan').submit(function(e) {
        let adaBarang = false;
        $('.select-item-barang').each(function() {
            if ($(this).val()) adaBarang = true;
        });

        if (!adaBarang) {
            alert('Harap sentuh dan pilih minimal 1 item barang yang ingin diajukan!');
            e.preventDefault();
            return false;
        }

        return confirm('Apakah seluruh data pengajuan barang Anda sudah benar dan siap dikirim?');
    });
});

// Fungsi Salin Kode Pengajuan Resmi
function copyKodePengajuan() {
    let kode = document.getElementById('textKodeResmi').innerText.trim();
    if (!kode) return;

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(kode).then(showToast).catch(function() {
            execCommandCopy(kode);
        });
    } else {
        execCommandCopy(kode);
    }
}

function execCommandCopy(text) {
    let dummy = document.createElement("input");
    document.body.appendChild(dummy);
    dummy.value = text;
    dummy.select();
    document.execCommand("copy");
    document.body.removeChild(dummy);
    showToast();
}

function showToast() {
    let t = $('#toastCopy');
    t.stop(true, true).fadeIn(200);
    setTimeout(function() {
        t.fadeOut(300);
    }, 2500);
}

// PWA Service Worker Registration & Install Banner
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function() {
        navigator.serviceWorker.register('sw.js')
            .then(function(reg) {
                console.log('[PWA] Service Worker terdaftar:', reg.scope);
            })
            .catch(function(err) {
                console.warn('[PWA] Service Worker gagal:', err);
            });
    });
}

let pwaPromptPublic = null;
window.addEventListener('beforeinstallprompt', function(e) {
    e.preventDefault();
    pwaPromptPublic = e;
    const btn = document.getElementById('btnInstallPwaPublic');
    if (btn) {
        btn.classList.remove('d-none');
        btn.classList.add('d-inline-flex');
        btn.addEventListener('click', async function() {
            if (pwaPromptPublic) {
                pwaPromptPublic.prompt();
                const { outcome } = await pwaPromptPublic.userChoice;
                console.log('[PWA] Public Install:', outcome);
                pwaPromptPublic = null;
                btn.classList.add('d-none');
                btn.classList.remove('d-inline-flex');
            }
        });
    }
});

window.addEventListener('appinstalled', function() {
    console.log('[PWA] Aplikasi SI-RT Public telah dipasang!');
    const btn = document.getElementById('btnInstallPwaPublic');
    if (btn) {
        btn.classList.add('d-none');
        btn.classList.remove('d-inline-flex');
    }
});
</script>
</body>
</html>
