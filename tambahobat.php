<?php
include 'koneksi.php'; // koneksi ke database

if (isset($_POST['simpan'])) {
    $kode = $_POST['kodeobat'];
    $batchnumber = $_POST['batchnumber'];
    $nama = $_POST['namaobat'];
    $gejala = $_POST['gejala'];
    $deskripsi = $_POST['deskripsi'];
    $stock = $_POST['stock'];
    $kadaluwarsa = $_POST['kadaluwarsa'];
    $harga = $_POST['harga'];
    $idsupplier = $_POST['idsupplier']; 
    $tanggal_input = date("Y-m-d");

    // Proses upload gambar
    $namaFile = $_FILES['gambar']['name'];
    $tmpName = $_FILES['gambar']['tmp_name'];

    // nama file baru supaya unik
    $namaBaru = time() . "_" . $namaFile;

    $folder = "uploads/";

    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }

    move_uploaded_file($tmpName, $folder . $namaBaru);

    // Simpan data ke tabel stock
    $query = "INSERT INTO stock (kodeobat, batchnumber, namaobat, gejala, deskripsi, stock, kadaluwarsa, harga, tanggal_input, idsupplier, gambar)
              VALUES ('$kode', '$batchnumber', '$nama', '$gejala', '$deskripsi', '$stock', '$kadaluwarsa', '$harga', '$tanggal_input', '$idsupplier', '$namaBaru')";

    mysqli_query($koneksi, $query);

    header("Location: masuk.php?pesan=sukses");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Obat</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .btn-custom {
            background-color: #28d17c;
            color: white;
        }

        .btn-custom:hover {
            background-color: #22ba6f;
            color: white;
        }

        .bg-custom {
            background-color: #28d17c;
            color: white;
        }
    </style>
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="card shadow-lg border-0 rounded-lg">
        <div class="card-header bg-custom">
            <h4 class="mb-0">Tambah Obat Baru</h4>
        </div>
        <div class="card-body">
            <form method="POST" action="tambahobat.php" enctype="multipart/form-data">

                <div class="form-group">
                    <label>Kode Obat</label>
                    <input type="text" name="kodeobat" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>No Batch</label>
                    <input type="text" name="batchnumber" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Nama Obat</label>
                    <input type="text" name="namaobat" class="form-control" required>
                </div>

                <!-- ✅ GEJALA -->
                <div class="form-group">
                    <label>Gejala (pisahkan dengan koma)</label>
                    <textarea name="gejala" class="form-control" 
                    placeholder="contoh: batuk, pilek, tenggorokan" required></textarea>
                </div>

                <!-- ✅ DESKRIPSI -->
                <div class="form-group">
                    <label>Deskripsi Obat</label>
                    <textarea name="deskripsi" class="form-control" 
                    placeholder="contoh: Obat untuk meredakan demam dan nyeri" required></textarea>
                </div>

                <div class="form-group">
                    <label>Stock</label>
                    <input type="number" name="stock" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Tanggal Kadaluwarsa</label>
                    <input type="date" name="kadaluwarsa" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Harga</label>
                    <input type="number" name="harga" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Supplier</label>
                    <select name="idsupplier" class="form-control" required>
                        <option value="">-- Pilih Supplier --</option>
                        <?php
                        $supplier = mysqli_query($koneksi, "SELECT * FROM supplier ORDER BY namasupplier ASC");
                        while ($s = mysqli_fetch_assoc($supplier)) {
                            echo "<option value='".$s['idsupplier']."'>".$s['namasupplier']."</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Gambar Obat</label>
                    <input type="file" name="gambar" class="form-control" accept="image/*" required>
                </div>

                <div class="text-right">
                    <a href="masuk.php" class="btn btn-secondary">Kembali</a>
                    <button type="submit" name="simpan" class="btn btn-custom">
                        Simpan Obat
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

</body>
</html>