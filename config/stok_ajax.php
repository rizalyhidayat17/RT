<?php
/**
 * AJAX Endpoint untuk Master Stok Barang (Inline Edit Kolom Langsung & Batch Update)
 * Mendukung pengeditan mulai dari Kode Barang, Nama, Kategori, Stok, hingga Harga langsung di tabel
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!headers_sent()) {
    header('Content-Type: application/json; charset=UTF-8');
}

if (!isset($_SESSION['login'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized / Sesi login telah berakhir.']);
    exit;
}

require_once __DIR__ . '/db.php';

// Helper parsing harga/nominal rupiah yang fleksibel dan akurat
if (!function_exists('parse_nominal_rupiah')) {
    function parse_nominal_rupiah($val) {
        if (is_numeric($val)) {
            return (float)$val;
        }
        $val = trim((string)$val);
        $val = preg_replace('/[^\d.,]/', '', $val);
        if ($val === '') return 0.0;
        
        // Jika ada koma, biasanya koma adalah pemisah desimal di Indonesia (cth: 2.500.000,50)
        if (strpos($val, ',') !== false) {
            $val = str_replace('.', '', $val); // buang titik ribuan
            $val = str_replace(',', '.', $val); // koma jadi titik desimal
            return (float)$val;
        }
        
        // Jika terdapat lebih dari satu titik, titik pasti pemisah ribuan (cth: 1.250.000)
        if (substr_count($val, '.') > 1) {
            return (float)str_replace('.', '', $val);
        }
        
        // Jika hanya 1 titik dan diikuti tepat 3 angka (cth: 25.000), maka itu ribuan
        if (preg_match('/\.\d{3}$/', $val)) {
            return (float)str_replace('.', '', $val);
        }
        
        return (float)$val;
    }
}

// Mendukung payload format application/json atau application/x-www-form-urlencoded
$raw_input = file_get_contents('php://input');
$json_input = json_decode($raw_input, true);
$data_input = is_array($json_input) ? $json_input : $_POST;

$action = $data_input['action'] ?? ($_GET['action'] ?? '');

switch ($action) {
    case 'save_inline_single':
        $id       = (int)($data_input['id'] ?? 0);
        $kode     = trim($data_input['kode_barang'] ?? '');
        $nama     = trim($data_input['nama_barang'] ?? '');
        $spek     = trim($data_input['spesifikasi'] ?? '');
        $kategori = trim($data_input['kategori'] ?? '');
        $stok     = (int)($data_input['jumlah_stok'] ?? 0);
        $satuan   = trim($data_input['satuan'] ?? 'pcs');
        $harga    = parse_nominal_rupiah($data_input['harga_satuan'] ?? 0);

        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ID barang tidak valid.']);
            exit;
        }
        if (empty($kode)) {
            echo json_encode(['status' => 'error', 'message' => 'Kode barang tidak boleh kosong.']);
            exit;
        }
        if (empty($nama)) {
            echo json_encode(['status' => 'error', 'message' => 'Nama barang / detail perangkat tidak boleh kosong.']);
            exit;
        }

        // Ambil data lama
        $q_old = mysqli_query($conn, "SELECT kode_barang, nama_barang FROM stok_barang WHERE id = '$id'");
        $d_old = mysqli_fetch_assoc($q_old);
        if (!$d_old) {
            echo json_encode(['status' => 'error', 'message' => 'Data barang tidak ditemukan di database.']);
            exit;
        }
        $old_kode = $d_old['kode_barang'];

        // Cek apakah kode barang diubah dan sudah dipakai barang lain
        $esc_kode = mysqli_real_escape_string($conn, $kode);
        $q_cek = mysqli_query($conn, "SELECT id FROM stok_barang WHERE kode_barang = '$esc_kode' AND id != '$id'");
        if (mysqli_num_rows($q_cek) > 0) {
            echo json_encode(['status' => 'error', 'message' => "Kode barang '$kode' sudah digunakan oleh barang lain."]);
            exit;
        }

        $esc_nama = mysqli_real_escape_string($conn, $nama);
        $esc_spek = mysqli_real_escape_string($conn, $spek);
        $esc_kat  = mysqli_real_escape_string($conn, $kategori);
        $esc_sat  = mysqli_real_escape_string($conn, $satuan);

        try {
            mysqli_begin_transaction($conn);

            $sql_upd = "UPDATE stok_barang SET 
                kode_barang = '$esc_kode',
                nama_barang = '$esc_nama',
                spesifikasi = '$esc_spek',
                kategori = '$esc_kat',
                jumlah_stok = '$stok',
                satuan = '$esc_sat',
                harga_satuan = '$harga'
                WHERE id = '$id'";
            mysqli_query($conn, $sql_upd);

            // Jika kode barang berubah, sinkronkan ke tabel-tabel terkait yang tidak ada FK cascade
            if ($old_kode !== $kode) {
                $esc_old = mysqli_real_escape_string($conn, $old_kode);
                @mysqli_query($conn, "UPDATE permintaan_barang SET kode_barang = '$esc_kode' WHERE kode_barang = '$esc_old'");
                @mysqli_query($conn, "UPDATE serah_terima_internal_detail SET kode_barang = '$esc_kode' WHERE kode_barang = '$esc_old'");
                @mysqli_query($conn, "UPDATE rab_detail SET kode_barang = '$esc_kode' WHERE kode_barang = '$esc_old'");
            }

            mysqli_commit($conn);

            if (function_exists('catat_log')) {
                catat_log($conn, 'Barang Diperbarui (Kolom)', "Barang '$nama' (Kode: $kode, Kategori: $kategori, Stok: $stok $satuan, Harga: Rp " . number_format($harga, 0, ',', '.') . ") berhasil diperbarui langsung dari kolom tabel.", 'info', 'Master Stok', 'EDIT', 'index.php?page=stok');
            }

            echo json_encode([
                'status'  => 'success',
                'message' => "Barang '$nama' berhasil diperbarui langsung dari kolom!",
                'data'    => [
                    'id'              => $id,
                    'kode_barang'     => $kode,
                    'nama_barang'     => $nama,
                    'spesifikasi'     => $spek,
                    'kategori'        => $kategori,
                    'jumlah_stok'     => $stok,
                    'satuan'          => $satuan,
                    'harga_satuan'    => $harga,
                    'harga_formatted' => 'Rp ' . number_format($harga, 0, ',', '.')
                ]
            ]);
        } catch (Exception $e) {
            mysqli_rollback($conn);
            echo json_encode(['status' => 'error', 'message' => 'Gagal memperbarui data: ' . $e->getMessage()]);
        }
        break;

    case 'save_inline_batch':
        $items = $data_input['items'] ?? [];
        if (!is_array($items) || count($items) === 0) {
            echo json_encode(['status' => 'error', 'message' => 'Tidak ada data barang yang dikirim untuk disimpan.']);
            exit;
        }

        $berhasil = 0;
        $gagal = 0;
        $errors = [];
        $updated_items = [];

        mysqli_begin_transaction($conn);
        try {
            foreach ($items as $item) {
                $id       = (int)($item['id'] ?? 0);
                $kode     = trim($item['kode_barang'] ?? '');
                $nama     = trim($item['nama_barang'] ?? '');
                $spek     = trim($item['spesifikasi'] ?? '');
                $kategori = trim($item['kategori'] ?? '');
                $stok     = (int)($item['jumlah_stok'] ?? 0);
                $satuan   = trim($item['satuan'] ?? 'pcs');
                
                $harga    = parse_nominal_rupiah($item['harga_satuan'] ?? 0);

                if ($id <= 0 || empty($kode) || empty($nama)) {
                    $gagal++;
                    continue;
                }

                $q_old = mysqli_query($conn, "SELECT kode_barang FROM stok_barang WHERE id = '$id'");
                $d_old = mysqli_fetch_assoc($q_old);
                if (!$d_old) {
                    $gagal++;
                    continue;
                }
                $old_kode = $d_old['kode_barang'];

                $esc_kode = mysqli_real_escape_string($conn, $kode);
                $q_cek = mysqli_query($conn, "SELECT id FROM stok_barang WHERE kode_barang = '$esc_kode' AND id != '$id'");
                if (mysqli_num_rows($q_cek) > 0) {
                    $gagal++;
                    $errors[] = "Kode '$kode' sudah dipakai barang lain.";
                    continue;
                }

                $esc_nama = mysqli_real_escape_string($conn, $nama);
                $esc_spek = mysqli_real_escape_string($conn, $spek);
                $esc_kat  = mysqli_real_escape_string($conn, $kategori);
                $esc_sat  = mysqli_real_escape_string($conn, $satuan);

                $sql_upd = "UPDATE stok_barang SET 
                    kode_barang = '$esc_kode',
                    nama_barang = '$esc_nama',
                    spesifikasi = '$esc_spek',
                    kategori = '$esc_kat',
                    jumlah_stok = '$stok',
                    satuan = '$esc_sat',
                    harga_satuan = '$harga'
                    WHERE id = '$id'";
                mysqli_query($conn, $sql_upd);

                if ($old_kode !== $kode) {
                    $esc_old = mysqli_real_escape_string($conn, $old_kode);
                    @mysqli_query($conn, "UPDATE permintaan_barang SET kode_barang = '$esc_kode' WHERE kode_barang = '$esc_old'");
                    @mysqli_query($conn, "UPDATE serah_terima_internal_detail SET kode_barang = '$esc_kode' WHERE kode_barang = '$esc_old'");
                    @mysqli_query($conn, "UPDATE rab_detail SET kode_barang = '$esc_kode' WHERE kode_barang = '$esc_old'");
                }

                $updated_items[] = [
                    'id'              => $id,
                    'kode_barang'     => $kode,
                    'nama_barang'     => $nama,
                    'spesifikasi'     => $spek,
                    'kategori'        => $kategori,
                    'jumlah_stok'     => $stok,
                    'satuan'          => $satuan,
                    'harga_satuan'    => $harga,
                    'harga_formatted' => 'Rp ' . number_format($harga, 0, ',', '.')
                ];
                $berhasil++;
            }

            mysqli_commit($conn);

            if ($berhasil > 0 && function_exists('catat_log')) {
                catat_log($conn, 'Edit Massal Barang (Kolom)', "Sebanyak $berhasil barang berhasil diperbarui sekaligus langsung dari kolom tabel.", 'info', 'Master Stok', 'EDIT', 'index.php?page=stok');
            }

            echo json_encode([
                'status'        => $berhasil > 0 ? 'success' : 'error',
                'message'       => "Berhasil memperbarui $berhasil barang secara langsung di kolom!" . ($gagal > 0 ? " ($gagal gagal: " . implode(', ', $errors) . ")" : ""),
                'berhasil'      => $berhasil,
                'gagal'         => $gagal,
                'errors'        => $errors,
                'updated_items' => $updated_items
            ]);
        } catch (Exception $e) {
            mysqli_rollback($conn);
            echo json_encode(['status' => 'error', 'message' => 'Gagal memperbarui data: ' . $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Aksi tidak dikenal.']);
        break;
}
