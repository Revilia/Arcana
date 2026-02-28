<?php
require_once 'config/config.php';
requireRole(['admin', 'gudang']);

require_once 'models/buku.php';
require_once 'models/Kategoribuku.php';

$database = new Database();
$db = $database->getConnection();

$buku = new buku($db);
$kategori = new Kategoribuku($db);

$message = '';
$message_type = '';

// Create uploads directory if not exists
$upload_dir = 'assets/img/buku/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Function to handle image upload
function uploadGambar($file, $upload_dir) {
    if ($file['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file['type'], $allowed_types)) {
            return ['success' => false, 'message' => 'Tipe file tidak diizinkan. Gunakan JPG, PNG, GIF, atau WEBP.'];
        }
        
        $max_size = 2 * 1024 * 1024; // 2MB
        if ($file['size'] > $max_size) {
            return ['success' => false, 'message' => 'Ukuran file terlalu besar. Maksimal 2MB.'];
        }
        
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'buku_' . time() . '_' . uniqid() . '.' . $ext;
        $filepath = $upload_dir . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            return ['success' => true, 'filename' => $filename];
        }
    }
    return ['success' => false, 'message' => 'Gagal mengupload gambar.'];
}

// Handle form submission
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $buku->kode_buku = sanitizeInput($_POST['kode_buku']);
                $buku->nama_buku = sanitizeInput($_POST['nama_buku']);
                $buku->kategori_id = sanitizeInput($_POST['kategori_id']);
                $buku->satuan = sanitizeInput($_POST['satuan']);
                $buku->harga_beli = sanitizeInput($_POST['harga_beli']);
                $buku->harga_jual = sanitizeInput($_POST['harga_jual']);
                $buku->stok = sanitizeInput($_POST['stok']);
                $buku->stok_minimum = sanitizeInput($_POST['stok_minimum']);
                $buku->tanggal_rilis = sanitizeInput($_POST['tanggal_rilis']);
                $buku->deskripsi = sanitizeInput($_POST['deskripsi']);
                $buku->gambar = '';

                // Handle image upload
                if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $upload_result = uploadGambar($_FILES['gambar'], $upload_dir);
                    if ($upload_result['success']) {
                        $buku->gambar = $upload_result['filename'];
                    } else {
                        $message = $upload_result['message'];
                        $message_type = 'error';
                        break;
                    }
                }

                if ($buku->create()) {
                    $message = 'Data buku berhasil ditambahkan!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menambahkan data buku!';
                    $message_type = 'error';
                }
                break;

            case 'update':
                $buku->id = sanitizeInput($_POST['id']);
                $buku->kode_buku = sanitizeInput($_POST['kode_buku']);
                $buku->nama_buku = sanitizeInput($_POST['nama_buku']);
                $buku->kategori_id = sanitizeInput($_POST['kategori_id']);
                $buku->satuan = sanitizeInput($_POST['satuan']);
                $buku->harga_beli = sanitizeInput($_POST['harga_beli']);
                $buku->harga_jual = sanitizeInput($_POST['harga_jual']);
                $buku->stok = sanitizeInput($_POST['stok']);
                $buku->stok_minimum = sanitizeInput($_POST['stok_minimum']);
                $buku->tanggal_rilis = sanitizeInput($_POST['tanggal_rilis']);
                $buku->deskripsi = sanitizeInput($_POST['deskripsi']);
                $buku->gambar = sanitizeInput($_POST['gambar_lama']);

                // Handle new image upload
                if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $upload_result = uploadGambar($_FILES['gambar'], $upload_dir);
                    if ($upload_result['success']) {
                        // Delete old image if exists
                        if (!empty($_POST['gambar_lama']) && file_exists($upload_dir . $_POST['gambar_lama'])) {
                            unlink($upload_dir . $_POST['gambar_lama']);
                        }
                        $buku->gambar = $upload_result['filename'];
                    } else {
                        $message = $upload_result['message'];
                        $message_type = 'error';
                        break;
                    }
                }

                if ($buku->update()) {
                    $message = 'Data buku berhasil diperbarui!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal memperbarui data buku!';
                    $message_type = 'error';
                }
                break;

            case 'delete':
                $buku->id = sanitizeInput($_POST['id']);
                // Get image filename before delete
                $buku->readOne();
                $old_image = $buku->gambar;
                
                if ($buku->delete()) {
                    // Delete image file
                    if (!empty($old_image) && file_exists($upload_dir . $old_image)) {
                        unlink($upload_dir . $old_image);
                    }
                    $message = 'Data buku berhasil dihapus!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menghapus data buku!';
                    $message_type = 'error';
                }
                break;
        }
    }
}

