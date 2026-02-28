<?php
require_once 'config/config.php';
requireLogin();

// Include models
require_once 'models/User.php';
require_once 'models/buku.php';
require_once 'models/Penjualan.php';
require_once 'models/Pembelian.php';

$database = new Database();
$db = $database->getConnection();

// Get dashboard data based on user role
$role = $_SESSION['user_role'];
$stats = [];

// Initialize models
$penjualan = new Penjualan($db);
$buku_model = new buku($db);
$pembelian = new Pembelian($db);

// Data for Stats
$total_penjualan_hari = 0;
$total_transaksi_hari = 0;
$total_buku = 0;
$total_kategori = 0; // Placeholder if model doesn't exist
$total_vendor = 0;   // Placeholder
$total_pelanggan = 0; // Placeholder

if ($role === 'admin' || $role === 'kasir') {
    $total_penjualan_hari = $penjualan->getTotalPenjualanHari();
    $total_transaksi_hari = $penjualan->getTotalTransaksiHari();
}

if ($role === 'admin' || $role === 'gudang') {
    $total_buku = $buku_model->getTotalbuku();
}

// Fetch "Best Seller" - 5 buku dengan penjualan terbanyak
$query_best_seller = "SELECT b.*, COALESCE(SUM(dp.jumlah), 0) as total_terjual 
                      FROM buku b 
                      LEFT JOIN detail_penjualan dp ON b.id = dp.buku_id 
                      GROUP BY b.id 
                      ORDER BY total_terjual DESC 
                      LIMIT 5";
$stmt_bs = $db->prepare($query_best_seller);
$stmt_bs->execute();
$best_sellers = $stmt_bs->fetchAll(PDO::FETCH_ASSOC);

// Recent Activities
$recent_penjualan = [];
$recent_pembelian = [];

if ($role === 'admin' || $role === 'kasir') {
    $stmt = $penjualan->readRecent(5);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $recent_penjualan[] = $row;
    }
}

if ($role === 'admin' || $role === 'gudang') {
    $stmt = $pembelian->readRecent(5);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $recent_pembelian[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>">
</head>
<body>
    <div class="main-container">
        <!-- Sidebar -->
        <?php require_once 'sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Navigation -->
            <header class="top-nav">
                <h1>Dashboard</h1>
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

            <!-- Content -->
            <div class="content">
                <!-- Welcome Message -->
                <div class="alert-welcome">
                    Selamat datang, <strong><?php echo $_SESSION['nama_lengkap']; ?></strong>! 
                    Anda login sebagai <strong><?php echo ucfirst($_SESSION['user_role']); ?></strong>.
                </div>

                <!-- Best Seller Section -->
                <?php if ($role === 'admin' || $role === 'kasir' || $role === 'gudang'): ?>
                <h2 class="section-header">Best Seller</h2>
                <div class="best-seller-grid">
                    <?php 
                    // Selalu tampilkan 5 slot
                    for ($i = 0; $i < 5; $i++): 
                        $book = isset($best_sellers[$i]) ? $best_sellers[$i] : null;
                        $hasData = $book && $book['total_terjual'] > 0;
                    ?>
                    <div class="book-card">
                        <div class="book-cover-wrapper">
                            <?php if ($hasData && !empty($book['gambar'])): ?>
                                <img src="assets/img/buku/<?php echo $book['gambar']; ?>" alt="<?php echo $book['nama_buku']; ?>" class="book-cover">
                            <?php else: ?>
                                <div class="book-cover-placeholder">
                                    <span>[ Gambar Buku ]</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="book-title"><?php echo $hasData ? $book['nama_buku'] : 'Nama Buku'; ?></div>
                        <div class="book-price"><?php echo $hasData ? formatCurrency($book['harga_jual']) : 'Rp. 0'; ?></div>
                    </div>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>

                <!-- Ringkasan Statistik -->
                <h2 class="section-header">Ringkasan Statistik</h2>
                <div class="stats-grid-compact">
                    <!-- Penjualan Card -->
                    <div class="stat-card-compact">
                        <div class="stat-header">
                            <div class="stat-icon"></div>
                            <div class="stat-label">Penjualan hari ini</div>
                        </div>
                        <div class="stat-value"><?php echo formatCurrency($total_penjualan_hari); ?></div>
                        <div class="stat-desc">Total pendapatan hari ini</div>
                    </div>

                    <!-- Transaksi Card -->
                    <div class="stat-card-compact">
                        <div class="stat-header">
                            <div class="stat-icon"></div>
                            <div class="stat-label">Transaksi hari ini</div>
                        </div>
                        <div class="stat-value"><?php echo number_format($total_transaksi_hari, 0, ',', '.'); ?></div>
                        <div class="stat-desc">Jumlah transaksi</div>
                    </div>

                    <!-- Total Buku Card -->
                    <div class="stat-card-compact">
                        <div class="stat-header">
                            <div class="stat-icon"></div>
                            <div class="stat-label">Total Buku</div>
                        </div>
                        <div class="stat-value"><?php echo number_format($total_buku, 0, ',', '.'); ?></div>
                        <div class="stat-desc">Jumlah jenis buku</div>
                    </div>

                    <!-- Kategori Card (Mockup mostly as we need logic) -->
                    <div class="stat-card-compact">
                        <div class="stat-header">
                            <div class="stat-icon"></div>
                            <div class="stat-label">Kategori Buku</div>
                        </div>
                        <!-- Hardcoded for demo/visual match as per request unless we query it -->
                        <?php 
                            // Quick query for category count if possible
                            $stmt_cat = $db->query("SELECT COUNT(*) FROM kategori_buku");
                            $cat_count = $stmt_cat ? $stmt_cat->fetchColumn() : 0;
                        ?>
                        <div class="stat-value"><?php echo $cat_count; ?></div>
                        <div class="stat-desc">Jumlah kategori</div>
                    </div>
                </div>

                <!-- Recent Tables Grid -->
                <div class="tables-grid">
                    <!-- Penjualan Terbaru -->
                    <?php if ($role === 'admin' || $role === 'kasir'): ?>
                    <div class="recent-table-card">
                        <div class="table-card-header">
                            Penjualan Terbaru
                        </div>
                        <table class="simple-table">
                            <thead>
                                <tr>
                                    <th>No. Transaksi</th>
                                    <th>Total</th>
                                    <th>Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_penjualan)): ?>
                                    <tr><td colspan="3" style="text-align:center;">Tidak ada data</td></tr>
                                <?php else: ?>
                                    <?php foreach ($recent_penjualan as $row): ?>
                                    <tr>
                                        <td><?php echo $row['no_transaksi']; ?></td>
                                        <td><?php echo formatCurrency($row['total_harga']); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal_penjualan'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>

                    <!-- Pembelian Terbaru -->
                    <?php if ($role === 'admin' || $role === 'gudang'): ?>
                    <div class="recent-table-card">
                        <div class="table-card-header">
                            Pembelian Terbaru
                        </div>
                        <table class="simple-table">
                            <thead>
                                <tr>
                                    <th>No. Faktur</th>
                                    <th>Total</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_pembelian)): ?>
                                    <tr><td colspan="3" style="text-align:center;">Tidak ada data</td></tr>
                                <?php else: ?>
                                    <?php foreach ($recent_pembelian as $row): ?>
                                    <tr>
                                        <td><?php echo $row['no_faktur']; ?></td>
                                        <td><?php echo formatCurrency($row['total_harga']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($row['tanggal_pembelian'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>

            </div>
        </main>
    </div>
</body>
</html>
