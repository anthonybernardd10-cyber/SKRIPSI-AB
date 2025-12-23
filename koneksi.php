<?php
$koneksi = mysqli_connect("localhost","root","","biofilter");

// cek koneksi
if(!$koneksi){
    die("Koneksi database gagal : " . mysqli_connect_error());
}
?>