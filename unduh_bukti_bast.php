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
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    die("ID BAST tidak valid.");
}

$q = mysqli_query($conn, "SELECT * FROM serah_terima_internal WHERE id = '$id'");
$data = mysqli_fetch_assoc($q);
if (!$data) {
    die("Data BAST tidak ditemukan.");
}

// Parsing foto / berkas bukti BAST
$file_data = $data['file_bukti'];
$files = json_decode($file_data, true);
if (!is_array($files)) {
    $files = !empty($file_data) ? [trim($file_data)] : [];
}
$files = array_values(array_filter($files));

// Filter file yang fisik filenya ada di uploads/bast/
$valid_files = [];
foreach ($files as $f) {
    $path = "uploads/bast/" . $f;
    if (file_exists($path) && is_file($path)) {
        $valid_files[] = $f;
    }
}

if (empty($valid_files)) {
    die("<script>alert('Bukti foto belum tersedia atau file fisik tidak ditemukan.'); window.history.back();</script>");
}

$safe_bast     = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $data['kode_bast'] ?? 'BAST');
$safe_penerima = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $data['nama_penerima'] ?? 'Penerima');
$tgl_str       = date('Ymd', strtotime($data['tanggal'] ?? 'now'));

// ==========================================
// KASUS 1: Unduh 1 File Spesifik (lewat param ?file=...)
// ==========================================
if (isset($_GET['file'])) {
    $req_file = basename($_GET['file']);
    if (!in_array($req_file, $valid_files)) {
        die("File tidak ditemukan dalam data BAST ini.");
    }

    $filepath = "uploads/bast/" . $req_file;
    $ext = strtolower(pathinfo($req_file, PATHINFO_EXTENSION));
    $mime = match($ext) {
        'pdf'  => 'application/pdf',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        default=> 'image/jpeg'
    };

    $dl_name = "Bukti_BAST_{$safe_bast}_{$safe_penerima}_{$req_file}";

    header('Content-Description: File Transfer');
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . $dl_name . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($filepath));
    readfile($filepath);
    exit;
}

// ==========================================
// KASUS 2: Hanya Ada 1 File (Langsung Unduh)
// ==========================================
if (count($valid_files) === 1) {
    $single_file = $valid_files[0];
    $filepath = "uploads/bast/" . $single_file;
    $ext = strtolower(pathinfo($single_file, PATHINFO_EXTENSION));
    $mime = match($ext) {
        'pdf'  => 'application/pdf',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        default=> 'image/jpeg'
    };

    $dl_name = "Bukti_BAST_{$safe_bast}_{$safe_penerima}_{$single_file}";

    header('Content-Description: File Transfer');
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . $dl_name . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($filepath));
    readfile($filepath);
    exit;
}

// ==========================================
// KASUS 3: Ada Banyak File -> Paket ZIP
// ==========================================
$zip_filename = "Bukti_BAST_{$safe_bast}_{$safe_penerima}_" . count($valid_files) . "berkas.zip";

if (class_exists('ZipArchive')) {
    $temp_zip = tempnam(sys_get_temp_dir(), 'BAST_ZIP_');
    $zip = new ZipArchive();
    if ($zip->open($temp_zip, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        $n = 1;
        foreach ($valid_files as $vf) {
            $path = "uploads/bast/" . $vf;
            $ext = strtolower(pathinfo($vf, PATHINFO_EXTENSION));
            $zip->addFile($path, "Bukti_{$n}_{$safe_bast}.{$ext}");
            $n++;
        }
        $zip->close();

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zip_filename . '"');
        header('Content-Length: ' . filesize($temp_zip));
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Expires: 0');
        readfile($temp_zip);
        @unlink($temp_zip);
        exit;
    }
}

// Fallback: Pure PHP ZIP generator (tanpa ketergantungan ekstensi server apapun)
if (!class_exists('SimpleZipBuilderBast')) {
    class SimpleZipBuilderBast {
        private array $datasec = [];
        private array $ctrl_dir = [];
        private int $old_offset = 0;

        public function addFile(string $data, string $name): void {
            $name = str_replace('\\', '/', $name);
            $dtime = pack('V', $this->unix2DosTime());

            $unc_len = strlen($data);
            $crc     = crc32($data);
            $zdata   = function_exists('gzdeflate') ? gzdeflate($data) : false;
            
            if ($zdata !== false && strlen($zdata) < $unc_len) {
                $method = "\x08\x00"; // deflate
                $c_len  = strlen($zdata);
                $body   = $zdata;
            } else {
                $method = "\x00\x00"; // store (no compression)
                $c_len  = $unc_len;
                $body   = $data;
            }

            $fr = "\x50\x4b\x03\x04\x14\x00\x00\x00" . $method . $dtime
                . pack('V', $crc)
                . pack('V', $c_len)
                . pack('V', $unc_len)
                . pack('v', strlen($name))
                . pack('v', 0)
                . $name
                . $body;

            $this->datasec[] = $fr;

            $cdrec = "\x50\x4b\x01\x02\x00\x00\x14\x00\x00\x00" . $method . $dtime
                . pack('V', $crc)
                . pack('V', $c_len)
                . pack('V', $unc_len)
                . pack('v', strlen($name))
                . pack('v', 0)
                . pack('v', 0)
                . pack('v', 0)
                . pack('v', 0)
                . pack('V', 32)
                . pack('V', $this->old_offset)
                . $name;

            $this->old_offset += strlen($fr);
            $this->ctrl_dir[] = $cdrec;
        }

        private function unix2DosTime(?int $unixtime = null): int {
            $timearray = ($unixtime === null) ? getdate() : getdate($unixtime);
            if ($timearray['year'] < 1980) {
                $timearray = ['year' => 1980, 'mon' => 1, 'mday' => 1, 'hours' => 0, 'minutes' => 0, 'seconds' => 0];
            }
            return (($timearray['year'] - 1980) << 25)
                | ($timearray['mon'] << 21)
                | ($timearray['mday'] << 16)
                | ($timearray['hours'] << 11)
                | ($timearray['minutes'] << 5)
                | ($timearray['seconds'] >> 1);
        }

        public function getZip(): string {
            $data = implode('', $this->datasec);
            $ctrldir = implode('', $this->ctrl_dir);
            return $data . $ctrldir . "\x50\x4b\x05\x06\x00\x00\x00\x00"
                . pack('v', count($this->ctrl_dir))
                . pack('v', count($this->ctrl_dir))
                . pack('V', strlen($ctrldir))
                . pack('V', strlen($data))
                . "\x00\x00";
        }
    }
}

$zipBuilder = new SimpleZipBuilderBast();
$n = 1;
foreach ($valid_files as $vf) {
    $path = "uploads/bast/" . $vf;
    $ext = strtolower(pathinfo($vf, PATHINFO_EXTENSION));
    $content = file_get_contents($path);
    if ($content !== false) {
        $zipBuilder->addFile($content, "Bukti_{$n}_{$safe_bast}.{$ext}");
        $n++;
    }
}

$zipOutput = $zipBuilder->getZip();

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $zip_filename . '"');
header('Content-Length: ' . strlen($zipOutput));
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Expires: 0');
echo $zipOutput;
exit;
