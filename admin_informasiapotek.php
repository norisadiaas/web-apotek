<?php
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: logout.php");
    exit;
}

$file = 'user/data_informasi_apotek.json';

if (!file_exists($file)) {
    die("File data informasi apotek tidak ditemukan.");
}

$data = json_decode(file_get_contents($file), true);

if ($data == null) {
    die("File JSON rusak atau formatnya salah.");
}

if (isset($_POST['simpan'])) {

    $foto_apoteker = $data['foto_apoteker'] ?? '';

    // Upload foto baru
    if (!empty($_FILES['foto_apoteker']['name'])) {

        $namaFile = time() . '_' . $_FILES['foto_apoteker']['name'];
        $tmpFile  = $_FILES['foto_apoteker']['tmp_name'];

        move_uploaded_file($tmpFile, "img/" . $namaFile);

        $foto_apoteker = $namaFile;
    }

    $data_baru = [
        "nama_apotek" => $_POST['nama_apotek'],
        "alamat" => $_POST['alamat'],
        "jam_operasional" => $_POST['jam_operasional'],
        "kontak" => $_POST['kontak'],
        "whatsapp" => $_POST['whatsapp'],
        "nama_apoteker" => $_POST['nama_apoteker'],
        "foto_apoteker" => $foto_apoteker,
        "deskripsi_apoteker" => $_POST['deskripsi_apoteker'],
        "deskripsi" => $_POST['deskripsi']
    ];

    $simpan = file_put_contents(
        $file,
        json_encode($data_baru, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    );

    if ($simpan) {
        echo "<script>
            alert('Informasi apotek berhasil diperbarui');
            window.location='admin_informasiapotek.php';
        </script>";
    } else {
        echo "<script>
            alert('Gagal menyimpan perubahan');
        </script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Informasi Apotek - Apotek Rakyat</title>

    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
    <link href="css/styles.css" rel="stylesheet" />

    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>

    <style>

        .card{
            border-radius:10px;
        }

        .form-label{
            font-weight:600;
        }

        textarea{
            resize:vertical;
        }

        .preview-box{
            background-color:#f8f9fa;
            border-left:5px solid #28d17c;
            padding:15px;
            border-radius:8px;
        }

        .foto-preview{
            width:120px;
            height:120px;
            object-fit:cover;
            border-radius:10px;
            border:3px solid #28d17c;
        }

    </style>
</head>

<body class="sb-nav-fixed">

<!-- NAVBAR -->
<nav class="sb-topnav navbar navbar-expand navbar-light" style="background-color: #28d17c;">

    <button class="btn btn-link btn-sm text-white me-2" id="sidebarToggle">
        <i class="fas fa-bars"></i>
    </button>

    <a class="navbar-brand text-white" href="index.php">
        Apotek Rakyat Sehat Farma
    </a>

    <ul class="navbar-nav ms-auto">

        <li class="nav-item dropdown">

            <a class="nav-link dropdown-toggle text-white"
               id="navbarDropdown"
               href="#"
               role="button"
               data-bs-toggle="dropdown"
               aria-expanded="false">

                <i class="fas fa-user fa-fw"></i>

            </a>

            <ul class="dropdown-menu dropdown-menu-end"
                aria-labelledby="navbarDropdown">

                <li>
                    <a class="dropdown-item" href="profil.php">
                        Profil
                    </a>
                </li>

                <li>
                    <a class="dropdown-item" href="logout.php">
                        Logout
                    </a>
                </li>

            </ul>

        </li>

    </ul>

</nav>

<!-- SIDEBAR -->
<div id="layoutSidenav">

    <div id="layoutSidenav_nav">

        <nav class="sb-sidenav accordion"
             id="sidenavAccordion"
             style="background-color: #d4edda; min-height: 100vh;">

            <div class="sb-sidenav-menu">

                <div class="nav">

                    <div class="sb-sidenav-menu-heading" style="color:#212529;">
                        Menu Utama
                    </div>

                    <a class="nav-link" href="index.php" style="color:#212529;">
                        <div class="sb-nav-link-icon">
                            <i class="fas fa-home"></i>
                        </div>
                        Beranda
                    </a>

                    <a class="nav-link" href="stock.php" style="color:#212529;">
                        <div class="sb-nav-link-icon">
                            <i class="fas fa-pills"></i>
                        </div>
                        Stock Obat
                    </a>

                    <a class="nav-link" href="kasir.php" style="color:#212529;">
                        <div class="sb-nav-link-icon">
                            <i class="fas fa-cash-register"></i>
                        </div>
                        Kasir
                    </a>

                    <div class="sb-sidenav-menu-heading" style="color:#212529;">
                        Data
                    </div>

                    <a class="nav-link" href="masuk.php" style="color:#212529;">
                        <div class="sb-nav-link-icon">
                            <i class="fas fa-columns"></i>
                        </div>
                        Obat Masuk
                    </a>

                    <a class="nav-link" href="habis.php" style="color:#212529;">
                        <div class="sb-nav-link-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        Obat Habis
                    </a>

                    <a class="nav-link" href="kadaluwarsa.php" style="color:#212529;">
                        <div class="sb-nav-link-icon">
                            <i class="fas fa-calendar-times"></i>
                        </div>
                        Obat Kadaluwarsa
                    </a>

                    <a class="nav-link" href="supplier.php" style="color:#212529;">
                        <div class="sb-nav-link-icon">
                            <i class="fas fa-truck"></i>
                        </div>
                        Supplier
                    </a>

                    <div class="sb-sidenav-menu-heading" style="color:#212529;">
                        Pencatatan
                    </div>

                    <a class="nav-link" href="laporanmasuk.php" style="color:#212529;">
                        <div class="sb-nav-link-icon">
                            <i class="fas fa-book"></i>
                        </div>
                        Laporan Obat Masuk
                    </a>

                    <a class="nav-link" href="laporanjual.php" style="color:#212529;">
                        <div class="sb-nav-link-icon">
                            <i class="fas fa-book"></i>
                        </div>
                        Laporan Obat Terjual
                    </a>

                    <div class="sb-sidenav-menu-heading" style="color:#212529;">
                        Kelola
                    </div>

                    <a class="nav-link" href="kelolauser.php" style="color:#212529;">
                        <div class="sb-nav-link-icon">
                            <i class="fas fa-user"></i>
                        </div>
                        Kelola User
                    </a>

                    <a class="nav-link active" href="admin_informasiapotek.php" style="color:#212529;">
                        <div class="sb-nav-link-icon">
                            <i class="fas fa-info-circle"></i>
                        </div>
                        Kelola Informasi
                    </a>

                    <a class="nav-link" href="chatkonsultasi.php" style="color:#212529;">
                        <div class="sb-nav-link-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        Chat Konsultasi
                    </a>

                </div>

            </div>

        </nav>

    </div>

    <!-- MAIN -->
    <div id="layoutSidenav_content">

        <main class="container-fluid px-4">

            <h1 class="mt-4">Informasi Apotek</h1>

            <ol class="breadcrumb mb-4">
                <li class="breadcrumb-item active">
                    Kelola Informasi Apotek
                </li>
            </ol>

            <div class="row">

                <!-- FORM -->
                <div class="col-lg-8">

                    <div class="card shadow-sm mb-4">

                        <div class="card-header text-white"
                             style="background-color:#28d17c;">

                            <i class="fas fa-edit me-1"></i>
                            Edit Informasi Apotek

                        </div>

                        <div class="card-body">

                            <form method="POST" enctype="multipart/form-data">

                                <div class="mb-3">
                                    <label class="form-label">
                                        Nama Apotek
                                    </label>

                                    <input type="text"
                                           name="nama_apotek"
                                           class="form-control"
                                           value="<?= htmlspecialchars($data['nama_apotek']); ?>"
                                           required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">
                                        Alamat
                                    </label>

                                    <textarea name="alamat"
                                              class="form-control"
                                              rows="4"
                                              required><?= htmlspecialchars($data['alamat']); ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">
                                        Jam Operasional
                                    </label>

                                    <textarea name="jam_operasional"
                                              class="form-control"
                                              rows="3"
                                              required><?= htmlspecialchars($data['jam_operasional']); ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">
                                        Kontak Telepon
                                    </label>

                                    <input type="text"
                                           name="kontak"
                                           class="form-control"
                                           value="<?= htmlspecialchars($data['kontak']); ?>"
                                           required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">
                                        Nomor WhatsApp
                                    </label>

                                    <input type="text"
                                           name="whatsapp"
                                           class="form-control"
                                           value="<?= htmlspecialchars($data['whatsapp']); ?>"
                                           required>
                                </div>

                                <hr>

                                <h5 class="mb-3">
                                    Informasi Apoteker
                                </h5>

                                <div class="mb-3">
                                    <label class="form-label">
                                        Nama Apoteker
                                    </label>

                                    <input type="text"
                                           name="nama_apoteker"
                                           class="form-control"
                                           value="<?= htmlspecialchars($data['nama_apoteker'] ?? ''); ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">
                                        Foto Apoteker
                                    </label>

                                    <input type="file"
                                           name="foto_apoteker"
                                           class="form-control">

                                    <?php if (!empty($data['foto_apoteker'])): ?>

                                        <div class="mt-3">

                                            <img src="img/<?= htmlspecialchars($data['foto_apoteker']); ?>"
                                                 class="foto-preview">

                                        </div>

                                    <?php endif; ?>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">
                                        Deskripsi Apoteker
                                    </label>

                                    <textarea name="deskripsi_apoteker"
                                              class="form-control"
                                              rows="5"><?= htmlspecialchars($data['deskripsi_apoteker'] ?? ''); ?></textarea>
                                </div>

                                <hr>

                                <div class="mb-3">
                                    <label class="form-label">
                                        Deskripsi Apotek
                                    </label>

                                    <textarea name="deskripsi"
                                              class="form-control"
                                              rows="5"
                                              required><?= htmlspecialchars($data['deskripsi']); ?></textarea>
                                </div>

                                <button type="submit"
                                        name="simpan"
                                        class="btn btn-success">

                                    <i class="fas fa-save"></i>
                                    Simpan Perubahan

                                </button>

                                <a href="user/informasiapotek.php"
                                   target="_blank"
                                   class="btn btn-primary">

                                    <i class="fas fa-eye"></i>
                                    Lihat Halaman

                                </a>

                            </form>

                        </div>

                    </div>

                </div>

                <!-- PREVIEW -->
                <div class="col-lg-4">

                    <div class="card shadow-sm mb-4">

                        <div class="card-header text-white"
                             style="background-color:#28d17c;">

                            <i class="fas fa-info-circle me-1"></i>
                            Preview Informasi

                        </div>

                        <div class="card-body">

                            <div class="preview-box">

                                <h5>
                                    <?= htmlspecialchars($data['nama_apotek']); ?>
                                </h5>

                                <hr>

                                <?php if (!empty($data['foto_apoteker'])): ?>

                                    <div class="text-center mb-3">

                                        <img src="img/<?= htmlspecialchars($data['foto_apoteker']); ?>"
                                             class="foto-preview">

                                    </div>

                                <?php endif; ?>

                                <p>
                                    <strong>Nama Apoteker:</strong><br>
                                    <?= htmlspecialchars($data['nama_apoteker'] ?? '-'); ?>
                                </p>

                                <p>
                                    <strong>Deskripsi Apoteker:</strong><br>
                                    <?= nl2br(htmlspecialchars($data['deskripsi_apoteker'] ?? '-')); ?>
                                </p>

                                <p>
                                    <strong>Alamat:</strong><br>
                                    <?= nl2br(htmlspecialchars($data['alamat'])); ?>
                                </p>

                                <p>
                                    <strong>Jam Operasional:</strong><br>
                                    <?= nl2br(htmlspecialchars($data['jam_operasional'])); ?>
                                </p>

                                <p>
                                    <strong>Kontak:</strong><br>
                                    <?= htmlspecialchars($data['kontak']); ?>
                                </p>

                                <p>
                                    <strong>WhatsApp:</strong><br>
                                    <?= htmlspecialchars($data['whatsapp']); ?>
                                </p>

                                <p>
                                    <strong>Deskripsi Apotek:</strong><br>
                                    <?= nl2br(htmlspecialchars($data['deskripsi'])); ?>
                                </p>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </main>

        <!-- FOOTER -->
        <footer class="py-4 bg-light mt-auto">

            <div class="container-fluid px-4">

                <div class="d-flex justify-content-end small">

                    <div class="text-muted">
                        &copy; Apotek Rakyat 2025
                    </div>

                </div>

            </div>

        </footer>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/scripts.js"></script>
<script src="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/umd/simple-datatables.min.js"></script>

</body>
</html>