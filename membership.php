<?php
require_once 'config/config.php';
requireRole(['admin']);

require_once 'models/Membership.php';

$database = new Database();
$db = $database->getConnection();

$membership = new Membership($db);

$current_role = ucfirst($_SESSION['user_role']);
$current_user = $_SESSION['nama_lengkap'];

$message = '';
$error = '';

// Handle Create
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create') {
        $membership->id_member = $membership->generateIdMember();
        $membership->nama_lengkap = $_POST['nama_lengkap'];
        $membership->telepon = $_POST['telepon'];
        $membership->email = $_POST['email'];
        $membership->tanggal_pendaftaran = $_POST['tanggal_pendaftaran'];
        $membership->status_member = $_POST['status_member'];
        $membership->jenis_kelamin = $_POST['jenis_kelamin'] ?? null;
        $membership->alamat = $_POST['alamat'];

        if ($membership->create()) {
            $message = 'Member berhasil ditambahkan!';
        } else {
            $error = 'Gagal menambahkan member.';
        }
    } elseif ($_POST['action'] === 'update') {
        $membership->id = $_POST['id'];
        $membership->nama_lengkap = $_POST['nama_lengkap'];
        $membership->telepon = $_POST['telepon'];
        $membership->email = $_POST['email'];
        $membership->tanggal_pendaftaran = $_POST['tanggal_pendaftaran'];
        $membership->status_member = $_POST['status_member'];
        $membership->jenis_kelamin = $_POST['jenis_kelamin'] ?? null;
        $membership->alamat = $_POST['alamat'];

        if ($membership->update()) {
            $message = 'Member berhasil diupdate!';
        } else {
            $error = 'Gagal mengupdate member.';
        }
    } elseif ($_POST['action'] === 'delete') {
        $membership->id = $_POST['id'];
        if ($membership->delete()) {
            $message = 'Member berhasil dihapus!';
        } else {
            $error = 'Gagal menghapus member.';
        }
    }
}

