<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

if (file_exists('config/db.php')) { include 'config/db.php'; } 
elseif (file_exists('db.php')) { include 'db.php'; }

$id = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : '';
$q_header = mysqli_query($conn, "SELECT * FROM serah_terima_internal WHERE id = '$id'");
$data = mysqli_fetch_assoc($q_header);

if (!$data) {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'><h3>Data BAST tidak ditemukan.</h3><a href='index.php?page=bast_internal'>Kembali</a></div>");
}

// Ambil NIP dan Jabatan Penyerah & Penerima dari Master Pegawai
$q_peg1 = mysqli_query($conn, "SELECT nik, jabatan FROM pegawai WHERE nama_pegawai = '{$data['nama_penyerah']}'");
$d_peg1 = mysqli_fetch_assoc($q_peg1);
$jab_penyerah = !empty($d_peg1['jabatan']) ? $d_peg1['jabatan'] : 'Petugas Inventaris / Rumah Tangga';
$nip_penyerah = !empty($d_peg1['nik']) ? $d_peg1['nik'] : '-';

$q_peg2 = mysqli_query($conn, "SELECT nik, jabatan FROM pegawai WHERE nama_pegawai = '{$data['nama_penerima']}'");
$d_peg2 = mysqli_fetch_assoc($q_peg2);
$jab_penerima = !empty($d_peg2['jabatan']) ? $d_peg2['jabatan'] : (!empty($data['unit_kerja']) ? $data['unit_kerja'] : 'Pegawai Penerima');
$nip_penerima = !empty($d_peg2['nik']) ? $d_peg2['nik'] : '-';

// Konversi Tanggal ke Bahasa Indonesia
$daftar_bulan_indo = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$tgl_ts   = strtotime($data['tanggal']);
$hari_tgl = date('d', $tgl_ts);
$bln_tgl  = $daftar_bulan_indo[date('m', $tgl_ts)] ?? date('F', $tgl_ts);
$thn_tgl  = date('Y', $tgl_ts);

