<?php
// Pastikan tidak ada spasi atau output sebelum header
ob_start();

$format = isset($_GET['format']) ? strtolower(trim($_GET['format'])) : 'xls';

// Data contoh pegawai
$contoh_data = [
    [
        'nama'   => 'Ahmad Fauzi, S.Kom',
        'nip'    => '198705122015041002',
        'unit'   => 'UPTIK',
        'telp'   => '081234567890',
        'alamat' => 'Jl. Kalimantan No. 37 Kampus Bumi Tegalboto'
    ],
    [
        'nama'   => 'Dewi Lestari, S.E.',
        'nip'    => '199008232019032008',
        'unit'   => 'BPU',
        'telp'   => '085712345678',
        'alamat' => 'Jl. Mastrip No. 10 Jember'
    ],
    [
        'nama'   => 'Bambang Pratama',
        'nip'    => '3509121508920003',
        'unit'   => 'Kantor Pusat Lantai 2',
        'telp'   => '082198765432',
        'alamat' => 'Jl. Jawa No. 15 Jember'
    ]
];

if ($format === 'csv') {
    // FORMAT CSV
    $filename = "template_import_pegawai.csv";
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');
    // Tulis UTF-8 BOM agar Excel membukanya dengan encoding yang benar
    fputs($output, "\xEF\xBB\xBF");

    // Header Kolom
    fputcsv($output, ['Nama Pegawai', 'NIP / NIK', 'Unit Kerja', 'No. Telp', 'Alamat'], ';');

    // Data Contoh
    foreach ($contoh_data as $row) {
        fputcsv($output, [
            $row['nama'],
            // Beri prefix kutip jika perlu atau format string
            $row['nip'],
            $row['unit'],
            $row['telp'],
            $row['alamat']
        ], ';');
    }
    fclose($output);
    exit;
} else {
    // FORMAT EXCEL XML SPREADSHEET 2003 (.xls)
    // Format ini dibuka langsung oleh Microsoft Excel, LibreOffice, WPS tanpa error,
    // serta menjamin NIP (18 digit) dan No HP (diawali 0) TIDAK diubah Excel menjadi scientific notation.
    $filename = "template_import_pegawai.xls";
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
    ?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:html="http://www.w3.org/TR/REC-html40">
 <DocumentProperties xmlns="urn:schemas-microsoft-com:office:office">
  <Title>Template Import Pegawai</Title>
  <Author>Sistem Informasi Rumah Tangga</Author>
 </DocumentProperties>
 <Styles>
  <Style ss:ID="Default" ss:Name="Normal">
   <Alignment ss:Vertical="Center"/>
   <Borders/>
   <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000"/>
   <Interior/>
   <NumberFormat/>
   <Protection/>
  </Style>
  <Style ss:ID="HeaderStyle">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#047857"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#047857"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#047857"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#047857"/>
   </Borders>
   <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#FFFFFF" ss:Bold="1"/>
   <Interior ss:Color="#059669" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="DataText">
   <Alignment ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#1F2937"/>
   <NumberFormat ss:Format="@"/>
  </Style>
  <Style ss:ID="DataCenter">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#1F2937"/>
   <NumberFormat ss:Format="@"/>
  </Style>
 </Styles>
 <Worksheet ss:Name="Data Pegawai">
  <Table ss:DefaultRowHeight="20">
   <Column ss:Width="180"/>
   <Column ss:Width="160"/>
   <Column ss:Width="150"/>
   <Column ss:Width="120"/>
   <Column ss:Width="250"/>
   <Row ss:Height="26">
    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Nama Pegawai</Data></Cell>
    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">NIP / NIK</Data></Cell>
    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Unit Kerja</Data></Cell>
    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">No. Telp</Data></Cell>
    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Alamat</Data></Cell>
   </Row>
   <?php foreach ($contoh_data as $row): ?>
   <Row ss:Height="22">
    <Cell ss:StyleID="DataText"><Data ss:Type="String"><?= htmlspecialchars($row['nama']); ?></Data></Cell>
    <Cell ss:StyleID="DataCenter"><Data ss:Type="String"><?= htmlspecialchars($row['nip']); ?></Data></Cell>
    <Cell ss:StyleID="DataCenter"><Data ss:Type="String"><?= htmlspecialchars($row['unit']); ?></Data></Cell>
    <Cell ss:StyleID="DataCenter"><Data ss:Type="String"><?= htmlspecialchars($row['telp']); ?></Data></Cell>
    <Cell ss:StyleID="DataText"><Data ss:Type="String"><?= htmlspecialchars($row['alamat']); ?></Data></Cell>
   </Row>
   <?php endforeach; ?>
  </Table>
  <WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">
   <Selected/>
   <FreezePanes/>
   <FrozenNoSplit/>
   <SplitPane>
    <Row>1</Row>
   </SplitPane>
   <ProtectObjects>False</ProtectObjects>
   <ProtectScenarios>False</ProtectScenarios>
  </WorksheetOptions>
 </Worksheet>
</Workbook>
    <?php
    exit;
}
