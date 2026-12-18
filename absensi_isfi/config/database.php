<?php

$koneksi = mysqli_connect(
    "localhost",
    "root",
    "",
    "absensi_isfi"
);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

?>