<?php
require_once 'config/config.php';

// Redirect to dashboard if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcana Store - Toko Buku Digital</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Base Reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            color: #1f2937;
            line-height: 1.5;
            overflow-x: hidden;
            background-color: #f0fdfa; /* Light mint background */
        }

        /* Color Variables */
        :root {
            --dark-teal: #164f5b; /* Navbar, Stats, Footer */
            --light-mint: #f0fdfa; /* Features BG */
            --accent-aqua: #6beacb; /* Masuk Button */
            --white: #ffffff;
        }

        /* Navbar */
        .navbar {
            background-color: var(--dark-teal);
            padding: 1.25rem 0;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .nav-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .brand {
            color: white;
            font-weight: 700;
            font-size: 1.1rem;
            text-decoration: none;
        }

        .btn-nav-login {
            background-color: var(--accent-aqua);
            color: #111827;
            padding: 0.5rem 2rem;
            border-radius: 9999px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: opacity 0.2s;
        }

        .btn-nav-login:hover {
            opacity: 0.9;
        }

        /* Hero */
        .hero {
            position: relative;
            height: 600px;
            margin-top: 60px;
            background-image: url('assets/img/library 1.png');
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
        }

        .hero-overlay {
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.5); /* Hitam transparan */
            z-index: 1;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 800px;
            padding: 0 1rem;
        }

        .hero h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            line-height: 1.2;
        }

        .hero p {
            font-size: 1.1rem;
            margin-bottom: 2.5rem;
            opacity: 0.9;
            font-weight: 400;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .btn-hero {
            background-color: white;
            color: #1f2937;
            padding: 0.75rem 2.5rem;
            border-radius: 999px;
            text-decoration: none;
            font-weight: 700;
            display: inline-block;
            transition: transform 0.2s;
        }

        .btn-hero:hover {
            transform: scale(1.05);
        }

        /* Features */
        .features {
            padding: 5rem 0;
            background-color: var(--light-mint);
        }

        .section-title {
            text-align: center;
            font-size: 1.5rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 3rem;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
        }

        .feature-card {
            background: white;
            padding: 3rem 2rem;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .feature-card h3 {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 0.75rem;
            color: #111827;
        }

        .feature-card p {
            font-size: 0.75rem; /* Small text as in image */
            color: #6b7280;
            line-height: 1.6;
        }

        /* Stats */
        .stats {
            background-color: var(--dark-teal);
            color: white;
            padding: 4rem 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            text-align: center;
            gap: 2rem;
        }

        .stat-item h3 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }

        .stat-item p {
            font-size: 0.9rem;
            opacity: 0.9;
            font-weight: 400;
        }

        /* CTA */
        .cta {
            background-color: white;
            padding: 6rem 0;
            text-align: center;
        }

        .cta h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 1rem;
        }

        .cta p {
            color: #4b5563;
            margin-bottom: 1.5rem;
            font-size: 1rem;
        }

        .btn-cta-link {
            color: #3b8c86; /* Teal text link */
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
        }

        /* Footer */
        .footer {
            background-color: var(--dark-teal);
            color: white;
            padding: 3rem 0;
            text-align: center;
            font-size: 0.75rem;
        }

        .footer p {
            opacity: 0.8;
            margin-bottom: 0.5rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero h1 { font-size: 2rem; }
            .features-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 2rem 1rem; }
            .nav-content { padding: 0 1rem; }
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="container nav-content">
            <a href="#" class="brand">Arcana Store</a>
            <a href="login.php" class="btn-nav-login">Masuk</a>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-overlay"></div>
        <div class="hero-content">
            <h1>Toko Buku Digital yang<br>Lengkap & Terjangkau</h1>
            <p>Mulai perjalanan membaca kamu dengan koleksi buku terbaik dan rekomendasi personal</p>
            <a href="login.php" class="btn-hero">Mulai Sekarang</a>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <h2 class="section-title">Fitur Unggulan</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <h3>Point of Sale</h3>
                    <p>Sistem kasir modern dengan interface yang mudah digunakan. Proses transaksi cepat dan efisien dengan fitur pencarian obat otomatis.</p>
                </div>
                <div class="feature-card">
                    <h3>Laporan Lengkap</h3>
                    <p>Laporan penjualan harian, bulanan, dan tahunan. Analisis data yang akurat untuk membantu pengambilan keputusan bisnis.</p>
                </div>
                <div class="feature-card">
                    <h3>Manajemen Stok</h3>
                    <p>Kelola stok buku dengan mudah. Sistem alert untuk stok menipis dan manajemen pembelian dari supplier.</p>
                </div>
                <div class="feature-card">
                    <h3>Multi User</h3>
                    <p>Sistem dengan 3 level akses: Admin, Kasir, dan Gudang. Setiap user memiliki hak akses sesuai perannya.</p>
                </div>
                <div class="feature-card">
                    <h3>Diskon & PPN</h3>
                    <p>Fitur diskon fleksibel dan perhitungan PPN otomatis. Struk transaksi yang lengkap dan profesional.</p>
                </div>
                <div class="feature-card">
                    <h3>Pembayaran Mudah</h3>
                    <p>Proses pembayaran yang cepat dengan perhitungan kembalian otomatis. Dukungan untuk berbagai metode pembayaran.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <h3>100%</h3>
                    <p>Akurat</p>
                </div>
                <div class="stat-item">
                    <h3>24/7</h3>
                    <p>Tersedia</p>
                </div>
                <div class="stat-item">
                    <h3>3</h3>
                    <p>Level Akses</p>
                </div>
                <div class="stat-item">
                    <h3>∞</h3>
                    <p>Transaksi</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta">
        <div class="container">
            <h2>Siap Memulai?</h2>
            <p>Temukan pengalaman pengelolaan toko buku yang lebih rapi, cepat, dan modern dengan sistem kami.</p>
            <a href="login.php" class="btn-cta-link">Login Sekarang!</a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>2025 Arcana Store. All Right Reserved.</p>
            <p>Dibuat dengan sepenuh hati untuk memudahkan anda.</p>
        </div>
    </footer>

</body>
</html>
