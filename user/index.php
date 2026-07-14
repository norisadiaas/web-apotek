<?php
include '../koneksi.php';

// Ambil data informasi apotek
$fileInfo = 'data_informasi_apotek.json';

if (file_exists($fileInfo)) {
    $info = json_decode(file_get_contents($fileInfo), true);
}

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

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>

        html, body{
            height:100%;
        }

        body{
            display:flex;
            flex-direction:column;
            background-color:#f8f9fa;
            font-family:Arial, sans-serif;
        }

        .content{
            flex:1;
        }

        /* NAVBAR */
        .navbar{
            padding:16px 0;
        }

        /* HERO */
        .hero-section{
            background:linear-gradient(135deg, #eef9f1, #f8fffa);
            padding:80px 25px 50px;
            border-radius:28px;
            margin-top:40px;
            box-shadow:0 4px 18px rgba(0,0,0,0.05);
        }

        .hero-logo{
            width:180px;
            height:180px;
            object-fit:contain;
            margin-bottom:20px;
        }

        .hero-title{
            font-size:52px;
            font-weight:800;
            color:#198754;
            line-height:1.2;
        }

        .hero-subtitle{
            font-size:20px;
            color:#6c757d;
            margin-top:15px;
        }

        /* INFO BAR */
        .info-bar{
            background:white;
            border-radius:20px;
            padding:25px;
            margin-top:45px;
            box-shadow:0 4px 15px rgba(0,0,0,0.05);
        }

        .info-item{
            text-align:center;
            padding:10px 25px;
        }

        .info-icon{
            font-size:38px;
            margin-bottom:10px;
        }

        .info-title{
            font-size:20px;
            font-weight:700;
            color:#198754;
            margin-bottom:10px;
        }

        .info-text{
            color:#495057;
            line-height:1.8;
            font-size:16px;
        }

        /* PRODUK */
        .produk-wrapper{
            max-width:1100px;
            margin:0 auto;
        }

        .produk-grid{
            justify-content:center;
        }

        .produk-box{
            background:#ffffff;
            border:1px solid #e8e8e8;
            border-radius:18px;
            padding:18px;
            text-align:center;
            height:100%;
            transition:0.3s;
            box-shadow:0 4px 14px rgba(0,0,0,0.06);
        }

        .produk-box:hover{
            transform:translateY(-6px);
        }

        .produk-img{
            width:100%;
            height:170px;
            object-fit:cover;
            border-radius:12px;
            margin-bottom:14px;
            background:#f8f9fa;
        }

        .produk-badge{
            display:inline-block;
            background:#d1f2db;
            color:#198754;
            font-size:12px;
            font-weight:600;
            padding:6px 12px;
            border-radius:20px;
            margin-bottom:10px;
        }

        .produk-title{
            font-size:18px;
            font-weight:600;
            margin-bottom:8px;
            min-height:44px;
        }

        .produk-harga{
            font-size:17px;
            font-weight:700;
            color:#198754;
            margin-bottom:14px;
        }

        .section-title{
            font-weight:700;
        }

        .section-subtitle{
            color:#6c757d;
        }

        /* MENU */
        .menu-card{
            border:none;
            border-radius:18px;
            transition:0.3s;
        }

        .menu-card:hover{
            transform:translateY(-5px);
        }

        .menu-icon{
            font-size:45px;
        }

        /* FLOATING WA */
        .floating-wa{
            position:fixed;
            bottom:25px;
            right:25px;
            width:70px;
            height:70px;
            background:#25d366;
            border-radius:50%;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:38px;
            color:white;
            text-decoration:none;
            box-shadow:0 6px 18px rgba(0,0,0,0.25);
            z-index:999;
            animation:pulse 1.8s infinite;
            transition:0.3s;
        }

        .floating-wa:hover{
            transform:scale(1.1);
            color:white;
            background:#1ebe5d;
        }

        @keyframes pulse{

            0%{
                box-shadow:0 0 0 0 rgba(37,211,102,0.7);
            }

            70%{
                box-shadow:0 0 0 18px rgba(37,211,102,0);
            }

            100%{
                box-shadow:0 0 0 0 rgba(37,211,102,0);
            }

        }

        footer{
            margin-top:auto;
        }

        @media(max-width:768px){

            .hero-logo{
                width:140px;
                height:140px;
            }

            .hero-title{
                font-size:34px;
            }

            .hero-subtitle{
                font-size:16px;
            }

            .info-item{
                margin-bottom:20px;
            }

            .floating-wa{
                width:60px;
                height:60px;
                font-size:32px;
            }

        }

    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">

    <div class="container">

        <a class="navbar-brand fw-bold fs-3" href="#">
            <?= htmlspecialchars($info['nama_apotek'] ?? 'Apotek Rakyat Sehat Farma'); ?>
        </a>

        <div class="ms-auto">

            <a href="index.php" class="btn btn-light btn-sm">
                Home
            </a>

            <a href="cekobat.php" class="btn btn-light btn-sm">
                Cek Obat
            </a>

            <a href="chatbot.php" class="btn btn-light btn-sm">
                Sisehat
            </a>

        </div>

    </div>

</nav>

<div class="content">

<!-- HERO -->
<div class="container">

    <div class="hero-section text-center">

        <img src="../img/logo.png"
             alt="Logo Apotek"
             class="hero-logo">

        <h1 class="hero-title">
            <?= htmlspecialchars($info['nama_apotek'] ?? 'Apotek'); ?>
        </h1>

        <p class="hero-subtitle">
            Cek ketersediaan obat dan dapatkan rekomendasi sesuai keluhan Anda
        </p>

        <!-- INFO BAR -->
        <div class="info-bar">

            <div class="row">

                <!-- ALAMAT -->
                <div class="col-md-6">

                    <div class="info-item">

                        <div class="info-icon">
                            📍
                        </div>

                        <div class="info-title">
                            Alamat
                        </div>

                        <div class="info-text">
                            <?= nl2br(htmlspecialchars($info['alamat'] ?? 'Alamat belum tersedia')); ?>
                        </div>

                    </div>

                </div>

                <!-- JAM -->
                <div class="col-md-6">

                    <div class="info-item">

                        <div class="info-icon">
                            ⏰
                        </div>

                        <div class="info-title">
                            Jam Operasional
                        </div>

                        <div class="info-text">
                            <?= nl2br(htmlspecialchars($info['jam_operasional'] ?? 'Belum tersedia')); ?>
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<!-- PRODUK -->
<div class="container mt-5">

    <div class="produk-wrapper">

        <div class="text-center mb-4">

            <h3 class="section-title">
                Rekomendasi Produk
            </h3>

            <p class="section-subtitle">
                Produk yang banyak dicari pelanggan bulan ini
            </p>

        </div>

        <div class="row produk-grid">

            <?php if (mysqli_num_rows($queryTerlaris) > 0) { ?>

                <?php while ($data = mysqli_fetch_assoc($queryTerlaris)) { ?>

                    <div class="col-md-6 col-lg-3 mb-4 d-flex">

                        <div class="produk-box w-100">

                            <?php if (!empty($data['gambar'])) { ?>

                                <img src="../uploads/<?php echo $data['gambar']; ?>"
                                     alt="<?php echo $data['namaobat']; ?>"
                                     class="produk-img">

                            <?php } else { ?>

                                <div class="produk-img d-flex align-items-center justify-content-center text-muted">
                                    Tidak ada gambar
                                </div>

                            <?php } ?>

                            <div class="produk-badge">
                                Populer
                            </div>

                            <div class="produk-title">
                                <?php echo $data['namaobat']; ?>
                            </div>

                            <div class="produk-harga">
                                Rp <?php echo number_format($data['harga'], 0, ',', '.'); ?>
                            </div>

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

<!-- MENU -->
<div class="container mt-4">

    <div class="row text-center justify-content-center">

        <!-- STOK -->
        <div class="col-md-5 mb-4">

            <div class="card menu-card p-4 shadow-sm h-100">

                <div class="menu-icon">
                    💊
                </div>

                <h4 class="mt-3">
                    Stok Obat
                </h4>

                <p>
                    Cek ketersediaan obat
                </p>

                <a href="cekobat.php" class="btn btn-success btn-sm">
                    Cek Sekarang
                </a>

            </div>

        </div>

        <!-- INFORMASI -->
        <div class="col-md-5 mb-4">

            <div class="card menu-card p-4 shadow-sm h-100">

                <div class="menu-icon">
                    ℹ️
                </div>

                <h4 class="mt-3">
                    Informasi
                </h4>

                <p>
                    Informasi tentang apotek
                </p>

                <a href="informasiapotek.php" class="btn btn-success btn-sm">
                    Lihat
                </a>

            </div>

        </div>

        <!-- CHATBOT -->
        <div class="col-md-5 mb-4">

            <div class="card menu-card p-4 shadow-sm h-100">

                <div class="menu-icon">
                    🤖
                </div>

                <h4 class="mt-3">
                    Sisehat
                </h4>

                <p>
                    Chatbot konsultasi rekomendasi obat
                </p>

                <a href="chatbot.php" class="btn btn-success btn-sm">
                    Mulai Chat
                </a>

            </div>

        </div>

        <!-- RESEP -->
        <div class="col-md-5 mb-4">

            <div class="card menu-card p-4 shadow-sm h-100">

                <div class="menu-icon">
                    📄
                </div>

                <h4 class="mt-3">
                    Resep Dokter
                </h4>

                <p>
                    Cek ketersediaan obat resep oleh apoteker
                </p>

                <a href="tanyaresep.php" class="btn btn-success btn-sm">
                    Mulai Tanya
                </a>

            </div>

        </div>

    </div>

</div>

</div>

<!-- FLOATING WHATSAPP -->
<a href="https://wa.me/<?= htmlspecialchars($info['whatsapp']); ?>?text=Halo%20saya%20ingin%20bertanya%20tentang%20obat"
   class="floating-wa"
   target="_blank">

    💬

</a>

<!-- FOOTER -->
<footer class="bg-success text-white text-center p-3">

    <p class="mb-0">
        &copy; 2026 <?= htmlspecialchars($info['nama_apotek'] ?? 'Apotek Rakyat Sehat Farma'); ?>
    </p>

</footer>

</body>
</html>