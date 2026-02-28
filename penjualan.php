<?php
require_once 'config/config.php';
requireRole(['admin', 'kasir']);

require_once 'models/Penjualan.php';
require_once 'models/buku.php';
require_once 'models/Kategoribuku.php';
require_once 'models/Membership.php';

$database = new Database();
$db = $database->getConnection();

$penjualan = new Penjualan($db);
$buku = new buku($db);
$kategori = new Kategoribuku($db);
$membership = new Membership($db);

// Handle Search Request AJAX
if (isset($_GET['action']) && $_GET['action'] == 'search_buku') {
    $keyword = isset($_GET['keyword']) ? $_GET['keyword'] : '';
    $genre_id = isset($_GET['genre_id']) ? $_GET['genre_id'] : '';
    
    if (!empty($genre_id)) {
        $query = "SELECT o.*, k.nama_kategori FROM buku o 
                  LEFT JOIN kategori_buku k ON o.kategori_id = k.id 
                  WHERE o.kategori_id = :genre_id AND o.stok > 0";
        if (!empty($keyword)) {
            $query .= " AND (o.nama_buku LIKE :keyword OR o.kode_buku LIKE :keyword)";
        }
        $query .= " ORDER BY o.nama_buku";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':genre_id', $genre_id);
        if (!empty($keyword)) {
            $kw = "%{$keyword}%";
            $stmt->bindParam(':keyword', $kw);
        }
        $stmt->execute();
    } else {
        $stmt = $buku->search($keyword);
    }
    
    $products = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['stok'] > 0) {
            $products[] = [
                'id' => $row['id'],
                'kode_buku' => $row['kode_buku'],
                'nama_buku' => $row['nama_buku'],
                'harga_jual' => $row['harga_jual'],
                'stok' => $row['stok'],
                'satuan' => $row['satuan'],
                'gambar' => $row['gambar'] ?? '',
                'genre' => $row['nama_kategori'] ?? ''
            ];
        }
    }
    header('Content-Type: application/json');
    echo json_encode($products);
    exit;
}

// Get all genres for filter
if (isset($_GET['action']) && $_GET['action'] == 'get_genres') {
    $stmt = $kategori->readAll();
    $genres = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $genres[] = ['id' => $row['id'], 'nama' => $row['nama_kategori']];
    }
    header('Content-Type: application/json');
    echo json_encode($genres);
    exit;
}

// Get membership data for AJAX
if (isset($_GET['action']) && $_GET['action'] == 'get_member') {
    $member_id = isset($_GET['member_id']) ? $_GET['member_id'] : '';
    if ($member_id) {
        $query = "SELECT * FROM membership WHERE id = :id AND status_member = 'AKTIF'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $member_id);
        $stmt->execute();
        $member = $stmt->fetch(PDO::FETCH_ASSOC);
        header('Content-Type: application/json');
        echo json_encode($member ? $member : null);
    } else {
        header('Content-Type: application/json');
        echo json_encode(null);
    }
    exit;
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'process_transaction') {
    try {
        $db->beginTransaction();

        $items = json_decode($_POST['items'], true);
        $member_id = !empty($_POST['member_id']) ? $_POST['member_id'] : null;
        $diskon = $_POST['diskon'];
        $ppn = $_POST['ppn'];
        $total_harga = $_POST['total_harga'];
        $total_bayar = $_POST['total_bayar'];
        $kembalian = $_POST['kembalian'];
        $note = $_POST['note'];

        $penjualan->user_id = $_SESSION['user_id'];
        $penjualan->member_id = $member_id;
        $penjualan->total_harga = $total_harga;
        $penjualan->total_bayar = $total_bayar;
        $penjualan->kembalian = $kembalian;
        $penjualan->diskon = $diskon;
        $penjualan->ppn = $ppn;
        $penjualan->note = $note;

        if ($penjualan->create()) {
            $penjualan_id = $db->lastInsertId();
            foreach ($items as $item) {
                if (!$penjualan->addDetail($penjualan_id, $item['id'], $item['quantity'], $item['price'], $item['price'] * $item['quantity'])) {
                    throw new Exception("Gagal menyimpan detail transaksi");
                }
            }
            $db->commit();
            header("Location: struk.php?id=" . $penjualan_id);
            exit();
        } else {
            throw new Exception("Gagal membuat transaksi");
        }
    } catch (Exception $e) {
        $db->rollBack();
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'error';
    }
}

