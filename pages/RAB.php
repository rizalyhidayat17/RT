<?php
$pesan = "";
$act = $_GET['act'] ?? 'index';
$is_edit = ($act === 'edit');
$id_rab_edit = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// ==========================================
// 1. DATA PENDUKUNG (PEGAWAI, STOK, UNIT)
// ==========================================
$stok_list = [];
$q_stok_all = mysqli_query($conn, "SELECT kode_barang, nama_barang, satuan, harga_satuan FROM stok_barang ORDER BY nama_barang ASC");
while ($s = mysqli_fetch_assoc($q_stok_all)) {
    $stok_list[] = $s;
}

$pegawai_list = [];
$q_peg_all = mysqli_query($conn, "SELECT nama_pegawai, nik, jabatan FROM pegawai ORDER BY nama_pegawai ASC");
while ($p = mysqli_fetch_assoc($q_peg_all)) {
    $pegawai_list[] = $p;
}

$unit_list = [];
$q_unit_all = mysqli_query($conn, "SELECT nama_unit FROM unit_kerja ORDER BY nama_unit ASC");
while ($u = mysqli_fetch_assoc($q_unit_all)) {
    $unit_list[] = $u['nama_unit'];
}

// ==========================================
// 2. LOGIKA HAPUS RAB
// ==========================================
if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    try {
        $q_rab_info = mysqli_query($conn, "SELECT kode_rab, nama_kegiatan FROM rab WHERE id = '$id_hapus'");
        $d_rab_info = mysqli_fetch_assoc($q_rab_info);
        $kode_rab_del = $d_rab_info['kode_rab'] ?? "ID $id_hapus";
        $kegiatan_del = $d_rab_info['nama_kegiatan'] ?? '';

        mysqli_query($conn, "DELETE FROM rab_detail WHERE id_rab = '$id_hapus'");
        mysqli_query($conn, "DELETE FROM rab WHERE id = '$id_hapus'");

        if (function_exists('catat_log')) {
            catat_log($conn, 'RAB Dihapus', "Dokumen RAB $kode_rab_del ('$kegiatan_del') berhasil dihapus.", 'danger', 'RAB Pengadaan', 'HAPUS', 'index.php?page=rab');
        }

        $_SESSION['swal_flash'] = ['type' => 'success', 'title' => 'Berhasil!', 'text' => 'Data RAB berhasil dihapus!']; header("Location: index.php?page=rab"); exit;
        exit;
    } catch (Exception $e) {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal menghapus RAB: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}

