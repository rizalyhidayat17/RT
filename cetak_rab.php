<?php
session_start();
if (!isset($_SESSION['login'])) {
    die("Akses ditolak. Silakan login terlebih dahulu.");
}

if (file_exists('config/db.php')) {
    include 'config/db.php';
} elseif (file_exists('db.php')) {
    include 'db.php';
} else {
    die("Error: File koneksi database (db.php) tidak ditemukan!");
}

if (!isset($_GET['id'])) {
    die("ID RAB tidak ditemukan!");
}

$id_rab = (int)$_GET['id'];
$format = $_GET['format'] ?? 'print';

// Ambil Data Header RAB
$q_rab = mysqli_query($conn, "SELECT * FROM rab WHERE id = '$id_rab'");
$rab = mysqli_fetch_assoc($q_rab);

if (!$rab) {
    die("Data RAB tidak ditemukan!");
}

// Helper Generator Abjad Excel (A..Z, AA..ZZ)
function get_excel_col($num) {
    $s = '';
    $n = $num + 1;
    while ($n > 0) {
        $rem = ($n - 1) % 26;
        $s = chr(65 + $rem) . $s;
        $n = (int)(($n - 1) / 26);
    }
    return $s;
}

// Helper Terbilang Bahasa Indonesia
function terbilang($angka) {
    $angka = (int)round(abs((float)$angka));
    $bilangan = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
    $hasil = '';

    if ($angka < 12) {
        $hasil = $bilangan[$angka];
    } elseif ($angka < 20) {
        $hasil = terbilang($angka - 10) . ' Belas';
    } elseif ($angka < 100) {
        $hasil = terbilang((int)($angka / 10)) . ' Puluh ' . terbilang($angka % 10);
    } elseif ($angka < 200) {
        $hasil = 'Seratus ' . terbilang($angka - 100);
    } elseif ($angka < 1000) {
        $hasil = terbilang((int)($angka / 100)) . ' Ratus ' . terbilang($angka % 100);
    } elseif ($angka < 2000) {
        $hasil = 'Seribu ' . terbilang($angka - 1000);
    } elseif ($angka < 1000000) {
        $hasil = terbilang((int)($angka / 1000)) . ' Ribu ' . terbilang($angka % 1000);
    } elseif ($angka < 1000000000) {
        $hasil = terbilang((int)($angka / 1000000)) . ' Juta ' . terbilang($angka % 1000000);
    } elseif ($angka < 1000000000000) {
        $hasil = terbilang((int)($angka / 1000000000)) . ' Miliar ' . terbilang($angka % 1000000000);
    } else {
        $hasil = 'Jumlah Terlalu Besar';
    }

    return trim(preg_replace('/\s+/', ' ', $hasil));
}

// Ambil Logo UNEJ sebagai Base64
$logo_path = __DIR__ . '/assets/img/unej.png';
if (!file_exists($logo_path)) {
    $logo_path = 'assets/img/unej.png';
}
$logo_base64 = '';
if (file_exists($logo_path)) {
    $logo_data = file_get_contents($logo_path);
    $logo_base64 = 'data:image/png;base64,' . base64_encode($logo_data);
}

