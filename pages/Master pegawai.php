<?php
// Pastikan variabel $conn sudah ada dari index.php
$pesan = "";

// ==========================================
// 1. LOGIKA HAPUS PEGAWAI
// ==========================================
if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    try {
        $q_peg_info = mysqli_query($conn, "SELECT nama_pegawai, nik FROM pegawai WHERE id = '$id_hapus'");
        $d_peg_info = mysqli_fetch_assoc($q_peg_info);
        $nama_peg_del = $d_peg_info['nama_pegawai'] ?? "ID $id_hapus";

        mysqli_query($conn, "DELETE FROM pegawai WHERE id = '$id_hapus'");

        if (function_exists('catat_log')) {
            catat_log($conn, 'Pegawai Dihapus', "Data pegawai '$nama_peg_del' berhasil dihapus dari sistem.", 'danger', 'Master Pegawai', 'HAPUS', 'index.php?page=pegawai');
        }

        $_SESSION['swal_flash'] = [
            'type'  => 'success',
            'title' => 'Berhasil!',
            'text'  => 'Data pegawai berhasil dihapus!'
        ];
        header("Location: index.php?page=pegawai");
        exit;
    } catch (Exception $e) {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                    Gagal menghapus data: " . $e->getMessage() . "
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
    }
}

// ==========================================
// 2. LOGIKA EDIT DATA PEGAWAI
// ==========================================
if (isset($_POST['edit'])) {
    $id_edit = mysqli_real_escape_string($conn, $_POST['id_pegawai']);
    $nama    = mysqli_real_escape_string($conn, $_POST['nama_pegawai']);
    $nip     = mysqli_real_escape_string($conn, $_POST['nip']);
    $unit    = mysqli_real_escape_string($conn, $_POST['unit_kerja']); 
    $telp    = mysqli_real_escape_string($conn, $_POST['no_telp']);

    $query_edit = "UPDATE pegawai SET 
                    nama_pegawai = '$nama', 
                    nik = '$nip', 
                    jabatan = '$unit', 
                    no_hp = '$telp' 
                   WHERE id = '$id_edit'";
    
    try {
        mysqli_query($conn, $query_edit);
        if (function_exists('catat_log')) {
            catat_log($conn, 'Pegawai Diperbarui', "Data pegawai '$nama' (NIP: $nip, Unit: $unit) berhasil diperbarui.", 'info', 'Master Pegawai', 'EDIT', 'index.php?page=pegawai');
        }
        $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                    Data pegawai berhasil diperbarui!
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                        <strong>Gagal Edit!</strong> NIP / NIK <b>$nip</b> sudah digunakan oleh pegawai lain.
                        <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                      </div>";
        } else {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                        Gagal memperbarui data: " . $e->getMessage() . "
                        <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                      </div>";
        }
    }
}

// ==========================================
// 3. LOGIKA TAMBAH UNIT KERJA BARU
// ==========================================
if (isset($_POST['simpan_unit'])) {
    $nama_unit = mysqli_real_escape_string($conn, $_POST['nama_unit_baru']);
    try {
        mysqli_query($conn, "INSERT INTO unit_kerja (nama_unit) VALUES ('$nama_unit')");
        if (function_exists('catat_log')) {
            catat_log($conn, 'Unit Kerja Ditambahkan', "Unit kerja baru '$nama_unit' berhasil ditambahkan ke master data.", 'success', 'Master Pegawai', 'TAMBAH', 'index.php?page=pegawai');
        }
        $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                    Unit Kerja <b>$nama_unit</b> berhasil ditambahkan!
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
    } catch (Exception $e) {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                    Gagal menambah unit kerja: " . $e->getMessage() . "
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
    }
}

