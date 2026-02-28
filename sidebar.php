<?php
// Deteksi halaman saat ini
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="sidebar">
    <div class="sidebar-header">
        <h2><?php echo APP_NAME; ?></h2>
    </div>
    
    <ul class="sidebar-nav">
        <li class="nav-item">
            <a href="dashboard.php" class="nav-link <?php echo ($current_page === 'dashboard.php') ? 'active' : ''; ?>">
                Dashboard
            </a>
        </li>
        
        <?php if ($role === 'admin' || $role === 'kasir'): ?>
        <li class="nav-item">
            <a href="penjualan.php" class="nav-link <?php echo ($current_page === 'penjualan.php') ? 'active' : ''; ?>">
                Penjualan
            </a>
        </li>
        <li class="nav-item">
            <a href="laporan_penjualan.php" class="nav-link <?php echo ($current_page === 'laporan_penjualan.php') ? 'active' : ''; ?>">
                Laporan Penjualan
            </a>
        </li>
        <?php endif; ?>
        
        <?php if ($role === 'admin' || $role === 'gudang'): ?>
        <li class="nav-item">
            <a href="buku.php" class="nav-link <?php echo ($current_page === 'buku.php') ? 'active' : ''; ?>">
                Data Buku
            </a>
        </li>
        <li class="nav-item">
            <a href="pembelian.php" class="nav-link <?php echo ($current_page === 'pembelian.php') ? 'active' : ''; ?>">
                Pembelian
            </a>
        </li>
        <li class="nav-item">
            <a href="stok.php" class="nav-link <?php echo ($current_page === 'stok.php') ? 'active' : ''; ?>">
                Stok Buku
            </a>
        </li>
        <?php endif; ?>
        
        <?php if ($role === 'admin'): ?>
        <li class="nav-item">
            <a href="kategoribuku.php" class="nav-link <?php echo ($current_page === 'kategoribuku.php') ? 'active' : ''; ?>">
                Genre Buku
            </a>
        </li>
        <li class="nav-item">
            <a href="supplier.php" class="nav-link <?php echo ($current_page === 'supplier.php') ? 'active' : ''; ?>">
                Vendor
            </a>
        </li>
        <li class="nav-item">
            <a href="pelanggan.php" class="nav-link <?php echo ($current_page === 'pelanggan.php') ? 'active' : ''; ?>">
                Pelanggan
            </a>
        </li>
        <li class="nav-item">
            <a href="users.php" class="nav-link <?php echo ($current_page === 'users.php') ? 'active' : ''; ?>">
                Manajemen User
            </a>
        </li>
        <li class="nav-item">
            <a href="membership.php" class="nav-link <?php echo ($current_page === 'membership.php') ? 'active' : ''; ?>">
                Membership
            </a>
        </li>
        <li class="nav-item">
            <a href="rekomendasi.php" class="nav-link <?php echo ($current_page === 'rekomendasi.php') ? 'active' : ''; ?>">
                Rekomendasi
            </a>
        </li>
        <?php endif; ?>
        
        <li class="nav-item">
            <a href="logout.php" class="nav-link <?php echo ($current_page === 'logout.php') ? 'active' : ''; ?>">
                Logout
            </a>
        </li>
    </ul>
</nav>

<!-- Mobile Toggle Button -->
<button class="mobile-toggle" onclick="toggleSidebar()">
    <i>☰</i>
</button>

<script>
    function toggleSidebar() {
        const sidebar = document.querySelector('.sidebar');
        sidebar.classList.toggle('active');
        
        // Optional: Create overlay
        let overlay = document.querySelector('.sidebar-overlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.className = 'sidebar-overlay';
            overlay.onclick = toggleSidebar;
            document.body.appendChild(overlay);
        }
        overlay.classList.toggle('active');
    }
</script>