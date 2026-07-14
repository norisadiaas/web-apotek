<?php
session_start();
include '../koneksi.php';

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
$status_info = "";
$data_resep = [];

if (isset($_POST['kirim'])) {
    $nama_user = trim($_POST['nama_user']);
    $keterangan = trim($_POST['keterangan']);

    $sudah_ada_resep = !empty($_SESSION['id_resep_user']);

    if ($nama_user == "") {
        $pesan_error = "Nama wajib diisi.";
    } elseif (!$sudah_ada_resep && (!isset($_FILES['gambar']) || $_FILES['gambar']['name'] == "")) {
        $pesan_error = "Gambar resep wajib diupload.";
    } elseif ($sudah_ada_resep && $keterangan == "" && (!isset($_FILES['gambar']) || $_FILES['gambar']['name'] == "")) {
        $pesan_error = "Tulis pesan lanjutan atau upload foto resep baru.";
    } else {
        $nama_user_db = mysqli_real_escape_string($koneksi, $nama_user);
        $keterangan_db = mysqli_real_escape_string($koneksi, $keterangan);
        $nama_baru = "";

        if (isset($_FILES['gambar']) && $_FILES['gambar']['name'] != "") {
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

                if (!move_uploaded_file($file_tmp, $tujuan)) {
                    $pesan_error = "Gagal memindahkan file upload.";
                }
            }
        }

        if ($pesan_error == "") {
            $gambar_db = mysqli_real_escape_string($koneksi, $nama_baru);

            $query = mysqli_query($koneksi, "
                INSERT INTO resep (nama_user, gambar, keterangan, status, balasan)
                VALUES ('$nama_user_db', '$gambar_db', '$keterangan_db', 'menunggu', NULL)
            ");

            if ($query) {
                $id_resep_baru = mysqli_insert_id($koneksi);
                $_SESSION['id_resep_user'][] = $id_resep_baru;
                $_SESSION['id_resep_user'] = array_unique($_SESSION['id_resep_user']);

                header("Location: tanyaresep.php?sukses=1");
                exit;
            } else {
                $pesan_error = "Data gagal disimpan ke database.";
            }
        }
    }
}

if (isset($_GET['sukses'])) {
    $pesan_sukses = "Pesan berhasil dikirim. Mohon tunggu balasan apoteker.";
}

