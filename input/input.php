<?php
$kecamatan = $_POST['kecamatan'];
$longitude = $_POST['longitude'];
$latitude = $_POST['latitude'];
$luas = $_POST['luas'];
$jumlah_penduduk = $_POST['jumlah_penduduk'];

// Sesuaikan dengan setting MySQL
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "latihan";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
	die("Connection failed: " . $conn->connect_error);
}

$sql = "INSERT INTO penduduk (kecamatan, longitude, latitude, luas, jumlah_penduduk)
	VALUES ('$kecamatan', $longitude, $latitude, $luas, $jumlah_penduduk)";

//mengecek query apakah berhasil atau tidak
if ($conn->query($sql) === TRUE) {
	header("Location: ../index.php");
	exit;
} else {
	echo "Error: " . $sql . "<br>" . $conn->error;
}
$conn->close();
