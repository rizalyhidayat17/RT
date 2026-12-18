<?php
// Mengambil data user yang sedang login dari Session
$nama_user_aktif = $_SESSION['nama_lengkap'] ?? ($_SESSION['user'] ?? 'Administrator');
$role_user_aktif = $_SESSION['role'] ?? 'admin';

// Mengambil 2 huruf pertama untuk Avatar
$inisial_user = strtoupper(substr($nama_user_aktif, 0, 2));
$page_sekarang = $_GET['page'] ?? 'dashboard';
?>

<!-- 1. BRAND HEADER SIDEBAR -->
<a href="index.php?page=dashboard" class="sidebar-brand-wrapper">
    <div class="sidebar-brand-logo-box">
        <img src="assets/img/unej.png" alt="Logo UNEJ" style="width: 28px; height: 28px; object-fit: contain;">
    </div>
    <div>
        <div class="sidebar-brand-title">
            <span>SI-RT</span>
            <span class="sidebar-brand-badge">Laravel 11</span>
        </div>
        <div class="sidebar-brand-sub">Universitas Jember</div>
    </div>
</a>

<!-- 2. DAFTAR MENU NAVIGASI (FILAMENT 3 / LARAVEL 11 STYLE) -->
<nav class="flex-grow-1">
    <!-- MENU UTAMA -->
    <a href="index.php?page=dashboard" class="sidebar-nav-link <?= $page_sekarang == 'dashboard' ? 'active' : '' ?>">
        <span class="sidebar-icon-box">
            <i class="fa-solid fa-gauge-high"></i>
        </span>
        <span>Dashboard</span>
    </a>

    <!-- MASTER DATA -->
    <div class="sidebar-label">Master Data</div>
    
    <a href="index.php?page=pegawai" class="sidebar-nav-link <?= $page_sekarang == 'pegawai' ? 'active' : '' ?>">
        <span class="sidebar-icon-box">
            <i class="fa-solid fa-users"></i>
        </span>
        <span>Master Pegawai</span>
    </a>

    <a href="index.php?page=riwayat_pegawai" class="sidebar-nav-link <?= $page_sekarang == 'riwayat_pegawai' ? 'active' : '' ?>">
        <span class="sidebar-icon-box">
            <i class="fa-solid fa-clock-rotate-left"></i>
        </span>
        <span>Riwayat Pegawai</span>
    </a>
    
    <a href="index.php?page=stok" class="sidebar-nav-link <?= $page_sekarang == 'stok' ? 'active' : '' ?>">
        <span class="sidebar-icon-box">
            <i class="fa-solid fa-boxes-stacked"></i>
        </span>
        <span>Master Stok Barang</span>
    </a>

    <!-- TRANSAKSI OPERASIONAL -->
    <div class="sidebar-label">Transaksi</div>

    <a href="index.php?page=serah_terima" class="sidebar-nav-link <?= $page_sekarang == 'serah_terima' ? 'active' : '' ?>">
        <span class="sidebar-icon-box">
            <i class="fa-solid fa-truck-ramp-box"></i>
        </span>
        <span>Serah Terima Vendor</span>
    </a>

    <a href="index.php?page=bast_internal" class="sidebar-nav-link <?= $page_sekarang == 'bast_internal' ? 'active' : '' ?>">
        <span class="sidebar-icon-box">
            <i class="fa-solid fa-file-circle-check"></i>
        </span>
        <span>BAST Serah Terima</span>
    </a>
    
    <a href="index.php?page=barang" class="sidebar-nav-link <?= $page_sekarang == 'barang' ? 'active' : '' ?>">
        <span class="sidebar-icon-box">
            <i class="fa-solid fa-right-left"></i>
        </span>
        <span>Mutasi Barang</span>
    </a>
    
    <a href="index.php?page=rab" class="sidebar-nav-link <?= $page_sekarang == 'rab' ? 'active' : '' ?>">
        <span class="sidebar-icon-box">
            <i class="fa-solid fa-file-invoice-dollar"></i>
        </span>
        <span>RAB Pengadaan</span>
    </a>
    
    <a href="index.php?page=permintaan" class="sidebar-nav-link <?= $page_sekarang == 'permintaan' ? 'active' : '' ?>">
        <span class="sidebar-icon-box">
            <i class="fa-solid fa-clipboard-list"></i>
        </span>
        <span>Permintaan Barang</span>
    </a>
    
    <a href="index.php?page=persetujuan" class="sidebar-nav-link <?= $page_sekarang == 'persetujuan' ? 'active' : '' ?>">
        <span class="sidebar-icon-box">
            <i class="fa-solid fa-signature"></i>
        </span>
        <span>Persetujuan (ACC)</span>
    </a>

    <!-- LAPORAN & SISTEM -->
    <div class="sidebar-label">Laporan & Sistem</div>

    <a href="index.php?page=laporan" class="sidebar-nav-link <?= $page_sekarang == 'laporan' ? 'active' : '' ?>">
        <span class="sidebar-icon-box">
            <i class="fa-solid fa-chart-pie"></i>
        </span>
        <span>Laporan Bulanan</span>
        <span class="sidebar-badge">New</span>
    </a>
    
    <a href="index.php?page=arsip" class="sidebar-nav-link <?= $page_sekarang == 'arsip' ? 'active' : '' ?>">
        <span class="sidebar-icon-box">
            <i class="fa-solid fa-box-archive"></i>
        </span>
        <span>Arsip Dokumen</span>
    </a>

    <a href="index.php?page=user" class="sidebar-nav-link <?= $page_sekarang == 'user' ? 'active' : '' ?>">
        <span class="sidebar-icon-box">
            <i class="fa-solid fa-user-shield"></i>
        </span>
        <span>Manajemen User</span>
    </a>

    <div class="my-3" style="border-top: 1px solid rgba(255, 255, 255, 0.08);"></div>

    <a href="index.php?page=logout" class="sidebar-nav-link text-danger" style="color: #F87171 !important;">
        <span class="sidebar-icon-box" style="color: #F87171 !important;">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
        </span>
        <span>Logout Keluar</span>
    </a>
