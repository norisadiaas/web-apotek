<?php
include '../koneksi.php';

// Ambil 4 produk paling sering dibeli bulan ini
$queryTerlaris = mysqli_query($koneksi, "
    SELECT s.kodeobat, s.namaobat, s.harga, s.gambar, SUM(d.jumlah) AS total_terjual
    FROM detail_penjualan d
    JOIN penjualan p ON d.id_penjualan = p.id_penjualan
    JOIN stock s ON d.kodeobat = s.kodeobat
    WHERE MONTH(p.tanggal) = MONTH(CURRENT_DATE())
      AND YEAR(p.tanggal) = YEAR(CURRENT_DATE())
    GROUP BY s.kodeobat, s.namaobat, s.harga, s.gambar
    ORDER BY total_terjual DESC
    LIMIT 4
");

if (!$queryTerlaris) {
    die("Query Error: " . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Apotek Rakyat Sehat Farma</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        html, body {
            height: 100%;
        }

        body {
            display: flex;
            flex-direction: column;
            background-color: #ffffff;
        }

        .content {
            flex: 1;
        }

        .hero-section {
            background: #eef9f1;
            padding: 45px 20px;
            border-radius: 16px;
            margin-top: 40px;
        }

        .hero-logo {
            width: 95px;
            height: 95px;
            object-fit: contain;
            margin-bottom: 15px;
        }

        .produk-wrapper {
            max-width: 1100px;
            margin: 0 auto;
        }

        .produk-grid {
            justify-content: center;
        }

        .produk-box {
            background: #ffffff;
            border: 1px solid #e8e8e8;
            border-radius: 18px;
            padding: 18px;
            text-align: center;
            height: 100%;
            transition: 0.3s;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
        }

        .produk-box:hover {
            transform: translateY(-6px);
        }

        .produk-img {
            width: 100%;
            height: 170px;
            object-fit: cover;
            border-radius: 12px;
            margin-bottom: 14px;
            background: #f8f9fa;
        }

        .produk-badge {
            display: inline-block;
            background: #d1f2db;
            color: #198754;
            font-size: 12px;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 20px;
            margin-bottom: 10px;
        }

        .produk-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
            min-height: 44px;
        }

        .produk-harga {
            font-size: 17px;
            font-weight: 700;
            color: #198754;
            margin-bottom: 14px;
        }

        .section-title {
            font-weight: 700;
        }

        .section-subtitle {
            color: #6c757d;
        }
    </style>
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-success">
  <div class="container">
    <a class="navbar-brand" href="#">Apotek Rakyat Sehat Farma</a>
    <div class="ms-auto">
        <a href="index.php" class="btn btn-light btn-sm">Home</a>
        <a href="cekobat.php" class="btn btn-light btn-sm">Cek Obat</a>
        <a href="chatbot.php" class="btn btn-light btn-sm">Sisehat</a>
    </div>
  </div>
</nav>

<div class="content">

<div class="container">
    <div class="hero-section text-center">
        <img src="../img/logo.png" alt="Logo Apotek" class="hero-logo">
        <h1>Selamat Datang di Apotek Rakyat Sehat Farma</h1>
        <p class="mb-0">Cek ketersediaan obat dan dapatkan rekomendasi sesuai keluhan Anda</p>
    </div>
</div>

<div class="container mt-5">
    <div class="produk-wrapper">
        <div class="text-center mb-4">
            <h3 class="section-title">Rekomendasi Produk</h3>
            <p class="section-subtitle">Produk yang banyak dicari pelanggan bulan ini</p>
        </div>

        <div class="row produk-grid">
            <?php if (mysqli_num_rows($queryTerlaris) > 0) { ?>
                <?php while ($data = mysqli_fetch_assoc($queryTerlaris)) { ?>
                    <div class="col-md-6 col-lg-3 mb-4 d-flex">
                        <div class="produk-box w-100">

                            <?php if (!empty($data['gambar'])) { ?>
                                <img src="../uploads/<?php echo $data['gambar']; ?>" alt="<?php echo $data['namaobat']; ?>" class="produk-img">
                            <?php } else { ?>
                                <div class="produk-img d-flex align-items-center justify-content-center text-muted">
                                    Tidak ada gambar
                                </div>
                            <?php } ?>

                            <div class="produk-badge">Populer</div>
                            <div class="produk-title"><?php echo $data['namaobat']; ?></div>
                            <div class="produk-harga">Rp <?php echo number_format($data['harga'], 0, ',', '.'); ?></div>
                            <a href="detailobat.php?kodeobat=<?php echo $data['kodeobat']; ?>" 
                            class="btn btn-outline-success btn-sm">
                            Lihat Obat
                            </a>
                        </div>
                    </div>
                <?php } ?>
            <?php } else { ?>
                <div class="col-12">
                    <div class="alert alert-light text-center shadow-sm">
                        Semoga sehat selalu.
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>
</div>

<div class="container mt-4">
    <div class="row text-center justify-content-center">

        <!-- Cek Stok -->
        <div class="col-md-5 mb-3">
            <div class="card p-3 shadow-sm">
                <h4>Stok Obat</h4>
                <p>Cek ketersediaan obat</p>
                <a href="cekobat.php" class="btn btn-success btn-sm">Cek Sekarang</a>
            </div>
        </div>

        <!-- Informasi -->
        <div class="col-md-5 mb-3">
            <div class="card p-3 shadow-sm">
                <h4>Informasi</h4>
                <p>Informasi tentang Apotek</p>
                <a href="informasiapotek.php" class="btn btn-success btn-sm">Lihat</a>
            </div>
        </div>

        <!-- Chatbot -->
        <div class="col-md-5 mb-3">
            <div class="card p-3 shadow-sm">
                <h4>Sisehat</h4>
                <p>ChatBot konsultasi rekomendasi obat</p>
                <a href="chatbot.php" class="btn btn-success btn-sm">Mulai Chat</a>
            </div>
        </div>

        <!-- Tanya Resep -->
        <div class="col-md-5 mb-3">
            <div class="card p-3 shadow-sm">
                <h4>Resep Dokter</h4>
                <p>Cek ketersediaan obat resep oleh apoteker</p>
                <a href="tanyaresep.php" class="btn btn-success btn-sm">Mulai Tanya</a>
            </div>
        </div>

    </div>
</div>

</div>

<footer class="bg-success text-white text-center mt-5 p-3">
    <p>&copy; 2026 Apotek Rakyat Sehat Farma</p>
</footer>

</body>
</html>