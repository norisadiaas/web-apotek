<?php
session_start();
include '../koneksi.php';

// reset riwayat resep dari tampilan user
if (isset($_GET['reset']) && $_GET['reset'] == '1') {
    $_SESSION['id_resep_user'] = [];
    header("Location: tanyaresep.php");
    exit;
}

if (!isset($_SESSION['id_resep_user'])) {
    $_SESSION['id_resep_user'] = [];
}

$pesan_error = "";
$pesan_sukses = "";

if (isset($_POST['kirim'])) {
    $nama_user = trim($_POST['nama_user']);
    $keterangan = trim($_POST['keterangan']);

    if ($nama_user == "") {
        $pesan_error = "Nama wajib diisi.";
    } elseif (!isset($_FILES['gambar']) || $_FILES['gambar']['name'] == "") {
        $pesan_error = "Gambar resep wajib diupload.";
    } else {
        $nama_user_db = mysqli_real_escape_string($koneksi, $nama_user);
        $keterangan_db = mysqli_real_escape_string($koneksi, $keterangan);

        $file_name = $_FILES['gambar']['name'];
        $file_tmp = $_FILES['gambar']['tmp_name'];
        $file_size = $_FILES['gambar']['size'];
        $file_error = $_FILES['gambar']['error'];

        $ext_valid = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if ($file_error !== 0) {
            $pesan_error = "Terjadi kesalahan saat upload gambar.";
        } elseif (!in_array($ext, $ext_valid)) {
            $pesan_error = "Format gambar harus jpg, jpeg, png, atau webp.";
        } elseif ($file_size > 2 * 1024 * 1024) {
            $pesan_error = "Ukuran gambar maksimal 2 MB.";
        } else {
            $nama_baru = "resep_" . time() . "_" . rand(1000, 9999) . "." . $ext;
            $tujuan = "../uploads/" . $nama_baru;

            if (move_uploaded_file($file_tmp, $tujuan)) {
                $query = mysqli_query($koneksi, "
                    INSERT INTO resep (nama_user, gambar, keterangan, status, balasan)
                    VALUES ('$nama_user_db', '$nama_baru', '$keterangan_db', 'menunggu', NULL)
                ");

                if ($query) {
                    $id_resep_baru = mysqli_insert_id($koneksi);
                    $_SESSION['id_resep_user'][] = $id_resep_baru;
                    $_SESSION['id_resep_user'] = array_unique($_SESSION['id_resep_user']);
                    $pesan_sukses = "Resep berhasil dikirim. Mohon tunggu balasan apoteker.";
                } else {
                    $pesan_error = "Data gagal disimpan ke database.";
                }
            } else {
                $pesan_error = "Gagal memindahkan file upload.";
            }
        }
    }
}

$data_resep = [];
$status_info = "";

if (!empty($_SESSION['id_resep_user'])) {
    $id_list = array_map('intval', $_SESSION['id_resep_user']);
    $id_string = implode(",", $id_list);

    $queryResep = mysqli_query($koneksi, "
        SELECT * FROM resep
        WHERE id_resep IN ($id_string)
        ORDER BY created_at ASC
    ");

    while ($row = mysqli_fetch_assoc($queryResep)) {
        $data_resep[] = $row;
    }

    if (!empty($data_resep)) {
        $resep_terbaru = end($data_resep);

        if ($resep_terbaru['status'] == 'menunggu') {
            $status_info = "
                <div class='alert alert-warning status-alert'>
                    Mohon tunggu balasan apoteker, resep Anda sedang diperiksa.
                </div>
            ";
        } elseif ($resep_terbaru['status'] == 'diproses') {
            $status_info = "
                <div class='alert alert-primary status-alert'>
                    Resep Anda sedang diproses oleh apoteker.
                </div>
            ";
        } elseif ($resep_terbaru['status'] == 'selesai') {
            $status_info = "
                <div class='alert alert-success status-alert'>
                    Balasan apoteker sudah tersedia. Silakan cek percakapan di bawah.<br><br>
                    <a href='tanyaresep.php?reset=1' class='btn btn-success btn-sm'>Kirim Resep Baru</a>
                </div>
            ";
        } elseif ($resep_terbaru['status'] == 'arsip') {
            $status_info = "
                <div class='alert alert-secondary status-alert'>
                    Riwayat tanya resep ini sudah diarsipkan.<br><br>
                    <a href='tanyaresep.php?reset=1' class='btn btn-success btn-sm'>Kirim Resep Baru</a>
                </div>
            ";
        }
    }
}

function badgeStatusResep($status) {
    if ($status == 'menunggu') {
        return "<span class='badge bg-warning text-dark'>Menunggu</span>";
    } elseif ($status == 'diproses') {
        return "<span class='badge bg-primary'>Diproses</span>";
    } elseif ($status == 'selesai') {
        return "<span class='badge bg-success'>Selesai</span>";
    } else {
        return "<span class='badge bg-dark'>Arsip</span>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tanya Resep Dokter</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
        }

        .chat-wrapper {
            max-width: 900px;
            margin: 40px auto;
        }

        .status-alert {
            border-radius: 12px;
            font-size: 15px;
        }

        .chat-box {
            min-height: 430px;
            max-height: 520px;
            overflow-y: auto;
            background: #fff;
            padding: 20px;
            border-radius: 18px;
            border: 1px solid #ddd;
            box-shadow: 0 6px 18px rgba(0,0,0,0.05);
        }

        .bubble-user {
            background: #198754;
            color: white;
            padding: 12px 16px;
            border-radius: 18px 18px 4px 18px;
            max-width: 78%;
            margin-left: auto;
            margin-bottom: 14px;
        }

        .bubble-admin {
            background: #e9f7ef;
            color: #212529;
            padding: 12px 16px;
            border-radius: 18px 18px 18px 4px;
            max-width: 78%;
            margin-bottom: 14px;
        }

        .meta {
            font-size: 12px;
            opacity: 0.8;
            margin-top: 8px;
        }

        .chat-img {
            width: 100%;
            max-width: 220px;
            border-radius: 12px;
            margin-top: 10px;
            background: #fff;
            object-fit: cover;
            cursor: pointer;
        }

        .bubble-user .chat-img {
            border: 1px solid rgba(255,255,255,0.4);
        }

        .bubble-admin .chat-img {
            border: 1px solid #d8e8dc;
        }

        .form-box {
            background: white;
            border-radius: 16px;
            padding: 15px;
            margin-top: 15px;
            border: 1px solid #ddd;
        }

        .upload-note {
            font-size: 13px;
            color: #6c757d;
            margin-top: 6px;
        }

        .modal-resep-body {
            overflow: auto;
            text-align: center;
            background: #f8f9fa;
        }

        .zoom-wrapper {
            overflow: auto;
            max-height: 70vh;
            padding: 10px;
        }

        .zoom-image {
            max-width: 100%;
            transform: scale(1);
            transform-origin: center center;
            transition: transform 0.2s ease;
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

<div class="container chat-wrapper">
    <div class="text-center mb-4">
        <h3>Tanya Resep Dokter</h3>
        <p class="text-muted">Upload foto resep dokter untuk dicek ketersediaannya oleh apoteker</p>
    </div>

    <?php if (!empty($status_info)) { ?>
        <?= $status_info; ?>
    <?php } ?>

    <?php if ($pesan_error != "") { ?>
        <div class="alert alert-danger"><?= $pesan_error; ?></div>
    <?php } ?>

    <?php if ($pesan_sukses != "") { ?>
        <div class="alert alert-success"><?= $pesan_sukses; ?></div>
    <?php } ?>

    <div class="chat-box">
        <?php if (!empty($data_resep)) { ?>
            <?php foreach ($data_resep as $r) { ?>
                <div class="bubble-user">
                    <strong><?= htmlspecialchars($r['nama_user']); ?></strong><br>

                    <?php if (!empty($r['keterangan'])) { ?>
                        <?= nl2br(htmlspecialchars($r['keterangan'])); ?>
                    <?php } else { ?>
                        <span class="opacity-75">Mengirim resep dokter.</span>
                    <?php } ?>

                    <?php if (!empty($r['gambar'])) { ?>
                        <div>
                            <img 
                                src="../uploads/<?= htmlspecialchars($r['gambar']); ?>" 
                                alt="Resep Dokter" 
                                class="chat-img"
                                data-bs-toggle="modal"
                                data-bs-target="#modalResep"
                                onclick="setModalImage('../uploads/<?= htmlspecialchars($r['gambar']); ?>')">
                        </div>
                    <?php } ?>

                    <div class="meta d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span><?= $r['created_at']; ?></span>
                        <span><?= badgeStatusResep($r['status']); ?></span>
                    </div>
                </div>

                <div class="bubble-admin">
                    <strong>Apoteker</strong><br>
                    <?php
                    if (!empty($r['balasan'])) {
                        echo nl2br(htmlspecialchars($r['balasan']));
                    } else {
                        echo "<span class='text-muted'>Mohon tunggu, resep Anda sedang diperiksa.</span>";
                    }
                    ?>
                    <div class="meta">
                        Status: <?= ucfirst(htmlspecialchars($r['status'])); ?>
                    </div>
                </div>
            <?php } ?>
        <?php } else { ?>
            <div class="text-muted">
                Belum ada resep yang dikirim. Silakan kirim resep dokter Anda.
            </div>
        <?php } ?>
    </div>

    <div class="form-box">
        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label">Nama</label>
                <input type="text" name="nama_user" class="form-control" placeholder="Masukkan nama Anda" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Upload Foto Resep</label>
                <input type="file" name="gambar" class="form-control" accept=".jpg,.jpeg,.png,.webp" required>
                <div class="upload-note">Format: JPG, JPEG, PNG, WEBP. Maksimal 2 MB.</div>
            </div>

            <div class="mb-3">
                <label class="form-label">Pesan / Keterangan Tambahan</label>
                <textarea name="keterangan" class="form-control" rows="3" placeholder="Contoh: Mohon dicek apakah semua obat pada resep tersedia."></textarea>
            </div>

            <button type="submit" name="kirim" class="btn btn-success">Kirim Resep</button>
        </form>
    </div>
</div>

<div class="modal fade" id="modalResep" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detail Gambar Resep</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body modal-resep-body">
        <div class="mb-3">
            <button type="button" class="btn btn-success btn-sm" onclick="zoomIn()">+</button>
            <button type="button" class="btn btn-secondary btn-sm" onclick="zoomOut()">-</button>
            <button type="button" class="btn btn-dark btn-sm" onclick="resetZoom()">Reset</button>
        </div>

        <div class="zoom-wrapper">
            <img id="gambarZoom" src="" alt="Resep Dokter" class="zoom-image">
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
let zoomLevel = 1;

function setModalImage(src) {
    const img = document.getElementById('gambarZoom');
    img.src = src;
    zoomLevel = 1;
    img.style.transform = "scale(1)";
}

function zoomIn() {
    const img = document.getElementById('gambarZoom');
    zoomLevel += 0.2;
    img.style.transform = "scale(" + zoomLevel + ")";
}

function zoomOut() {
    const img = document.getElementById('gambarZoom');
    if (zoomLevel > 0.4) {
        zoomLevel -= 0.2;
        img.style.transform = "scale(" + zoomLevel + ")";
    }
}

function resetZoom() {
    const img = document.getElementById('gambarZoom');
    zoomLevel = 1;
    img.style.transform = "scale(1)";
}
</script>

</body>
</html>