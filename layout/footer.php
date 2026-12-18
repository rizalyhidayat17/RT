<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    /* Styling Custom SweetAlert2 agar Senada dengan Desain Laravel 11 / Filament 3 */
    .swal2-popup.swal2-toast {
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif !important;
        border-radius: 0.75rem !important;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.05) !important;
        border: 1px solid #E5E7EB !important;
        padding: 0.85rem 1.15rem !important;
    }
    .swal2-popup.swal2-modal {
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif !important;
        border-radius: 1rem !important;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15) !important;
        border: 1px solid #E5E7EB !important;
        padding: 1.5rem !important;
    }
    .swal2-title {
        font-size: 1rem !important;
        font-weight: 700 !important;
        color: #111827 !important;
    }
    .swal2-html-container {
        font-size: 0.875rem !important;
        color: #4B5563 !important;
        margin-top: 0.35rem !important;
    }
    .swal2-timer-progress-bar {
        background: rgba(99, 102, 241, 0.6) !important;
    }
</style>

<script>
    // Inisialisasi Feather Icons & Lucide Icons di seluruh halaman (Laravel Modern Vector Icons)
    document.addEventListener("DOMContentLoaded", function () {
        if (typeof feather !== 'undefined') {
            feather.replace();
        }
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        // Aktifkan Bootstrap Tooltip untuk tombol aksi modern
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl, {
                delay: { "show": 200, "hide": 100 }
            });
        });

        // =========================================================================
        // SISTEM NOTIFIKASI JS MODERN (SWEETALERT2) OTOMATIS DI SEMUA MENU
        // =========================================================================
        // Deteksi alert bootstrap di halaman (.alert-success, .alert-danger, .alert-warning)
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alertEl) {
            if (alertEl.getAttribute('data-swal-processed')) return;
            alertEl.setAttribute('data-swal-processed', 'true');

            let iconType = 'info';
            let titleText = 'Pemberitahuan';
            
            if (alertEl.classList.contains('alert-success')) {
                iconType = 'success';
                titleText = 'Transaksi Berhasil!';
            } else if (alertEl.classList.contains('alert-danger')) {
                iconType = 'error';
                titleText = 'Transaksi Gagal!';
            } else if (alertEl.classList.contains('alert-warning')) {
                iconType = 'warning';
                titleText = 'Peringatan!';
            }

            // Ambil teks pesan tanpa tombol close
            let clone = alertEl.cloneNode(true);
            let btnClose = clone.querySelector('.btn-close');
            if (btnClose) btnClose.remove();
            
            let messageText = clone.innerText.trim();
            // Buang prefix judul tebal jika ada
            messageText = messageText.replace(/^(Berhasil!|Gagal!|Peringatan!|Sukses!)\s*/i, '');

            if (messageText.length > 0) {
                // Tampilkan Toast SweetAlert2 animasi di pojok kanan atas
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 4000,
                    timerProgressBar: true,
                    didOpen: (toast) => {
                        toast.addEventListener('mouseenter', Swal.stopTimer);
                        toast.addEventListener('mouseleave', Swal.resumeTimer);
                    }
                });

                Toast.fire({
                    icon: iconType,
                    title: titleText,
                    text: messageText
                });
            }
        });

        // =========================================================================
        // MODAL KONFIRMASI HAPUS ELEGAN DENGAN SWEETALERT2
        // =========================================================================
        // Otomatis ubah semua tombol hapus (yang memiliki onclick confirm) menjadi SweetAlert dialog
        document.querySelectorAll('a[onclick*="confirm"], button[onclick*="confirm"]').forEach(function(btn) {
            const originalOnclick = btn.getAttribute('onclick');
            // Ekstrak pesan teks konfirmasi
            const match = originalOnclick.match(/confirm\(['"](.*?)['"]\)/);
            const confirmMsg = match ? match[1] : 'Apakah Anda yakin ingin menghapus data ini?';

            // Hapus onclick bawaan browser
            btn.removeAttribute('onclick');

            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const targetUrl = btn.getAttribute('href');
                const isFormSubmit = btn.getAttribute('type') === 'submit';

                Swal.fire({
                    title: 'Konfirmasi Tindakan',
                    text: confirmMsg,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#EF4444',
                    cancelButtonColor: '#6B7280',
                    confirmButtonText: '<i class="fa-solid fa-trash-can me-1"></i> Ya, Lanjutkan!',
                    cancelButtonText: 'Batal',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        if (targetUrl && targetUrl !== '#' && !targetUrl.startsWith('javascript:')) {
                            window.location.href = targetUrl;
                        } else if (isFormSubmit && btn.form) {
                            btn.form.submit();
                        }
                    }
                });
            });
        });
    });

    // Jalankan ulang icon loader setiap modal dibuka
    document.addEventListener('shown.bs.modal', function () {
        if (typeof feather !== 'undefined') {
            feather.replace();
        }
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });

    // Helper JS Global untuk memicu Notifikasi Toast dari mana saja
    window.showToast = function (icon, title, message) {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: icon || 'success',
            title: title || 'Berhasil!',
            text: message || '',
            showConfirmButton: false,
            timer: 3500,
            timerProgressBar: true
        });
    };

    // =========================================================================
    // JAM & TANGGAL DIGITAL LIVE REAL-TIME (WIB)
    // =========================================================================
    function updateLiveClock() {
        const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        const now = new Date();
        const day = days[now.getDay()];
        const date = now.getDate();
        const month = months[now.getMonth()];
        const year = now.getFullYear();

        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');

        const dateElem = document.getElementById('live-widget-date');
        const timeElem = document.getElementById('live-widget-time');

        if (dateElem) dateElem.innerText = day + ', ' + date + ' ' + month + ' ' + year;
        if (timeElem) timeElem.innerText = hours + ':' + minutes + ':' + seconds + ' WIB';
    }
    updateLiveClock();
    setInterval(updateLiveClock, 1000);
