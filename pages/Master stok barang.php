<?php
$pesan = "";
if (isset($_SESSION['pesan_sinkron'])) {
    $pesan = $_SESSION['pesan_sinkron'];
    unset($_SESSION['pesan_sinkron']);
}

// ==========================================
// 1. LOGIKA HAPUS BARANG
// ==========================================
if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    try {
        $q_get = mysqli_query($conn, "SELECT nama_barang, kode_barang FROM stok_barang WHERE id = '$id_hapus'");
        $brg_del = mysqli_fetch_assoc($q_get);
        $nama_del = $brg_del['nama_barang'] ?? "ID $id_hapus";
        mysqli_query($conn, "DELETE FROM stok_barang WHERE id = '$id_hapus'");
        if (function_exists('catat_log')) {
            catat_log($conn, 'Barang Dihapus', "Barang '$nama_del' berhasil dihapus dari master inventaris.", 'danger', 'Master Stok', 'HAPUS', 'index.php?page=stok');
        }
        $_SESSION['swal_flash'] = ['type' => 'success', 'title' => 'Berhasil!', 'text' => 'Data barang berhasil dihapus!']; header("Location: index.php?page=stok"); exit;
    } catch (Exception $e) {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                    Gagal menghapus data: " . $e->getMessage() . "
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
    }
}

// ==========================================
// 1B. LOGIKA HAPUS MASSAL (BULK DELETE & HAPUS SEMUA)
// ==========================================
if (isset($_POST['hapus_massal'])) {
    $is_all_db = isset($_POST['pilih_semua_database']) && $_POST['pilih_semua_database'] == '1';

    if ($is_all_db) {
        // Hapus seluruh barang di database (memperhatikan filter pencarian/kategori jika ada yang aktif)
        $filter_cari = isset($_POST['filter_cari']) ? trim($_POST['filter_cari']) : '';
        $filter_kat  = isset($_POST['filter_kategori']) ? trim($_POST['filter_kategori']) : '';

        $del_where = [];
        if (!empty($filter_cari)) {
            $esc_fc = mysqli_real_escape_string($conn, $filter_cari);
            $del_where[] = "(nama_barang LIKE '%$esc_fc%' OR kode_barang LIKE '%$esc_fc%')";
        }
        if (!empty($filter_kat)) {
            $esc_fk = mysqli_real_escape_string($conn, $filter_kat);
            $del_where[] = "kategori = '$esc_fk'";
        }

        $del_sql = "DELETE FROM stok_barang";
        if (count($del_where) > 0) {
            $del_sql .= " WHERE " . implode(" AND ", $del_where);
        }

        try {
            mysqli_query($conn, $del_sql);
            $total_deleted = mysqli_affected_rows($conn);
            if (function_exists('catat_log')) {
                catat_log($conn, 'Hapus Seluruh Stok Barang', "Sebanyak $total_deleted barang inventaris berhasil dihapus sekaligus dari database.", 'danger', 'Master Stok', 'HAPUS', 'index.php?page=stok');
            }
            $_SESSION['swal_flash'] = [
                'type'  => 'success',
                'title' => 'Semua Barang Berhasil Dihapus!',
                'text'  => "Sebanyak $total_deleted barang berhasil dihapus dari master inventaris."
            ];
            header("Location: index.php?page=stok");
            exit;
        } catch (Exception $e) {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                        <i class='fa-solid fa-triangle-exclamation me-2'></i> Gagal menghapus seluruh barang: " . $e->getMessage() . "
                        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                      </div>";
        }
    } else {
        $selected_ids = $_POST['selected_ids'] ?? [];
        if (!empty($selected_ids) && is_array($selected_ids)) {
            $clean_ids = [];
            foreach ($selected_ids as $id) {
                $cid = (int)$id;
                if ($cid > 0) $clean_ids[] = $cid;
            }

            if (count($clean_ids) > 0) {
                $ids_str = implode(',', $clean_ids);
                try {
                    mysqli_query($conn, "DELETE FROM stok_barang WHERE id IN ($ids_str)");
                    $total_deleted = mysqli_affected_rows($conn);
                    if (function_exists('catat_log')) {
                        catat_log($conn, 'Hapus Barang Terpilih (Bulk Delete)', "Sebanyak $total_deleted barang yang dipilih berhasil dihapus dari master stok.", 'danger', 'Master Stok', 'HAPUS', 'index.php?page=stok');
                    }
                    $_SESSION['swal_flash'] = [
                        'type'  => 'success',
                        'title' => 'Berhasil Dihapus!',
                        'text'  => "$total_deleted barang yang dipilih berhasil dihapus dari master stok!"
                    ];
                    header("Location: index.php?page=stok");
                    exit;
                } catch (Exception $e) {
                    $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                                <i class='fa-solid fa-triangle-exclamation me-2'></i> Gagal menghapus barang terpilih: " . $e->getMessage() . "
                                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                              </div>";
                }
            } else {
                $pesan = "<div class='alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                            Tidak ada barang valid yang dipilih untuk dihapus.
                            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                          </div>";
            }
        }
    }
}

// ==========================================
// 2. LOGIKA EDIT DATA BARANG
// ==========================================
if (isset($_POST['edit_barang'])) {
    $id_edit = mysqli_real_escape_string($conn, $_POST['id_barang']);
    $kode    = isset($_POST['kode_barang']) ? trim(mysqli_real_escape_string($conn, $_POST['kode_barang'])) : '';
    $nama    = mysqli_real_escape_string($conn, $_POST['nama_barang']);
    $kategori= mysqli_real_escape_string($conn, $_POST['kategori']);
    $spek    = mysqli_real_escape_string($conn, $_POST['spesifikasi']);
    $stok    = (int)($_POST['jumlah_stok'] ?? 0);
    $satuan  = mysqli_real_escape_string($conn, $_POST['satuan']);
    $raw_hrg = $_POST['harga_satuan'] ?? 0;
    if (is_string($raw_hrg)) {
        $raw_hrg = preg_replace('/[^0-9.]/', '', str_replace(',', '.', str_replace('.', '', $raw_hrg)));
    }
    $harga   = (float)$raw_hrg;

    try {
        $q_cur = mysqli_query($conn, "SELECT kode_barang FROM stok_barang WHERE id = '$id_edit'");
        $d_cur = mysqli_fetch_assoc($q_cur);
        $old_kode = $d_cur['kode_barang'] ?? '';

        $sql_set = [];
        if (!empty($kode)) {
            $sql_set[] = "kode_barang = '$kode'";
        }
        $sql_set[] = "nama_barang = '$nama'";
        $sql_set[] = "kategori = '$kategori'";
        $sql_set[] = "spesifikasi = '$spek'";
        $sql_set[] = "jumlah_stok = '$stok'";
        $sql_set[] = "satuan = '$satuan'";
        $sql_set[] = "harga_satuan = '$harga'";
        $set_str = implode(', ', $sql_set);

        mysqli_query($conn, "UPDATE stok_barang SET $set_str WHERE id = '$id_edit'");

        if (!empty($kode) && $old_kode !== $kode) {
            $esc_old = mysqli_real_escape_string($conn, $old_kode);
            @mysqli_query($conn, "UPDATE permintaan_barang SET kode_barang = '$kode' WHERE kode_barang = '$esc_old'");
            @mysqli_query($conn, "UPDATE serah_terima_internal_detail SET kode_barang = '$kode' WHERE kode_barang = '$esc_old'");
            @mysqli_query($conn, "UPDATE rab_detail SET kode_barang = '$kode' WHERE kode_barang = '$esc_old'");
        }

        if (function_exists('catat_log')) {
            catat_log($conn, 'Data Barang Diperbarui', "Data barang '$nama' (Kode: " . (!empty($kode) ? $kode : $old_kode) . ", Kategori: $kategori, Stok: $stok $satuan, Harga: Rp " . number_format($harga, 0, ',', '.') . ") berhasil diperbarui.", 'info', 'Master Stok', 'EDIT', 'index.php?page=stok');
        }
        $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                    Data barang <b>$nama</b> berhasil diperbarui!
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
    } catch (Exception $e) {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                    Gagal memperbarui data: " . $e->getMessage() . "
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
    }
}

// ==========================================
// 3. LOGIKA STOCK OPNAME / RESTOK
// ==========================================
if (isset($_POST['restok_barang'])) {
    $id_restok = mysqli_real_escape_string($conn, $_POST['id_barang']);
    $tipe      = mysqli_real_escape_string($conn, $_POST['tipe_penyesuaian']);
    $qty       = (int)$_POST['qty_input'];

    try {
        if ($tipe == 'tambah') {
            mysqli_query($conn, "UPDATE stok_barang SET jumlah_stok = jumlah_stok + $qty WHERE id = '$id_restok'");
            $info = "ditambahkan sebanyak $qty";
        } else {
            mysqli_query($conn, "UPDATE stok_barang SET jumlah_stok = $qty WHERE id = '$id_restok'");
            $info = "disesuaikan menjadi $qty";
        }

        if (function_exists('catat_log')) {
            $q_nm = mysqli_query($conn, "SELECT nama_barang, satuan, jumlah_stok FROM stok_barang WHERE id = '$id_restok'");
            $d_nm = mysqli_fetch_assoc($q_nm);
            $nama_restok = $d_nm['nama_barang'] ?? "ID $id_restok";
            $satuan_restok = $d_nm['satuan'] ?? 'pcs';
            catat_log($conn, 'Penyesuaian Stok Barang', "Stok barang '$nama_restok' berhasil $info $satuan_restok (Sisa stok: {$d_nm['jumlah_stok']} $satuan_restok).", 'primary', 'Master Stok', 'RESTOK', 'index.php?page=stok');
        }

        $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                    Stok barang berhasil $info!
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
    } catch (Exception $e) {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                    Gagal menyesuaikan stok: " . $e->getMessage() . "
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
    }
}

// ==========================================
// 4. LOGIKA TAMBAH BARANG BARU
// ==========================================
if (isset($_POST['simpan'])) {
    $nama    = mysqli_real_escape_string($conn, $_POST['nama_barang']);
    $kategori= mysqli_real_escape_string($conn, $_POST['kategori']);
    $spek    = mysqli_real_escape_string($conn, $_POST['spesifikasi']);
    $qty     = mysqli_real_escape_string($conn, $_POST['jumlah_stok']);
    $satuan  = mysqli_real_escape_string($conn, $_POST['satuan']);
    $harga   = mysqli_real_escape_string($conn, $_POST['harga_satuan']);
    $kode    = mysqli_real_escape_string($conn, $_POST['kode_barang']);

    if (empty($kode)) {
        $query_max = mysqli_query($conn, "SELECT MAX(id) as max_id FROM stok_barang");
        $row_max = mysqli_fetch_assoc($query_max);
        $next_id = ($row_max['max_id'] ? $row_max['max_id'] : 0) + 1;
        $kode = "HW-" . str_pad($next_id, 4, "0", STR_PAD_LEFT);
    }

    try {
        mysqli_query($conn, "INSERT INTO stok_barang (kode_barang, nama_barang, kategori, spesifikasi, jumlah_stok, satuan, harga_satuan) 
                             VALUES ('$kode', '$nama', '$kategori', '$spek', '$qty', '$satuan', '$harga')");
        if (function_exists('catat_log')) {
            catat_log($conn, 'Barang Baru Ditambahkan', "Barang baru '$nama' (Kode: $kode, Kategori: $kategori, Stok: $qty $satuan) berhasil ditambahkan ke inventaris.", 'success', 'Master Stok', 'TAMBAH', 'index.php?page=stok');
        }
        $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                    Barang <b>$nama</b> berhasil ditambahkan ke inventaris!
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                        <strong>Gagal Simpan!</strong> Kode Barang <b>$kode</b> sudah terdaftar di sistem.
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
// 4B. LOGIKA SINKRONISASI / IMPORT DARI EXCEL
// ==========================================
if (isset($_POST['proses_sinkron_excel'])) {
    $mode_sinkron      = mysqli_real_escape_string($conn, $_POST['mode_sinkron'] ?? 'upsert');
    $kategori_default  = mysqli_real_escape_string($conn, trim($_POST['kategori_default'] ?? 'Umum'));
    $satuan_default    = mysqli_real_escape_string($conn, trim($_POST['satuan_default'] ?? 'pcs'));
    $stok_default      = max(0, (int)($_POST['stok_default'] ?? 0));
    $update_stok_lama  = isset($_POST['update_stok_lama']) && $_POST['update_stok_lama'] == '1';
    $data_items_json   = $_POST['data_items_json'] ?? '';

    $items = json_decode($data_items_json, true);
    if (!is_array($items)) {
        $items = json_decode(stripslashes($data_items_json), true);
    }

    // Fallback parsing jika JSON kosong tapi ada raw paste
    if (!is_array($items) || empty($items)) {
        $raw_paste = trim($_POST['raw_paste_fallback'] ?? '');
        if (!empty($raw_paste)) {
            $lines = preg_split('/\r\n|\r|\n/', $raw_paste);
            $items = [];
            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line)) continue;
                $cols = strpos($line, "\t") !== false ? explode("\t", $line) : (strpos($line, ";") !== false ? explode(";", $line) : explode(",", $line));
                if (count($cols) >= 3) {
                    $items[] = [
                        'kode'  => trim($cols[0]),
                        'nama'  => trim($cols[1]),
                        'harga' => trim($cols[2])
                    ];
                }
            }
        }
    }

    if (!is_array($items) || empty($items)) {
        $pesan = "<div class='alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                    <i class='fa-solid fa-triangle-exclamation me-2'></i> Tidak ada data barang yang valid untuk disinkronkan. Pastikan berkas Excel atau data tempel telah memuat baris barang dengan Kode dan Nama.
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                  </div>";
    } else {
        mysqli_begin_transaction($conn);
        try {
            $total_insert = 0;
            $total_update = 0;
            $total_skip   = 0;

            // Ambil semua data stok saat ini untuk pemetaan cepat
            $q_all_stok = mysqli_query($conn, "SELECT id, kode_barang, nama_barang, kategori, jumlah_stok, satuan, harga_satuan FROM stok_barang");
            $map_stok = [];
            while ($st = mysqli_fetch_assoc($q_all_stok)) {
                $map_stok[strtoupper(trim($st['kode_barang']))] = $st;
            }

            // Ambil semua kategori saat ini untuk auto-insert kategori baru
            $q_all_kat = mysqli_query($conn, "SELECT nama_kategori FROM kategori_barang");
            $map_kategori = [];
            while ($kt = mysqli_fetch_assoc($q_all_kat)) {
                $map_kategori[strtolower(trim($kt['nama_kategori']))] = true;
            }

            // Ambil semua satuan saat ini untuk auto-insert satuan baru
            $q_all_sat = mysqli_query($conn, "SELECT nama_satuan FROM satuan_barang");
            $map_satuan = [];
            while ($stn = mysqli_fetch_assoc($q_all_sat)) {
                $map_satuan[strtolower(trim($stn['nama_satuan']))] = true;
            }

            foreach ($items as $it) {
                $kode     = trim((string)($it['kode'] ?? ''));
                $nama     = trim((string)($it['nama'] ?? ''));
                $kategori = trim((string)($it['kategori'] ?? ''));
                if (empty($kategori)) {
                    $kategori = $kategori_default;
                }
                $satuan = trim((string)($it['satuan'] ?? ''));
                if (empty($satuan) || is_numeric($satuan) || preg_match('/[0-9]/', $satuan)) {
                    $satuan = $satuan_default;
                }
                $spek = trim((string)($it['spesifikasi'] ?? ''));

                // Tentukan jumlah stok
                if (isset($it['stok']) && $it['stok'] !== '' && $it['stok'] !== null && is_numeric($it['stok'])) {
                    $item_stok = max(0, (int)$it['stok']);
                } else {
                    $item_stok = $stok_default;
                }

                $kode_key = strtoupper($kode);

                // Bersihkan nilai harga
                $h_str = trim((string)($it['harga'] ?? '0'));
                $h_str = preg_replace('/[^0-9,.]/', '', $h_str);
                if (strpos($h_str, '.') !== false && strpos($h_str, ',') !== false) {
                    $h_str = str_replace('.', '', $h_str);
                    $h_str = str_replace(',', '.', $h_str);
                } elseif (strpos($h_str, ',') !== false) {
                    $h_str = str_replace(',', '.', $h_str);
                }
                $harga = (float)$h_str;

                // Validasi data minimal: Kode & Nama wajib ada
                if (empty($kode) || empty($nama)) {
                    $total_skip++;
                    continue;
                }

                // Otomatis daftarkan kategori baru ke master kategori HANYA jika valid (bukan nama barang, panjang wajar <= 40 karakter)
                $kat_key = strtolower(trim($kategori));
                $nama_key = strtolower(trim($nama));
                if (!empty($kategori) && $kat_key !== $nama_key && strlen($kategori) <= 40 && !isset($map_kategori[$kat_key])) {
                    $esc_new_kat = mysqli_real_escape_string($conn, $kategori);
                    mysqli_query($conn, "INSERT INTO kategori_barang (nama_kategori) VALUES ('$esc_new_kat')");
                    $map_kategori[$kat_key] = true;
                }

                // Otomatis daftarkan satuan baru ke master satuan HANYA jika valid (bukan angka, panjang wajar <= 20 karakter)
                $sat_key = strtolower(trim($satuan));
                if (!empty($satuan) && !is_numeric($satuan) && !preg_match('/[0-9]/', $satuan) && strlen($satuan) <= 20 && !isset($map_satuan[$sat_key])) {
                    $esc_new_sat = mysqli_real_escape_string($conn, $satuan);
                    mysqli_query($conn, "INSERT INTO satuan_barang (nama_satuan) VALUES ('$esc_new_sat')");
                    $map_satuan[$sat_key] = true;
                }

                $esc_kode = mysqli_real_escape_string($conn, $kode);
                $esc_nama = mysqli_real_escape_string($conn, $nama);
                $esc_kat  = mysqli_real_escape_string($conn, $kategori);
                $esc_sat  = mysqli_real_escape_string($conn, $satuan);
                $esc_spek = mysqli_real_escape_string($conn, $spek);

                if (isset($map_stok[$kode_key])) {
                    // KODE SUDAH ADA DI DATABASE
                    if ($mode_sinkron === 'upsert' || $mode_sinkron === 'update_only') {
                        $id_stok = (int)$map_stok[$kode_key]['id'];
                        $sql_update = "UPDATE stok_barang SET 
                            nama_barang = '$esc_nama', 
                            kategori = '$esc_kat', 
                            harga_satuan = '$harga'" . 
                            ($update_stok_lama ? ", jumlah_stok = '$item_stok', satuan = '$esc_sat'" : "") . 
                            (!empty($esc_spek) ? ", spesifikasi = '$esc_spek'" : "") . " 
                            WHERE id = '$id_stok'";
                        mysqli_query($conn, $sql_update);
                        $total_update++;
                    } else {
                        $total_skip++;
                    }
                } else {
                    // KODE BELUM ADA (BARANG BARU)
                    if ($mode_sinkron === 'upsert' || $mode_sinkron === 'insert_only') {
                        $sql_insert = "INSERT INTO stok_barang 
                            (kode_barang, nama_barang, kategori, spesifikasi, jumlah_stok, satuan, harga_satuan) 
                            VALUES 
                            ('$esc_kode', '$esc_nama', '$esc_kat', '$esc_spek', '$item_stok', '$esc_sat', '$harga')
                            ON DUPLICATE KEY UPDATE 
                            nama_barang = VALUES(nama_barang),
                            kategori = VALUES(kategori),
                            harga_satuan = VALUES(harga_satuan)" .
                            ($update_stok_lama ? ", jumlah_stok = VALUES(jumlah_stok), satuan = VALUES(satuan)" : "");
                        mysqli_query($conn, $sql_insert);
                        $new_id = mysqli_insert_id($conn);
                        if ($new_id) {
                            $map_stok[$kode_key] = ['id' => $new_id, 'kode_barang' => $kode, 'nama_barang' => $nama, 'kategori' => $kategori, 'harga_satuan' => $harga];
                            $total_insert++;
                        } else {
                            $total_update++;
                        }
                    } else {
                        $total_skip++;
                    }
                }
            }

            mysqli_commit($conn);
            $total_sukses = $total_insert + $total_update;

            if (function_exists('catat_log')) {
                catat_log($conn, 'Import / Sinkronisasi Excel Stok', "Sinkronisasi Excel: $total_sukses barang diproses ($total_insert barang baru, $total_update barang diperbarui).", 'success', 'Master Stok', 'IMPORT', 'index.php?page=stok');
            }

            $_SESSION['swal_flash'] = [
                'type'  => 'success',
                'title' => 'Sinkronisasi Berhasil!',
                'text'  => "Total $total_sukses barang berhasil diproses ($total_insert barang baru, $total_update barang lama diperbarui)!"
            ];

            $_SESSION['pesan_sinkron'] = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 p-3' role='alert'>
                <div class='d-flex align-items-center mb-1'>
                    <i class='fa-solid fa-circle-check fs-5 me-2 text-success'></i>
                    <h6 class='fw-bold m-0 text-success'>Sinkronisasi Data Excel Berhasil!</h6>
                </div>
                <div class='small text-dark mt-2'>
                    Total <b>$total_sukses barang</b> berhasil disinkronkan ke master inventaris:
                    <ul class='mb-0 mt-1 ps-3'>
                        <li><b>$total_insert barang baru</b> berhasil ditambahkan ke master stok.</li>
                        <li><b>$total_update barang lama</b> berhasil diperbarui harga dan datanya" . ($update_stok_lama ? " (termasuk stok fisik diperbarui)" : " (stok fisik gudang tetap aman terjaga)") . ".</li>
                        " . ($total_skip > 0 ? "<li><b>$total_skip baris</b> dilewati (karena kode/nama kosong atau sesuai opsi filter).</li>" : "") . "
                    </ul>
                </div>
                <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
            </div>";

            header("Location: index.php?page=stok");
            exit;

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3' role='alert'>
                        <i class='fa-solid fa-triangle-exclamation me-2'></i> Gagal memproses sinkronisasi data: " . $e->getMessage() . "
                        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                      </div>";
        }
    }
}

