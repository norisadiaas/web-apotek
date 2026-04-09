<?php
include '../koneksi.php';

// ambil kode dari URL
$kodeobat = $_GET['kodeobat'];

// ambil data obat
$query = mysqli_query($koneksi, "SELECT * FROM stock WHERE kodeobat='$kodeobat'");
$data = mysqli_fetch_assoc($query);

// kalau tidak ditemukan
if (!$data) {
    echo "Data tidak ditemukan";
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Obat</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f4f6f9;
        }

        .card {
            border-radius: 15px;
        }

        .img-obat {
            width: 100%;
            max-height: 300px;
            object-fit: cover;
            border-radius: 10px;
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

<div class="container mt-5">

    <div class="card shadow p-4">

        <div class="row">

            <!-- Gambar -->
            <div class="col-md-5">
                <img src="../uploads/<?= $data['gambar']; ?>" class="img-obat">
            </div>

            <!-- Detail -->
            <div class="col-md-7">
                <h3><?= $data['namaobat']; ?></h3>

                <p><b>Harga:</b> Rp <?= number_format($data['harga']); ?></p>
                <p><b>Stok:</b> <?= $data['stock']; ?></p>
                <p><b>Kadaluwarsa:</b> <?= $data['kadaluwarsa']; ?></p>

                <hr>

                <p><b>Deskripsi:</b><br>
                <?= $data['deskripsi']; ?></p>

                <p><b>Gejala yang diatasi:</b><br>
                <?= $data['gejala']; ?></p>

                <a href="cekobat.php" class="btn btn-secondary mt-3">Kembali</a>
                <a href="chatbot.php" class="btn btn-custom mt-3">Konsultasi</a>
            </div>

        </div>

    </div>

</div>

</body>
</html>