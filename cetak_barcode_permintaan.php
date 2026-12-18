<?php
session_start();

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_GET['host'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
$base_path = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
$public_url = $protocol . $host . ($base_path ? $base_path : '') . '/public_permintaan.php';

$logo_path = __DIR__ . '/assets/img/unej.png';
$logo_src = file_exists($logo_path) ? 'assets/img/unej.png' : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poster Barcode Form Permintaan Barang - Universitas Jember</title>
    <!-- Google Fonts Times & Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm 12mm 15mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #F1F5F9;
            color: #0F172A;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .no-print-bar {
            background-color: #1E293B;
            color: white;
            padding: 12px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .btn-print {
            background: #2563EB;
            color: white;
            border: none;
            padding: 8px 18px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-print:hover {
            background: #1D4ED8;
        }
        .btn-close-window {
            background: #475569;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
        }
        .page-container {
            width: 210mm;
            min-height: 297mm;
            margin: 20px auto;
            background: white;
            padding: 15mm 20mm;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 3px double #000;
            padding-bottom: 8px;
            margin-bottom: 25px;
        }
        .kop-table td {
            vertical-align: middle;
        }
        .kop-title {
            text-align: center;
            font-family: 'Times New Roman', serif;
            color: #000;
        }
        .kop-title h4 {
            margin: 0;
            font-size: 13pt;
            font-weight: normal;
            letter-spacing: 0.5px;
        }
        .kop-title h3 {
            margin: 2px 0;
            font-size: 16pt;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .kop-title h2 {
            margin: 0;
            font-size: 14pt;
            font-weight: bold;
        }
        .kop-title p {
            margin: 3px 0 0 0;
            font-size: 9pt;
            font-style: italic;
        }
        .poster-card {
            border: 2px solid #2563EB;
            border-radius: 20px;
            padding: 28px 24px;
            text-align: center;
            background: linear-gradient(180deg, #EFF6FF 0%, #FFFFFF 30%);
            margin: 10px 0;
        }
        .badge-scan {
            display: inline-block;
            background: #2563EB;
            color: white;
            font-weight: 700;
            font-size: 1.15rem;
            padding: 8px 24px;
            border-radius: 50px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 15px;
        }
        .main-headline {
            font-size: 20pt;
            font-weight: 800;
            color: #1E3A8A;
            margin: 0 0 8px 0;
            line-height: 1.3;
        }
        .sub-headline {
            font-size: 12pt;
            color: #475569;
            margin: 0 0 20px 0;
            font-weight: 500;
        }
        .qr-box {
            display: inline-block;
            padding: 16px;
            background: white;
            border: 3px solid #CBD5E1;
            border-radius: 16px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.06);
            margin: 5px auto 20px auto;
        }
        .steps-box {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 18px 20px;
            text-align: left;
            margin: 15px auto 0 auto;
            max-width: 540px;
        }
        .step-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 10px;
            font-size: 10pt;
            color: #334155;
        }
        .step-item:last-child {
            margin-bottom: 0;
        }
        .step-num {
            background: #2563EB;
            color: white;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 9pt;
            flex-shrink: 0;
        }
        .url-box {
            margin-top: 15px;
            font-size: 9.5pt;
            color: #64748B;
            font-family: monospace;
            background: #FFFFFF;
            padding: 8px 16px;
            border-radius: 8px;
            border: 1px dashed #CBD5E1;
            display: inline-block;
            max-width: 90%;
            word-break: break-all;
        }
        .poster-footer {
            text-align: center;
            border-top: 1px solid #E2E8F0;
            padding-top: 15px;
            font-size: 9pt;
            color: #64748B;
        }
        @media print {
            body {
                background: white;
            }
            .no-print-bar {
                display: none !important;
            }
            .page-container {
                width: 100%;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
                border-radius: 0;
            }
        }
    </style>
</head>
<body>

    <!-- TOOLBAR ATAS (HILANG SAAT DICETAK) -->
    <div class="no-print-bar">
        <div style="font-size: 0.95rem; font-weight: 600;">
            <i class="fa-solid fa-qrcode me-2 text-primary"></i> Pratinjau Cetak Poster Barcode Permintaan Barang (A4)
        </div>
        <div style="display: flex; gap: 10px;">
            <button type="button" class="btn-print" onclick="window.print()">
                <i class="fa-solid fa-print"></i> Cetak Poster Sekarang
            </button>
            <button type="button" class="btn-close-window" onclick="window.close()">Tutup</button>
        </div>
    </div>

    <!-- HALAMAN A4 POSTER -->
    <div class="page-container">
        <div>
            <!-- KOP SURAT UNEJ -->
            <table class="kop-table">
                <tr>
                    <td style="width: 85px; text-align: center;">
                        <?php if ($logo_src): ?>
                            <img src="<?= $logo_src; ?>" alt="Logo UNEJ" style="width: 75px; height: auto;">
                        <?php endif; ?>
                    </td>
                    <td class="kop-title">
                        <h4>KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI</h4>
                        <h3>UNIVERSITAS JEMBER</h3>
                        <h2>BAGIAN UMUM DAN RUMAH TANGGA</h2>
                        <p>Jl. Kalimantan No. 37 Kampus Tegalboto, Jember 68121 &bull; Telp. (0331) 330224 &bull; www.unej.ac.id</p>
                    </td>
                </tr>
            </table>

            <!-- BADAN POSTER -->
            <div class="poster-card">
                <div class="badge-scan">
                    <i class="fa-solid fa-camera me-1"></i> Scan Barcode / QR Code
                </div>

                <h1 class="main-headline">
                    FORMULIR PENGAJUAN<br>PERMINTAAN BARANG
                </h1>
                <p class="sub-headline">
                    Ajukan Kebutuhan Barang / Inventaris Kantor Secara Mandiri Tanpa Perlu Login
                </p>

                <!-- WADAH QR CODE -->
                <div class="qr-box">
                    <div id="qrcode-target"></div>
                </div>

                <!-- CARA SCAN -->
                <div class="steps-box">
                    <div style="font-weight: 700; font-size: 10.5pt; color: #1E293B; margin-bottom: 10px; text-align: center;">
                        <i class="fa-solid fa-mobile-screen-button text-primary me-1"></i> Cara Mudah Mengajukan:
                    </div>
                    <div class="step-item">
                        <span class="step-num">1</span>
                        <span>Buka kamera smartphone atau aplikasi Google Lens / pemindai QR di HP Anda.</span>
                    </div>
                    <div class="step-item">
                        <span class="step-num">2</span>
                        <span>Arahkan kamera ke Barcode di atas hingga muncul tautan formulir.</span>
                    </div>
                    <div class="step-item">
                        <span class="step-num">3</span>
                        <span>Pilih nama pemohon, unit kerja, serta pilih barang & kuantitas yang dibutuhkan.</span>
                    </div>
                    <div class="step-item">
                        <span class="step-num">4</span>
                        <span>Klik <b>Kirim Permintaan Barang</b> dan simpan kode pengajuan Anda.</span>
                    </div>
                </div>

                <!-- TAUTAN ALTERNATIF -->
                <div class="url-box">
                    Atau akses langsung via browser: <b><?= htmlspecialchars($public_url); ?></b>
                </div>
            </div>
        </div>

        <!-- FOOTER POSTER -->
        <div class="poster-footer">
            Sistem Informasi Pengadaan & Rumah Tangga (SI-RT) &bull; Bagian Umum Universitas Jember &bull; <?= date('Y'); ?>
        </div>
    </div>

    <!-- Script QR Code Generator -->
    <script src="assets/js/qrcode.min.js"></script>
    <script>
        window.addEventListener('DOMContentLoaded', function() {
            var publicUrl = <?= json_encode($public_url); ?>;
            var target = document.getElementById('qrcode-target');

            if (typeof QRCode !== 'undefined') {
                new QRCode(target, {
                    text: publicUrl,
                    width: 250,
                    height: 250,
                    colorDark : "#000000",
                    colorLight : "#ffffff",
                    correctLevel : QRCode.CorrectLevel.H
                });
            } else {
                // Fallback image jika script belum termuat
                var img = document.createElement('img');
                img.src = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' + encodeURIComponent(publicUrl);
                img.style.width = '250px';
                img.style.height = '250px';
                target.appendChild(img);
            }
        });
    </script>
</body>
</html>
