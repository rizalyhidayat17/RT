<?php
/**
 * Helper Notifikasi & Log Aktivitas Transaksi SI-RT
 * Menyimpan riwayat setiap transaksi di seluruh menu aplikasi dan mengelola dropdown notifikasi
 */

// Pastikan tabel notifikasi_log tersedia
if (!function_exists('inisialisasi_tabel_notifikasi')) {
    function inisialisasi_tabel_notifikasi($conn) {
        static $initialized = false;
        if ($initialized || !$conn) return;
        $sql = "CREATE TABLE IF NOT EXISTS notifikasi_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            judul VARCHAR(150) NOT NULL,
            pesan TEXT NOT NULL,
            tipe ENUM('info', 'success', 'warning', 'danger', 'primary') DEFAULT 'info',
            menu VARCHAR(60) NOT NULL,
            aksi VARCHAR(50) NOT NULL,
            tautan VARCHAR(255) NULL,
            user_id INT NULL,
            user_nama VARCHAR(100) NULL,
            user_role VARCHAR(50) NULL,
            ip_address VARCHAR(45) NULL,
            is_read TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_read (is_read),
            INDEX idx_menu (menu),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        @mysqli_query($conn, $sql);
        $initialized = true;
    }
}

/**
 * Mencatat log aktivitas / transaksi ke database
 */
if (!function_exists('catat_log')) {
    function catat_log($conn, $judul, $pesan, $tipe = 'info', $menu = 'Umum', $aksi = 'TRANS', $tautan = null, $user_nama = null, $user_role = null) {
        if (!$conn) return false;
        try {
            inisialisasi_tabel_notifikasi($conn);

            // Ambil info user aktif
            if ($user_nama === null) {
                $user_nama = $_SESSION['nama_lengkap'] ?? ($_SESSION['user'] ?? 'Sistem');
            }
            if ($user_role === null) {
                $user_role = $_SESSION['role'] ?? 'admin';
            }

            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            if (isset($_SERVER['HTTP_X_FORWARDED_FOR']) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
            }

            $esc_judul = mysqli_real_escape_string($conn, trim($judul));
            $esc_pesan = mysqli_real_escape_string($conn, trim($pesan));
            $esc_tipe  = in_array($tipe, ['info', 'success', 'warning', 'danger', 'primary']) ? $tipe : 'info';
            $esc_menu  = mysqli_real_escape_string($conn, trim($menu));
            $esc_aksi  = mysqli_real_escape_string($conn, strtoupper(trim($aksi)));
            $esc_link  = $tautan !== null ? "'" . mysqli_real_escape_string($conn, trim($tautan)) . "'" : "NULL";
            $esc_user  = mysqli_real_escape_string($conn, trim($user_nama));
            $esc_role  = mysqli_real_escape_string($conn, trim($user_role));
            $esc_ip    = mysqli_real_escape_string($conn, trim($ip));

            $sql = "INSERT INTO notifikasi_log 
                    (judul, pesan, tipe, menu, aksi, tautan, user_nama, user_role, ip_address, is_read, created_at)
                    VALUES 
                    ('$esc_judul', '$esc_pesan', '$esc_tipe', '$esc_menu', '$esc_aksi', $esc_link, '$esc_user', '$esc_role', '$esc_ip', 0, NOW())";
            
            return mysqli_query($conn, $sql);
        } catch (Exception $e) {
            // Fail-safe: jangan gagalkan transaksi utama jika log gagal
            error_log("Error catat_log: " . $e->getMessage());
            return false;
        }
    }
}

/**
 * Menghitung total notifikasi yang belum dibaca
 */
if (!function_exists('hitung_notifikasi_belum_dibaca')) {
    function hitung_notifikasi_belum_dibaca($conn) {
        if (!$conn) return 0;
        inisialisasi_tabel_notifikasi($conn);
        $q = @mysqli_query($conn, "SELECT COUNT(*) as total FROM notifikasi_log WHERE is_read = 0");
        if ($q && $row = mysqli_fetch_assoc($q)) {
            return (int)$row['total'];
        }
        return 0;
    }
}

/**
 * Mengambil daftar notifikasi terbaru
 */
if (!function_exists('ambil_notifikasi_terbaru')) {
    function ambil_notifikasi_terbaru($conn, $limit = 10, $only_unread = false) {
        if (!$conn) return [];
        inisialisasi_tabel_notifikasi($conn);
        $limit = max(1, min(100, (int)$limit));
        $where = $only_unread ? "WHERE is_read = 0" : "";
        $q = @mysqli_query($conn, "SELECT * FROM notifikasi_log $where ORDER BY created_at DESC, id DESC LIMIT $limit");
        $results = [];
        if ($q) {
            while ($row = mysqli_fetch_assoc($q)) {
                $row['waktu_relatif'] = format_waktu_relatif($row['created_at']);
                $row['icon_info']     = get_notif_icon($row['tipe'], $row['menu'], $row['aksi']);
                $results[] = $row;
            }
        }
        return $results;
    }
}

/**
 * Menandai semua notifikasi sudah dibaca
 */
if (!function_exists('tandai_semua_notifikasi_dibaca')) {
    function tandai_semua_notifikasi_dibaca($conn) {
        if (!$conn) return false;
        inisialisasi_tabel_notifikasi($conn);
        return @mysqli_query($conn, "UPDATE notifikasi_log SET is_read = 1 WHERE is_read = 0");
    }
}

