<?php
include '../koneksi.php';

$jawaban = "";
$pesan_user = "";

if (isset($_POST['kirim'])) {
    $pesan_user = trim(strtolower($_POST['pesan']));

    $stopwords = ['saya', 'aku', 'dan', 'yang', 'lagi', 'sedang', 'ada', 'merasa', 'sakit'];
    $kata = explode(" ", $pesan_user);

    $kondisi_score = [];
    $where_kondisi = [];

    foreach ($kata as $k) {
        $k = trim($k);

        if ($k != "" && !in_array($k, $stopwords)) {
            $k = mysqli_real_escape_string($koneksi, $k);

            $kondisi_score[] = "(CASE WHEN gejala LIKE '%$k%' THEN 1 ELSE 0 END)";
            $where_kondisi[] = "gejala LIKE '%$k%'";
        }
    }

    if (!empty($kondisi_score)) {

        $score_sql = implode(" + ", $kondisi_score);
        $where_sql = implode(" OR ", $where_kondisi);

        $query = mysqli_query($koneksi, "
            SELECT *, ($score_sql) as skor
            FROM stock
            WHERE $where_sql
            HAVING skor > 0
            ORDER BY skor DESC, namaobat ASC
            LIMIT 3
        ");

        if ($query && mysqli_num_rows($query) > 0) {

            $jawaban .= "<div class='bot-text mb-3'>Berikut rekomendasi obat yang paling sesuai:</div>";

            while ($row = mysqli_fetch_assoc($query)) {
                $gambar = !empty($row['gambar']) ? "../uploads/" . $row['gambar'] : "";

                $jawaban .= "
                <div class='rekomendasi-card mb-3'>
                    <div class='d-flex gap-3 align-items-start'>
                        " . ($gambar ? "<img src='{$gambar}' class='obat-img' alt='{$row['namaobat']}'>" : "") . "
                        <div>
                            <h6 class='mb-1'>{$row['namaobat']}</h6>
                            <p class='text-muted mb-2'>" . htmlspecialchars(substr($row['deskripsi'], 0, 100)) . "...</p>
                            <div class='mb-2'><b>Harga:</b> Rp " . number_format($row['harga'], 0, ',', '.') . "</div>
                            <a href='detailobat.php?kodeobat={$row['kodeobat']}' class='btn btn-success btn-sm'>Lihat Detail</a>
                        </div>
                    </div>
                </div>
                ";
            }

        } else {
            $jawaban = "
            <div class='bot-text mb-3'>
                Maaf, saya belum menemukan obat yang sesuai dengan keluhan Anda.
            </div>

            <div class='admin-box'>
                <div class='fw-semibold mb-2'>Butuh bantuan lebih lanjut?</div>
                <p class='mb-3 text-muted'>
                    Silakan lanjut konsultasi langsung dengan admin.
                </p>
                <a href='konsultasi.php' class='btn btn-success btn-sm'>
                    Chat dengan Admin
                </a>
            </div>
            ";
        }

    } else {
        $jawaban = "
        <div class='bot-text mb-3'>
            Silakan tulis keluhan yang lebih spesifik, misalnya: batuk, pilek, demam, atau sakit kepala.
        </div>

        <div class='admin-box'>
            <div class='fw-semibold mb-2'>Masih bingung?</div>
            <p class='mb-3 text-muted'>
                Anda bisa langsung bertanya ke admin.
            </p>
            <a href='konsultasi.php' class='btn btn-outline-success btn-sm'>
                Chat Admin
            </a>
        </div>
        ";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Chatbot Apotek</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
        }

        .chat-wrapper {
            max-width: 950px;
            margin: 40px auto;
        }

        .chat-header {
            text-align: center;
            margin-bottom: 20px;
        }

        .chat-header h3 {
            font-weight: 700;
            margin-bottom: 8px;
        }

        .chat-header p {
            color: #6c757d;
            margin-bottom: 0;
        }

        .chat-box {
            min-height: 420px;
            max-height: 420px;
            overflow-y: auto;
            background: #fff;
            padding: 20px;
            border-radius: 18px;
            border: 1px solid #e3e3e3;
            box-shadow: 0 6px 18px rgba(0,0,0,0.05);
        }

        .user-bubble {
            background: #198754;
            color: #fff;
            padding: 12px 16px;
            border-radius: 18px 18px 4px 18px;
            max-width: 75%;
            margin-left: auto;
            margin-bottom: 15px;
        }

        .bot-bubble {
            background: #eef9f1;
            color: #212529;
            padding: 14px 16px;
            border-radius: 18px 18px 18px 4px;
            max-width: 85%;
            margin-bottom: 15px;
        }

        .bot-text {
            line-height: 1.6;
        }

        .rekomendasi-card {
            background: #ffffff;
            border: 1px solid #dff0e5;
            border-radius: 14px;
            padding: 14px;
        }

        .admin-box {
            background: #ffffff;
            border: 1px dashed #198754;
            border-radius: 14px;
            padding: 14px;
            margin-top: 10px;
        }

        .obat-img {
            width: 90px;
            height: 90px;
            object-fit: cover;
            border-radius: 12px;
            background: #f8f9fa;
            flex-shrink: 0;
        }

        .input-area {
            margin-top: 16px;
            background: #fff;
            border-radius: 16px;
            padding: 10px;
            border: 1px solid #e3e3e3;
            box-shadow: 0 4px 12px rgba(0,0,0,0.04);
        }

        .input-area .form-control {
            border: none;
            box-shadow: none;
        }

        .input-area .btn {
            border-radius: 12px;
            padding: 10px 18px;
        }

        .quick-help {
            font-size: 14px;
            color: #6c757d;
            margin-top: 10px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-success">
  <div class="container">
    <a class="navbar-brand" href="#">Apotek Sehat Farma</a>
    <div class="ms-auto">
        <a href="index.php" class="btn btn-light btn-sm">Home</a>
        <a href="cekobat.php" class="btn btn-light btn-sm">Cek Obat</a>
    </div>
  </div>
</nav>

<div class="container chat-wrapper">
    <div class="chat-header">
        <h3>SISEHAT</h3>
        <h3>Chatbot Rekomendasi Obat</h3>
        <p>Tulis keluhan Anda, Sisehat akan menampilkan rekomendasi obat.</p>
    </div>

    <div class="chat-box">
        <?php if (!empty($pesan_user)) { ?>
            <div class="user-bubble">
                <?php echo htmlspecialchars($pesan_user); ?>
            </div>
        <?php } ?>

        <div class="bot-bubble">
            <?php
            if (!empty($jawaban)) {
                echo $jawaban;
            } else {
                echo "<div class='bot-text'>Halo, sisehat siap membantu. Silakan tulis keluhan seperti <b>batuk</b>, <b>pilek</b>, <b>demam</b>, atau <b>sakit kepala</b>.</div>";
            }
            ?>
        </div>
    </div>

    <form method="POST" class="input-area">
        <div class="input-group">
            <input type="text" name="pesan" class="form-control" placeholder="Contoh: saya batuk dan pilek" required>
            <button type="submit" name="kirim" class="btn btn-success">Kirim</button>
        </div>
    </form>

    <div class="quick-help">
        Contoh keluhan: batuk pilek, demam sakit kepala, maag mual, flu hidung tersumbat.
    </div>
</div>

</body>
</html>