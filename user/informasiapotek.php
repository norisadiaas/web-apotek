<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Informasi Apotek</title>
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

        .icon-box {
            font-size: 30px;
        }

        .btn-wa {
            background-color: #28d17c;
            color: white;
            border: none;
        }

        .btn-wa:hover {
            background-color: #22b96d;
        }
    </style>
</head>

<body>

<!-- Navbar (SAMA seperti halaman lain) -->
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
  <div class="container">
    <a class="navbar-brand" href="#">Apotek Rakyat Sehat Farma</a>
    <div class="ms-auto">
        <a href="index.php" class="btn btn-light btn-sm">Home</a>
        <a href="cekobat.php" class="btn btn-light btn-sm">Cek Obat</a>
        <a href="chatbot.php" class="btn btn-light btn-sm">Chatbot</a>
    </div>
  </div>
</nav>

<div class="container mt-5">

    <h3 class="text-center mb-4">Informasi Apotek</h3>

    <div class="row">

        <!-- Alamat -->
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm p-3 text-center">
                <div class="icon-box">📍</div>
                <h5 class="mt-2">Alamat</h5>
                <p>Jl. Ceger Raya No.23, RT.2/RW.2, Jurang Manggu Tim., Kec. Pd. Aren<br>Kota Tangerang Selatan, Banten 15222</p>
            </div>
        </div>

        <!-- Jam Buka -->
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm p-3 text-center">
                <div class="icon-box">⏰</div>
                <h5 class="mt-2">Jam Operasional</h5>
                <p>Senin - Minggu<br>08.00 - 22.00 WIB</p>
            </div>
        </div>

        <!-- Kontak -->
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm p-3 text-center">
                <div class="icon-box">📞</div>
                <h5 class="mt-2">Kontak</h5>
                <p>0812-0000-1111</p>
            </div>
        </div>

    </div>

    <!-- Deskripsi -->
    <div class="card shadow-sm p-4 mt-3">
        <h5>Tentang Kami</h5>
        <p>
            Apotek Rakyat Sehat Farma menyediakan berbagai macam obat dan kebutuhan kesehatan 
            dengan harga terjangkau. Kami juga menyediakan layanan konsultasi 
            untuk membantu Anda memilih obat yang sesuai dengan keluhan Anda.
        </p>

        <a href="https://wa.me/6289522844309?text=Halo%20saya%20ingin%20bertanya%20tentang%20obat" 
           class="btn btn-wa mt-2">
           Hubungi via WhatsApp
        </a>
    </div>

</div>

<!-- Footer -->
<footer class="bg-success text-white text-center mt-5 p-3">
    <p>&copy; 2026 Apotek Rakyat Sehat Farma</p>
</footer>

</body>
</html>