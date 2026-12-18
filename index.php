<?php
// 0. TAHAN OUTPUT HTML (Solusi ampuh mengatasi error Header Already Sent)
ob_start();
session_start();

// 1. Hubungkan ke Database & Restore Session Cookie (untuk Vercel Serverless)
if (file_exists('config/db.php')) {
    include 'config/db.php';
} elseif (file_exists('db.php')) {
    include 'db.php';
}
if (function_exists('sirt_restore_session_from_cookie')) {
    sirt_restore_session_from_cookie();
}

// 2. Proteksi Halaman: Jika belum login, lempar ke halaman login
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

// 3. TANGKAP LOGIKA LOGOUT SEBELUM HTML DIMUAT
$page = $_GET['page'] ?? 'dashboard';
if ($page == 'logout') {
    if (function_exists('catat_log') && isset($conn)) {
        $user_logout = $_SESSION['nama_lengkap'] ?? ($_SESSION['user'] ?? 'Pengguna');
        catat_log($conn, 'Logout Keluar', "Pengguna '$user_logout' telah keluar dari sistem.", 'info', 'Autentikasi', 'LOGOUT', 'login.php');
    }
    if (function_exists('sirt_clear_auth_cookie')) {
        sirt_clear_auth_cookie();
    }
    session_destroy();
    header("Location: login.php");
    exit;
}

// 4. Load Header & Pembuka Layout Utama (Membuka .d-flex dan .sidebar)
include 'layout/app.php'; 

// 5. Load Sidebar (Mengisi menu navigasi, menutup .sidebar, dan membuka .main-content)
include 'pages/sidebar.php';

// 6. ROUTER: Menentukan konten halaman apa yang dipanggil
switch($page){
    case 'pegawai':
        $target = 'pages/Master pegawai.php';
        break;
    case 'riwayat_pegawai':
        $target = 'pages/riwayat_pegawai.php';
        break;
    case 'stok':
        $target = 'pages/Master stok barang.php';
        break;
    case 'barang':
        $target = 'pages/barang masuk dan keluar.php';
        break;
    case 'rab':
        $target = 'pages/RAB.php';
        break;
    case 'permintaan':
        $target = 'pages/FORM permintaan barang.php';
        break;
    case 'persetujuan':
        $target = 'pages/form persetujuan.php';
        break;
    case 'laporan':
        $target = 'pages/laporan bulanan.php';
        break;
    case 'arsip':
        $target = 'pages/arsip.php';
        break;
    case 'user':
        $target = 'pages/Master user.php';
        break;
    case 'bast_internal':
        $target = 'pages/serah_terima_internal.php';
        break;
    // ===== TAMBAHAN MENU BARU =====
    case 'serah_terima':
        $target = 'pages/serah_terima.php';
        break;
    // ==============================
    default:
        $target = 'pages/dashboard.php';
        break;
}

// 7. Menyuntikkan File Konten
if (file_exists($target)) {
    include $target;
} else {
    echo "<div class='container-fluid p-4'><div class='alert alert-warning border-0 shadow-sm rounded-3'>Halaman <b>{$target}</b> belum dibuat atau file tidak ditemukan.</div></div>";
}
?>

    </div> 

    <!-- FOOTER HAK CIPTA RESMI -->
    <footer class="py-3 px-4 bg-white border-top text-center text-md-start d-flex flex-column flex-md-row align-items-center justify-content-between" style="border-color: #E2E8F0; font-size: 0.8125rem; color: #64748B;">
        <div class="mb-2 mb-md-0">
            &copy; <?= date('Y'); ?> <b>SI-RT</b> &bull; Bagian Umum & Rumah Tangga Universitas Jember. Hak Cipta Dilindungi Undang-Undang.
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-light text-secondary border font-monospace px-2 py-1">Versi 2.4</span>
            <span class="text-muted">&bull;</span>
            <span class="text-muted">Sistem Informasi Pengadaan & Inventaris</span>
        </div>
    </footer>

  </div> 
</div> 

<?php 
// 8. Load Footer (Penutup tag body dan html)
if (file_exists('layout/footer.php')) {
    include 'layout/footer.php'; 
} else {
    echo "</body>\n</html>";
}

// 9. Lepaskan tahanan output HTML ke browser
ob_end_flush();
?>