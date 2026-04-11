<?php
include '../koneksi.php';

// ambil keyword dari input
$keyword = isset($_GET['search']) ? $_GET['search'] : '';

// query dengan search
if ($keyword != '') {
    $data = mysqli_query($koneksi, "SELECT * FROM stock 
        WHERE namaobat LIKE '%$keyword%' 
        AND kadaluwarsa > DATE_ADD(CURDATE(), INTERVAL 30 DAY)
        ORDER BY namaobat ASC");
} else {
    $data = mysqli_query($koneksi, "SELECT * FROM stock 
        WHERE kadaluwarsa > DATE_ADD(CURDATE(), INTERVAL 30 DAY)
        ORDER BY namaobat ASC");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Obat</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f4f6f9;
        }

        .card {
            border-radius: 12px;
        }

        .card img {
            height: 150px;
            object-fit: cover;
        }

        .btn-custom {
            background-color: #28d17c;
            color: white;
            border: none;
        }

        .btn-custom:hover {
            background-color: #22b96d;
        }
    </style>
</head>

<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
  <div class="container">
    <a class="navbar-brand" href="#">Apotek Rakyat Sehat Farma</a>
    <div class="ms-auto">
        <a href="index.php" class="btn btn-light btn-sm">Home</a>
        <a href="stockobat.php" class="btn btn-light btn-sm">Cek Obat</a>
        <a href="chatbot.php" class="btn btn-light btn-sm">Sisehat</a>
    </div>
  </div>
</nav>

<div class="container mt-5">

    <h3 class="mb-4 text-center">Daftar Obat</h3>

    <!-- 🔍 FORM SEARCH -->
    <form method="GET" class="mb-4">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="input-group">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Cari nama obat..."
                           value="<?= $keyword ?>">
                    <button class="btn btn-success">Cari</button>
                </div>
            </div>
        </div>
    </form>

    <div class="row">

        <?php if (mysqli_num_rows($data) > 0) { ?>

            <?php while ($row = mysqli_fetch_assoc($data)) { ?>

            <div class="col-md-4 mb-4">
                <div class="card shadow-sm">

                    <img src="../uploads/<?= $row['gambar']; ?>" class="card-img-top">

                    <div class="card-body">
                        <h5><?= $row['namaobat']; ?></h5>

                        <p class="text-muted">
                            <?= substr($row['deskripsi'], 0, 80); ?>...
                        </p>

                        <p>
                            <b>Stok:</b> <?= $row['stock']; ?><br>
                            <b>Harga:</b> Rp <?= number_format($row['harga']); ?>
                        </p>

                        <a href="detailobat.php?kodeobat=<?= $row['kodeobat']; ?>" 
                        class="btn btn-custom btn-sm">
                        Lihat Detail
                        </a>
                    </div>

                </div>
            </div>

            <?php } ?>

        <?php } else { ?>

            <!-- kalau data tidak ditemukan -->
            <div class="text-center">
                <p class="text-muted">Obat tidak ditemukan 😢</p>
            </div>

        <?php } ?>

    </div>

</div>

</body>
</html>