// Get active members
$member_stmt = $membership->readAll();
$members = [];
while ($row = $member_stmt->fetch(PDO::FETCH_ASSOC)) {
    if ($row['status_member'] === 'AKTIF') {
        $members[] = $row;
    }
}

$genre_stmt = $kategori->readAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penjualan - <?php echo APP_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f1f5f9; }
        .content {
            padding: 20px !important;
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-sizing: border-box;
            max-width: 100% !important;
            margin: 0 !important;
        }
        .pos-container {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 25px;
            height: 100%;
            overflow: hidden;
        }
        .product-section {
            display: flex;
            flex-direction: column;
            gap: 15px;
            height: 100%;
            overflow: hidden;
        }
        .search-filter-area {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        .search-box {
            flex: 1;
            min-width: 250px;
            position: relative;
        }
        .search-box input {
            width: 100%;
            padding: 16px 20px;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            color: #334155;
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .search-box input:focus {
            outline: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .filter-toggle {
            padding: 16px 24px;
            background: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            color: #475569;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            transition: all 0.2s;
        }
        .filter-toggle:hover { background: #f8fafc; }
        .filter-toggle.active { background: #0f766e; color: white; }
        .genre-filters {
            display: none;
            flex-wrap: wrap;
            gap: 10px;
            padding: 15px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .genre-filters.show { display: flex; }
        .genre-btn {
            padding: 10px 18px;
            border: 2px solid #e2e8f0;
            background: white;
            border-radius: 25px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            color: #64748b;
            transition: all 0.2s;
        }
        .genre-btn:hover { border-color: #0f766e; color: #0f766e; }
        .genre-btn.active {
            background: #0f766e;
            border-color: #0f766e;
            color: white;
        }
        .product-grid {
            flex: 1;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 20px;
            overflow-y: auto;
            padding: 10px 5px;
            align-content: start;
        }
        .product-card {
            background: white;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 16px 14px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .product-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            border-color: #0f766e;
        }
        .product-cover-wrapper {
            width: 120px;
            height: 170px;
            overflow: hidden;
            border-radius: 6px;
            background: #f8fafc;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: box-shadow 0.2s;
            flex-shrink: 0;
        }
        .product-card:hover .product-cover-wrapper {
            box-shadow: 0 6px 16px rgba(0,0,0,0.15);
        }
        .product-cover {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .product-info {
            padding: 12px 0 0 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            width: 100%;
        }
        .product-name {
            font-weight: 600;
            font-size: 0.9rem;
            color: #1e293b;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            margin-bottom: 6px;
        }
        .product-genre {
            font-size: 0.75rem;
            color: #64748b;
            margin-bottom: 8px;
        }
        .product-bottom {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
        }
        .product-price {
            color: #0f766e;
            font-weight: 700;
            font-size: 1rem;
        }
        .product-stock {
            font-size: 0.8rem;
            color: #94a3b8;
        }
        .no-cover {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #cbd5e1;
            font-size: 2.5rem;
            background: #f1f5f9;
        }
        /* Right Panel */
        .right-panel {
            display: flex;
            flex-direction: column;
            gap: 15px;
            height: 100%;
            overflow: hidden;
        }
        .profile-card {
            background: white;
            border-radius: 12px;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            flex-shrink: 0;
        }
        .profile-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%);
            color: white;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }
        .profile-info h4 { margin: 0; font-size: 0.9rem; color: #1e293b; }
        .profile-info span { font-size: 0.75rem; color: #64748b; }
        .logout-btn {
            margin-left: auto;
            color: #ef4444;
            text-decoration: none;
            padding: 8px;
            border-radius: 8px;
        }
        .cart-section {
            background: white;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            flex: 1;
            padding: 16px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        .cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 12px;
            border-bottom: 2px dashed #e2e8f0;
        }
        .cart-header h3 { margin: 0; font-size: 1rem; color: #0f172a; font-weight: 700; }
        .item-count {
            background: #f1f5f9;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            color: #475569;
        }
        .cart-items {
            flex: 1;
            overflow-y: auto;
            margin: 0 -8px 12px -8px;
            padding: 0 8px;
        }
        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .item-details { flex: 1; }
        .item-title { font-weight: 600; color: #334155; font-size: 0.85rem; margin-bottom: 2px; }
        .item-price-single { font-size: 0.75rem; color: #94a3b8; }
        .item-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            background: #f8fafc;
            padding: 3px;
            border-radius: 6px;
        }
        .qty-btn {
            width: 22px; height: 22px;
            border: none; background: white;
            border-radius: 4px;
            cursor: pointer;
            color: #64748b;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.75rem;
        }
        .qty-btn:hover { background: #0f766e; color: white; }
        .qty-display { font-weight: 700; font-size: 0.85rem; min-width: 18px; text-align: center; }
        .delete-btn {
            color: #ef4444; border: none; background: none;
            cursor: pointer; padding: 4px; margin-left: 4px;
            opacity: 0.6;
        }
        .delete-btn:hover { opacity: 1; }
        .billing-section {
            background: #f8fafc;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 12px;
        }
        .bill-row {
            display: flex; justify-content: space-between;
            margin-bottom: 6px; font-size: 0.85rem; color: #64748b;
        }
        .bill-total {
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px dashed #cbd5e1;
            font-weight: 700;
            color: #0f172a;
            font-size: 1rem;
        }
        .input-group { margin-bottom: 8px; }
        .pos-input {
            width: 100%; padding: 10px;
            border: 1px solid #e2e8f0; border-radius: 8px;
            font-size: 0.85rem;
        }
        .pos-input:focus { border-color: #0f766e; outline: none; }
        .pay-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%);
            color: white; border: none;
            border-radius: 10px;
            font-weight: 700; font-size: 0.95rem;
            cursor: pointer;
            text-transform: uppercase;
        }
        .pay-btn:disabled { background: #cbd5e1; cursor: not-allowed; }
        .member-badge {
            background: #d1fae5;
            color: #065f46;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-left: 8px;
        }
        .discount-info {
            background: #fef3c7;
            color: #92400e;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 0.8rem;
            margin-bottom: 8px;
            display: none;
        }
        .discount-info.show { display: block; }
        .discount-row {
            display: flex;
            gap: 8px;
        }
        .discount-row input {
            flex: 1;
        }
        .discount-row span {
            display: flex;
            align-items: center;
            color: #64748b;
            font-weight: 600;
        }
        @media (max-width: 1024px) {
            .pos-container { grid-template-columns: 1fr; display: flex; flex-direction: column-reverse; }
            .content { height: auto; overflow: visible; }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <?php 
        $role = $_SESSION['user_role'];
        require_once 'sidebar.php'; 
        ?>
        <main class="main-content" style="padding: 0 !important; width: 100%;">
            <div class="content">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
                <?php endif; ?>
                <div class="pos-container">
                    <div class="product-section">
                        <div class="search-filter-area">
                            <div class="search-box">
                                <input type="text" id="searchInput" placeholder="Cari buku..." onkeyup="searchProducts()">
                            </div>
                            <button class="filter-toggle" onclick="toggleFilters()">
                                <i class="fas fa-filter"></i> Filter Genre
                            </button>
                        </div>
                        <div class="genre-filters" id="genreFilters">
                            <button class="genre-btn active" data-genre="" onclick="filterByGenre(this, '')">Semua</button>
                            <?php while ($g = $genre_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                            <button class="genre-btn" data-genre="<?php echo $g['id']; ?>" onclick="filterByGenre(this, '<?php echo $g['id']; ?>')">
                                <?php echo $g['nama_kategori']; ?>
                            </button>
                            <?php endwhile; ?>
                        </div>
                        <div id="productGrid" class="product-grid"></div>
                    </div>
                    <div class="right-panel">
                        <div class="profile-card">
                            <div class="profile-avatar"><?php echo strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?></div>
                            <div class="profile-info">
                                <h4><?php echo $_SESSION['nama_lengkap']; ?></h4>
                                <span><?php echo ucfirst($_SESSION['user_role']); ?></span>
                            </div>
                            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i></a>
                        </div>
                        <div class="cart-section">
                            <div class="cart-header">
                                <h3>Keranjang</h3>
                                <div class="item-count" id="itemCount">0 Item</div>
                            </div>
                            <div class="cart-items" id="cartItems">
                                <div style="text-align: center; color: #94a3b8; padding: 30px 0;">
                                    <i class="fas fa-shopping-basket" style="font-size: 2.5rem; margin-bottom: 10px; opacity: 0.3;"></i>
                                    <p>Keranjang kosong</p>
                                </div>
                            </div>
                            <div class="billing-section">
                                <div class="bill-row"><span>Subtotal</span><span id="subtotal">Rp 0</span></div>
                                <div class="bill-row"><span>Diskon</span><span id="diskonAmount">Rp 0</span></div>
                                <div class="bill-row"><span>PPN (10%)</span><span id="ppnAmount">Rp 0</span></div>
                                <div class="bill-total bill-row"><span>Total</span><span id="total">Rp 0</span></div>
                            </div>
                            <div class="input-group">
                                <select id="member_id" class="pos-input" onchange="onMemberChange()">
                                    <option value="">Pilih Member (Opsional)</option>
                                    <?php foreach ($members as $m): ?>
                                        <option value="<?php echo $m['id']; ?>" data-name="<?php echo htmlspecialchars($m['nama_lengkap']); ?>">
                                            <?php echo $m['id_member']; ?> - <?php echo htmlspecialchars($m['nama_lengkap']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="discount-info" id="memberDiscountInfo">
                                <i class="fas fa-tag"></i> Member mendapat diskon 10% untuk pembelian 2 buku atau lebih!
                            </div>
                            <div class="input-group">
                                <div class="discount-row">
                                    <input type="number" id="diskonInput" class="pos-input" placeholder="Diskon tambahan" value="0" min="0" max="100" onkeyup="updateSummary()" onchange="updateSummary()">
                                    <span>%</span>
                                </div>
                            </div>
                            <div class="input-group">
                                <input type="number" id="paymentInput" class="pos-input" placeholder="Bayar (Rp)" onkeyup="calculateChange()">
                                <div style="display: flex; justify-content: space-between; font-size: 0.8rem; color: #0f766e; margin-top: 4px; font-weight: 600;">
                                    <span>Kembalian:</span><span id="change">Rp 0</span>
                                </div>
                            </div>
                            <input type="hidden" id="note" value="">
                            <button class="pay-btn" id="processBtn" onclick="processTransaction()" disabled>
                                <i class="fas fa-print"></i> Proses & Cetak
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>


    <script>
        let cart = [];
        let products = [];
        let currentGenre = '';
        let selectedMember = null;

        window.onload = function() { searchProducts(); };

        function toggleFilters() {
            const filters = document.getElementById('genreFilters');
            const btn = document.querySelector('.filter-toggle');
            filters.classList.toggle('show');
            btn.classList.toggle('active');
        }

        function filterByGenre(btn, genreId) {
            document.querySelectorAll('.genre-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            currentGenre = genreId;
            searchProducts();
        }

        function searchProducts() {
            const keyword = document.getElementById('searchInput').value;
            let url = `penjualan.php?action=search_buku&keyword=${encodeURIComponent(keyword)}`;
            if (currentGenre) url += `&genre_id=${currentGenre}`;
            
            fetch(url)
                .then(response => response.json())
                .then(data => {
                    products = data;
                    displayProducts(data);
                });
        }

        function displayProducts(products) {
            const grid = document.getElementById('productGrid');
            grid.innerHTML = '';
            if (products.length === 0) {
                grid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; color: #94a3b8; padding: 40px;"><i class="fas fa-book" style="font-size: 3rem; opacity: 0.3; display: block; margin-bottom: 10px;"></i><p>Tidak ada buku ditemukan</p></div>';
                return;
            }
            products.forEach(product => {
                const card = document.createElement('div');
                card.className = 'product-card';
                card.onclick = () => addToCart(product);
                
                let coverHtml = '';
                if (product.gambar) {
                    coverHtml = `<img src="assets/img/buku/${product.gambar}" class="product-cover" onerror="this.parentElement.innerHTML='<div class=\\'no-cover\\'><i class=\\'fas fa-book\\'></i></div>'">`;
                } else {
                    coverHtml = `<div class="no-cover"><i class="fas fa-book"></i></div>`;
                }
                
                card.innerHTML = `
                    <div class="product-cover-wrapper">${coverHtml}</div>
                    <div class="product-info">
                        <div class="product-name">${product.nama_buku}</div>
                        ${product.genre ? `<span class="product-genre">${product.genre}</span>` : ''}
                        <div class="product-bottom">
                            <div class="product-price">${formatCurrency(product.harga_jual)}</div>
                            <div class="product-stock">${product.stok} pcs</div>
                        </div>
                    </div>
                `;
                grid.appendChild(card);
            });
        }

        function onMemberChange() {
            const select = document.getElementById('member_id');
            const discountInfo = document.getElementById('memberDiscountInfo');
            
            if (select.value) {
                selectedMember = {
                    id: select.value,
                    name: select.options[select.selectedIndex].dataset.name
                };
                discountInfo.classList.add('show');
            } else {
                selectedMember = null;
                discountInfo.classList.remove('show');
            }
            updateSummary();
        }

        function getTotalBooks() {
            return cart.reduce((sum, item) => sum + item.quantity, 0);
        }

        function addToCart(product) {
            if (product.stok <= 0) return;
            const existing = cart.find(item => item.id === product.id);
            if (existing) {
                if (existing.quantity < product.stok) existing.quantity++;
                else return;
            } else {
                cart.push({
                    id: product.id,
                    nama_buku: product.nama_buku,
                    price: parseFloat(product.harga_jual),
                    quantity: 1,
                    max_stock: product.stok
                });
            }
            updateCartDisplay();
        }

        function updateCartDisplay() {
            const cartItems = document.getElementById('cartItems');
            const totalBooks = getTotalBooks();
            document.getElementById('itemCount').textContent = totalBooks + ' Item';
            
            if (cart.length === 0) {
                cartItems.innerHTML = `<div style="text-align: center; color: #94a3b8; padding: 30px 0;"><i class="fas fa-shopping-basket" style="font-size: 2.5rem; margin-bottom: 10px; opacity: 0.3;"></i><p>Keranjang kosong</p></div>`;
                updateSummary();
                return;
            }
            cartItems.innerHTML = '';
            cart.forEach((item, index) => {
                const el = document.createElement('div');
                el.className = 'cart-item';
                el.innerHTML = `
                    <div class="item-details">
                        <div class="item-title">${item.nama_buku}</div>
                        <div class="item-price-single">${formatCurrency(item.price)}</div>
                    </div>
                    <div class="item-actions">
                        <button class="qty-btn" onclick="updateQuantity(${index}, -1)">-</button>
                        <span class="qty-display">${item.quantity}</span>
                        <button class="qty-btn" onclick="updateQuantity(${index}, 1)">+</button>
                    </div>
                    <button class="delete-btn" onclick="removeFromCart(${index})"><i class="fas fa-trash-alt"></i></button>
                `;
                cartItems.appendChild(el);
            });
            updateSummary();
        }

        function updateQuantity(index, change) {
            const item = cart[index];
            const newQty = item.quantity + change;
            if (newQty >= 1 && newQty <= item.max_stock) {
                item.quantity = newQty;
                updateCartDisplay();
            }
        }

        function removeFromCart(index) {
            cart.splice(index, 1);
            updateCartDisplay();
        }

        function updateSummary() {
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const totalBooks = getTotalBooks();
            
            // Member discount: 10% if member and >= 2 books
            let memberDiskonPersen = 0;
            if (selectedMember && totalBooks >= 2) {
                memberDiskonPersen = 10;
            }
            
            // Additional discount from input (%)
            let additionalDiskonPersen = parseFloat(document.getElementById('diskonInput').value) || 0;
            if (additionalDiskonPersen > 100) additionalDiskonPersen = 100;
            if (additionalDiskonPersen < 0) additionalDiskonPersen = 0;
            
            // Total discount percentage
            const totalDiskonPersen = memberDiskonPersen + additionalDiskonPersen;
            const diskonAmount = subtotal * (totalDiskonPersen / 100);
            
            const afterDiskon = Math.max(0, subtotal - diskonAmount);
            const ppn = afterDiskon * 0.1;
            const total = afterDiskon + ppn;
            
            document.getElementById('subtotal').textContent = formatCurrency(subtotal);
            document.getElementById('diskonAmount').textContent = totalDiskonPersen > 0 ? `-${formatCurrency(diskonAmount)} (${totalDiskonPersen}%)` : 'Rp 0';
            document.getElementById('ppnAmount').textContent = formatCurrency(ppn);
            document.getElementById('total').textContent = formatCurrency(total);
            
            calculateChange();
        }

        function calculateChange() {
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const totalBooks = getTotalBooks();
            
            let memberDiskonPersen = 0;
            if (selectedMember && totalBooks >= 2) {
                memberDiskonPersen = 10;
            }
            
            let additionalDiskonPersen = parseFloat(document.getElementById('diskonInput').value) || 0;
            if (additionalDiskonPersen > 100) additionalDiskonPersen = 100;
            if (additionalDiskonPersen < 0) additionalDiskonPersen = 0;
            
            const totalDiskonPersen = memberDiskonPersen + additionalDiskonPersen;
            const diskonAmount = subtotal * (totalDiskonPersen / 100);
            const afterDiskon = Math.max(0, subtotal - diskonAmount);
            const total = afterDiskon + (afterDiskon * 0.1);
            
            const payment = parseFloat(document.getElementById('paymentInput').value) || 0;
            document.getElementById('change').textContent = formatCurrency(Math.max(0, payment - total));
            document.getElementById('processBtn').disabled = cart.length === 0 || payment < total;
        }

        function processTransaction() {
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const totalBooks = getTotalBooks();
            
            let memberDiskonPersen = 0;
            if (selectedMember && totalBooks >= 2) {
                memberDiskonPersen = 10;
            }
            
            let additionalDiskonPersen = parseFloat(document.getElementById('diskonInput').value) || 0;
            const totalDiskonPersen = memberDiskonPersen + additionalDiskonPersen;
            const diskonAmount = subtotal * (totalDiskonPersen / 100);
            
            const afterDiskon = Math.max(0, subtotal - diskonAmount);
            const ppn = afterDiskon * 0.1;
            const total = afterDiskon + ppn;
            const payment = parseFloat(document.getElementById('paymentInput').value);
            
            if (payment < total) { alert('Pembayaran kurang!'); return; }
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="process_transaction">
                <input type="hidden" name="items" value='${JSON.stringify(cart)}'>
                <input type="hidden" name="member_id" value="${document.getElementById('member_id').value}">
                <input type="hidden" name="diskon" value="${diskonAmount}">
                <input type="hidden" name="ppn" value="${ppn}">
                <input type="hidden" name="total_harga" value="${total}">
                <input type="hidden" name="total_bayar" value="${payment}">
                <input type="hidden" name="kembalian" value="${payment - total}">
                <input type="hidden" name="note" value="Diskon: ${totalDiskonPersen}%${selectedMember ? ' (Member: ' + selectedMember.name + ')' : ''}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function formatCurrency(amount) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(amount));
        }
    </script>
</body>
</html>
