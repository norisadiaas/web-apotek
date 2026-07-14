<?php
$file = 'data_informasi_apotek.json';

if (!file_exists($file)) {
    die("File data informasi apotek tidak ditemukan.");
}

$data = json_decode(file_get_contents($file), true);

if ($data == null) {
    die("File JSON rusak atau formatnya salah.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Informasi Apotek</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>

        body{
            background:#f5f7fa;
            font-family:Arial, sans-serif;
        }

        .navbar{
            box-shadow:0 2px 10px rgba(0,0,0,0.08);
        }

        .page-title{
            font-weight:700;
            color:#198754;
        }

        .info-card{
            background:#ffffff;
            border-radius:20px;
            padding:30px;
            box-shadow:0 6px 20px rgba(0,0,0,0.08);
        }

        .box-section{
            border:2px solid #dcdcdc;
            border-radius:15px;
            padding:20px;
            margin-bottom:25px;
        }

        .section-title{
            text-align:center;
            font-weight:600;
            margin-bottom:20px;
            color:#198754;
        }

        .foto-apoteker{
            width:120px;
            height:120px;
            object-fit:cover;
            border-radius:12px;
            border:3px solid #198754;
        }

        .nama-box{
            border:1px solid #ced4da;
            border-radius:10px;
            padding:10px 15px;
            font-size:20px;
            font-weight:700;
            color:#198754;
            margin-bottom:15px;
            background:#fff;
        }

        .detail-box{
            border:1px solid #ced4da;
            border-radius:10px;
            padding:15px;
            min-height:100px;
            background:#fff;
            color:#495057;
            line-height:1.8;
            text-align:justify;
        }

        .tentang-box{
            min-height:250px;
            padding:15px;
            border:1px solid #ced4da;
            border-radius:10px;
            background:#fff;
            color:#495057;
            line-height:1.8;
            text-align:justify;
        }

        .btn-wa{
            background:#25d366;
            color:white;
            border:none;
            border-radius:12px;
            padding:14px;
            font-size:18px;
            font-weight:600;
        }

        .btn-wa:hover{
            background:#1ebe5d;
            color:white;
        }

    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container">

        <a class="navbar-brand fw-bold" href="#">
            <?= htmlspecialchars($data['nama_apotek']); ?>
        </a>

        <div class="ms-auto">
            <a href="index.php" class="btn btn-light btn-sm">Home</a>
            <a href="cekobat.php" class="btn btn-light btn-sm">Cek Obat</a>
            <a href="chatbot.php" class="btn btn-light btn-sm">Sisehat</a>
        </div>

    </div>
</nav>

<div class="container mt-5">

    <!-- TITLE -->
    <div class="text-center mb-4">
        <h1 class="page-title">Informasi Apotek</h1>
    </div>

    <div class="info-card">

        <!-- BOX INFORMASI APOTEKER -->
        <div class="box-section">

            <div class="section-title">
                Informasi Apoteker
            </div>

            <div class="row align-items-start">

                <!-- FOTO -->
                <div class="col-md-3 text-center mb-4 mb-md-0">

                    <img src="../img/<?= htmlspecialchars($data['foto_apoteker']); ?>"
                         class="foto-apoteker">


                </div>

                <!-- DATA -->
                <div class="col-md-9">

                    <div class="nama-box">
                        <?= htmlspecialchars($data['nama_apoteker']); ?>
                    </div>

                    <!-- DESKRIPSI APOTEKER -->
                    <div class="detail-box">
                        <?= nl2br(htmlspecialchars($data['deskripsi_apoteker'])); ?>
                    </div>

                </div>

            </div>

        </div>

        <!-- BOX TENTANG APOTEK -->
        <div class="box-section">

            <div class="mb-3 fw-semibold text-success">
                Tentang Apotek
            </div>

            <!-- DESKRIPSI APOTEK -->
            <div class="tentang-box mb-4">
                <?= nl2br(htmlspecialchars($data['deskripsi'])); ?>
            </div>

            <a href="https://wa.me/<?= htmlspecialchars($data['whatsapp']); ?>?text=Halo%20saya%20ingin%20bertanya%20tentang%20obat"
               class="btn btn-wa w-100">

                Chat Whatsapp

            </a>

        </div>

    </div>

</div>

</body>
</html>