</nav>

<!-- 3. BOTTOM USER PROFILE BADGE -->
<div class="mt-auto pt-3" style="border-top: 1px solid rgba(255, 255, 255, 0.06);">
    <div class="d-flex align-items-center p-2 rounded-3" style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.05);">
        <div class="position-relative">
            <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-sm" style="width: 34px; height: 34px; font-size: 0.8rem; background: linear-gradient(135deg, #FF2D20, #991B1B);">
                <?= $inisial_user; ?>
            </div>
            <span class="position-absolute bottom-0 end-0 p-1 bg-success border border-dark rounded-circle" style="width: 8px; height: 8px;"></span>
        </div>
        <div class="ms-2 overflow-hidden">
            <div class="fw-semibold text-white text-truncate" style="font-size: 0.82rem; line-height: 1.2;">
                <?= htmlspecialchars($nama_user_aktif); ?>
            </div>
            <div class="text-muted text-truncate" style="font-size: 0.7rem; text-transform: capitalize; color: #64748B !important;">
                <?= htmlspecialchars($role_user_aktif); ?> • Online
            </div>
        </div>
    </div>
</div>

</aside> 
<!-- Sidebar Container End -->

<!-- Main Content Area Start -->
<div class="main-content w-100">
    <header class="top-navbar">
        <div class="top-search-pill">
            <i class="fa-solid fa-magnifying-glass" style="font-size: 0.8rem;"></i>
            <input type="text" placeholder="Cari data, pegawai, atau dokumen...">
            <span class="d-none d-sm-inline-block text-muted px-1.5 py-0.5 rounded bg-white border border-slate-200" style="font-size: 0.65rem; font-family: var(--lv-font-mono);">Ctrl K</span>
        </div>
        
        <!-- WIDGET TANGGAL & JAM LIVE -->
        <div class="d-none d-lg-flex align-items-center gap-2 px-3 py-1.5 rounded-pill bg-white border shadow-xs" style="font-size: 0.8125rem; border-color: #E2E8F0;">
            <div class="d-flex align-items-center text-primary fw-medium">
                <i class="fa-regular fa-calendar-days me-1.5 text-primary"></i>
                <span id="live-widget-date">Memuat tanggal...</span>
            </div>
            <span class="text-muted opacity-40">|</span>
            <div class="d-flex align-items-center text-dark font-monospace fw-semibold">
                <i class="fa-regular fa-clock me-1.5 text-danger"></i>
                <span id="live-widget-time">00:00:00 WIB</span>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3">
            <!-- PWA INSTALL BUTTON (MUNCUL OTOMATIS SAAT BROWSER MENDUKUNG PWA INSTALL) -->
            <button id="btnPwaInstall" type="button" class="btn btn-sm btn-outline-primary d-none align-items-center gap-1.5 rounded-pill px-3 shadow-xs" title="Pasang Aplikasi SI-RT di Desktop/Laptop/HP">
                <i class="fa-solid fa-download"></i> <span class="d-none d-sm-inline fw-semibold" style="font-size: 0.78rem;">Install App</span>
            </button>

            <!-- NOTIFIKASI & LOG TRANSAKSI DROPDOWN (REAL-TIME SEMUA MENU) -->
            <?php
            $jml_unread_notif = function_exists('hitung_notifikasi_belum_dibaca') ? hitung_notifikasi_belum_dibaca($conn) : 0;
            $list_notif_top   = function_exists('ambil_notifikasi_terbaru') ? ambil_notifikasi_terbaru($conn, 8) : [];
            ?>
            <div class="dropdown" id="dropdownContainerNotif">
                <button class="btn btn-link p-2 text-muted position-relative" type="button" id="btnDropdownNotif" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" title="Notifikasi & Log Transaksi Sistem" style="text-decoration: none; border: none; background: transparent;">
                    <i class="fa-regular fa-bell" style="font-size: 1.15rem; color: #475569;"></i>
                    <span id="badgeNotifCount" class="position-absolute top-1 end-1 badge rounded-pill bg-danger d-flex align-items-center justify-content-center <?= ($jml_unread_notif > 0) ? '' : 'd-none'; ?>" style="font-size: 0.65rem; min-width: 17px; height: 17px; padding: 1px 4px; transform: translate(25%, -20%); border: 1.5px solid #FFFFFF;">
                        <?= $jml_unread_notif > 99 ? '99+' : $jml_unread_notif; ?>
                    </span>
                </button>

                <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-3 p-0" aria-labelledby="btnDropdownNotif" style="width: 380px; max-width: 92vw; z-index: 1060; border-radius: 0.85rem !important; overflow: hidden; box-shadow: 0 15px 35px -5px rgba(0,0,0,0.18), 0 5px 15px rgba(0,0,0,0.08) !important;">
                    <!-- Dropdown Header -->
                    <div class="px-3.5 py-2.5 border-bottom d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #1E293B, #0F172A); color: white;">
                        <div class="d-flex align-items-center gap-2">
                            <div class="bg-primary bg-opacity-25 text-white rounded-circle p-1.5 d-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                                <i class="fa-solid fa-bell text-warning" style="font-size: 0.85rem;"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-white" style="font-size: 0.85rem; line-height: 1.2;">Log Transaksi & Notif</div>
                                <div class="text-white-50" style="font-size: 0.68rem;">Aktivitas real-time seluruh menu</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-1.5">
                            <span id="labelUnreadBadge" class="badge bg-danger rounded-pill px-2 py-0.5 <?= ($jml_unread_notif > 0) ? '' : 'd-none'; ?>" style="font-size: 0.68rem;">
                                <span id="numUnreadText"><?= $jml_unread_notif; ?></span> Baru
                            </span>
                        </div>
                    </div>

                    <!-- Mini Action Subheader -->
                    <div class="d-flex align-items-center justify-content-between px-3 py-1.5 bg-light border-bottom" style="font-size: 0.72rem;">
                        <span class="text-muted fw-semibold">
                            <i class="fa-solid fa-clock-rotate-left me-1 text-primary"></i> 8 Aktivitas Terkini
                        </span>
                        <button type="button" class="btn btn-link p-0 text-primary fw-semibold" id="btnMarkAllRead" style="font-size: 0.72rem; text-decoration: none;">
                            <i class="fa-solid fa-check-double me-1"></i> Tandai Sudah Dibaca
                        </button>
                    </div>

                    <!-- List Konten Log Notifikasi -->
                    <div id="listNotifContainer" style="max-height: 360px; overflow-y: auto;">
                        <?php if (!empty($list_notif_top)): ?>
                            <?php foreach ($list_notif_top as $nt): ?>
                                <div class="notif-item px-3 py-2.5 border-bottom transition-all <?= ($nt['is_read'] == 0) ? 'bg-primary bg-opacity-10' : 'bg-white'; ?>" data-id="<?= $nt['id']; ?>" data-link="<?= htmlspecialchars($nt['tautan'] ?? ''); ?>" style="cursor: pointer;">
                                    <div class="d-flex align-items-start gap-2.5">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-0.5 <?= $nt['icon_info']['bg']; ?> bg-opacity-15" style="width: 32px; height: 32px; font-size: 0.85rem;">
                                            <i class="fa-solid <?= $nt['icon_info']['icon']; ?>"></i>
                                        </div>
                                        <div class="flex-grow-1 overflow-hidden">
                                            <div class="d-flex align-items-center justify-content-between gap-1 mb-0.5">
                                                <span class="fw-bold text-dark text-truncate" style="font-size: 0.78rem;">
                                                    <?= htmlspecialchars($nt['judul']); ?>
                                                </span>
                                                <span class="text-muted flex-shrink-0" style="font-size: 0.65rem;">
                                                    <?= $nt['waktu_relatif']; ?>
                                                </span>
                                            </div>
                                            <div class="text-secondary text-break mb-1" style="font-size: 0.72rem; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                                <?= htmlspecialchars($nt['pesan']); ?>
                                            </div>
                                            <div class="d-flex align-items-center justify-content-between gap-1">
                                                <span class="badge bg-light text-secondary border px-1.5 py-0.5" style="font-size: 0.65rem;">
                                                    <i class="fa-solid fa-layer-group me-1"></i><?= htmlspecialchars($nt['menu']); ?>
                                                </span>
                                                <span class="text-muted" style="font-size: 0.65rem;">
                                                    Oleh: <b><?= htmlspecialchars($nt['user_nama'] ?: 'Sistem'); ?></b>
                                                </span>
                                            </div>
                                        </div>
                                        <?php if ($nt['is_read'] == 0): ?>
                                            <span class="badge bg-primary p-1 rounded-circle flex-shrink-0 mt-2" style="width: 7px; height: 7px;"></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="p-4 text-center text-muted">
                                <i class="fa-regular fa-bell-slash fs-2 mb-2 text-secondary opacity-50"></i>
                                <div class="fw-semibold small">Belum Ada Riwayat Log Transaksi</div>
                                <div style="font-size: 0.7rem;" class="mt-1">Setiap aktivitas transaksi di aplikasi akan otomatis tersimpan di sini.</div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Dropdown Footer -->
                    <div class="p-2 border-top bg-light text-center">
                        <button type="button" class="btn btn-sm btn-primary w-100 fw-semibold py-1.5 rounded-2 shadow-xs" data-bs-toggle="modal" data-bs-target="#modalSemuaNotifikasi" style="font-size: 0.78rem;">
                            <i class="fa-solid fa-list-check me-1"></i> Buka Riwayat Lengkap Seluruh Log Transaksi
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="d-flex align-items-center ps-2 border-start" style="cursor: pointer; border-color: #E2E8F0 !important;">
                <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-sm" style="width: 34px; height: 34px; font-size: 0.8rem; background: linear-gradient(135deg, #1E293B, #0F172A);">
                    <?= $inisial_user; ?>
                </div>
                <div class="ms-2 d-none d-md-block text-start">
                    <div class="fw-bold text-dark" style="font-size: 0.825rem; line-height: 1.1;">
                        <?= htmlspecialchars($nama_user_aktif); ?>
                    </div>
                    <div class="text-muted" style="font-size: 0.7rem; text-transform: capitalize;">
                        <?= htmlspecialchars($role_user_aktif); ?>
                    </div>
                </div>
                <i class="fa-solid fa-chevron-down ms-2 text-muted" style="font-size: 0.7rem;"></i>
            </div>
        </div>
    </header>
    
    <!-- MODAL RIWAYAT LENGKAP SELURUH LOG TRANSAKSI -->
    <div class="modal fade" id="modalSemuaNotifikasi" tabindex="-1" aria-labelledby="modalSemuaNotifikasiLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 1rem; overflow: hidden;">
                <!-- Header Modal -->
                <div class="modal-header border-bottom py-3 px-4" style="background: linear-gradient(135deg, #1E293B, #0F172A); color: white;">
                    <div class="d-flex align-items-center gap-2.5">
                        <div class="bg-primary bg-opacity-25 text-white rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="fa-solid fa-list-check text-warning fs-6"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-white fs-6 mb-0" id="modalSemuaNotifikasiLabel">Riwayat Seluruh Log Transaksi Sistem</h5>
                            <span class="text-white-50" style="font-size: 0.75rem;">Mencatat rekam jejak setiap aktivitas transaksi di seluruh menu aplikasi SI-RT</span>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- Body Modal -->
                <div class="modal-body p-3 p-md-4" style="background-color: #F8FAFC;">
                    <!-- Filter Bar -->
                    <div class="card border rounded-3 p-3 mb-3 bg-white shadow-xs">
                        <div class="row g-2.5 align-items-center">
                            <!-- Pencarian -->
                            <div class="col-12 col-md-4">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                                    <input type="text" id="inputCariLogAll" class="form-control border-start-0 ps-0" placeholder="Cari aktivitas, judul, user...">
                                </div>
                            </div>
                            <!-- Filter Menu -->
                            <div class="col-6 col-md-3">
                                <select id="filterMenuLogAll" class="form-select form-select-sm">
                                    <option value="semua">Semua Menu (Transaksi)</option>
                                    <option value="Master Stok">Master Stok Barang</option>
                                    <option value="Mutasi Barang">Mutasi Barang (Masuk/Keluar)</option>
                                    <option value="Permintaan Barang">Permintaan Barang</option>
                                    <option value="Persetujuan">Persetujuan (ACC)</option>
                                    <option value="RAB Pengadaan">RAB Pengadaan</option>
                                    <option value="Serah Terima Vendor">Serah Terima Vendor</option>
                                    <option value="BAST Internal">BAST Internal</option>
                                    <option value="Master Pegawai">Master Pegawai</option>
                                    <option value="Arsip Dokumen">Arsip Dokumen</option>
                                    <option value="Manajemen User">Manajemen User</option>
                                    <option value="Autentikasi">Autentikasi (Login/Logout)</option>
                                </select>
                            </div>
                            <!-- Filter Tipe Status -->
                            <div class="col-6 col-md-2">
                                <select id="filterTipeLogAll" class="form-select form-select-sm">
                                    <option value="semua">Semua Status</option>
                                    <option value="success">Sukses (Tambah/ACC)</option>
                                    <option value="info">Info / Edit</option>
                                    <option value="warning">Peringatan / Pending</option>
                                    <option value="danger">Hapus / Batal</option>
                                    <option value="primary">Penyesuaian / Restok</option>
                                </select>
                            </div>
                            <!-- Filter Tanggal -->
                            <div class="col-8 col-md-2">
                                <input type="date" id="filterTanggalLogAll" class="form-control form-control-sm" title="Filter Tanggal Transaksi">
                            </div>
                            <!-- Reset Button -->
                            <div class="col-4 col-md-1 text-end">
                                <button type="button" id="btnResetFilterLog" class="btn btn-sm btn-outline-secondary w-100" title="Reset Filter">
                                    <i class="fa-solid fa-rotate-left"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Counter & Info Status -->
                    <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-2 px-1">
                        <span class="text-muted small" style="font-size: 0.75rem;">
                            Menampilkan <b id="logCountDisplay" class="text-dark">0</b> riwayat transaksi
                        </span>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2.5 rounded-2" id="btnModalMarkAllRead" style="font-size: 0.75rem;">
                                <i class="fa-solid fa-check-double me-1"></i> Tandai Semua Sudah Dibaca
                            </button>
                            <?php if ($role_user_aktif === 'admin'): ?>
                                <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2.5 rounded-2" id="btnModalClearAllLogs" style="font-size: 0.75rem;">
                                    <i class="fa-solid fa-trash-can me-1"></i> Bersihkan Seluruh Log
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Tabel Log Transaksi -->
                    <div class="card border rounded-3 bg-white shadow-xs overflow-hidden">
                        <div class="table-responsive" style="max-height: 480px;">
                            <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
                                <thead class="table-light sticky-top">
                                    <tr style="background-color: #F1F5F9;">
                                        <th style="width: 45px;" class="text-center">No</th>
                                        <th style="width: 140px;">Waktu & Tanggal</th>
                                        <th style="width: 150px;">Menu & Aksi</th>
                                        <th>Judul & Rincian Transaksi</th>
                                        <th style="width: 150px;">Pelaku (User)</th>
                                        <th style="width: 70px;" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyLogAll">
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            <i class="fa-solid fa-spinner fa-spin me-2"></i> Memuat log transaksi...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Footer Modal -->
                <div class="modal-footer py-2.5 px-4 bg-white border-top d-flex justify-content-between align-items-center">
                    <span class="text-muted small" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-shield-halved text-success me-1"></i> Sistem Audit Log Otomatis Terenkripsi & Konsisten
                    </span>
                    <button type="button" class="btn btn-sm btn-secondary px-3.5 py-1.5 rounded-2" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT SISTEM NOTIFIKASI & LOG TRANSAKSI REAL-TIME -->
    <script>
    document.addEventListener("DOMContentLoaded", function () {
        const notifBadge     = document.getElementById('badgeNotifCount');
        const notifLabel     = document.getElementById('labelUnreadBadge');
        const notifUnreadTxt = document.getElementById('numUnreadText');
        const notifListCont  = document.getElementById('listNotifContainer');
        const btnMarkAll     = document.getElementById('btnMarkAllRead');
        const btnModalMarkAll= document.getElementById('btnModalMarkAllRead');
        const btnClearAll    = document.getElementById('btnModalClearAllLogs');

        // 1. Fungsi Update Tampilan Badge & List Dropdown
        function updateNotifUI(unreadCount, dataList) {
            if (notifBadge && notifLabel && notifUnreadTxt) {
                if (unreadCount > 0) {
                    notifBadge.innerText = unreadCount > 99 ? '99+' : unreadCount;
                    notifBadge.classList.remove('d-none');
                    notifLabel.classList.remove('d-none');
                    notifUnreadTxt.innerText = unreadCount;
                } else {
                    notifBadge.classList.add('d-none');
                    notifLabel.classList.add('d-none');
                    notifUnreadTxt.innerText = '0';
                }
            }

            if (dataList && notifListCont) {
                if (dataList.length === 0) {
                    notifListCont.innerHTML = `
                        <div class="p-4 text-center text-muted">
                            <i class="fa-regular fa-bell-slash fs-2 mb-2 text-secondary opacity-50"></i>
                            <div class="fw-semibold small">Belum Ada Riwayat Log Transaksi</div>
                            <div style="font-size: 0.7rem;" class="mt-1">Setiap aktivitas transaksi di aplikasi akan otomatis tersimpan di sini.</div>
                        </div>`;
                    return;
                }

                let html = '';
                dataList.forEach(function (nt) {
                    let isUnread = parseInt(nt.is_read) === 0;
                    let bgClass = isUnread ? 'bg-primary bg-opacity-10' : 'bg-white';
                    let link = nt.tautan || '';
                    let unreadDot = isUnread ? '<span class="badge bg-primary p-1 rounded-circle flex-shrink-0 mt-2" style="width: 7px; height: 7px;"></span>' : '';

                    html += `
                        <div class="notif-item px-3 py-2.5 border-bottom transition-all ${bgClass}" data-id="${nt.id}" data-link="${escapeHtml(link)}" style="cursor: pointer;">
                            <div class="d-flex align-items-start gap-2.5">
                                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-0.5 ${nt.icon_info.bg} bg-opacity-15" style="width: 32px; height: 32px; font-size: 0.85rem;">
                                    <i class="fa-solid ${nt.icon_info.icon}"></i>
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <div class="d-flex align-items-center justify-content-between gap-1 mb-0.5">
                                        <span class="fw-bold text-dark text-truncate" style="font-size: 0.78rem;">
                                            ${escapeHtml(nt.judul)}
                                        </span>
                                        <span class="text-muted flex-shrink-0" style="font-size: 0.65rem;">
                                            ${nt.waktu_relatif}
                                        </span>
                                    </div>
                                    <div class="text-secondary text-break mb-1" style="font-size: 0.72rem; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                        ${escapeHtml(nt.pesan)}
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between gap-1">
                                        <span class="badge bg-light text-secondary border px-1.5 py-0.5" style="font-size: 0.65rem;">
                                            <i class="fa-solid fa-layer-group me-1"></i>${escapeHtml(nt.menu)}
                                        </span>
                                        <span class="text-muted" style="font-size: 0.65rem;">
                                            Oleh: <b>${escapeHtml(nt.user_nama || 'Sistem')}</b>
                                        </span>
                                    </div>
                                </div>
                                ${unreadDot}
                            </div>
                        </div>`;
                });
                notifListCont.innerHTML = html;
            }
        }

        // 2. Klik Item Notifikasi -> Tandai Dibaca & Buka Link
        document.addEventListener('click', function (e) {
            const item = e.target.closest('.notif-item');
            if (item) {
                const id = item.getAttribute('data-id');
                const link = item.getAttribute('data-link');

                if (id) {
                    fetch('config/notifikasi_ajax.php?action=mark_read&id=' + encodeURIComponent(id))
                        .then(r => r.json())
                        .then(res => {
                            if (res.status === 'success') {
                                item.classList.remove('bg-primary', 'bg-opacity-10');
                                item.classList.add('bg-white');
                                const dot = item.querySelector('.badge.bg-primary.rounded-circle');
                                if (dot) dot.remove();
                                updateNotifUI(res.unread, null);
                            }
                        })
                        .catch(() => {});
                }

                if (link && link.trim() !== '') {
                    window.location.href = link;
                }
            }
        });

        // 3. Tombol Tandai Semua Sudah Dibaca
        function markAllRead() {
            fetch('config/notifikasi_ajax.php?action=mark_all_read')
                .then(r => r.json())
                .then(res => {
                    if (res.status === 'success') {
                        updateNotifUI(0, null);
                        document.querySelectorAll('.notif-item').forEach(el => {
                            el.classList.remove('bg-primary', 'bg-opacity-10');
                            el.classList.add('bg-white');
                            const dot = el.querySelector('.badge.bg-primary.rounded-circle');
                            if (dot) dot.remove();
                        });
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: 'Berhasil!',
                                text: 'Semua notifikasi telah ditandai sudah dibaca.',
                                showConfirmButton: false,
                                timer: 2500
                            });
                        }
                    }
                })
                .catch(() => {});
        }

        if (btnMarkAll) btnMarkAll.addEventListener('click', markAllRead);
        if (btnModalMarkAll) btnModalMarkAll.addEventListener('click', markAllRead);

        // 4. Polling Real-time setiap 45 detik
        setInterval(function () {
            fetch('config/notifikasi_ajax.php?action=get_latest&limit=8')
                .then(r => r.json())
                .then(res => {
                    if (res.status === 'success') {
                        updateNotifUI(res.unread, res.data);
                    }
                })
                .catch(() => {});
        }, 45000);

        // 5. Logika Modal Riwayat Lengkap Seluruh Log
        const modalEl = document.getElementById('modalSemuaNotifikasi');
        const inputSearch = document.getElementById('inputCariLogAll');
        const filterMenu  = document.getElementById('filterMenuLogAll');
        const filterTipe  = document.getElementById('filterTipeLogAll');
        const filterDate  = document.getElementById('filterTanggalLogAll');
        const btnReset    = document.getElementById('btnResetFilterLog');
        const tbodyLog    = document.getElementById('tbodyLogAll');
        const logCountDsp = document.getElementById('logCountDisplay');

        function loadAllLogs() {
            if (!tbodyLog) return;
            tbodyLog.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i> Memuat log aktivitas...</td></tr>`;

            const s = inputSearch ? inputSearch.value.trim() : '';
            const m = filterMenu ? filterMenu.value : 'semua';
            const t = filterTipe ? filterTipe.value : 'semua';
            const d = filterDate ? filterDate.value : '';

            const url = `config/notifikasi_ajax.php?action=get_all&search=${encodeURIComponent(s)}&menu=${encodeURIComponent(m)}&tipe=${encodeURIComponent(t)}&date=${encodeURIComponent(d)}&limit=150`;

            fetch(url)
                .then(r => r.json())
                .then(res => {
                    if (res.status === 'success') {
                        if (logCountDsp) logCountDsp.innerText = res.total;
                        if (res.data.length === 0) {
                            tbodyLog.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted"><i class="fa-solid fa-box-open fs-3 mb-2 text-secondary opacity-50 d-block"></i>Tidak ada riwayat log transaksi yang cocok dengan kriteria filter.</td></tr>`;
                            return;
                        }

                        let rowsHtml = '';
                        let no = 1;
                        res.data.forEach(function (it) {
                            let linkBtn = it.tautan 
                                ? `<a href="${escapeHtml(it.tautan)}" class="btn btn-sm btn-outline-primary py-0.5 px-2 rounded-2" title="Buka Menu Terkait"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>` 
                                : `<span class="text-muted small">-</span>`;

                            let badgeTipe = `<span class="badge ${it.icon_info.bg} bg-opacity-15 border border-${it.tipe} px-2 py-0.5 rounded-pill" style="font-size: 0.7rem;"><i class="fa-solid ${it.icon_info.icon} me-1"></i>${escapeHtml(it.aksi)}</span>`;
                            let badgeMenu = `<span class="badge bg-light text-dark border px-2 py-0.5 rounded-pill" style="font-size: 0.7rem;"><i class="fa-solid fa-layer-group me-1 text-primary"></i>${escapeHtml(it.menu)}</span>`;

                            rowsHtml += `
                                <tr class="${parseInt(it.is_read) === 0 ? 'table-active' : ''}">
                                    <td class="text-center text-muted fw-bold">${no++}</td>
                                    <td>
                                        <div class="fw-semibold text-dark" style="font-size: 0.78rem;">${it.tanggal_format}</div>
                                        <div class="text-muted" style="font-size: 0.68rem;">${it.waktu_relatif}</div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            <div>${badgeMenu}</div>
                                            <div>${badgeTipe}</div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark mb-0.5" style="font-size: 0.8125rem;">${escapeHtml(it.judul)}</div>
                                        <div class="text-muted text-break" style="font-size: 0.75rem; line-height: 1.35;">${escapeHtml(it.pesan)}</div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark" style="font-size: 0.78rem;"><i class="fa-solid fa-user me-1 text-secondary"></i>${escapeHtml(it.user_nama || 'Sistem')}</div>
                                        <div class="text-muted" style="font-size: 0.68rem; text-transform: capitalize;">Role: ${escapeHtml(it.user_role || 'admin')}</div>
                                    </td>
                                    <td class="text-center">
                                        ${linkBtn}
                                    </td>
                                </tr>`;
                        });
                        tbodyLog.innerHTML = rowsHtml;
                    }
                })
                .catch(err => {
                    tbodyLog.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-danger">Gagal memuat data log.</td></tr>`;
                });
        }

        if (modalEl) {
            modalEl.addEventListener('show.bs.modal', function () {
                loadAllLogs();
            });
        }

        let debounceTimer;
        if (inputSearch) {
            inputSearch.addEventListener('input', function () {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(loadAllLogs, 300);
            });
        }
        if (filterMenu) filterMenu.addEventListener('change', loadAllLogs);
        if (filterTipe) filterTipe.addEventListener('change', loadAllLogs);
        if (filterDate) filterDate.addEventListener('change', loadAllLogs);

        if (btnReset) {
            btnReset.addEventListener('click', function () {
                if (inputSearch) inputSearch.value = '';
                if (filterMenu) filterMenu.value = 'semua';
                if (filterTipe) filterTipe.value = 'semua';
                if (filterDate) filterDate.value = '';
                loadAllLogs();
            });
        }

        // 6. Tombol Bersihkan Seluruh Log (Admin Only)
        if (btnClearAll) {
            btnClearAll.addEventListener('click', function () {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Bersihkan Seluruh Riwayat Log?',
                        text: 'Semua rekam jejak transaksi notifikasi akan dikosongkan secara permanen.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#EF4444',
                        cancelButtonColor: '#6B7280',
                        confirmButtonText: '<i class="fa-solid fa-trash-can me-1"></i> Ya, Bersihkan Seluruhnya!',
                        cancelButtonText: 'Batal',
                        reverseButtons: true
                    }).then((result) => {
                        if (result.isConfirmed) {
                            fetch('config/notifikasi_ajax.php?action=clear_all')
                                .then(r => r.json())
                                .then(res => {
                                    if (res.status === 'success') {
                                        loadAllLogs();
                                        updateNotifUI(0, []);
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Berhasil Dibersihkan!',
                                            text: res.message,
                                            timer: 2000,
                                            showConfirmButton: false
                                        });
                                    } else {
                                        Swal.fire('Gagal!', res.message, 'error');
                                    }
                                });
                        }
                    });
                }
            });
        }

        function escapeHtml(text) {
            if (!text) return '';
            let d = document.createElement('div');
            d.innerText = text;
            return d.innerHTML;
        }
    });
    </script>
    
    <div class="p-4 min-vh-100" style="background-color: #F8FAFC;">