// ==========================================
// 5. LOGIKA TAMBAH/HAPUS SATUAN
// ==========================================
if (isset($_POST['simpan_satuan'])) {
    $nama_satuan = trim($_POST['nama_satuan_baru'] ?? '');
    if (empty($nama_satuan)) {
        $pesan = "<div class='alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3'>Nama satuan tidak boleh kosong. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } elseif (is_numeric($nama_satuan) || preg_match('/[0-9]/', $nama_satuan)) {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'><i class='fa-solid fa-circle-exclamation me-2'></i>Nama satuan tidak boleh berupa angka (misal: <b>" . htmlspecialchars($nama_satuan) . "</b>). Harap masukkan nama satuan seperti <b>Pcs, Rim, Box, Set</b>. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } elseif (strlen($nama_satuan) > 20) {
        $pesan = "<div class='alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3'>Nama satuan terlalu panjang (maksimal 20 karakter). <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } else {
        $esc_sat = mysqli_real_escape_string($conn, $nama_satuan);
        $cek_exist = mysqli_query($conn, "SELECT id FROM satuan_barang WHERE TRIM(LOWER(nama_satuan)) = TRIM(LOWER('$esc_sat'))");
        if (mysqli_num_rows($cek_exist) > 0) {
            $pesan = "<div class='alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3'>Satuan <b>" . htmlspecialchars($nama_satuan) . "</b> sudah terdaftar di sistem. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        } else {
            try {
                mysqli_query($conn, "INSERT INTO satuan_barang (nama_satuan) VALUES ('$esc_sat')");
                if (function_exists('catat_log')) {
                    catat_log($conn, 'Satuan Baru Ditambahkan', "Satuan barang '$nama_satuan' berhasil ditambahkan ke sistem.", 'success', 'Master Stok', 'TAMBAH', 'index.php?page=stok');
                }
                $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3'>Satuan <b>" . htmlspecialchars($nama_satuan) . "</b> berhasil ditambahkan! <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            } catch (Exception $e) {
                $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal menambah satuan: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            }
        }
    }
}
if (isset($_GET['hapus_satuan'])) {
    $id_satuan = (int)$_GET['hapus_satuan'];
    $q_cek = mysqli_query($conn, "SELECT nama_satuan FROM satuan_barang WHERE id = '$id_satuan'");
    if ($q_cek && mysqli_num_rows($q_cek) > 0) {
        $r_sat = mysqli_fetch_assoc($q_cek);
        $nama_sat = $r_sat['nama_satuan'];
        try {
            mysqli_query($conn, "DELETE FROM satuan_barang WHERE id = '$id_satuan'");
            if (function_exists('catat_log')) {
                catat_log($conn, 'Satuan Barang Dihapus', "Satuan barang '$nama_sat' (ID $id_satuan) berhasil dihapus.", 'danger', 'Master Stok', 'HAPUS', 'index.php?page=stok');
            }
            $_SESSION['swal_flash'] = ['type' => 'success', 'title' => 'Berhasil!', 'text' => "Satuan '$nama_sat' berhasil dihapus!"];
            header("Location: index.php?page=stok");
            exit;
        } catch (Exception $e) {}
    }
}

// ==========================================
// 6. LOGIKA TAMBAH/HAPUS KATEGORI
// ==========================================
if (isset($_POST['simpan_kategori'])) {
    $nama_kategori = trim($_POST['nama_kategori_baru'] ?? '');
    if (!empty($nama_kategori)) {
        $esc_kat = mysqli_real_escape_string($conn, $nama_kategori);
        $cek_exist = mysqli_query($conn, "SELECT id FROM kategori_barang WHERE TRIM(LOWER(nama_kategori)) = TRIM(LOWER('$esc_kat'))");
        if (mysqli_num_rows($cek_exist) > 0) {
            $pesan = "<div class='alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3'>Kategori <b>$nama_kategori</b> sudah terdaftar di sistem. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        } else {
            try {
                mysqli_query($conn, "INSERT INTO kategori_barang (nama_kategori) VALUES ('$esc_kat')");
                if (function_exists('catat_log')) {
                    catat_log($conn, 'Kategori Baru Ditambahkan', "Kategori barang '$nama_kategori' berhasil ditambahkan ke sistem.", 'success', 'Master Stok', 'TAMBAH', 'index.php?page=stok');
                }
                $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3'>Kategori <b>$nama_kategori</b> berhasil ditambahkan! <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            } catch (Exception $e) {
                $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal menambah kategori: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            }
        }
    }
}
if (isset($_GET['hapus_kategori'])) {
    $id_kategori = mysqli_real_escape_string($conn, $_GET['hapus_kategori']);
    try {
        mysqli_query($conn, "DELETE FROM kategori_barang WHERE id = '$id_kategori'");
        if (function_exists('catat_log')) {
            catat_log($conn, 'Kategori Barang Dihapus', "Kategori barang ID $id_kategori berhasil dihapus.", 'danger', 'Master Stok', 'HAPUS', 'index.php?page=stok');
        }
        $_SESSION['swal_flash'] = ['type' => 'success', 'title' => 'Berhasil!', 'text' => 'Kategori berhasil dihapus!']; header("Location: index.php?page=stok"); exit;
    } catch (Exception $e) {}
}

// ==========================================
// 7. LOGIKA FILTER & PENCARIAN BARANG
// ==========================================
$cari_nama       = isset($_GET['cari_nama']) ? trim($_GET['cari_nama']) : '';
$kategori_filter = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';

$where_clauses = [];
if (!empty($cari_nama)) {
    $esc_nama = mysqli_real_escape_string($conn, $cari_nama);
    $where_clauses[] = "(nama_barang LIKE '%$esc_nama%' OR kode_barang LIKE '%$esc_nama%')";
}
if (!empty($kategori_filter)) {
    $esc_kategori = mysqli_real_escape_string($conn, $kategori_filter);
    $where_clauses[] = "kategori = '$esc_kategori'";
}

$where_sql = "";
if (count($where_clauses) > 0) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

$limit = 20;
$cur_page = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$query_count = mysqli_query($conn, "SELECT COUNT(*) as total FROM stok_barang $where_sql");
$total_data = (int)(mysqli_fetch_assoc($query_count)['total'] ?? 0);
$total_barang = $total_data;
$total_pages = ceil($total_data / $limit);
$offset = ($cur_page - 1) * $limit;

$query_stok = "SELECT * FROM stok_barang $where_sql ORDER BY id DESC LIMIT $limit OFFSET $offset";
$tampil = mysqli_query($conn, $query_stok);

// Ambil seluruh data kode barang untuk live badge saat import Excel
$q_chk_codes = mysqli_query($conn, "SELECT kode_barang, nama_barang, harga_satuan FROM stok_barang");
$all_existing_codes = [];
if ($q_chk_codes) {
    while ($ck = mysqli_fetch_assoc($q_chk_codes)) {
        $all_existing_codes[strtoupper(trim($ck['kode_barang']))] = [
            'nama'  => $ck['nama_barang'],
            'harga' => (float)$ck['harga_satuan']
        ];
    }
}

// Ambil seluruh master kategori & satuan untuk kebutuhan live inline edit di kolom tabel
$daftar_kategori_master = [];
$q_k_all = mysqli_query($conn, "SELECT nama_kategori FROM kategori_barang ORDER BY nama_kategori ASC");
if ($q_k_all) {
    while ($rk = mysqli_fetch_assoc($q_k_all)) {
        $daftar_kategori_master[] = $rk['nama_kategori'];
    }
}

