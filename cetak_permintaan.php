<?php
session_start();
// Izinkan akses jika sudah login ATAU jika membawa parameter public=1 untuk cetak bukti pengajuan publik
if (!isset($_SESSION['login']) && !isset($_GET['public'])) {
    header("Location: login.php");
    exit;
}

if (file_exists('config/db.php')) {
    include 'config/db.php';
} elseif (file_exists('db.php')) {
    include 'db.php';
} else {
    die("Error: File koneksi database tidak ditemukan!");
}

// Tangkap parameter kode pengajuan atau ID
$kode = isset($_GET['kode']) ? trim(mysqli_real_escape_string($conn, $_GET['kode'])) : '';
$id   = isset($_GET['id']) ? trim(mysqli_real_escape_string($conn, $_GET['id'])) : '';

$items = [];
if (!empty($kode)) {
    // 1. Coba cari berdasarkan kode_pengajuan
    $q = mysqli_query($conn, "SELECT p.*, s.nama_barang, s.satuan, s.kategori 
                              FROM permintaan_barang p 
                              LEFT JOIN stok_barang s ON p.kode_barang = s.kode_barang 
                              WHERE p.kode_pengajuan = '$kode' 
                              ORDER BY p.id ASC");
    if (mysqli_num_rows($q) > 0) {
        while ($row = mysqli_fetch_assoc($q)) {
            $items[] = $row;
        }
    } else {
        // Jika kode berformat ID_123 atau angka ID
        $id_clean = (int)str_replace('ID_', '', $kode);
        $q_id = mysqli_query($conn, "SELECT p.*, s.nama_barang, s.satuan, s.kategori 
                                     FROM permintaan_barang p 
                                     LEFT JOIN stok_barang s ON p.kode_barang = s.kode_barang 
                                     WHERE p.id = '$id_clean'");
        while ($row = mysqli_fetch_assoc($q_id)) {
            $items[] = $row;
        }
    }
} elseif (!empty($id)) {
    $id_clean = (int)str_replace('ID_', '', $id);
    // Cek apakah data ini memiliki kode_pengajuan
    $q_chk = mysqli_query($conn, "SELECT kode_pengajuan FROM permintaan_barang WHERE id = '$id_clean'");
    $r_chk = mysqli_fetch_assoc($q_chk);
    if (!empty($r_chk['kode_pengajuan'])) {
        $kode_tgt = $r_chk['kode_pengajuan'];
        $q = mysqli_query($conn, "SELECT p.*, s.nama_barang, s.satuan, s.kategori 
                                  FROM permintaan_barang p 
                                  LEFT JOIN stok_barang s ON p.kode_barang = s.kode_barang 
                                  WHERE p.kode_pengajuan = '$kode_tgt' 
                                  ORDER BY p.id ASC");
        while ($row = mysqli_fetch_assoc($q)) {
            $items[] = $row;
        }
    } else {
        $q_id = mysqli_query($conn, "SELECT p.*, s.nama_barang, s.satuan, s.kategori 
                                     FROM permintaan_barang p 
                                     LEFT JOIN stok_barang s ON p.kode_barang = s.kode_barang 
                                     WHERE p.id = '$id_clean'");
        while ($row = mysqli_fetch_assoc($q_id)) {
            $items[] = $row;
        }
    }
}

if (empty($items)) {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'>
            <h3>Data Pengajuan Permintaan Barang tidak ditemukan.</h3>
            <p style='color:#666;'>Kode/ID tidak valid atau telah dihapus.</p>
            <a href='index.php?page=permintaan' style='color:#2563EB;'>Kembali ke Daftar Permintaan</a>
         </div>");
}

$header_data = $items[0];

// Ambil Profil Pegawai Pemohon (NIP & Jabatan) dari Master Pegawai
$q_peg = mysqli_query($conn, "SELECT nik, jabatan FROM pegawai WHERE nama_pegawai = '{$header_data['nama_pemohon']}'");
$d_peg = mysqli_fetch_assoc($q_peg);
$nip_pemohon = !empty($d_peg['nik']) ? $d_peg['nik'] : '-';
$jab_pemohon = !empty($d_peg['jabatan']) ? $d_peg['jabatan'] : $header_data['unit_kerja'];

// Konversi Tanggal ke Bahasa Indonesia
$daftar_bulan_indo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$ts_tgl = strtotime($header_data['tanggal']);
$hari_tgl = date('d', $ts_tgl);
$bln_tgl  = $daftar_bulan_indo[(int)date('m', $ts_tgl)] ?? date('F', $ts_tgl);
$thn_tgl  = date('Y', $ts_tgl);
$tanggal_indo_lengkap = "$hari_tgl $bln_tgl $thn_tgl";

// Ambil Logo UNEJ sebagai Base64 agar selalu tampil tajam saat cetak
$logo_path = __DIR__ . '/assets/img/unej.png';
$logo_base64 = '';
if (file_exists($logo_path)) {
    $logo_data = file_get_contents($logo_path);
    $logo_base64 = 'data:image/png;base64,' . base64_encode($logo_data);
} else {
    $logo_base64 = 'assets/img/unej.png';
}

// Hitung total kuantitas dan agregat status
$total_qty = 0;
$status_counts = ['pending' => 0, 'disetujui' => 0, 'ditolak' => 0];
foreach ($items as $it) {
    $total_qty += (int)$it['jumlah'];
    $st = strtolower($it['status'] ?? 'pending');
    if (isset($status_counts[$st])) {
        $status_counts[$st]++;
    } else {
        $status_counts['pending']++;
    }
}

$tot_items = count($items);
if ($status_counts['pending'] == $tot_items) {
    $status_global = "MENUNGGU PERSETUJUAN";
    $status_color = "#D97706";
} elseif ($status_counts['disetujui'] == $tot_items) {
    $status_global = "DISETUJUI";
    $status_color = "#059669";
} elseif ($status_counts['ditolak'] == $tot_items) {
    $status_global = "DITOLAK";
    $status_color = "#DC2626";
} else {
    $status_global = "SEBAGIAN DISETUJUI ({$status_counts['disetujui']}/$tot_items)";
    $status_color = "#2563EB";
}

$kode_dokumen = !empty($header_data['kode_pengajuan']) ? $header_data['kode_pengajuan'] : ('ID-' . str_pad($header_data['id'], 4, '0', STR_PAD_LEFT));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Permintaan Barang - <?= htmlspecialchars($kode_dokumen); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 20mm 15mm 20mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            line-height: 1.5;
            color: #000000;
            background: #f1f5f9;
            margin: 0;
            padding: 20px;
        }

        .document-wrapper {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            padding: 40px 45px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-radius: 6px;
        }

        /* Toolbar Aksi Layar Browser (Hanya Tampil di Layar) */
        .no-print {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            padding: 8px 18px;
            font-family: Arial, sans-serif;
            font-size: 13px;
            font-weight: 600;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s;
        }

        .btn-print { background-color: #7E22CE; color: #ffffff; }
        .btn-print:hover { background-color: #6B21A8; }
        .btn-close-page { background-color: #E2E8F0; color: #334155; }
        .btn-close-page:hover { background-color: #CBD5E1; }

        /* KOP SURAT RESMI UNIVERSITAS JEMBER */
        .kop-surat {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 4px;
        }

        .kop-logo {
            width: 90px;
            text-align: center;
            flex-shrink: 0;
        }

        .kop-logo img {
            max-width: 82px;
            max-height: 82px;
            object-fit: contain;
            display: block;
            margin: 0 auto;
        }

        .kop-text {
            flex-grow: 1;
            text-align: center;
            padding: 0 10px 0 0;
        }

        .kop-kementerian {
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            margin: 0;
            line-height: 1.25;
        }

        .kop-univ {
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            margin: 3px 0;
            line-height: 1.2;
        }

        .kop-sub {
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin: 2px 0;
            line-height: 1.2;
        }

        .kop-alamat {
            font-size: 9pt;
            margin: 0;
            line-height: 1.35;
        }

        /* Garis Ganda Kop Surat Resmi */
        .kop-garis {
            border-top: 3px solid #000000;
            border-bottom: 1px solid #000000;
            height: 3px;
            margin: 8px 0 20px 0;
        }

        /* JUDUL FORMULIR */
        .judul-surat {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 0 0 4px 0;
            letter-spacing: 0.5px;
        }

        .nomor-surat {
            text-align: center;
            font-size: 11pt;
            margin-bottom: 22px;
            font-weight: 600;
        }

        /* TABEL INFORMASI PENGAJU */
        table.tbl-info {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            font-size: 11pt;
        }

        table.tbl-info td {
            padding: 3px 4px;
            vertical-align: top;
        }

        /* TABEL DAFTAR BARANG YANG DIMINTA */
        table.tbl-barang {
            width: 100%;
            border-collapse: collapse;
            margin: 14px 0 22px 0;
            font-size: 10pt;
        }

        table.tbl-barang th, 
        table.tbl-barang td {
            border: 1px solid #000000;
            padding: 7px 8px;
        }

        table.tbl-barang thead th {
            background-color: #f3f4f6;
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 9.5pt;
            letter-spacing: 0.2px;
        }

        table.tbl-barang tfoot td {
            font-weight: bold;
            background-color: #fafafa;
        }

        .badge-kategori-print {
            display: inline-block;
            padding: 1px 6px;
            border-radius: 3px;
            border: 1px solid #64748b;
            font-size: 8.5pt;
            font-weight: 600;
            color: #334155;
            background: #f8fafc;
        }

        /* LEMBAR ARSIP (TANPA TTD) */
        .arsip-box {
            margin-top: 30px;
            padding: 14px 18px;
            border: 1.5px dashed #475569;
            background-color: #f8fafc;
            border-radius: 6px;
            font-family: Arial, sans-serif;
            page-break-inside: avoid;
        }

        .arsip-title {
            font-size: 10pt;
            font-weight: bold;
            color: #1e293b;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .arsip-text {
            font-size: 8.5pt;
            color: #475569;
            line-height: 1.45;
            margin: 0;
        }

        .arsip-meta {
            margin-top: 8px;
            padding-top: 6px;
            border-top: 1px solid #e2e8f0;
            font-size: 8pt;
            color: #64748b;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* MEDIA CETAK (PRINTER & PDF) */
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .document-wrapper {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
                margin: 0;
            }

            .no-print {
                display: none !important;
            }

            table.tbl-barang thead th {
                background-color: #e5e7eb !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .arsip-box {
                background-color: #f8fafc !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

<div class="document-wrapper">

    <!-- Tombol Cetak & Aksi Atas Layar (Hilang Saat Dicetak) -->
    <div class="no-print">
        <button type="button" class="btn-action btn-print" onclick="window.print()">
            <i class="fa-solid fa-print me-1.5" style="margin-right: 6px;"></i> Cetak Dokumen / Simpan PDF
        </button>
        <button type="button" class="btn-action btn-close-page" onclick="window.close()">
            <i class="fa-solid fa-xmark me-1.5" style="margin-right: 6px;"></i> Tutup
        </button>
    </div>

    <!-- KOP SURAT RESMI UNIVERSITAS JEMBER -->
    <div class="kop-surat">
        <div class="kop-logo">
            <img src="<?= $logo_base64; ?>" alt="Logo UNEJ">
        </div>
        <div class="kop-text">
            <div class="kop-kementerian">KEMENTERIAN PENDIDIKAN, KEBUDAYAAN, RISET, DAN TEKNOLOGI</div>
            <div class="kop-univ">UNIVERSITAS JEMBER</div>
            <div class="kop-sub">BAGIAN UMUM DAN RUMAH TANGGA</div>
            <div class="kop-alamat">
                Jl. Kalimantan No. 37 Kampus Tegalboto Kotak Pos 159 Jember 68121<br>
                Telepon: (0331) 330224, 334267 Faksimile: (0331) 339029 &bull; Laman: <i>www.unej.ac.id</i>
            </div>
        </div>
    </div>

    <div class="kop-garis"></div>

    <!-- JUDUL DOKUMEN -->
    <div class="judul-surat">FORMULIR PERMINTAAN BARANG / ALAT INVENTARIS</div>
    <div class="nomor-surat">Nomor: <?= htmlspecialchars($kode_dokumen); ?></div>

    <!-- DATA INFORMASI PEMOHON -->
    <table class="tbl-info">
        <tr>
            <td style="width: 160px;">Tanggal Pengajuan</td>
            <td style="width: 15px;">:</td>
            <td style="font-weight: bold;"><?= $tanggal_indo_lengkap; ?></td>
            <td style="width: 120px;">Status Berkas</td>
            <td style="width: 15px;">:</td>
            <td style="font-weight: bold; color: <?= $status_color; ?>;"><?= $status_global; ?></td>
        </tr>
        <tr>
            <td>Nama Pemohon</td>
            <td>:</td>
            <td style="font-weight: bold;"><?= htmlspecialchars($header_data['nama_pemohon']); ?></td>
            <td>Unit Kerja</td>
            <td>:</td>
            <td style="font-weight: bold;"><?= htmlspecialchars($header_data['unit_kerja']); ?></td>
        </tr>
        <tr>
            <td>NIP / NIK</td>
            <td>:</td>
            <td><?= htmlspecialchars($nip_pemohon); ?></td>
            <td>Jabatan</td>
            <td>:</td>
            <td><?= htmlspecialchars($jab_pemohon); ?></td>
        </tr>
        <tr>
            <td>Alasan / Keperluan</td>
            <td>:</td>
            <td colspan="4" style="font-style: italic;">
                <?= !empty($header_data['keterangan']) ? htmlspecialchars($header_data['keterangan']) : '-'; ?>
            </td>
        </tr>
    </table>

    <div style="margin-top: 10px; margin-bottom: 6px; font-weight: bold;">
        Rincian Barang / Peralatan yang Diminta:
    </div>

    <!-- TABEL DAFTAR BARANG YANG DIMINTA (LENGKAP SEMUA ITEM) -->
    <table class="tbl-barang">
        <thead>
            <tr>
                <th style="width: 40px;">No</th>
                <th style="width: 90px;">Kode Barang</th>
                <th>Nama Barang / Spesifikasi</th>
                <th style="width: 140px;">Kategori</th>
                <th style="width: 70px;">Jumlah</th>
                <th style="width: 65px;">Satuan</th>
                <th style="width: 110px;">Status Item</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            foreach ($items as $item): 
                $st_item = strtolower($item['status'] ?? 'pending');
                if ($st_item == 'disetujui') {
                    $item_label = "Disetujui";
                } elseif ($st_item == 'ditolak') {
                    $item_label = "Ditolak";
                } else {
                    $item_label = "Menunggu ACC";
                }
            ?>
            <tr>
                <td style="text-align: center; font-weight: bold;"><?= $no++; ?></td>
                <td style="text-align: center; font-family: monospace; font-size: 9pt;">
                    <?= htmlspecialchars($item['kode_barang']); ?>
                </td>
                <td style="font-weight: 600;">
                    <?= htmlspecialchars($item['nama_barang'] ?? $item['kode_barang']); ?>
                </td>
                <td style="text-align: center;">
                    <span class="badge-kategori-print">
                        <?= !empty($item['kategori']) ? htmlspecialchars($item['kategori']) : '-'; ?>
                    </span>
                </td>
                <td style="text-align: center; font-weight: bold;">
                    <?= $item['jumlah']; ?>
                </td>
                <td style="text-align: center;">
                    <?= htmlspecialchars($item['satuan'] ?? 'Unit'); ?>
                </td>
                <td style="text-align: center; font-size: 9pt;">
                    <?= $item_label; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" style="text-align: right; padding-right: 12px;">
                    TOTAL JUMLAH PERMINTAAN:
                </td>
                <td style="text-align: center; font-size: 11pt;"><?= $total_qty; ?></td>
                <td colspan="2" style="font-size: 9pt;">
                    (<b><?= $tot_items; ?></b> Macam Barang)
                </td>
            </tr>
        </tfoot>
    </table>

    <!-- LEMBAR ARSIP RESMI ADMINISTRASI (TANPA TTD SESUAI INSTRUKSI USER) -->
    <div class="arsip-box">
        <div class="arsip-title">
            <i class="fa-solid fa-file-circle-check" style="color: #059669;"></i>
            LEMBAR DOKUMEN ARSIP RESMI (TANPA TANDA TANGAN)
        </div>
        <p class="arsip-text">
            Dokumen ini dicetak secara otomatis melalui Sistem Informasi Rumah Tangga (SI-RT) Universitas Jember sebagai lembar arsip dokumentasi resmi pengajuan permintaan barang/alat inventaris. Dokumen ini sah dan tercatat secara digital dalam pangkalan data sistem inventaris UNEJ.
        </p>
        <div class="arsip-meta">
            <div>
                <i class="fa-regular fa-clock"></i> Waktu Cetak Dokumen: <?= date('d/m/Y H:i:s'); ?> WIB
            </div>
            <div>
                SI-RT &bull; Bagian Umum dan Rumah Tangga UNEJ
            </div>
        </div>
    </div>

</div>

</body>
</html>