// ==========================================
// 4. LOGIKA TAMBAH PEGAWAI BARU
// ==========================================
if (isset($_POST['simpan'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_pegawai']);
    $nip  = mysqli_real_escape_string($conn, $_POST['nip']);
    $unit = mysqli_real_escape_string($conn, $_POST['unit_kerja']); 
    $telp = mysqli_real_escape_string($conn, $_POST['no_telp']);

    try {
        mysqli_query($conn, "INSERT INTO pegawai (nama_pegawai, nik, jabatan, no_hp) VALUES ('$nama', '$nip', '$unit', '$telp')");
        if (function_exists('catat_log')) {
            catat_log($conn, 'Pegawai Baru Ditambahkan', "Pegawai baru '$nama' (NIP: $nip, Unit: $unit) berhasil ditambahkan.", 'success', 'Master Pegawai', 'TAMBAH', 'index.php?page=pegawai');
        }
        $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                    Data pegawai berhasil disimpan!
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                        <strong>Gagal Simpan!</strong> NIP / NIK <b>$nip</b> sudah terdaftar di sistem.
                        <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                      </div>";
        } else {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                        Gagal menyimpan: " . $e->getMessage() . "
                        <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                      </div>";
        }
    }
}

// ==========================================
// 5. LOGIKA TAMBAH VENDOR BARU
// ==========================================
if (isset($_POST['simpan_vendor'])) {
    $nama_vendor = mysqli_real_escape_string($conn, $_POST['nama_vendor']);
    $no_telp     = mysqli_real_escape_string($conn, $_POST['no_telp_vendor']);
    $alamat      = mysqli_real_escape_string($conn, $_POST['alamat_vendor']);
    
    try {
        mysqli_query($conn, "INSERT INTO vendor (nama_vendor, no_telepon, alamat) VALUES ('$nama_vendor', '$no_telp', '$alamat')");
        if (function_exists('catat_log')) {
            catat_log($conn, 'Vendor Baru Ditambahkan', "Vendor baru '$nama_vendor' berhasil ditambahkan ke master data.", 'success', 'Master Pegawai', 'TAMBAH', 'index.php?page=pegawai&v_page=1');
        }
        $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3'>Vendor <b>$nama_vendor</b> berhasil ditambahkan! <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } catch (Exception $e) {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal menambah vendor: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}

// ==========================================
// 6. LOGIKA HAPUS VENDOR
// ==========================================
if (isset($_GET['hapus_vendor'])) {
    $id_vendor = mysqli_real_escape_string($conn, $_GET['hapus_vendor']);
    try {
        $q_v_info = mysqli_query($conn, "SELECT nama_vendor FROM vendor WHERE id = '$id_vendor'");
        $d_v_info = mysqli_fetch_assoc($q_v_info);
        $nama_v_del = $d_v_info['nama_vendor'] ?? "ID $id_vendor";

        mysqli_query($conn, "DELETE FROM vendor WHERE id = '$id_vendor'");

        if (function_exists('catat_log')) {
            catat_log($conn, 'Vendor Dihapus', "Vendor '$nama_v_del' berhasil dihapus dari master data.", 'danger', 'Master Pegawai', 'HAPUS', 'index.php?page=pegawai&v_page=1');
        }

        $_SESSION['swal_flash'] = [
            'type'  => 'success',
            'title' => 'Berhasil!',
            'text'  => 'Vendor berhasil dihapus!'
        ];
        header("Location: index.php?page=pegawai&v_page=1");
        exit;
    } catch (Exception $e) {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal menghapus vendor: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}

// ==========================================
// 7. LOGIKA IMPORT PEGAWAI DARI EXCEL / CSV
// ==========================================
if (isset($_POST['import_pegawai'])) {
    if (isset($_FILES['file_excel']) && $_FILES['file_excel']['error'] === UPLOAD_ERR_OK) {
        $file_tmp  = $_FILES['file_excel']['tmp_name'];
        $file_name = $_FILES['file_excel']['name'];
        $ext       = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed   = ['xls', 'xlsx', 'csv'];

        if (!in_array($ext, $allowed)) {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                        <strong>Format file tidak didukung!</strong> Harap unggah file template dengan format <b>.xls</b>, <b>.xlsx</b>, atau <b>.csv</b>.
                        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                      </div>";
        } else {
            require_once 'config/import_excel_helper.php';
            $rows = read_uploaded_spreadsheet($file_tmp, $file_name);

            if (empty($rows)) {
                $pesan = "<div class='alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                            File kosong atau format berkas tidak dapat dibaca dari file yang diunggah.
                            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                          </div>";
            } else {
                $auto_unit     = isset($_POST['auto_unit']) ? 1 : 0;
                $mode_duplikat = $_POST['mode_duplikat'] ?? 'skip';

                // Simpan daftar unit kerja yang sudah ada di database ke memory
                $existing_units = [];
                $q_unit = mysqli_query($conn, "SELECT nama_unit FROM unit_kerja");
                while ($u = mysqli_fetch_assoc($q_unit)) {
                    $existing_units[strtolower(trim($u['nama_unit']))] = true;
                }

                // Cek dan buang baris header pertama jika berisi teks judul kolom
                $first_cell  = strtolower($rows[0][0] ?? '');
                $second_cell = strtolower($rows[0][1] ?? '');
                if (strpos($first_cell, 'nama') !== false || strpos($first_cell, 'pegawai') !== false || strpos($second_cell, 'nip') !== false || strpos($second_cell, 'nik') !== false) {
                    array_shift($rows);
                }

                $total_data = count($rows);
                $berhasil   = 0;
                $diperbarui = 0;
                $dilewati   = 0;
                $gagal      = 0;
                $error_log  = [];

                foreach ($rows as $index => $row) {
                    $baris_ke = $index + 2;

                    $nama   = trim($row[0] ?? '');
                    $nip    = trim($row[1] ?? '');
                    $unit   = trim($row[2] ?? '');
                    $telp   = trim($row[3] ?? '');
                    $alamat = trim($row[4] ?? '');

                    // Format NIP / NIK (buang spasi/petik)
                    $nip_clean = preg_replace('/[^0-9]/', '', $nip);
                    if (empty($nip_clean)) {
                        $nip_clean = $nip;
                    }

                    // Lewati baris kosong
                    if (empty($nama) && empty($nip_clean)) {
                        continue;
                    }

                    if (empty($nama)) {
                        $gagal++;
                        $error_log[] = "Baris $baris_ke: Nama pegawai wajib diisi.";
                        continue;
                    }

                    if (empty($nip_clean)) {
                        $gagal++;
                        $error_log[] = "Baris $baris_ke ($nama): NIP / NIK wajib diisi.";
                        continue;
                    }

                    // Otomatis daftarkan unit kerja baru jika diizinkan
                    if ($auto_unit && !empty($unit)) {
                        $unit_key = strtolower($unit);
                        if (!isset($existing_units[$unit_key])) {
                            $unit_esc = mysqli_real_escape_string($conn, $unit);
                            mysqli_query($conn, "INSERT INTO unit_kerja (nama_unit) VALUES ('$unit_esc')");
                            $existing_units[$unit_key] = true;
                        }
                    }

                    $nama_esc   = mysqli_real_escape_string($conn, $nama);
                    $nip_esc    = mysqli_real_escape_string($conn, $nip_clean);
                    $unit_esc   = mysqli_real_escape_string($conn, $unit);
                    $telp_esc   = mysqli_real_escape_string($conn, $telp);
                    $alamat_esc = mysqli_real_escape_string($conn, $alamat);

                    // Cek duplikasi NIP / NIK di database
                    $cek_pegawai = mysqli_query($conn, "SELECT id FROM pegawai WHERE nik = '$nip_esc'");
                    if ($data_exist = mysqli_fetch_assoc($cek_pegawai)) {
                        if ($mode_duplikat === 'update') {
                            $id_peg = $data_exist['id'];
                            $q_upd  = "UPDATE pegawai SET 
                                        nama_pegawai = '$nama_esc', 
                                        jabatan = '$unit_esc', 
                                        no_hp = '$telp_esc', 
                                        alamat = '$alamat_esc' 
                                       WHERE id = '$id_peg'";
                            if (mysqli_query($conn, $q_upd)) {
                                $diperbarui++;
                            } else {
                                $gagal++;
                                $error_log[] = "Baris $baris_ke ($nama): " . mysqli_error($conn);
                            }
                        } else {
                            $dilewati++;
                        }
                    } else {
                        // Tambah pegawai baru
                        $q_ins = "INSERT INTO pegawai (nama_pegawai, nik, jabatan, no_hp, alamat) 
                                  VALUES ('$nama_esc', '$nip_esc', '$unit_esc', '$telp_esc', '$alamat_esc')";
                        if (mysqli_query($conn, $q_ins)) {
                            $berhasil++;
                        } else {
                            $gagal++;
                            $error_log[] = "Baris $baris_ke ($nama): " . mysqli_error($conn);
                        }
                    }
                }

                // Susun Pesan Hasil Import
                $pesan_detail = "";
                if (!empty($error_log)) {
                    $pesan_detail = "<div class='mt-2 pt-2 border-top small text-danger' style='max-height: 120px; overflow-y: auto;'>";
                    $pesan_detail .= "<b>Catatan Kendala:</b><br>" . implode("<br>", array_slice($error_log, 0, 10));
                    if (count($error_log) > 10) {
                        $pesan_detail .= "<br>...dan " . (count($error_log) - 10) . " kendala lainnya.";
                    }
                    $pesan_detail .= "</div>";
                }

                if ($berhasil > 0 || $diperbarui > 0) {
                    if (function_exists('catat_log')) {
                        catat_log($conn, 'Import Pegawai dari Excel', "Import file '$file_name': $berhasil ditambahkan, $diperbarui diperbarui, $dilewati dilewati (Total $total_data baris).", 'success', 'Master Pegawai', 'IMPORT', 'index.php?page=pegawai');
                    }
                    $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                                <div class='d-flex align-items-center mb-1'>
                                    <i class='fa-solid fa-circle-check fs-4 text-success me-2'></i>
                                    <span class='fw-bold' style='font-size: 1rem;'>Proses Import Pegawai Selesai!</span>
                                </div>
                                <div class='small text-dark'>
                                    Total baris diproses: <b>$total_data</b> data | 
                                    <span class='text-success fw-semibold'>Berhasil Ditambahkan: <b>$berhasil</b></span> | 
                                    <span class='text-primary fw-semibold'>Diperbarui: <b>$diperbarui</b></span> | 
                                    <span class='text-muted'>Dilewati (Duplikat): <b>$dilewati</b></span>
                                    " . ($gagal > 0 ? " | <span class='text-danger fw-semibold'>Gagal: <b>$gagal</b></span>" : "") . "
                                </div>
                                $pesan_detail
                                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                              </div>";
                } else {
                    $pesan = "<div class='alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                                <strong>Tidak ada data baru yang ditambahkan.</strong> Semua NIP sudah terdaftar ($dilewati dilewati) atau terdapat kendala ($gagal gagal).
                                $pesan_detail
                                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                              </div>";
                }
            }
        }
    } else {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                    Harap pilih file Excel / CSV yang ingin diimport.
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                  </div>";
    }
}
?>

<style>
    .lv-card { border-radius: 0.75rem; border: 1px solid #E5E7EB; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06); }
    .lv-thead th { background-color: #F9FAFB !important; color: #6B7280 !important; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; padding-top: 0.75rem; padding-bottom: 0.75rem; border-top: 1px solid #E5E7EB; border-bottom: 1px solid #E5E7EB !important; }
    .lv-tbody td { padding: 1rem 0.75rem; color: #374151; font-size: 0.875rem; border-bottom: 1px solid #E5E7EB; vertical-align: middle; }
    .lv-btn-dark { background-color: #111827; color: white; border-radius: 0.375rem; padding: 0.5rem 1rem; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; border: none;}
    .lv-btn-dark:hover { background-color: #374151; color: white; }
    .lv-btn-outline { background-color: #ffffff; color: #374151; border: 1px solid #D1D5DB; border-radius: 0.375rem; padding: 0.5rem 1rem; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); }
    .lv-btn-outline:hover { background-color: #F9FAFB; color: #111827; }
    .lv-badge { background-color: #F3F4F6; color: #4B5563; border: 1px solid #E5E7EB; padding: 0.25rem 0.75rem; border-radius: 9999px; font-weight: 500; font-size: 0.75rem; }
    .lv-action-btn { color: #9CA3AF; transition: color 0.2s; padding: 0.25rem; background: none; border: none; }
    .lv-action-btn:hover { color: #111827; }
    .lv-input { border-radius: 0.375rem; border: 1px solid #D1D5DB; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); font-size: 0.875rem; padding: 0.5rem 0.75rem; width: 100%; }
    .lv-input:focus { border-color: #6366F1; box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2); outline: none; }
    .modal-content.lv-modal { border-radius: 1rem; border: none; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); overflow: hidden; }
    .lv-modal-header { background-color: #ffffff; border-bottom: 1px solid #E5E7EB; padding: 1.25rem 1.5rem; }
    .lv-modal-footer { background-color: #F9FAFB; border-top: 1px solid #E5E7EB; padding: 1rem 1.5rem; }

    /* Mencegah Dropdown melayang terpotong batas tabel */
    .table-responsive { overflow: visible !important; }
    .card-body { overflow: visible !important; }

    /* Dropdown Titik Tiga Style */
    .dropdown-menu.lv-dropdown { border-radius: 0.5rem; border: 1px solid #E5E7EB; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05); padding: 0.5rem; font-size: 0.875rem;}
    .dropdown-item.lv-dropdown-item { border-radius: 0.375rem; padding: 0.5rem 0.75rem; color: #374151; font-weight: 500; display: flex; align-items: center; transition: background-color 0.1s;}
    .dropdown-item.lv-dropdown-item:hover { background-color: #F3F4F6; color: #111827; cursor: pointer; }
</style>

<div class="container-fluid py-4 px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold m-0" style="color: #111827; font-size: 1.5rem;">Master Pegawai & Rekanan</h3>
            <p class="mt-1 mb-0" style="color: #6B7280; font-size: 0.875rem;">Manajemen data profil pegawai, unit kerja, dan vendor.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="template_pegawai.php" class="lv-btn-outline d-flex align-items-center text-success border-success border-opacity-50 text-decoration-none" title="Download Template Excel untuk Menambah Pegawai Masal">
                <i class="fa-solid fa-file-excel me-2"></i> Download Template
            </a>
            <button type="button" class="lv-btn-outline d-flex align-items-center text-primary border-primary border-opacity-50" data-bs-toggle="modal" data-bs-target="#modalImportPegawai" title="Import Data Pegawai Masal dari Excel / CSV">
                <i class="fa-solid fa-file-arrow-up me-2"></i> Import Pegawai
            </button>
            <button type="button" class="lv-btn-outline d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#modalDaftarVendor">
                <i data-feather="list" class="me-2" style="width: 16px;"></i> Daftar Vendor
            </button>
            <button type="button" class="lv-btn-outline d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#modalTambahUnit">
                <i data-feather="briefcase" class="me-2" style="width: 16px;"></i> Unit Kerja
            </button>
            
            <button type="button" class="lv-btn-dark d-flex align-items-center bg-secondary border-0" data-bs-toggle="modal" data-bs-target="#modalTambahVendor">
                <i data-feather="truck" class="me-2" style="width: 16px;"></i> Tambah Vendor
            </button>
            <button type="button" class="lv-btn-dark d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#modalTambahPegawai">
                <i data-feather="user-plus" class="me-2" style="width: 16px;"></i> Tambah Pegawai
            </button>
        </div>
    </div>

    <?= isset($pesan) ? $pesan : ''; ?>

    <div class="card lv-card bg-white mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-borderless align-middle mb-0">
                    <thead class="lv-thead">
                        <tr>
                            <th class="ps-4">No</th>
                            <th>Nama Pegawai</th>
                            <th>NIP / NIK</th>
                            <th>Unit Kerja</th>
                            <th>No. Telp</th>
                            <th class="text-end pe-4" style="width: 110px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="lv-tbody">
                        <?php
                        $limit = 20;
                        $cur_page = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
                        $q_count = mysqli_query($conn, "SELECT COUNT(*) as total FROM pegawai");
                        $total_data = (int)(mysqli_fetch_assoc($q_count)['total'] ?? 0);
                        $total_pages = ceil($total_data / $limit);
                        $offset = ($cur_page - 1) * $limit;

                        $no = $offset + 1;
                        $tampil = mysqli_query($conn, "SELECT * FROM pegawai ORDER BY id DESC LIMIT $limit OFFSET $offset");
                        while($data = mysqli_fetch_array($tampil)):
                        ?>
                        <tr>
                            <td class="ps-4 text-muted"><?= $no++; ?></td>
                            <td>
                                <div class="fw-semibold" style="color: #111827;"><?= $data['nama_pegawai']; ?></div>
                            </td>
                            <td style="color: #6B7280;"><?= $data['nik']; ?></td>
                            <td><span class="lv-badge"><?= $data['jabatan']; ?></span></td>
                            <td style="color: #6B7280;"><?= $data['no_hp']; ?></td>
                            <td class="text-end pe-4 text-nowrap">
                                <div class="btn-action-group justify-content-end">
                                    <button type="button" class="btn-action-pill btn-action-edit" data-bs-toggle="modal" data-bs-target="#modalEditPegawai<?= $data['id']; ?>" title="Edit Data Pegawai">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <a href="index.php?page=pegawai&hapus=<?= $data['id']; ?>" class="btn-action-pill btn-action-delete" onclick="return confirm('Yakin ingin menghapus data <?= $data['nama_pegawai']; ?>?');" title="Hapus Pegawai">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>

                        <div class="modal fade" id="modalEditPegawai<?= $data['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content lv-modal">
                                    <div class="lv-modal-header d-flex justify-content-between align-items-center">
                                        <h5 class="modal-title fw-bold m-0" style="color: #111827; font-size: 1.125rem;">Edit Data Pegawai</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
                                    </div>
                                    <form method="POST" action="">
                                        <div class="modal-body p-4" style="background-color: #ffffff;">
                                            <input type="hidden" name="id_pegawai" value="<?= $data['id']; ?>">
                                            
                                            <div class="mb-3">
                                                <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Nama Lengkap</label>
                                                <input type="text" name="nama_pegawai" class="form-control lv-input" value="<?= $data['nama_pegawai']; ?>" required>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">NIP / NIK</label>
                                                <input type="text" name="nip" class="form-control lv-input" value="<?= $data['nik']; ?>" required>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Asal Unit Kerja</label>
                                                <select name="unit_kerja" class="form-select lv-input" required>
                                                    <option value="" disabled>-- Pilih Unit Kerja --</option>
                                                    <?php
                                                    $query_unit_edit = mysqli_query($conn, "SELECT * FROM unit_kerja ORDER BY nama_unit ASC");
                                                    while ($unit_edit = mysqli_fetch_array($query_unit_edit)) {
                                                        $terpilih = ($data['jabatan'] == $unit_edit['nama_unit']) ? "selected" : "";
                                                        echo "<option value='{$unit_edit['nama_unit']}' $terpilih>{$unit_edit['nama_unit']}</option>";
                                                    }
                                                    ?>
                                                </select>
                                            </div>

                                            <div class="mb-1">
                                                <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Nomor Telp</label>
                                                <input type="number" name="no_telp" class="form-control lv-input" value="<?= $data['no_hp']; ?>" required>
                                            </div>
                                        </div>
                                        <div class="lv-modal-footer d-flex justify-content-end gap-2">
                                            <button type="button" class="lv-btn-outline m-0" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="edit" class="lv-btn-dark m-0">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                        
                        <?php if(mysqli_num_rows($tampil) == 0): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5" style="color: #6B7280;">Belum ada data pegawai.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?= render_pagination($cur_page, $total_pages, $total_data, $limit); ?>
    </div>
</div>

<div class="modal fade" id="modalTambahPegawai" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title fw-bold m-0" style="color: #111827; font-size: 1.125rem;">Tambah Pegawai Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4" style="background-color: #ffffff;">
                    <div class="mb-3">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Nama Lengkap</label>
                        <input type="text" name="nama_pegawai" class="form-control lv-input" placeholder="Masukkan nama lengkap" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">NIP / NIK</label>
                        <input type="text" name="nip" class="form-control lv-input" placeholder="Masukkan NIP / NIK" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Asal Unit Kerja</label>
                        <select name="unit_kerja" class="form-select lv-input" required>
                            <option value="" selected disabled>-- Pilih Unit Kerja --</option>
                            <?php
                            $query_unit = mysqli_query($conn, "SELECT * FROM unit_kerja ORDER BY nama_unit ASC");
                            while ($unit = mysqli_fetch_array($query_unit)) {
                                echo "<option value='{$unit['nama_unit']}'>{$unit['nama_unit']}</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="mb-1">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Nomor Telp</label>
                        <input type="number" name="no_telp" class="form-control lv-input" placeholder="Contoh: 08123456789" required>
                    </div>
                </div>
                <div class="lv-modal-footer d-flex justify-content-end gap-2">
                    <button type="button" class="lv-btn-outline m-0" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="simpan" class="lv-btn-dark m-0">Simpan Pegawai</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambahVendor" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title fw-bold m-0" style="color: #111827; font-size: 1.125rem;">Tambah Rekanan / Vendor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4" style="background-color: #ffffff;">
                    <div class="mb-3">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Nama Vendor / Toko</label>
                        <input type="text" name="nama_vendor" class="form-control lv-input" placeholder="Cth: UnejMart" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Nomor Telepon / WA</label>
                        <input type="number" name="no_telp_vendor" class="form-control lv-input" placeholder="Cth: 08123456789" required>
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Alamat Lengkap</label>
                        <textarea name="alamat_vendor" class="form-control lv-input" rows="3" placeholder="Masukkan alamat lengkap vendor" required></textarea>
                    </div>
                </div>
                <div class="lv-modal-footer d-flex justify-content-end gap-2">
                    <button type="button" class="lv-btn-outline m-0" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="simpan_vendor" class="lv-btn-dark m-0 bg-secondary border-secondary">Simpan Vendor</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambahUnit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center">
                <h6 class="modal-title fw-bold m-0" style="color: #111827;">Tambah Unit Kerja</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4" style="background-color: #ffffff;">
                    <div class="mb-1">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Nama Unit Kerja Baru</label>
                        <input type="text" name="nama_unit_baru" class="form-control lv-input" placeholder="Cth: UPT TIK" required autocomplete="off">
                    </div>
                </div>
                <div class="lv-modal-footer d-flex justify-content-end gap-2">
                    <button type="button" class="lv-btn-outline m-0 py-1 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="simpan_unit" class="lv-btn-dark m-0 py-1 px-3">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalDaftarVendor" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center" style="background-color: #F9FAFB;">
                <h6 class="modal-title fw-bold m-0 text-dark">Daftar Rekanan / Vendor Aktif</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            <div class="modal-body p-0" style="background-color: #ffffff; max-height: 400px; overflow-y: auto;">
                <table class="table table-hover mb-0">
                    <thead style="position: sticky; top: 0; background: #fff; z-index: 1;">
                        <tr style="border-bottom: 2px solid #E5E7EB;">
                            <th class="ps-4 text-muted small">Nama Vendor</th>
                            <th class="text-muted small">Kontak / Alamat</th>
                            <th class="pe-4 text-center text-muted small">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Setup Pagination (Limit 15 per page)
                        $limit_v = 15;
                        $page_v = isset($_GET['v_page']) ? (int)$_GET['v_page'] : 1;
                        $offset_v = ($page_v - 1) * $limit_v;

                        // Hitung total data vendor
                        $q_total_v = @mysqli_query($conn, "SELECT COUNT(id) AS total FROM vendor");
                        $total_data_v = ($q_total_v) ? mysqli_fetch_assoc($q_total_v)['total'] : 0;
                        $total_pages_v = ceil($total_data_v / $limit_v);

                        // Ambil data vendor sesuai halaman
                        $q_list = @mysqli_query($conn, "SELECT * FROM vendor ORDER BY nama_vendor ASC LIMIT $limit_v OFFSET $offset_v");
                        
                        if(!$q_list || mysqli_num_rows($q_list) == 0){
                            echo "<tr><td colspan='3' class='text-muted small text-center py-4'>Belum ada data vendor.</td></tr>";
                        } else {
                            while($vl = mysqli_fetch_array($q_list)):
                        ?>
                        <tr>
                            <td class="ps-4 align-middle fw-semibold" style="font-size: 0.85rem; color: #111827;"><?= $vl['nama_vendor']; ?></td>
                            <td class="align-middle">
                                <div style="font-size: 0.8rem; color: #4B5563;"><i data-feather="phone" style="width: 12px;" class="me-1"></i> <?= $vl['no_telepon'] ?? '-'; ?></div>
                                <div class="text-truncate" style="font-size: 0.75rem; color: #9CA3AF; max-width: 200px;" title="<?= $vl['alamat'] ?? ''; ?>"><i data-feather="map-pin" style="width: 12px;" class="me-1"></i> <?= $vl['alamat'] ?? '-'; ?></div>
                            </td>
                            <td class="pe-4 align-middle text-center">
                                <a href="index.php?page=pegawai&hapus_vendor=<?= $vl['id']; ?>" class="btn-action-pill btn-action-delete" onclick="return confirm('Hapus vendor <?= $vl['nama_vendor']; ?> dari sistem?');" title="Hapus Vendor">
                                    <i class="fa-solid fa-trash-can"></i>
                                </a>
                            </td>
                        </tr>
                        <?php 
                            endwhile; 
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <?php if($total_pages_v > 1): ?>
            <div class="d-flex justify-content-between align-items-center p-3 border-top bg-light">
                <small class="text-muted fw-medium" style="font-size: 0.8rem;">Halaman <?= $page_v; ?> dari <?= $total_pages_v; ?></small>
                <div class="btn-group">
                    <a href="index.php?page=pegawai&v_page=<?= ($page_v > 1) ? ($page_v - 1) : 1; ?>" class="btn btn-sm btn-outline-secondary <?= ($page_v <= 1) ? 'disabled' : ''; ?>" style="font-size: 0.8rem;">
                        <i data-feather="chevron-left" style="width: 14px;"></i> Prev
                    </a>
                    <a href="index.php?page=pegawai&v_page=<?= ($page_v < $total_pages_v) ? ($page_v + 1) : $total_pages_v; ?>" class="btn btn-sm btn-outline-secondary <?= ($page_v >= $total_pages_v) ? 'disabled' : ''; ?>" style="font-size: 0.8rem;">
                        Next <i data-feather="chevron-right" style="width: 14px;"></i>
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <div class="lv-modal-footer text-end p-3">
                <button type="button" class="lv-btn-outline m-0 py-2" data-bs-dismiss="modal">Tutup Daftar</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL IMPORT PEGAWAI DARI EXCEL / CSV -->
<div class="modal fade" id="modalImportPegawai" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center" style="background-color: #F9FAFB;">
                <div class="d-flex align-items-center">
                    <div class="p-2 bg-success bg-opacity-10 text-success rounded-3 me-3">
                        <i class="fa-solid fa-file-import fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold m-0" style="color: #111827; font-size: 1.125rem;">Import Data Pegawai Masal</h5>
                        <small class="text-muted">Tambahkan pegawai sekaligus menggunakan template berkas Excel (.xls / .xlsx) atau CSV.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="modal-body p-4 bg-white">
                    <!-- LANGKAH 1: DOWNLOAD TEMPLATE -->
                    <div class="p-3 mb-4 rounded-3 border" style="background: linear-gradient(135deg, #F0FDF4 0%, #ECFDF5 100%); border-color: #A7F3D0 !important;">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                            <div class="d-flex align-items-center">
                                <i class="fa-solid fa-file-excel fs-1 text-success me-3"></i>
                                <div>
                                    <div class="fw-bold text-dark" style="font-size: 0.95rem;">Langkah 1: Unduh Format Template Excel</div>
                                    <p class="text-muted small m-0">Gunakan template resmi agar susunan kolom otomatis cocok dengan database.</p>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="template_pegawai.php" class="btn btn-sm btn-success fw-semibold shadow-sm d-flex align-items-center px-3 py-2">
                                    <i class="fa-solid fa-download me-2"></i> Unduh Template (.xls)
                                </a>
                                <a href="template_pegawai.php?format=csv" class="btn btn-sm btn-outline-success fw-semibold d-flex align-items-center px-3 py-2">
                                    <i class="fa-solid fa-file-csv me-2"></i> Versi .CSV
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- PANDUAN STRUKTUR KOLOM -->
                    <div class="mb-4">
                        <label class="form-label fw-bold text-dark small mb-2 d-flex align-items-center">
                            <i class="fa-solid fa-circle-info text-primary me-2"></i> Susunan Kolom Template Excel:
                        </label>
                        <div class="table-responsive border rounded-3">
                            <table class="table table-sm table-bordered align-middle mb-0 text-center" style="font-size: 0.8rem;">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-start ps-3" style="width: 25%;">Kolom A (Nama Pegawai)</th>
                                        <th style="width: 22%;">Kolom B (NIP / NIK)</th>
                                        <th style="width: 20%;">Kolom C (Unit Kerja)</th>
                                        <th style="width: 15%;">Kolom D (No. Telp)</th>
                                        <th class="text-start ps-3" style="width: 18%;">Kolom E (Alamat)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="text-muted">
                                        <td class="text-start ps-3 fw-semibold text-dark">Ahmad Fauzi, S.Kom</td>
                                        <td><code>198705122015041002</code></td>
                                        <td>UPTIK</td>
                                        <td>081234567890</td>
                                        <td class="text-start ps-3">Jl. Kalimantan 37</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                            * Kolom <b>Nama Pegawai</b> dan <b>NIP / NIK</b> wajib diisi. NIP/NIK harus berupa angka unik 16-18 digit.
                        </small>
                    </div>

                    <!-- LANGKAH 2: PILIH FILE -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark" style="font-size: 0.875rem;">
                            Langkah 2: Pilih File yang Sudah Diisi <span class="text-danger">*</span>
                        </label>
                        <input type="file" name="file_excel" class="form-control lv-input py-2" accept=".xls,.xlsx,.csv" required>
                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                            Format yang didukung: <b>.xls</b> (Excel 97-2003 / XML), <b>.xlsx</b> (Excel Modern), atau <b>.csv</b>.
                        </small>
                    </div>

                    <!-- OPSI LANJUTAN -->
                    <div class="p-3 rounded-3 bg-light border mb-2">
                        <div class="fw-semibold text-dark small mb-2"><i class="fa-solid fa-sliders me-1 text-primary"></i> Opsi Pengaturan Import:</div>
                        
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="auto_unit" id="auto_unit" value="1" checked>
                            <label class="form-check-label small text-dark fw-medium" for="auto_unit" style="cursor: pointer;">
                                <b>Otomatis daftarkan Unit Kerja baru</b> jika nama unit di file belum terdaftar di master sistem.
                            </label>
                        </div>

                        <div class="mt-2 pt-2 border-top">
                            <label class="small text-muted fw-semibold d-block mb-1">Jika NIP / NIK sudah ada di database:</label>
                            <div class="d-flex gap-3 flex-wrap">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="mode_duplikat" id="mode_skip" value="skip" checked>
                                    <label class="form-check-label small text-dark" for="mode_skip" style="cursor: pointer;">
                                        Lewati (Jangan ubah data lama)
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="mode_duplikat" id="mode_update" value="update">
                                    <label class="form-check-label small text-dark" for="mode_update" style="cursor: pointer;">
                                        Perbarui data lama dengan data baru
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lv-modal-footer d-flex justify-content-end gap-2">
                    <button type="button" class="lv-btn-outline m-0" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="import_pegawai" class="btn btn-success m-0 d-flex align-items-center fw-semibold px-4 shadow-sm" style="background-color: #059669; border-color: #059669;">
                        <i class="fa-solid fa-file-arrow-up me-2"></i> Mulai Import Pegawai
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    if(typeof feather !== 'undefined') {
        feather.replace();
    }

    // Auto-open Modal "Daftar Vendor" jika user sedang bernavigasi halaman pagination
    document.addEventListener("DOMContentLoaded", function() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('v_page')) {
            var myModal = new bootstrap.Modal(document.getElementById('modalDaftarVendor'));
            myModal.show();
        }
    });
</script>