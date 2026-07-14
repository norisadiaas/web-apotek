<?php
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: logout.php");
    exit;
}

include 'koneksi.php';

if (!$koneksi) {
    die("Koneksi gagal!");
}

$mode = isset($_GET['mode']) ? $_GET['mode'] : 'chat';
$lihat_arsip = isset($_GET['arsip_list']) && $_GET['arsip_list'] == '1';

function badgeStatus($status) {
    if ($status == 'menunggu') {
        return "<span class='badge bg-warning text-dark'>Menunggu</span>";
    } elseif ($status == 'dibalas' || $status == 'diproses') {
        return "<span class='badge bg-success'>Dibalas</span>";
    } elseif ($status == 'selesai') {
        return "<span class='badge bg-secondary'>Selesai</span>";
    } else {
        return "<span class='badge bg-dark'>Arsip</span>";
    }
}

$data_konsultasi = null;
$pesan_chat = [];
$daftar_konsultasi = null;
$id_konsultasi = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$data_resep = null;
$daftar_resep = null;
$pesan_resep = [];
$id_resep = isset($_GET['id_resep']) ? (int)$_GET['id_resep'] : 0;

/* =========================
   MODE CHAT KONSULTASI
========================= */
if ($mode == 'chat') {

    if (isset($_POST['kirim_balasan'])) {
        $id_konsultasi_post = (int) $_POST['id_konsultasi'];
        $pesan = trim($_POST['pesan']);

        if ($id_konsultasi_post > 0 && $pesan != '') {
            $pesan_db = mysqli_real_escape_string($koneksi, $pesan);

            mysqli_query($koneksi, "
                INSERT INTO konsultasi_pesan (id_konsultasi, pengirim, pesan)
                VALUES ('$id_konsultasi_post', 'admin', '$pesan_db')
            ");

            mysqli_query($koneksi, "
                UPDATE konsultasi
                SET status = 'dibalas'
                WHERE id_konsultasi = '$id_konsultasi_post'
            ");

            header("Location: chatkonsultasi.php?mode=chat&id=" . $id_konsultasi_post);
            exit;
        }
    }

    if (isset($_GET['selesai'])) {
        $id_selesai = (int) $_GET['selesai'];

        if ($id_selesai > 0) {
            mysqli_query($koneksi, "
                UPDATE konsultasi
                SET status = 'selesai'
                WHERE id_konsultasi = '$id_selesai'
            ");
        }

        header("Location: chatkonsultasi.php?mode=chat&id=" . $id_selesai);
        exit;
    }

    if (isset($_GET['arsip'])) {
        $id_arsip = (int) $_GET['arsip'];

        if ($id_arsip > 0) {
            mysqli_query($koneksi, "
                UPDATE konsultasi
                SET status = 'arsip'
                WHERE id_konsultasi = '$id_arsip'
            ");
        }

        header("Location: chatkonsultasi.php?mode=chat");
        exit;
    }

    if (isset($_GET['kembalikan'])) {
        $id_kembalikan = (int) $_GET['kembalikan'];

        if ($id_kembalikan > 0) {
            mysqli_query($koneksi, "
                UPDATE konsultasi
                SET status = 'selesai'
                WHERE id_konsultasi = '$id_kembalikan'
            ");
        }

        header("Location: chatkonsultasi.php?mode=chat&arsip_list=1&id=" . $id_kembalikan);
        exit;
    }

    if ($lihat_arsip) {
        $query_daftar = "
            SELECT *
            FROM konsultasi
            WHERE status = 'arsip'
            ORDER BY created_at DESC
        ";
    } else {
        $query_daftar = "
            SELECT *
            FROM konsultasi
            WHERE status != 'arsip'
            ORDER BY 
                CASE status
                    WHEN 'menunggu' THEN 1
                    WHEN 'dibalas' THEN 2
                    WHEN 'selesai' THEN 3
                    ELSE 4
                END,
                created_at DESC
        ";
    }

    $daftar_konsultasi = mysqli_query($koneksi, $query_daftar);

    if ($id_konsultasi == 0 && $daftar_konsultasi && mysqli_num_rows($daftar_konsultasi) > 0) {
        mysqli_data_seek($daftar_konsultasi, 0);
        $first = mysqli_fetch_assoc($daftar_konsultasi);
        $id_konsultasi = (int)$first['id_konsultasi'];
        mysqli_data_seek($daftar_konsultasi, 0);
    }

    if ($id_konsultasi > 0) {
        $qKonsultasi = mysqli_query($koneksi, "
            SELECT *
            FROM konsultasi
            WHERE id_konsultasi = '$id_konsultasi'
            LIMIT 1
        ");

        if ($qKonsultasi && mysqli_num_rows($qKonsultasi) > 0) {
            $data_konsultasi = mysqli_fetch_assoc($qKonsultasi);

            $qPesan = mysqli_query($koneksi, "
                SELECT *
                FROM konsultasi_pesan
                WHERE id_konsultasi = '$id_konsultasi'
                ORDER BY waktu ASC, id_pesan ASC
            ");

            while ($row = mysqli_fetch_assoc($qPesan)) {
                $pesan_chat[] = $row;
            }
        }
    }
}

/* =========================
   MODE TANYA RESEP
========================= */
if ($mode == 'resep') {

    if (isset($_POST['kirim_balasan_resep'])) {
        $id_resep_post = (int) $_POST['id_resep'];
        $balasan = trim($_POST['balasan']);

        if ($id_resep_post > 0 && $balasan != '') {
            $balasan_db = mysqli_real_escape_string($koneksi, $balasan);

            $qDataResep = mysqli_query($koneksi, "
                SELECT nama_user 
                FROM resep 
                WHERE id_resep = '$id_resep_post'
                LIMIT 1
            ");

            $dResep = mysqli_fetch_assoc($qDataResep);

            if ($dResep) {
                $nama_user_db = mysqli_real_escape_string($koneksi, $dResep['nama_user']);

                mysqli_query($koneksi, "
                    INSERT INTO resep (nama_user, gambar, keterangan, status, balasan)
                    VALUES ('$nama_user_db', '', '', 'diproses', '$balasan_db')
                ");

                mysqli_query($koneksi, "
                    UPDATE resep
                    SET status = 'diproses'
                    WHERE nama_user = '$nama_user_db'
                    AND status != 'arsip'
                    AND status != 'selesai'
                ");
            }

            header("Location: chatkonsultasi.php?mode=resep&id_resep=" . $id_resep_post);
            exit;
        }
    }

    if (isset($_GET['selesai_resep'])) {
        $id_selesai_resep = (int) $_GET['selesai_resep'];

        if ($id_selesai_resep > 0) {
            $qNama = mysqli_query($koneksi, "SELECT nama_user FROM resep WHERE id_resep='$id_selesai_resep' LIMIT 1");
            $dNama = mysqli_fetch_assoc($qNama);

            if ($dNama) {
                $nama_user_resep = mysqli_real_escape_string($koneksi, $dNama['nama_user']);
                mysqli_query($koneksi, "
                    UPDATE resep
                    SET status = 'selesai'
                    WHERE nama_user = '$nama_user_resep'
                    AND status != 'arsip'
                ");
            }
        }

        header("Location: chatkonsultasi.php?mode=resep&id_resep=" . $id_selesai_resep);
        exit;
    }

    if (isset($_GET['arsip_resep'])) {
        $id_arsip_resep = (int) $_GET['arsip_resep'];

        if ($id_arsip_resep > 0) {
            $qNama = mysqli_query($koneksi, "SELECT nama_user FROM resep WHERE id_resep='$id_arsip_resep' LIMIT 1");
            $dNama = mysqli_fetch_assoc($qNama);

            if ($dNama) {
                $nama_user_resep = mysqli_real_escape_string($koneksi, $dNama['nama_user']);
                mysqli_query($koneksi, "
                    UPDATE resep
                    SET status = 'arsip'
                    WHERE nama_user = '$nama_user_resep'
                ");
            }
        }

        header("Location: chatkonsultasi.php?mode=resep");
        exit;
    }

    if (isset($_GET['kembalikan_resep'])) {
        $id_kembalikan_resep = (int) $_GET['kembalikan_resep'];

        if ($id_kembalikan_resep > 0) {
            $qNama = mysqli_query($koneksi, "SELECT nama_user FROM resep WHERE id_resep='$id_kembalikan_resep' LIMIT 1");
            $dNama = mysqli_fetch_assoc($qNama);

            if ($dNama) {
                $nama_user_resep = mysqli_real_escape_string($koneksi, $dNama['nama_user']);
                mysqli_query($koneksi, "
                    UPDATE resep
                    SET status = 'selesai'
                    WHERE nama_user = '$nama_user_resep'
                ");
            }
        }

        header("Location: chatkonsultasi.php?mode=resep&arsip_list=1&id_resep=" . $id_kembalikan_resep);
        exit;
    }

    if ($lihat_arsip) {
        $query_resep = "
            SELECT r.*
            FROM resep r
            INNER JOIN (
                SELECT nama_user, MAX(id_resep) AS id_terakhir
                FROM resep
                WHERE status = 'arsip'
                GROUP BY nama_user
            ) x ON r.id_resep = x.id_terakhir
            ORDER BY r.created_at DESC
        ";
    } else {
        $query_resep = "
            SELECT r.*
            FROM resep r
            INNER JOIN (
                SELECT nama_user, MAX(id_resep) AS id_terakhir
                FROM resep
                WHERE status != 'arsip'
                GROUP BY nama_user
            ) x ON r.id_resep = x.id_terakhir
            ORDER BY 
                CASE r.status
                    WHEN 'menunggu' THEN 1
                    WHEN 'diproses' THEN 2
                    WHEN 'selesai' THEN 3
                    ELSE 4
                END,
                r.created_at DESC
        ";
    }

    $daftar_resep = mysqli_query($koneksi, $query_resep);

    if ($id_resep == 0 && $daftar_resep && mysqli_num_rows($daftar_resep) > 0) {
        mysqli_data_seek($daftar_resep, 0);
        $firstResep = mysqli_fetch_assoc($daftar_resep);
        $id_resep = (int)$firstResep['id_resep'];
        mysqli_data_seek($daftar_resep, 0);
    }

    if ($id_resep > 0) {
        $qResep = mysqli_query($koneksi, "
            SELECT *
            FROM resep
            WHERE id_resep = '$id_resep'
            LIMIT 1
        ");

        if ($qResep && mysqli_num_rows($qResep) > 0) {
            $data_resep = mysqli_fetch_assoc($qResep);
            $nama_user_resep = mysqli_real_escape_string($koneksi, $data_resep['nama_user']);

            $qPesanResep = mysqli_query($koneksi, "
                SELECT *
                FROM resep
                WHERE nama_user = '$nama_user_resep'
                ORDER BY created_at ASC, id_resep ASC
            ");

            while ($row = mysqli_fetch_assoc($qPesanResep)) {
                $pesan_resep[] = $row;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Chat Konsultasi - Apotek Rakyat</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
    <link href="css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>

    <style>
        .chat-layout {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 20px;
        }

        .chat-list-card,
        .chat-room-card {
            background: #fff;
            border-radius: 12px;
            border: 1px solid #dee2e6;
            overflow: hidden;
        }

        .chat-list-header,
        .chat-room-header {
            padding: 15px 18px;
            border-bottom: 1px solid #dee2e6;
            background: #f8f9fa;
        }

        .chat-list-body {
            max-height: 600px;
            overflow-y: auto;
        }

        .chat-item {
            display: block;
            padding: 14px 18px;
            border-bottom: 1px solid #f1f1f1;
            text-decoration: none;
            color: #212529;
            transition: 0.2s;
        }

        .chat-item:hover,
        .chat-item.active {
            background: #eef9f1;
            color: #212529;
        }

        .chat-item-name {
            font-weight: 600;
            margin-bottom: 4px;
        }

        .chat-item-meta {
            font-size: 12px;
            color: #6c757d;
        }

        .chat-room-body {
            height: 500px;
            overflow-y: auto;
            padding: 20px;
            background: #f8faf9;
        }

        .bubble-user,
        .bubble-admin {
            max-width: 75%;
            padding: 12px 15px;
            border-radius: 16px;
            margin-bottom: 14px;
            word-wrap: break-word;
        }

        .bubble-user {
            margin-right: auto;
            background: #ffffff;
            border: 1px solid #d9e7dd;
        }

        .bubble-admin {
            margin-left: auto;
            background: #28d17c;
            color: white;
        }

        .chat-time {
            font-size: 12px;
            margin-top: 6px;
            opacity: 0.8;
        }

        .chat-form {
            padding: 15px 18px;
            border-top: 1px solid #dee2e6;
            background: #fff;
        }

        .empty-chat {
            height: 500px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            text-align: center;
            padding: 20px;
        }

        .chat-form textarea {
            resize: none;
        }

        .toolbar-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }

        .mode-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .resep-img {
            max-width: 260px;
            width: 100%;
            border-radius: 12px;
            border: 1px solid #dee2e6;
            background: #fff;
            cursor: zoom-in;
            margin-top: 8px;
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
            cursor: grab;
        }

        @media (max-width: 992px) {
            .chat-layout {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="sb-nav-fixed">

<nav class="sb-topnav navbar navbar-expand navbar-light" style="background-color: #28d17c;">
    <button class="btn btn-link btn-sm text-white me-2" id="sidebarToggle"><i class="fas fa-bars"></i></button>
    <a class="navbar-brand text-white" href="index.php">Apotek Rakyat Sehat Farma</a>
    <ul class="navbar-nav ms-auto">
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle text-white" id="navbarDropdown" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-user fa-fw"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                <li><a class="dropdown-item" href="profil.php">Profil</a></li>
                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
            </ul>
        </li>
    </ul>
</nav>

<div id="layoutSidenav">
    <div id="layoutSidenav_nav">
        <nav class="sb-sidenav accordion" id="sidenavAccordion" style="background-color: #d4edda; min-height: 100vh;">
            <div class="sb-sidenav-menu">
                <div class="nav">
                    <div class="sb-sidenav-menu-heading" style="color: #212529;">Menu Utama</div>
                    <a class="nav-link" href="index.php" style="color: #212529;">
                        <div class="sb-nav-link-icon"><i class="fas fa-home"></i></div>
                        Beranda
                    </a>
                    <a class="nav-link" href="stock.php" style="color: #212529;">
                        <div class="sb-nav-link-icon"><i class="fas fa-pills"></i></div>
                        Stock Obat
                    </a>
                    <a class="nav-link" href="kasir.php" style="color: #212529;">
                        <div class="sb-nav-link-icon"><i class="fas fa-cash-register"></i></div>
                        Kasir
                    </a>

                    <div class="sb-sidenav-menu-heading" style="color: #212529;">Data</div>
                    <a class="nav-link" href="masuk.php" style="color: #212529;">
                        <div class="sb-nav-link-icon"><i class="fas fa-columns"></i></div>
                        Obat Masuk
                    </a>
                    <a class="nav-link" href="habis.php" style="color: #212529;">
                        <div class="sb-nav-link-icon"><i class="fas fa-exclamation-triangle"></i></div>
                        Obat Habis
                    </a>
                    <a class="nav-link" href="kadaluwarsa.php" style="color: #212529;">
                        <div class="sb-nav-link-icon"><i class="fas fa-calendar-times"></i></div>
                        Obat Kadaluwarsa
                    </a>
                    <a class="nav-link" href="supplier.php" style="color: #212529;">
                        <div class="sb-nav-link-icon"><i class="fas fa-truck"></i></div>
                        Supplier
                    </a>

                    <div class="sb-sidenav-menu-heading" style="color: #212529;">Pencatatan</div>
                    <a class="nav-link" href="laporanmasuk.php" style="color: #212529;">
                        <div class="sb-nav-link-icon"><i class="fas fa-book"></i></div>
                        Laporan Obat Masuk
                    </a>
                    <a class="nav-link" href="laporanjual.php" style="color: #212529;">
                        <div class="sb-nav-link-icon"><i class="fas fa-book"></i></div>
                        Laporan Obat Terjual
                    </a>

                    <div class="sb-sidenav-menu-heading" style="color: #212529;">Kelola</div>
                    <a class="nav-link" href="kelolauser.php" style="color: #212529;">
                        <div class="sb-nav-link-icon"><i class="fas fa-user"></i></div>
                        Kelola User
                    </a>
                    <a class="nav-link active" href="admin_informasiapotek.php" style="color: #212529;">
                        <div class="sb-nav-link-icon"><i class="fas fa-info-circle"></i></div>
                        Kelola Informasi
                    </a>
                    <a class="nav-link active" href="chatkonsultasi.php" style="color: #212529;">
                        <div class="sb-nav-link-icon"><i class="fas fa-comments"></i></div>
                        Chat Konsultasi
                    </a>
                </div>
            </div>
        </nav>
    </div>

    <div id="layoutSidenav_content">
        <main class="container-fluid px-4">
            <h1 class="mt-4">Chat Konsultasi</h1>
            <p class="text-muted mb-4">Kelola chat konsultasi dan tanya resep dari halaman yang sama.</p>

            <div class="toolbar-top">
                <div class="mode-tabs">
                    <a href="chatkonsultasi.php?mode=chat" class="btn <?= $mode == 'chat' ? 'btn-success' : 'btn-outline-success'; ?> btn-sm">Chat Konsultasi</a>
                    <a href="chatkonsultasi.php?mode=resep" class="btn <?= $mode == 'resep' ? 'btn-success' : 'btn-outline-success'; ?> btn-sm">Tanya Resep</a>
                </div>

                <div>
                    <?php if ($lihat_arsip) { ?>
                        <a href="chatkonsultasi.php?mode=<?= $mode; ?>" class="btn btn-success btn-sm">Lihat Data Aktif</a>
                    <?php } else { ?>
                        <a href="chatkonsultasi.php?mode=<?= $mode; ?>&arsip_list=1" class="btn btn-outline-secondary btn-sm">Lihat Arsip</a>
                    <?php } ?>
                </div>
            </div>

            <?php if ($mode == 'chat') { ?>
                <div class="chat-layout">
                    <div class="chat-list-card">
                        <div class="chat-list-header">
                            <strong><?= $lihat_arsip ? 'Daftar Arsip Konsultasi' : 'Daftar Konsultasi Aktif'; ?></strong>
                        </div>
                        <div class="chat-list-body">
                            <?php if ($daftar_konsultasi && mysqli_num_rows($daftar_konsultasi) > 0) { ?>
                                <?php while ($k = mysqli_fetch_assoc($daftar_konsultasi)) { ?>
                                    <a href="chatkonsultasi.php?mode=chat&<?= $lihat_arsip ? 'arsip_list=1&' : ''; ?>id=<?= $k['id_konsultasi']; ?>" class="chat-item <?= ($id_konsultasi == $k['id_konsultasi']) ? 'active' : ''; ?>">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <div>
                                                <div class="chat-item-name"><?= htmlspecialchars($k['nama_user']); ?></div>
                                                <div class="chat-item-meta">
                                                    ID: <?= $k['id_konsultasi']; ?><br>
                                                    <?= $k['created_at']; ?>
                                                </div>
                                            </div>
                                            <div><?= badgeStatus($k['status']); ?></div>
                                        </div>
                                    </a>
                                <?php } ?>
                            <?php } else { ?>
                                <div class="p-3 text-muted"><?= $lihat_arsip ? 'Belum ada arsip konsultasi.' : 'Belum ada konsultasi masuk.'; ?></div>
                            <?php } ?>
                        </div>
                    </div>

                    <div class="chat-room-card">
                        <?php if ($data_konsultasi) { ?>
                            <div class="chat-room-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <strong><?= htmlspecialchars($data_konsultasi['nama_user']); ?></strong><br>
                                    <small class="text-muted">
                                        Konsultasi #<?= $data_konsultasi['id_konsultasi']; ?> • <?= $data_konsultasi['created_at']; ?>
                                    </small>
                                </div>
                                <div class="d-flex gap-2 align-items-center flex-wrap">
                                    <?= badgeStatus($data_konsultasi['status']); ?>

                                    <?php if (!$lihat_arsip && $data_konsultasi['status'] != 'selesai') { ?>
                                        <a href="chatkonsultasi.php?mode=chat&selesai=<?= $data_konsultasi['id_konsultasi']; ?>" class="btn btn-secondary btn-sm">Tandai Selesai</a>
                                    <?php } ?>

                                    <?php if (!$lihat_arsip && $data_konsultasi['status'] == 'selesai') { ?>
                                        <a href="chatkonsultasi.php?mode=chat&arsip=<?= $data_konsultasi['id_konsultasi']; ?>" class="btn btn-outline-dark btn-sm">Arsipkan</a>
                                    <?php } ?>

                                    <?php if ($lihat_arsip) { ?>
                                        <a href="chatkonsultasi.php?mode=chat&kembalikan=<?= $data_konsultasi['id_konsultasi']; ?>" class="btn btn-outline-success btn-sm">Kembalikan</a>
                                    <?php } ?>
                                </div>
                            </div>

                            <div class="chat-room-body">
                                <?php if (!empty($pesan_chat)) { ?>
                                    <?php foreach ($pesan_chat as $p) { ?>
                                        <?php if ($p['pengirim'] == 'user') { ?>
                                            <div class="bubble-user">
                                                <strong>User</strong><br>
                                                <?= nl2br(htmlspecialchars($p['pesan'])); ?>
                                                <div class="chat-time"><?= $p['waktu']; ?></div>
                                            </div>
                                        <?php } else { ?>
                                            <div class="bubble-admin">
                                                <strong>Admin</strong><br>
                                                <?= nl2br(htmlspecialchars($p['pesan'])); ?>
                                                <div class="chat-time"><?= $p['waktu']; ?></div>
                                            </div>
                                        <?php } ?>
                                    <?php } ?>
                                <?php } else { ?>
                                    <div class="text-muted">Belum ada pesan pada konsultasi ini.</div>
                                <?php } ?>
                            </div>

                            <?php if (!$lihat_arsip && $data_konsultasi['status'] != 'selesai') { ?>
                                <div class="chat-form">
                                    <form method="POST">
                                        <input type="hidden" name="id_konsultasi" value="<?= $data_konsultasi['id_konsultasi']; ?>">
                                        <div class="input-group">
                                            <textarea name="pesan" class="form-control" rows="2" placeholder="Tulis balasan untuk user..." required></textarea>
                                            <button type="submit" name="kirim_balasan" class="btn btn-success">Kirim</button>
                                        </div>
                                    </form>
                                </div>
                            <?php } elseif ($lihat_arsip) { ?>
                                <div class="chat-form text-muted">Chat ini berada di arsip.</div>
                            <?php } else { ?>
                                <div class="chat-form text-muted">Konsultasi ini sudah selesai.</div>
                            <?php } ?>

                        <?php } else { ?>
                            <div class="empty-chat">
                                <div>
                                    <i class="fas fa-comments fa-2x mb-3"></i>
                                    <div>Pilih salah satu konsultasi di sebelah kiri untuk melihat percakapan.</div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>

            <?php } else { ?>
                <div class="chat-layout">
                    <div class="chat-list-card">
                        <div class="chat-list-header">
                            <strong><?= $lihat_arsip ? 'Daftar Arsip Tanya Resep' : 'Daftar Tanya Resep Aktif'; ?></strong>
                        </div>
                        <div class="chat-list-body">
                            <?php if ($daftar_resep && mysqli_num_rows($daftar_resep) > 0) { ?>
                                <?php while ($r = mysqli_fetch_assoc($daftar_resep)) { ?>
                                    <a href="chatkonsultasi.php?mode=resep&<?= $lihat_arsip ? 'arsip_list=1&' : ''; ?>id_resep=<?= $r['id_resep']; ?>" class="chat-item <?= ($id_resep == $r['id_resep']) ? 'active' : ''; ?>">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <div>
                                                <div class="chat-item-name"><?= htmlspecialchars($r['nama_user']); ?></div>
                                                <div class="chat-item-meta">
                                                    ID Resep: <?= $r['id_resep']; ?><br>
                                                    <?= $r['created_at']; ?>
                                                </div>
                                            </div>
                                            <div><?= badgeStatus($r['status']); ?></div>
                                        </div>
                                    </a>
                                <?php } ?>
                            <?php } else { ?>
                                <div class="p-3 text-muted"><?= $lihat_arsip ? 'Belum ada arsip resep.' : 'Belum ada resep masuk.'; ?></div>
                            <?php } ?>
                        </div>
                    </div>

                    <div class="chat-room-card">
                        <?php if ($data_resep) { ?>
                            <div class="chat-room-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <strong><?= htmlspecialchars($data_resep['nama_user']); ?></strong><br>
                                    <small class="text-muted">
                                        Tanya Resep #<?= $data_resep['id_resep']; ?> • <?= $data_resep['created_at']; ?>
                                    </small>
                                </div>
                                <div class="d-flex gap-2 align-items-center flex-wrap">
                                    <?= badgeStatus($data_resep['status']); ?>

                                    <?php if (!$lihat_arsip && $data_resep['status'] != 'selesai') { ?>
                                        <a href="chatkonsultasi.php?mode=resep&selesai_resep=<?= $data_resep['id_resep']; ?>" class="btn btn-secondary btn-sm">Tandai Selesai</a>
                                    <?php } ?>

                                    <?php if (!$lihat_arsip && $data_resep['status'] == 'selesai') { ?>
                                        <a href="chatkonsultasi.php?mode=resep&arsip_resep=<?= $data_resep['id_resep']; ?>" class="btn btn-outline-dark btn-sm">Arsipkan</a>
                                    <?php } ?>

                                    <?php if ($lihat_arsip) { ?>
                                        <a href="chatkonsultasi.php?mode=resep&kembalikan_resep=<?= $data_resep['id_resep']; ?>" class="btn btn-outline-success btn-sm">Kembalikan</a>
                                    <?php } ?>
                                </div>
                            </div>

                            <div class="chat-room-body">
                                <?php if (!empty($pesan_resep)) { ?>
                                    <?php foreach ($pesan_resep as $r) { ?>

                                        <?php if (!empty($r['keterangan']) || (!empty($r['gambar']) && empty($r['balasan']))) { ?>
                                            <div class="bubble-user">
                                                <strong>User</strong><br>

                                                <?php if (!empty($r['keterangan'])) { ?>
                                                    <?= nl2br(htmlspecialchars($r['keterangan'])); ?>
                                                <?php } else { ?>
                                                    Mengirim resep dokter.
                                                <?php } ?>

                                                <?php if (!empty($r['gambar'])) { ?>
                                                    <div>
                                                        <img 
                                                            src="uploads/<?= htmlspecialchars($r['gambar']); ?>" 
                                                            alt="Resep Dokter" 
                                                            class="resep-img"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalResep"
                                                            onclick="setModalImage('uploads/<?= htmlspecialchars($r['gambar']); ?>')">
                                                    </div>
                                                <?php } ?>

                                                <div class="chat-time"><?= $r['created_at']; ?></div>
                                            </div>
                                        <?php } ?>

                                        <?php if (!empty($r['balasan'])) { ?>
                                            <div class="bubble-admin">
                                                <strong>Apoteker</strong><br>
                                                <?= nl2br(htmlspecialchars($r['balasan'])); ?>
                                                <div class="chat-time"><?= $r['created_at']; ?></div>
                                            </div>
                                        <?php } ?>

                                    <?php } ?>
                                <?php } else { ?>
                                    <div class="text-muted">Belum ada pesan resep.</div>
                                <?php } ?>
                            </div>

                            <?php if (!$lihat_arsip && $data_resep['status'] != 'selesai') { ?>
                                <div class="chat-form">
                                    <form method="POST">
                                        <input type="hidden" name="id_resep" value="<?= $data_resep['id_resep']; ?>">
                                        <div class="input-group">
                                            <textarea name="balasan" class="form-control" rows="2" placeholder="Tulis balasan untuk user..." required></textarea>
                                            <button type="submit" name="kirim_balasan_resep" class="btn btn-success">Kirim</button>
                                        </div>
                                    </form>
                                </div>
                            <?php } elseif ($lihat_arsip) { ?>
                                <div class="chat-form text-muted">Data resep ini berada di arsip.</div>
                            <?php } else { ?>
                                <div class="chat-form text-muted">Tanya resep ini sudah selesai.</div>
                            <?php } ?>

                        <?php } else { ?>
                            <div class="empty-chat">
                                <div>
                                    <i class="fas fa-file-medical fa-2x mb-3"></i>
                                    <div>Pilih salah satu resep di sebelah kiri untuk melihat detail.</div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>
        </main>

        <footer class="py-4 bg-light mt-auto">
            <div class="container-fluid px-4">
                <div class="d-flex justify-content-end small">
                    <div class="text-muted">&copy; Apotek Rakyat 2025</div>
                </div>
            </div>
        </footer>
    </div>
</div>

<div class="modal fade" id="modalResep" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Gambar Resep</h5>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/scripts.js"></script>

<script>
let zoomLevel = 1;

function setModalImage(src) {
    const img = document.getElementById('gambarZoom');
    if (!img) return;
    img.src = src;
    zoomLevel = 1;
    img.style.transform = "scale(1)";
}

function zoomIn() {
    const img = document.getElementById('gambarZoom');
    if (!img) return;
    zoomLevel += 0.2;
    img.style.transform = "scale(" + zoomLevel + ")";
}

function zoomOut() {
    const img = document.getElementById('gambarZoom');
    if (!img) return;
    if (zoomLevel > 0.4) {
        zoomLevel -= 0.2;
        img.style.transform = "scale(" + zoomLevel + ")";
    }
}

function resetZoom() {
    const img = document.getElementById('gambarZoom');
    if (!img) return;
    zoomLevel = 1;
    img.style.transform = "scale(1)";
}
</script>

</body>
</html>