<?php
/**
 * AJAX Endpoint untuk Manajemen Notifikasi & Log Transaksi SI-RT
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=UTF-8');

if (!isset($_SESSION['login'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/db.php';

$action = $_REQUEST['action'] ?? '';

switch ($action) {
    case 'mark_all_read':
        $res = tandai_semua_notifikasi_dibaca($conn);
        echo json_encode([
            'status' => $res ? 'success' : 'error',
            'unread' => hitung_notifikasi_belum_dibaca($conn),
            'message' => 'Semua notifikasi telah ditandai sudah dibaca.'
        ]);
        break;

    case 'mark_read':
        $id = (int)($_REQUEST['id'] ?? 0);
        $res = tandai_notifikasi_dibaca($conn, $id);
        echo json_encode([
            'status' => $res ? 'success' : 'error',
            'unread' => hitung_notifikasi_belum_dibaca($conn)
        ]);
        break;

    case 'delete':
        $id = (int)($_REQUEST['id'] ?? 0);
        $res = hapus_notifikasi($conn, $id);
        echo json_encode([
            'status' => $res ? 'success' : 'error',
            'unread' => hitung_notifikasi_belum_dibaca($conn),
            'message' => 'Log aktivitas berhasil dihapus.'
        ]);
        break;

    case 'clear_all':
        // Hanya admin yang bisa membersihkan seluruh log
        if (($_SESSION['role'] ?? '') !== 'admin') {
            echo json_encode(['status' => 'error', 'message' => 'Hanya Administrator yang memiliki akses untuk menghapus riwayat log!']);
            exit;
        }
        $res = bersihkan_seluruh_notifikasi($conn);
        echo json_encode([
            'status' => $res ? 'success' : 'error',
            'unread' => 0,
            'message' => 'Seluruh riwayat log aktivitas transaksi berhasil dibersihkan.'
        ]);
        break;

    case 'get_latest':
        $limit = max(1, min(50, (int)($_GET['limit'] ?? 10)));
        $unread = hitung_notifikasi_belum_dibaca($conn);
        $list = ambil_notifikasi_terbaru($conn, $limit);
        echo json_encode([
            'status' => 'success',
            'unread' => $unread,
            'data'   => $list
        ]);
        break;

    case 'get_all':
        $search   = trim($_GET['search'] ?? '');
        $menu     = trim($_GET['menu'] ?? '');
        $tipe     = trim($_GET['tipe'] ?? '');
        $date     = trim($_GET['date'] ?? '');
        $limit    = max(1, min(200, (int)($_GET['limit'] ?? 100)));

        $where = [];
        if (!empty($search)) {
            $esc_s = mysqli_real_escape_string($conn, $search);
            $where[] = "(judul LIKE '%$esc_s%' OR pesan LIKE '%$esc_s%' OR user_nama LIKE '%$esc_s%')";
        }
        if (!empty($menu) && $menu !== 'semua') {
            $esc_m = mysqli_real_escape_string($conn, $menu);
            $where[] = "menu = '$esc_m'";
        }
        if (!empty($tipe) && $tipe !== 'semua') {
            $esc_t = mysqli_real_escape_string($conn, $tipe);
            $where[] = "tipe = '$esc_t'";
        }
        if (!empty($date)) {
            $esc_d = mysqli_real_escape_string($conn, $date);
            $where[] = "DATE(created_at) = '$esc_d'";
        }

        $where_str = count($where) > 0 ? "WHERE " . implode(" AND ", $where) : "";
        $q = mysqli_query($conn, "SELECT * FROM notifikasi_log $where_str ORDER BY created_at DESC, id DESC LIMIT $limit");

        $items = [];
        if ($q) {
            while ($row = mysqli_fetch_assoc($q)) {
                $row['waktu_relatif'] = format_waktu_relatif($row['created_at']);
                $row['icon_info']     = get_notif_icon($row['tipe'], $row['menu'], $row['aksi']);
                $row['tanggal_format'] = date('d M Y, H:i:s', strtotime($row['created_at']));
                $items[] = $row;
            }
        }

        echo json_encode([
            'status' => 'success',
            'total'  => count($items),
            'unread' => hitung_notifikasi_belum_dibaca($conn),
            'data'   => $items
        ]);
        break;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Aksi tidak valid']);
        break;
}