$daftar_satuan_master = [];
$q_s_all = mysqli_query($conn, "SELECT nama_satuan FROM satuan_barang ORDER BY nama_satuan ASC");
if ($q_s_all) {
    while ($rs = mysqli_fetch_assoc($q_s_all)) {
        $daftar_satuan_master[] = $rs['nama_satuan'];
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

    /* Style Mode Edit Kolom Langsung di Tabel */
    tr.is-inline-editing td {
        background-color: #FFFDF5 !important;
        border-top: 2px solid #F59E0B !important;
        border-bottom: 2px solid #F59E0B !important;
        padding-top: 0.6rem !important;
        padding-bottom: 0.6rem !important;
        vertical-align: middle !important;
    }
    tr.is-inline-editing .inline-field-kode,
    tr.is-inline-editing .inline-field-nama,
    tr.is-inline-editing .inline-field-spek,
    tr.is-inline-editing .inline-field-kategori,
    tr.is-inline-editing .inline-field-stok,
    tr.is-inline-editing .inline-field-satuan,
    tr.is-inline-editing .inline-field-harga {
        border: 1px solid #D97706 !important;
        background-color: #FFFFFF !important;
        border-radius: 0.375rem !important;
    }
    tr.is-inline-editing input:focus,
    tr.is-inline-editing select:focus {
        border-color: #2563EB !important;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2) !important;
        outline: none !important;
    }
</style>

<div class="container-fluid py-4 px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold m-0" style="color: #111827; font-size: 1.5rem;">Master Stok Barang</h3>
            <p class="mt-1 mb-0" style="color: #6B7280; font-size: 0.875rem;">Kelola data inventaris, kategori, dan ketersediaan alat.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <div class="btn-group">
                <a href="unduh_template_stok.php?type=xlsm" class="btn btn-outline-success fw-bold d-flex align-items-center shadow-sm" style="border-radius: 0.375rem 0 0 0.375rem; padding: 0.5rem 0.85rem; font-size: 0.875rem;" title="Unduh Template Excel dengan Tombol Macro VBA Bawaan">
                    <i class="fa-solid fa-file-excel text-success me-2 fs-6"></i> Unduh Template (.xlsm Macro)
                </a>
                <button type="button" class="btn btn-outline-success dropdown-toggle dropdown-toggle-split shadow-sm" data-bs-toggle="dropdown" aria-expanded="false" style="border-radius: 0 0.375rem 0.375rem 0; padding: 0.5rem 0.6rem;">
                    <span class="visually-hidden">Pilihan Format</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end lv-dropdown">
                    <li>
                        <a class="dropdown-item lv-dropdown-item fw-bold text-success" href="unduh_template_stok.php?type=xlsm">
                            <i class="fa-solid fa-file-excel text-success me-2"></i> Template Excel Macro (.xlsm) <span class="badge bg-success ms-auto text-white" style="font-size: 0.65rem;">Rekomendasi</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item lv-dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#modalUnduhTemplate">
                            <i class="fa-solid fa-sliders text-primary me-2"></i> Buka Generator Template Web
                        </a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <a class="dropdown-item lv-dropdown-item" href="unduh_template_stok.php?type=excel&rows=100">
                            <i class="fa-solid fa-file-lines text-muted me-2"></i> Template Excel Standar (.xls)
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item lv-dropdown-item" href="unduh_template_stok.php?type=csv&rows=100">
                            <i class="fa-solid fa-file-csv text-muted me-2"></i> Template Format CSV (.csv)
                        </a>
                    </li>
                </ul>
            </div>
            <button type="button" class="btn btn-success fw-semibold d-flex align-items-center shadow-sm" data-bs-toggle="modal" data-bs-target="#modalSinkronExcel" style="border-radius: 0.375rem; padding: 0.5rem 1rem; font-size: 0.875rem;">
                <i class="fa-solid fa-file-excel me-2"></i> Import / Sinkron Excel
            </button>
            <button type="button" class="lv-btn-outline d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#modalKelolaKategori">
                <i class="fa-solid fa-layer-group me-2"></i> Kelola Kategori
            </button>
            <button type="button" class="lv-btn-outline d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#modalKelolaSatuan">
                <i class="fa-solid fa-cubes me-2"></i> Kelola Satuan
            </button>
            <button type="button" class="lv-btn-dark d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#modalTambahStok">
                <i class="fa-solid fa-plus me-2"></i> Tambah Barang
            </button>
        </div>
    </div>

    <?= $pesan; ?>

    <!-- Filter Pencarian -->
    <div class="card lv-card mb-4 bg-white">
        <div class="card-body p-3 p-md-4">
            <form method="GET" action="index.php" class="row g-3 align-items-end">
                <input type="hidden" name="page" value="stok">
                
                <div class="col-md-5">
                    <label class="form-label fw-medium" style="color: #374151; font-size: 0.85rem;">
                        <i class="fa-solid fa-magnifying-glass me-1 text-muted"></i> Cari Nama Barang
                    </label>
                    <input type="text" name="cari_nama" class="form-control lv-input" placeholder="Ketik nama atau kode barang..." value="<?= htmlspecialchars($cari_nama); ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-medium" style="color: #374151; font-size: 0.85rem;">
                        <i class="fa-solid fa-layer-group me-1 text-muted"></i> Kategori Barang
                    </label>
                    <select name="kategori" class="form-select lv-input" onchange="this.form.submit()">
                        <option value="">-- Semua Kategori --</option>
                        <?php 
                        $q_kat_filter = mysqli_query($conn, "SELECT nama_kategori FROM kategori_barang ORDER BY nama_kategori ASC");
                        if ($q_kat_filter) {
                            while($kf = mysqli_fetch_array($q_kat_filter)):
                                $sel_kf = ($kategori_filter === $kf['nama_kategori']) ? 'selected' : '';
                                echo "<option value='" . htmlspecialchars($kf['nama_kategori']) . "' $sel_kf>" . htmlspecialchars($kf['nama_kategori']) . "</option>";
                            endwhile;
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="lv-btn-dark d-flex align-items-center justify-content-center flex-grow-1" style="height: 38px;">
                        <i class="fa-solid fa-filter me-2"></i> Filter
                    </button>
                    <?php if (!empty($cari_nama) || !empty($kategori_filter)): ?>
                        <a href="index.php?page=stok" class="lv-btn-outline d-flex align-items-center justify-content-center text-decoration-none px-3" style="height: 38px;" title="Reset Filter">
                            <i class="fa-solid fa-rotate-right me-1"></i> Reset
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <?php if (!empty($cari_nama) || !empty($kategori_filter)): ?>
        <div class="d-flex justify-content-between align-items-center mb-3 px-1">
            <div class="small text-muted">
                <i class="fa-solid fa-circle-info me-1 text-primary"></i> Menampilkan hasil filter:
                <?php if (!empty($cari_nama)): ?>
                    nama <b>"<?= htmlspecialchars($cari_nama); ?>"</b>
                <?php endif; ?>
                <?php if (!empty($cari_nama) && !empty($kategori_filter)): ?> • <?php endif; ?>
                <?php if (!empty($kategori_filter)): ?>
                    kategori <span class="badge bg-primary bg-opacity-10 text-primary border border-primary"><?= htmlspecialchars($kategori_filter); ?></span>
                <?php endif; ?>
                <span class="ms-1 fw-semibold text-dark">(<?= $total_barang; ?> barang ditemukan)</span>
            </div>
            <a href="index.php?page=stok" class="small text-danger text-decoration-none fw-medium">
                <i class="fa-solid fa-xmark me-1"></i> Hapus Filter
            </a>
        </div>
    <?php endif; ?>

    <!-- Form Tersembunyi untuk Eksekusi Hapus Massal -->
    <form id="formBulkDelete" method="POST" action="index.php?page=stok" style="display: none;">
        <input type="hidden" name="hapus_massal" value="1">
        <input type="hidden" name="pilih_semua_database" id="inputPilihSemuaDb" value="0">
        <input type="hidden" name="filter_cari" value="<?= htmlspecialchars($cari_nama); ?>">
        <input type="hidden" name="filter_kategori" value="<?= htmlspecialchars($kategori_filter); ?>">
        <div id="containerSelectedIds"></div>
    </form>

    <!-- Bulk Action Bar (Muncul Otomatis Saat Ada Barang Dipilih) -->
    <div id="bulkActionBar" class="card border-0 shadow-sm mb-3 rounded-3" style="display: none; background: linear-gradient(135deg, #1E293B, #0F172A); color: white;">
        <div class="card-body py-2.5 px-3 px-md-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <!-- Sisi Kiri: Status Pemilihan & Banner Pilih Seluruh Halaman -->
            <div class="d-flex align-items-center gap-2.5 flex-wrap">
                <div class="bg-primary bg-opacity-20 text-white rounded-circle p-2 d-flex align-items-center justify-content-center" id="iconSelectedState" style="width: 34px; height: 34px;">
                    <i class="fa-solid fa-check fs-6 text-white" id="iconCheckVisual"></i>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-1">
                    <span id="badgeAllDbIndicator" class="badge bg-danger text-white px-2 py-0.5 me-1 d-none" style="font-size: 0.72rem;">SELURUH DATABASE</span>
                    <span class="fw-bold fs-6 text-white" id="countSelectedDisplay">0</span>
                    <span class="text-white-50 ms-1 small" id="textSelectedLabel">barang dipilih</span>

                    <!-- Opsi Pilih Seluruh Database / Halaman -->
                    <?php if ($total_barang > 0): ?>
                        <span id="boxPromptSelectAllGlobal" class="ms-2 d-none">
                            &bull; 
                            <button type="button" class="btn btn-sm btn-warning text-dark fw-bold py-0.5 px-2.5 rounded-pill shadow-xs ms-1" id="btnPilihSemuaGlobal" style="font-size: 0.75rem;">
                                <i class="fa-solid fa-database me-1"></i> Pilih Semua <?= $total_barang; ?> Barang di Seluruh Halaman
                            </button>
                        </span>
                        <span id="boxPromptResetToPage" class="ms-2 d-none">
                            &bull; 
                            <button type="button" class="btn btn-sm btn-outline-light py-0.5 px-2 rounded-pill ms-1" id="btnKembaliHalamanIni" style="font-size: 0.72rem;">
                                Hanya pilih halaman ini saja
                            </button>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sisi Kanan: Tombol Edit di Kolom, Simpan, Batal & Hapus -->
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="btn btn-sm btn-warning text-dark fw-bold px-3 py-1.5 rounded-2 shadow-sm" id="btnEditKolomTerpilih" style="font-size: 0.8rem;" title="Edit barang terpilih langsung di baris/kolom tabel">
                    <i class="fa-solid fa-pen-to-square me-1"></i> Edit di Kolom (<span class="countSelectedNum">0</span>)
                </button>
                <button type="button" class="btn btn-sm btn-success fw-bold px-3 py-1.5 rounded-2 shadow-sm d-none" id="btnSimpanSemuaKolom" style="font-size: 0.8rem;" title="Simpan seluruh perubahan kolom yang diedit">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Kolom (<span id="countEditingNum">0</span>)
                </button>
                <button type="button" class="btn btn-sm btn-outline-warning text-warning py-1.5 px-2.5 rounded-2 d-none" id="btnBatalEditKolom" style="font-size: 0.8rem;" title="Batal mode edit kolom">
                    <i class="fa-solid fa-rotate-left me-1"></i> Batal Edit Kolom
                </button>
                <button type="button" class="btn btn-sm btn-outline-light px-3 py-1.5 rounded-2" id="btnBatalPilih" style="font-size: 0.8rem;">
                    <i class="fa-solid fa-xmark me-1"></i> Batal Pilih
                </button>
                <button type="button" class="btn btn-sm btn-danger fw-bold px-3.5 py-1.5 rounded-2 shadow-sm" id="btnHapusTerpilih" style="font-size: 0.8rem;">
                    <i class="fa-solid fa-trash-can me-1"></i> <span id="labelBtnHapus">Hapus Terpilih (<span class="countSelectedNum">0</span>)</span>
                </button>
            </div>
        </div>
    </div>

    <div class="card lv-card bg-white mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-borderless align-middle mb-0">
                    <thead class="lv-thead">
                        <tr>
                            <th class="ps-3 text-center" style="width: 58px;">
                                <div class="dropdown d-inline-block">
                                    <div class="d-flex align-items-center gap-1 justify-content-center">
                                        <input type="checkbox" class="form-check-input m-0" id="checkAllStok" title="Pilih Semua di Halaman Ini" style="cursor: pointer; transform: scale(1.15);">
                                        <button type="button" class="btn btn-link text-muted p-0 dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.75rem; text-decoration: none;" title="Pilihan Seleksi">
                                            <span class="visually-hidden">Pilihan Seleksi</span>
                                        </button>
                                        <ul class="dropdown-menu shadow-sm lv-dropdown" style="font-size: 0.8rem; z-index: 1050; min-width: 230px;">
                                            <li>
                                                <a class="dropdown-item lv-dropdown-item py-1.5" href="#" id="menuSelectCurrentPage">
                                                    <i class="fa-solid fa-file-lines text-primary me-2"></i> Pilih Halaman Ini (<span id="numCurrentPageItems"><?= min($limit, $total_barang); ?></span>)
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item lv-dropdown-item py-1.5 fw-bold text-danger" href="#" id="menuSelectAllGlobal">
                                                    <i class="fa-solid fa-database text-danger me-2"></i> Pilih Semua (<?= $total_barang; ?>) di Seluruh Halaman
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider my-1"></li>
                                            <li>
                                                <a class="dropdown-item lv-dropdown-item py-1.5 text-muted" href="#" id="menuDeselectAll">
                                                    <i class="fa-solid fa-xmark me-2"></i> Batal Pilih Semua
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </th>
                            <th style="width: 50px;">No</th>
                            <th>Kode Barang</th>
                            <th>Detail Perangkat / Alat</th>
                            <th>Kategori</th>
                            <th>Jumlah Stok</th>
                            <th>Harga Satuan</th>
                            <th class="text-end pe-4" style="width: 140px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="lv-tbody">
                        <?php
                        $no = $offset + 1;
                        if ($tampil && mysqli_num_rows($tampil) > 0):
                            while($data = mysqli_fetch_array($tampil)):
                        ?>
                        <tr id="row-stok-<?= $data['id']; ?>" class="item-stok-row"
                            data-id="<?= $data['id']; ?>"
                            data-kode="<?= htmlspecialchars($data['kode_barang']); ?>"
                            data-nama="<?= htmlspecialchars($data['nama_barang']); ?>"
                            data-spek="<?= htmlspecialchars($data['spesifikasi'] ?? ''); ?>"
                            data-kategori="<?= htmlspecialchars($data['kategori'] ?? ''); ?>"
                            data-stok="<?= (int)$data['jumlah_stok']; ?>"
                            data-satuan="<?= htmlspecialchars($data['satuan'] ?? 'pcs'); ?>"
                            data-harga="<?= (float)$data['harga_satuan']; ?>">
                            <td class="ps-3 text-center cell-check">
                                <input type="checkbox" class="form-check-input check-item-stok" value="<?= $data['id']; ?>" data-nama="<?= htmlspecialchars($data['nama_barang']); ?>" style="cursor: pointer; transform: scale(1.15);">
                            </td>
                            <td class="text-muted cell-no"><?= $no++; ?></td>
                            <td class="cell-kode"><span class="lv-badge" style="font-family: monospace;"><?= $data['kode_barang']; ?></span></td>
                            <td class="cell-nama">
                                <div class="fw-semibold text-item-nama" style="color: #111827;"><?= $data['nama_barang']; ?></div>
                                <div class="text-truncate text-muted text-item-spek" style="max-width: 250px; font-size: 0.75rem;" title="<?= htmlspecialchars($data['spesifikasi'] ?? ''); ?>">
                                    <?= !empty($data['spesifikasi']) ? htmlspecialchars($data['spesifikasi']) : '<i class="text-light">Tidak ada spesifikasi</i>'; ?>
                                </div>
                            </td>
                            <td class="cell-kategori"><span class="lv-badge bg-primary bg-opacity-10 text-primary border-primary"><?= $data['kategori'] ?? '-'; ?></span></td>
                            <td class="cell-stok">
                                <?php if($data['jumlah_stok'] < 5): ?>
                                    <span class="text-danger fw-bold d-flex align-items-center">
                                        <i class="fa-solid fa-circle-exclamation me-1"></i> 
                                        <?= $data['jumlah_stok']; ?> <span class="fw-normal ms-1 text-muted"><?= $data['satuan']; ?></span>
                                    </span>
                                <?php else: ?>
                                    <span class="text-success fw-bold d-flex align-items-center">
                                        <?= $data['jumlah_stok']; ?> <span class="fw-normal ms-1 text-muted"><?= $data['satuan']; ?></span>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="cell-harga" style="color: #6B7280;">Rp <?= number_format($data['harga_satuan'], 0, ',', '.'); ?></td>
                            <td class="cell-aksi text-end pe-4 text-nowrap">
                                <div class="btn-action-group justify-content-end">
                                    <button type="button" class="btn-action-pill btn-action-stock" data-bs-toggle="modal" data-bs-target="#modalRestokBarang<?= $data['id']; ?>" title="Manajemen & Restok">
                                        <i class="fa-solid fa-boxes-stacked"></i>
                                    </button>
                                    <button type="button" class="btn-action-pill btn-action-edit btn-trigger-inline-edit" data-id="<?= $data['id']; ?>" title="Edit Kolom Langsung di Baris Ini">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <a href="index.php?page=stok&hapus=<?= $data['id']; ?>" class="btn-action-pill btn-action-delete" onclick="return confirm('Yakin ingin menghapus barang <?= $data['nama_barang']; ?>?');" title="Hapus Barang">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>

                        <!-- Modal Edit Data Barang -->
                        <div class="modal fade" id="modalEditBarang<?= $data['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content lv-modal">
                                    <div class="lv-modal-header d-flex justify-content-between align-items-center">
                                        <h5 class="modal-title fw-bold m-0" style="color: #111827; font-size: 1.125rem;">Edit Detail Barang</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
                                    </div>
                                    <form method="POST" action="">
                                        <div class="modal-body p-4" style="background-color: #ffffff;">
                                            <input type="hidden" name="id_barang" value="<?= $data['id']; ?>">
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Kode Barang</label>
                                                    <input type="text" name="kode_barang" class="form-control lv-input" value="<?= $data['kode_barang']; ?>" required>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Kategori</label>
                                                    <select name="kategori" class="form-select lv-input" required>
                                                        <?php 
                                                        $q_kat = mysqli_query($conn, "SELECT * FROM kategori_barang ORDER BY nama_kategori ASC");
                                                        while($k = mysqli_fetch_array($q_kat)):
                                                            $selected = ($data['kategori'] == $k['nama_kategori']) ? 'selected' : '';
                                                            echo "<option value='{$k['nama_kategori']}' $selected>{$k['nama_kategori']}</option>";
                                                        endwhile;
                                                        ?>
                                                    </select>
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Nama Perangkat / Alat</label>
                                                <input type="text" name="nama_barang" class="form-control lv-input" value="<?= $data['nama_barang']; ?>" required>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Spesifikasi Detail</label>
                                                <textarea name="spesifikasi" class="form-control lv-input" rows="2" placeholder="Cth: Core i5, RAM 8GB, SSD 512GB..."><?= $data['spesifikasi'] ?? ''; ?></textarea>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Jumlah Stok (Qty)</label>
                                                    <input type="number" name="jumlah_stok" class="form-control lv-input" value="<?= $data['jumlah_stok']; ?>" required min="0">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Satuan</label>
                                                    <select name="satuan" class="form-select lv-input" required>
                                                        <?php 
                                                        $q_sat = mysqli_query($conn, "SELECT * FROM satuan_barang ORDER BY nama_satuan ASC");
                                                        while($s = mysqli_fetch_array($q_sat)):
                                                            $selected = ($data['satuan'] == $s['nama_satuan']) ? 'selected' : '';
                                                            echo "<option value='{$s['nama_satuan']}' $selected>{$s['nama_satuan']}</option>";
                                                        endwhile;
                                                        ?>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Harga Satuan (Rp)</label>
                                                <div class="input-group">
                                                    <span class="input-group-text" style="background: #F9FAFB; border: 1px solid #D1D5DB; color: #6B7280; font-size: 0.875rem;">Rp</span>
                                                    <input type="number" name="harga_satuan" class="form-control lv-input" style="border-top-left-radius: 0; border-bottom-left-radius: 0;" value="<?= $data['harga_satuan']; ?>" required min="0">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="lv-modal-footer d-flex justify-content-end gap-2">
                                            <button type="button" class="lv-btn-outline m-0" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="edit_barang" class="lv-btn-dark m-0">Update Barang</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Modal Restok -->
                        <div class="modal fade" id="modalRestokBarang<?= $data['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-sm modal-dialog-centered">
                                <div class="modal-content lv-modal">
                                    <div class="lv-modal-header d-flex justify-content-between align-items-center">
                                        <h6 class="modal-title fw-bold m-0" style="color: #111827;">Manajemen Stok</h6>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
                                    </div>
                                    <form method="POST" action="">
                                        <div class="modal-body p-4" style="background-color: #ffffff;">
                                            <input type="hidden" name="id_barang" value="<?= $data['id']; ?>">
                                            <div class="text-center mb-4">
                                                <p class="mb-2 fw-semibold" style="color: #111827; font-size: 0.875rem;"><?= $data['nama_barang']; ?></p>
                                                <span class="lv-badge border border-success text-success bg-success bg-opacity-10">Stok: <?= $data['jumlah_stok']; ?> <?= $data['satuan']; ?></span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-medium" style="color: #374151; font-size: 0.8rem;">Tipe Penyesuaian</label>
                                                <select name="tipe_penyesuaian" class="form-select lv-input py-1" required>
                                                    <option value="tambah">Tambah Stok (+)</option>
                                                    <option value="opname">Opname (Timpa Fisik)</option>
                                                </select>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label fw-medium" style="color: #374151; font-size: 0.8rem;">Jumlah / Qty</label>
                                                <input type="number" name="qty_input" class="form-control lv-input py-1" placeholder="Angka..." required min="0">
                                            </div>
                                        </div>
                                        <div class="lv-modal-footer p-3">
                                            <button type="submit" name="restok_barang" class="lv-btn-dark w-100 m-0 py-2">Konfirmasi</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php 
                            endwhile; 
                        else: 
                        ?>
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="py-3">
                                    <i class="fa-solid fa-box-open fs-1 text-muted opacity-50 mb-3 d-block"></i>
                                    <h6 class="fw-semibold text-dark mb-1">Tidak ada data barang ditemukan</h6>
                                    <p class="text-muted small mb-0">
                                        <?php if (!empty($cari_nama) || !empty($kategori_filter)): ?>
                                            Tidak ada barang yang cocok dengan kata kunci atau kategori yang dipilih.
                                        <?php else: ?>
                                            Belum ada barang di inventaris. Silakan tambahkan barang baru.
                                        <?php endif; ?>
                                    </p>
                                    <?php if (!empty($cari_nama) || !empty($kategori_filter)): ?>
                                        <a href="index.php?page=stok" class="btn btn-sm lv-btn-outline mt-3">
                                            <i class="fa-solid fa-rotate-right me-1"></i> Tampilkan Semua Barang
                                        </a>
                                    <?php endif; ?>
                                </div>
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

<div class="modal fade" id="modalTambahStok" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title fw-bold m-0" style="color: #111827; font-size: 1.125rem;">Tambah Perangkat / Alat</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4" style="background-color: #ffffff;">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Kode Barang</label>
                            <input type="text" name="kode_barang" class="form-control lv-input" placeholder="Isi Otomatis Jika Kosong">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Kategori</label>
                            <select name="kategori" class="form-select lv-input" required>
                                <option value="" selected disabled>-- Pilih Kategori --</option>
                                <?php 
                                $q_kat2 = mysqli_query($conn, "SELECT * FROM kategori_barang ORDER BY nama_kategori ASC");
                                while($k2 = mysqli_fetch_array($q_kat2)):
                                    echo "<option value='{$k2['nama_kategori']}'>{$k2['nama_kategori']}</option>";
                                endwhile;
                                ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Nama Perangkat / Alat</label>
                        <input type="text" name="nama_barang" class="form-control lv-input" placeholder="Contoh: Router Mikrotik RB750Gr3" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Spesifikasi Detail (Opsional)</label>
                        <textarea name="spesifikasi" class="form-control lv-input" rows="2" placeholder="Cth: Warna Hitam, Resolusi 1080p, dll..."></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Jumlah Awal (Qty)</label>
                            <input type="number" name="jumlah_stok" class="form-control lv-input" placeholder="0" required min="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Satuan</label>
                            <select name="satuan" class="form-select lv-input" required>
                                <option value="" selected disabled>-- Pilih Satuan --</option>
                                <?php 
                                $q_sat2 = mysqli_query($conn, "SELECT * FROM satuan_barang ORDER BY nama_satuan ASC");
                                while($s2 = mysqli_fetch_array($q_sat2)):
                                    echo "<option value='{$s2['nama_satuan']}'>{$s2['nama_satuan']}</option>";
                                endwhile;
                                ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-1">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Harga Satuan (Rp)</label>
                        <div class="input-group">
                            <span class="input-group-text" style="background: #F9FAFB; border: 1px solid #D1D5DB; color: #6B7280; font-size: 0.875rem;">Rp</span>
                            <input type="number" name="harga_satuan" class="form-control lv-input" style="border-top-left-radius: 0; border-bottom-left-radius: 0;" placeholder="Contoh: 850000" required min="0">
                        </div>
                    </div>
                </div>
                <div class="lv-modal-footer d-flex justify-content-end gap-2">
                    <button type="button" class="lv-btn-outline m-0" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="simpan" class="lv-btn-dark m-0">Simpan Inventaris</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalKelolaKategori" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center" style="background-color: #F9FAFB;">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-layer-group text-primary"></i>
                    <h6 class="modal-title fw-bold m-0 text-dark">Kelola Kategori Barang</h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4" style="background-color: #ffffff;">
                    <?php
                    $q_list_kat = @mysqli_query($conn, "SELECT * FROM kategori_barang ORDER BY nama_kategori ASC");
                    $total_kat_aktif = $q_list_kat ? mysqli_num_rows($q_list_kat) : 0;
                    ?>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label fw-semibold text-dark m-0" style="font-size: 0.82rem;">
                            Daftar Kategori Aktif:
                        </label>
                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-2 py-0.5 rounded-pill" style="font-size: 0.72rem;">
                            <?= $total_kat_aktif; ?> Kategori
                        </span>
                    </div>

                    <div class="mb-3" style="max-height: 220px; overflow-y: auto; border: 1px solid #E5E7EB; border-radius: 0.5rem; padding: 4px 12px; background-color: #FAFAFA;">
                        <?php
                        if(!$q_list_kat || $total_kat_aktif == 0){
                            echo "<div class='text-muted small text-center py-4'><i class='fa-solid fa-box-open fs-4 d-block mb-2 text-muted opacity-50'></i>Belum ada data kategori aktif.</div>";
                        } else {
                            while($kl = mysqli_fetch_array($q_list_kat)):
                        ?>
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom last-border-0 bg-transparent">
                            <span class="fw-medium text-dark" style="font-size: 0.85rem;">
                                <i class="fa-solid fa-tag text-muted me-2" style="font-size: 0.75rem;"></i><?= htmlspecialchars($kl['nama_kategori']); ?>
                            </span>
                            <a href="index.php?page=stok&hapus_kategori=<?= $kl['id']; ?>" class="text-secondary hover:text-danger p-1" onclick="return confirm('Hapus kategori <?= addslashes($kl['nama_kategori']); ?> dari sistem?');" title="Hapus Kategori" style="transition: color 0.15s;">
                                <i class="fa-solid fa-circle-xmark"></i>
                            </a>
                        </div>
                        <?php endwhile; } ?>
                    </div>

                    <div class="border-top pt-3">
                        <label class="form-label fw-semibold text-secondary" style="font-size: 0.8rem;">Tambah Kategori Baru</label>
                        <div class="d-flex gap-2">
                            <input type="text" name="nama_kategori_baru" class="form-control lv-input py-1.5" placeholder="Cth: Alat Tulis, Kebersihan..." required autocomplete="off" style="font-size: 0.85rem;">
                            <button type="submit" name="simpan_kategori" class="lv-btn-dark py-1.5 px-3 d-flex align-items-center" style="font-size: 0.85rem;">
                                <i class="fa-solid fa-plus me-1"></i> Tambah
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalKelolaSatuan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center" style="background-color: #F9FAFB;">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-cube text-primary"></i>
                    <h6 class="modal-title fw-bold m-0 text-dark">Kelola Satuan Barang</h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4" style="background-color: #ffffff;">
                    <?php
                    $q_list_sat = @mysqli_query($conn, "SELECT * FROM satuan_barang ORDER BY nama_satuan ASC");
                    $total_sat_aktif = $q_list_sat ? mysqli_num_rows($q_list_sat) : 0;
                    ?>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label fw-semibold text-dark m-0" style="font-size: 0.82rem;">
                            Daftar Satuan Aktif:
                        </label>
                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-2 py-0.5 rounded-pill" style="font-size: 0.72rem;">
                            <?= $total_sat_aktif; ?> Satuan
                        </span>
                    </div>

                    <div class="mb-3" style="max-height: 220px; overflow-y: auto; border: 1px solid #E5E7EB; border-radius: 0.5rem; padding: 4px 12px; background-color: #FAFAFA;">
                        <?php
                        if(!$q_list_sat || $total_sat_aktif == 0){
                            echo "<div class='text-muted small text-center py-4'><i class='fa-solid fa-cube fs-4 d-block mb-2 text-muted opacity-50'></i>Belum ada data satuan aktif.</div>";
                        } else {
                            while($sl = mysqli_fetch_array($q_list_sat)):
                        ?>
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom last-border-0 bg-transparent">
                            <span class="fw-medium text-dark" style="font-size: 0.85rem;">
                                <i class="fa-solid fa-tag text-muted me-2" style="font-size: 0.75rem;"></i><?= htmlspecialchars($sl['nama_satuan']); ?>
                            </span>
                            <a href="index.php?page=stok&hapus_satuan=<?= $sl['id']; ?>" class="text-secondary hover:text-danger p-1" onclick="return confirm('Hapus satuan <?= addslashes($sl['nama_satuan']); ?> dari sistem?');" title="Hapus Satuan" style="transition: color 0.15s;">
                                <i class="fa-solid fa-circle-xmark"></i>
                            </a>
                        </div>
                        <?php endwhile; } ?>
                    </div>

                    <div class="border-top pt-3">
                        <label class="form-label fw-semibold text-secondary" style="font-size: 0.8rem;">Tambah Satuan Baru</label>
                        <div class="d-flex gap-2">
                            <input type="text" name="nama_satuan_baru" class="form-control lv-input py-1.5" placeholder="Cth: Pcs, Box, Rim, Botol..." required autocomplete="off" style="font-size: 0.85rem;">
                            <button type="submit" name="simpan_satuan" class="lv-btn-dark py-1.5 px-3 d-flex align-items-center" style="font-size: 0.85rem;">
                                <i class="fa-solid fa-plus me-1"></i> Tambah
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL SINKRONISASI / IMPORT EXCEL & CSV                 -->
<!-- ======================================================== -->
<div class="modal fade" id="modalSinkronExcel" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="index.php?page=stok" id="formSinkronExcel" class="modal-content lv-modal">
            <!-- Hidden input penting: menjamin proses_sinkron_excel selalu terkirim ke backend -->
            <input type="hidden" name="proses_sinkron_excel" value="1">

            <div class="lv-modal-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="bg-success bg-opacity-10 text-success p-2 rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; min-width: 44px;">
                        <i class="fa-solid fa-file-excel fs-4 text-success"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold m-0 text-dark" style="font-size: 1.15rem;">
                            Import & Sinkronisasi Data Stok dari Excel
                        </h5>
                        <p class="text-muted small m-0 mt-0.5">
                            Salin-tempel baris data atau upload CSV dari Excel untuk menambah / memperbarui master stok secara massal.
                        </p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            
            <div class="modal-body p-3 p-md-4" style="background-color: #F8FAFC;">
                <!-- Callout Unduh Template Resmi -->
                <div class="alert alert-light border d-flex align-items-center justify-content-between p-2.5 mb-3 rounded-3 shadow-xs flex-wrap gap-2" style="background-color: #FFFFFF;">
                    <div class="d-flex align-items-center gap-2">
                        <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                            <i class="fa-solid fa-file-excel fs-6"></i>
                        </div>
                        <div style="font-size: 0.8rem;" class="text-dark">
                            <b>Template Excel Interaktif:</b> Sudah dilengkapi tombol Macro VBA untuk menambah 100, 200, 300 baris ke bawah otomatis.
                        </div>
                    </div>
                    <div class="d-flex gap-1.5 flex-shrink-0">
                        <a href="unduh_template_stok.php?type=xlsm" class="btn btn-sm btn-success fw-bold shadow-xs px-2.5 py-1" style="font-size: 0.75rem;">
                            <i class="fa-solid fa-download me-1"></i> Unduh .XLSM (Macro)
                        </a>
                        <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold shadow-xs px-2.5 py-1" data-bs-toggle="modal" data-bs-target="#modalUnduhTemplate" style="font-size: 0.75rem;">
                            Pilihan Lainnya...
                        </button>
                    </div>
                </div>

                <!-- Pilihan Tab: Copy-Paste vs Upload CSV -->
                <ul class="nav nav-pills mb-3 p-1 bg-white border rounded-3 shadow-xs" id="pills-tab-excel" role="tablist">
                    <li class="nav-item flex-fill" role="presentation">
                        <button class="nav-link active w-100 fw-semibold d-flex align-items-center justify-content-center gap-2 py-2" id="tab-paste-excel" data-bs-toggle="pill" data-bs-target="#content-paste-excel" type="button" role="tab">
                            <i class="fa-solid fa-paste text-success"></i> 1. Salin-Tempel (Copy-Paste dari Excel)
                        </button>
                    </li>
                    <li class="nav-item flex-fill" role="presentation">
                        <button class="nav-link w-100 fw-semibold d-flex align-items-center justify-content-center gap-2 py-2" id="tab-upload-excel" data-bs-toggle="pill" data-bs-target="#content-upload-excel" type="button" role="tab">
                            <i class="fa-solid fa-file-arrow-up text-primary"></i> 2. Upload File CSV / Excel
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="pills-tabContentExcel">
                    <!-- TAB 1: PASTE LANGSUNG -->
                    <div class="tab-pane fade show active" id="content-paste-excel" role="tabpanel">
                        <div class="card p-3 border rounded-3 bg-white mb-3 shadow-xs">
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                <label class="form-label fw-semibold text-dark small m-0">
                                    <i class="fa-solid fa-clipboard text-success me-1"></i> Area Tempel Data dari Excel:
                                </label>
                                <span class="badge bg-light text-secondary border" style="font-size: 0.72rem;">
                                    <i class="fa-regular fa-lightbulb text-warning me-1"></i> Tip: Blok kolom di Excel, lalu tekan <b>Ctrl + C</b> dan <b>Ctrl + V</b> di sini
                                </span>
                            </div>
                            <textarea id="rawExcelPaste" name="raw_paste_fallback" class="form-control font-monospace" rows="4" placeholder="Tempel (Ctrl+V) data tabel Excel Anda di sini...&#10;Contoh format template resmi:&#10;No	Kode Barang	Detail Perangkat / Alat	Kategori	Jumlah Stok	Harga Satuan&#10;1	DK404-171	AMPLOP PAPERLINE 80 GR-90 / 3723	ATK & Perlengkapan Tulis	0	25000&#10;2	070851	BULPEN JOYKO MASTER GEL 0.7	ATK & Perlengkapan Tulis	0	63400&#10;&#10;Sistem otomatis mendeteksi kolom Kode Barang, Detail Perangkat / Alat, Kategori, Jumlah Stok, dan Harga!" style="font-size: 0.8rem; line-height: 1.45;"></textarea>
                            <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap gap-2">
                                <span class="text-muted small" id="pasteInfoText" style="font-size: 0.75rem;">
                                    <i class="fa-solid fa-circle-info me-1 text-primary"></i> Menunggu data ditempelkan...
                                </span>
                                <button type="button" class="btn btn-sm btn-outline-secondary px-3" id="btnResetPaste" style="font-size: 0.75rem;">
                                    <i class="fa-solid fa-trash-can me-1"></i> Bersihkan
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: UPLOAD FILE EXCEL / CSV -->
                    <div class="tab-pane fade" id="content-upload-excel" role="tabpanel">
                        <div class="card p-4 border rounded-3 bg-white mb-3 shadow-xs text-center" id="dropZoneExcel">
                            <div class="d-flex flex-column align-items-center justify-content-center p-3 border border-2 border-dashed rounded-3" style="background-color: #F8FAFC; border-color: #CBD5E1 !important;">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-3 mb-2 d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                                    <i class="fa-solid fa-cloud-arrow-up fs-3 text-primary"></i>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">Pilih atau Tarik Berkas Excel / CSV ke Sini</h6>
                                <p class="text-muted small mb-3" style="font-size: 0.78rem;">
                                    Mendukung berkas langsung dari Excel: <b>.xlsx</b>, <b>.xlsm (Macro)</b>, <b>.xls</b>, atau <b>.csv</b>
                                </p>
                                <input type="file" id="fileCsvInput" accept=".xlsx, .xlsm, .xls, .csv, .txt" class="d-none">
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-primary btn-sm px-4 py-2 rounded-pill fw-semibold shadow-xs" onclick="document.getElementById('fileCsvInput').click()">
                                        <i class="fa-solid fa-folder-open me-1"></i> Pilih Berkas Excel / CSV
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm px-3 py-2 rounded-pill" id="btnClearUploadedFile" style="display: none;">
                                        <i class="fa-solid fa-trash-can me-1"></i> Ganti Berkas
                                    </button>
                                </div>
                                <div id="fileNameDisplay" class="mt-2.5 small" style="font-size: 0.8rem;">
                                    <span class="text-muted">Belum ada berkas dipilih</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PENGATURAN PEMETAAN KOLOM (AUTO-DETECT) -->
                <div class="card p-3 border rounded-3 bg-white mb-3 shadow-xs" id="boxPemetaanKolom" style="display: none;">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                        <h6 class="fw-bold text-dark m-0 small">
                            <i class="fa-solid fa-table-columns text-primary me-1"></i> Pemetaan Kolom Data Excel
                        </h6>
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" id="chkHasHeader" checked>
                            <label class="form-check-label small text-muted" for="chkHasHeader" style="font-size: 0.78rem;">Baris pertama adalah Judul/Header (Abaikan)</label>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label text-muted small mb-1" style="font-size: 0.78rem;">Kolom Kode Barang: <span class="text-danger">*</span></label>
                            <select id="selColKode" class="form-select form-select-sm"></select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-muted small mb-1" style="font-size: 0.78rem;">Kolom Nama Barang: <span class="text-danger">*</span></label>
                            <select id="selColNama" class="form-select form-select-sm"></select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-muted small mb-1" style="font-size: 0.78rem;">Kolom Harga Satuan: <span class="text-danger">*</span></label>
                            <select id="selColHarga" class="form-select form-select-sm"></select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-muted small mb-1" style="font-size: 0.78rem;">Kolom Kategori:</label>
                            <select id="selColKategori" class="form-select form-select-sm"></select>
                        </div>
                        <div class="col-md-4 mt-2">
                            <label class="form-label text-muted small mb-1" style="font-size: 0.78rem;">Kolom Satuan (Opsional):</label>
                            <select id="selColSatuan" class="form-select form-select-sm"></select>
                        </div>
                        <div class="col-md-4 mt-2">
                            <label class="form-label text-muted small mb-1" style="font-size: 0.78rem;">Kolom Stok / Qty (Opsional):</label>
                            <select id="selColStok" class="form-select form-select-sm"></select>
                        </div>
                        <div class="col-md-4 mt-2">
                            <label class="form-label text-muted small mb-1" style="font-size: 0.78rem;">Kolom Spesifikasi (Opsional):</label>
                            <select id="selColSpek" class="form-select form-select-sm"></select>
                        </div>
                    </div>
                </div>

                <!-- LIVE PREVIEW DATA SEBELUM DISINKRONKAN -->
                <div class="card p-3 border rounded-3 bg-white mb-3 shadow-xs" id="boxPreviewData" style="display: none;">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h6 class="fw-bold text-dark m-0 small">
                                <i class="fa-solid fa-list-check text-success me-1"></i> Preview Hasil Analisis Data
                            </h6>
                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-2 py-0.5 rounded-pill" id="badgeTotalDetected" style="font-size: 0.72rem;">0 Baris</span>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success px-2 py-0.5 rounded-pill" id="badgeBaruDetected" style="font-size: 0.72rem;">0 Barang Baru</span>
                            <span class="badge bg-info bg-opacity-10 text-info border border-info px-2 py-0.5 rounded-pill" id="badgeUpdateDetected" style="font-size: 0.72rem;">0 Barang Update</span>
                        </div>
                        <span class="text-muted small" style="font-size: 0.72rem;">
                            (Menampilkan maksimal 50 baris pertama untuk preview)
                        </span>
                    </div>

                    <div class="table-responsive border rounded-2" style="max-height: 220px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.8rem;">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th class="text-center" style="width: 40px;">No</th>
                                    <th style="width: 120px;">Kode Barang</th>
                                    <th>Nama Barang</th>
                                    <th style="width: 140px;">Kategori</th>
                                    <th class="text-center" style="width: 75px;">Satuan</th>
                                    <th class="text-center" style="width: 75px;">Stok</th>
                                    <th class="text-end" style="width: 110px;">Harga Satuan</th>
                                    <th class="text-center" style="width: 110px;">Status</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyPreviewExcel"></tbody>
                        </table>
                    </div>
                </div>

                <!-- PENGATURAN SINKRONISASI & DEFAULT VALUE -->
                <div class="card p-3 border rounded-3 bg-white shadow-xs" id="boxPengaturanSinkron">
                    <h6 class="fw-bold text-dark mb-2.5 small">
                        <i class="fa-solid fa-sliders text-secondary me-1"></i> Opsi & Aturan Sinkronisasi
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-muted small mb-1.5" style="font-size: 0.78rem;">Mode Tindakan Sinkronisasi:</label>
                            <div class="d-flex flex-column gap-1.5">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="mode_sinkron" id="modeUpsert" value="upsert" checked>
                                    <label class="form-check-label small text-dark fw-medium" for="modeUpsert">
                                        <b>Perbarui Harga & Tambah Barang Baru (Upsert)</b>
                                        <div class="text-muted" style="font-size: 0.72rem;">Jika kode ada: update harga & nama. Jika kode belum ada: buat barang baru.</div>
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="mode_sinkron" id="modeUpdateOnly" value="update_only">
                                    <label class="form-check-label small text-dark fw-medium" for="modeUpdateOnly">
                                        <b>Hanya Perbarui Harga Barang yang Sudah Ada</b>
                                        <div class="text-muted" style="font-size: 0.72rem;">Abaikan jika kode barang belum terdaftar di master inventaris.</div>
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="mode_sinkron" id="modeInsertOnly" value="insert_only">
                                    <label class="form-check-label small text-dark fw-medium" for="modeInsertOnly">
                                        <b>Hanya Tambahkan Barang Baru</b>
                                        <div class="text-muted" style="font-size: 0.72rem;">Abaikan jika kode barang sudah pernah ada (tidak mengubah harga lama).</div>
                                    </label>
                                </div>
                            </div>

                            <!-- Opsi Khusus Pembaruan Stok Barang Lama -->
                            <div class="form-check mt-3 pt-2 border-top">
                                <input class="form-check-input" type="checkbox" name="update_stok_lama" id="chkUpdateStokLama" value="1">
                                <label class="form-check-label small text-dark" for="chkUpdateStokLama">
                                    <b>Perbarui juga Sisa Stok Barang Lama</b>
                                    <div class="text-muted" style="font-size: 0.72rem;">Default <b>tidak dicentang</b> (stok fisik gudang barang lama aman tidak berubah). Centang jika ingin memperbarui stok barang lama sesuai data Excel / Stok Awal.</div>
                                </label>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="row g-2">
                                <div class="col-12">
                                    <label class="form-label text-muted small mb-1" style="font-size: 0.78rem;">Kategori Default (untuk Barang Baru):</label>
                                    <select name="kategori_default" class="form-select form-select-sm">
                                        <?php 
                                        $q_kat_opt = mysqli_query($conn, "SELECT nama_kategori FROM kategori_barang ORDER BY nama_kategori ASC");
                                        if ($q_kat_opt) {
                                            $first = true;
                                            while($ko = mysqli_fetch_array($q_kat_opt)):
                                                $sel_opt = $first ? 'selected' : '';
                                                echo "<option value='" . htmlspecialchars($ko['nama_kategori']) . "' $sel_opt>" . htmlspecialchars($ko['nama_kategori']) . "</option>";
                                                $first = false;
                                            endwhile;
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-muted small mb-1" style="font-size: 0.78rem;">Satuan Default:</label>
                                    <select name="satuan_default" class="form-select form-select-sm">
                                        <option value="pcs" selected>pcs</option>
                                        <option value="unit">unit</option>
                                        <option value="buah">buah</option>
                                        <option value="roll">roll</option>
                                        <option value="box">box</option>
                                        <option value="meter">meter</option>
                                        <option value="lembar">lembar</option>
                                        <option value="bks">bks</option>
                                        <option value="kg">kg</option>
                                        <option value="botol">botol</option>
                                        <option value="pak">pak</option>
                                        <option value="set">set</option>
                                        <?php 
                                        $q_sat_opt = mysqli_query($conn, "SELECT nama_satuan FROM satuan_barang ORDER BY nama_satuan ASC");
                                        if ($q_sat_opt) {
                                            while($so = mysqli_fetch_array($q_sat_opt)):
                                                if (!in_array($so['nama_satuan'], ['pcs', 'unit', 'buah', 'roll', 'box', 'meter', 'lembar', 'bks', 'kg', 'botol', 'pak', 'set'])) {
                                                    echo "<option value='{$so['nama_satuan']}'>{$so['nama_satuan']}</option>";
                                                }
                                            endwhile;
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-muted small mb-1" style="font-size: 0.78rem;">Stok Awal (untuk Barang Baru):</label>
                                    <input type="number" name="stok_default" class="form-control form-select-sm" value="0" min="0">
                                </div>
                            </div>
                            <small class="text-muted d-block mt-2" style="font-size: 0.72rem;">
                                <i class="fa-solid fa-shield-halved text-success me-1"></i> <b>Catatan Aman:</b> Sinkronisasi tidak akan mengurangi jumlah sisa stok fisik barang yang sudah ada di gudang kecuali opsi pembaruan stok dicentang.
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Hidden input untuk mengirim data JSON hasil parsing ke backend -->
                <input type="hidden" name="data_items_json" id="inputDataItemsJson">
            </div>

            <div class="lv-modal-footer d-flex justify-content-between align-items-center">
                <button type="button" class="lv-btn-outline m-0" data-bs-dismiss="modal">Batal</button>
                <button type="submit" id="btnSubmitSinkron" class="btn btn-success fw-bold px-4 py-2 rounded-3 shadow" disabled>
                    <i class="fa-solid fa-cloud-arrow-up me-1"></i> Mulai Sinkronisasi Sekarang
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL GENERATOR & UNDUH TEMPLATE EXCEL / CSV            -->
<!-- ======================================================== -->
<div class="modal fade" id="modalUnduhTemplate" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="bg-success bg-opacity-10 text-success p-2 rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; min-width: 44px;">
                        <i class="fa-solid fa-file-excel fs-4 text-success"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold m-0 text-dark" style="font-size: 1.15rem;">
                            Generator & Unduh Template Excel / CSV
                        </h5>
                        <p class="text-muted small m-0 mt-0.5">
                            Atur dan tambahkan baris tabel secara vertikal ke bawah (100, 200, 300 baris) lengkap dengan nomor urut otomatis.
                        </p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            
            <div class="modal-body p-3 p-md-4" style="background-color: #F8FAFC;">
                <!-- KARTU KHUSUS: TEMPLATE EXCEL DENGAN TOMBOL MACRO VBA BAWAAN -->
                <div class="card p-3 border border-success border-opacity-25 rounded-3 mb-3 shadow-xs" style="background: linear-gradient(135deg, #F0FDF4 0%, #FFFFFF 100%);">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-success text-white rounded-3 p-2.5 d-flex align-items-center justify-content-center shadow-xs" style="width: 48px; height: 48px;">
                                <i class="fa-solid fa-file-excel fs-3"></i>
                            </div>
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <h6 class="fw-bold text-dark m-0">Template Excel dengan Tombol Macro VBA (.xlsm)</h6>
                                    <span class="badge bg-success text-white" style="font-size: 0.7rem;">Rekomendasi Utama</span>
                                </div>
                                <p class="text-muted small m-0 mt-1" style="font-size: 0.8rem;">
                                    Di dalam file Excel ini sudah terpasang tombol interaktif: <b>[+100 Baris]</b>, <b>[+200 Baris]</b>, <b>[+300 Baris]</b>, dan <b>[Hapus Baris Kosong]</b>. Saat dibuka di Microsoft Excel, cukup klik tombolnya dan baris langsung bertambah ke bawah otomatis beserta nomor urutnya!
                                </p>
                            </div>
                        </div>
                        <a href="unduh_template_stok.php?type=xlsm" class="btn btn-success fw-bold px-3 py-2 rounded-3 shadow-xs d-flex align-items-center text-nowrap">
                            <i class="fa-solid fa-download me-2"></i> Unduh File .XLSM (Macro)
                        </a>
                    </div>
                </div>

                <!-- Toolbar Pengaturan Jumlah Baris Vertikal Web Generator -->
                <div class="card p-3 border rounded-3 bg-white mb-3 shadow-xs">
                    <div class="d-flex justify-content-between align-items-center mb-2.5 flex-wrap gap-2">
                        <label class="form-label fw-bold text-dark small m-0">
                            <i class="fa-solid fa-table-list text-primary me-1"></i> Tambah Baris Tabel Secara Vertikal ke Bawah:
                        </label>
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" id="chkTplSample" checked>
                            <label class="form-check-label small text-muted" for="chkTplSample" style="font-size: 0.78rem;">Sertakan 3 contoh data di baris teratas</label>
                        </div>
                    </div>
                    
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
                        <span class="text-muted small fw-medium me-1" style="font-size: 0.78rem;">Pilihan Cepat:</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-preset-baris" data-rows="50">50 Baris</button>
                        <button type="button" class="btn btn-sm btn-primary fw-semibold btn-preset-baris active" data-rows="100">100 Baris</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-preset-baris" data-rows="200">200 Baris</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-preset-baris" data-rows="300">300 Baris</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-preset-baris" data-rows="500">500 Baris</button>
                        
                        <div class="vr mx-1 d-none d-sm-block"></div>
                        
                        <!-- Tombol Tambah Baris Vertikal ke Bawah -->
                        <button type="button" id="btnTambah1BarisTpl" class="btn btn-sm btn-light border fw-semibold text-primary shadow-xs" title="Tambah 1 baris ke bawah">
                            <i class="fa-solid fa-plus me-1"></i> +1 Baris
                        </button>
                        <button type="button" id="btnTambah100BarisTpl" class="btn btn-sm btn-light border fw-semibold text-success shadow-xs" title="Tambah 100 baris ke bawah">
                            <i class="fa-solid fa-angles-down me-1"></i> +100 Baris
                        </button>
                        <button type="button" id="btnTambah200BarisTpl" class="btn btn-sm btn-light border fw-semibold text-success shadow-xs" title="Tambah 200 baris ke bawah">
                            <i class="fa-solid fa-angles-down me-1"></i> +200 Baris
                        </button>
                        <button type="button" id="btnTambah300BarisTpl" class="btn btn-sm btn-light border fw-semibold text-success shadow-xs" title="Tambah 300 baris ke bawah">
                            <i class="fa-solid fa-angles-down me-1"></i> +300 Baris
                        </button>
                    </div>

                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2 border-top mt-1">
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-muted small" style="font-size: 0.78rem;">Atau ketik jumlah baris manual:</span>
                            <div class="input-group input-group-sm" style="width: 150px;">
                                <input type="number" id="inputCustomBaris" class="form-control" value="100" min="1" max="1000">
                                <button class="btn btn-outline-secondary" type="button" id="btnTerapkanCustom">Terapkan</button>
                            </div>
                        </div>
                        <div class="text-muted small" style="font-size: 0.78rem;">
                            <i class="fa-solid fa-circle-check text-success me-1"></i>
                            Total: <b id="tplTotalCount" class="text-dark">100</b> baris vertikal lengkap dengan kolom nomor (No: 1 s/d <span id="tplMaxNo">100</span>)
                        </div>
                    </div>
                </div>

                <!-- Live Preview Tabel Vertikal -->
                <div class="card p-3 border rounded-3 bg-white shadow-xs">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <h6 class="fw-bold text-dark m-0 small">
                                <i class="fa-solid fa-table text-success me-1"></i> Pratinjau Tabel Vertikal Lengkap Ber-Nomor
                            </h6>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success px-2 py-0.5 rounded-pill" id="badgeTplRows" style="font-size: 0.72rem;">100 Baris</span>
                        </div>
                        <span class="text-muted small" style="font-size: 0.72rem;">
                            Kolom: <b>No</b> &bull; <b>Kode Barang</b> &bull; <b>Detail Perangkat / Alat</b> &bull; <b>Kategori</b> &bull; <b>Jumlah Stok</b> &bull; <b>Harga Satuan</b>
                        </span>
                    </div>

                    <div class="table-responsive border rounded-2" style="max-height: 290px; overflow-y: auto;" id="containerTplTable">
                        <table class="table table-sm table-bordered table-hover align-middle mb-0" id="tablePreviewTpl" style="font-size: 0.8rem;">
                            <thead class="table-light sticky-top">
                                <tr style="background-color: #F1F5F9;">
                                    <th class="text-center" style="width: 55px;">No</th>
                                    <th style="width: 140px;">Kode Barang</th>
                                    <th>Detail Perangkat / Alat</th>
                                    <th style="width: 170px;">Kategori</th>
                                    <th class="text-center" style="width: 110px;">Jumlah Stok</th>
                                    <th class="text-end" style="width: 150px;">Harga Satuan</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyPreviewTpl">
                                <!-- Baris-baris vertikal diisi oleh JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="lv-modal-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnSalinTplClipboard">
                    <i class="fa-solid fa-copy me-1"></i> Salin Tabel ke Clipboard
                </button>
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Tutup</button>
                    <a id="btnDownloadTplCsv" href="unduh_template_stok.php?type=csv&rows=100&sample=1" class="btn btn-outline-primary btn-sm fw-semibold">
                        <i class="fa-solid fa-file-csv me-1"></i> Unduh CSV
                    </a>
                    <a id="btnDownloadTplExcel" href="unduh_template_stok.php?type=excel&rows=100&sample=1" class="btn btn-outline-success btn-sm fw-semibold">
                        <i class="fa-solid fa-file-lines me-1"></i> Unduh .XLS Standar
                    </a>
                    <a href="unduh_template_stok.php?type=xlsm" class="btn btn-success btn-sm fw-bold px-3 shadow-xs">
                        <i class="fa-solid fa-file-excel me-1"></i> Unduh .XLSM (Macro VBA)
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Load Library jQuery & SheetJS untuk membaca file Excel (.xlsx, .xlsm, .xls) dan CSV secara offline -->
<script src="assets/js/jquery.min.js"></script>
<script>window.jQuery || document.write('<script src="https://code.jquery.com/jquery-3.7.1.min.js"><\/script>')</script>

<script src="assets/js/xlsx.full.min.js"></script>
<script>window.XLSX || document.write('<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"><\/script>')</script>

<script>
const existingStokCodes = <?= json_encode($all_existing_codes); ?>;
let activeParsedRows = [];
let detectedHeaderIdx = -1;

$(document).ready(function() {
    // ========================================================
    // 0. LOGIKA PILIH SEMUA (SELECT ALL GLOBAL & HALAMAN) & HAPUS
    // ========================================================
    const totalDataGlobal = <?= (int)$total_barang; ?>;
    let isAllDatabaseSelected = false;

    function updateBulkActionState() {
        let allCheckboxes = $('.check-item-stok');
        let totalPageItems = allCheckboxes.length;
        let checkedBoxes = $('.check-item-stok:checked');
        let totalChecked = checkedBoxes.length;

        if (isAllDatabaseSelected) {
            // Mode SELURUH DATABASE
            $('#inputPilihSemuaDb').val('1');
            $('#badgeAllDbIndicator').removeClass('d-none');
            $('#countSelectedDisplay').text(totalDataGlobal);
            $('#textSelectedLabel').text('barang di seluruh halaman dipilih!');
            $('#boxPromptSelectAllGlobal').addClass('d-none');
            $('#boxPromptResetToPage').removeClass('d-none');
            $('#iconSelectedState').removeClass('bg-primary').addClass('bg-danger');
            $('#iconCheckVisual').removeClass('fa-check text-white').addClass('fa-check-double text-warning');
            $('#labelBtnHapus').html(`Hapus Seluruh Barang (${totalDataGlobal})`);

            // Pastikan semua checkbox halaman ini tercentang dan diberi warna highlight
            allCheckboxes.prop('checked', true);
            allCheckboxes.each(function() {
                $(this).closest('tr').addClass('table-active bg-primary bg-opacity-10');
            });

            let checkAllEl = document.getElementById('checkAllStok');
            if (checkAllEl) {
                checkAllEl.checked = true;
                checkAllEl.indeterminate = false;
            }

            $('#bulkActionBar').slideDown(150);
            return;
        }

        // Mode HALAMAN INI
        $('#inputPilihSemuaDb').val('0');
        $('#badgeAllDbIndicator').addClass('d-none');
        $('#countSelectedDisplay').text(totalChecked);
        $('.countSelectedNum').text(totalChecked);
        $('#textSelectedLabel').text('barang di halaman ini dipilih.');
        $('#boxPromptResetToPage').addClass('d-none');
        $('#iconSelectedState').removeClass('bg-danger').addClass('bg-primary');
        $('#iconCheckVisual').removeClass('fa-check-double text-warning').addClass('fa-check text-white');
        $('#labelBtnHapus').html(`Hapus Terpilih (<span class="countSelectedNum">${totalChecked}</span>)`);

        // Highlight baris
        allCheckboxes.each(function() {
            let row = $(this).closest('tr');
            if ($(this).is(':checked')) {
                row.addClass('table-active bg-primary bg-opacity-10');
            } else {
                row.removeClass('table-active bg-primary bg-opacity-10');
            }
        });

        // Sinkronkan status Check All di Header
        let checkAllEl = document.getElementById('checkAllStok');
        if (checkAllEl) {
            if (totalPageItems > 0 && totalPageItems === totalChecked) {
                checkAllEl.checked = true;
                checkAllEl.indeterminate = false;
            } else if (totalChecked > 0 && totalChecked < totalPageItems) {
                checkAllEl.checked = false;
                checkAllEl.indeterminate = true;
            } else {
                checkAllEl.checked = false;
                checkAllEl.indeterminate = false;
            }
        }

        // Jika semua barang di halaman ini terpilih DAN total barang di db > barang di halaman ini:
        if (totalChecked === totalPageItems && totalDataGlobal > totalPageItems) {
            $('#boxPromptSelectAllGlobal').removeClass('d-none');
        } else {
            $('#boxPromptSelectAllGlobal').addClass('d-none');
        }

        if (totalChecked > 0) {
            $('#bulkActionBar').slideDown(150);
        } else {
            $('#bulkActionBar').slideUp(150);
        }
    }

    // Centang / Batal Check All Header
    $('#checkAllStok').on('change', function() {
        isAllDatabaseSelected = false;
        let isChecked = $(this).is(':checked');
        $('.check-item-stok').prop('checked', isChecked);
        updateBulkActionState();
    });

    // Pilihan Menu Dropdown: Pilih Halaman Ini
    $('#menuSelectCurrentPage').on('click', function(e) {
        e.preventDefault();
        isAllDatabaseSelected = false;
        $('.check-item-stok').prop('checked', true);
        updateBulkActionState();
    });

    // Pilihan Menu & Tombol: Pilih Semua di Seluruh Halaman / Database
    $(document).on('click', '#menuSelectAllGlobal, #btnPilihSemuaGlobal', function(e) {
        e.preventDefault();
        isAllDatabaseSelected = true;
        updateBulkActionState();
    });

    // Tombol: Kembali Pilih Halaman Ini Saja
    $(document).on('click', '#btnKembaliHalamanIni', function(e) {
        e.preventDefault();
        isAllDatabaseSelected = false;
        updateBulkActionState();
    });

    // Centang Satuan
    $(document).on('change', '.check-item-stok', function() {
        if (isAllDatabaseSelected) {
            isAllDatabaseSelected = false;
        }
        updateBulkActionState();
    });

    // Batal Pilih
    $('#btnBatalPilih, #menuDeselectAll').on('click', function(e) {
        e.preventDefault();
        isAllDatabaseSelected = false;
        $('.check-item-stok').prop('checked', false);
        let checkAllEl = document.getElementById('checkAllStok');
        if (checkAllEl) {
            checkAllEl.checked = false;
            checkAllEl.indeterminate = false;
        }
        updateBulkActionState();
    });

    // Eksekusi Hapus Terpilih / Hapus Semua
    $('#btnHapusTerpilih').on('click', function() {
        if (isAllDatabaseSelected) {
            // Konfirmasi HAPUS SELURUH DATABASE
            let filterDesc = '<?= (!empty($cari_nama) || !empty($kategori_filter)) ? "(sesuai filter pencarian aktif)" : "(seluruh stok barang)"; ?>';
            let pesanHtml = `
                <div class="alert alert-danger text-start p-3 mb-2 rounded-3">
                    <div class="d-flex align-items-center mb-1">
                        <i class="fa-solid fa-triangle-exclamation fs-5 me-2 text-danger"></i>
                        <b class="text-danger">PERINGATAN HAPUS SELURUH DATA!</b>
                    </div>
                    <div class="small text-dark mt-1">
                        Anda akan menghapus <b>SEMUA ${totalDataGlobal} BARANG</b> di inventaris ${filterDesc}.<br>
                        Semua data yang dihapus <b>TIDAK DAPAT DIKEMBALIKAN</b>!
                    </div>
                </div>
                <p class="small text-muted mb-0">Apakah Anda benar-benar yakin ingin menghapus seluruh data barang ini?</p>
            `;

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: `Hapus SEMUA ${totalDataGlobal} Barang?`,
                    html: pesanHtml,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#DC2626',
                    cancelButtonColor: '#4B5563',
                    confirmButtonText: `<i class="fa-solid fa-trash-can me-1"></i> Ya, Hapus Seluruh ${totalDataGlobal} Barang!`,
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    focusCancel: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        $('#btnHapusTerpilih').prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Menghapus Seluruh Barang...');
                        $('#inputPilihSemuaDb').val('1');
                        $('#formBulkDelete').submit();
                    }
                });
            } else {
                if (confirm(`PERINGATAN: Anda yakin ingin menghapus SEMUA ${totalDataGlobal} barang di inventaris?`)) {
                    $('#inputPilihSemuaDb').val('1');
                    $('#formBulkDelete').submit();
                }
            }
            return;
        }

        // Mode Checkbox Satuan / Halaman Ini
        let checkedBoxes = $('.check-item-stok:checked');
        let total = checkedBoxes.length;
        if (total === 0) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Pilih Barang Dulu',
                    text: 'Silakan centang minimal 1 barang yang ingin dihapus.'
                });
            } else {
                alert('Silakan centang minimal 1 barang yang ingin dihapus.');
            }
            return;
        }

        let pesanHtml = `Apakah Anda yakin ingin menghapus <b>${total} barang</b> yang dipilih?<br><small class="text-danger mt-1 d-block"><i class="fa-solid fa-triangle-exclamation me-1"></i> Data yang dihapus tidak dapat dipulihkan kembali!</small>`;

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: `Hapus ${total} Barang Terpilih?`,
                html: pesanHtml,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#DC2626',
                cancelButtonColor: '#6B7280',
                confirmButtonText: '<i class="fa-solid fa-trash-can me-1"></i> Ya, Hapus Sekarang',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                focusCancel: true
            }).then((result) => {
                if (result.isConfirmed) {
                    executeBulkDelete(checkedBoxes);
                }
            });
        } else {
            if (confirm(`Apakah Anda yakin ingin menghapus ${total} barang yang dipilih?`)) {
                executeBulkDelete(checkedBoxes);
            }
        }
    });

    function executeBulkDelete(checkedBoxes) {
        let container = $('#containerSelectedIds');
        container.empty();
        checkedBoxes.each(function() {
            container.append(`<input type="hidden" name="selected_ids[]" value="${$(this).val()}">`);
        });
        $('#inputPilihSemuaDb').val('0');
        $('#btnHapusTerpilih').prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Menghapus...');
        $('#formBulkDelete').submit();
    }

    // ========================================================
    // 0B. LOGIKA EDIT KOLOM LANGSUNG DI TABEL (MULAI DARI KODE SAMPAI HARGA)
    // ========================================================
    const MASTER_KATEGORI = <?= json_encode($daftar_kategori_master ?? []); ?>;
    const MASTER_SATUAN   = <?= json_encode($daftar_satuan_master ?? []); ?>;

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function updateInlineEditingBarState() {
        let editingRows = $('.item-stok-row.is-inline-editing');
        let countEditing = editingRows.length;
        $('#countEditingNum').text(countEditing);

        if (countEditing > 0) {
            $('#btnSimpanSemuaKolom').removeClass('d-none');
            $('#btnBatalEditKolom').removeClass('d-none');
            $('#btnEditKolomTerpilih').addClass('d-none');
            $('#bulkActionBar').slideDown(150);
        } else {
            $('#btnSimpanSemuaKolom').addClass('d-none');
            $('#btnBatalEditKolom').addClass('d-none');
            $('#btnEditKolomTerpilih').removeClass('d-none');
            updateBulkActionState();
        }
    }

    function enterInlineEditRow(row) {
        row = $(row);
        if (row.hasClass('is-inline-editing')) return;

        const id       = row.data('id');
        const kode     = String(row.data('kode') || '');
        const nama     = String(row.data('nama') || '');
        const spek     = String(row.data('spek') || '');
        const kategori = String(row.data('kategori') || '');
        const stok     = row.data('stok') !== undefined ? row.data('stok') : 0;
        const satuan   = String(row.data('satuan') || 'pcs');
        const harga    = row.data('harga') !== undefined ? row.data('harga') : 0;

        // Simpan HTML asli untuk pembatalan
        row.data('orig-cells', row.html());
        row.addClass('is-inline-editing');

        // Buat Opsi Kategori
        let katOptions = '';
        let foundKat = false;
        MASTER_KATEGORI.forEach(function(k) {
            let isSel = (k.toLowerCase() === kategori.toLowerCase());
            if (isSel) foundKat = true;
            katOptions += `<option value="${escapeHtml(k)}" ${isSel ? 'selected' : ''}>${escapeHtml(k)}</option>`;
        });
        if (!foundKat && kategori) {
            katOptions = `<option value="${escapeHtml(kategori)}" selected>${escapeHtml(kategori)}</option>` + katOptions;
        }

        // Buat Opsi Satuan
        let satOptions = '';
        let foundSat = false;
        MASTER_SATUAN.forEach(function(s) {
            let isSel = (s.toLowerCase() === satuan.toLowerCase());
            if (isSel) foundSat = true;
            satOptions += `<option value="${escapeHtml(s)}" ${isSel ? 'selected' : ''}>${escapeHtml(s)}</option>`;
        });
        if (!foundSat && satuan) {
            satOptions = `<option value="${escapeHtml(satuan)}" selected>${escapeHtml(satuan)}</option>` + satOptions;
        }

        // Ganti kolom-kolom tabel dengan input langsung
        row.find('.cell-kode').html(`
            <input type="text" class="form-control form-control-sm inline-field-kode" value="${escapeHtml(kode)}" style="font-family: monospace; font-weight: 700; font-size: 0.8rem; min-width: 105px;" placeholder="Kode..." required title="Kode Barang">
        `);

        row.find('.cell-nama').html(`
            <input type="text" class="form-control form-control-sm fw-bold inline-field-nama mb-1" value="${escapeHtml(nama)}" style="font-size: 0.85rem; min-width: 200px;" placeholder="Nama Perangkat / Alat" required title="Nama Barang / Detail Perangkat">
            <input type="text" class="form-control form-control-sm text-muted inline-field-spek" value="${escapeHtml(spek)}" style="font-size: 0.75rem; min-width: 200px;" placeholder="Spesifikasi detail (opsional)..." title="Spesifikasi Detail">
        `);

        row.find('.cell-kategori').html(`
            <select class="form-select form-select-sm inline-field-kategori" style="font-size: 0.8rem; min-width: 135px;" title="Kategori Barang">
                ${katOptions}
            </select>
        `);

        row.find('.cell-stok').html(`
            <div class="d-flex align-items-center gap-1" style="min-width: 130px;">
                <input type="number" class="form-control form-control-sm text-center fw-bold inline-field-stok" value="${stok}" min="0" style="width: 60px; font-size: 0.85rem;" title="Jumlah Stok">
                <select class="form-select form-select-sm inline-field-satuan" style="width: 75px; font-size: 0.75rem; padding-left: 4px; padding-right: 18px;" title="Satuan Barang">
                    ${satOptions}
                </select>
            </div>
        `);

        row.find('.cell-harga').html(`
            <div class="input-group input-group-sm" style="min-width: 130px;">
                <span class="input-group-text py-0 px-1 text-muted" style="font-size: 0.75rem;">Rp</span>
                <input type="number" class="form-control form-control-sm fw-semibold inline-field-harga" value="${harga}" min="0" step="any" style="font-size: 0.85rem;" title="Harga Satuan">
            </div>
        `);

        row.find('.cell-aksi').html(`
            <div class="d-flex align-items-center justify-content-end gap-1 text-nowrap">
                <button type="button" class="btn btn-sm btn-success py-1 px-2.5 rounded-2 shadow-xs btn-save-inline-row" data-id="${id}" title="Simpan Perubahan Kolom Baris Ini">
                    <i class="fa-solid fa-check me-1"></i> Simpan
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 rounded-2 btn-cancel-inline-row" data-id="${id}" title="Batal Edit Baris Ini">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        `);

        row.find('.check-item-stok').prop('checked', true);
    }

    function exitInlineEditRow(row, isCancel, updatedData) {
        row = $(row);
        if (!row.hasClass('is-inline-editing')) return;

        if (isCancel) {
            let orig = row.data('orig-cells');
            if (orig) {
                row.html(orig);
            }
            row.removeClass('is-inline-editing');
        } else if (updatedData) {
            row.data('kode', updatedData.kode_barang);
            row.data('nama', updatedData.nama_barang);
            row.data('spek', updatedData.spesifikasi || '');
            row.data('kategori', updatedData.kategori);
            row.data('stok', updatedData.jumlah_stok);
            row.data('satuan', updatedData.satuan);
            row.data('harga', updatedData.harga_satuan);

            const id = updatedData.id;

            row.find('.cell-kode').html(`<span class="lv-badge" style="font-family: monospace;">${escapeHtml(updatedData.kode_barang)}</span>`);
            
            let spekHtml = updatedData.spesifikasi ? escapeHtml(updatedData.spesifikasi) : '<i class="text-light">Tidak ada spesifikasi</i>';
            row.find('.cell-nama').html(`
                <div class="fw-semibold text-item-nama" style="color: #111827;">${escapeHtml(updatedData.nama_barang)}</div>
                <div class="text-truncate text-muted text-item-spek" style="max-width: 250px; font-size: 0.75rem;" title="${escapeHtml(updatedData.spesifikasi || '')}">
                    ${spekHtml}
                </div>
            `);

            row.find('.cell-kategori').html(`<span class="lv-badge bg-primary bg-opacity-10 text-primary border-primary">${escapeHtml(updatedData.kategori || '-')}</span>`);

            let stokHtml = '';
            if (parseInt(updatedData.jumlah_stok) < 5) {
                stokHtml = `<span class="text-danger fw-bold d-flex align-items-center"><i class="fa-solid fa-circle-exclamation me-1"></i> ${updatedData.jumlah_stok} <span class="fw-normal ms-1 text-muted">${escapeHtml(updatedData.satuan)}</span></span>`;
            } else {
                stokHtml = `<span class="text-success fw-bold d-flex align-items-center">${updatedData.jumlah_stok} <span class="fw-normal ms-1 text-muted">${escapeHtml(updatedData.satuan)}</span></span>`;
            }
            row.find('.cell-stok').html(stokHtml);

            row.find('.cell-harga').html(updatedData.harga_formatted || ('Rp ' + Number(updatedData.harga_satuan).toLocaleString('id-ID')));

            row.find('.cell-aksi').html(`
                <div class="btn-action-group justify-content-end">
                    <button type="button" class="btn-action-pill btn-action-stock" data-bs-toggle="modal" data-bs-target="#modalRestokBarang${id}" title="Manajemen & Restok">
                        <i class="fa-solid fa-boxes-stacked"></i>
                    </button>
                    <button type="button" class="btn-action-pill btn-action-edit btn-trigger-inline-edit" data-id="${id}" title="Edit Kolom Langsung di Baris Ini">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </button>
                    <a href="index.php?page=stok&hapus=${id}" class="btn-action-pill btn-action-delete" onclick="return confirm('Yakin ingin menghapus barang ${escapeHtml(updatedData.nama_barang)}?');" title="Hapus Barang">
                        <i class="fa-solid fa-trash-can"></i>
                    </a>
                </div>
            `);

            row.removeClass('is-inline-editing');

            row.addClass('table-success');
            setTimeout(function() { row.removeClass('table-success'); }, 1500);
        }

        updateInlineEditingBarState();
    }

    function saveInlineRow(id) {
        const row = $(`#row-stok-${id}`);
        if (!row.length) return;

        const kode     = row.find('.inline-field-kode').val().trim();
        const nama     = row.find('.inline-field-nama').val().trim();
        const spek     = row.find('.inline-field-spek').val().trim();
        const kategori = row.find('.inline-field-kategori').val();
        const stok     = row.find('.inline-field-stok').val();
        const satuan   = row.find('.inline-field-satuan').val();
        const harga    = row.find('.inline-field-harga').val();

        if (!kode) {
            if (typeof Swal !== 'undefined') Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Kode barang tidak boleh kosong!' });
            else alert('Kode barang tidak boleh kosong!');
            row.find('.inline-field-kode').focus();
            return;
        }
        if (!nama) {
            if (typeof Swal !== 'undefined') Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Nama barang / detail perangkat tidak boleh kosong!' });
            else alert('Nama barang / detail perangkat tidak boleh kosong!');
            row.find('.inline-field-nama').focus();
            return;
        }

        const btnSave = row.find('.btn-save-inline-row');
        const origBtnHtml = btnSave.html();
        btnSave.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i>');

        $.ajax({
            url: 'config/stok_ajax.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'save_inline_single',
                id: id,
                kode_barang: kode,
                nama_barang: nama,
                spesifikasi: spek,
                kategori: kategori,
                jumlah_stok: stok,
                satuan: satuan,
                harga_satuan: harga
            },
            success: function(res) {
                btnSave.prop('disabled', false).html(origBtnHtml);
                if (res.status === 'success') {
                    exitInlineEditRow(row, false, res.data);
                    if (typeof Swal !== 'undefined') {
                        const Toast = Swal.mixin({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true
                        });
                        Toast.fire({
                            icon: 'success',
                            title: res.message || 'Perubahan kolom berhasil disimpan!'
                        });
                    }
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'error', title: 'Gagal Menyimpan', text: res.message || 'Terjadi kesalahan sistem.' });
                    } else {
                        alert(res.message || 'Gagal menyimpan.');
                    }
                }
            },
            error: function(xhr, status, err) {
                btnSave.prop('disabled', false).html(origBtnHtml);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Error Koneksi', text: 'Gagal menghubungi server: ' + err });
                } else {
                    alert('Gagal menghubungi server: ' + err);
                }
            }
        });
    }

    function saveAllInlineRows() {
        const editingRows = $('.item-stok-row.is-inline-editing');
        if (!editingRows.length) return;

        let items = [];
        let isValid = true;

        editingRows.each(function() {
            const row  = $(this);
            const id   = row.data('id');
            const kode = row.find('.inline-field-kode').val().trim();
            const nama = row.find('.inline-field-nama').val().trim();
            const spek = row.find('.inline-field-spek').val().trim();
            const kat  = row.find('.inline-field-kategori').val();
            const stok = row.find('.inline-field-stok').val();
            const sat  = row.find('.inline-field-satuan').val();
            const hrg  = row.find('.inline-field-harga').val();

            if (!kode || !nama) {
                isValid = false;
                row.find(!kode ? '.inline-field-kode' : '.inline-field-nama').focus();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'warning', title: 'Data Belum Lengkap', text: 'Harap pastikan semua Kode dan Nama barang yang diedit sudah terisi!' });
                } else {
                    alert('Harap pastikan semua Kode dan Nama barang yang diedit sudah terisi!');
                }
                return false;
            }

            items.push({
                id: id,
                kode_barang: kode,
                nama_barang: nama,
                spesifikasi: spek,
                kategori: kat,
                jumlah_stok: stok,
                satuan: sat,
                harga_satuan: hrg
            });
        });

        if (!isValid) return;

        const btnSimpanSemua = $('#btnSimpanSemuaKolom');
        btnSimpanSemua.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Menyimpan...');

        $.ajax({
            url: 'config/stok_ajax.php',
            type: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify({
                action: 'save_inline_batch',
                items: items
            }),
            success: function(res) {
                btnSimpanSemua.prop('disabled', false).html(`<i class="fa-solid fa-floppy-disk me-1"></i> Simpan Kolom (<span id="countEditingNum">0</span>)`);
                if (res.status === 'success') {
                    if (res.updated_items && res.updated_items.length) {
                        res.updated_items.forEach(function(item) {
                            let r = $(`#row-stok-${item.id}`);
                            if (r.length) {
                                exitInlineEditRow(r, false, item);
                            }
                        });
                    }
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message });
                    } else {
                        alert(res.message);
                    }
                    updateInlineEditingBarState();
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'error', title: 'Gagal Simpan', text: res.message });
                    } else {
                        alert(res.message);
                    }
                }
            },
            error: function(xhr, status, err) {
                btnSimpanSemua.prop('disabled', false).html(`<i class="fa-solid fa-floppy-disk me-1"></i> Simpan Kolom (<span id="countEditingNum">0</span>)`);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Error Koneksi', text: 'Gagal menghubungi server: ' + err });
                } else {
                    alert('Gagal menghubungi server: ' + err);
                }
            }
        });
    }

    // Tombol: Edit Kolom Terpilih (dari Bulk Action Bar saat checkbox tercentang)
    $('#btnEditKolomTerpilih').on('click', function(e) {
        e.preventDefault();
        let checkedBoxes = $('.check-item-stok:checked');
        if (checkedBoxes.length === 0) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'info', title: 'Pilih Barang', text: 'Silakan centang/select minimal 1 barang yang ingin diedit langsung di kolom tabel.' });
            } else {
                alert('Silakan centang/select minimal 1 barang yang ingin diedit.');
            }
            return;
        }

        checkedBoxes.each(function() {
            let row = $(this).closest('tr');
            enterInlineEditRow(row);
        });

        updateInlineEditingBarState();
    });

    // Tombol: Trigger Edit Kolom dari Baris Tabel (Ikon pensil kuning di kolom aksi)
    $(document).on('click', '.btn-trigger-inline-edit', function(e) {
        e.preventDefault();
        let id = $(this).data('id');
        let row = $(`#row-stok-${id}`);
        if (row.length) {
            enterInlineEditRow(row);
            row.find('.check-item-stok').prop('checked', true);
            updateBulkActionState();
            updateInlineEditingBarState();
            row.find('.inline-field-nama').focus().select();
        }
    });

    // Tombol: Simpan Satu Baris Kolom
    $(document).on('click', '.btn-save-inline-row', function(e) {
        e.preventDefault();
        let id = $(this).data('id');
        saveInlineRow(id);
    });

    // Tombol: Batal Edit Satu Baris Kolom
    $(document).on('click', '.btn-cancel-inline-row', function(e) {
        e.preventDefault();
        let id = $(this).data('id');
        let row = $(`#row-stok-${id}`);
        exitInlineEditRow(row, true);
        updateInlineEditingBarState();
    });

    // Tombol: Simpan Semua Kolom (dari Action Bar)
    $('#btnSimpanSemuaKolom').on('click', function(e) {
        e.preventDefault();
        saveAllInlineRows();
    });

    // Tombol: Batal Semua Edit Kolom (dari Action Bar)
    $('#btnBatalEditKolom').on('click', function(e) {
        e.preventDefault();
        $('.item-stok-row.is-inline-editing').each(function() {
            exitInlineEditRow($(this), true);
        });
        updateInlineEditingBarState();
    });

    // Shortcut: Enter untuk Simpan, Escape untuk Batal
    $(document).on('keydown', '.is-inline-editing input', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            let row = $(this).closest('tr');
            let id = row.data('id');
            saveInlineRow(id);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            let row = $(this).closest('tr');
            exitInlineEditRow(row, true);
            updateInlineEditingBarState();
        }
    });

    // 1. Event saat text ditempel atau diketik pada textarea (Tab 1: Salin-Tempel)
    $('#rawExcelPaste').on('input paste', function() {
        setTimeout(function() {
            parseRawExcelData($('#rawExcelPaste').val());
        }, 100);
    });

    // 2. Event saat file Excel (.xlsx, .xlsm, .xls) atau CSV dipilih (Tab 2: Upload File)
    let fileInputEl = document.getElementById('fileCsvInput');
    if (fileInputEl) {
        fileInputEl.addEventListener('click', function() {
            this.value = ''; // Reset value agar memilih file yang sama tetap memicu event change
        });
        fileInputEl.addEventListener('change', function(e) {
            if (this.files && this.files.length > 0) {
                loadExcelOrCsvFile(this.files[0]);
            }
        });
    }

    // 2B. Klik area kotak upload untuk membuka dialog pilih berkas
    $('#dropZoneExcel').on('click', function(e) {
        if (!$(e.target).closest('button').length && fileInputEl) {
            fileInputEl.click();
        }
    }).css('cursor', 'pointer');

    // 2C. Dukungan Drag & Drop Berkas Excel / CSV
    let dropArea = document.getElementById('dropZoneExcel');
    if (dropArea) {
        ['dragenter', 'dragover'].forEach(eventName => {
            dropArea.addEventListener(eventName, function(e) {
                e.preventDefault();
                e.stopPropagation();
                dropArea.classList.add('border-primary', 'bg-light');
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, function(e) {
                e.preventDefault();
                e.stopPropagation();
                dropArea.classList.remove('border-primary', 'bg-light');
            }, false);
        });

        dropArea.addEventListener('drop', function(e) {
            e.preventDefault();
            e.stopPropagation();
            let dt = e.dataTransfer;
            let files = dt.files;
            if (files && files.length > 0) {
                loadExcelOrCsvFile(files[0]);
            }
        }, false);
    }

    // 3. Fungsi Membaca File Excel (.xlsx, .xlsm, .xls) dan CSV menggunakan SheetJS
    function loadExcelOrCsvFile(file) {
        if (!file) return;

        let ext = file.name.split('.').pop().toLowerCase();
        let validExts = ['xlsx', 'xlsm', 'xls', 'csv', 'txt'];
        if (!validExts.includes(ext)) {
            alert("Format berkas '" + ext + "' tidak didukung. Harap pilih berkas Excel (.xlsx, .xlsm, .xls) atau CSV (.csv).");
            return;
        }

        $('#fileNameDisplay').html(`
            <div class="d-inline-flex align-items-center gap-2 p-2 bg-light border border-primary rounded-3 text-primary">
                <i class="fa-solid fa-spinner fa-spin fs-5"></i>
                <div class="text-start">
                    <b class="text-dark">${escapeHtml(file.name)}</b>
                    <div class="text-muted" style="font-size: 0.72rem;">Sedang membaca data tabel...</div>
                </div>
            </div>
        `);
        $('#btnClearUploadedFile').show();

        let reader = new FileReader();
        reader.onload = function(evt) {
            try {
                let rawMatrix = [];
                let sheetInfo = '';
                if (typeof XLSX !== 'undefined') {
                    let data = new Uint8Array(evt.target.result);
                    let workbook = XLSX.read(data, { type: 'array' });
                    
                    if (!workbook.SheetNames || workbook.SheetNames.length === 0) {
                        throw new Error("Berkas Excel tidak memiliki sheet yang valid.");
                    }

                    // Pilih sheet yang memiliki data baris terbanyak
                    let selectedSheet = workbook.SheetNames[0];
                    let maxRowsFound = 0;
                    for (let s = 0; s < workbook.SheetNames.length; s++) {
                        let sName = workbook.SheetNames[s];
                        let sheetObj = workbook.Sheets[sName];
                        if (!sheetObj) continue;
                        let m = XLSX.utils.sheet_to_json(sheetObj, { header: 1, defval: '' });
                        if (m && m.length > maxRowsFound) {
                            maxRowsFound = m.length;
                            selectedSheet = sName;
                            rawMatrix = m;
                        }
                    }
                    if (!rawMatrix || rawMatrix.length === 0) {
                        let sName = workbook.SheetNames[0];
                        rawMatrix = XLSX.utils.sheet_to_json(workbook.Sheets[sName], { header: 1, defval: '' });
                        selectedSheet = sName;
                    }
                    sheetInfo = workbook.SheetNames.length > 1 ? ` (Sheet: ${selectedSheet})` : '';
                } else if (ext === 'csv' || ext === 'txt') {
                    // Fallback pembaca CSV teks jika SheetJS belum terinisialisasi
                    let text = new TextDecoder('utf-8').decode(evt.target.result);
                    let lines = text.split(/\r\n|\r|\n/);
                    lines.forEach(function(l) {
                        if (!l.trim()) return;
                        let cols = l.includes('\t') ? l.split('\t') : (l.includes(';') ? l.split(';') : l.split(','));
                        rawMatrix.push(cols.map(c => c.trim().replace(/^["']|["']$/g, '')));
                    });
                } else {
                    throw new Error("Modul pembaca Excel sedang dimuat. Harap coba pilih kembali filenya.");
                }
                
                processMatrixData(rawMatrix, file.name + sheetInfo);

            } catch (err) {
                console.error("Error reading file with SheetJS:", err);
                $('#fileNameDisplay').html(`
                    <span class="text-danger small">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i> Gagal membaca file: ${escapeHtml(err.message)}
                    </span>
                `);
            }
        };
        reader.readAsArrayBuffer(file);
    }

    // 4. Fungsi Parsing Teks dari Textarea Salin-Tempel (Tab 1)
    function parseRawExcelData(rawText) {
        rawText = (rawText || '').trim();
        if (!rawText) {
            resetImportState();
            return;
        }

        let lines = rawText.split(/\r\n|\r|\n/);
        let matrix = [];
        lines.forEach(function(l) {
            let trimmed = l.trim();
            if (!trimmed) return;
            let cols = [];
            if (l.indexOf('\t') !== -1) cols = l.split('\t');
            else if (l.indexOf(';') !== -1) cols = l.split(';');
            else if (l.indexOf(',') !== -1) cols = l.split(',');
            else cols = [l];
            matrix.push(cols.map(c => (c || '').replace(/^["']|["']$/g, '').trim()));
        });

        processMatrixData(matrix, 'Data Salin-Tempel');
    }

    // 5. Otak Pemroses Matriks Baris & Kolom (Baik dari Upload Maupun Paste)
    function processMatrixData(matrix, sourceName) {
        if (!matrix || matrix.length === 0) {
            resetImportState();
            return;
        }

        // 5a. Bersihkan baris: hanya ambil baris yang memiliki nilai
        let cleanRows = [];
        matrix.forEach(function(r) {
            if (!Array.isArray(r)) return;
            let hasVal = r.some(c => String(c !== undefined && c !== null ? c : '').trim() !== '');
            if (hasVal) {
                cleanRows.push(r.map(c => String(c !== undefined && c !== null ? c : '').trim()));
            }
        });

        if (cleanRows.length === 0) {
            resetImportState();
            return;
        }

        activeParsedRows = cleanRows;

        // 5b. Deteksi Baris Header Otomatis (Scan 15 baris pertama)
        let foundHeaderIdx = -1;
        let highestScore = 0;
        let scanLimit = Math.min(cleanRows.length, 15);

        for (let r = 0; r < scanLimit; r++) {
            let row = cleanRows[r];
            let score = 0;
            row.forEach(function(val) {
                let lower = String(val).toLowerCase().trim();
                if (lower === 'kode barang' || lower === 'kdbrg' || lower === 'kd' || lower === 'kode') score += 4;
                else if (lower.includes('kode') || lower.includes('kd')) score += 2;

                if (lower === 'nama barang' || lower === 'nmbrg' || lower === 'nama') score += 4;
                else if (lower.includes('nama') || lower.includes('barang') || lower.includes('detail') || lower.includes('perangkat') || lower.includes('alat')) score += 2;

                if (lower.includes('harga') || lower.includes('price') || lower.includes('rata')) score += 2;
                if (lower.includes('kategori') || lower.includes('category') || lower === 'kat') score += 2;
                if (lower.includes('stok') || lower.includes('jumlah') || lower === 'qty') score += 2;
                if (lower === 'no' || lower === 'nomor' || lower === '#') score += 1;
            });

            if (score >= 4 && score > highestScore) {
                highestScore = score;
                foundHeaderIdx = r;
            }
        }

        detectedHeaderIdx = foundHeaderIdx;
        $('#chkHasHeader').prop('checked', foundHeaderIdx !== -1);

        // 5c. Buat Pilihan Dropdown Pemetaan Kolom
        let headerRow = foundHeaderIdx !== -1 ? cleanRows[foundHeaderIdx] : cleanRows[0];
        let maxCols = 0;
        cleanRows.forEach(r => { if (r.length > maxCols) maxCols = r.length; });

        let optDefaultNone = '<option value="-1">-- Tidak Ada / Gunakan Default --</option>';
        let optKode = '', optNama = '', optHarga = '', optKategori = optDefaultNone;
        let optSatuan = optDefaultNone, optStok = optDefaultNone, optSpek = optDefaultNone;

        let detectedKode = -1, detectedNama = -1, detectedHarga = -1, detectedKategori = -1;
        let detectedSatuan = -1, detectedStok = -1, detectedSpek = -1;

        for (let i = 0; i < maxCols; i++) {
            let sampleVal = headerRow[i] || ('Kolom ' + (i + 1));
            let label = 'Kolom ' + (i + 1) + ' (' + sampleVal.substring(0, 25) + ')';
            let lower = sampleVal.toLowerCase().trim();

            // 1. Kode Barang
            if (detectedKode === -1 && (lower.includes('kdbrg') || lower.includes('kode') || lower === 'kd' || lower.includes('barcode'))) {
                detectedKode = i;
            }
            // 2. Nama Barang / Detail Perangkat / Alat (hindari mengambil 'kode barang' jika mengandung kata 'barang')
            if (detectedNama === -1 && (lower.includes('nmbrg') || lower.includes('nama') || lower === 'barang' || lower.includes('deskripsi') || lower.includes('item') || lower.includes('detail') || lower.includes('perangkat') || lower.includes('alat'))) {
                if (!lower.includes('kode') && !lower.includes('kd')) {
                    detectedNama = i;
                }
            }
            // 3. Harga Satuan
            if (detectedHarga === -1 && (lower.includes('harga') || lower.includes('price') || lower.includes('biaya') || lower.includes('rata'))) {
                detectedHarga = i;
            }
            // 4. Kategori
            if (detectedKategori === -1 && (lower.includes('kategori') || lower.includes('category') || lower === 'kat')) {
                detectedKategori = i;
            }
            // 5. Satuan
            if (detectedSatuan === -1 && (lower === 'satuan' || lower === 'unit' || lower === 'uom' || (lower.includes('satuan') && !lower.includes('harga')))) {
                detectedSatuan = i;
            }
            // 6. Stok / Qty / Jumlah
            if (detectedStok === -1 && (lower === 'stok' || lower === 'qty' || lower === 'jumlah' || lower.includes('kuantitas') || lower.includes('sisa stok') || lower === 'stock' || lower.includes('jumlah stok'))) {
                detectedStok = i;
            }
            // 7. Spesifikasi
            if (detectedSpek === -1 && (lower.includes('spesifikasi') || lower.includes('spek') || lower.includes('keterangan'))) {
                detectedSpek = i;
            }

            optKode     += `<option value="${i}">${label}</option>`;
            optNama     += `<option value="${i}">${label}</option>`;
            optHarga    += `<option value="${i}">${label}</option>`;
            optKategori += `<option value="${i}">${label}</option>`;
            optSatuan   += `<option value="${i}">${label}</option>`;
            optStok     += `<option value="${i}">${label}</option>`;
            optSpek     += `<option value="${i}">${label}</option>`;
        }

        // 5d. Fallback jika nama header tidak terdeteksi otomatis:
        if (maxCols >= 6 && (detectedKode === -1 || detectedNama === -1)) {
            // Format Template Resmi Terbaru (6 kolom):
            // 0: No, 1: Kode Barang, 2: Detail Perangkat / Alat, 3: Kategori, 4: Jumlah Stok, 5: Harga Satuan
            if (detectedKode === -1)     detectedKode = 1;
            if (detectedNama === -1)     detectedNama = 2;
            if (detectedKategori === -1) detectedKategori = 3;
            if (detectedStok === -1)     detectedStok = 4;
            if (detectedHarga === -1)    detectedHarga = 5;
        } else if (maxCols >= 5 && (detectedKode === -1 || detectedNama === -1)) {
            // Format Template Lama (5 kolom): 0: No, 1: Kategori, 2: Kode, 3: Nama, 4: Harga
            if (detectedKategori === -1) detectedKategori = 1;
            if (detectedKode === -1)     detectedKode = 2;
            if (detectedNama === -1)     detectedNama = 3;
            if (detectedHarga === -1)    detectedHarga = 4;
        } else if (maxCols >= 7 && detectedKode === -1) {
            // Format 7 kolom lama (NO, NMCUST, ALAMAT, KDBRG, NMBRG, HARGA, TOTAL)
            detectedKode = 3;
            detectedNama = 4;
            detectedHarga = 5;
        } else if (maxCols >= 3) {
            if (detectedKode === -1)  detectedKode = 0;
            if (detectedNama === -1)  detectedNama = 1;
            if (detectedHarga === -1) detectedHarga = 2;
        }

        $('#selColKode').html(optKode).val(detectedKode !== -1 ? detectedKode : 0);
        $('#selColNama').html(optNama).val(detectedNama !== -1 ? detectedNama : 1);
        $('#selColHarga').html(optHarga).val(detectedHarga !== -1 ? detectedHarga : 2);
        $('#selColKategori').html(optKategori).val(detectedKategori);
        $('#selColSatuan').html(optSatuan).val(detectedSatuan);
        $('#selColStok').html(optStok).val(detectedStok);
        $('#selColSpek').html(optSpek).val(detectedSpek);

        $('#boxPemetaanKolom').slideDown(150);
        renderPreviewData();
    }

    // 6. Fungsi Render Live Preview Data & Verifikasi
    function renderPreviewData() {
        if (!activeParsedRows || activeParsedRows.length === 0) {
            resetImportState();
            return;
        }

        let colKodeIdx     = parseInt($('#selColKode').val()) || 0;
        let colNamaIdx     = parseInt($('#selColNama').val()) || 1;
        let colHargaIdx    = parseInt($('#selColHarga').val()) || 2;
        let colKategoriIdx = parseInt($('#selColKategori').val());
        let colSatuanIdx   = parseInt($('#selColSatuan').val());
        let colStokIdx     = parseInt($('#selColStok').val());
        let colSpekIdx     = parseInt($('#selColSpek').val());
        let hasHeader      = $('#chkHasHeader').is(':checked');

        let startIdx = 0;
        if (hasHeader) {
            startIdx = detectedHeaderIdx !== -1 ? (detectedHeaderIdx + 1) : 1;
        }

        let validItems = [];
        let countBaru = 0;
        let countUpdate = 0;
        let previewHtml = '';

        for (let i = startIdx; i < activeParsedRows.length; i++) {
            let row = activeParsedRows[i];
            if (!row || row.length === 0) continue;

            let kode     = (colKodeIdx >= 0 && row[colKodeIdx] !== undefined ? String(row[colKodeIdx]) : '').trim();
            let nama     = (colNamaIdx >= 0 && row[colNamaIdx] !== undefined ? String(row[colNamaIdx]) : '').trim();
            let kategori = (colKategoriIdx >= 0 && row[colKategoriIdx] !== undefined ? String(row[colKategoriIdx]) : '').trim();
            let hargaRaw = (colHargaIdx >= 0 && row[colHargaIdx] !== undefined ? String(row[colHargaIdx]) : '0').trim();
            let satuan   = (colSatuanIdx >= 0 && row[colSatuanIdx] !== undefined ? String(row[colSatuanIdx]) : '').trim();
            let stokRaw  = (colStokIdx >= 0 && row[colStokIdx] !== undefined ? String(row[colStokIdx]) : '').trim();
            let spek     = (colSpekIdx >= 0 && row[colSpekIdx] !== undefined ? String(row[colSpekIdx]) : '').trim();

            // PENTING: Lewati baris template kosong (yang kodenya atau namanya belum diisi)
            if (!kode || !nama) continue;
            let kodeLower = kode.toLowerCase();
            if (kodeLower === 'kode barang' || kodeLower === 'kdbrg' || kodeLower === 'kode') continue;

            // Bersihkan format harga
            let cleanH = hargaRaw.replace(/[^0-9,.]/g, '');
            if (cleanH.includes('.') && cleanH.includes(',')) {
                cleanH = cleanH.replace(/\./g, '').replace(',', '.');
            } else if (cleanH.includes(',')) {
                cleanH = cleanH.replace(',', '.');
            }
            let hargaNum = parseFloat(cleanH) || 0;

            // Bersihkan angka stok jika ada
            let stokNum = null;
            if (stokRaw !== '') {
                let cleanS = stokRaw.replace(/[^0-9]/g, '');
                if (cleanS !== '') {
                    stokNum = parseInt(cleanS, 10);
                }
            }

            let kodeUpper = kode.toUpperCase();
            let isExist = existingStokCodes.hasOwnProperty(kodeUpper);

            if (isExist) {
                countUpdate++;
            } else {
                countBaru++;
            }

            validItems.push({
                kode: kode,
                nama: nama,
                kategori: kategori,
                harga: hargaNum,
                satuan: satuan,
                stok: stokNum,
                spesifikasi: spek
            });

            // Tampilkan maksimal 50 baris pertama di pratinjau tabel
            if (validItems.length <= 50) {
                let statusBadge = isExist 
                    ? `<span class="badge bg-info bg-opacity-15 text-info border border-info px-2 py-0.5 rounded-pill"><i class="fa-solid fa-arrows-rotate me-1"></i> Terdaftar (Update)</span>`
                    : `<span class="badge bg-success bg-opacity-15 text-success border border-success px-2 py-0.5 rounded-pill"><i class="fa-solid fa-plus me-1"></i> Baru (Insert)</span>`;

                let hargaFormatted = 'Rp ' + hargaNum.toLocaleString('id-ID');
                let badgeKat = kategori 
                    ? `<span class="badge bg-light text-dark border px-2 py-1 fw-normal" style="font-size: 0.72rem;">${escapeHtml(kategori)}</span>`
                    : `<span class="text-muted fst-italic" style="font-size: 0.72rem;">- default -</span>`;

                let displaySatuan = satuan ? `<span class="badge bg-light text-dark border">${escapeHtml(satuan)}</span>` : `<span class="text-muted" style="font-size: 0.72rem;">default</span>`;
                let displayStok = stokNum !== null ? `<span class="badge bg-secondary">${stokNum}</span>` : `<span class="text-muted" style="font-size: 0.72rem;">default</span>`;

                previewHtml += `
                    <tr>
                        <td class="text-center text-muted">${validItems.length}</td>
                        <td class="font-monospace fw-semibold text-dark">${escapeHtml(kode)}</td>
                        <td>${escapeHtml(nama)}</td>
                        <td>${badgeKat}</td>
                        <td class="text-center">${displaySatuan}</td>
                        <td class="text-center">${displayStok}</td>
                        <td class="text-end font-monospace text-dark fw-medium">${hargaFormatted}</td>
                        <td class="text-center">${statusBadge}</td>
                    </tr>
                `;
            }
        }

        if (validItems.length > 0) {
            $('#tbodyPreviewExcel').html(previewHtml);
            $('#badgeTotalDetected').text(validItems.length + ' Baris Valid');
            $('#badgeBaruDetected').text(countBaru + ' Barang Baru');
            $('#badgeUpdateDetected').text(countUpdate + ' Barang Update');
            
            $('#pasteInfoText').html(`<i class="fa-solid fa-check-circle text-success me-1"></i> Terbaca <b>${validItems.length} data valid</b> (${countBaru} baru, ${countUpdate} terdaftar).`);
            $('#fileNameDisplay').html(`
                <div class="d-inline-flex align-items-center gap-2 p-2 bg-success bg-opacity-10 border border-success rounded-3 text-success">
                    <i class="fa-solid fa-circle-check fs-5"></i>
                    <div class="text-start">
                        <b class="text-success">${validItems.length} Baris Data Berhasil Terbaca!</b>
                        <div class="text-dark" style="font-size: 0.75rem;">${countBaru} barang baru &bull; ${countUpdate} barang terdaftar (akan diperbarui)</div>
                    </div>
                </div>
            `);

            $('#inputDataItemsJson').val(JSON.stringify(validItems));
            $('#btnSubmitSinkron').prop('disabled', false).removeClass('btn-secondary').addClass('btn-success');
            $('#boxPreviewData').slideDown(150);
        } else {
            $('#tbodyPreviewExcel').html('');
            $('#badgeTotalDetected').text('0 Baris');
            $('#inputDataItemsJson').val('');
            $('#btnSubmitSinkron').prop('disabled', true);
            $('#pasteInfoText').html('<i class="fa-solid fa-triangle-exclamation text-warning me-1"></i> Tidak ada data barang yang valid ditemukan.');
            $('#fileNameDisplay').html('<span class="text-warning small"><i class="fa-solid fa-triangle-exclamation me-1"></i> Berkas berhasil dibuka namun tidak ada data barang yang terisi pada kolom Kode & Nama.</span>');
            $('#boxPreviewData').slideUp(150);
        }
    }

    // 7. Event saat pemetaan kolom diubah manual oleh pengguna
    $('#selColKategori, #selColKode, #selColNama, #selColHarga, #selColSatuan, #selColStok, #selColSpek, #chkHasHeader').on('change', function() {
        renderPreviewData();
    });

    // 8. Fungsi Reset State Import
    function resetImportState() {
        $('#rawExcelPaste').val('');
        $('#fileCsvInput').val('');
        $('#fileNameDisplay').html('<span class="text-muted">Belum ada berkas dipilih</span>');
        $('#btnClearUploadedFile').hide();
        $('#boxPemetaanKolom, #boxPreviewData').slideUp(150);
        $('#btnSubmitSinkron').prop('disabled', true);
        $('#pasteInfoText').html('<i class="fa-solid fa-circle-info me-1 text-primary"></i> Menunggu data ditempelkan...');
        $('#inputDataItemsJson').val('');
        activeParsedRows = [];
        detectedHeaderIdx = -1;
    }

    $('#btnResetPaste, #btnClearUploadedFile').click(function() {
        resetImportState();
    });

    // 9. Indikator Loading Saat Form Sinkronisasi Disubmit
    $('#formSinkronExcel').on('submit', function(e) {
        let jsonVal = $('#inputDataItemsJson').val();
        if (!jsonVal || jsonVal === '[]') {
            e.preventDefault();
            alert('Tidak ada data barang yang valid untuk disinkronkan. Pastikan berkas Excel atau data tempel telah memuat kolom Kode Barang dan Nama Barang.');
            return false;
        }
        // Ganti teks tombol menjadi loading & cegah double-click TANPA mendisable tombol DOM secara langsung (agar form submit tetap membawa payload)
        $('#btnSubmitSinkron')
            .addClass('disabled')
            .css('pointer-events', 'none')
            .html('<i class="fa-solid fa-spinner fa-spin me-2"></i> Sedang Menyinkronkan Data...');
    });

    function escapeHtml(text) {
        return $('<div>').text(text).html();
    }

    // ========================================================
    // LOGIKA GENERATOR & UNDUH TEMPLATE EXCEL (100, 200, 300)
    // ========================================================
    let currentTplRows = 100;
    const sampleTplData = [
        { no: 1, kode: 'DK404-171', nama: 'AMPLOP PAPERLINE 80 GR-90 / 3723', kat: 'ATK & Perlengkapan Tulis', stok: 0, harga: '25.000' },
        { no: 2, kode: '070851', nama: 'BULPEN JOYKO MASTER GEL 0.7', kat: 'ATK & Perlengkapan Tulis', stok: 0, harga: '63.400' },
        { no: 3, kode: 'AK045-059', nama: 'WINGS CLING BIRU 440 BTL/60510', kat: 'Bahan Kebersihan', stok: 0, harga: '9.200' }
    ];

    function updateTemplateTable() {
        let withSample = $('#chkTplSample').is(':checked');
        let tbody = '';
        let renderLimit = Math.min(currentTplRows, 150);

        for (let i = 1; i <= renderLimit; i++) {
            if (withSample && i <= sampleTplData.length) {
                let s = sampleTplData[i - 1];
                tbody += `
                    <tr>
                        <td class="text-center font-monospace fw-bold bg-light">${i}</td>
                        <td class="font-monospace fw-semibold text-primary">${escapeHtml(s.kode)}</td>
                        <td>${escapeHtml(s.nama)}</td>
                        <td><span class="badge bg-light text-dark border fw-normal" style="font-size: 0.75rem;">${escapeHtml(s.kat)}</span></td>
                        <td class="text-center font-monospace">${s.stok}</td>
                        <td class="text-end font-monospace">Rp ${s.harga}</td>
                    </tr>
                `;
            } else {
                tbody += `
                    <tr>
                        <td class="text-center font-monospace fw-bold text-muted bg-light">${i}</td>
                        <td class="text-muted fst-italic" style="font-size: 0.75rem;">(kosong)</td>
                        <td class="text-muted fst-italic" style="font-size: 0.75rem;">(kosong)</td>
                        <td class="text-muted fst-italic" style="font-size: 0.75rem;">(kosong)</td>
                        <td class="text-muted fst-italic text-center" style="font-size: 0.75rem;">0</td>
                        <td class="text-muted fst-italic text-end" style="font-size: 0.75rem;">0</td>
                    </tr>
                `;
            }
        }

        if (currentTplRows > renderLimit) {
            tbody += `
                <tr class="table-light">
                    <td colspan="6" class="text-center text-muted py-2 fst-italic small">
                        ... dan <b>${currentTplRows - renderLimit}</b> baris vertikal lainnya (No: ${renderLimit + 1} s/d ${currentTplRows}) akan terisi berurutan dan ber-nomor otomatis di file Excel saat diunduh.
                    </td>
                </tr>
            `;
        }

        $('#tbodyPreviewTpl').html(tbody);
        $('#tplTotalCount, #badgeTplRows, #tplMaxNo').text(currentTplRows);
        $('#inputCustomBaris').val(currentTplRows);

        let sampleVal = withSample ? 1 : 0;
        $('#btnDownloadTplExcel').attr('href', `unduh_template_stok.php?type=excel&rows=${currentTplRows}&sample=${sampleVal}`);
        $('#btnDownloadTplCsv').attr('href', `unduh_template_stok.php?type=csv&rows=${currentTplRows}&sample=${sampleVal}`);
    }

    // Modal shown event
    $('#modalUnduhTemplate').on('shown.bs.modal', function() {
        updateTemplateTable();
    });

    // Preset button click (50, 100, 200, 300, 500)
    $(document).on('click', '.btn-preset-baris', function() {
        $('.btn-preset-baris').removeClass('btn-primary active fw-semibold').addClass('btn-outline-secondary');
        $(this).removeClass('btn-outline-secondary').addClass('btn-primary active fw-semibold');
        currentTplRows = parseInt($(this).data('rows')) || 100;
        updateTemplateTable();
    });

    // Tambah 1 baris
    $('#btnTambah1BarisTpl').on('click', function() {
        currentTplRows += 1;
        $('.btn-preset-baris').removeClass('btn-primary active fw-semibold').addClass('btn-outline-secondary');
        updateTemplateTable();
        let container = document.getElementById('containerTplTable');
        if (container) container.scrollTop = container.scrollHeight;
    });

    // Tambah 100 baris
    $('#btnTambah100BarisTpl').on('click', function() {
        currentTplRows += 100;
        $('.btn-preset-baris').removeClass('btn-primary active fw-semibold').addClass('btn-outline-secondary');
        updateTemplateTable();
    });

    // Tambah 200 baris
    $('#btnTambah200BarisTpl').on('click', function() {
        currentTplRows += 200;
        $('.btn-preset-baris').removeClass('btn-primary active fw-semibold').addClass('btn-outline-secondary');
        updateTemplateTable();
    });

    // Tambah 300 baris
    $('#btnTambah300BarisTpl').on('click', function() {
        currentTplRows += 300;
        $('.btn-preset-baris').removeClass('btn-primary active fw-semibold').addClass('btn-outline-secondary');
        updateTemplateTable();
    });

    // Terapkan custom rows
    $('#btnTerapkanCustom').on('click', function() {
        let customVal = parseInt($('#inputCustomBaris').val()) || 100;
        if (customVal < 1) customVal = 1;
        if (customVal > 1000) customVal = 1000;
        currentTplRows = customVal;
        $('.btn-preset-baris').removeClass('btn-primary active fw-semibold').addClass('btn-outline-secondary');
        updateTemplateTable();
    });

    $('#chkTplSample').on('change', function() {
        updateTemplateTable();
    });

    // Salin tabel ke clipboard
    $('#btnSalinTplClipboard').on('click', function() {
        let withSample = $('#chkTplSample').is(':checked');
        let text = "No\tKode Barang\tDetail Perangkat / Alat\tKategori\tJumlah Stok\tHarga Satuan\n";
        for (let i = 1; i <= currentTplRows; i++) {
            if (withSample && i <= sampleTplData.length) {
                let s = sampleTplData[i - 1];
                text += `${i}\t${s.kode}\t${s.nama}\t${s.kat}\t${s.stok}\t${s.harga.replace('.', '')}\n`;
            } else {
                text += `${i}\t\t\t\t0\t0\n`;
            }
        }
        navigator.clipboard.writeText(text).then(function() {
            alert(`Tabel ${currentTplRows} baris vertikal lengkap dengan nomor berhasil disalin ke clipboard! Anda bisa langsung menempelkannya (Ctrl + V) di Excel.`);
        }).catch(function() {
            alert('Gagal menyalin ke clipboard.');
        });
    });

    // Inisialisasi awal tabel template
    updateTemplateTable();
});
</script>