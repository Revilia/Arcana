<?php
require_once 'config/config.php';
requireRole(['admin']);

require_once 'models/buku.php';

$database = new Database();
$db = $database->getConnection();

$current_role = ucfirst($_SESSION['user_role']);
$current_user = $_SESSION['nama_lengkap'];

// Query buku yang sering dibeli (3 teratas) - hanya yang sudah pernah dibeli
$query_sering_dibeli = "SELECT b.*, k.nama_kategori, COALESCE(SUM(dp.jumlah), 0) as total_terjual 
                        FROM buku b 
                        LEFT JOIN kategori_buku k ON b.kategori_id = k.id
                        LEFT JOIN detail_penjualan dp ON b.id = dp.buku_id 
                        GROUP BY b.id 
                        HAVING total_terjual > 0
                        ORDER BY total_terjual DESC 
                        LIMIT 3";
$stmt_sering = $db->prepare($query_sering_dibeli);
$stmt_sering->execute();
$buku_sering_dibeli = $stmt_sering->fetchAll(PDO::FETCH_ASSOC);

// Query buku baru terbit (rilis dalam 10 hari terakhir, urut dari yang paling lama dulu)
$query_baru_terbit = "SELECT b.*, k.nama_kategori 
                      FROM buku b 
                      LEFT JOIN kategori_buku k ON b.kategori_id = k.id
                      WHERE b.tanggal_rilis >= DATE_SUB(CURDATE(), INTERVAL 10 DAY)
                      AND b.tanggal_rilis <= CURDATE()
                      ORDER BY b.tanggal_rilis ASC, b.created_at ASC
                      LIMIT 3";
$stmt_baru = $db->prepare($query_baru_terbit);
$stmt_baru->execute();
$buku_baru_terbit = $stmt_baru->fetchAll(PDO::FETCH_ASSOC);

// Query buku terpopuler (berdasarkan jumlah transaksi, bukan jumlah item)
$query_populer = "SELECT b.*, k.nama_kategori, COUNT(DISTINCT dp.penjualan_id) as jumlah_transaksi 
                  FROM buku b 
                  LEFT JOIN kategori_buku k ON b.kategori_id = k.id
                  LEFT JOIN detail_penjualan dp ON b.id = dp.buku_id 
                  GROUP BY b.id 
                  HAVING jumlah_transaksi > 0
                  ORDER BY jumlah_transaksi DESC 
                  LIMIT 3";
