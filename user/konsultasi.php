<?php
session_start();
include '../koneksi.php';

// reset percakapan kalau user klik mulai baru
if (isset($_GET['reset']) && $_GET['reset'] == '1') {
    $_SESSION['id_konsultasi'] = null;
    header("Location: konsultasi.php");
    exit;
}

if (!isset($_SESSION['id_konsultasi'])) {
    $_SESSION['id_konsultasi'] = null;
}

$pesan_error = "";
$nama_user = "";
$status_info = "";

// Kirim pesan
if (isset($_POST['kirim'])) {
    $nama_user = trim($_POST['nama_user']);
    $pesan = trim($_POST['pesan']);

    if ($nama_user == "" || $pesan == "") {
        $pesan_error = "Nama dan pesan wajib diisi.";
    } else {
        $nama_user_db = mysqli_real_escape_string($koneksi, $nama_user);
        $pesan_db = mysqli_real_escape_string($koneksi, $pesan);

        // Kalau belum ada sesi konsultasi, buat baru
        if ($_SESSION['id_konsultasi'] == null) {
            mysqli_query($koneksi, "
                INSERT INTO konsultasi (nama_user, status)
                VALUES ('$nama_user_db', 'menunggu')
            ");

            $_SESSION['id_konsultasi'] = mysqli_insert_id($koneksi);
        }

        $id_konsultasi = $_SESSION['id_konsultasi'];

        mysqli_query($koneksi, "
            INSERT INTO konsultasi_pesan (id_konsultasi, pengirim, pesan)
            VALUES ('$id_konsultasi', 'user', '$pesan_db')
        ");

        // Kalau user kirim pesan lagi, status kembali menunggu
        mysqli_query($koneksi, "
            UPDATE konsultasi
            SET status = 'menunggu'
            WHERE id_konsultasi = '$id_konsultasi'
        ");

        header("Location: konsultasi.php");
        exit;
    }
}

// ambil data chat kalau sudah ada
$chat = [];
if ($_SESSION['id_konsultasi'] != null) {
    $id_konsultasi = $_SESSION['id_konsultasi'];

    $ambilNama = mysqli_query($koneksi, "SELECT * FROM konsultasi WHERE id_konsultasi='$id_konsultasi'");
    $dataKonsultasi = mysqli_fetch_assoc($ambilNama);

    if ($dataKonsultasi) {
        $nama_user = $dataKonsultasi['nama_user'];

        if ($dataKonsultasi['status'] == 'menunggu') {
            $status_info = "
                <div class='alert alert-warning status-alert'>
                    Mohon tunggu balasan admin, pesan Anda sedang diproses.
                </div>
            ";
        } elseif ($dataKonsultasi['status'] == 'dibalas') {
            $status_info = "
                <div class='alert alert-success status-alert'>
                    Admin sudah membalas pesan Anda. Silakan cek percakapan di bawah.
                </div>
            ";
        } elseif ($dataKonsultasi['status'] == 'selesai') {
            $status_info = "
                <div class='alert alert-secondary status-alert'>
                    Konsultasi telah selesai. Jika masih ada pertanyaan, silakan mulai konsultasi baru.<br><br>
                    <a href='konsultasi.php?reset=1' class='btn btn-success btn-sm'>Mulai Konsultasi Baru</a>
                </div>
            ";
        }
    }

    $queryChat = mysqli_query($koneksi, "
        SELECT * FROM konsultasi_pesan
        WHERE id_konsultasi='$id_konsultasi'
        ORDER BY waktu ASC, id_pesan ASC
    ");

    while ($row = mysqli_fetch_assoc($queryChat)) {
        $chat[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Konsultasi Admin</title>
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

        .form-box {
            background: white;
            border-radius: 16px;
            padding: 15px;
            margin-top: 15px;
            border: 1px solid #ddd;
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
        <a href="chatbot.php" class="btn btn-light btn-sm">Chatbot</a>
    </div>
  </div>
</nav>

<div class="container chat-wrapper">
    <div class="text-center mb-4">
        <h3>Konsultasi dengan Admin</h3>
        <p class="text-muted">Tanyakan keluhan atau kebutuhan obat Anda di sini</p>
    </div>

    <?php if (!empty($status_info)) { ?>
        <?= $status_info; ?>
    <?php } ?>

    <div class="chat-box">
        <?php if (!empty($chat)) { ?>
            <?php foreach ($chat as $c) { ?>
                <?php if ($c['pengirim'] == 'user') { ?>
                    <div class="bubble-user">
                        <?= htmlspecialchars($c['pesan']); ?>
                        <div class="meta"><?= $c['waktu']; ?></div>
                    </div>
                <?php } else { ?>
                    <div class="bubble-admin">
                        <strong>Admin</strong><br>
                        <?= htmlspecialchars($c['pesan']); ?>
                        <div class="meta"><?= $c['waktu']; ?></div>
                    </div>
                <?php } ?>
            <?php } ?>
        <?php } else { ?>
            <div class="text-muted">
                Belum ada pesan. Silakan mulai konsultasi dengan admin.
            </div>
        <?php } ?>
    </div>

    <div class="form-box">
        <?php if ($pesan_error != "") { ?>
            <div class="alert alert-danger"><?= $pesan_error; ?></div>
        <?php } ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Nama</label>
                <input type="text" name="nama_user" class="form-control"
                       value="<?= htmlspecialchars($nama_user); ?>"
                       <?= ($_SESSION['id_konsultasi'] != null ? 'readonly' : '') ?>
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Pesan</label>
                <textarea name="pesan" class="form-control" rows="3" placeholder="Tulis pesan Anda..." required></textarea>
            </div>

            <button type="submit" name="kirim" class="btn btn-success">Kirim Pesan</button>
        </form>
    </div>
</div>

</body>
</html>