// Get all buku
$stmt = $buku->readAll();

// Get all kategori for dropdown
$kategori_stmt = $kategori->readAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Buku - <?php echo APP_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>">
</head>
<body>
    <div class="main-container">
        <?php 
        $role = $_SESSION['user_role'];
        require_once 'sidebar.php'; ?>

        <main class="main-content">
            <header class="top-nav">
                <h1>Data Buku</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?php echo $_SESSION['nama_lengkap']; ?></div>
                        <div class="user-role"><?php echo ucfirst($_SESSION['user_role']); ?></div>
                    </div>
                </div>
            </header>

            <div class="content">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <div class="form-container">
                    <h2>Tambah Buku Baru</h2>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="create">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="kode_buku">Kode Buku</label>
                                <input type="text" id="kode_buku" name="kode_buku" required>
                            </div>
                            <div class="form-group">
                                <label for="nama_buku">Nama Buku</label>
                                <input type="text" id="nama_buku" name="nama_buku" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="kategori_id">Genre</label>
                                <select id="kategori_id" name="kategori_id" required>
                                    <option value="">Pilih Genre</option>
                                    <?php while ($row = $kategori_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                        <option value="<?php echo $row['id']; ?>"><?php echo $row['nama_kategori']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="satuan">Satuan</label>
                                <input type="text" id="satuan" name="satuan" required placeholder="cth: pcs, eksemplar">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="harga_beli">Harga Beli</label>
                                <input type="number" id="harga_beli" name="harga_beli" required min="0" step="100">
                            </div>
                            <div class="form-group">
                                <label for="harga_jual">Harga Jual</label>
                                <input type="number" id="harga_jual" name="harga_jual" required min="0" step="100">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="stok">Stok</label>
                                <input type="number" id="stok" name="stok" required min="0">
                            </div>
                            <div class="form-group">
                                <label for="stok_minimum">Stok Minimum</label>
                                <input type="number" id="stok_minimum" name="stok_minimum" required min="0">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="tanggal_rilis">Tanggal Rilis</label>
                                <input type="date" id="tanggal_rilis" name="tanggal_rilis">
                            </div>
                            <div class="form-group">
                                <label for="gambar">Cover Buku</label>
                                <input type="file" id="gambar" name="gambar" accept="image/*">
                                <small>Format: JPG, PNG, GIF, WEBP. Maks: 2MB</small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="deskripsi">Deskripsi</label>
                            <textarea id="deskripsi" name="deskripsi" rows="3"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">Tambah Buku</button>
                    </form>
                </div>

                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">Daftar Buku</h3>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Cover</th>
                                <th>Kode</th>
                                <th>Nama Buku</th>
                                <th>Genre</th>
                                <th>Harga Jual</th>
                                <th>Stok</th>
                                <th>Rilis</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($row['gambar']) && file_exists($upload_dir . $row['gambar'])): ?>
                                        <img src="<?php echo $upload_dir . $row['gambar']; ?>" alt="Cover" style="width: 50px; height: 70px; object-fit: cover; border-radius: 4px;">
                                    <?php else: ?>
                                        <div style="width: 50px; height: 70px; background: #e5e7eb; border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 10px; color: #9ca3af;">No Image</div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $row['kode_buku']; ?></td>
                                <td><?php echo $row['nama_buku']; ?></td>
                                <td><?php echo $row['nama_kategori']; ?></td>
                                <td><?php echo formatCurrency($row['harga_jual']); ?></td>
                                <td>
                                    <span class="badge <?php echo $row['stok'] <= $row['stok_minimum'] ? 'badge-danger' : 'badge-success'; ?>">
                                        <?php echo $row['stok']; ?>
                                    </span>
                                </td>
                                <td><?php echo $row['tanggal_rilis'] ? date('d/m/Y', strtotime($row['tanggal_rilis'])) : '-'; ?></td>
                                <td>
                                    <button onclick="editBuku(<?php echo htmlspecialchars(json_encode($row)); ?>)" 
                                            class="btn btn-warning btn-sm">Edit</button>
                                    <button onclick="deleteBuku(<?php echo $row['id']; ?>)" 
                                            class="btn btn-danger btn-sm">Hapus</button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 10px; width: 90%; max-width: 600px; max-height: 90%; overflow-y: auto;">
            <h2>Edit Buku</h2>
            <form method="POST" id="editForm" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="gambar_lama" id="edit_gambar_lama">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_kode_buku">Kode Buku</label>
                        <input type="text" id="edit_kode_buku" name="kode_buku" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_nama_buku">Nama Buku</label>
                        <input type="text" id="edit_nama_buku" name="nama_buku" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_kategori_id">Genre</label>
                        <select id="edit_kategori_id" name="kategori_id" required>
                            <?php 
                            $kategori_stmt = $kategori->readAll();
                            while ($row = $kategori_stmt->fetch(PDO::FETCH_ASSOC)): 
                            ?>
                                <option value="<?php echo $row['id']; ?>"><?php echo $row['nama_kategori']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_satuan">Satuan</label>
                        <input type="text" id="edit_satuan" name="satuan" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_harga_beli">Harga Beli</label>
                        <input type="number" id="edit_harga_beli" name="harga_beli" required min="0" step="100">
                    </div>
                    <div class="form-group">
                        <label for="edit_harga_jual">Harga Jual</label>
                        <input type="number" id="edit_harga_jual" name="harga_jual" required min="0" step="100">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_stok">Stok</label>
                        <input type="number" id="edit_stok" name="stok" required min="0">
                    </div>
                    <div class="form-group">
                        <label for="edit_stok_minimum">Stok Minimum</label>
                        <input type="number" id="edit_stok_minimum" name="stok_minimum" required min="0">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_tanggal_rilis">Tanggal Rilis</label>
                        <input type="date" id="edit_tanggal_rilis" name="tanggal_rilis">
                    </div>
                    <div class="form-group">
                        <label>Cover Saat Ini</label>
                        <div id="current_cover_preview" style="margin-bottom: 10px;"></div>
                        <label for="edit_gambar">Ganti Cover (opsional)</label>
                        <input type="file" id="edit_gambar" name="gambar" accept="image/*">
                        <small>Kosongkan jika tidak ingin mengganti cover</small>
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_deskripsi">Deskripsi</label>
                    <textarea id="edit_deskripsi" name="deskripsi" rows="3"></textarea>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">Update</button>
                    <button type="button" onclick="closeEditModal()" class="btn btn-secondary">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editBuku(data) {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_kode_buku').value = data.kode_buku;
            document.getElementById('edit_nama_buku').value = data.nama_buku;
            document.getElementById('edit_kategori_id').value = data.kategori_id;
            document.getElementById('edit_satuan').value = data.satuan;
            document.getElementById('edit_harga_beli').value = data.harga_beli;
            document.getElementById('edit_harga_jual').value = data.harga_jual;
            document.getElementById('edit_stok').value = data.stok;
            document.getElementById('edit_stok_minimum').value = data.stok_minimum;
            document.getElementById('edit_tanggal_rilis').value = data.tanggal_rilis || '';
            document.getElementById('edit_deskripsi').value = data.deskripsi;
            document.getElementById('edit_gambar_lama').value = data.gambar || '';
            
            // Show current cover preview
            const previewDiv = document.getElementById('current_cover_preview');
            if (data.gambar) {
                previewDiv.innerHTML = '<img src="assets/img/buku/' + data.gambar + '" style="width: 80px; height: 110px; object-fit: cover; border-radius: 4px;">';
            } else {
                previewDiv.innerHTML = '<div style="width: 80px; height: 110px; background: #e5e7eb; border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 11px; color: #9ca3af;">No Image</div>';
            }
            
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deleteBuku(id) {
            if (confirm('Apakah Anda yakin ingin menghapus data buku ini?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        document.getElementById('editModal').onclick = function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        }
    </script>
</body>
</html>
