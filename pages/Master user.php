<?php
$pesan = "";

// ==========================================
// 1. LOGIKA HAPUS USER
// ==========================================
if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    try {
        $q_u_info = mysqli_query($conn, "SELECT username, nama_lengkap FROM users WHERE id = '$id_hapus'");
        $d_u_info = mysqli_fetch_assoc($q_u_info);
        $user_del_name = $d_u_info['username'] ?? "ID $id_hapus";

        mysqli_query($conn, "DELETE FROM users WHERE id = '$id_hapus'");

        if (function_exists('catat_log')) {
            catat_log($conn, 'User Akun Dihapus', "Akun pengguna '$user_del_name' berhasil dihapus dari sistem.", 'danger', 'Manajemen User', 'HAPUS', 'index.php?page=user');
        }
        $_SESSION['swal_flash'] = ['type' => 'success', 'title' => 'Berhasil!', 'text' => 'Data user berhasil dihapus!']; header("Location: index.php?page=user"); exit;
    } catch (Exception $e) {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal menghapus user: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}

// ==========================================
// 2. LOGIKA TAMBAH USER BARU
// ==========================================
if (isset($_POST['simpan_user'])) {
    $nama     = mysqli_real_escape_string($conn, $_POST['nama_lengkap'] ?? '');
    $username = mysqli_real_escape_string($conn, $_POST['username'] ?? '');
    $role     = mysqli_real_escape_string($conn, $_POST['role'] ?? 'admin');
    $password = md5($_POST['password']); 

    try {
        mysqli_query($conn, "INSERT INTO users (nama_lengkap, username, password, role) VALUES ('$nama', '$username', '$password', '$role')");
        if (function_exists('catat_log')) {
            catat_log($conn, 'User Baru Ditambahkan', "User akun baru '$username' ($nama, Role: $role) berhasil didaftarkan.", 'success', 'Manajemen User', 'TAMBAH', 'index.php?page=user');
        }
        $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3'>User <b>$username</b> berhasil ditambahkan! <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'><strong>Gagal!</strong> Username <b>$username</b> sudah digunakan. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        } else {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal menyimpan: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        }
    }
}