</script>

<!-- PWA Service Worker Registration & Install Prompt -->
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function() {
            navigator.serviceWorker.register('sw.js')
                .then(function(reg) {
                    console.log('[PWA] Service Worker terdaftar dengan scope:', reg.scope);
                })
                .catch(function(err) {
                    console.warn('[PWA] Pendaftaran Service Worker gagal:', err);
                });
        });
    }

    let pwaDeferredPrompt = null;
    window.addEventListener('beforeinstallprompt', function(e) {
        e.preventDefault();
        pwaDeferredPrompt = e;
        const installBtn = document.getElementById('btnPwaInstall');
        if (installBtn) {
            installBtn.classList.remove('d-none');
            installBtn.classList.add('d-inline-flex');
            installBtn.addEventListener('click', async function() {
                if (pwaDeferredPrompt) {
                    pwaDeferredPrompt.prompt();
                    const { outcome } = await pwaDeferredPrompt.userChoice;
                    console.log('[PWA] User response:', outcome);
                    pwaDeferredPrompt = null;
                    installBtn.classList.add('d-none');
                    installBtn.classList.remove('d-inline-flex');
                }
            });
        }
    });

    window.addEventListener('appinstalled', function() {
        console.log('[PWA] Aplikasi SI-RT berhasil dipasang di perangkat!');
        const installBtn = document.getElementById('btnPwaInstall');
        if (installBtn) {
            installBtn.classList.add('d-none');
            installBtn.classList.remove('d-inline-flex');
        }
    });
</script>

<?php if (isset($_SESSION['swal_flash'])): ?>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: '<?= $_SESSION['swal_flash']['type']; ?>',
            title: '<?= addslashes($_SESSION['swal_flash']['title']); ?>',
            text: '<?= addslashes($_SESSION['swal_flash']['text']); ?>',
            showConfirmButton: false,
            timer: 4000,
            timerProgressBar: true
        });
    });
</script>
<?php unset($_SESSION['swal_flash']); ?>
<?php endif; ?>

</body>
</html>
