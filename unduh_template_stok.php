<?php
// File Handler: Unduh Template Excel / CSV untuk Master Stok Barang
$type        = strtolower($_GET['type'] ?? 'xlsm');
$total_rows  = max(1, min(1000, (int)($_GET['rows'] ?? 100)));
$with_sample = isset($_GET['sample']) ? ((int)$_GET['sample'] === 1) : true;

// 1. Tipe Excel Macro-Enabled Workbook (.xlsm) dengan tombol interaktif VBA Macro bawaan
if ($type === 'xlsm' || $type === 'macro') {
    $macro_file = __DIR__ . '/template_stok_barang_macro.xlsm';
    if (file_exists($macro_file)) {
        $filename = "Template_Stok_Barang_Macro_VBA.xlsm";
        header("Content-Type: application/vnd.ms-excel.sheet.macroEnabled.12");
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header("Content-Length: " . filesize($macro_file));
        header("Pragma: no-cache");
        header("Expires: 0");
        readfile($macro_file);
        exit;
    }
}

// Data sampel 3 baris pertama untuk format web generator .xls dan .csv
// Format kolom: No, Kode Barang, Detail Perangkat / Alat, Kategori, Jumlah Stok, Harga Satuan
$sample_rows = [
    [1, 'DK404-171', 'AMPLOP PAPERLINE 80 GR-90 / 3723', 'ATK & Perlengkapan Tulis', 0, 25000],
    [2, '070851', 'BULPEN JOYKO MASTER GEL 0.7', 'ATK & Perlengkapan Tulis', 0, 63400],
    [3, 'AK045-059', 'WINGS CLING BIRU 440 BTL/60510', 'Bahan Kebersihan', 0, 9200]
];

$filename_base = "template_stok_barang_" . $total_rows . "_baris_" . date('Ymd');

if ($type === 'excel' || $type === 'xls') {
    // Format Excel (.xls) dengan styling tabel rapi & format teks untuk kode barang
    $filename = $filename_base . ".xls";
    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header("Pragma: no-cache");
    header("Expires: 0");

    echo "<html xmlns:x=\"urn:schemas-microsoft-com:office:excel\">";
    echo "<head><meta http-equiv=\"content-type\" content=\"application/vnd.ms-excel; charset=UTF-8\">";
    echo "<style>
            table { border-collapse: collapse; font-family: Calibri, sans-serif; font-size: 11pt; }
            th { background-color: #1E3A8A; color: #FFFFFF; font-weight: bold; border: 1px solid #94A3B8; padding: 10px 12px; text-align: center; }
            td { border: 1px solid #CBD5E1; padding: 6px 10px; height: 24px; vertical-align: middle; }
            .col-no { text-align: center; background-color: #F8FAFC; font-weight: bold; }
            .col-text { mso-number-format:'\@'; }
            .col-center { text-align: center; mso-number-format:'\#\,\#\#0'; }
            .col-num { mso-number-format:'\#\,\#\#0'; text-align: right; }
          </style>";
    echo "</head><body>";
    echo "<table border='1'>";
    echo "<thead>";
    echo "<tr>";
    echo "<th style='width: 60px;'>No</th>";
    echo "<th style='width: 150px;'>Kode Barang</th>";
    echo "<th style='width: 350px;'>Detail Perangkat / Alat</th>";
    echo "<th style='width: 200px;'>Kategori</th>";
    echo "<th style='width: 120px;'>Jumlah Stok</th>";
    echo "<th style='width: 180px;'>Harga Satuan</th>";
    echo "</tr>";
    echo "</thead><tbody>";

    for ($i = 1; $i <= $total_rows; $i++) {
        if ($with_sample && isset($sample_rows[$i - 1])) {
            $s = $sample_rows[$i - 1];
            echo "<tr>";
            echo "<td class='col-no'>{$i}</td>";
            echo "<td class='col-text'>" . htmlspecialchars($s[1]) . "</td>";
            echo "<td class='col-text'>" . htmlspecialchars($s[2]) . "</td>";
            echo "<td>" . htmlspecialchars($s[3]) . "</td>";
            echo "<td class='col-center'>{$s[4]}</td>";
            echo "<td class='col-num'>{$s[5]}</td>";
            echo "</tr>";
        } else {
            echo "<tr>";
            echo "<td class='col-no'>{$i}</td>";
            echo "<td class='col-text'>&nbsp;</td>";
            echo "<td class='col-text'>&nbsp;</td>";
            echo "<td>&nbsp;</td>";
            echo "<td class='col-center'>&nbsp;</td>";
            echo "<td class='col-num'>&nbsp;</td>";
            echo "</tr>";
        }
    }

    echo "</tbody></table>";
    echo "</body></html>";
    exit;
} else {
    // Format CSV Standard UTF-8 (BOM disertakan agar karakter terbaca sempurna di Excel)
    $filename = $filename_base . ".csv";
    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header("Pragma: no-cache");
    header("Expires: 0");

    // Output UTF-8 BOM
    echo "\xEF\xBB\xBF";

    $out = fopen('php://output', 'w');
    // Header kolom resmi
    fputcsv($out, ['No', 'Kode Barang', 'Detail Perangkat / Alat', 'Kategori', 'Jumlah Stok', 'Harga Satuan']);

    for ($i = 1; $i <= $total_rows; $i++) {
        if ($with_sample && isset($sample_rows[$i - 1])) {
            $s = $sample_rows[$i - 1];
            fputcsv($out, [$i, $s[1], $s[2], $s[3], $s[4], $s[5]]);
        } else {
            fputcsv($out, [$i, '', '', '', '', '']);
        }
    }

    fclose($out);
    exit;
}