// ==========================================
// 3. LOGIKA EDIT USER
// ==========================================
if (isset($_POST['edit_user'])) {
    $id_edit  = mysqli_real_escape_string($conn, $_POST['id_user']);
    $nama     = mysqli_real_escape_string($conn, $_POST['nama_lengkap'] ?? '');
    $username = mysqli_real_escape_string($conn, $_POST['username'] ?? '');
    $role     = mysqli_real_escape_string($conn, $_POST['role'] ?? 'admin');
    
    // Jika password diisi, maka update password. Jika kosong, biarkan password lama.
    if (!empty($_POST['password'])) {
        $password = md5($_POST['password']);
        $query_edit = "UPDATE users SET nama_lengkap='$nama', username='$username', role='$role', password='$password' WHERE id='$id_edit'";
    } else {
        $query_edit = "UPDATE users SET nama_lengkap='$nama', username='$username', role='$role' WHERE id='$id_edit'";
    }

    try {
        mysqli_query($conn, $query_edit);
        if (function_exists('catat_log')) {
            catat_log($conn, 'User Akun Diperbarui', "User akun '$username' (ID: $id_edit, Role: $role) berhasil diperbarui.", 'info', 'Manajemen User', 'EDIT', 'index.php?page=user');
        }
        $pesan = "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3'>Data user berhasil diperbarui! <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'><strong>Gagal!</strong> Username <b>$username</b> sudah digunakan. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        } else {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3'>Gagal update: " . $e->getMessage() . " <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        }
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
    .lv-badge { padding: 0.25rem 0.75rem; border-radius: 9999px; font-weight: 600; font-size: 0.75rem; display: inline-flex; align-items: center;}
    .lv-input { border-radius: 0.375rem; border: 1px solid #D1D5DB; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); font-size: 0.875rem; padding: 0.5rem 0.75rem; width: 100%; }
    .lv-input:focus { border-color: #6366F1; box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2); outline: none; }
    .lv-action-btn { color: #9CA3AF; transition: color 0.2s; padding: 0.25rem; background: none; border: none; }
    .lv-action-btn:hover { color: #111827; }
    .lv-action-btn.edit:hover { color: #F59E0B; }
    .lv-action-btn.delete:hover { color: #EF4444; }
    .modal-content.lv-modal { border-radius: 1rem; border: none; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); overflow: hidden; }
    .lv-modal-header { background-color: #ffffff; border-bottom: 1px solid #E5E7EB; padding: 1.25rem 1.5rem; }
    .lv-modal-footer { background-color: #F9FAFB; border-top: 1px solid #E5E7EB; padding: 1rem 1.5rem; }
</style>

<div class="container-fluid py-4 px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold m-0" style="color: #111827; font-size: 1.5rem;">Manajemen User</h3>
            <p class="mt-1 mb-0" style="color: #6B7280; font-size: 0.875rem;">Kelola hak akses dan akun administrator sistem.</p>
        </div>
        <button type="button" class="lv-btn-dark d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
            <i data-feather="user-plus" class="me-2" style="width: 16px;"></i> Tambah User Baru
        </button>
    </div>

    <?= $pesan; ?>

    <div class="card lv-card bg-white mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-borderless align-middle mb-0">
                    <thead class="lv-thead">
                        <tr>
                            <th class="ps-4">No</th>
                            <th>Nama Lengkap</th>
                            <th>Username</th>
                            <th>Role Akses</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="lv-tbody">
                        <?php
                        $no = 1;
                        $tampil = mysqli_query($conn, "SELECT * FROM users ORDER BY id DESC");
                        while($data = mysqli_fetch_array($tampil)):
                            
                            // === LOGIKA PENGAMAN (FALLBACK) UNTUK DATA LAMA ===
                            $nama_user = !empty($data['nama_lengkap']) ? $data['nama_lengkap'] : 'Administrator';
                            $role_user = !empty($data['role']) ? $data['role'] : 'admin';
                            
                            // Mengambil 2 huruf pertama untuk ikon bulat
                            $inisial = strtoupper(substr($nama_user, 0, 2));
                            $badge_color = ($role_user == 'admin') ? 'bg-primary text-primary border-primary' : 'bg-secondary text-secondary border-secondary';
                        ?>
                        <tr>
                            <td class="ps-4 text-muted"><?= $no++; ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-light text-dark rounded-circle d-flex align-items-center justify-content-center fw-bold me-3" style="width: 36px; height: 36px; font-size: 0.85rem; border: 1px solid #E5E7EB;">
                                        <?= $inisial; ?>
                                    </div>
                                    <div class="fw-semibold" style="color: #111827;"><?= htmlspecialchars($nama_user); ?></div>
                                </div>
                            </td>
                            <td><span style="font-family: monospace; color: #4B5563;">@<?= htmlspecialchars($data['username']); ?></span></td>
                            <td>
                                <span class="lv-badge border bg-opacity-10 <?= $badge_color; ?>">
                                    <?= ucfirst($role_user); ?>
                                </span>
                            </td>
                            <td class="text-end pe-4 text-nowrap">
                                <div class="btn-action-group justify-content-end">
                                    <button type="button" class="btn-action-pill btn-action-edit" title="Edit Data User" data-bs-toggle="modal" data-bs-target="#modalEditUser<?= $data['id']; ?>">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <a href="index.php?page=user&hapus=<?= $data['id']; ?>" class="btn-action-pill btn-action-delete" title="Hapus User" onclick="return confirm('Yakin ingin menghapus user <?= $data['username']; ?>?');">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>

                        <div class="modal fade" id="modalEditUser<?= $data['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content lv-modal">
                                    <div class="lv-modal-header d-flex justify-content-between align-items-center">
                                        <h5 class="modal-title fw-bold m-0" style="color: #111827; font-size: 1.125rem;">Edit Detail User</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
                                    </div>
                                    <form method="POST" action="">
                                        <div class="modal-body p-4" style="background-color: #ffffff;">
                                            <input type="hidden" name="id_user" value="<?= $data['id']; ?>">
                                            
                                            <div class="mb-3">
                                                <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Nama Lengkap</label>
                                                <input type="text" name="nama_lengkap" class="form-control lv-input" value="<?= htmlspecialchars($nama_user); ?>" required>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Username</label>
                                                <input type="text" name="username" class="form-control lv-input" value="<?= htmlspecialchars($data['username']); ?>" required>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Role Akses</label>
                                                <select name="role" class="form-select lv-input" required>
                                                    <option value="admin" <?= ($role_user == 'admin') ? 'selected' : ''; ?>>Admin</option>
                                                    <option value="staff" <?= ($role_user == 'staff') ? 'selected' : ''; ?>>Staff Biasa</option>
                                                </select>
                                            </div>

                                            <div class="mb-1">
                                                <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Password Baru</label>
                                                <input type="password" name="password" class="form-control lv-input" placeholder="Kosongkan jika tidak ingin mengubah password">
                                            </div>
                                        </div>
                                        <div class="lv-modal-footer d-flex justify-content-end gap-2">
                                            <button type="button" class="lv-btn-outline m-0" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="edit_user" class="lv-btn-dark m-0">Update Data</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambahUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content lv-modal">
            <div class="lv-modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title fw-bold m-0" style="color: #111827; font-size: 1.125rem;">Tambah User Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4" style="background-color: #ffffff;">
                    <div class="mb-3">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" class="form-control lv-input" placeholder="Nama lengkap user" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Username</label>
                        <input type="text" name="username" class="form-control lv-input" placeholder="Contoh: admin123" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Role Akses</label>
                        <select name="role" class="form-select lv-input" required>
                            <option value="admin">Admin</option>
                            <option value="staff">Staff Biasa</option>
                        </select>
                    </div>

                    <div class="mb-1">
                        <label class="form-label fw-medium" style="color: #374151; font-size: 0.875rem;">Password</label>
                        <input type="password" name="password" class="form-control lv-input" placeholder="••••••••" required>
                    </div>
                </div>
                <div class="lv-modal-footer d-flex justify-content-end gap-2">
                    <button type="button" class="lv-btn-outline m-0" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="simpan_user" class="lv-btn-dark m-0">Simpan User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    if(typeof feather !== 'undefined') {
        feather.replace();
    }
</script>