$stmt_populer = $db->prepare($query_populer);
$stmt_populer->execute();
$buku_populer = $stmt_populer->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekomendasi - <?php echo APP_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>">
    <style>
        .rekomendasi-container {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .page-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 5px;
        }
        .section-title {
            font-size: 1rem;
            font-weight: 600;
            color: #374151;
            margin-top: 30px;
            margin-bottom: 15px;
        }
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
        .placeholder-card {
            background-color: #f9fafb;
            border-radius: 8px;
            height: 160px;
            border: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
            font-size: 0.85rem;
        }
        .book-card-horizontal {
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
            height: 160px;
            transition: all 0.2s;
        }
        .book-card-horizontal:hover {
            border-color: #0f766e;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .book-cover-wrapper {
            width: 90px;
            height: 130px;
            background: #e5e7eb;
            border-radius: 6px;
            flex-shrink: 0;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .book-cover-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .book-cover-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
            font-size: 0.7rem;
            text-align: center;
            padding: 5px;
        }
        .book-info {
            display: flex;
            flex-direction: column;
            justify-content: center;
            flex: 1;
            min-width: 0;
        }
        .book-title {
            font-weight: 700;
            font-size: 0.95rem;
            color: #1f2937;
            margin-bottom: 6px;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .book-genre {
            font-size: 0.75rem;
            color: #0f766e;
            background: #f0fdfa;
            padding: 3px 8px;
            border-radius: 4px;
            display: inline-block;
            width: fit-content;
            margin-bottom: 6px;
        }
        .book-price {
            font-size: 0.9rem;
            font-weight: 600;
            color: #0f766e;
        }
        .book-date {
            font-size: 0.75rem;
            color: #6b7280;
            margin-top: 4px;
        }
        @media (max-width: 900px) {
            .cards-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 600px) {
            .cards-grid { grid-template-columns: 1fr; }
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
                <h1>Rekomendasi</h1>
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($current_user, 0, 1)); ?></div>
                    <div class="user-details">
                        <div class="user-name"><?php echo $current_user; ?></div>
                        <div class="user-role"><?php echo $current_role; ?></div>
                    </div>
                </div>
            </header>

            <div class="content">
                <div class="rekomendasi-container">
                    <h2 class="page-title">Rekomendasi Buku</h2>

                    <!-- Buku yang sering dibeli -->
                    <div class="section-title">Buku yang sering dibeli</div>
                    <div class="cards-grid">
                        <?php for ($i = 0; $i < 3; $i++): ?>
                            <?php if (isset($buku_sering_dibeli[$i])): 
                                $buku = $buku_sering_dibeli[$i];
                            ?>
                            <div class="book-card-horizontal">
                                <div class="book-cover-wrapper">
                                    <?php if (!empty($buku['gambar'])): ?>
                                        <img src="assets/img/buku/<?php echo $buku['gambar']; ?>" alt="Cover">
                                    <?php else: ?>
                                        <div class="book-cover-placeholder">No Cover</div>
                                    <?php endif; ?>
                                </div>
                                <div class="book-info">
                                    <div class="book-title"><?php echo $buku['nama_buku']; ?></div>
                                    <?php if ($buku['nama_kategori']): ?>
                                        <span class="book-genre"><?php echo $buku['nama_kategori']; ?></span>
                                    <?php endif; ?>
                                    <div class="book-price"><?php echo formatCurrency($buku['harga_jual']); ?></div>
                                    <div class="book-date">Terjual: <?php echo $buku['total_terjual']; ?> pcs</div>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="placeholder-card">Belum ada data</div>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>

                    <!-- Buku baru terbit (10 hari terakhir) -->
                    <div class="section-title">Buku baru terbit <small style="font-weight: 400; color: #9ca3af;">(rilis 10 hari terakhir)</small></div>
                    <div class="cards-grid">
                        <?php for ($i = 0; $i < 3; $i++): ?>
                            <?php if (isset($buku_baru_terbit[$i])): 
                                $buku = $buku_baru_terbit[$i];
                            ?>
                            <div class="book-card-horizontal">
                                <div class="book-cover-wrapper">
                                    <?php if (!empty($buku['gambar'])): ?>
                                        <img src="assets/img/buku/<?php echo $buku['gambar']; ?>" alt="Cover">
                                    <?php else: ?>
                                        <div class="book-cover-placeholder">No Cover</div>
                                    <?php endif; ?>
                                </div>
                                <div class="book-info">
                                    <div class="book-title"><?php echo $buku['nama_buku']; ?></div>
                                    <?php if ($buku['nama_kategori']): ?>
                                        <span class="book-genre"><?php echo $buku['nama_kategori']; ?></span>
                                    <?php endif; ?>
                                    <div class="book-price"><?php echo formatCurrency($buku['harga_jual']); ?></div>
                                    <div class="book-date">Rilis: <?php echo date('d/m/Y', strtotime($buku['tanggal_rilis'])); ?></div>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="placeholder-card">Belum ada data</div>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>

                    <!-- Buku terpopuler -->
                    <div class="section-title">Buku terpopuler <small style="font-weight: 400; color: #9ca3af;">(berdasarkan jumlah transaksi)</small></div>
                    <div class="cards-grid">
                        <?php for ($i = 0; $i < 3; $i++): ?>
                            <?php if (isset($buku_populer[$i])): 
                                $buku = $buku_populer[$i];
                            ?>
                            <div class="book-card-horizontal">
                                <div class="book-cover-wrapper">
                                    <?php if (!empty($buku['gambar'])): ?>
                                        <img src="assets/img/buku/<?php echo $buku['gambar']; ?>" alt="Cover">
                                    <?php else: ?>
                                        <div class="book-cover-placeholder">No Cover</div>
                                    <?php endif; ?>
                                </div>
                                <div class="book-info">
                                    <div class="book-title"><?php echo $buku['nama_buku']; ?></div>
                                    <?php if ($buku['nama_kategori']): ?>
                                        <span class="book-genre"><?php echo $buku['nama_kategori']; ?></span>
                                    <?php endif; ?>
                                    <div class="book-price"><?php echo formatCurrency($buku['harga_jual']); ?></div>
                                    <div class="book-date"><?php echo $buku['jumlah_transaksi']; ?> transaksi</div>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="placeholder-card">Belum ada data</div>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>

                </div>
            </div>
        </main>
    </div>
</body>
</html>