/**
 * Menandai notifikasi spesifik sudah dibaca
 */
if (!function_exists('tandai_notifikasi_dibaca')) {
    function tandai_notifikasi_dibaca($conn, $id) {
        if (!$conn) return false;
        $id = (int)$id;
        return @mysqli_query($conn, "UPDATE notifikasi_log SET is_read = 1 WHERE id = $id");
    }
}

/**
 * Menghapus notifikasi spesifik
 */
if (!function_exists('hapus_notifikasi')) {
    function hapus_notifikasi($conn, $id) {
        if (!$conn) return false;
        $id = (int)$id;
        return @mysqli_query($conn, "DELETE FROM notifikasi_log WHERE id = $id");
    }
}

/**
 * Membersihkan semua notifikasi
 */
if (!function_exists('bersihkan_seluruh_notifikasi')) {
    function bersihkan_seluruh_notifikasi($conn) {
        if (!$conn) return false;
        return @mysqli_query($conn, "TRUNCATE TABLE notifikasi_log");
    }
}

/**
 * Helper penentuan icon fontawesome & background berdasarkan menu dan aksi
 */
if (!function_exists('get_notif_icon')) {
    function get_notif_icon($tipe, $menu, $aksi) {
        $aksi = strtoupper($aksi);
        $menu_lower = strtolower($menu);

        $icon = 'fa-bell';
        $bg   = 'bg-primary text-primary';

        if (strpos($menu_lower, 'stok') !== false) {
            $icon = 'fa-boxes-stacked';
            $bg   = 'bg-primary text-primary';
        } elseif (strpos($menu_lower, 'mutasi') !== false || strpos($menu_lower, 'barang') !== false) {
            $icon = 'fa-right-left';
            $bg   = 'bg-info text-info';
        } elseif (strpos($menu_lower, 'persetujuan') !== false || strpos($menu_lower, 'acc') !== false) {
            $icon = 'fa-signature';
            $bg   = 'bg-success text-success';
        } elseif (strpos($menu_lower, 'permintaan') !== false) {
            $icon = 'fa-clipboard-list';
            $bg   = 'bg-warning text-warning';
        } elseif (strpos($menu_lower, 'rab') !== false) {
            $icon = 'fa-file-invoice-dollar';
            $bg   = 'bg-success text-success';
        } elseif (strpos($menu_lower, 'bast') !== false || strpos($menu_lower, 'serah terima') !== false) {
            $icon = 'fa-file-circle-check';
            $bg   = 'bg-primary text-primary';
        } elseif (strpos($menu_lower, 'pegawai') !== false) {
            $icon = 'fa-users';
            $bg   = 'bg-info text-info';
        } elseif (strpos($menu_lower, 'arsip') !== false) {
            $icon = 'fa-box-archive';
            $bg   = 'bg-secondary text-secondary';
        } elseif (strpos($menu_lower, 'user') !== false) {
            $icon = 'fa-user-shield';
            $bg   = 'bg-danger text-danger';
        } elseif (strpos($menu_lower, 'autentikasi') !== false || strpos($menu_lower, 'login') !== false) {
            $icon = 'fa-key';
            $bg   = 'bg-dark text-dark';
        }

        // Modifikasi icon sesuai aksi
        if ($aksi === 'HAPUS' || $tipe === 'danger') {
            $icon = 'fa-trash-can';
            $bg   = 'bg-danger text-danger';
        } elseif ($aksi === 'EDIT' || $aksi === 'UPDATE') {
            $icon = 'fa-pen-to-square';
            $bg   = 'bg-info text-info';
        } elseif ($aksi === 'TAMBAH' || $aksi === 'SIMPAN' || $aksi === 'INSERT') {
            $icon = 'fa-plus-circle';
            $bg   = 'bg-success text-success';
        } elseif ($aksi === 'IMPORT') {
            $icon = 'fa-file-excel';
            $bg   = 'bg-success text-success';
        } elseif ($aksi === 'RESTOK') {
            $icon = 'fa-arrow-trend-up';
            $bg   = 'bg-primary text-primary';
        } elseif ($aksi === 'ACC' || $aksi === 'SETUJU') {
            $icon = 'fa-circle-check';
            $bg   = 'bg-success text-success';
        } elseif ($aksi === 'TOLAK') {
            $icon = 'fa-circle-xmark';
            $bg   = 'bg-danger text-danger';
        }

        return ['icon' => $icon, 'bg' => $bg];
    }
}

/**
 * Format timestamp menjadi teks waktu relatif Indonesia
 */
if (!function_exists('format_waktu_relatif')) {
    function format_waktu_relatif($timestamp_str) {
        $timestamp = strtotime($timestamp_str);
        if (!$timestamp) return '-';

        $diff = time() - $timestamp;
        if ($diff < 5) {
            return 'Baru saja';
        } elseif ($diff < 60) {
            return $diff . ' detik lalu';
        } elseif ($diff < 3600) {
            $menit = floor($diff / 60);
            return $menit . ' menit lalu';
        } elseif ($diff < 86400) {
            $jam = floor($diff / 3600);
            return $jam . ' jam lalu';
        } elseif ($diff < 172800) {
            return 'Kemarin, ' . date('H:i', $timestamp);
        } elseif ($diff < 604800) {
            $hari = floor($diff / 86400);
            return $hari . ' hari lalu, ' . date('H:i', $timestamp);
        } else {
            return date('d/m/Y H:i', $timestamp);
        }
    }
}