// ==========================================
// 3. LOGIKA SIMPAN EDIT RAB (FULL PAGE UPDATE)
// ==========================================
if (isset($_POST['simpan_edit_rab'])) {
    $id_edit        = (int)($_POST['id_rab'] ?? 0);
    $nama_kegiatan  = mysqli_real_escape_string($conn, $_POST['nama_kegiatan'] ?? '');
    $pekerjaan      = mysqli_real_escape_string($conn, $_POST['pekerjaan'] ?? '');
    $unit_kerja     = mysqli_real_escape_string($conn, $_POST['unit_kerja'] ?? 'KANTOR PUSAT');
    $tahun_anggaran = mysqli_real_escape_string($conn, $_POST['tahun_anggaran'] ?? '2026');
    $nama_pengaju   = mysqli_real_escape_string($conn, $_POST['nama_pengaju'] ?? '');
    $tanggal        = !empty($_POST['tanggal_pengajuan']) ? mysqli_real_escape_string($conn, $_POST['tanggal_pengajuan']) : date('Y-m-d');
    $grand_total    = (float)($_POST['grand_total'] ?? 0);
    
    // PPN
    $ppn_aktif  = isset($_POST['ppn_aktif']) ? 1 : 0;
    $ppn_persen = $ppn_aktif ? (float)($_POST['ppn_persen'] ?? 0) : 0;

    // Judul & Subjudul Dokumen Fleksibel
    $judul_dokumen   = mysqli_real_escape_string($conn, $_POST['judul_dokumen'] ?? 'HARGA PERKIRAAN SENDIRI (HPS) / RENCANA ANGGARAN BIAYA (RAB)');
    $subjudul_dokumen = mysqli_real_escape_string($conn, $_POST['subjudul_dokumen'] ?? 'PENGADAAN TAHUN 2026');
    $tanggal_ttd     = mysqli_real_escape_string($conn, $_POST['tanggal_ttd'] ?? '');

    // Tanda Tangan
    $ttd_wakil = mysqli_real_escape_string($conn, $_POST['ttd_wakil_koordinator'] ?? '');
    $nip_wakil = mysqli_real_escape_string($conn, $_POST['nip_wakil_koordinator'] ?? '');
    $ttd_kabag = mysqli_real_escape_string($conn, $_POST['ttd_kepala_bagian'] ?? '');
    $nip_kabag = mysqli_real_escape_string($conn, $_POST['nip_kepala_bagian'] ?? '');

    mysqli_begin_transaction($conn);
    try {
        // Update data Header RAB
        $q_up_rab = "UPDATE rab SET 
            nama_kegiatan = '$nama_kegiatan', 
            pekerjaan = '$pekerjaan', 
            unit_kerja = '$unit_kerja', 
            tahun_anggaran = '$tahun_anggaran', 
            nama_pengaju = '$nama_pengaju', 
            tanggal_pengajuan = '$tanggal', 
            grand_total = '$grand_total', 
            ppn_aktif = '$ppn_aktif', 
            ppn_persen = '$ppn_persen',
            judul_dokumen = '$judul_dokumen',
            subjudul_dokumen = '$subjudul_dokumen',
            tanggal_ttd = '$tanggal_ttd',
            ttd_wakil_koordinator = '$ttd_wakil', 
            nip_wakil_koordinator = '$nip_wakil', 
            ttd_kepala_bagian = '$ttd_kabag', 
            nip_kepala_bagian = '$nip_kabag'
            WHERE id = '$id_edit'";
        mysqli_query($conn, $q_up_rab);

        // Hapus item detail lama lalu masukkan item terbaru
        mysqli_query($conn, "DELETE FROM rab_detail WHERE id_rab = '$id_edit'");

        // Ambil array item dari form
        $item_unit_arr = $_POST['item_unit_kerja'] ?? [];
        $item_tgl_arr  = $_POST['item_tanggal'] ?? [];
        $item_trx_arr  = $_POST['item_kode_transaksi'] ?? [];
        $item_kb_arr   = $_POST['item_kode_barang'] ?? [];
        $item_nb_arr   = $_POST['item_nama_barang'] ?? [];
        $item_sat_arr  = $_POST['item_satuan'] ?? [];
        $item_hrg_arr  = $_POST['item_harga_satuan'] ?? [];
        $item_qty_arr  = $_POST['item_qty'] ?? [];
        $item_tot_arr  = $_POST['item_total_harga'] ?? [];

        $total_items = count($item_nb_arr);
        $inserted_count = 0;

        for ($i = 0; $i < $total_items; $i++) {
            $uk  = mysqli_real_escape_string($conn, $item_unit_arr[$i] ?? 'Kantor Pusat');
            $tgl = mysqli_real_escape_string($conn, $item_tgl_arr[$i] ?? '');
            $kb  = mysqli_real_escape_string($conn, $item_kb_arr[$i] ?? '');
            $trx = mysqli_real_escape_string($conn, $item_trx_arr[$i] ?? '');
            if (empty($trx) && !empty($kb)) { $trx = $kb; }
            if (empty($kb) && !empty($trx)) { $kb = $trx; }
            $nb  = mysqli_real_escape_string($conn, $item_nb_arr[$i] ?? '');
            $sat = mysqli_real_escape_string($conn, $item_sat_arr[$i] ?? '-');
            $hr  = (float)($item_hrg_arr[$i] ?? 0);
            $qt  = (int)($item_qty_arr[$i] ?? 0);
            $to  = (float)($item_tot_arr[$i] ?? 0);

            if (!empty($nb) && $qt > 0) {
                mysqli_query($conn, "INSERT INTO rab_detail (
                    id_rab, unit_kerja, tanggal_item, kode_transaksi, kode_barang, nama_barang, satuan, harga_satuan, qty, total_harga
                ) VALUES (
                    '$id_edit', '$uk', '$tgl', '$trx', '$kb', '$nb', '$sat', '$hr', '$qt', '$to'
                )");
                $inserted_count++;
            }
        }

        mysqli_commit($conn);
        if (function_exists('catat_log')) {
            catat_log($conn, 'RAB Diperbarui', "RAB '$nama_kegiatan' (ID: $id_edit, $inserted_count item, Total: Rp " . number_format($grand_total, 0, ',', '.') . ") berhasil diperbarui.", 'info', 'RAB Pengadaan', 'EDIT', 'index.php?page=rab');
        }
        echo "<script>
                alert('Data RAB berhasil diperbarui lengkap dengan $inserted_count rincian item barang!');
                window.location = 'index.php?page=rab';
              </script>";
        exit;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal memperbarui RAB: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}

// ==========================================
// 4. LOGIKA SIMPAN RAB BARU (MULTI-UNIT & MULTI-ITEM)
// ==========================================
if (isset($_POST['simpan_rab'])) {
    $nama_kegiatan  = mysqli_real_escape_string($conn, $_POST['nama_kegiatan'] ?? '');
    $pekerjaan      = mysqli_real_escape_string($conn, $_POST['pekerjaan'] ?? '');
    $unit_kerja     = mysqli_real_escape_string($conn, $_POST['unit_kerja'] ?? 'KANTOR PUSAT');
    $tahun_anggaran = mysqli_real_escape_string($conn, $_POST['tahun_anggaran'] ?? '2026');
    $nama_pengaju   = mysqli_real_escape_string($conn, $_POST['nama_pengaju'] ?? '');
    $tanggal        = !empty($_POST['tanggal_pengajuan']) ? mysqli_real_escape_string($conn, $_POST['tanggal_pengajuan']) : date('Y-m-d');
    $grand_total    = (float)($_POST['grand_total'] ?? 0);
    
    // PPN
    $ppn_aktif  = isset($_POST['ppn_aktif']) ? 1 : 0;
    $ppn_persen = $ppn_aktif ? (float)($_POST['ppn_persen'] ?? 0) : 0;

    // Judul & Subjudul Dokumen Fleksibel
    $judul_dokumen   = mysqli_real_escape_string($conn, $_POST['judul_dokumen'] ?? 'HARGA PERKIRAAN SENDIRI (HPS) / RENCANA ANGGARAN BIAYA (RAB)');
    $subjudul_dokumen = mysqli_real_escape_string($conn, $_POST['subjudul_dokumen'] ?? 'PENGADAAN TAHUN 2026');
    $tanggal_ttd     = mysqli_real_escape_string($conn, $_POST['tanggal_ttd'] ?? '');

    // Tanda Tangan
    $ttd_wakil = mysqli_real_escape_string($conn, $_POST['ttd_wakil_koordinator'] ?? '');
    $nip_wakil = mysqli_real_escape_string($conn, $_POST['nip_wakil_koordinator'] ?? '');
    $ttd_kabag = mysqli_real_escape_string($conn, $_POST['ttd_kepala_bagian'] ?? '');
    $nip_kabag = mysqli_real_escape_string($conn, $_POST['nip_kepala_bagian'] ?? '');

    // Generate Kode RAB
    $q_max = mysqli_query($conn, "SELECT MAX(id) as max_id FROM rab");
    $r_max = mysqli_fetch_assoc($q_max);
    $next_id = ($r_max['max_id'] ? $r_max['max_id'] : 0) + 1;
    $kode_rab = "RAB-" . date('Ym') . "-" . str_pad($next_id, 3, "0", STR_PAD_LEFT);

    mysqli_begin_transaction($conn);
    try {
        $q_insert_rab = "INSERT INTO rab (
            kode_rab, nama_kegiatan, unit_kerja, nama_pengaju, tanggal_pengajuan, grand_total, status,
            ppn_aktif, ppn_persen, pekerjaan, tahun_anggaran,
            judul_dokumen, subjudul_dokumen, tanggal_ttd,
            ttd_wakil_koordinator, nip_wakil_koordinator, ttd_kepala_bagian, nip_kepala_bagian
        ) VALUES (
            '$kode_rab', '$nama_kegiatan', '$unit_kerja', '$nama_pengaju', '$tanggal', '$grand_total', 'pending',
            '$ppn_aktif', '$ppn_persen', '$pekerjaan', '$tahun_anggaran',
            '$judul_dokumen', '$subjudul_dokumen', '$tanggal_ttd',
            '$ttd_wakil', '$nip_wakil', '$ttd_kabag', '$nip_kabag'
        )";
        mysqli_query($conn, $q_insert_rab);
        $id_rab = mysqli_insert_id($conn);

        // Ambil array item dari form
        $item_unit_arr = $_POST['item_unit_kerja'] ?? [];
        $item_tgl_arr  = $_POST['item_tanggal'] ?? [];
        $item_trx_arr  = $_POST['item_kode_transaksi'] ?? [];
        $item_kb_arr   = $_POST['item_kode_barang'] ?? [];
        $item_nb_arr   = $_POST['item_nama_barang'] ?? [];
        $item_sat_arr  = $_POST['item_satuan'] ?? [];
        $item_hrg_arr  = $_POST['item_harga_satuan'] ?? [];
        $item_qty_arr  = $_POST['item_qty'] ?? [];
        $item_tot_arr  = $_POST['item_total_harga'] ?? [];

        $total_items = count($item_nb_arr);
        $inserted_count = 0;

        for ($i = 0; $i < $total_items; $i++) {
            $uk  = mysqli_real_escape_string($conn, $item_unit_arr[$i] ?? 'Kantor Pusat');
            $tgl = mysqli_real_escape_string($conn, $item_tgl_arr[$i] ?? '');
            $kb  = mysqli_real_escape_string($conn, $item_kb_arr[$i] ?? '');
            $trx = mysqli_real_escape_string($conn, $item_trx_arr[$i] ?? '');
            if (empty($trx) && !empty($kb)) { $trx = $kb; }
            if (empty($kb) && !empty($trx)) { $kb = $trx; }
            $nb  = mysqli_real_escape_string($conn, $item_nb_arr[$i] ?? '');
            $sat = mysqli_real_escape_string($conn, $item_sat_arr[$i] ?? '-');
            $hr  = (float)($item_hrg_arr[$i] ?? 0);
            $qt  = (int)($item_qty_arr[$i] ?? 0);
            $to  = (float)($item_tot_arr[$i] ?? 0);

            if (!empty($nb) && $qt > 0) {
                mysqli_query($conn, "INSERT INTO rab_detail (
                    id_rab, unit_kerja, tanggal_item, kode_transaksi, kode_barang, nama_barang, satuan, harga_satuan, qty, total_harga
                ) VALUES (
                    '$id_rab', '$uk', '$tgl', '$trx', '$kb', '$nb', '$sat', '$hr', '$qt', '$to'
                )");
                $inserted_count++;
            }
        }

        mysqli_commit($conn);
        if (function_exists('catat_log')) {
            catat_log($conn, 'RAB Baru Dibuat', "RAB baru '$nama_kegiatan' (Kode: $kode_rab, $inserted_count item, Total: Rp " . number_format($grand_total, 0, ',', '.') . ") berhasil dibuat.", 'success', 'RAB Pengadaan', 'TAMBAH', 'index.php?page=rab');
        }
        echo "<script>
                alert('RAB $kode_rab berhasil dibuat dengan $inserted_count rincian item barang!');
                window.location = 'index.php?page=rab';
              </script>";
        exit;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal menyimpan RAB: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}

// ==========================================
// 5. JIKA MODE EDIT: AMBIL DATA LENGKAP
// ==========================================
$rab_edit_data = null;
$existing_units_data = [];

if ($is_edit) {
    $q_r = mysqli_query($conn, "SELECT * FROM rab WHERE id = '$id_rab_edit'");
    $rab_edit_data = mysqli_fetch_assoc($q_r);

    if (!$rab_edit_data) {
        echo "<script>alert('Data RAB tidak ditemukan!'); window.location='index.php?page=rab';</script>";
        exit;
    }

    $q_det = mysqli_query($conn, "
        SELECT d.*, 
               COALESCE(NULLIF(d.nama_barang, ''), s.nama_barang, 'Barang') AS final_nama_barang,
               COALESCE(NULLIF(d.satuan, ''), s.satuan, '-') AS final_satuan,
               COALESCE(NULLIF(d.unit_kerja, ''), 'Kantor Pusat') AS final_unit_kerja
        FROM rab_detail d
        LEFT JOIN stok_barang s ON d.kode_barang = s.kode_barang
        WHERE d.id_rab = '$id_rab_edit'
        ORDER BY d.id ASC
    ");

    while ($r_d = mysqli_fetch_assoc($q_det)) {
        $u_name = !empty($r_d['final_unit_kerja']) ? $r_d['final_unit_kerja'] : 'Kantor Pusat';
        $existing_units_data[$u_name][] = $r_d;
    }

    if (empty($existing_units_data)) {
        $existing_units_data['Kantor Pusat'] = [];
    }
}
?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<style>
    .lv-card { border-radius: 0.75rem; border: 1px solid #E5E7EB; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.08), 0 1px 2px 0 rgba(0, 0, 0, 0.04); }
    .lv-thead th { background-color: #F9FAFB !important; color: #4B5563 !important; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; padding-top: 0.85rem; padding-bottom: 0.85rem; border-top: 1px solid #E5E7EB; border-bottom: 1px solid #E5E7EB !important; }
    .lv-tbody td { padding: 1rem 0.75rem; color: #374151; font-size: 0.875rem; border-bottom: 1px solid #E5E7EB; vertical-align: middle; }
    .lv-btn-dark { background-color: #111827; color: white; border-radius: 0.375rem; padding: 0.55rem 1.25rem; font-size: 0.875rem; font-weight: 600; transition: all 0.2s; border: none; text-decoration: none;}
    .lv-btn-dark:hover { background-color: #374151; color: white; }
    .lv-btn-outline { background-color: #ffffff; color: #374151; border: 1px solid #D1D5DB; border-radius: 0.375rem; padding: 0.55rem 1.25rem; font-size: 0.875rem; font-weight: 600; transition: all 0.2s; text-decoration: none; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); }
    .lv-btn-outline:hover { background-color: #F9FAFB; color: #111827; }
    .lv-badge { padding: 0.25rem 0.75rem; border-radius: 9999px; font-weight: 600; font-size: 0.75rem; display: inline-flex; align-items: center;}
    .lv-action-btn { color: #9CA3AF; transition: color 0.2s; padding: 0.25rem; background: none; border: none; }
    .lv-action-btn:hover { color: #111827; }
    .lv-input { border-radius: 0.375rem; border: 1px solid #D1D5DB; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); font-size: 0.875rem; padding: 0.5rem 0.75rem; width: 100%; }
    .lv-input:focus { border-color: #6366F1; box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2); outline: none; }
    .modal-content.lv-modal { border-radius: 1rem; border: none; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); overflow: hidden; }
    .lv-modal-header { background-color: #ffffff; border-bottom: 1px solid #E5E7EB; padding: 1.25rem 1.5rem; }
    .lv-modal-footer { background-color: #F9FAFB; border-top: 1px solid #E5E7EB; padding: 1rem 1.5rem; }

    /* Unit Kerja Card Styling */
    .unit-kerja-card {
        border: 1px solid #CBD5E1;
        border-radius: 0.65rem;
        background: #ffffff;
        box-shadow: 0 2px 6px rgba(0,0,0,0.05);
        margin-bottom: 1.75rem;
        overflow: hidden;
    }
    .unit-kerja-header {
        background-color: #F0FDF4;
        border-bottom: 2px solid #86EFAC;
        padding: 0.85rem 1.25rem;
    }
    .ppn-box {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 0.5rem;
        padding: 0.95rem 1.25rem;
    }
    .sticky-summary-bar {
        position: sticky;
        bottom: 15px;
        z-index: 1020;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.25), 0 8px 10px -6px rgba(0, 0, 0, 0.2);
    }
    .rekap-card {
        background-color: #FFFFFF;
        border: 1px solid #CBD5E1;
        border-radius: 0.65rem;
        box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    }
</style>

<!-- Datalist Master Stok Barang untuk Autocomplete Cepat Nama Barang -->
<datalist id="datalist_master_stok">
    <?php foreach ($stok_list as $b): ?>
        <option value="<?= htmlspecialchars($b['nama_barang']); ?>" label="Kode: <?= htmlspecialchars($b['kode_barang']); ?> | Satuan: <?= htmlspecialchars($b['satuan']); ?> | Rp <?= number_format($b['harga_satuan'], 0, ',', '.'); ?>">
    <?php endforeach; ?>
</datalist>

<?php if ($act === 'tambah' || $act === 'edit'): ?>
<!-- ======================================================================= -->
<!-- TAMPILAN HALAMAN PENUH: FORM TAMBAH / EDIT LENGKAP RAB (FULL-PAGE)      -->
<!-- ======================================================================= -->
<div class="container-fluid py-4 px-4">
    
    <!-- HEADER HALAMAN & NAVIGASI -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="index.php?page=rab" class="text-decoration-none text-muted small"><i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Daftar RAB</a>
                <span class="text-muted small">/</span>
                <span class="text-primary small fw-semibold">
                    <?= $is_edit ? 'Edit Dokumen RAB' : 'Buat RAB Baru'; ?>
                </span>
            </div>
            <h3 class="fw-bold m-0" style="color: #111827; font-size: 1.6rem;">
                <?php if ($is_edit): ?>
                    <i class="fa-solid fa-pen-to-square me-2 text-primary"></i> Edit Lengkap RAB & Item: <span class="text-primary"><?= htmlspecialchars($rab_edit_data['kode_rab']); ?></span>
                <?php else: ?>
                    <i class="fa-solid fa-file-circle-plus me-2 text-primary"></i> Form RAB & HPS Pengadaan Baru
                <?php endif; ?>
            </h3>
            <p class="mt-1 mb-0" style="color: #6B7280; font-size: 0.9rem;">
                Halaman penuh dengan dukungan multi Unit Kerja, multi item tak terbatas, rekapitulasi grand total, kalkulasi PPN markup, dan tanda tangan otomatis.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="index.php?page=rab" class="btn lv-btn-outline d-flex align-items-center">
                <i class="fa-solid fa-xmark me-2"></i> Batal
            </a>
            <button type="button" class="btn btn-success fw-bold px-3 py-2 shadow-sm d-flex align-items-center" onclick="$('#formRABUtama').submit()">
                <i class="fa-solid fa-circle-check me-2"></i> <?= $is_edit ? 'Simpan Perubahan RAB' : 'Simpan RAB & HPS'; ?>
            </button>
        </div>
    </div>

    <?= $pesan; ?>

    <form method="POST" action="index.php?page=rab&act=<?= $act; ?><?= $is_edit ? '&id=' . $id_rab_edit : ''; ?>" id="formRABUtama">
        
        <?php if ($is_edit): ?>
            <input type="hidden" name="id_rab" value="<?= $id_rab_edit; ?>">
        <?php endif; ?>

        <!-- 1. INFORMASI KEGIATAN & PENGADAAN -->
        <div class="card p-4 mb-4 bg-white border rounded-3 shadow-sm">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center pb-2 border-bottom">
                <i class="fa-solid fa-circle-info me-2 text-primary"></i> Informasi Pengadaan & HPS
            </h5>

            <!-- DOKUMEN HEADER FLEKSIBEL (SESUAI PERMINTAAN USER) -->
            <div class="row">
                <div class="col-md-7 mb-3">
                    <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">
                        <i class="fa-solid fa-heading me-1 text-primary"></i> Judul Dokumen (Header HPS / RAB di Bawah Kop Surat)
                    </label>
                    <input type="text" name="judul_dokumen" class="form-control lv-input fw-bold" placeholder="HARGA PERKIRAAN SENDIRI (HPS) / RENCANA ANGGARAN BIAYA (RAB)" value="<?= htmlspecialchars($is_edit ? ($rab_edit_data['judul_dokumen'] ?? 'HARGA PERKIRAAN SENDIRI (HPS) / RENCANA ANGGARAN BIAYA (RAB)') : 'HARGA PERKIRAAN SENDIRI (HPS) / RENCANA ANGGARAN BIAYA (RAB)'); ?>">
                    <div class="text-muted small mt-1" style="font-size: 0.72rem;">*Fleksibel: dapat diubah sesuai format judul dokumen yang diinginkan.</div>
                </div>
                <div class="col-md-5 mb-3">
                    <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">
                        <i class="fa-solid fa-calendar-check me-1 text-primary"></i> Subjudul Dokumen (Keterangan Pengadaan / Tahun)
                    </label>
                    <input type="text" name="subjudul_dokumen" class="form-control lv-input fw-semibold" placeholder="PENGADAAN TAHUN 2026" value="<?= htmlspecialchars($is_edit ? ($rab_edit_data['subjudul_dokumen'] ?? 'PENGADAAN TAHUN 2026') : 'PENGADAAN TAHUN 2026'); ?>">
                    <div class="text-muted small mt-1" style="font-size: 0.72rem;">*Muncul tepat di bawah baris judul dokumen pada hasil cetak PDF.</div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-2 mb-3">
                    <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">Tahun Anggaran</label>
                    <input type="text" name="tahun_anggaran" class="form-control lv-input fw-bold" value="<?= htmlspecialchars($is_edit ? $rab_edit_data['tahun_anggaran'] : '2026'); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">Nama Kegiatan / Pengajuan</label>
                    <input type="text" name="nama_kegiatan" class="form-control lv-input" placeholder="Contoh: Pengadaan Alat Kebersihan" value="<?= htmlspecialchars($is_edit ? $rab_edit_data['nama_kegiatan'] : ''); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">Unit Kerja Induk</label>
                    <select name="unit_kerja" class="form-select lv-input" required>
                        <?php 
                        $cur_uk = $is_edit ? $rab_edit_data['unit_kerja'] : 'KANTOR PUSAT';
                        ?>
                        <option value="KANTOR PUSAT" <?= ($cur_uk === 'KANTOR PUSAT') ? 'selected' : ''; ?>>KANTOR PUSAT</option>
                        <?php foreach ($unit_list as $uk_opt): ?>
                            <?php if ($uk_opt !== 'KANTOR PUSAT'): ?>
                                <option value="<?= htmlspecialchars($uk_opt); ?>" <?= ($cur_uk === $uk_opt) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($uk_opt); ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">Uraian Pekerjaan Lengkap (Muncul pada Header Dokumen HPS / PDF)</label>
                <textarea name="pekerjaan" class="form-control lv-input" rows="2" placeholder="PEMBELIAN BAHAN DAN PERALATAN KEBERSIHAN KEPERLUAN LINGKUNGAN KANTOR PUSAT, UPA PERPUSTAKAAN, UPA TIK, UPA BAHASA UNIVERSITAS JEMBER BULAN AGUSTUS 2026"><?= htmlspecialchars($is_edit ? $rab_edit_data['pekerjaan'] : ''); ?></textarea>
            </div>

            <div class="row">
                <div class="col-md-6 mb-1">
                    <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">Nama Pengaju / PIC</label>
                    <select name="nama_pengaju" class="form-select lv-input" required>
                        <option value="">-- Pilih Pegawai / PIC Pengaju --</option>
                        <?php 
                        $pic_terpilih = $is_edit ? ($rab_edit_data['nama_pengaju'] ?? '') : '';
                        $pic_in_list = false;
                        foreach ($pegawai_list as $peg) {
                            if ($pic_terpilih && $pic_terpilih === $peg['nama_pegawai']) {
                                $pic_in_list = true;
                                break;
                            }
                        }
                        if ($pic_terpilih && !$pic_in_list):
                        ?>
                            <option value="<?= htmlspecialchars($pic_terpilih); ?>" selected>
                                <?= htmlspecialchars($pic_terpilih); ?> (PIC Saat Ini)
                            </option>
                        <?php endif; ?>
                        <?php foreach ($pegawai_list as $peg): ?>
                            <option value="<?= htmlspecialchars($peg['nama_pegawai']); ?>" <?= ($pic_terpilih === $peg['nama_pegawai']) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($peg['nama_pegawai']); ?> (<?= htmlspecialchars($peg['jabatan']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-1">
                    <label class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">Tanggal Pengajuan</label>
                    <input type="date" name="tanggal_pengajuan" class="form-control lv-input" value="<?= htmlspecialchars($is_edit ? $rab_edit_data['tanggal_pengajuan'] : date('Y-m-d')); ?>" required>
                </div>
            </div>
        </div>

        <!-- 2. PENGATURAN PPN (MARKUP OTOMATIS) -->
        <?php 
        $ppn_is_active = $is_edit ? !empty($rab_edit_data['ppn_aktif']) : false;
        $ppn_val = $is_edit ? (float)$rab_edit_data['ppn_persen'] : 1.3;
        ?>
        <div class="ppn-box mb-4 shadow-sm bg-white border">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="form-check form-switch mb-1">
                        <input class="form-check-input" type="checkbox" role="switch" id="ppn_aktif" name="ppn_aktif" value="1" <?= $ppn_is_active ? 'checked' : ''; ?> style="width: 2.5em; height: 1.3em;">
                        <label class="form-check-label fw-bold text-dark ms-2 pt-1" for="ppn_aktif" style="cursor: pointer; font-size: 0.95rem;">
                            <i class="fa-solid fa-percent me-1 text-success"></i> Aktifkan Perhitungan PPN (Markup Otomatis)
                        </label>
                    </div>
                    <div class="text-muted small ms-1">Jika diaktifkan, harga satuan barang otomatis di-markup sesuai persentase PPN secara real-time.</div>
                </div>
                <div class="col-md-6 d-flex align-items-center justify-content-md-end gap-2 mt-3 mt-md-0">
                    <label class="fw-semibold text-dark small m-0">Persentase PPN:</label>
                    <div class="input-group" style="width: 150px;">
                        <input type="number" step="0.1" min="0" max="100" id="ppn_persen" name="ppn_persen" class="form-control lv-input text-center fw-bold fs-6" value="<?= $ppn_val; ?>" <?= $ppn_is_active ? '' : 'disabled'; ?>>
                        <span class="input-group-text bg-white fw-bold">%</span>
                    </div>
                    <span class="badge <?= $ppn_is_active ? 'bg-success' : 'bg-secondary'; ?> opacity-75 small py-2 px-3 fs-6" id="badge_status_ppn">
                        <?= $ppn_is_active ? 'Aktif' : 'Non-Aktif'; ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- 3. CONTAINER RINCIAN UNIT KERJA & ITEM BERTINGKAT -->
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div>
                <h5 class="fw-bold m-0 text-dark">
                    <i class="fa-solid fa-layer-group me-2 text-primary"></i> Rincian Unit Kerja & Daftar Item Barang
                </h5>
                <small class="text-muted">Kelola unit kerja dan baris item barang lengkap dengan subtotal masing-masing unit kerja.</small>
            </div>
            <button type="button" class="btn btn-success fw-bold shadow-sm px-3 py-2" id="btn-tambah-unit">
                <i class="fa-solid fa-folder-plus me-2"></i> + Tambah Unit Kerja Baru
            </button>
        </div>

        <!-- CONTAINER TEMPAT UNIT KERJA BERADA (BISA SCROLL LEPAS DI HALAMAN) -->
        <div id="container-unit-kerja">
            <!-- Unit Kerja Blocks dimasukkan oleh JavaScript -->
        </div>

        <!-- ======================================================== -->
        <!-- REKAPITULASI DARI MASING-MASING UNIT KERJA & GRAND TOTAL -->
        <!-- ======================================================== -->
        <div class="card p-3 mb-4 rekap-card">
            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom flex-wrap gap-2">
                <h6 class="fw-bold m-0 text-dark d-flex align-items-center">
                    <i class="fa-solid fa-table-list me-2 text-success"></i> Rekapitulasi Subtotal Biaya per Unit Kerja
                </h6>
                <span class="badge bg-light text-muted border" id="rekap-unit-badge">0 Unit Terdata</span>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle mb-0" id="tabel-rekap-unit">
                    <thead class="table-light">
                        <tr style="font-size: 0.8rem;">
                            <th style="width: 45px;" class="text-center">No</th>
                            <th style="width: 80px;" class="text-center">Kode Unit</th>
                            <th>Nama Unit Kerja</th>
                            <th style="width: 140px;" class="text-center">Jumlah Item</th>
                            <th style="width: 220px;" class="text-end">Subtotal Anggaran</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-rekap-unit">
                        <!-- Diisi otomatis oleh JavaScript -->
                    </tbody>
                    <tfoot>
                        <tr class="table-success fw-bold">
                            <td colspan="4" class="text-end text-uppercase" style="font-size: 0.9rem;">
                                GRAND TOTAL KESELURUHAN (HPS):
                            </td>
                            <td class="text-end text-success fs-5" id="rekap-grand-total">
                                Rp 0
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- 4. PENGESAHAN / TANDA TANGAN (DENGAN TOMBOL DROPDOWN & PILIH PEGAWAI DARI MASTER) -->
        <div class="card p-4 mb-4 bg-white border rounded-3 shadow-sm">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center pb-2 border-bottom">
                <i class="fa-solid fa-signature me-2 text-primary"></i> Pengesahan & Tanda Tangan Dokumen
            </h5>

            <!-- KOLOM TANGGAL TTD FLEKSIBEL (SESUAI PERMINTAAN USER) -->
            <div class="row mb-3">
                <div class="col-12">
                    <div class="p-3 border rounded-3 bg-white" style="background-color: #F8FAFC !important;">
                        <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.85rem;">
                            <i class="fa-solid fa-calendar-day me-1 text-primary"></i> Tempat & Tanggal Penandatanganan Dokumen (Muncul di Atas TTD Kepala Bagian Umum):
                        </label>
                        <?php 
                        $val_tgl_ttd = $is_edit ? ($rab_edit_data['tanggal_ttd'] ?? ('Jember, ' . date('d F Y', strtotime($rab_edit_data['tanggal_pengajuan'])))) : ('Jember, ' . date('d F Y'));
                        ?>
                        <input type="text" name="tanggal_ttd" class="form-control lv-input fw-semibold" placeholder="Contoh: Jember, 02 November 2026 atau Jember, 15 Agustus 2026" value="<?= htmlspecialchars($val_tgl_ttd); ?>">
                        <div class="text-muted small mt-1" style="font-size: 0.72rem;">*Fleksibel: dapat diubah sesuai format tanggal & lokasi pengesahan (contoh: <i>Jember, 23 Agustus 2026</i>).</div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Kolom 1: Wakil Koordinator -->
                <div class="col-md-6 mb-3">
                    <div class="p-3 border rounded-3 bg-light h-100">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold text-primary" style="font-size: 0.95rem;">
                                <i class="fa-solid fa-user-check me-1"></i> Wakil Koordinator
                            </span>
                            <button type="button" class="btn btn-xs btn-outline-primary btn-pilih-pegawai-modal py-1 px-2" style="font-size: 0.75rem;" data-target-nama="#ttd_wakil" data-target-nip="#nip_wakil" data-target-label="Wakil Koordinator">
                                <i class="fa-solid fa-address-book me-1"></i> Cari Data Pegawai
                            </button>
                        </div>
                        <div class="mb-2">
                            <label class="form-label text-muted small mb-1">Pilih dari Master Pegawai (Otomatis NIP):</label>
                            <select class="form-select form-select-sm select-pegawai-auto bg-white" data-target-nama="#ttd_wakil" data-target-nip="#nip_wakil">
                                <option value="">-- Pilih Pegawai --</option>
                                <?php foreach ($pegawai_list as $peg): ?>
                                    <option value="<?= htmlspecialchars($peg['nama_pegawai']); ?>" data-nip="<?= htmlspecialchars($peg['nik']); ?>" <?= ($is_edit && $rab_edit_data['ttd_wakil_koordinator'] === $peg['nama_pegawai']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($peg['nama_pegawai']); ?> (<?= htmlspecialchars($peg['nik']); ?> - <?= htmlspecialchars($peg['jabatan']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label text-dark small fw-semibold mb-1">Nama Lengkap & Gelar:</label>
                            <input type="text" name="ttd_wakil_koordinator" id="ttd_wakil" class="form-control form-control-sm lv-input bg-white" placeholder="Nama Wakil Koordinator" value="<?= htmlspecialchars($is_edit ? $rab_edit_data['ttd_wakil_koordinator'] : ''); ?>">
                        </div>
                        <div>
                            <label class="form-label text-dark small fw-semibold mb-1">NIP / NIK (Otomatis Mengikuti):</label>
                            <input type="text" name="nip_wakil_koordinator" id="nip_wakil" class="form-control form-control-sm lv-input bg-white" placeholder="NIP Wakil Koordinator" value="<?= htmlspecialchars($is_edit ? $rab_edit_data['nip_wakil_koordinator'] : ''); ?>">
                        </div>
                    </div>
                </div>

                <!-- Kolom 2: Kepala Bagian Umum -->
                <div class="col-md-6 mb-3">
                    <div class="p-3 border rounded-3 bg-light h-100">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold text-primary" style="font-size: 0.95rem;">
                                <i class="fa-solid fa-user-tie me-1"></i> Kepala Bagian Umum
                            </span>
                            <button type="button" class="btn btn-xs btn-outline-primary btn-pilih-pegawai-modal py-1 px-2" style="font-size: 0.75rem;" data-target-nama="#ttd_kabag" data-target-nip="#nip_kabag" data-target-label="Kepala Bagian Umum">
                                <i class="fa-solid fa-address-book me-1"></i> Cari Data Pegawai
                            </button>
                        </div>
                        <div class="mb-2">
                            <label class="form-label text-muted small mb-1">Pilih dari Master Pegawai (Otomatis NIP):</label>
                            <select class="form-select form-select-sm select-pegawai-auto bg-white" data-target-nama="#ttd_kabag" data-target-nip="#nip_kabag">
                                <option value="">-- Pilih Pegawai --</option>
                                <?php foreach ($pegawai_list as $peg): ?>
                                    <option value="<?= htmlspecialchars($peg['nama_pegawai']); ?>" data-nip="<?= htmlspecialchars($peg['nik']); ?>" <?= ($is_edit && $rab_edit_data['ttd_kepala_bagian'] === $peg['nama_pegawai']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($peg['nama_pegawai']); ?> (<?= htmlspecialchars($peg['nik']); ?> - <?= htmlspecialchars($peg['jabatan']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label text-dark small fw-semibold mb-1">Nama Lengkap & Gelar:</label>
                            <input type="text" name="ttd_kepala_bagian" id="ttd_kabag" class="form-control form-control-sm lv-input bg-white" placeholder="Nama Kepala Bagian Umum" value="<?= htmlspecialchars($is_edit ? $rab_edit_data['ttd_kepala_bagian'] : ''); ?>">
                        </div>
                        <div>
                            <label class="form-label text-dark small fw-semibold mb-1">NIP / NIK (Otomatis Mengikuti):</label>
                            <input type="text" name="nip_kepala_bagian" id="nip_kabag" class="form-control form-control-sm lv-input bg-white" placeholder="NIP Kepala Bagian Umum" value="<?= htmlspecialchars($is_edit ? $rab_edit_data['nip_kepala_bagian'] : ''); ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. STICKY BOTTOM BAR: GRAND TOTAL & AKSI SIMPAN -->
        <div class="card p-3 rounded-3 text-white sticky-summary-bar border-0" style="background-color: #111827;">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <span class="text-uppercase tracking-wider small fw-bold text-light opacity-75">JUMLAH TOTAL KESELURUHAN (SEMUA UNIT KERJA):</span>
                    <div class="small text-muted" id="total-unit-summary">0 Unit Kerja • 0 Item Total</div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center">
                        <span class="fs-4 fw-bold text-success me-2">Rp</span>
                        <input type="number" name="grand_total" id="grand_total" class="form-control-plaintext fs-3 fw-bold text-success text-end p-0" value="<?= $is_edit ? (float)$rab_edit_data['grand_total'] : '0'; ?>" readonly style="width: 250px;">
                    </div>
                    <div class="d-flex gap-2">
                        <a href="index.php?page=rab" class="btn btn-outline-light px-3 py-2 fw-semibold">
                            Batal
                        </a>
                        <button type="submit" name="<?= $is_edit ? 'simpan_edit_rab' : 'simpan_rab'; ?>" class="btn btn-success px-4 py-2 fw-bold shadow">
                            <i class="fa-solid fa-circle-check me-2"></i> <?= $is_edit ? 'Simpan Perubahan RAB' : 'Simpan RAB & HPS'; ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </form>
</div>

<!-- ======================================================== -->
<!-- MODAL PICKER PEGAWAI: PENCARIAN CEPAT DENGAN TABEL       -->
<!-- ======================================================== -->
<div class="modal fade" id="modalPickerPegawai" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title fw-bold m-0 text-dark">
                    <i class="fa-solid fa-address-book me-2 text-primary"></i> Pilih Pegawai Penandatangan (<span id="modal-picker-target-label">Wakil Koordinator</span>)
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-white">
                <div class="mb-3">
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" id="cari_pegawai_input" class="form-control lv-input" placeholder="Ketik nama pegawai, NIP, atau jabatan...">
                    </div>
                </div>
                <div class="table-responsive" style="max-height: 380px;">
                    <table class="table table-hover align-middle mb-0" id="tabel_pilih_pegawai">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>Nama Pegawai</th>
                                <th>NIP / NIK</th>
                                <th>Jabatan / Unit</th>
                                <th class="text-center" style="width: 100px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pegawai_list as $peg): ?>
                            <tr class="row-pegawai-item">
                                <td class="fw-semibold text-dark peg-nama"><?= htmlspecialchars($peg['nama_pegawai']); ?></td>
                                <td class="peg-nip" style="font-family: monospace;"><?= htmlspecialchars($peg['nik']); ?></td>
                                <td class="text-muted small peg-jab"><?= htmlspecialchars($peg['jabatan']); ?></td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-primary btn-pilih-ini px-3" data-nama="<?= htmlspecialchars($peg['nama_pegawai']); ?>" data-nip="<?= htmlspecialchars($peg['nik']); ?>">
                                        <i class="fa-solid fa-check me-1"></i> Pilih
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ======================================================================= -->
<!-- TAMPILAN TABEL DAFTAR RAB (INDEX)                                       -->
<!-- ======================================================================= -->
<div class="container-fluid py-4 px-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h3 class="fw-bold m-0" style="color: #111827; font-size: 1.5rem;">Rencana Anggaran Biaya (RAB) / HPS</h3>
            <p class="mt-1 mb-0" style="color: #6B7280; font-size: 0.875rem;">Kelola pengajuan estimasi dana pengadaan barang per unit kerja lengkap dengan PPN & pengesahan.</p>
        </div>
        <a href="index.php?page=rab&act=tambah" class="lv-btn-dark d-flex align-items-center shadow-sm">
            <i class="fa-solid fa-plus me-2"></i> Buat RAB Baru (Halaman Penuh)
        </a>
    </div>

    <?= $pesan; ?>

    <?php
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

    $where = [];
    if (!empty($cari)) {
        $where[] = "(nama_kegiatan LIKE '%$cari%' OR kode_rab LIKE '%$cari%' OR unit_kerja LIKE '%$cari%' OR nama_pengaju LIKE '%$cari%' OR pekerjaan LIKE '%$cari%')";
    }
    if (!empty($f_tanggal)) {
        $where[] = "DATE(tanggal_pengajuan) = '$f_tanggal'";
    }

    $is_live_month = false;
    if ($f_bulan === 'live') {
        $where[] = "MONTH(tanggal_pengajuan) = '$cur_month'";
        if ($f_tahun <= 0) {
            $where[] = "(YEAR(tanggal_pengajuan) = '$cur_year' OR tahun_anggaran = '$cur_year')";
        }
        $is_live_month = true;
    } elseif ($f_bulan === 'all') {
        $is_live_month = false;
    } elseif (is_numeric($f_bulan) && (int)$f_bulan >= 1 && (int)$f_bulan <= 12) {
        $b_int = (int)$f_bulan;
        $where[] = "MONTH(tanggal_pengajuan) = '$b_int'";
    }

    if ($f_tahun > 0) {
        $where[] = "(YEAR(tanggal_pengajuan) = '$f_tahun' OR tahun_anggaran = '$f_tahun')";
    }
    $where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

    $tampil = mysqli_query($conn, "SELECT * FROM rab $where_sql ORDER BY id DESC");
    $rows_rab = [];
    if ($tampil) {
        while ($r = mysqli_fetch_array($tampil)) {
            $rows_rab[] = $r;
        }
    }
    $is_filtered = (!empty($cari) || !empty($f_tanggal) || $f_bulan !== 'live' || !empty($f_tahun));

    // Pagination Setup (20 Data per Halaman)
    $limit = 20;
    $cur_page = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
    $total_data = count($rows_rab);
    $total_pages = ceil($total_data / $limit);
    $offset = ($cur_page - 1) * $limit;
    $rows_rab_paged = array_slice($rows_rab, $offset, $limit);
    ?>

    <!-- FILTER PENCARIAN TANGGAL, BULAN, TAHUN & NAMA -->
    <div class="card lv-card bg-white mb-4 border shadow-sm">
        <div class="card-body p-3">
            <form method="GET" action="index.php" class="row g-2 align-items-end">
                <input type="hidden" name="page" value="rab">
                
                <div class="col-lg-4 col-md-6">
                    <label class="form-label fw-semibold text-dark small mb-1">
                        <i class="fa-solid fa-magnifying-glass me-1 text-primary"></i> Cari Nama / Kata Kunci
                    </label>
                    <input type="text" name="cari" class="form-control lv-input" placeholder="Nama kegiatan, kode RAB, pekerjaan, unit..." value="<?= htmlspecialchars($cari); ?>">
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

                <div class="col-lg-2 col-md-3 col-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary lv-btn-primary w-100 justify-content-center py-2" title="Terapkan Filter">
                        <i class="fa-solid fa-filter"></i> Filter
                    </button>
                    <?php if ($is_filtered): ?>
                        <a href="index.php?page=rab" class="btn btn-outline-secondary lv-btn-outline px-2.5 py-2" title="Reset Filter">
                            <i class="fa-solid fa-rotate-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>

                        <?php if ($is_filtered): ?>
                <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-2.5 py-1.5" style="font-size: 0.75rem;">
                        <i class="fa-solid fa-filter me-1"></i> Filter Aktif: 
                        <?= !empty($cari) ? "Keyword: '<b>" . htmlspecialchars($cari) . "</b>' " : ''; ?>
                        <?= !empty($f_tanggal) ? "Tanggal: <b>" . date('d/m/Y', strtotime($f_tanggal)) . "</b> " : ''; ?>
                        <?= ($f_bulan === 'all') ? "<b>Semua Bulan</b> " : (($f_bulan !== 'live' && is_numeric($f_bulan)) ? "Bulan: <b>" . $daftar_bulan[(int)$f_bulan] . "</b> " : ''); ?>
                        <?= !empty($f_tahun) ? "Tahun: <b>" . $f_tahun . "</b> " : ''; ?>
                        (<b><?= count($rows_rab); ?></b> data ditemukan)
                    </span>
                    <a href="index.php?page=rab" class="text-danger small text-decoration-none fw-semibold">
                        <i class="fa-solid fa-xmark me-1"></i> Reset Filter
                    </a>
                </div>
            <?php elseif ($f_bulan === 'live'): ?>
                <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="small text-muted d-flex align-items-center">
                        <span class="badge bg-success bg-opacity-10 text-success border border-success me-2 px-2 py-1">
                            <i class="fa-solid fa-circle-dot me-1"></i> Live Bulan Ini (<?= $nama_bulan_ini; ?> <?= $cur_year; ?>)
                        </span>
                        <span>Otomatis berganti bulan berikutnya saat masuk bulan baru &bull; Ditemukan <b><?= count($rows_rab); ?></b> data</span>
                    </div>
                    <a href="index.php?page=rab&bulan=all" class="small text-primary text-decoration-none fw-semibold">
                        <i class="fa-solid fa-clock-rotate-left me-1"></i> Tampilkan Semua Riwayat Bulan
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card lv-card bg-white mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-borderless align-middle mb-0">
                    <thead class="lv-thead">
                        <tr>
                            <th class="ps-4">Tanggal</th>
                            <th>Kode RAB</th>
                            <th>Kegiatan & Pekerjaan</th>
                            <th>Unit Kerja Induk</th>
                            <th>Status PPN</th>
                            <th>Grand Total</th>
                            <th class="text-end pe-4" style="width: 140px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="lv-tbody">
                        <?php
                        if (count($rows_rab) === 0):
                        ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-folder-open fs-1 mb-3 text-secondary opacity-50 d-block"></i>
                                <?= $is_filtered ? 'Tidak ada data RAB yang sesuai dengan kriteria filter.' : 'Belum ada data RAB. Silakan klik tombol <b>Buat RAB Baru</b> di atas untuk membuat dokumen HPS baru.'; ?>
                            </td>
                        </tr>
                        <?php
                        endif;
                        foreach($rows_rab_paged as $data):
                        ?>
                        <tr>
                            <td class="ps-4" style="color: #6B7280; font-size: 0.8rem;"><?= date('d M Y', strtotime($data['tanggal_pengajuan'])); ?></td>
                            <td><span class="lv-badge bg-primary bg-opacity-10 text-primary border border-primary" style="font-family: monospace; font-size: 0.7rem;"><?= $data['kode_rab']; ?></span></td>
                            <td>
                                <div class="fw-semibold" style="color: #111827;"><?= htmlspecialchars($data['nama_kegiatan']); ?></div>
                                <?php if (!empty($data['pekerjaan'])): ?>
                                    <div class="text-muted text-truncate small" style="max-width: 280px;" title="<?= htmlspecialchars($data['pekerjaan']); ?>">
                                        <?= htmlspecialchars($data['pekerjaan']); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="color: #4B5563; font-size: 0.85rem;"><?= htmlspecialchars($data['unit_kerja']); ?></td>
                            <td>
                                <?php if (!empty($data['ppn_aktif'])): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success">
                                        <i class="fa-solid fa-check me-1"></i> PPN <?= (float)$data['ppn_persen']; ?>%
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-light text-secondary border">Non-PPN</span>
                                <?php endif; ?>
                            </td>
                            <td><div class="fw-bold text-success">Rp <?= number_format($data['grand_total'], 0, ',', '.'); ?></div></td>
                            <td class="text-end pe-4 text-nowrap">
                                <div class="btn-action-group justify-content-end">
                                    <a href="cetak_rab.php?id=<?= $data['id']; ?>" target="_blank" class="btn-action-pill btn-action-pdf" title="Cetak PDF / HPS">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </a>
                                    <a href="cetak_rab.php?id=<?= $data['id']; ?>&format=excel" target="_blank" class="btn-action-pill btn-action-excel" title="Ekspor Excel (.xls)">
                                        <i class="fa-solid fa-file-excel"></i>
                                    </a>
                                    <a href="index.php?page=rab&act=edit&id=<?= $data['id']; ?>" class="btn-action-pill btn-action-edit" title="Edit Lengkap RAB">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    <a href="index.php?page=rab&hapus=<?= $data['id']; ?>" class="btn-action-pill btn-action-delete" onclick="return confirm('Yakin ingin menghapus RAB <?= $data['kode_rab']; ?> beserta rincian itemnya?');" title="Hapus Dokumen RAB">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (count($rows_rab) == 0): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <?php if ($f_bulan === 'live'): ?>
                                    <i class="fa-regular fa-calendar-xmark fa-2x mb-2 d-block opacity-50 text-secondary"></i>
                                    <div>Belum ada dokumen RAB untuk bulan ini (<b><?= $nama_bulan_ini; ?> <?= $cur_year; ?></b>).</div>
                                    <div class="mt-2">
                                        <a href="index.php?page=rab&bulan=all" class="btn btn-sm btn-outline-primary">
                                            <i class="fa-solid fa-clock-rotate-left me-1"></i> Tampilkan Semua Riwayat Bulan
                                        </a>
                                    </div>
                                <?php elseif ($is_filtered): ?>
                                    <i class="fa-solid fa-filter-circle-xmark fa-2x mb-2 d-block opacity-50"></i>
                                    Tidak ada dokumen RAB yang cocok dengan filter yang dipilih.
                                    <div class="mt-2">
                                        <a href="index.php?page=rab" class="btn btn-sm btn-outline-secondary">Reset ke Bulan Ini</a>
                                    </div>
                                <?php else: ?>
                                    Belum ada data pengajuan RAB.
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
<?php endif; ?>

<!-- ======================================================== -->
<!-- JAVASCRIPT HIERARKI UNIT KERJA, ITEM & PPN AUTOMATION     -->
<!-- ======================================================== -->
<script>
$(document).ready(function() {
    // 1. DATA MASTER DARI DATABASE
    const stokMaster = <?php echo json_encode($stok_list, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    const unitMaster = <?php echo json_encode($unit_list, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    const isEditMode = <?= $is_edit ? 'true' : 'false'; ?>;
    const existingUnitsData = <?php echo json_encode($existing_units_data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

    // Helper HTML encode
    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Helper Generator Huruf Abjad Excel (A..Z, AA..ZZ, dll tanpa batas)
    function getAbjad(num) {
        let s = '';
        let n = num + 1;
        while (n > 0) {
            let rem = (n - 1) % 26;
            s = String.fromCharCode(65 + rem) + s;
            n = Math.floor((n - 1) / 26);
        }
        return s;
    }

    // Bangun HTML options untuk Dropdown Stok Barang
    let stokOptionsHtml = '';
    stokMaster.forEach(function(item) {
        let hrgFmt = (parseFloat(item.harga_satuan) || 0).toLocaleString('id-ID');
        stokOptionsHtml += `<option value="${escapeHtml(item.kode_barang)}">${escapeHtml(item.nama_barang)} (Kode: ${escapeHtml(item.kode_barang)} | Rp ${hrgFmt})</option>`;
    });

    // Helper mencari data barang berdasarkan kode atau nama
    function cariDataBarang(query) {
        if (!query) return null;
        let q = query.trim().toLowerCase();
        
        // Cek kecocokan kode barang persis
        let matchKode = stokMaster.find(s => s.kode_barang && s.kode_barang.trim().toLowerCase() === q);
        if (matchKode) return matchKode;

        // Cek kecocokan nama barang persis
        let matchNama = stokMaster.find(s => s.nama_barang && s.nama_barang.trim().toLowerCase() === q);
        if (matchNama) return matchNama;

        // Cek kecocokan nama parsial
        let matchPartial = stokMaster.find(s => s.nama_barang && s.nama_barang.trim().toLowerCase().includes(q));
        if (matchPartial) return matchPartial;

        return null;
    }

    // Fungsi membuat 1 baris Item
    function buatBarisItemHtml(itemData = null, defaultTgl = '') {
        let tgl = '';
        let kode = '';
        let nama = '';
        let sat = '';
        let harga = 0;
        let baseHarga = 0;
        let qty = 1;
        let total = 0;

        if (itemData) {
            tgl = itemData.tanggal_item || '';
            kode = itemData.kode_barang || itemData.kode_transaksi || '';
            nama = itemData.final_nama_barang || itemData.nama_barang || '';
            sat = itemData.final_satuan || itemData.satuan || 'Pcs';
            harga = parseFloat(itemData.harga_satuan) || 0;
            baseHarga = harga;
            qty = parseInt(itemData.qty) || 1;
            total = parseFloat(itemData.total_harga) || (harga * qty);
        } else {
            if (!defaultTgl) {
                let today = new Date();
                let dd = String(today.getDate()).padStart(2, '0');
                let mm = String(today.getMonth() + 1).padStart(2, '0');
                let yyyy = today.getFullYear();
                defaultTgl = `${dd}/${mm}/${yyyy}`;
            }
            tgl = defaultTgl;
        }

        let isPpn = $('#ppn_aktif').is(':checked');
        let persen = parseFloat($('#ppn_persen').val()) || 0;
        if (itemData && isPpn && persen > 0) {
            // Estimasi base harga jika belum tersimpan murni
            baseHarga = Math.round(harga / (1 + (persen / 100)));
        }

        return `
            <tr class="row-item">
                <td class="text-center row-number" style="width: 35px; color: #6B7280; font-size: 0.8rem; font-weight: 600;">1</td>
                <td style="width: 105px;">
                    <input type="hidden" name="item_unit_kerja[]" class="input-row-unit">
                    <input type="text" name="item_tanggal[]" class="form-control form-control-sm lv-input p-1 text-center input-tgl" placeholder="dd/mm/yyyy" value="${escapeHtml(tgl)}" style="font-size: 0.8rem;">
                </td>
                <td style="width: 125px;">
                    <input type="text" name="item_kode_barang[]" class="form-control form-control-sm lv-input p-1 text-center input-kode-barang" placeholder="Kode Barang" value="${escapeHtml(kode)}" style="font-size: 0.8rem; font-family: monospace; font-weight: 600;">
                    <input type="hidden" name="item_kode_transaksi[]" class="input-kode-transaksi" value="${escapeHtml(kode)}">
                </td>
                <td>
                    <div class="d-flex flex-column gap-1">
                        <select class="form-select form-select-sm select-stok py-0 px-2 text-dark" style="font-size: 0.8rem; height: 28px; font-weight: 500;">
                            <option value="">-- Pilih dari Master Stok Barang (Otomatis) --</option>
                            ${stokOptionsHtml}
                            <option value="__manual__">+ Ketik Nama Barang Manual / Non-Stok...</option>
                        </select>
                        <input type="text" name="item_nama_barang[]" class="form-control form-control-sm lv-input p-1 input-nama-barang" list="datalist_master_stok" placeholder="Nama barang / uraian..." value="${escapeHtml(nama)}" required style="font-size: 0.85rem;">
                    </div>
                </td>
                <td style="width: 85px;">
                    <input type="text" name="item_satuan[]" class="form-control form-control-sm lv-input p-1 text-center input-satuan" placeholder="Pcs/Btl" value="${escapeHtml(sat)}" style="font-size: 0.8rem;">
                </td>
                <td style="width: 135px;">
                    <input type="hidden" class="input-base-price" value="${baseHarga}">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text p-1 text-muted" style="font-size: 0.75rem;">Rp</span>
                        <input type="number" name="item_harga_satuan[]" class="form-control form-control-sm lv-input p-1 text-end input-harga" placeholder="0" min="0" value="${harga}" required style="font-size: 0.8rem; font-weight: 600;">
                    </div>
                </td>
                <td style="width: 75px;">
                    <input type="number" name="item_qty[]" class="form-control form-control-sm lv-input p-1 text-center input-qty" value="${qty}" min="1" required style="font-size: 0.85rem; font-weight: 600;">
                </td>
                <td style="width: 145px;">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text p-1 text-muted fw-bold" style="font-size: 0.75rem;">Rp</span>
                        <input type="number" name="item_total_harga[]" class="form-control form-control-sm lv-input p-1 text-end bg-light fw-bold input-total" value="${total}" readonly style="font-size: 0.85rem; color: #111827;">
                    </div>
                </td>
                <td style="width: 40px;" class="text-center">
                    <button type="button" class="btn btn-link text-danger p-0 btn-hapus-item" title="Hapus baris ini">
                        <i class="fa-solid fa-circle-xmark fs-5"></i>
                    </button>
                </td>
            </tr>
        `;
    }

    // Fungsi menerapkan data barang ke elemen baris
    function terapkanDataBarangKeBaris(tr, itemObj) {
        if (!itemObj) return;

        let kode = itemObj.kode_barang || '';
        let nama = itemObj.nama_barang || '';
        let sat  = itemObj.satuan || 'Pcs';
        let baseHarga = parseFloat(itemObj.harga_satuan) || 0;

        tr.find('.input-kode-barang').val(kode);
        tr.find('.input-kode-transaksi').val(kode);
        tr.find('.input-nama-barang').val(nama);
        tr.find('.input-satuan').val(sat);
        tr.find('.input-base-price').val(baseHarga);

        // Sinkronkan select dropdown jika cocok
        let sel = tr.find('.select-stok');
        if (sel.find(`option[value="${kode}"]`).length > 0) {
            sel.val(kode);
        }

        // Kalkulasi harga satuan berdasarkan PPN aktif/tidak
        hitungHargaItem(tr);
    }

    // Fungsi membuat 1 Blok Unit Kerja Baru
    function tambahUnitKerja(defaultNama = '', itemsArray = null) {
        let currentBlocks = $('.unit-block').length;
        let huruf = getAbjad(currentBlocks);

        // Buat opsi dropdown Unit Kerja dari master unit_kerja
        let unitOptionsHtml = '';
        let adaDiMaster = false;
        unitMaster.forEach(function(u) {
            let isMatch = (defaultNama && u.trim().toLowerCase() === defaultNama.trim().toLowerCase());
            if (isMatch) adaDiMaster = true;
            unitOptionsHtml += `<option value="${escapeHtml(u)}" ${isMatch ? 'selected' : ''}>${escapeHtml(u)}</option>`;
        });

        let isCustom = (defaultNama && !adaDiMaster);
        let customVal = isCustom ? defaultNama : '';
        let finalVal = defaultNama || '';

        // Siapkan baris item awal
        let rowsHtml = '';
        if (itemsArray && itemsArray.length > 0) {
            itemsArray.forEach(function(it) {
                rowsHtml += buatBarisItemHtml(it);
            });
        } else {
            rowsHtml = buatBarisItemHtml();
        }

        let unitHtml = `
            <div class="unit-kerja-card unit-block">
                <div class="unit-kerja-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2 flex-grow-1 flex-wrap">
                        <span class="badge bg-success fw-bold unit-abjad px-3 py-2 shadow-sm" style="font-size: 0.9rem;">Unit ${huruf}</span>
                        <label class="fw-bold text-dark small m-0"><i class="fa-solid fa-building-user me-1 text-success"></i> Unit Kerja:</label>
                        
                        <!-- Dropdown Unit Kerja Master Pegawai -->
                        <select class="form-select form-select-sm unit-name-select fw-semibold bg-white" style="min-width: 240px; max-width: 340px;">
                            <option value="">-- Pilih Unit Kerja Master --</option>
                            ${unitOptionsHtml}
                            <option value="__custom__" ${isCustom ? 'selected' : ''}>+ Input Unit Kerja Lainnya (Ketik Manual)...</option>
                        </select>

                        <!-- Input Text jika memilih manual/custom -->
                        <input type="text" class="form-control form-control-sm lv-input unit-name-custom fw-semibold bg-white ${isCustom ? '' : 'd-none'}" style="max-width: 280px;" placeholder="Ketik nama unit kerja..." value="${escapeHtml(customVal)}">
                        <input type="hidden" class="unit-name-final" value="${escapeHtml(finalVal)}">
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary btn-tambah-item-baris py-1 px-3" style="font-size: 0.8rem;" title="Tambah 1 baris item dalam unit ini">
                            <i class="fa-solid fa-plus me-1"></i> + Item
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-unit py-1 px-2" style="font-size: 0.8rem;" title="Hapus seluruh Unit Kerja ini">
                            <i class="fa-solid fa-trash-can me-1"></i> Hapus Unit
                        </button>
                    </div>
                </div>

                <div class="p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0" style="border-color: #E2E8F0;">
                            <thead class="table-light text-center" style="font-size: 0.8rem;">
                                <tr>
                                    <th style="width: 35px;">No</th>
                                    <th style="width: 105px;">Tanggal</th>
                                    <th style="width: 125px;">Kode Barang</th>
                                    <th>Nama Barang / Uraian</th>
                                    <th style="width: 85px;">Satuan</th>
                                    <th style="width: 135px;">Harga Satuan</th>
                                    <th style="width: 75px;">Qty</th>
                                    <th style="width: 145px;">Jumlah (Rp)</th>
                                    <th style="width: 40px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="tbody-items">
                                ${rowsHtml}
                            </tbody>
                            <tfoot>
                                <tr style="background-color: #F8FAFC;">
                                    <td colspan="7" class="text-end fw-bold py-2 text-dark" style="font-size: 0.85rem;">Subtotal Unit Ini:</td>
                                    <td class="text-end fw-bold py-2 text-success subtotal-unit-display" style="font-size: 0.95rem;">Rp 0</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="p-2 px-3 bg-white border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary btn-tambah-item-baris py-1 px-3" style="font-size: 0.8rem;">
                            <i class="fa-solid fa-plus me-1"></i> + Tambah 1 Item
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-tambah-5-item py-1 px-3" style="font-size: 0.8rem;">
                            <i class="fa-solid fa-layer-group me-1"></i> + Tambah 5 Item Sekaligus
                        </button>
                    </div>
                    <small class="text-muted item-count-badge fw-semibold">1 Item</small>
                </div>
            </div>
        `;

        let newCard = $(unitHtml);
        $('#container-unit-kerja').append(newCard);

        // Jika data item sudah ada (mode edit), sinkronkan nilai dropdown select stok
        if (itemsArray && itemsArray.length > 0) {
            newCard.find('.row-item').each(function(idx) {
                let it = itemsArray[idx];
                if (it && it.kode_barang) {
                    $(this).find('.select-stok').val(it.kode_barang);
                }
            });
        }

        sinkronisasiSemua();
        return newCard;
    }

    // Inisialisasi Tampilan Form (Mode Edit vs Mode Tambah)
    if ($('#container-unit-kerja').length > 0) {
        if (isEditMode && existingUnitsData) {
            // Mode Edit: Buat unit kerja sesuai data yang sudah ada di database
            let unitKeys = Object.keys(existingUnitsData);
            if (unitKeys.length > 0) {
                unitKeys.forEach(function(uName) {
                    tambahUnitKerja(uName, existingUnitsData[uName]);
                });
            } else {
                tambahUnitKerja('Kantor Pusat');
            }
        } else if ($('.unit-block').length === 0) {
            // Mode Tambah Baru: Buat default 2 unit
            tambahUnitKerja('Tim Penghijauan');
            tambahUnitKerja('Kantor Pusat');
        }
    }

    // 2. EVENT LISTENER UNIT KERJA
    // Tambah Unit Kerja Baru & Auto-Scroll ke Unit Baru
    $('#btn-tambah-unit').click(function() {
        let card = tambahUnitKerja('');
        if (card && card.offset()) {
            $('html, body').animate({
                scrollTop: card.offset().top - 90
            }, 300);
        }
    });

    // Hapus Unit Kerja
    $(document).on('click', '.btn-hapus-unit', function() {
        if ($('.unit-block').length <= 1) {
            alert('Minimal harus ada 1 Unit Kerja dalam dokumen RAB.');
            return;
        }
        if (confirm('Yakin ingin menghapus seluruh Unit Kerja ini beserta seluruh item di dalamnya?')) {
            $(this).closest('.unit-block').remove();
            sinkronisasiSemua();
        }
    });

    // Pilihan Dropdown Unit Kerja Berubah
    $(document).on('change', '.unit-name-select', function() {
        let card = $(this).closest('.unit-block');
        let val = $(this).val();
        let customInput = card.find('.unit-name-custom');
        let finalInput = card.find('.unit-name-final');

        if (val === '__custom__') {
            customInput.removeClass('d-none').focus();
            finalInput.val(customInput.val().trim());
        } else {
            customInput.addClass('d-none');
            finalInput.val(val);
        }
        sinkronisasiSemua();
    });

    // Input Teks Unit Kerja Manual
    $(document).on('input', '.unit-name-custom', function() {
        let card = $(this).closest('.unit-block');
        card.find('.unit-name-final').val($(this).val().trim());
        sinkronisasiSemua();
    });

    // 3. EVENT LISTENER ITEM BARANG
    // Tambah 1 Item & Smooth Scroll
    $(document).on('click', '.btn-tambah-item-baris', function() {
        let block = $(this).closest('.unit-block');
        let tbody = block.find('.tbody-items');
        let tglTerakhir = tbody.find('.row-item:last .input-tgl').val() || '';
        let newRow = $(buatBarisItemHtml(null, tglTerakhir));
        tbody.append(newRow);
        sinkronisasiSemua();
        
        newRow[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });

    // Tambah 5 Item Sekaligus
    $(document).on('click', '.btn-tambah-5-item', function() {
        let block = $(this).closest('.unit-block');
        let tbody = block.find('.tbody-items');
        let tglTerakhir = tbody.find('.row-item:last .input-tgl').val() || '';
        let lastRow = null;
        for (let k = 0; k < 5; k++) {
            lastRow = $(buatBarisItemHtml(null, tglTerakhir));
            tbody.append(lastRow);
        }
        sinkronisasiSemua();
        if (lastRow) {
            lastRow[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    });

    // Hapus Baris Item
    $(document).on('click', '.btn-hapus-item', function() {
        let tbody = $(this).closest('.tbody-items');
        if (tbody.find('.row-item').length <= 1) {
            alert('Setiap Unit Kerja harus memiliki minimal 1 item barang.');
            return;
        }
        $(this).closest('.row-item').remove();
        sinkronisasiSemua();
    });

    // 4. OTOMATISASI HARGA & KODE BARANG
    // A. Ketika Barang Dipilih dari Dropdown Select
    $(document).on('change', '.select-stok', function() {
        let tr = $(this).closest('.row-item');
        let val = $(this).val();

        if (val === '__manual__') {
            tr.find('.input-nama-barang').focus();
        } else if (val) {
            let found = cariDataBarang(val);
            if (found) {
                terapkanDataBarangKeBaris(tr, found);
            }
        }
    });

    // B. Ketika Nama Barang Diketik atau Dipilih dari Datalist Autocomplete
    $(document).on('input change', '.input-nama-barang', function() {
        let tr = $(this).closest('.row-item');
        let typed = $(this).val().trim();
        if (!typed) return;

        let found = cariDataBarang(typed);
        if (found) {
            terapkanDataBarangKeBaris(tr, found);
        }
    });

    // C. Ketika Kode Barang Diketik Manual
    $(document).on('input change', '.input-kode-barang', function() {
        let tr = $(this).closest('.row-item');
        let typedKode = $(this).val().trim();
        tr.find('.input-kode-transaksi').val(typedKode);
        if (!typedKode) return;

        let found = cariDataBarang(typedKode);
        if (found) {
            terapkanDataBarangKeBaris(tr, found);
        }
    });

    // D. Input Manual Harga Satuan
    $(document).on('input', '.input-harga', function() {
        let tr = $(this).closest('.row-item');
        let typedPrice = parseFloat($(this).val()) || 0;
        let isPpn = $('#ppn_aktif').is(':checked');
        let persen = parseFloat($('#ppn_persen').val()) || 0;

        if (isPpn && persen > 0) {
            tr.find('.input-base-price').val(Math.round(typedPrice / (1 + (persen / 100))));
        } else {
            tr.find('.input-base-price').val(typedPrice);
        }

        hitungTotalBaris(tr);
    });

    // E. Input Qty
    $(document).on('input', '.input-qty', function() {
        let tr = $(this).closest('.row-item');
        hitungTotalBaris(tr);
    });

    // 5. KALKULASI PPN OTOMATIS
    $('#ppn_aktif').change(function() {
        let isPpn = $(this).is(':checked');
        if (isPpn) {
            $('#ppn_persen').prop('disabled', false);
            $('#badge_status_ppn').text('Aktif').removeClass('bg-secondary').addClass('bg-success');
        } else {
            $('#ppn_persen').prop('disabled', true);
            $('#badge_status_ppn').text('Non-Aktif').removeClass('bg-success').addClass('bg-secondary');
        }
        recalculateAllPpn();
    });

    $('#ppn_persen').on('input change', function() {
        recalculateAllPpn();
    });

    // Menghitung harga 1 baris berdasarkan Base Price & PPN
    function hitungHargaItem(tr) {
        let base = parseFloat(tr.find('.input-base-price').val()) || 0;
        let isPpn = $('#ppn_aktif').is(':checked');
        let persen = parseFloat($('#ppn_persen').val()) || 0;

        let finalPrice = base;
        if (isPpn && persen > 0) {
            finalPrice = Math.round(base * (1 + (persen / 100)));
        }

        tr.find('.input-harga').val(finalPrice);
        hitungTotalBaris(tr);
    }

    // Menghitung total 1 baris
    function hitungTotalBaris(tr) {
        let qty = parseFloat(tr.find('.input-qty').val()) || 0;
        let hrg = parseFloat(tr.find('.input-harga').val()) || 0;
        let total = Math.round(qty * hrg);
        tr.find('.input-total').val(total);
        hitungSemuaTotal();
    }

    // Rekalkulasi seluruh baris ketika status PPN berubah
    function recalculateAllPpn() {
        let isPpn = $('#ppn_aktif').is(':checked');
        let persen = parseFloat($('#ppn_persen').val()) || 0;

        $('.row-item').each(function() {
            let tr = $(this);
            let base = parseFloat(tr.find('.input-base-price').val());
            if (isNaN(base) || base === 0) {
                base = parseFloat(tr.find('.input-harga').val()) || 0;
                tr.find('.input-base-price').val(base);
            }

            let finalPrice = base;
            if (isPpn && persen > 0) {
                finalPrice = Math.round(base * (1 + (persen / 100)));
            }
            tr.find('.input-harga').val(finalPrice);

            let qty = parseFloat(tr.find('.input-qty').val()) || 0;
            tr.find('.input-total').val(Math.round(qty * finalPrice));
        });

        hitungSemuaTotal();
    }

    // Menghitung Subtotal per Unit Kerja, Grand Total, serta Memperbarui Tabel Rekapitulasi
    function hitungSemuaTotal() {
        let grandTotal = 0;
        let totalItemCount = 0;
        let rekapRowsHtml = '';
        let uNo = 1;

        $('.unit-block').each(function() {
            let unitSubtotal = 0;
            let unitItems = $(this).find('.row-item');
            let unitAbjad = $(this).find('.unit-abjad').text().replace('Unit ', '') || getAbjad(uNo - 1);
            let unitName = $(this).find('.unit-name-final').val() || ('Unit ' + unitAbjad);

            unitItems.each(function() {
                let val = parseFloat($(this).find('.input-total').val()) || 0;
                unitSubtotal += val;
                totalItemCount++;
            });

            $(this).find('.subtotal-unit-display').text('Rp ' + unitSubtotal.toLocaleString('id-ID'));
            $(this).find('.item-count-badge').text(unitItems.length + ' Item');
            grandTotal += unitSubtotal;

            rekapRowsHtml += `
                <tr>
                    <td class="text-center text-muted" style="font-size: 0.8rem;">${uNo++}</td>
                    <td class="text-center fw-bold" style="font-size: 0.8rem;">Unit ${unitAbjad}</td>
                    <td class="fw-semibold text-dark">${escapeHtml(unitName)}</td>
                    <td class="text-center small">${unitItems.length} Item</td>
                    <td class="text-end fw-bold text-dark">Rp ${unitSubtotal.toLocaleString('id-ID')}</td>
                </tr>
            `;
        });

        // Update nilai di form & sticky bar
        $('#grand_total').val(grandTotal);
        $('#total-unit-summary').text($('.unit-block').length + ' Unit Kerja • ' + totalItemCount + ' Item Total');

        // Update Tabel Rekapitulasi
        $('#tbody-rekap-unit').html(rekapRowsHtml);
        $('#rekap-grand-total').text('Rp ' + grandTotal.toLocaleString('id-ID'));
        $('#rekap-unit-badge').text($('.unit-block').length + ' Unit Kerja Terdata');
    }

    // Sinkronisasi abjad unit, nomor baris, nama unit ke input tersembunyi
    function sinkronisasiSemua() {
        let uIdx = 0;
        $('.unit-block').each(function() {
            let huruf = getAbjad(uIdx++);
            $(this).find('.unit-abjad').text('Unit ' + huruf);

            let finalVal = $(this).find('.unit-name-final').val();
            let selectVal = $(this).find('.unit-name-select').val();
            let customVal = $(this).find('.unit-name-custom').val();

            let unitName = finalVal;
            if (!unitName || selectVal === '__custom__') {
                unitName = customVal;
            }
            if (!unitName && selectVal && selectVal !== '__custom__') {
                unitName = selectVal;
            }
            if (!unitName) {
                unitName = 'Unit ' + huruf;
            }

            $(this).find('.unit-name-final').val(unitName);

            let rNo = 1;
            $(this).find('.row-item').each(function() {
                $(this).find('.row-number').text(rNo++);
                $(this).find('.input-row-unit').val(unitName);
                
                let kb = $(this).find('.input-kode-barang').val();
                $(this).find('.input-kode-transaksi').val(kb);
            });
        });

        hitungSemuaTotal();
    }

    // 6. TANDA TANGAN & PENGESAHAN OTOMATIS DARI PEGAWAI
    // A. Dropdown Auto-Fill Pegawai
    $(document).on('change', '.select-pegawai-auto', function() {
        let opt = $(this).find('option:selected');
        let targetNama = $(this).data('target-nama');
        let targetNip = $(this).data('target-nip');
        let nama = opt.val();
        let nip = opt.data('nip');

        if (nama) {
            $(targetNama).val(nama);
            $(targetNip).val(nip || '');
        }
    });

    // B. Modal Picker Pegawai (Cari & Pilih)
    let currentModalTargetNama = '';
    let currentModalTargetNip = '';

    $(document).on('click', '.btn-pilih-pegawai-modal', function() {
        currentModalTargetNama = $(this).data('target-nama');
        currentModalTargetNip = $(this).data('target-nip');
        let label = $(this).data('target-label') || 'Pegawai';
        $('#modal-picker-target-label').text(label);
        $('#cari_pegawai_input').val('');
        $('.row-pegawai-item').show();
        $('#modalPickerPegawai').modal('show');
    });

    // Filter pencarian pegawai di modal
    $('#cari_pegawai_input').on('input', function() {
        let keyword = $(this).val().toLowerCase();
        $('.row-pegawai-item').each(function() {
            let nama = $(this).find('.peg-nama').text().toLowerCase();
            let nip = $(this).find('.peg-nip').text().toLowerCase();
            let jab = $(this).find('.peg-jab').text().toLowerCase();
            if (nama.includes(keyword) || nip.includes(keyword) || jab.includes(keyword)) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });

    // Klik tombol 'Pilih' di dalam modal picker
    $(document).on('click', '.btn-pilih-ini', function() {
        let nama = $(this).data('nama');
        let nip = $(this).data('nip');

        if (currentModalTargetNama) {
            $(currentModalTargetNama).val(nama);
        }
        if (currentModalTargetNip) {
            $(currentModalTargetNip).val(nip || '');
        }

        // Sinkronkan juga dropdown select jika ada yang cocok
        if (currentModalTargetNama) {
            $(`.select-pegawai-auto[data-target-nama="${currentModalTargetNama}"]`).val(nama);
        }

        $('#modalPickerPegawai').modal('hide');
    });

    // Validasi sebelum form disubmit
    $('#formRABUtama').submit(function(e) {
        sinkronisasiSemua();
        let grandTotal = parseFloat($('#grand_total').val()) || 0;
        if (grandTotal <= 0) {
            e.preventDefault();
            alert('Total RAB masih Rp 0. Harap isi item barang dengan jumlah dan harga yang valid.');
            return false;
        }
    });
});
</script>
