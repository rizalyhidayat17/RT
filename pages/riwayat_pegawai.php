<?php
// Ambil nama pegawai dari parameter GET jika ada
$selected_pegawai = isset($_GET['pegawai']) ? mysqli_real_escape_string($conn, $_GET['pegawai']) : '';
?>

<style>
    .lv-card { border-radius: 0.75rem; border: 1px solid #E5E7EB; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1); }
    .lv-thead th { background-color: #F9FAFB !important; color: #6B7280 !important; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; border-bottom: 1px solid #E5E7EB !important; padding: 1rem 0.75rem; }
    .lv-tbody td { padding: 1rem 0.75rem; color: #374151; font-size: 0.875rem; border-bottom: 1px solid #E5E7EB; vertical-align: middle; }
    .lv-input { border-radius: 0.375rem; border: 1px solid #D1D5DB; font-size: 0.875rem; padding: 0.5rem 0.75rem; width: 100%; transition: border-color 0.15s; }
    .lv-input:focus { border-color: #6366F1; box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2); outline: none; }
    .empty-state { text-align: center; padding: 4rem 2rem; color: #6B7280; }
    .empty-state i { font-size: 3rem; color: #D1D5DB; margin-bottom: 1rem; display: block; }
</style>

<div class="container-fluid py-4 px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold m-0" style="color: #111827; font-size: 1.5rem;">Riwayat Transaksi Pegawai</h3>
            <p class="mt-1 mb-0" style="color: #6B7280; font-size: 0.875rem;">Lacak history permintaan dan penerimaan barang (BAST) per individu.</p>
        </div>
    </div>

    <!-- Filter Pencarian Pegawai -->
    <div class="card lv-card bg-white mb-4">
        <div class="card-body p-4">
            <form method="GET" action="index.php" class="row align-items-end">
                <input type="hidden" name="page" value="riwayat_pegawai">
                
                <div class="col-md-8">
                    <label class="form-label fw-semibold" style="color: #374151; font-size: 0.875rem;">Pilih / Cari Nama Pegawai</label>
                    <select name="pegawai" class="form-select lv-input" onchange="this.form.submit()" required>
                        <option value="" selected disabled>-- Pilih Pegawai --</option>
                        <?php
                        $q_pegawai = mysqli_query($conn, "SELECT nama_pegawai, jabatan FROM pegawai ORDER BY nama_pegawai ASC");
                        while ($p = mysqli_fetch_array($q_pegawai)) {
                            $sel = ($selected_pegawai == $p['nama_pegawai']) ? 'selected' : '';
                            echo "<option value='{$p['nama_pegawai']}' $sel>{$p['nama_pegawai']} - ({$p['jabatan']})</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">
                        <i class="fa-solid fa-circle-info me-1"></i> Data akan otomatis dimuat saat nama dipilih.
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php if (empty($selected_pegawai)): ?>
        <!-- Tampilan Awal Jika Belum Ada Pegawai yang Dipilih -->
        <div class="card lv-card bg-white">
            <div class="empty-state">
                <i class="fa-solid fa-user-magnifying-glass"></i>
                <h5 class="fw-bold text-dark">Pilih Pegawai Terlebih Dahulu</h5>
                <p>Silakan pilih nama pegawai pada form di atas untuk melihat riwayat barang yang pernah diminta dan diterima.</p>
            </div>
        </div>
    <?php else: ?>
        
        <!-- BAGIAN 1: RIWAYAT BARANG YANG DITERIMA (BAST) -->
        <h5 class="fw-bold mb-3 mt-5" style="color: #111827;"><i class="fa-solid fa-boxes-packing text-success me-2"></i> Riwayat Penerimaan (BAST Internal)</h5>
        <div class="card lv-card bg-white mb-4">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-borderless align-middle mb-0">
                        <thead class="lv-thead">
                            <tr>
                                <th class="ps-4" width="5%">No</th>
                                <th width="15%">Tanggal</th>
                                <th width="20%">Kode BAST</th>
                                <th width="35%">Barang yang Diterima</th>
                                <th width="10%" class="text-center">Jumlah</th>
                                <th width="15%">Diserahkan Oleh</th>
                            </tr>
                        </thead>
                        <tbody class="lv-tbody">
                            <?php
                            $no_bast = 1;
                            $q_bast = mysqli_query($conn, "
                                SELECT st.tanggal, st.kode_bast, st.nama_penyerah, d.qty, s.nama_barang, s.satuan 
                                FROM serah_terima_internal st 
                                JOIN serah_terima_internal_detail d ON st.id = d.id_st 
                                JOIN stok_barang s ON d.kode_barang = s.kode_barang 
                                WHERE st.nama_penerima = '$selected_pegawai' 
                                ORDER BY st.tanggal DESC, st.id DESC
                            ");

                            while($d_bast = mysqli_fetch_array($q_bast)):
                            ?>
                            <tr>
                                <td class="ps-4 text-muted"><?= $no_bast++; ?></td>
                                <td><span class="badge bg-light text-dark border"><i class="fa-regular fa-calendar me-1"></i> <?= date('d M Y', strtotime($d_bast['tanggal'])); ?></span></td>
                                <td><span class="text-primary fw-semibold" style="font-family: monospace; font-size: 0.8rem;"><?= $d_bast['kode_bast']; ?></span></td>
                                <td class="fw-semibold text-dark"><?= $d_bast['nama_barang']; ?></td>
                                <td class="text-center fw-bold"><?= $d_bast['qty']; ?> <span class="fw-normal text-muted small"><?= $d_bast['satuan']; ?></span></td>
                                <td class="text-muted small"><?= $d_bast['nama_penyerah']; ?></td>
                            </tr>
                            <?php endwhile; ?>

                            <?php if(mysqli_num_rows($q_bast) == 0): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada riwayat penerimaan barang (BAST).</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- BAGIAN 2: RIWAYAT PENGAJUAN PERMINTAAN -->
        <h5 class="fw-bold mb-3 mt-5" style="color: #111827;"><i class="fa-solid fa-clipboard-list text-primary me-2"></i> Riwayat Pengajuan Permintaan</h5>
        <div class="card lv-card bg-white mb-5">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-borderless align-middle mb-0">
                        <thead class="lv-thead">
                            <tr>
                                <th class="ps-4" width="5%">No</th>
                                <th width="15%">Tanggal Ajuan</th>
                                <th width="30%">Barang yang Diminta</th>
                                <th width="10%" class="text-center">Jumlah</th>
                                <th width="25%">Catatan</th>
                                <th width="15%" class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="lv-tbody">
                            <?php
                            $no_req = 1;
                            $q_req = mysqli_query($conn, "
                                SELECT p.*, s.nama_barang, s.satuan 
                                FROM permintaan_barang p 
                                LEFT JOIN stok_barang s ON p.kode_barang = s.kode_barang 
                                WHERE p.nama_pemohon = '$selected_pegawai' 
                                ORDER BY p.tanggal DESC, p.id DESC
                            ");

                            while($d_req = mysqli_fetch_array($q_req)):
                                if ($d_req['status'] == 'pending') {
                                    $badge = "bg-warning bg-opacity-10 text-warning border-warning";
                                    $icon = "fa-clock";
                                    $status = "Pending";
                                } elseif ($d_req['status'] == 'disetujui') {
                                    $badge = "bg-success bg-opacity-10 text-success border-success";
                                    $icon = "fa-circle-check";
                                    $status = "Disetujui";
                                } else {
                                    $badge = "bg-danger bg-opacity-10 text-danger border-danger";
                                    $icon = "fa-circle-xmark";
                                    $status = "Ditolak";
                                }
                            ?>
                            <tr>
                                <td class="ps-4 text-muted"><?= $no_req++; ?></td>
                                <td><span class="badge bg-light text-dark border"><i class="fa-regular fa-calendar me-1"></i> <?= date('d M Y', strtotime($d_req['tanggal'])); ?></span></td>
                                <td class="fw-semibold text-dark"><?= $d_req['nama_barang']; ?></td>
                                <td class="text-center fw-bold"><?= $d_req['jumlah']; ?> <span class="fw-normal text-muted small"><?= $d_req['satuan']; ?></span></td>
                                <td class="text-muted small text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($d_req['keterangan']); ?>"><?= htmlspecialchars($d_req['keterangan']); ?></td>
                                <td class="text-center">
                                    <span class="badge border <?= $badge; ?> px-2 py-1">
                                        <i class="fa-solid <?= $icon; ?> me-1"></i> <?= $status; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>

                            <?php if(mysqli_num_rows($q_req) == 0): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada riwayat pengajuan permintaan.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php endif; ?>
</div>