// Fetch all members
$stmt = $membership->readAll();
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get member for edit
$edit_member = null;
if (isset($_GET['edit'])) {
    $membership->id = $_GET['edit'];
    if ($membership->readOne()) {
        $edit_member = [
            'id' => $_GET['edit'],
            'id_member' => $membership->id_member,
            'nama_lengkap' => $membership->nama_lengkap,
            'telepon' => $membership->telepon,
            'email' => $membership->email,
            'tanggal_pendaftaran' => $membership->tanggal_pendaftaran,
            'status_member' => $membership->status_member,
            'jenis_kelamin' => $membership->jenis_kelamin,
            'alamat' => $membership->alamat
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership - <?php echo APP_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>">
    <style>
        .welcome-alert {
            background-color: #d1fae5;
            border-left: 5px solid #10b981;
            color: #064e3b;
            padding: 15px 20px;
            border-radius: 6px;
            margin-bottom: 25px;
            font-size: 0.95rem;
        }
        .form-card {
            background: white;
            border-radius: 12px;
            padding: 25px 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }
        .form-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 20px;
        }
        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 15px;
        }
        .form-row-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 15px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
        }
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        .form-group label {
            font-size: 0.85rem;
            color: #374151;
            margin-bottom: 6px;
            font-weight: 500;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px 12px;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            font-size: 0.9rem;
            font-family: inherit;
            transition: border-color 0.2s;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #0f766e;
        }
        .form-group textarea {
            min-height: 80px;
            resize: vertical;
        }
        .form-group input::placeholder {
            color: #9ca3af;
        }
        .btn-submit {
            background: #f97316;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-submit:hover {
            background: #ea580c;
        }
        .btn-cancel {
            background: #6b7280;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            margin-left: 10px;
            text-decoration: none;
        }
        .btn-cancel:hover {
            background: #4b5563;
        }
        .table-card {
            background: white;
            border-radius: 12px;
            padding: 25px 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .table-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 20px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th {
            text-align: left;
            padding: 12px 10px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #6b7280;
            border-bottom: 1px solid #e5e7eb;
            text-transform: uppercase;
        }
        .data-table td {
            padding: 12px 10px;
            font-size: 0.85rem;
            color: #374151;
            border-bottom: 1px solid #f3f4f6;
        }
        .data-table tr:hover {
            background: #f9fafb;
        }
        .status-aktif {
            color: #059669;
            font-weight: 500;
        }
        .status-nonaktif {
            color: #dc2626;
            font-weight: 500;
        }
        .btn-edit {
            background: #0f766e;
            color: white;
            border: none;
            padding: 5px 12px;
            border-radius: 4px;
            font-size: 0.75rem;
            cursor: pointer;
            margin-right: 5px;
            text-decoration: none;
        }
        .btn-edit:hover {
            background: #0d6560;
        }
        .btn-delete {
            background: #ef4444;
            color: white;
            border: none;
            padding: 5px 12px;
            border-radius: 4px;
            font-size: 0.75rem;
            cursor: pointer;
        }
        .btn-delete:hover {
            background: #dc2626;
        }
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        @media (max-width: 900px) {
            .form-row, .form-row-4 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <?php 
        $role = $_SESSION['user_role'];
        require_once 'sidebar.php'; 
        ?>

        <main class="main-content">
            <header class="top-nav">
                <h1>Membership</h1>
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($current_user, 0, 1)); ?></div>
                    <div class="user-details">
                        <div class="user-name"><?php echo $current_user; ?></div>
                        <div class="user-role"><?php echo $current_role; ?></div>
                    </div>
                </div>
            </header>

            <div class="content">
                <div class="welcome-alert">
                    Selamat datang, <strong><?php echo $current_user; ?></strong>! Anda login sebagai <strong><?php echo $current_role; ?></strong>.
                </div>

                <?php if ($message): ?>
                    <div class="alert-success"><?php echo $message; ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert-error"><?php echo $error; ?></div>
                <?php endif; ?>

                <!-- Form Card -->
                <div class="form-card">
                    <h2 class="form-title"><?php echo $edit_member ? 'Edit Member' : 'Tambah Daftar Keanggotaan'; ?></h2>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="<?php echo $edit_member ? 'update' : 'create'; ?>">
                        <?php if ($edit_member): ?>
                            <input type="hidden" name="id" value="<?php echo $edit_member['id']; ?>">
                        <?php endif; ?>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Nama Lengkap</label>
                                <input type="text" name="nama_lengkap" required 
                                       value="<?php echo $edit_member ? htmlspecialchars($edit_member['nama_lengkap']) : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Telepon</label>
                                <input type="text" name="telepon" required
                                       value="<?php echo $edit_member ? htmlspecialchars($edit_member['telepon']) : ''; ?>">
                            </div>
                        </div>

                        <div class="form-group full-width" style="margin-bottom: 15px;">
                            <label>Email</label>
                            <input type="email" name="email" required
                                   value="<?php echo $edit_member ? htmlspecialchars($edit_member['email']) : ''; ?>">
                        </div>

                        <div class="form-row-4">
                            <div class="form-group">
                                <label>Tanggal Pendaftaran</label>
                                <input type="date" name="tanggal_pendaftaran" required
                                       value="<?php echo $edit_member ? $edit_member['tanggal_pendaftaran'] : date('Y-m-d'); ?>">
                            </div>
                            <div class="form-group">
                                <label>ID Member</label>
                                <input type="text" value="<?php echo $edit_member ? $edit_member['id_member'] : $membership->generateIdMember(); ?>" 
                                       readonly style="background: #f3f4f6; color: #6b7280;">
                            </div>
                            <div class="form-group">
                                <label>Status Member</label>
                                <select name="status_member" required>
                                    <option value="">AKTIF/NON-AKTIF</option>
                                    <option value="AKTIF" <?php echo ($edit_member && $edit_member['status_member'] === 'AKTIF') ? 'selected' : ''; ?>>AKTIF</option>
                                    <option value="NON-AKTIF" <?php echo ($edit_member && $edit_member['status_member'] === 'NON-AKTIF') ? 'selected' : ''; ?>>NON-AKTIF</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Jenis Kelamin</label>
                                <select name="jenis_kelamin">
                                    <option value="">OPSIONAL</option>
                                    <option value="Laki-laki" <?php echo ($edit_member && $edit_member['jenis_kelamin'] === 'Laki-laki') ? 'selected' : ''; ?>>Laki-laki</option>
                                    <option value="Perempuan" <?php echo ($edit_member && $edit_member['jenis_kelamin'] === 'Perempuan') ? 'selected' : ''; ?>>Perempuan</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group full-width" style="margin-bottom: 20px;">
                            <label>Alamat</label>
                            <textarea name="alamat"><?php echo $edit_member ? htmlspecialchars($edit_member['alamat']) : ''; ?></textarea>
                        </div>

                        <div>
                            <button type="submit" class="btn-submit">
                                <?php echo $edit_member ? 'Update Member' : 'Tambah Keanggotaan'; ?>
                            </button>
                            <?php if ($edit_member): ?>
                                <a href="membership.php" class="btn-cancel">Batal</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- Table Card -->
                <div class="table-card">
                    <h2 class="table-title">Data Members</h2>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama Lengkap</th>
                                <th>Telepon</th>
                                <th>Email</th>
                                <th>Tanggal Pendaftaran</th>
                                <th>Status Member</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($members) > 0): ?>
                                <?php foreach ($members as $m): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($m['id_member']); ?></td>
                                    <td><?php echo htmlspecialchars($m['nama_lengkap']); ?></td>
                                    <td><?php echo htmlspecialchars($m['telepon']); ?></td>
                                    <td><?php echo htmlspecialchars($m['email']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($m['tanggal_pendaftaran'])); ?></td>
                                    <td class="<?php echo $m['status_member'] === 'AKTIF' ? 'status-aktif' : 'status-nonaktif'; ?>">
                                        <?php echo $m['status_member']; ?>
                                    </td>
                                    <td>
                                        <a href="membership.php?edit=<?php echo $m['id']; ?>" class="btn-edit">Edit</a>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Yakin ingin menghapus member ini?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $m['id']; ?>">
                                            <button type="submit" class="btn-delete">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; color: #9ca3af;">Belum ada data member</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
