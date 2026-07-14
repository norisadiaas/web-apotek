<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['chat'])) {
    $_SESSION['chat'] = [];
}

if (isset($_POST['reset'])) {
    unset($_SESSION['chat']);
    header("Location: chatbot.php");
    exit;
}

if (isset($_POST['kirim'])) {

    $pesan_user = trim(strtolower($_POST['pesan']));
    $jawaban = "";

    // simpan pesan user
    $_SESSION['chat'][] = [
        'type' => 'user',
        'message' => $pesan_user,
        'time' => date('H:i')
    ];

    // EXACT MATCH DULU
    $pesan_escape = mysqli_real_escape_string($koneksi, $pesan_user);

    $query_exact = mysqli_query($koneksi, "
        SELECT * FROM stock
        WHERE LOWER(gejala) LIKE '%$pesan_escape%'
        LIMIT 3
    ");

    // kalau exact ketemu
    if ($query_exact && mysqli_num_rows($query_exact) > 0) {

        $jawaban .= "
        <div class='bot-text mb-3'>
            Berikut rekomendasi obat yang paling sesuai:
        </div>
        ";

        while ($row = mysqli_fetch_assoc($query_exact)) {

            $gambar = !empty($row['gambar'])
                ? "../uploads/" . $row['gambar']
                : "";

            $jawaban .= "
            <div class='rekomendasi-card mb-3'>
                <div class='d-flex gap-3 align-items-start'>
            ";

            if ($gambar != "") {
                $jawaban .= "
                <img src='$gambar' class='obat-img'>
                ";
            }

            $jawaban .= "
                    <div>
                        <h6 class='mb-1'>{$row['namaobat']}</h6>

                        <p class='text-muted mb-2'>
                            " . htmlspecialchars(substr($row['deskripsi'], 0, 100)) . "...
                        </p>

                        <div class='mb-2'>
                            <b>Harga:</b>
                            Rp " . number_format($row['harga'], 0, ',', '.') . "
                        </div>

                        <a href='detailobat.php?kodeobat={$row['kodeobat']}'
                        class='btn btn-success btn-sm'>
                            Lihat Detail
                        </a>
                    </div>
                </div>
            </div>
            ";
        }

    } else {

        // fallback keyword matching
        $stopwords = [
            'saya', 'aku', 'dan', 'yang',
            'lagi', 'sedang', 'ada',
            'merasa', 'sakit'
        ];

        $kata = explode(" ", $pesan_user);

        $where = [];
        $score = [];

        foreach ($kata as $k) {

            $k = trim($k);

            if ($k != "" && !in_array($k, $stopwords)) {

                $k = mysqli_real_escape_string($koneksi, $k);

                $where[] = "LOWER(gejala) LIKE '%$k%'";

                $score[] = "
                (CASE
                    WHEN LOWER(gejala) LIKE '%$k%'
                    THEN 1
                    ELSE 0
                END)
                ";
            }
        }

        if (!empty($where)) {

            $where_sql = implode(" OR ", $where);
            $score_sql = implode(" + ", $score);

            $query = mysqli_query($koneksi, "
                SELECT *, ($score_sql) as skor
                FROM stock
                WHERE $where_sql
                HAVING skor > 0
                ORDER BY skor DESC
                LIMIT 3
            ");

            if ($query && mysqli_num_rows($query) > 0) {

                $jawaban .= "
                <div class='bot-text mb-3'>
                    Berikut rekomendasi obat:
                </div>
                ";

                while ($row = mysqli_fetch_assoc($query)) {

                    $gambar = !empty($row['gambar'])
                        ? "../uploads/" . $row['gambar']
                        : "";

                    $jawaban .= "
                    <div class='rekomendasi-card mb-3'>
                        <div class='d-flex gap-3 align-items-start'>
                    ";

                    if ($gambar != "") {
                        $jawaban .= "
                        <img src='$gambar' class='obat-img'>
                        ";
                    }

                    $jawaban .= "
                            <div>
                                <h6 class='mb-1'>{$row['namaobat']}</h6>

                                <p class='text-muted mb-2'>
                                    " . htmlspecialchars(substr($row['deskripsi'], 0, 100)) . "...
                                </p>

                                <div class='mb-2'>
                                    <b>Harga:</b>
                                    Rp " . number_format($row['harga'], 0, ',', '.') . "
                                </div>

                                <a href='detailobat.php?kodeobat={$row['kodeobat']}'
                                class='btn btn-success btn-sm'>
                                    Lihat Detail
                                </a>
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
                    <div class='fw-semibold mb-2'>
                        Butuh bantuan lebih lanjut?
                    </div>

                    <p class='text-muted mb-3'>
                        Silakan lanjut konsultasi dengan admin.
                    </p>

                    <a href='konsultasi.php'
                    class='btn btn-success btn-sm'>
                        Chat Admin
                    </a>
                </div>
                ";
            }

        } else {

            $jawaban = "
            <div class='bot-text mb-3'>
                Silakan tulis keluhan yang lebih spesifik.
            </div>
            ";
        }
    }

    // simpan jawaban bot
    $_SESSION['chat'][] = [
        'type' => 'bot',
        'message' => $jawaban,
        'time' => date('H:i')
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>SISEHAT</title>

<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

body{
    background:#f4f6f9;
}

.chat-wrapper{
    max-width:950px;
    margin:40px auto;
}

.chat-header{
    text-align:center;
    margin-bottom:20px;
}

.chat-header h3{
    font-weight:700;
}

.chat-box{
    height:500px;
    overflow-y:auto;
    background:#fff;
    border-radius:18px;
    padding:20px;
    border:1px solid #e3e3e3;
    box-shadow:0 6px 18px rgba(0,0,0,0.05);
}

.user-bubble{
    background:#198754;
    color:#fff;
    padding:12px 16px;
    border-radius:18px 18px 4px 18px;
    max-width:75%;
    margin-left:auto;
    margin-bottom:15px;
}

.bot-bubble{
    background:#eef9f1;
    color:#212529;
    padding:14px 16px;
    border-radius:18px 18px 18px 4px;
    max-width:85%;
    margin-bottom:15px;
}

.chat-time{
    font-size:12px;
    opacity:0.7;
    margin-top:5px;
}

.rekomendasi-card{
    background:#fff;
    border:1px solid #dff0e5;
    border-radius:14px;
    padding:14px;
}

.admin-box{
    background:#fff;
    border:1px dashed #198754;
    border-radius:14px;
    padding:14px;
    margin-top:10px;
}

.obat-img{
    width:90px;
    height:90px;
    object-fit:cover;
    border-radius:12px;
    background:#f8f9fa;
}

.input-area{
    margin-top:16px;
    background:#fff;
    border-radius:16px;
    padding:10px;
    border:1px solid #e3e3e3;
    box-shadow:0 4px 12px rgba(0,0,0,0.04);
}

.input-area .form-control{
    border:none;
    box-shadow:none;
}

.quick-help{
    font-size:14px;
    color:#6c757d;
    margin-top:10px;
}

</style>
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container">

        <a class="navbar-brand" href="#">
            Apotek Sehat Farma
        </a>

        <div class="ms-auto">
            <a href="index.php" class="btn btn-light btn-sm">
                Home
            </a>

            <a href="cekobat.php" class="btn btn-light btn-sm">
                Cek Obat
            </a>
        </div>

    </div>
</nav>

<div class="container chat-wrapper">

    <div class="chat-header">
        <h3>SISEHAT</h3>
        <h4>Chatbot Rekomendasi Obat</h4>

        <p>
            Tulis keluhan Anda,
            Sisehat akan membantu memberikan rekomendasi obat.
        </p>
    </div>

    <div class="chat-box">

        <?php

        if (!empty($_SESSION['chat'])) {

            foreach ($_SESSION['chat'] as $chat) {

                if ($chat['type'] == 'user') {
        ?>

        <div class="user-bubble">
            <?php echo htmlspecialchars($chat['message']); ?>

            <div class="chat-time">
                <?php echo $chat['time']; ?>
            </div>
        </div>

        <?php
                } else {
        ?>

        <div class="bot-bubble">
            <?php echo $chat['message']; ?>

            <div class="chat-time">
                <?php echo $chat['time']; ?>
            </div>
        </div>

        <?php
                }
            }

        } else {
        ?>

        <div class="bot-bubble">
            Halo, Sisehat siap membantu 😊<br><br>

            Silakan tulis keluhan seperti:
            <b>batuk</b>,
            <b>pilek</b>,
            <b>demam</b>,
            <b>sakit kepala</b>,
            atau
            <b>maag</b>.
        </div>

        <?php } ?>

    </div>

    <form method="POST" class="input-area">

        <div class="input-group">

            <input
                type="text"
                name="pesan"
                class="form-control"
                placeholder="Contoh: saya batuk dan pilek"
                required
            >

            <button
                type="submit"
                name="kirim"
                class="btn btn-success">
                Kirim
            </button>

        </div>

    </form>

    <form method="POST" class="mt-2">

        <button
            type="submit"
            name="reset"
            class="btn btn-outline-danger btn-sm">
            Reset Chat
        </button>

    </form>

    <div class="quick-help">
        Contoh keluhan:
        batuk pilek,
        demam sakit kepala,
        maag mual,
        flu hidung tersumbat.
    </div>

</div>

</body>
</html>