<?php
session_start();
if (!isset($_SESSION['login'])) {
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

// ==========================================
// 1. TANGKAP FILTER DARI HALAMAN PERMINTAAN
// ==========================================
$f_tanggal = isset($_GET['tanggal']) ? trim(mysqli_real_escape_string($conn, $_GET['tanggal'])) : '';
$f_bulan   = isset($_GET['bulan']) ? $_GET['bulan'] : 'live';
$f_tahun   = isset($_GET['tahun']) ? (int)$_GET['tahun'] : 0;
$cari      = isset($_GET['cari']) ? trim(mysqli_real_escape_string($conn, $_GET['cari'])) : '';
$status_opt = isset($_GET['status']) ? trim(mysqli_real_escape_string($conn, $_GET['status'])) : 'disetujui'; // Default hanya yang sudah di-ACC

$daftar_bulan_indo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$cur_month = (int)date('m');
$cur_year  = (int)date('Y');
$nama_bulan_ini = $daftar_bulan_indo[$cur_month];

$where = [];

// Filter Status: default hanya item yang sudah di-ACC (disetujui)
if ($status_opt === 'disetujui') {
    $where[] = "p.status = 'disetujui'";
} elseif ($status_opt === 'pending') {
    $where[] = "p.status = 'pending'";
}

if (!empty($cari)) {
    $where[] = "(p.nama_pemohon LIKE '%$cari%' OR p.unit_kerja LIKE '%$cari%' OR p.kode_pengajuan LIKE '%$cari%' OR s.nama_barang LIKE '%$cari%' OR s.kategori LIKE '%$cari%' OR p.keterangan LIKE '%$cari%')";
}

$periode_teks = "";
if (!empty($f_tanggal)) {
    $where[] = "DATE(p.tanggal) = '$f_tanggal'";
    $ts_tgl = strtotime($f_tanggal);
    $hari_tgl = date('d', $ts_tgl);
    $bln_tgl  = $daftar_bulan_indo[(int)date('m', $ts_tgl)] ?? date('F', $ts_tgl);
    $thn_tgl  = date('Y', $ts_tgl);
    $periode_teks = "Tanggal $hari_tgl $bln_tgl $thn_tgl";
} else {
    if ($f_bulan === 'live') {
        $where[] = "MONTH(p.tanggal) = '$cur_month'";
        if ($f_tahun <= 0) {
            $where[] = "YEAR(p.tanggal) = '$cur_year'";
        }
        $periode_teks = "Bulan Ini ($nama_bulan_ini " . ($f_tahun > 0 ? $f_tahun : $cur_year) . ")";
    } elseif ($f_bulan === 'all') {
        $periode_teks = "Semua Bulan " . ($f_tahun > 0 ? "Tahun $f_tahun" : "");
    } elseif (is_numeric($f_bulan) && (int)$f_bulan >= 1 && (int)$f_bulan <= 12) {
        $b_int = (int)$f_bulan;
        $where[] = "MONTH(p.tanggal) = '$b_int'";
        $periode_teks = "Bulan " . $daftar_bulan_indo[$b_int] . " " . ($f_tahun > 0 ? "Tahun $f_tahun" : "");
    }

    if ($f_tahun > 0) {
        $where[] = "YEAR(p.tanggal) = '$f_tahun'";
        if (empty($periode_teks)) {
            $periode_teks = "Tahun $f_tahun";
        }
    }
}

if (empty($periode_teks)) {
    $periode_teks = "Semua Riwayat";
}

$where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Query data permintaan bergabung dengan master stok_barang
$query = "SELECT p.*, s.nama_barang, s.satuan, s.kategori, s.jumlah_stok 
          FROM permintaan_barang p 
          LEFT JOIN stok_barang s ON p.kode_barang = s.kode_barang 
          $where_sql 
          ORDER BY s.kategori ASC, s.nama_barang ASC, p.id ASC";
$res = mysqli_query($conn, $query);

// ==========================================
// 2. LOGIKA KALKULASI PENGELOMPOKAN BARANG
// ==========================================
$kalkulasi_barang = [];
$grand_total_qty = 0;
$pengajuan_terlibat = [];

while ($row = mysqli_fetch_assoc($res)) {
    $kb   = $row['kode_barang'];
    $qty  = (int)$row['jumlah'];
    $grand_total_qty += $qty;
    $pengajuan_terlibat[$row['kode_pengajuan'] ?? $row['id']] = true;

    if (!isset($kalkulasi_barang[$kb])) {
        $kalkulasi_barang[$kb] = [
            'kode_barang'  => $kb,
            'nama_barang'  => $row['nama_barang'] ?? $kb,
            'kategori'     => $row['kategori'] ?? 'Umum',
            'satuan'       => $row['satuan'] ?? 'Unit',
            'stok_gudang'  => (int)$row['jumlah_stok'],
            'total_qty'    => 0,
            'rincian'      => []
        ];
    }

    $kalkulasi_barang[$kb]['total_qty'] += $qty;
    $kalkulasi_barang[$kb]['rincian'][] = [
        'nama_pemohon' => $row['nama_pemohon'],
        'unit_kerja'   => $row['unit_kerja'],
        'qty'          => $qty,
        'satuan'       => $row['satuan'] ?? 'Unit',
        'keterangan'   => $row['keterangan'] ?? ''
    ];
}

// Logo UNEJ Base64
$logo_path = __DIR__ . '/assets/img/unej.png';
$logo_base64 = '';
if (file_exists($logo_path)) {
    $logo_data = file_get_contents($logo_path);
    $logo_base64 = 'data:image/png;base64,' . base64_encode($logo_data);
} else {
    $logo_base64 = 'assets/img/unej.png';
}

$no_dokumen = "KALK-VEN-" . date('Ymd') . "-" . str_pad(count($kalkulasi_barang), 3, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalkulasi Pengadaan Barang ke Vendor - <?= $no_dokumen; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 18mm 15mm 18mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 10.5pt;
            line-height: 1.45;
            color: #000000;
            background: #f1f5f9;
            margin: 0;
            padding: 20px;
        }

        .document-wrapper {
            max-width: 860px;
            margin: 0 auto;
            background: #ffffff;
            padding: 40px 45px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-radius: 6px;
        }

        /* Toolbar Aksi Atas Layar */
        .no-print {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
            flex-wrap: wrap;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            padding: 8px 16px;
            font-family: Arial, sans-serif;
            font-size: 13px;
            font-weight: 600;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s;
        }

        .btn-print { background-color: #059669; color: #ffffff; }
        .btn-print:hover { background-color: #047857; }
        .btn-close-page { background-color: #E2E8F0; color: #334155; }
        .btn-close-page:hover { background-color: #CBD5E1; }

        /* KOP SURAT RESMI UNEJ */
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
            font-size: 10.5pt;
            font-weight: bold;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            margin: 0;
            line-height: 1.25;
        }

        .kop-univ {
            font-size: 13.5pt;
            font-weight: bold;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            margin: 3px 0;
            line-height: 1.2;
        }

        .kop-sub {
            font-size: 10.5pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin: 2px 0;
            line-height: 1.2;
        }

        .kop-alamat {
            font-size: 8.5pt;
            margin: 0;
            line-height: 1.35;
        }

        .kop-garis {
            border-top: 3px solid #000000;
            border-bottom: 1px solid #000000;
            height: 3px;
            margin: 8px 0 18px 0;
        }

        /* JUDUL FORMULIR */
        .judul-surat {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 0 0 3px 0;
            letter-spacing: 0.5px;
        }

        .nomor-surat {
            text-align: center;
            font-size: 10pt;
            margin-bottom: 18px;
            font-weight: 600;
        }

        /* METADATA INFORMASI */
        table.tbl-meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 10pt;
        }

        table.tbl-meta td {
            padding: 2.5px 4px;
            vertical-align: top;
        }

        /* TABEL KALKULASI BARANG */
        table.tbl-kalkulasi {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 20px 0;
            font-size: 9.5pt;
        }

        table.tbl-kalkulasi th, 
        table.tbl-kalkulasi td {
            border: 1px solid #000000;
            padding: 6px 7px;
        }

        table.tbl-kalkulasi thead th {
            background-color: #f3f4f6;
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 9pt;
            letter-spacing: 0.2px;
        }

        table.tbl-kalkulasi tfoot td {
            font-weight: bold;
            background-color: #fafafa;
        }

        .badge-kategori-print {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 3px;
            border: 1px solid #94a3b8;
            font-size: 8pt;
            font-weight: 600;
            color: #334155;
            background: #f8fafc;
        }

        .rincian-pemohon-text {
            font-size: 8pt;
            color: #475569;
            line-height: 1.35;
        }

        /* TANDA TANGAN DUA PIHAK (VENDOR & UNEJ) */
        .ttd-section {
            width: 100%;
            margin-top: 30px;
            display: table;
            table-layout: fixed;
            page-break-inside: avoid;
        }

        .ttd-col {
            display: table-cell;
            text-align: center;
            width: 50%;
            vertical-align: top;
            padding: 0 20px;
        }

        .ttd-space {
            height: 75px;
        }

        .ttd-nama {
            font-weight: bold;
            text-decoration: underline;
        }

        /* MEDIA CETAK */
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

            table.tbl-kalkulasi thead th {
                background-color: #e5e7eb !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

<div class="document-wrapper">

    <!-- TOOLBAR AKSI (HANYA DITAMPILKAN DI BROWSER) -->
    <div class="no-print">
        <div style="font-family: Arial, sans-serif; font-size: 13px; color: #475569;">
            <i class="fa-solid fa-file-invoice text-success me-1"></i>
            Kalkulasi Kebutuhan Barang: <b><?= count($kalkulasi_barang); ?> Macam Item</b> (<b><?= $grand_total_qty; ?> Unit</b>)
        </div>
        <div style="display: flex; gap: 8px;">
            <button type="button" class="btn-action btn-print" onclick="window.print()">
                <i class="fa-solid fa-print me-1.5" style="margin-right: 6px;"></i> Cetak Dokumen / Simpan PDF
            </button>
            <button type="button" class="btn-action btn-close-page" onclick="window.close()">
                <i class="fa-solid fa-xmark me-1.5" style="margin-right: 6px;"></i> Tutup
            </button>
        </div>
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
    <div class="judul-surat">REKAPITULASI KALKULASI PENGADAAN BARANG (KE PIHAK VENDOR)</div>
    <div class="nomor-surat">Nomor Dokumen: <?= htmlspecialchars($no_dokumen); ?></div>

    <!-- METADATA DOKUMEN -->
    <table class="tbl-meta">
        <tr>
            <td style="width: 170px;">Periode / Filter Dokumen</td>
            <td style="width: 15px;">:</td>
            <td style="font-weight: bold;"><?= htmlspecialchars($periode_teks); ?></td>
            <td style="width: 140px;">Status Kebutuhan</td>
            <td style="width: 15px;">:</td>
            <td style="font-weight: bold; color: #059669;">TELAH DISETUJUI (DI-ACC)</td>
        </tr>
        <tr>
            <td>Unit Penerbit Dokumen</td>
            <td>:</td>
            <td>Bagian Umum & Rumah Tangga UNEJ</td>
            <td>Total Jenis Barang</td>
            <td>:</td>
            <td style="font-weight: bold;"><?= count($kalkulasi_barang); ?> Macam Item Barang</td>
        </tr>
        <tr>
            <td>Tujuan Pengajuan</td>
            <td>:</td>
            <td style="font-style: italic;">Pihak Vendor / Rekanan Penyedia Pengadaan Barang</td>
            <td>Total Kuantitas</td>
            <td>:</td>
            <td style="font-weight: bold; font-size: 11pt;"><?= $grand_total_qty; ?> Unit</td>
        </tr>
    </table>

    <div style="margin-top: 12px; margin-bottom: 6px; font-weight: bold; font-size: 10pt;">
        Daftar Kalkulasi & Akumulasi Kebutuhan Barang yang Telah di-ACC:
    </div>

    <!-- TABEL KALKULASI PENGELOMPOKAN BARANG -->
    <table class="tbl-kalkulasi">
        <thead>
            <tr>
                <th style="width: 32px;">No</th>
                <th style="width: 80px;">Kode</th>
                <th>Nama Barang / Spesifikasi</th>
                <th style="width: 130px;">Kategori</th>
                <th style="width: 80px;">Total Qty</th>
                <th style="width: 55px;">Satuan</th>
                <th>Rincian Pemohon & Unit Alokasi</th>
                <th style="width: 75px;">Cek Vendor</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            if (count($kalkulasi_barang) > 0):
                $no_urut = 1;
                foreach ($kalkulasi_barang as $item): 
            ?>
            <tr>
                <td style="text-align: center; font-weight: bold;"><?= $no_urut++; ?></td>
                <td style="text-align: center; font-family: monospace; font-size: 8.5pt;">
                    <?= htmlspecialchars($item['kode_barang']); ?>
                </td>
                <td style="font-weight: 600;">
                    <?= htmlspecialchars($item['nama_barang']); ?>
                </td>
                <td style="text-align: center;">
                    <span class="badge-kategori-print">
                        <?= htmlspecialchars($item['kategori']); ?>
                    </span>
                </td>
                <td style="text-align: center; font-weight: bold; font-size: 11pt; background-color: #f8fafc;">
                    <?= $item['total_qty']; ?>
                </td>
                <td style="text-align: center;">
                    <?= htmlspecialchars($item['satuan']); ?>
                </td>
                <td>
                    <div class="rincian-pemohon-text">
                        <?php 
                        $rincian_parts = [];
                        foreach ($item['rincian'] as $r) {
                            $rincian_parts[] = "<b>" . htmlspecialchars($r['nama_pemohon']) . "</b> (" . htmlspecialchars($r['unit_kerja']) . "): <b>{$r['qty']}</b> {$r['satuan']}";
                        }
                        echo implode('<br>', $rincian_parts);
                        ?>
                    </div>
                </td>
                <td style="text-align: center; color: #94a3b8; font-size: 8pt;">
                    [ &nbsp; &nbsp; ]
                </td>
            </tr>
            <?php 
                endforeach;
            else:
            ?>
            <tr>
                <td colspan="8" style="text-align: center; padding: 25px; color: #64748b; font-style: italic;">
                    Tidak ditemukan data barang berstatus disetujui (ACC) pada filter <b><?= htmlspecialchars($periode_teks); ?></b>.
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" style="text-align: right; padding-right: 10px;">
                    TOTAL AKUMULASI PENGADAAN KE VENDOR:
                </td>
                <td style="text-align: center; font-size: 12pt; font-weight: bold; background-color: #f1f5f9;">
                    <?= $grand_total_qty; ?>
                </td>
                <td colspan="3" style="font-size: 9pt;">
                    (Terdiri dari <b><?= count($kalkulasi_barang); ?></b> Macam Jenis Barang)
                </td>
            </tr>
        </tfoot>
    </table>

    <!-- KETERANGAN RESMI -->
    <div style="font-size: 8.5pt; color: #475569; margin-top: 15px; line-height: 1.4; border-left: 3px solid #059669; padding-left: 8px;">
        * <i>Dokumen ini merupakan rekapitulasi kalkulasi resmi barang yang telah disetujui (di-ACC) untuk diajukan ke pihak penyedia (vendor). Mohon pihak vendor menyiapkan dan melengkapi barang sesuai spesifikasi, jumlah akumulasi, dan batas waktu yang disepakati bersama.</i>
    </div>

    <!-- TANDA TANGAN DUA PIHAK: PIHAK VENDOR & BAGIAN UMUM UNEJ -->
    <div class="ttd-section">
        <div class="ttd-col">
            <div>Diterima & Disetujui Oleh,</div>
            <div style="font-weight: bold;">Pihak Vendor / Rekanan Penyedia</div>
            <div class="ttd-space"></div>
            <div class="ttd-nama">( .................................................... )</div>
            <div style="font-size: 9pt; color: #475569;">Tanda Tangan & Cap Perusahaan</div>
        </div>
        <div class="ttd-col">
            <div>Jember, <?= date('d') . ' ' . $daftar_bulan_indo[(int)date('m')] . ' ' . date('Y'); ?></div>
            <div style="font-weight: bold;">Bagian Umum & Rumah Tangga UNEJ</div>
            <div class="ttd-space"></div>
            <div class="ttd-nama">( .................................................... )</div>
            <div style="font-size: 9pt; color: #475569;">Petugas Pengadaan / Penanggung Jawab</div>
        </div>
    </div>

</div>

</body>
</html>