// Ambil Logo UNEJ sebagai Base64 agar selalu tampil tajam & tidak pecah saat cetak
$logo_path = __DIR__ . '/assets/img/unej.png';
$logo_base64 = '';
if (file_exists($logo_path)) {
    $logo_data = file_get_contents($logo_path);
    $logo_base64 = 'data:image/png;base64,' . base64_encode($logo_data);
} else {
    $logo_base64 = 'assets/img/unej.png';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BAST - <?= htmlspecialchars($data['kode_bast']); ?></title>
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

        /* Toolbar Aksi Atas Layar (Hanya Muncul di Layar Browser) */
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

        .btn-print { background-color: #047857; color: #ffffff; }
        .btn-print:hover { background-color: #065F46; }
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

        .kop-alamat {
            font-size: 9pt;
            margin: 0;
            line-height: 1.35;
        }

        /* Garis Ganda Standar Kop Surat Resmi Pemerintah */
        .kop-garis {
            border-top: 3px solid #000000;
            border-bottom: 1px solid #000000;
            height: 3px;
            margin: 8px 0 20px 0;
        }

        /* JUDUL DAN NOMOR SURAT */
        .judul-surat {
            text-align: center;
            font-size: 12.5pt;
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
        }

        /* ISI DOKUMEN */
        .paragraf-pembuka {
            text-align: justify;
            margin-bottom: 12px;
            text-indent: 0;
        }

        table.tbl-pihak {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 11pt;
        }

        table.tbl-pihak td {
            padding: 2px 4px;
            vertical-align: top;
        }

        /* TABEL DAFTAR BARANG YANG DISERAHKAN */
        table.tbl-barang {
            width: 100%;
            border-collapse: collapse;
            margin: 16px 0 20px 0;
            font-size: 10.5pt;
        }

        table.tbl-barang th, 
        table.tbl-barang td {
            border: 1px solid #000000;
            padding: 7px 9px;
        }

        table.tbl-barang thead th {
            background-color: #f3f4f6;
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 10pt;
            letter-spacing: 0.2px;
        }

        table.tbl-barang tfoot td {
            font-weight: bold;
            background-color: #fafafa;
        }

        /* TANDA TANGAN (TTD) PARA PIHAK */
        .ttd-section {
            width: 100%;
            margin-top: 35px;
            display: table;
            table-layout: fixed;
            page-break-inside: avoid;
        }

        .ttd-col {
            display: table-cell;
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 15px;
        }

        .ttd-col p {
            margin: 2px 0;
        }

        .ttd-space {
            height: 75px;
        }

        .ttd-nama {
            font-weight: bold;
            text-decoration: underline;
            font-size: 11pt;
        }

        .ttd-nip {
            font-size: 10pt;
            color: #111827;
            margin-top: 1px !important;
        }

        .ttd-jabatan {
            font-size: 10pt;
            color: #374151;
            margin-top: 1px !important;
        }

        /* CETAK PRINT MEDIA STYLES */
        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .document-wrapper {
                box-shadow: none !important;
                padding: 0 !important;
                max-width: 100% !important;
                border-radius: 0 !important;
            }

            .no-print {
                display: none !important;
            }

            table.tbl-barang th {
                background-color: #f3f4f6 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    <div class="document-wrapper">
        <!-- TOOLBAR AKSI (Hanya tampil di browser) -->
        <div class="no-print">
            <button onclick="window.print()" class="btn-action btn-print">
                <i class="fa-solid fa-print me-2"></i> Cetak / Simpan PDF
            </button>
            <button onclick="window.close()" class="btn-action btn-close-page">
                <i class="fa-solid fa-xmark me-2"></i> Tutup
            </button>
        </div>

        <!-- KOP SURAT RESMI UNIVERSITAS JEMBER -->
        <div class="kop-surat">
            <div class="kop-logo">
                <img src="<?= $logo_base64; ?>" alt="Logo UNEJ">
            </div>
            <div class="kop-text">
                <h2 class="kop-kementerian">KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI</h2>
                <h1 class="kop-univ">UNIVERSITAS JEMBER</h1>
                <p class="kop-alamat">Jalan Kalimantan 37 - Kampus Tegal Boto, Jember 68121</p>
                <p class="kop-alamat">Telepon 0331-330224, 335055 &bull; Laman : www.unej.ac.id</p>
            </div>
        </div>
        <div class="kop-garis"></div>

        <!-- JUDUL & NOMOR DOKUMEN BAST -->
        <div class="judul-surat">BERITA ACARA SERAH TERIMA BARANG</div>
        <div class="nomor-surat">Nomor: <b><?= htmlspecialchars($data['kode_bast']); ?></b></div>

        <!-- KALIMAT PEMBUKA -->
        <div class="paragraf-pembuka">
            Pada hari ini, tanggal <b><?= $hari_tgl; ?></b> bulan <b><?= $bln_tgl; ?></b> tahun <b><?= $thn_tgl; ?></b>, kami yang bertanda tangan di bawah ini:
        </div>

        <!-- PIHAK PERTAMA (YANG MENYERAHKAN) -->
        <table class="tbl-pihak">
            <tr>
                <td style="width: 25px;">1.</td>
                <td style="width: 140px;">Nama</td>
                <td style="width: 12px;">:</td>
                <td><b><?= htmlspecialchars($data['nama_penyerah']); ?></b></td>
            </tr>
            <?php if (!empty($nip_penyerah) && $nip_penyerah !== '-'): ?>
            <tr>
                <td></td>
                <td>NIP / NIK</td>
                <td>:</td>
                <td><?= htmlspecialchars($nip_penyerah); ?></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td></td>
                <td>Jabatan / Unit</td>
                <td>:</td>
                <td><?= htmlspecialchars($jab_penyerah); ?></td>
            </tr>
            <tr>
                <td></td>
                <td colspan="3" style="padding-top: 4px;">
                    Selanjutnya disebut sebagai <b>PIHAK PERTAMA</b> (Yang Menyerahkan).
                </td>
            </tr>
        </table>

        <!-- PIHAK KEDUA (YANG MENERIMA) -->
        <table class="tbl-pihak" style="margin-top: 10px;">
            <tr>
                <td style="width: 25px;">2.</td>
                <td style="width: 140px;">Nama</td>
                <td style="width: 12px;">:</td>
                <td><b><?= htmlspecialchars($data['nama_penerima']); ?></b></td>
            </tr>
            <?php if (!empty($nip_penerima) && $nip_penerima !== '-'): ?>
            <tr>
                <td></td>
                <td>NIP / NIK</td>
                <td>:</td>
                <td><?= htmlspecialchars($nip_penerima); ?></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td></td>
                <td>Jabatan / Unit</td>
                <td>:</td>
                <td><?= htmlspecialchars($jab_penerima); ?></td>
            </tr>
            <tr>
                <td></td>
                <td colspan="3" style="padding-top: 4px;">
                    Selanjutnya disebut sebagai <b>PIHAK KEDUA</b> (Yang Menerima).
                </td>
            </tr>
        </table>

        <div class="paragraf-pembuka" style="margin-top: 14px;">
            PIHAK PERTAMA telah menyerahkan barang kepada PIHAK KEDUA dalam kondisi baik, lengkap, dan baru. PIHAK KEDUA telah memeriksa serta menerima barang tersebut dengan rincian daftar inventaris sebagai berikut:
        </div>

        <!-- TABEL DAFTAR BARANG YANG DISERAHKAN -->
        <table class="tbl-barang">
            <thead>
                <tr>
                    <th style="width: 6%;">No</th>
                    <th style="width: 20%;">Kode Barang</th>
                    <th style="width: 50%;">Nama Barang / Uraian Spesifikasi</th>
                    <th style="width: 10%;">Qty</th>
                    <th style="width: 14%;">Satuan</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                $total_qty = 0;
                $q_det = mysqli_query($conn, "SELECT d.*, s.nama_barang, s.spesifikasi, s.satuan 
                                              FROM serah_terima_internal_detail d 
                                              JOIN stok_barang s ON d.kode_barang = s.kode_barang 
                                              WHERE d.id_st = '$id'
                                              ORDER BY d.id ASC");
                $jml_item = mysqli_num_rows($q_det);
                while ($det = mysqli_fetch_array($q_det)):
                    $total_qty += (int)$det['qty'];
                ?>
                <tr>
                    <td style="text-align: center; vertical-align: top;"><?= $no++; ?></td>
                    <td style="text-align: center; vertical-align: top; font-family: monospace; font-size: 10pt; font-weight: 600;">
                        <?= htmlspecialchars($det['kode_barang']); ?>
                    </td>
                    <td style="vertical-align: top;">
                        <div style="font-weight: bold; color: #000;"><?= htmlspecialchars($det['nama_barang']); ?></div>
                        <?php if (!empty($det['spesifikasi'])): ?>
                            <div style="font-size: 9.5pt; color: #4b5563; margin-top: 2px;">
                                <?= nl2br(htmlspecialchars($det['spesifikasi'])); ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td style="text-align: center; vertical-align: top; font-weight: bold;">
                        <?= number_format($det['qty'], 0, ',', '.'); ?>
                    </td>
                    <td style="text-align: center; vertical-align: top;">
                        <?= htmlspecialchars($det['satuan']); ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($jml_item === 0): ?>
                <tr>
                    <td colspan="5" style="text-align: center; padding: 20px; color: #6b7280;">Tidak ada rincian item barang.</td>
                </tr>
                <?php endif; ?>
            </tbody>
            <?php if ($jml_item > 0): ?>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align: right; padding-right: 15px;">Total Barang yang Diserahterimakan:</td>
                    <td style="text-align: center;"><?= number_format($total_qty, 0, ',', '.'); ?></td>
                    <td style="text-align: center;">Item</td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>

        <!-- PENUTUP -->
        <div class="paragraf-pembuka" style="margin-top: 15px;">
            Demikian Berita Acara Serah Terima Barang ini dibuat dengan sebenarnya dalam rangkap secukupnya untuk dapat dipergunakan sebagaimana mestinya.
        </div>

        <!-- TANDA TANGAN PARA PIHAK -->
        <div class="ttd-section">
            <div class="ttd-col">
                <p>Yang Menerima,</p>
                <p><b>PIHAK KEDUA</b></p>
                <div class="ttd-space"></div>
                <p class="ttd-nama"><?= htmlspecialchars($data['nama_penerima']); ?></p>
                <?php if (!empty($nip_penerima) && $nip_penerima !== '-'): ?>
                    <p class="ttd-nip">NIP/NIK. <?= htmlspecialchars($nip_penerima); ?></p>
                <?php endif; ?>
                <p class="ttd-jabatan"><?= htmlspecialchars($jab_penerima); ?></p>
            </div>
            <div class="ttd-col">
                <p>Yang Menyerahkan,</p>
                <p><b>PIHAK PERTAMA</b></p>
                <div class="ttd-space"></div>
                <p class="ttd-nama"><?= htmlspecialchars($data['nama_penyerah']); ?></p>
                <?php if (!empty($nip_penyerah) && $nip_penyerah !== '-'): ?>
                    <p class="ttd-nip">NIP/NIK. <?= htmlspecialchars($nip_penyerah); ?></p>
                <?php endif; ?>
                <p class="ttd-jabatan"><?= htmlspecialchars($jab_penyerah); ?></p>
            </div>
        </div>
    </div>

</body>
</html>