// Ambil Data Item & Grouping per Unit Kerja
$q_items = mysqli_query($conn, "
    SELECT d.*, 
           COALESCE(NULLIF(d.nama_barang, ''), s.nama_barang, 'Barang') AS final_nama_barang,
           COALESCE(NULLIF(d.satuan, ''), s.satuan, '-') AS final_satuan,
           COALESCE(NULLIF(d.unit_kerja, ''), 'Kantor Pusat') AS final_unit_kerja
    FROM rab_detail d
    LEFT JOIN stok_barang s ON d.kode_barang = s.kode_barang
    WHERE d.id_rab = '$id_rab'
    ORDER BY d.id ASC
");

$grouped_items = [];
$total_kalkulasi = 0;
while ($row = mysqli_fetch_assoc($q_items)) {
    $uk = !empty($row['final_unit_kerja']) ? $row['final_unit_kerja'] : 'Kantor Pusat';
    $grouped_items[$uk][] = $row;
    $total_kalkulasi += (float)$row['total_harga'];
}

$grand_total_final = ($total_kalkulasi > 0) ? $total_kalkulasi : (float)$rab['grand_total'];

// Setup Ekspor Excel jika diminta
if ($format === 'excel') {
    $safe_code = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $rab['kode_rab']);
    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=HPS_RAB_{$safe_code}.xls");
    header("Pragma: no-cache");
    header("Expires: 0");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HPS / RAB - <?= htmlspecialchars($rab['kode_rab']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm 15mm 15mm;
        }
        body {
            font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
            color: #111827;
            background: #f8fafc;
            margin: 0;
            padding: 20px;
            font-size: 9.5pt;
            line-height: 1.35;
        }
        .container-print {
            max-width: 950px;
            margin: 0 auto;
            background: #ffffff;
            padding: 30px 35px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border-radius: 8px;
        }

        /* Tombol Aksi Layar (Disembunyikan saat cetak) */
        .no-print {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e2e8f0;
        }
        .btn-action {
            display: inline-flex;
            align-items: center;
            padding: 9px 18px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: none;
            transition: all 0.2s;
        }
        .btn-print { background-color: #15803D; color: white; }
        .btn-print:hover { background-color: #166534; color: white; }
        .btn-excel { background-color: #0284C7; color: white; }
        .btn-excel:hover { background-color: #0369A1; color: white; }
        .btn-close-win { background-color: #E2E8F0; color: #334155; }
        .btn-close-win:hover { background-color: #CBD5E1; }

        /* KOP SURAT RESMI UNIVERSITAS JEMBER SESUAI LAMPIRAN GAMBAR */
        .kop-surat {
            display: flex;
            align-items: center;
            margin-bottom: 6px;
            padding-bottom: 4px;
        }
        .kop-logo {
            width: 105px;
            text-align: center;
            flex-shrink: 0;
        }
        .kop-logo img {
            max-height: 85px;
            max-width: 95px;
            object-fit: contain;
        }
        .kop-text {
            flex-grow: 1;
            text-align: center;
            padding-right: 35px;
        }
        .kop-kementerian {
            font-size: 11pt;
            font-weight: 600;
            letter-spacing: 0.3px;
            color: #000;
            line-height: 1.25;
            text-transform: uppercase;
        }
        .kop-univ {
            font-size: 14pt;
            font-weight: 800;
            color: #000;
            letter-spacing: 0.8px;
            margin: 3px 0 3px 0;
            text-transform: uppercase;
        }
        .kop-alamat {
            font-size: 8.5pt;
            color: #000;
            line-height: 1.35;
        }
        .kop-garis {
            border-top: 3px solid #000000;
            border-bottom: 1px solid #000000;
            height: 3px;
            margin-bottom: 18px;
        }

        /* HEADER DOKUMEN */
        .doc-header-box {
            text-align: center;
            margin-bottom: 18px;
        }
        .doc-title {
            font-size: 12.5pt;
            font-weight: 800;
            color: #000;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .doc-subtitle {
            font-size: 10.5pt;
            font-weight: 700;
            color: #15803D;
            margin-top: 2px;
        }

        /* TABEL METADATA PENGADAAN */
        .table-meta-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 9pt;
            background: #F8FAFC;
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            overflow: hidden;
        }
        .table-meta-box td {
            padding: 6px 12px;
            vertical-align: top;
            border-bottom: 1px solid #E2E8F0;
        }
        .table-meta-box td.label {
            width: 160px;
            font-weight: bold;
            color: #334155;
            background: #F1F5F9;
            border-right: 1px solid #CBD5E1;
        }
        .table-meta-box td.val {
            color: #0F172A;
            font-weight: 500;
        }

        /* TABEL HPS ITEM UTAMA */
        .table-hps {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            font-size: 8.5pt;
            page-break-inside: auto;
        }
        .table-hps tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }
        .table-hps th, .table-hps td {
            border: 1px solid #94A3B8;
            padding: 5px 6px;
            vertical-align: middle;
        }
        
        /* Baris Header Unit Kerja */
        .tr-unit-header th {
            background-color: #2E7D32 !important;
            color: #FFFFFF !important;
            font-weight: 800;
            font-size: 9.5pt;
            text-align: left;
            padding: 7px 10px;
            letter-spacing: 0.3px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* Baris Kolom Header */
        .tr-col-header th {
            background-color: #E2EFDA !important;
            color: #0F172A !important;
            text-align: center;
            font-weight: bold;
            font-size: 8.5pt;
            padding: 6px 4px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* Zebra Striping */
        .table-hps tbody tr:nth-child(even) {
            background-color: #F8FAFC;
        }

        /* Subtotal Baris per Unit Kerja */
        .tr-subtotal td {
            background-color: #E8F5E9 !important;
            font-weight: 800;
            color: #14532D;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* BARIS GRAND TOTAL LANGSUNG */
        .tr-grandtotal td {
            background-color: #E2EFDA !important;
            color: #0F172A !important;
            font-weight: 900;
            font-size: 10.5pt;
            padding: 8px 10px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .terbilang-box {
            background: #F1F5F9;
            border: 1px dashed #64748B;
            border-radius: 6px;
            padding: 8px 12px;
            margin-top: 6px;
            font-size: 8.5pt;
            color: #1E293B;
        }

        /* TANDA TANGAN RESMI */
        .table-ttd {
            width: 100%;
            margin-top: 30px;
            border-collapse: collapse;
            font-size: 9.5pt;
            page-break-inside: avoid;
        }
        .table-ttd td {
            border: none;
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 15px;
        }

        @media print {
            body { 
                background: #ffffff; 
                padding: 0; 
                margin: 0;
            }
            .no-print { display: none !important; }
            .container-print { 
                max-width: 100%; 
                width: 100%; 
                box-shadow: none; 
                padding: 0; 
                border-radius: 0;
            }
            .table-hps { font-size: 8pt; }
            .table-hps th, .table-hps td { padding: 4px 5px; }
            .tr-unit-header th {
                background-color: #2E7D32 !important;
                color: #FFFFFF !important;
            }
            .tr-grandtotal td {
                background-color: #E2EFDA !important;
                color: #0F172A !important;
            }
        }
    </style>
</head>
<body>

    <div class="container-print">
        
        <?php if ($format !== 'excel'): ?>
        <div class="no-print">
            <button onclick="window.print()" class="btn-action btn-print">
                <i class="fa-solid fa-print me-2"></i> Cetak Dokumen / Simpan PDF
            </button>
            <a href="cetak_rab.php?id=<?= $id_rab; ?>&format=excel" class="btn-action btn-excel">
                <i class="fa-solid fa-file-excel me-2"></i> Ekspor ke Excel (.xls)
            </a>
            <button onclick="window.close()" class="btn-action btn-close-win">
                <i class="fa-solid fa-xmark me-1"></i> Tutup
            </button>
        </div>
        <?php endif; ?>

        <!-- KOP SURAT RESMI UNIVERSITAS JEMBER SESUAI LAMPIRAN GAMBAR -->
        <div class="kop-surat">
            <div class="kop-logo">
                <?php if (!empty($logo_base64)): ?>
                    <img src="<?= $logo_base64; ?>" alt="Logo Universitas Jember">
                <?php else: ?>
                    <img src="assets/img/unej.png" alt="Logo Universitas Jember" onerror="this.style.display='none'">
                <?php endif; ?>
            </div>
            <div class="kop-text">
                <div class="kop-kementerian">
                    KEMENTERIAN PENDIDIKAN TINGGI,<br>
                    SAINS, DAN TEKNOLOGI
                </div>
                <div class="kop-univ">UNIVERSITAS JEMBER</div>
                <div class="kop-alamat">
                    Jalan Kalimantan 37 - Kampus Tegal Boto, Jember 68121<br>
                    Telepon 0331-330224, 335055<br>
                    Laman : <i>unej.ac.id</i>
                </div>
            </div>
        </div>
        <div class="kop-garis"></div>

        <!-- JUDUL DOKUMEN (FLEKSIBEL SESUAI INPUT PENGGUNA) -->
        <div class="doc-header-box">
            <div class="doc-title"><?= !empty($rab['judul_dokumen']) ? htmlspecialchars($rab['judul_dokumen']) : 'HARGA PERKIRAAN SENDIRI (HPS) / RENCANA ANGGARAN BIAYA (RAB)'; ?></div>
            <?php 
            $subjudul_display = !empty($rab['subjudul_dokumen']) ? $rab['subjudul_dokumen'] : ('PENGADAAN TAHUN ' . (!empty($rab['tahun_anggaran']) ? $rab['tahun_anggaran'] : '2026'));
            if (!empty($subjudul_display)):
            ?>
                <div class="doc-subtitle"><?= htmlspecialchars($subjudul_display); ?></div>
            <?php endif; ?>
        </div>

        <!-- METADATA PENGADAAN (STATUS PPN TELAH DIHILANGKAN SESUAI PERMINTAAN) -->
        <table class="table-meta-box">
            <tr>
                <td class="label">KODE DOKUMEN</td>
                <td class="val" style="font-family: monospace; font-weight: bold; color: #15803D;">
                    <?= htmlspecialchars($rab['kode_rab']); ?> 
                    <span style="font-weight: normal; color: #64748B;">(Tanggal: <?= date('d/m/Y', strtotime($rab['tanggal_pengajuan'])); ?>)</span>
                </td>
            </tr>
            <tr>
                <td class="label">UNIT KERJA INDUK</td>
                <td class="val"><?= strtoupper(!empty($rab['unit_kerja']) ? htmlspecialchars($rab['unit_kerja']) : 'KANTOR PUSAT'); ?></td>
            </tr>
            <tr>
                <td class="label">KEGIATAN / PENGAJUAN</td>
                <td class="val" style="font-weight: bold;"><?= htmlspecialchars($rab['nama_kegiatan']); ?></td>
            </tr>
            <tr>
                <td class="label">URAIAN PEKERJAAN</td>
                <td class="val" style="text-transform: uppercase;">
                    <?= !empty($rab['pekerjaan']) ? nl2br(htmlspecialchars($rab['pekerjaan'])) : htmlspecialchars($rab['nama_kegiatan']); ?>
                </td>
            </tr>
        </table>

        <!-- DAFTAR ITEM BERDASARKAN UNIT KERJA (KODE TRANSAKSI DIHILANGKAN) -->
        <?php
        $abjad_idx = 0;

        foreach ($grouped_items as $nama_unit => $items):
            $huruf = get_excel_col($abjad_idx++);
            $unit_subtotal = 0;
            foreach ($items as $it_sub) {
                $unit_subtotal += (float)$it_sub['total_harga'];
            }
        ?>
        <table class="table-hps">
            <thead>
                <tr class="tr-unit-header">
                    <th colspan="6">
                        <i class="fa-solid fa-layer-group me-1"></i> UNIT <?= $huruf; ?>. <?= htmlspecialchars($nama_unit); ?>
                    </th>
                </tr>
                <tr class="tr-col-header">
                    <th style="width: 35px;">No</th>
                    <th style="width: 100px;">Tanggal</th>
                    <th>Nama Barang / Uraian</th>
                    <th style="width: 85px;">Satuan</th>
                    <th style="width: 130px;">Harga Satuan</th>
                    <th style="width: 145px;">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $item_no = 1;
                foreach ($items as $it): 
                    $tgl_display = !empty($it['tanggal_item']) ? htmlspecialchars($it['tanggal_item']) : date('d/m/Y', strtotime($rab['tanggal_pengajuan']));
                ?>
                <tr>
                    <td style="text-align: center; color: #475569;"><?= $item_no++; ?></td>
                    <td style="text-align: center;"><?= $tgl_display; ?></td>
                    <td><?= htmlspecialchars($it['final_nama_barang']); ?></td>
                    <td style="text-align: center;"><?= $it['qty']; ?> <?= htmlspecialchars($it['final_satuan']); ?></td>
                    <td style="text-align: right;">Rp <?= number_format($it['harga_satuan'], 0, ',', '.'); ?></td>
                    <td style="text-align: right; font-weight: 600;">Rp <?= number_format($it['total_harga'], 0, ',', '.'); ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="tr-subtotal">
                    <td colspan="5" style="text-align: right; font-weight: bold;">
                        Subtotal Unit <?= $huruf; ?> (<?= htmlspecialchars($nama_unit); ?>):
                    </td>
                    <td style="text-align: right; font-weight: 800; font-size: 9.5pt;">
                        Rp <?= number_format($unit_subtotal, 0, ',', '.'); ?>
                    </td>
                </tr>
            </tbody>
        </table>
        <?php endforeach; ?>

        <!-- ======================================================== -->
        <!-- JUMLAH GRAND TOTAL LANGSUNG (TANPA TABEL REKAPITULASI)   -->
        <!-- ======================================================== -->
        <table class="table-hps" style="margin-top: -6px; margin-bottom: 8px;">
            <tr class="tr-grandtotal">
                <td colspan="5" style="text-align: right; font-weight: 900; letter-spacing: 0.5px;">
                    GRAND TOTAL KESELURUHAN (HPS) :
                </td>
                <td style="width: 145px; text-align: right; font-weight: 900; font-size: 11pt; color: #15803D;">
                    Rp <?= number_format($grand_total_final, 0, ',', '.'); ?>
                </td>
            </tr>
        </table>

        <div class="terbilang-box" style="margin-bottom: 30px;">
            <b>Terbilang:</b> <i style="font-weight: bold; color: #15803D;"># <?= (!empty($grand_total_final) ? terbilang(round($grand_total_final)) : 'Nol'); ?> Rupiah #</i>
        </div>

        <!-- TANDA TANGAN RESMI DENGAN TANGGAL FLEKSIBEL -->
        <?php
        $tgl_ttd_final = !empty($rab['tanggal_ttd']) ? htmlspecialchars($rab['tanggal_ttd']) : ('Jember, ' . date('d F Y', strtotime($rab['tanggal_pengajuan'])));
        ?>
        <table class="table-ttd">
            <tr>
                <td>
                    <p style="margin: 0 0 4px 0; color: #475569;">Mengetahui,</p>
                    <p style="margin: 0; font-weight: bold; font-size: 10pt;">Wakil Koordinator</p>
                    <div style="height: 65px;"></div>
                    <p style="margin: 0; font-weight: bold; text-decoration: underline; font-size: 10pt;">
                        ( <?= !empty($rab['ttd_wakil_koordinator']) ? htmlspecialchars($rab['ttd_wakil_koordinator']) : '........................................................'; ?> )
                    </p>
                    <p style="margin: 3px 0 0 0; font-size: 9pt; color: #334155;">
                        NIP. <?= !empty($rab['nip_wakil_koordinator']) ? htmlspecialchars($rab['nip_wakil_koordinator']) : '................................................'; ?>
                    </p>
                </td>
                <td>
                    <p style="margin: 0 0 4px 0; color: #475569;"><?= $tgl_ttd_final; ?></p>
                    <p style="margin: 0; font-weight: bold; font-size: 10pt;">Kepala Bagian Umum</p>
                    <div style="height: 65px;"></div>
                    <p style="margin: 0; font-weight: bold; text-decoration: underline; font-size: 10pt;">
                        ( <?= !empty($rab['ttd_kepala_bagian']) ? htmlspecialchars($rab['ttd_kepala_bagian']) : '........................................................'; ?> )
                    </p>
                    <p style="margin: 3px 0 0 0; font-size: 9pt; color: #334155;">
                        NIP. <?= !empty($rab['nip_kepala_bagian']) ? htmlspecialchars($rab['nip_kepala_bagian']) : '................................................'; ?>
                    </p>
                </td>
            </tr>
        </table>

    </div>

</body>
</html>
