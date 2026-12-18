<?php
$pesan = "";

// Load Helper Fonnte WhatsApp API
if (file_exists('config/fonnte.php')) {
    include_once 'config/fonnte.php';
} elseif (file_exists('../config/fonnte.php')) {
    include_once '../config/fonnte.php';
}

// ==========================================
// 1. LOGIKA EVALUASI & PERSETUJUAN PER ITEM (ACC DENGAN JUMLAH DIEVALUASI)
// ==========================================
if (isset($_POST['setujui_evaluasi']) || isset($_POST['setujui'])) {
    $id_permintaan = mysqli_real_escape_string($conn, $_POST['id_permintaan']);
    $kode_barang   = mysqli_real_escape_string($conn, $_POST['kode_barang']);
    $pemohon       = mysqli_real_escape_string($conn, $_POST['nama_pemohon']);
    $tanggal_acc   = date('Y-m-d');

    // Cek data barang dan stok gudang saat ini
    $cek_stok  = mysqli_query($conn, "SELECT jumlah_stok, nama_barang, satuan FROM stok_barang WHERE kode_barang = '$kode_barang'");
    $data_stok = mysqli_fetch_assoc($cek_stok);

    $q_awal         = mysqli_query($conn, "SELECT jumlah, kode_pengajuan, unit_kerja, no_hp FROM permintaan_barang WHERE id = '$id_permintaan'");
    $r_awal         = mysqli_fetch_assoc($q_awal);
    $qty_awal       = $r_awal ? (int)$r_awal['jumlah'] : (int)($_POST['qty_awal'] ?? 0);
    $kode_pengajuan = $r_awal['kode_pengajuan'] ?? '';
    $unit_kerja     = $r_awal['unit_kerja'] ?? '';
    $no_hp          = $r_awal['no_hp'] ?? '';

    // Cari no_hp jika di data permintaan kosong (fallback ke master pegawai)
    if (empty($no_hp)) {
        $q_hp = mysqli_query($conn, "SELECT no_hp, jabatan FROM pegawai WHERE nama_pegawai = '$pemohon' LIMIT 1");
        if ($r_hp = mysqli_fetch_assoc($q_hp)) {
            $no_hp = $r_hp['no_hp'];
            if (empty($unit_kerja)) $unit_kerja = $r_hp['jabatan'];
        }
    }

    // Kuantitas yang disetujui hasil evaluasi operator
    $qty_eval = isset($_POST['qty_evaluasi']) ? (int)$_POST['qty_evaluasi'] : (int)($_POST['jumlah'] ?? $qty_awal);
    $satuan   = $data_stok['satuan'] ?? 'Unit';
    $nama_brg = $data_stok['nama_barang'] ?? $kode_barang;

    if ($qty_eval <= 0) {
        $pesan = "<div class='alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3'>
                    <i class='fa-solid fa-triangle-exclamation me-2'></i> Kuantitas yang di-ACC minimal 1 $satuan. Jika ingin membatalkan/tidak memberikan barang ini, silakan klik tombol <b>Tolak</b>.
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                  </div>";
    } elseif ($qty_eval > $data_stok['jumlah_stok']) {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>
                    <i class='fa-solid fa-triangle-exclamation me-2'></i> <strong>Gagal Disetujui!</strong> Kuantitas yang di-ACC ($qty_eval $satuan) melebihi sisa stok gudang saat ini ({$data_stok['jumlah_stok']} $satuan).
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                  </div>";
    } else {
        mysqli_begin_transaction($conn);
        try {
            // A. Update status dan kuantitas hasil evaluasi pada tabel permintaan_barang
            mysqli_query($conn, "UPDATE permintaan_barang SET jumlah = '$qty_eval', status = 'disetujui' WHERE id = '$id_permintaan'");
            
            // B. Potong stok di master stok_barang sesuai kuantitas evaluasi
            mysqli_query($conn, "UPDATE stok_barang SET jumlah_stok = jumlah_stok - $qty_eval WHERE kode_barang = '$kode_barang'");
            
            // C. Catat di Log Transaksi (Barang Keluar)
            $ket_eval = ($qty_eval != $qty_awal) ? " (Evaluasi: disetujui $qty_eval dari $qty_awal $satuan diajukan)" : "";
            $ket_log  = "Diberikan kepada $pemohon (ACC Permintaan$ket_eval)";
            mysqli_query($conn, "INSERT INTO transaksi_barang (tanggal, kode_barang, jenis_transaksi, jumlah, keterangan) 
                                 VALUES ('$tanggal_acc', '$kode_barang', 'keluar', '$qty_eval', '$ket_log')");

            mysqli_commit($conn);

            if (function_exists('catat_log')) {
                catat_log($conn, 'Permintaan Barang Disetujui (ACC)', "Menyetujui '$nama_brg' ($qty_eval $satuan) untuk $pemohon. Stok gudang otomatis terpotong.", 'success', 'Persetujuan', 'ACC', 'index.php?page=persetujuan');
            }

            // D. KIRIM NOTIFIKASI OTOMATIS VIA WHATSAPP (FONNTE)
            $wa_info_html = "";
            if (!empty($no_hp) && function_exists('kirim_wa_fonnte')) {
                $eval_note = ($qty_eval != $qty_awal) ? " _(disesuaikan dari $qty_awal $satuan diajukan)_" : "";
                $pesan_wa = "🔔 *NOTIFIKASI PERMINTAAN BARANG DI-ACC*\n"
                          . "*Bagian Umum & Rumah Tangga Universitas Jember*\n\n"
                          . "Halo Bapak/Ibu *" . $pemohon . "*,\n"
                          . "Item pengajuan barang Anda telah *DISETUJUI (ACC)* oleh Administrator:\n\n"
                          . "📋 *Rincian Pengajuan:*\n"
                          . "• No. Pengajuan : *" . ($kode_pengajuan ?: '-') . "*\n"
                          . "• Unit Kerja    : *" . ($unit_kerja ?: '-') . "*\n"
                          . "• Tanggal ACC   : *" . date('d F Y', strtotime($tanggal_acc)) . "*\n\n"
                          . "📦 *Barang yang Disetujui:*\n"
                          . "• *" . $nama_brg . "* : *" . $qty_eval . " " . $satuan . "*" . $eval_note . "\n\n"
                          . "ℹ️ *Catatan Pengambilan:*\n"
                          . "Barang yang telah disetujui dapat dikoordinasikan atau diambil di Bagian Rumah Tangga (Gedung Rektorat).\n\n"
                          . "Terima kasih.\n"
                          . "_Pesan otomatis oleh SI-RT Universitas Jember_";

                $res_wa = kirim_wa_fonnte($no_hp, $pesan_wa);
                if ($res_wa['status']) {
                    $wa_info_html = "<div class='mt-2 pt-2 border-top text-success small'><i class='fa-brands fa-whatsapp fs-6 me-1'></i> <b>WhatsApp Otomatis Terkirim!</b> Notifikasi persetujuan telah terkirim ke nomor <b>" . htmlspecialchars($no_hp) . "</b> (" . htmlspecialchars($pemohon) . ").</div>";
                } else {
                    $wa_info_html = "<div class='mt-2 pt-2 border-top text-warning small'><i class='fa-brands fa-whatsapp fs-6 me-1'></i> <b>Catatan WA:</b> Gagal mengirim ke " . htmlspecialchars($no_hp) . " (" . htmlspecialchars($res_wa['message']) . ").</div>";
                }
            } else {
                $wa_info_html = "<div class='mt-2 pt-2 border-top text-muted small'><i class='fa-brands fa-whatsapp fs-6 me-1 text-secondary'></i> <b>Info WA:</b> Nomor WhatsApp pemohon (" . htmlspecialchars($pemohon) . ") belum terdaftar, pesan otomatis tidak dapat dikirim.</div>";
            }

            $info_eval = ($qty_eval != $qty_awal) 
                ? "disesuaikan dari $qty_awal menjadi <b>$qty_eval $satuan</b>" 
                : "sebanyak <b>$qty_eval $satuan</b>";

            $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3'>
                        <i class='fa-solid fa-circle-check me-2'></i> Berhasil menyetujui barang <b>$nama_brg</b> untuk $pemohon $info_eval. Stok telah dipotong otomatis!
                        $wa_info_html
                        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                      </div>";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Terjadi kesalahan: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        }
    }
}

// ==========================================
// 2. LOGIKA PENOLAKAN PER ITEM (REJECT ITEM)
// ==========================================
if (isset($_POST['tolak'])) {
    $id_permintaan = mysqli_real_escape_string($conn, $_POST['id_permintaan']);
    
    if(mysqli_query($conn, "UPDATE permintaan_barang SET status = 'ditolak' WHERE id = '$id_permintaan'")){
        if (function_exists('catat_log')) {
            $q_rej = mysqli_query($conn, "SELECT nama_pemohon, kode_barang, jumlah FROM permintaan_barang WHERE id = '$id_permintaan'");
            $d_rej = mysqli_fetch_assoc($q_rej);
            $p_rej = $d_rej['nama_pemohon'] ?? 'Pemohon';
            $kb_rej = $d_rej['kode_barang'] ?? '-';
            catat_log($conn, 'Permintaan Barang Ditolak', "Item permintaan ($kb_rej) untuk $p_rej telah ditolak.", 'warning', 'Persetujuan', 'TOLAK', 'index.php?page=persetujuan');
        }
        $pesan = "<div class='alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3'>
                    <i class='fa-solid fa-triangle-exclamation me-2'></i> Item pengajuan permintaan telah <b>Ditolak</b>.
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                  </div>";
    }
}

// ==========================================
// 3. LOGIKA PERSETUJUAN SEKALIGUS (BATCH APPROVE)
// ==========================================
if (isset($_POST['setujui_semua'])) {
    $kode_batch  = mysqli_real_escape_string($conn, $_POST['kode_batch']);
    $pemohon     = mysqli_real_escape_string($conn, $_POST['nama_pemohon']);
    $tanggal_acc = date('Y-m-d');

    if (!empty($kode_batch) && strpos($kode_batch, 'ID_') !== 0) {
        $q_pending = mysqli_query($conn, "SELECT p.*, s.nama_barang, s.jumlah_stok, s.satuan 
                                          FROM permintaan_barang p 
                                          LEFT JOIN stok_barang s ON p.kode_barang = s.kode_barang 
                                          WHERE p.kode_pengajuan = '$kode_batch' AND p.status = 'pending'");
    } else {
        $id_clean = (int)str_replace('ID_', '', $kode_batch);
        $q_pending = mysqli_query($conn, "SELECT p.*, s.nama_barang, s.jumlah_stok, s.satuan 
                                          FROM permintaan_barang p 
                                          LEFT JOIN stok_barang s ON p.kode_barang = s.kode_barang 
                                          WHERE p.id = '$id_clean' AND p.status = 'pending'");
    }

    $sukses_count    = 0;
    $gagal_items     = [];
    $items_disetujui = [];
    $unit_kerja      = "";
    $no_hp           = "";

    mysqli_begin_transaction($conn);
    try {
        while ($item = mysqli_fetch_assoc($q_pending)) {
            $id_it = $item['id'];
            $kb    = $item['kode_barang'];
            $qt    = (int)$item['jumlah'];
            $stok  = (int)$item['jumlah_stok'];
            $nbrg  = $item['nama_barang'] ?? $kb;
            $sat   = $item['satuan'] ?? 'pcs';

            if (empty($unit_kerja) && !empty($item['unit_kerja'])) {
                $unit_kerja = $item['unit_kerja'];
            }
            if (empty($no_hp) && !empty($item['no_hp'])) {
                $no_hp = $item['no_hp'];
            }

            if ($stok >= $qt) {
                mysqli_query($conn, "UPDATE permintaan_barang SET status = 'disetujui' WHERE id = '$id_it'");
                mysqli_query($conn, "UPDATE stok_barang SET jumlah_stok = jumlah_stok - $qt WHERE kode_barang = '$kb'");
                $ket_log = "Diberikan kepada $pemohon (ACC Permintaan)";
                mysqli_query($conn, "INSERT INTO transaksi_barang (tanggal, kode_barang, jenis_transaksi, jumlah, keterangan) 
                                     VALUES ('$tanggal_acc', '$kb', 'keluar', '$qt', '$ket_log')");
                $sukses_count++;
                $items_disetujui[] = [
                    'nama'   => $nbrg,
                    'qty'    => $qt,
                    'satuan' => $sat
                ];
            } else {
                $gagal_items[] = "$nbrg (Sisa: $stok, Diminta: $qt)";
            }
        }

        if ($sukses_count > 0) {
            mysqli_commit($conn);

            if (function_exists('catat_log')) {
                catat_log($conn, 'Persetujuan Sekaligus (Batch ACC)', "Menyetujui sekaligus $sukses_count item barang untuk $pemohon (Kode: $kode_batch). Stok gudang terpotong.", 'success', 'Persetujuan', 'ACC', 'index.php?page=persetujuan');
            }

            // Cari no_hp jika di data permintaan kosong (fallback ke master pegawai)
            if (empty($no_hp)) {
                $q_hp = mysqli_query($conn, "SELECT no_hp, jabatan FROM pegawai WHERE nama_pegawai = '$pemohon' LIMIT 1");
                if ($r_hp = mysqli_fetch_assoc($q_hp)) {
                    $no_hp = $r_hp['no_hp'];
                    if (empty($unit_kerja)) $unit_kerja = $r_hp['jabatan'];
                }
            }

            // KIRIM NOTIFIKASI OTOMATIS VIA WHATSAPP (FONNTE)
            $wa_info_html = "";
            if (!empty($no_hp) && !empty($items_disetujui) && function_exists('kirim_wa_fonnte')) {
                $daftar_barang_teks = "";
                $nomor_urut = 1;
                foreach ($items_disetujui as $it) {
                    $daftar_barang_teks .= $nomor_urut . ". *" . $it['nama'] . "* : " . $it['qty'] . " " . $it['satuan'] . "\n";
                    $nomor_urut++;
                }

                $pesan_wa = "🔔 *NOTIFIKASI PERMINTAAN BARANG DI-ACC (SEKALIGUS)*\n"
                          . "*Bagian Umum & Rumah Tangga Universitas Jember*\n\n"
                          . "Halo Bapak/Ibu *" . $pemohon . "*,\n"
                          . "Pengajuan permintaan barang Anda telah *DISETUJUI (ACC)* oleh Administrator:\n\n"
                          . "📋 *Rincian Pengajuan:*\n"
                          . "• No. Pengajuan : *" . ($kode_batch ?: '-') . "*\n"
                          . "• Unit Kerja    : *" . ($unit_kerja ?: '-') . "*\n"
                          . "• Tanggal ACC   : *" . date('d F Y', strtotime($tanggal_acc)) . "*\n\n"
                          . "📦 *Daftar Barang yang Disetujui:*\n"
                          . $daftar_barang_teks . "\n"
                          . "ℹ️ *Catatan Pengambilan:*\n"
                          . "Barang yang telah disetujui dapat dikoordinasikan atau diambil di Bagian Rumah Tangga (Gedung Rektorat).\n\n"
                          . "Terima kasih.\n"
                          . "_Pesan otomatis oleh SI-RT Universitas Jember_";

                $res_wa = kirim_wa_fonnte($no_hp, $pesan_wa);
                if ($res_wa['status']) {
                    $wa_info_html = "<div class='mt-2 pt-2 border-top text-success small'><i class='fa-brands fa-whatsapp fs-6 me-1'></i> <b>WhatsApp Otomatis Terkirim!</b> Notifikasi persetujuan telah terkirim ke nomor <b>" . htmlspecialchars($no_hp) . "</b> (" . htmlspecialchars($pemohon) . ").</div>";
                } else {
                    $wa_info_html = "<div class='mt-2 pt-2 border-top text-warning small'><i class='fa-brands fa-whatsapp fs-6 me-1'></i> <b>Catatan WA:</b> Gagal mengirim ke " . htmlspecialchars($no_hp) . " (" . htmlspecialchars($res_wa['message']) . ").</div>";
                }
            } elseif (empty($no_hp)) {
                $wa_info_html = "<div class='mt-2 pt-2 border-top text-muted small'><i class='fa-brands fa-whatsapp fs-6 me-1 text-secondary'></i> <b>Info WA:</b> Nomor WhatsApp pemohon (" . htmlspecialchars($pemohon) . ") belum terdaftar, pesan otomatis tidak dapat dikirim.</div>";
            }

            $msg = "Berhasil menyetujui (ACC) <b>$sukses_count item barang</b> untuk $pemohon. Stok telah dipotong otomatis!";
            if (!empty($gagal_items)) {
                $msg .= "<br><small class='text-danger'>Catatan: " . count($gagal_items) . " item tidak dapat disetujui karena stok kurang: " . implode(', ', $gagal_items) . "</small>";
            }
            $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3'>
                        <i class='fa-solid fa-circle-check me-2'></i> $msg
                        $wa_info_html
                        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                      </div>";
        } else {
            mysqli_rollback($conn);
            $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>
                        <i class='fa-solid fa-triangle-exclamation me-2'></i> Tidak ada item yang dapat disetujui karena stok gudang tidak mencukupi: " . implode(', ', $gagal_items) . "
                        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                      </div>";
        }
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Terjadi kesalahan: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}

// ==========================================
// 4. LOGIKA PENOLAKAN SEKALIGUS (BATCH REJECT)
// ==========================================
if (isset($_POST['tolak_semua'])) {
    $kode_batch = mysqli_real_escape_string($conn, $_POST['kode_batch']);
    if (!empty($kode_batch) && strpos($kode_batch, 'ID_') !== 0) {
        mysqli_query($conn, "UPDATE permintaan_barang SET status = 'ditolak' WHERE kode_pengajuan = '$kode_batch' AND status = 'pending'");
    } else {
        $id_clean = (int)str_replace('ID_', '', $kode_batch);
        mysqli_query($conn, "UPDATE permintaan_barang SET status = 'ditolak' WHERE id = '$id_clean' AND status = 'pending'");
    }
    if (function_exists('catat_log')) {
        catat_log($conn, 'Persetujuan Sekaligus Ditolak', "Seluruh sisa item pengajuan ($kode_batch) telah ditolak.", 'warning', 'Persetujuan', 'TOLAK', 'index.php?page=persetujuan');
    }
    $pesan = "<div class='alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3'>
                <i class='fa-solid fa-triangle-exclamation me-2'></i> Seluruh sisa item pengajuan telah <b>Ditolak</b>.
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
              </div>";
}

// ==========================================
// 5. FILTER PENCARIAN & STATUS (TANGGAL, BULAN, TAHUN, NAMA, STATUS ACC / DITOLAK)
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
$f_status  = isset($_GET['status']) ? trim(mysqli_real_escape_string($conn, $_GET['status'])) : '';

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
if ($f_status === 'pending') {
    $where[] = "p.status = 'pending'";
} elseif ($f_status === 'disetujui') {
    $where[] = "p.status = 'disetujui'";
} elseif ($f_status === 'ditolak') {
    $where[] = "p.status = 'ditolak'";
}
$where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$query = "SELECT p.*, s.nama_barang, s.satuan, s.jumlah_stok, s.kategori 
          FROM permintaan_barang p 
          LEFT JOIN stok_barang s ON p.kode_barang = s.kode_barang 
          $where_sql
          ORDER BY CASE WHEN p.status = 'pending' THEN 1 ELSE 2 END, p.id DESC";
$tampil = mysqli_query($conn, $query);

// ==========================================
// 6. GROUPING PENGAJUAN (1 NAMA 1 BARIS UNTUK BANYAK ITEM)
// ==========================================
$groups_acc = [];
$total_item_count = 0;
if ($tampil) {
    while ($row = mysqli_fetch_array($tampil)) {
        $total_item_count++;
        $grp_key = !empty($row['kode_pengajuan']) ? $row['kode_pengajuan'] : ('ID_' . $row['id']);
        
        if (!isset($groups_acc[$grp_key])) {
            $groups_acc[$grp_key] = [
                'key'            => $grp_key,
                'kode_pengajuan' => $row['kode_pengajuan'] ?? '',
                'tanggal'        => $row['tanggal'],
                'nama_pemohon'   => $row['nama_pemohon'],
                'unit_kerja'     => $row['unit_kerja'],
                'keterangan'     => $row['keterangan'],
                'items'          => [],
                'total_qty'      => 0,
                'status_counts'  => [
                    'pending'   => 0,
                    'disetujui' => 0,
                    'ditolak'   => 0
                ]
            ];
        }

        $groups_acc[$grp_key]['items'][] = $row;
        $groups_acc[$grp_key]['total_qty'] += (int)$row['jumlah'];
        $st = strtolower($row['status'] ?? 'pending');
        if (isset($groups_acc[$grp_key]['status_counts'][$st])) {
            $groups_acc[$grp_key]['status_counts'][$st]++;
        } else {
            $groups_acc[$grp_key]['status_counts']['pending']++;
        }
    }
}
$is_filtered = (!empty($cari) || !empty($f_tanggal) || $f_bulan !== 'live' || !empty($f_tahun) || !empty($f_status));

// Pagination Setup (20 Data Pengajuan per Halaman)
$limit = 20;
$cur_page = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$total_data = count($groups_acc);
$total_pages = ceil($total_data / $limit);
$offset = ($cur_page - 1) * $limit;
$groups_acc_paged = array_slice($groups_acc, $offset, $limit, true);
?>

<style>
    .lv-card { border-radius: 0.75rem; border: 1px solid #E5E7EB; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06); }
    .lv-thead th { background-color: #F9FAFB !important; color: #6B7280 !important; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; padding-top: 0.85rem; padding-bottom: 0.85rem; border-top: 1px solid #E5E7EB; border-bottom: 1px solid #E5E7EB !important; }
    .lv-tbody td { padding: 0.95rem 0.75rem; color: #374151; font-size: 0.85rem; border-bottom: 1px solid #E5E7EB; vertical-align: middle; }
    .lv-btn-dark { background-color: #111827; color: white; border-radius: 0.375rem; padding: 0.5rem 1rem; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; border: none;}
    .lv-btn-dark:hover { background-color: #374151; color: white; }
    .lv-btn-outline { background-color: #ffffff; color: #374151; border: 1px solid #D1D5DB; border-radius: 0.375rem; padding: 0.5rem 1rem; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); }
    .lv-btn-outline:hover { background-color: #F9FAFB; color: #111827; }
    .lv-badge { padding: 0.25rem 0.75rem; border-radius: 9999px; font-weight: 600; font-size: 0.75rem; display: inline-flex; align-items: center;}
    .modal-content.lv-modal { border-radius: 1rem; border: none; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); overflow: hidden; }
    .lv-modal-header { background-color: #ffffff; border-bottom: 1px solid #E5E7EB; padding: 1.25rem 1.5rem; }
    .lv-modal-footer { background-color: #F9FAFB; border-top: 1px solid #E5E7EB; padding: 1rem 1.5rem; }
    .item-chip { background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 0.5rem; }
    .highlight-eval-col { background-color: #FFFBEB !important; }
</style>

<div class="container-fluid py-4 px-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold m-0" style="color: #111827; font-size: 1.5rem;">Persetujuan Permintaan</h3>
            <p class="mt-1 mb-0" style="color: #6B7280; font-size: 0.875rem;">Evaluasi dan validasi pengajuan barang dari unit kerja (tersedia fitur evaluasi untuk menyesuaikan/mengurangi kuantitas stok yang di-ACC).</p>
        </div>
    </div>

    <?= $pesan; ?>

    <!-- FILTER PENCARIAN TANGGAL, BULAN, TAHUN, NAMA & STATUS (ACC / DITOLAK) -->
    <div class="card lv-card bg-white mb-4 border shadow-sm">
        <div class="card-body p-3">
            <form method="GET" action="index.php" class="row g-2 align-items-end">
                <input type="hidden" name="page" value="persetujuan">
                
                <div class="col-lg-3 col-md-6">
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

                <!-- FILTER BERDASARKAN STATUS (DI-ACC / DITOLAK / PENDING) -->
                <div class="col-lg-2 col-md-3 col-6">
                    <label class="form-label fw-semibold text-dark small mb-1">
                        <i class="fa-solid fa-list-check me-1 text-primary"></i> Filter Status ACC
                    </label>
                    <select name="status" class="form-select lv-input">
                        <option value="">Semua Status</option>
                        <option value="pending" <?= ($f_status === 'pending') ? 'selected' : ''; ?>>Menunggu ACC (Pending)</option>
                        <option value="disetujui" <?= ($f_status === 'disetujui') ? 'selected' : ''; ?>>Disetujui (di-ACC)</option>
                        <option value="ditolak" <?= ($f_status === 'ditolak') ? 'selected' : ''; ?>>Ditolak</option>
                    </select>
                </div>

                <div class="col-lg-1 col-md-3 col-6 d-flex gap-1">
                    <button type="submit" class="btn btn-primary lv-btn-primary flex-grow-1 d-flex align-items-center justify-content-center p-2" title="Terapkan Filter" style="height: 38px;">
                        <i class="fa-solid fa-filter"></i>
                    </button>
                    <?php if ($is_filtered): ?>
                        <a href="index.php?page=persetujuan" class="btn btn-outline-secondary lv-btn-outline d-flex align-items-center justify-content-center p-2" style="height: 38px;" title="Reset Filter">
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
                        <?php if (!empty($cari)): ?>keyword <strong>"<?= htmlspecialchars($cari); ?>"</strong> &bull; <?php endif; ?>
                        <?php if (!empty($f_tanggal)): ?> tanggal <strong><?= date('d M Y', strtotime($f_tanggal)); ?></strong> &bull; <?php endif; ?>
                        <?php if ($f_bulan === 'all'): ?> semua <strong>Bulan</strong> &bull; <?php elseif ($f_bulan !== 'live' && is_numeric($f_bulan) && (int)$f_bulan > 0): ?> bulan <strong><?= $daftar_bulan[(int)$f_bulan] ?? $f_bulan; ?></strong> &bull; <?php endif; ?>
                        <?php if ($f_tahun > 0): ?> tahun <strong><?= $f_tahun; ?></strong> &bull; <?php endif; ?>
                        <?php if (!empty($f_status)): ?>
                            status <strong><?= ($f_status === 'disetujui' ? 'Disetujui (di-ACC)' : ($f_status === 'ditolak' ? 'Ditolak' : 'Menunggu ACC (Pending)')); ?></strong> &bull; 
                        <?php endif; ?>
                        — Ditemukan <b><?= count($groups_acc); ?></b> pengajuan (<b><?= $total_item_count; ?></b> item barang).
                    </div>
                    <a href="index.php?page=persetujuan" class="small text-danger text-decoration-none fw-semibold">
                        <i class="fa-solid fa-xmark me-1"></i> Hapus Filter
                    </a>
                </div>
            <?php elseif ($f_bulan === 'live'): ?>
                <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="small text-muted d-flex align-items-center">
                        <span class="badge bg-success bg-opacity-10 text-success border border-success me-2 px-2 py-1">
                            <i class="fa-solid fa-circle-dot me-1"></i> Live Bulan Ini (<?= $nama_bulan_ini; ?> <?= $cur_year; ?>)
                        </span>
                        <span>Otomatis berganti bulan berikutnya saat masuk bulan baru &bull; Ditemukan <b><?= count($groups_acc); ?></b> pengajuan (<b><?= $total_item_count; ?></b> item barang)</span>
                    </div>
                    <a href="index.php?page=persetujuan&bulan=all" class="small text-primary text-decoration-none fw-semibold">
                        <i class="fa-solid fa-clock-rotate-left me-1"></i> Tampilkan Semua Riwayat Bulan
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- TABEL UTAMA (1 NAMA 1 BARIS) -->
    <div class="card lv-card bg-white mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-borderless align-middle mb-0">
                    <thead class="lv-thead">
                        <tr>
                            <th class="ps-4" style="width: 140px;">Tgl Ajukan & Kode</th>
                            <th style="width: 210px;">Pemohon & Unit</th>
                            <th>Barang / Alat & Kategori</th>
                            <th class="text-center" style="width: 110px;">Qty Total</th>
                            <th class="text-center" style="width: 160px;">Status ACC</th>
                            <th class="text-end pe-4" style="width: 160px;">Aksi / Evaluasi</th>
                        </tr>
                    </thead>
                    <tbody class="lv-tbody">
                        <?php
                        foreach($groups_acc_paged as $grp):
                            $tot_items   = count($grp['items']);
                            $n_pending   = $grp['status_counts']['pending'] ?? 0;
                            $n_disetujui = $grp['status_counts']['disetujui'] ?? 0;
                            $n_ditolak   = $grp['status_counts']['ditolak'] ?? 0;

                            if ($n_pending == $tot_items) {
                                $badge_style = "bg-warning bg-opacity-10 text-warning border-warning";
                                $icon_status = "clock";
                                $status_text = "Menunggu ACC";
                                $has_pending = true;
                            } elseif ($n_disetujui == $tot_items) {
                                $badge_style = "bg-success bg-opacity-10 text-success border-success";
                                $icon_status = "check-circle";
                                $status_text = "Disetujui (ACC)";
                                $has_pending = false;
                            } elseif ($n_ditolak == $tot_items) {
                                $badge_style = "bg-danger bg-opacity-10 text-danger border-danger";
                                $icon_status = "x-circle";
                                $status_text = "Ditolak";
                                $has_pending = false;
                            } else {
                                $badge_style = "bg-info bg-opacity-10 text-info border-info";
                                $icon_status = "check";
                                $status_text = "$n_disetujui/$tot_items Disetujui";
                                $has_pending = ($n_pending > 0);
                            }

                            $safe_id = preg_replace('/[^a-zA-Z0-9_-]/', '_', $grp['key']);
                            $first_item = $grp['items'][0];
                        ?>
                        <tr>
                            <!-- 1. TGL & KODE PENGAJUAN -->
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

                            <!-- 2. PEMOHON & UNIT -->
                            <td class="align-top pt-3">
                                <div class="fw-bold text-dark" style="font-size: 0.9rem;"><?= htmlspecialchars($grp['nama_pemohon']); ?></div>
                                <div class="text-muted small mt-0.5"><i class="fa-solid fa-building me-1 opacity-50 text-secondary"></i> <?= htmlspecialchars($grp['unit_kerja']); ?></div>
                                <?php if (!empty($grp['keterangan'])): ?>
                                    <div class="text-truncate text-muted mt-1 small fst-italic" style="max-width: 210px;" title="<?= htmlspecialchars($grp['keterangan']); ?>">
                                        <i class="fa-regular fa-comment-dots me-1 text-primary"></i> <?= htmlspecialchars($grp['keterangan']); ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <!-- 3. BARANG / ALAT & KATEGORI (HANYA MUNCUL 1 ITEM UTAMA, SISANYA MELALUI DETAILS) -->
                            <td class="align-top py-3">
                                <div class="item-chip p-2 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <span class="fw-semibold text-dark" style="font-size: 0.86rem;">
                                            <i class="fa-solid fa-box text-secondary opacity-60 me-1"></i><?= htmlspecialchars($first_item['nama_barang'] ?? $first_item['kode_barang']); ?>
                                        </span>
                                        <?php if (!empty($first_item['kategori'])): ?>
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary rounded-pill px-2 py-0.5" style="font-size: 0.7rem; font-weight: 600;">
                                                <i class="fa-solid fa-layer-group me-1"></i><?= htmlspecialchars($first_item['kategori']); ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($first_item['kode_barang'])): ?>
                                            <span class="badge bg-white text-muted border px-1.5 py-0.5 font-monospace" style="font-size: 0.68rem;">
                                                <?= htmlspecialchars($first_item['kode_barang']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-white text-dark border px-2 py-1 fw-bold shadow-2xs" style="font-size: 0.8rem;">
                                            <?= $first_item['jumlah']; ?> <span class="fw-normal text-muted"><?= htmlspecialchars($first_item['satuan'] ?? ''); ?></span>
                                        </span>
                                    </div>
                                </div>

                                <?php if ($tot_items > 1): ?>
                                    <div class="mt-1.5 d-flex align-items-center gap-2">
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1" style="font-size: 0.72rem; font-weight: 600;">
                                            <i class="fa-solid fa-plus me-1"></i> <?= ($tot_items - 1); ?> Item Lainnya
                                        </span>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-primary fw-semibold" style="font-size: 0.76rem;" data-bs-toggle="modal" data-bs-target="#modalEvaluasi_<?= $safe_id; ?>">
                                            <i class="fa-solid fa-scale-balanced me-1"></i> Evaluasi Seluruh Item
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <!-- 4. TOTAL QTY -->
                            <td class="text-center align-top pt-3">
                                <span class="fw-bold fs-6 text-dark"><?= $grp['total_qty']; ?></span> 
                                <div class="text-muted" style="font-size: 0.72rem;"><?= $tot_items; ?> macam barang</div>
                            </td>

                            <!-- 5. STATUS ACC -->
                            <td class="text-center align-top pt-3">
                                <span class="lv-badge border <?= $badge_style; ?>">
                                    <i data-feather="<?= $icon_status; ?>" style="width: 12px;" class="me-1"></i> <?= $status_text; ?>
                                </span>
                            </td>

                            <!-- 6. AKSI: TOMBOL EVALUASI & TOMBOL DETAILS -->
                            <td class="text-end pe-4 text-nowrap align-top pt-3">
                                <div class="btn-action-group justify-content-end gap-1.5">
                                    <?php if ($has_pending): ?>
                                        <!-- TOMBOL EVALUASI UTAMA -->
                                        <button type="button" 
                                                class="btn btn-sm btn-warning text-dark fw-bold d-inline-flex align-items-center gap-1.5 px-3 py-1.5 rounded-3 shadow-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#modalEvaluasi_<?= $safe_id; ?>" 
                                                title="Evaluasi Kuantitas Stok & Berikan Persetujuan ACC">
                                            <i class="fa-solid fa-scale-balanced"></i>
                                            <span style="font-size: 0.8rem;">Evaluasi</span>
                                        </button>
                                    <?php else: ?>
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-secondary fw-semibold d-inline-flex align-items-center gap-1.5 px-3 py-1.5 rounded-3" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#modalEvaluasi_<?= $safe_id; ?>" 
                                                title="Lihat Detail Riwayat ACC">
                                            <i class="fa-solid fa-clipboard-check text-success"></i>
                                            <span style="font-size: 0.8rem;">Selesai</span>
                                        </button>
                                    <?php endif; ?>

                                    <!-- TOMBOL DETAILS -->
                                    <button type="button" 
                                            class="btn-action-pill btn-action-view" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalEvaluasi_<?= $safe_id; ?>" 
                                            title="Buka Rincian Details">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if(count($groups_acc) == 0): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5" style="color: #6B7280;">
                                <?php if ($is_filtered): ?>
                                    <i class="fa-solid fa-filter-circle-xmark fa-2x mb-2 d-block opacity-50"></i>
                                    Tidak ada pengajuan yang sesuai dengan kriteria filter pencarian / status.
                                    <div class="mt-2">
                                        <a href="index.php?page=persetujuan" class="btn btn-sm btn-outline-secondary">Reset Filter</a>
                                    </div>
                                <?php else: ?>
                                    <i class="fa-solid fa-clipboard-check fa-2x mb-2 d-block opacity-50 text-muted"></i>
                                    Belum ada pengajuan masuk.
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

<!-- ======================================================== -->
<!-- MODAL EVALUASI & TINDAKAN PERSETUJUAN (DI LUAR TABEL)   -->
<!-- ======================================================== -->
<?php foreach($groups_acc_paged as $grp): 
    $safe_id = preg_replace('/[^a-zA-Z0-9_-]/', '_', $grp['key']);
    $n_pending = $grp['status_counts']['pending'] ?? 0;
?>
<div class="modal fade" id="modalEvaluasi_<?= $safe_id; ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="modal-title fw-bold m-0 text-dark" style="font-size: 1.15rem;">
                        <i class="fa-solid fa-scale-balanced me-2 text-warning"></i> Evaluasi & Persetujuan Kuantitas Barang
                    </h5>
                    <p class="text-muted small m-0 mt-1">
                        Kode: <code class="fw-bold"><?= !empty($grp['kode_pengajuan']) ? $grp['kode_pengajuan'] : $grp['key']; ?></code> &bull; Tanggal: <?= date('d M Y', strtotime($grp['tanggal'])); ?> &bull; <span class="text-primary fw-semibold">Operator dapat menyesuaikan/mengurangi jumlah barang yang di-ACC</span>.
                    </p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            
            <div class="modal-body p-4" style="background-color: #ffffff;">
                
                <!-- 1. KARTU INFORMASI PEMOHON -->
                <div class="card p-3 mb-4 bg-light border-0 rounded-3">
                    <div class="row align-items-center">
                        <div class="col-md-4 mb-2 mb-md-0">
                            <span class="text-muted small d-block">Nama Pemohon:</span>
                            <span class="fw-bold text-dark fs-6"><?= htmlspecialchars($grp['nama_pemohon']); ?></span>
                        </div>
                        <div class="col-md-3 mb-2 mb-md-0">
                            <span class="text-muted small d-block">Unit Kerja:</span>
                            <span class="fw-semibold text-dark"><i class="fa-solid fa-building opacity-50 me-1"></i><?= htmlspecialchars($grp['unit_kerja']); ?></span>
                        </div>
                        <div class="col-md-5">
                            <span class="text-muted small d-block">Alasan / Keperluan Permintaan:</span>
                            <span class="text-dark fst-italic"><?= !empty($grp['keterangan']) ? htmlspecialchars($grp['keterangan']) : '-'; ?></span>
                        </div>
                    </div>
                </div>

                <!-- 2. TABEL EVALUASI SELURUH ITEM BARANG -->
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                    <div>
                        <h6 class="fw-bold m-0 text-dark">
                            <i class="fa-solid fa-boxes-stacked me-1 text-primary"></i> Daftar Barang yang Dievaluasi (<?= count($grp['items']); ?> Macam Item)
                        </h6>
                        <span class="text-muted small">Atur kuantitas yang disetujui pada kolom kuning di bawah ini jika ingin mengurangi jumlah awal.</span>
                    </div>
                    <span class="badge bg-light text-dark border px-2.5 py-1.5 fw-semibold">
                        Total Awal: <b><?= $grp['total_qty']; ?></b> unit barang
                    </span>
                </div>

                <div class="table-responsive border rounded-3 mb-3">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr style="font-size: 0.8rem; text-transform: uppercase;">
                                <th class="text-center" style="width: 40px;">No</th>
                                <th>Nama Barang / Spesifikasi</th>
                                <th class="text-center" style="width: 140px;">Kategori</th>
                                <th class="text-center" style="width: 130px;">Sisa Stok Gudang</th>
                                <th class="text-center" style="width: 95px;">Qty Awal</th>
                                <th class="text-center" style="width: 185px; background-color: #FEF3C7; color: #92400E;">
                                    <i class="fa-solid fa-pen me-1"></i> Evaluasi Qty & ACC
                                </th>
                                <th class="text-center" style="width: 105px;">Status Item</th>
                                <th class="text-center" style="width: 85px;">Tolak</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $it_num = 1;
                            foreach($grp['items'] as $it): 
                                $is_pending = ($it['status'] == 'pending');
                                $stok_cukup = ($it['jumlah_stok'] >= $it['jumlah']);
                            ?>
                            <tr>
                                <td class="text-center text-muted fw-bold"><?= $it_num++; ?></td>
                                <td>
                                    <div class="fw-semibold text-dark" style="font-size: 0.88rem;"><?= htmlspecialchars($it['nama_barang'] ?? $it['kode_barang']); ?></div>
                                    <?php if (!empty($it['kode_barang'])): ?>
                                        <span class="badge bg-light text-muted border px-1.5 py-0.5 font-monospace" style="font-size: 0.68rem;">
                                            <?= htmlspecialchars($it['kode_barang']); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if (!empty($it['kategori'])): ?>
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary rounded-pill px-2 py-0.5" style="font-size: 0.7rem; font-weight: 600;">
                                            <i class="fa-solid fa-layer-group me-1"></i><?= htmlspecialchars($it['kategori']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($stok_cukup): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success px-2 py-1">
                                            <i class="fa-solid fa-circle-check me-1"></i>Sisa: <?= $it['jumlah_stok']; ?> <?= $it['satuan']; ?>
                                        </span>
                                    <?php elseif ($it['jumlah_stok'] > 0): ?>
                                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning px-2 py-1">
                                            <i class="fa-solid fa-triangle-exclamation me-1"></i>Sisa: <?= $it['jumlah_stok']; ?> <?= $it['satuan']; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger px-2 py-1">
                                            <i class="fa-solid fa-circle-xmark me-1"></i>Stok Habis (0)
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- KOLOM QTY AWAL DIMINTA -->
                                <td class="text-center">
                                    <span class="badge bg-light text-secondary border px-2 py-1 fw-bold fs-6">
                                        <?= $it['jumlah']; ?>
                                    </span>
                                    <div class="text-muted" style="font-size: 0.7rem;"><?= htmlspecialchars($it['satuan'] ?? ''); ?></div>
                                </td>

                                <!-- KOLOM EVALUASI QTY & TOMBOL ACC (OPERATOR BISA UBAH ANGKA SESUKA HATI) -->
                                <td class="text-center" style="background-color: #FFFDF5;">
                                    <?php if ($is_pending): ?>
                                        <form method="POST" action="" class="d-flex align-items-center justify-content-center gap-1.5 m-0">
                                            <input type="hidden" name="id_permintaan" value="<?= $it['id']; ?>">
                                            <input type="hidden" name="kode_barang" value="<?= $it['kode_barang']; ?>">
                                            <input type="hidden" name="nama_pemohon" value="<?= htmlspecialchars($grp['nama_pemohon']); ?>">
                                            <input type="hidden" name="qty_awal" value="<?= $it['jumlah']; ?>">
                                            
                                            <div class="input-group input-group-sm" style="max-width: 105px;">
                                                <input type="number" 
                                                       name="qty_evaluasi" 
                                                       class="form-control text-center fw-bold lv-input shadow-2xs" 
                                                       value="<?= min($it['jumlah'], $it['jumlah_stok'] > 0 ? $it['jumlah'] : 1); ?>" 
                                                       min="1" 
                                                       max="<?= max(1, $it['jumlah_stok']); ?>" 
                                                       style="font-size: 0.95rem; font-weight: 700; color: #1E293B;" 
                                                       title="Ketik angka ini untuk mengurangi kuantitas stok yang disetujui" 
                                                       required>
                                                <span class="input-group-text bg-white text-muted small px-1.5"><?= htmlspecialchars($it['satuan'] ?? ''); ?></span>
                                            </div>
                                            
                                            <button type="submit" 
                                                    name="setujui_evaluasi" 
                                                    class="btn btn-sm btn-success px-2.5 py-1.5 fw-bold shadow-2xs" 
                                                    <?= ($it['jumlah_stok'] < 1) ? 'disabled title="Stok gudang habis!"' : 'title="ACC Barang Ini dengan Jumlah Hasil Evaluasi"'; ?>>
                                                <i class="fa-solid fa-check me-1"></i> ACC
                                            </button>
                                        </form>
                                    <?php elseif ($it['status'] == 'disetujui'): ?>
                                        <div class="fw-bold text-success fs-6">
                                            <i class="fa-solid fa-circle-check me-1"></i><?= $it['jumlah']; ?> <span class="small fw-normal text-muted"><?= htmlspecialchars($it['satuan'] ?? ''); ?></span>
                                        </div>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success" style="font-size: 0.65rem;">Telah di-ACC</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger" style="font-size: 0.68rem;">0 (Ditolak)</span>
                                    <?php endif; ?>
                                </td>

                                <!-- STATUS ITEM -->
                                <td class="text-center">
                                    <?php if ($it['status'] == 'pending'): ?>
                                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning px-2 py-1">
                                            <i class="fa-regular fa-clock me-1"></i>Pending
                                        </span>
                                    <?php elseif ($it['status'] == 'disetujui'): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success px-2 py-1">
                                            <i class="fa-solid fa-check me-1"></i>Disetujui
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger px-2 py-1">
                                            <i class="fa-solid fa-circle-xmark me-1"></i>Ditolak
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- TINDAKAN TOLAK -->
                                <td class="text-center">
                                    <?php if ($is_pending): ?>
                                        <form method="POST" action="" style="display: inline;" class="m-0">
                                            <input type="hidden" name="id_permintaan" value="<?= $it['id']; ?>">
                                            <button type="submit" 
                                                    name="tolak" 
                                                    class="btn btn-sm btn-outline-danger px-2 py-1 fw-bold" 
                                                    onclick="return confirm('Tolak item barang ini?');" 
                                                    title="Tolak Barang Ini">
                                                <i class="fa-solid fa-xmark"></i> Tolak
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small fst-italic">
                                            <i class="fa-solid fa-check-double me-1 text-secondary"></i> Selesai
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            </div>

            <!-- FOOTER MODAL -->
            <div class="lv-modal-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                <button type="button" class="lv-btn-outline m-0" data-bs-dismiss="modal">Tutup</button>
                
                <?php if ($n_pending > 0): ?>
                    <div class="d-flex gap-2">
                        <!-- TOLAK SEMUA ITEM PENDING -->
                        <form method="POST" action="" style="display: inline;">
                            <input type="hidden" name="kode_batch" value="<?= htmlspecialchars($grp['key']); ?>">
                            <button type="submit" 
                                    name="tolak_semua" 
                                    class="btn btn-outline-danger px-3 py-2 fw-semibold rounded-3" 
                                    onclick="return confirm('Apakah Anda yakin ingin MENOLAK seluruh sisa item pada pengajuan ini?');">
                                <i class="fa-solid fa-xmark me-1"></i> Tolak Semua Item
                            </button>
                        </form>
                        
                        <!-- SETUJUI SEMUA ITEM PENDING (BATCH ACC) -->
                        <form method="POST" action="" style="display: inline;">
                            <input type="hidden" name="kode_batch" value="<?= htmlspecialchars($grp['key']); ?>">
                            <input type="hidden" name="nama_pemohon" value="<?= htmlspecialchars($grp['nama_pemohon']); ?>">
                            <button type="submit" 
                                    name="setujui_semua" 
                                    class="btn btn-success px-4 py-2 fw-bold rounded-3 shadow">
                                <i class="fa-solid fa-check-double me-1"></i> Setujui Semua (Sesuai Stok Gudang)
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <span class="badge bg-light text-muted border px-3 py-2">
                        <i class="fa-solid fa-circle-check me-1 text-success"></i> Seluruh item dalam pengajuan ini telah selesai dievaluasi & diproses
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
    if(typeof feather !== 'undefined') {
        feather.replace();
    }
</script>