if (!empty($_SESSION['id_resep_user'])) {
    $id_awal = (int) $_SESSION['id_resep_user'][0];

    // Ambil nama user dari resep pertama
    $qUser = mysqli_query($koneksi, "
        SELECT nama_user 
        FROM resep 
        WHERE id_resep = '$id_awal'
        LIMIT 1
    ");

    $dUser = mysqli_fetch_assoc($qUser);

    if ($dUser) {
        $nama_user_session = mysqli_real_escape_string($koneksi, $dUser['nama_user']);

        // Ambil semua chat resep user tersebut, termasuk balasan apoteker
        $queryResep = mysqli_query($koneksi, "
            SELECT *
            FROM resep
            WHERE nama_user = '$nama_user_session'
            ORDER BY created_at ASC, id_resep ASC
        ");

        while ($row = mysqli_fetch_assoc($queryResep)) {
            $data_resep[] = $row;
        }
    }

    if (!empty($data_resep)) {
        $last = end($data_resep);

        if ($last['status'] == 'menunggu') {
            $status_info = "
                <div class='alert alert-warning status-alert'>
                    Mohon tunggu balasan apoteker, pesan Anda sedang diproses.
                </div>
            ";
        } elseif ($last['status'] == 'diproses') {
            $status_info = "
                <div class='alert alert-success status-alert'>
                    Apoteker sudah membalas. Silakan cek percakapan di bawah.
                </div>
            ";
        } elseif ($last['status'] == 'selesai') {
            $status_info = "
                <div class='alert alert-secondary status-alert'>
                    Tanya resep telah selesai.<br><br>
                    <a href='tanyaresep.php?reset=1' class='btn btn-success btn-sm'>Kirim Resep Baru</a>
                </div>
            ";
        } elseif ($last['status'] == 'arsip') {
            $status_info = "
                <div class='alert alert-secondary status-alert'>
                    Tanya resep telah diarsipkan.<br><br>
                    <a href='tanyaresep.php?reset=1' class='btn btn-success btn-sm'>Kirim Resep Baru</a>
                </div>
            ";
        }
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
            min-height: 400px;
            max-height: 450px;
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
            max-width: 75%;
            margin-left: auto;
            margin-bottom: 12px;
        }

        .bubble-admin {
            background: #e9f7ef;
            color: #212529;
            padding: 12px 16px;
            border-radius: 18px 18px 18px 4px;
            max-width: 75%;
            margin-bottom: 12px;
        }

        .meta {
            font-size: 12px;
            opacity: 0.8;
            margin-top: 6px;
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

                <?php if (!empty($r['keterangan']) || (!empty($r['gambar']) && empty($r['balasan']))) { ?>
                    <div class="bubble-user">
                        <?php if (!empty($r['keterangan'])) { ?>
                            <?= nl2br(htmlspecialchars($r['keterangan'])); ?>
                        <?php } else { ?>
                            Mengirim resep dokter.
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

                        <div class="meta"><?= $r['created_at']; ?></div>
                    </div>
                <?php } ?>

                <?php if (!empty($r['balasan'])) { ?>
                    <div class="bubble-admin">
                        <strong>Apoteker</strong><br>
                        <?= nl2br(htmlspecialchars($r['balasan'])); ?>
                        <div class="meta"><?= $r['created_at']; ?></div>
                    </div>
                <?php } ?>

            <?php } ?>

            <?php
            $last = end($data_resep);
            if ($last && empty($last['balasan']) && $last['status'] != 'selesai' && $last['status'] != 'arsip') {
            ?>
                <div class="bubble-admin">
                    <strong>Apoteker</strong><br>
                    Mohon tunggu, resep Anda sedang diperiksa.
                    <div class="meta">Status: <?= ucfirst(htmlspecialchars($last['status'])); ?></div>
                </div>
            <?php } ?>

        <?php } else { ?>
            <div class="text-muted">
                Belum ada resep yang dikirim. Silakan kirim resep dokter Anda.
            </div>
        <?php } ?>
    </div>

    <?php
    $status_terakhir = "";
    if (!empty($data_resep)) {
        $last_status = end($data_resep);
        $status_terakhir = $last_status['status'];
    }
    ?>

    <div class="form-box">
        <?php if ($status_terakhir == 'selesai' || $status_terakhir == 'arsip') { ?>
            <div class="text-muted mb-3">
                Tanya resep ini sudah selesai. Silakan mulai resep baru jika ingin bertanya lagi.
            </div>
            <a href="tanyaresep.php?reset=1" class="btn btn-success">Kirim Resep Baru</a>
        <?php } else { ?>
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label">Nama</label>
                    <input 
                        type="text" 
                        name="nama_user" 
                        class="form-control" 
                        placeholder="Masukkan nama Anda"
                        value="<?= !empty($data_resep) ? htmlspecialchars($data_resep[0]['nama_user']) : ''; ?>"
                        <?= !empty($data_resep) ? 'readonly' : ''; ?>
                        required>
                </div>

                <?php if (empty($data_resep)) { ?>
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
                <?php } else { ?>
                    <div class="mb-3">
                        <label class="form-label">Pesan Lanjutan</label>
                        <textarea name="keterangan" class="form-control" rows="3" placeholder="Tulis pesan lanjutan..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Upload Foto Baru</label>
                        <input type="file" name="gambar" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        <div class="upload-note">Opsional. Kosongkan jika hanya ingin mengirim pesan.</div>
                    </div>

                    <button type="submit" name="kirim" class="btn btn-success">Kirim Pesan</button>
                    <a href="tanyaresep.php?reset=1" class="btn btn-outline-secondary">Mulai Resep Baru</a>
                <?php } ?>
            </form>
        <?php } ?>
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