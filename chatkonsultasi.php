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

// Ambil daftar konsultasi dulu
$daftar_konsultasi = mysqli_query($koneksi, "
    SELECT *
    FROM konsultasi
    ORDER BY 
        CASE status
            WHEN 'menunggu' THEN 1
            WHEN 'dibalas' THEN 2
            WHEN 'selesai' THEN 3
            ELSE 4
        END,
        created_at DESC
");

// Ambil id konsultasi yang dipilih
$id_konsultasi = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Kalau belum ada id dipilih, ambil konsultasi pertama
if ($id_konsultasi == 0 && $daftar_konsultasi && mysqli_num_rows($daftar_konsultasi) > 0) {
    mysqli_data_seek($daftar_konsultasi, 0);
    $first = mysqli_fetch_assoc($daftar_konsultasi);
    $id_konsultasi = (int)$first['id_konsultasi'];
    mysqli_data_seek($daftar_konsultasi, 0);
}

// Proses balas chat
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

        header("Location: chatkonsultasi.php?id=" . $id_konsultasi_post);
        exit;
    }
}

// Tandai selesai
if (isset($_GET['selesai'])) {
    $id_selesai = (int) $_GET['selesai'];

    if ($id_selesai > 0) {
        mysqli_query($koneksi, "
            UPDATE konsultasi
            SET status = 'selesai'
            WHERE id_konsultasi = '$id_selesai'
        ");
    }

    header("Location: chatkonsultasi.php?id=" . $id_selesai);
    exit;
}

// Ambil detail konsultasi terpilih
$data_konsultasi = null;
$pesan_chat = [];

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

function badgeStatus($status) {
    if ($status == 'menunggu') {
        return "<span class='badge bg-warning text-dark'>Menunggu</span>";
    } elseif ($status == 'dibalas') {
        return "<span class='badge bg-success'>Dibalas</span>";
    } else {
        return "<span class='badge bg-secondary'>Selesai</span>";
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
            <p class="text-muted mb-4">Kelola pertanyaan user dan balas langsung dari halaman ini.</p>

            <div class="chat-layout">
                <div class="chat-list-card">
                    <div class="chat-list-header">
                        <strong>Daftar Konsultasi</strong>
                    </div>
                    <div class="chat-list-body">
                        <?php if ($daftar_konsultasi && mysqli_num_rows($daftar_konsultasi) > 0) { ?>
                            <?php while ($k = mysqli_fetch_assoc($daftar_konsultasi)) { ?>
                                <a href="chatkonsultasi.php?id=<?= $k['id_konsultasi']; ?>" class="chat-item <?= ($id_konsultasi == $k['id_konsultasi']) ? 'active' : ''; ?>">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div>
                                            <div class="chat-item-name"><?= htmlspecialchars($k['nama_user']); ?></div>
                                            <div class="chat-item-meta">
                                                ID: <?= $k['id_konsultasi']; ?><br>
                                                <?= $k['created_at']; ?>
                                            </div>
                                        </div>
                                        <div>
                                            <?= badgeStatus($k['status']); ?>
                                        </div>
                                    </div>
                                </a>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="p-3 text-muted">Belum ada konsultasi masuk.</div>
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
                            <div class="d-flex gap-2 align-items-center">
                                <?= badgeStatus($data_konsultasi['status']); ?>
                                <?php if ($data_konsultasi['status'] != 'selesai') { ?>
                                    <a href="chatkonsultasi.php?selesai=<?= $data_konsultasi['id_konsultasi']; ?>" class="btn btn-secondary btn-sm">
                                        Tandai Selesai
                                    </a>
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

                        <?php if ($data_konsultasi['status'] != 'selesai') { ?>
                            <div class="chat-form">
                                <form method="POST">
                                    <input type="hidden" name="id_konsultasi" value="<?= $data_konsultasi['id_konsultasi']; ?>">
                                    <div class="input-group">
                                        <textarea name="pesan" class="form-control" rows="2" placeholder="Tulis balasan untuk user..." required></textarea>
                                        <button type="submit" name="kirim_balasan" class="btn btn-success">
                                            Kirim
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php } else { ?>
                            <div class="chat-form text-muted">
                                Konsultasi ini sudah selesai.
                            </div>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/scripts.js"></script>
</body>
</html>