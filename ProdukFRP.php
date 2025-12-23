<?php
session_start();
include "koneksi.php";

// Ambil username dari session pemilik atau database
$currentUsername = 'User';
if (isset($_SESSION['pemilik_username'])) {
    $currentUsername = $_SESSION['pemilik_username'];
} else {
    // Jika tidak ada session, ambil username pertama dengan role pemilik dari database
    $userQuery = @mysqli_query($koneksi, "SELECT username FROM users WHERE role='pemilik' LIMIT 1");
    if ($userQuery && mysqli_num_rows($userQuery) > 0) {
        $userRow = mysqli_fetch_assoc($userQuery);
        $currentUsername = htmlspecialchars($userRow['username'] ?? 'User');
    }
}

// ============================================
// FUNGSI HELPER UNTUK HISTORY LOGGING
// ============================================
function insertHistory($koneksi, $produkId, $userId, $aktivitas, $perubahan = '') {
    // Pastikan tabel historyprodukfrp ada
    $checkTable = @mysqli_query($koneksi, "SHOW TABLES LIKE 'historyprodukfrp'");
    if (!$checkTable || mysqli_num_rows($checkTable) == 0) {
        $createTableQuery = "CREATE TABLE IF NOT EXISTS historyprodukfrp (
            History_ID INT AUTO_INCREMENT PRIMARY KEY,
            Produk_ID INT NULL,
            User_ID INT NOT NULL,
            Aktivitas VARCHAR(255) NOT NULL,
            Perubahan TEXT NOT NULL,
            Tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_produk (Produk_ID),
            INDEX idx_user (User_ID),
            FOREIGN KEY (Produk_ID) REFERENCES produkfrp(Produk_ID) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        @mysqli_query($koneksi, $createTableQuery);
    } else {
        // Update kolom Aktivitas menjadi VARCHAR(255) jika masih ENUM
        $checkColumn = @mysqli_query($koneksi, "SHOW COLUMNS FROM historyprodukfrp WHERE Field = 'Aktivitas'");
        if ($checkColumn && mysqli_num_rows($checkColumn) > 0) {
            $colInfo = mysqli_fetch_assoc($checkColumn);
            if (stripos($colInfo['Type'], 'enum') !== false) {
                $alterQuery = "ALTER TABLE historyprodukfrp MODIFY COLUMN Aktivitas VARCHAR(255) NOT NULL";
                @mysqli_query($koneksi, $alterQuery);
            }
        }
        
        // Pastikan Perubahan dan Tanggal NOT NULL
        $alterPerubahan = "ALTER TABLE historyprodukfrp MODIFY COLUMN Perubahan TEXT NOT NULL";
        @mysqli_query($koneksi, $alterPerubahan);
        
        $alterTanggal = "ALTER TABLE historyprodukfrp MODIFY COLUMN Tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP";
        @mysqli_query($koneksi, $alterTanggal);
        
        // Pastikan Produk_ID NULL (bisa NULL agar history tidak ikut terhapus saat produk dihapus)
        // Cek apakah ada foreign key constraint
        $fkCheck = @mysqli_query($koneksi, "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'historyprodukfrp' AND COLUMN_NAME = 'Produk_ID' AND REFERENCED_TABLE_NAME IS NOT NULL");
        if ($fkCheck && mysqli_num_rows($fkCheck) > 0) {
            $fkRow = mysqli_fetch_assoc($fkCheck);
            $fkName = $fkRow['CONSTRAINT_NAME'] ?? 'historyprodukfrp_ibfk_1';
            // Hapus foreign key constraint yang ada
            $dropFK = "ALTER TABLE historyprodukfrp DROP FOREIGN KEY `$fkName`";
            @mysqli_query($koneksi, $dropFK);
        }
        
        // Ubah kolom Produk_ID menjadi NULL (agar history tidak ikut terhapus saat produk dihapus)
        $alterColumn = "ALTER TABLE historyprodukfrp MODIFY COLUMN Produk_ID INT NULL";
        @mysqli_query($koneksi, $alterColumn);
        
        // Pastikan kolom User_ID NOT NULL
        $alterUserColumn = "ALTER TABLE historyprodukfrp MODIFY COLUMN User_ID INT NOT NULL";
        @mysqli_query($koneksi, $alterUserColumn);
        
        // Cek apakah foreign key sudah ada sebelum membuat ulang
        $fkExists = @mysqli_query($koneksi, "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'historyprodukfrp' AND COLUMN_NAME = 'Produk_ID' AND REFERENCED_TABLE_NAME = 'produkfrp'");
        if (!$fkExists || mysqli_num_rows($fkExists) == 0) {
            // Buat ulang foreign key dengan ON DELETE SET NULL (agar history tidak ikut terhapus)
            $addFK = "ALTER TABLE historyprodukfrp ADD CONSTRAINT historyprodukfrp_ibfk_1 FOREIGN KEY (Produk_ID) REFERENCES produkfrp(Produk_ID) ON DELETE SET NULL ON UPDATE CASCADE";
            @mysqli_query($koneksi, $addFK);
        }
    }
    
    // Validasi User_ID - pastikan ada di tabel users
    $validUserId = null;
    if ($userId !== null && $userId > 0) {
        // Cek apakah User_ID ada di tabel users
        $checkUserStmt = mysqli_prepare($koneksi, "SELECT User_ID FROM users WHERE User_ID = ? LIMIT 1");
        if ($checkUserStmt) {
            mysqli_stmt_bind_param($checkUserStmt, 'i', $userId);
            mysqli_stmt_execute($checkUserStmt);
            $checkResult = mysqli_stmt_get_result($checkUserStmt);
            if ($checkResult && mysqli_num_rows($checkResult) > 0) {
                $validUserId = $userId;
            }
            mysqli_stmt_close($checkUserStmt);
        }
    }
    
    // Jika User_ID tidak valid, ambil User_ID pertama yang ada
    if ($validUserId === null) {
        $getFirstUser = @mysqli_query($koneksi, "SELECT User_ID FROM users LIMIT 1");
        if ($getFirstUser && mysqli_num_rows($getFirstUser) > 0) {
            $firstUserRow = mysqli_fetch_assoc($getFirstUser);
            $validUserId = intval($firstUserRow['User_ID'] ?? 0);
        }
    }
    
    // Insert history hanya jika ada User_ID yang valid
    if ($validUserId !== null && $validUserId > 0) {
        // Untuk semua operasi, gunakan Produk_ID yang valid
        // Untuk operasi hapus, history diinsert SEBELUM delete, jadi Produk_ID masih valid
        // Setelah produk dihapus, Produk_ID akan menjadi NULL karena ON DELETE SET NULL, tapi history tetap ada
        $stmt = mysqli_prepare($koneksi, "INSERT INTO historyprodukfrp (Produk_ID, User_ID, Aktivitas, Perubahan) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'iiss', $produkId, $validUserId, $aktivitas, $perubahan);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

// Ambil User_ID dari session atau ambil User_ID pertama yang ada di tabel users
$currentUserId = null;
if (isset($_SESSION['user_id'])) {
    $sessionUserId = intval($_SESSION['user_id']);
    // Validasi apakah User_ID dari session ada di tabel users
    $checkSessionUser = mysqli_prepare($koneksi, "SELECT User_ID FROM users WHERE User_ID = ? LIMIT 1");
    if ($checkSessionUser) {
        mysqli_stmt_bind_param($checkSessionUser, 'i', $sessionUserId);
        mysqli_stmt_execute($checkSessionUser);
        $sessionResult = mysqli_stmt_get_result($checkSessionUser);
        if ($sessionResult && mysqli_num_rows($sessionResult) > 0) {
            $currentUserId = $sessionUserId;
        }
        mysqli_stmt_close($checkSessionUser);
    }
}

// Jika tidak ada dari session atau tidak valid, ambil User_ID pertama yang ada
if ($currentUserId === null) {
    $userIdQuery = @mysqli_query($koneksi, "SELECT User_ID FROM users LIMIT 1");
    if ($userIdQuery && mysqli_num_rows($userIdQuery) > 0) {
        $userIdRow = mysqli_fetch_assoc($userIdQuery);
        $currentUserId = intval($userIdRow['User_ID'] ?? null);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnSimpanProduk'])) {
    $KategoriFRP_ID = isset($_POST['KategoriFRP_ID']) ? intval($_POST['KategoriFRP_ID']) : 0;
    $namaProduk = isset($_POST['namaProduk']) ? trim($_POST['namaProduk']) : '';
    $tanggalProduksi = isset($_POST['tanggalProduksi']) ? trim($_POST['tanggalProduksi']) : '';
    $spesifikasi = isset($_POST['spesifikasi']) ? trim($_POST['spesifikasi']) : '';
    $satuan = isset($_POST['satuan']) ? trim($_POST['satuan']) : '';
    $unit = isset($_POST['unit']) ? intval($_POST['unit']) : 0;
    $harga = isset($_POST['harga']) ? intval($_POST['harga']) : 0;

    if ($KategoriFRP_ID <= 0 || $namaProduk === '' || $tanggalProduksi === '' || $spesifikasi === '' || $satuan === '' || $unit <= 0 || $harga <= 0) {
        echo "<script>alert('Semua field harus diisi!');window.location='ProdukFRP.php';</script>";
        exit;
    }

    // Cek apakah nama produk sudah ada
    $checkNamaStmt = mysqli_prepare($koneksi, "SELECT Produk_ID FROM produkfrp WHERE namaProduk = ? LIMIT 1");
    if ($checkNamaStmt) {
        mysqli_stmt_bind_param($checkNamaStmt, 's', $namaProduk);
        mysqli_stmt_execute($checkNamaStmt);
        $checkNamaResult = mysqli_stmt_get_result($checkNamaStmt);
        if ($checkNamaResult && mysqli_num_rows($checkNamaResult) > 0) {
            mysqli_stmt_close($checkNamaStmt);
            echo "<script>alert('Nama produk sudah ada!');window.location='ProdukFRP.php';</script>";
            exit;
        }
        mysqli_stmt_close($checkNamaStmt);
    }

    $stmt = mysqli_prepare($koneksi, "INSERT INTO produkfrp (KategoriFRP_ID, namaProduk, tanggalProduksi, spesifikasi, satuan, unit, harga) VALUES (?, ?, ?, ?, ?, ?, ?)");

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'issssii', $KategoriFRP_ID, $namaProduk, $tanggalProduksi, $spesifikasi, $satuan, $unit, $harga);

        if (mysqli_stmt_execute($stmt)) {
            $produkId = mysqli_insert_id($koneksi);
            mysqli_stmt_close($stmt);
            
            // Insert history untuk tambah produk
            insertHistory($koneksi, $produkId, $currentUserId, 'Tambah Produk', 'Produk baru: ' . $namaProduk);
            
            echo "<script>alert('Produk berhasil ditambahkan');window.location='ProdukFRP.php';</script>";
            exit;
        }

        mysqli_stmt_close($stmt);
    }

    echo "<script>alert('Terjadi kesalahan saat menambahkan produk. Silakan coba lagi.');window.location='ProdukFRP.php';</script>";
    exit;
}

// ============================================
// PROSES EDIT PRODUK FRP
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnUpdateProduk'])) {
    $produkId = isset($_POST['produkId']) ? intval($_POST['produkId']) : 0;
    $KategoriFRP_ID = isset($_POST['KategoriFRP_ID']) ? intval($_POST['KategoriFRP_ID']) : 0;
    $namaProduk = isset($_POST['namaProduk']) ? trim($_POST['namaProduk']) : '';
    $tanggalProduksi = isset($_POST['tanggalProduksi']) ? trim($_POST['tanggalProduksi']) : '';
    $spesifikasi = isset($_POST['spesifikasi']) ? trim($_POST['spesifikasi']) : '';
    $satuan = isset($_POST['satuan']) ? trim($_POST['satuan']) : '';
    $unit = isset($_POST['unit']) ? intval($_POST['unit']) : 0;
    $harga = isset($_POST['harga']) ? intval($_POST['harga']) : 0;

    if ($produkId <= 0 || $KategoriFRP_ID <= 0 || $namaProduk === '' || $tanggalProduksi === '' || $spesifikasi === '' || $satuan === '' || $unit <= 0 || $harga <= 0) {
        echo "<script>alert('Semua field harus diisi!');window.location='ProdukFRP.php';</script>";
        exit;
    }

    // Ambil data lama untuk perbandingan (SEBELUM update) - ambil semua field
    $oldDataStmt = mysqli_prepare($koneksi, "SELECT p.KategoriFRP_ID, p.namaProduk, p.tanggalProduksi, p.spesifikasi, p.satuan, p.unit, p.harga, k.namaKategoriFRP as namaKategori FROM produkfrp p LEFT JOIN kategoriprodukfrp k ON p.KategoriFRP_ID = k.KategoriFRP_ID WHERE p.Produk_ID = ?");
    $oldKategoriId = 0;
    $oldNamaKategori = '';
    $oldNamaProduk = '';
    $oldTanggalProduksi = '';
    $oldSpesifikasi = '';
    $oldSatuan = '';
    $oldUnit = 0;
    $oldHarga = 0;
    if ($oldDataStmt) {
        mysqli_stmt_bind_param($oldDataStmt, 'i', $produkId);
        mysqli_stmt_execute($oldDataStmt);
        $oldDataResult = mysqli_stmt_get_result($oldDataStmt);
        if ($oldDataResult && mysqli_num_rows($oldDataResult) > 0) {
            $oldData = mysqli_fetch_assoc($oldDataResult);
            $oldKategoriId = intval($oldData['KategoriFRP_ID'] ?? 0);
            $oldNamaKategori = trim($oldData['namaKategori'] ?? '');
            $oldNamaProduk = trim($oldData['namaProduk'] ?? '');
            $oldTanggalProduksi = trim($oldData['tanggalProduksi'] ?? '');
            $oldSpesifikasi = trim($oldData['spesifikasi'] ?? '');
            $oldSatuan = trim($oldData['satuan'] ?? '');
            $oldUnit = intval($oldData['unit'] ?? 0);
            $oldHarga = intval($oldData['harga'] ?? 0);
        }
        mysqli_stmt_close($oldDataStmt);
    }

    // Cek apakah nama produk sudah ada (kecuali produk yang sedang diupdate)
    if ($oldNamaProduk !== $namaProduk) {
        $checkNamaStmt = mysqli_prepare($koneksi, "SELECT Produk_ID FROM produkfrp WHERE namaProduk = ? AND Produk_ID != ? LIMIT 1");
        if ($checkNamaStmt) {
            mysqli_stmt_bind_param($checkNamaStmt, 'si', $namaProduk, $produkId);
            mysqli_stmt_execute($checkNamaStmt);
            $checkNamaResult = mysqli_stmt_get_result($checkNamaStmt);
            if ($checkNamaResult && mysqli_num_rows($checkNamaResult) > 0) {
                mysqli_stmt_close($checkNamaStmt);
                echo "<script>alert('Nama produk sudah ada!');window.location='ProdukFRP.php';</script>";
                exit;
            }
            mysqli_stmt_close($checkNamaStmt);
        }
    }

    $stmt = mysqli_prepare($koneksi, "UPDATE produkfrp SET KategoriFRP_ID = ?, namaProduk = ?, tanggalProduksi = ?, spesifikasi = ?, satuan = ?, unit = ?, harga = ? WHERE Produk_ID = ?");

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'issssiii', $KategoriFRP_ID, $namaProduk, $tanggalProduksi, $spesifikasi, $satuan, $unit, $harga, $produkId);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            
            // Ambil nama kategori baru untuk perbandingan
            $newNamaKategori = '';
            if ($KategoriFRP_ID > 0) {
                $newKategoriStmt = mysqli_prepare($koneksi, "SELECT namaKategoriFRP FROM kategoriprodukfrp WHERE KategoriFRP_ID = ?");
                if ($newKategoriStmt) {
                    mysqli_stmt_bind_param($newKategoriStmt, 'i', $KategoriFRP_ID);
                    mysqli_stmt_execute($newKategoriStmt);
                    $newKategoriResult = mysqli_stmt_get_result($newKategoriStmt);
                    if ($newKategoriResult && mysqli_num_rows($newKategoriResult) > 0) {
                        $newKategoriData = mysqli_fetch_assoc($newKategoriResult);
                        $newNamaKategori = $newKategoriData['namaKategoriFRP'] ?? '';
                    }
                    mysqli_stmt_close($newKategoriStmt);
                }
            }
            
            // Kumpulkan semua perubahan
            $perubahanList = [];
            
            // Cek perubahan kategori
            if ($oldKategoriId !== $KategoriFRP_ID) {
                $perubahanList[] = "Kategori: $oldNamaKategori → $newNamaKategori";
            }
            
            // Cek perubahan nama produk (pastikan perbandingan dengan trim)
            $oldNamaProdukTrimmed = trim($oldNamaProduk);
            $namaProdukTrimmed = trim($namaProduk);
            if ($oldNamaProdukTrimmed !== $namaProdukTrimmed) {
                $perubahanList[] = "Nama Produk: $oldNamaProdukTrimmed → $namaProdukTrimmed";
            }
            
            // Cek perubahan tanggal produksi (pastikan perbandingan dengan trim)
            $oldTanggalProduksiTrimmed = trim($oldTanggalProduksi);
            $tanggalProduksiTrimmed = trim($tanggalProduksi);
            if ($oldTanggalProduksiTrimmed !== $tanggalProduksiTrimmed) {
                $perubahanList[] = "Tanggal Produksi: $oldTanggalProduksiTrimmed → $tanggalProduksiTrimmed";
            }
            
            // Cek perubahan spesifikasi (pastikan perbandingan dengan trim dan normalisasi)
            $oldSpesifikasiTrimmed = trim($oldSpesifikasi);
            $spesifikasiTrimmed = trim($spesifikasi);
            // Normalisasi: hapus whitespace berlebih dan bandingkan
            $oldSpesifikasiNormalized = preg_replace('/\s+/', ' ', $oldSpesifikasiTrimmed);
            $spesifikasiNormalized = preg_replace('/\s+/', ' ', $spesifikasiTrimmed);
            if ($oldSpesifikasiNormalized !== $spesifikasiNormalized) {
                $perubahanList[] = "Spesifikasi: $oldSpesifikasiNormalized → $spesifikasiNormalized";
            }
            
            // Cek perubahan satuan (pastikan perbandingan dengan trim)
            $oldSatuanTrimmed = trim($oldSatuan);
            $satuanTrimmed = trim($satuan);
            if ($oldSatuanTrimmed !== $satuanTrimmed) {
                $perubahanList[] = "Satuan: $oldSatuanTrimmed → $satuanTrimmed";
            }
            
            // Cek perubahan unit
            if ($oldUnit != $unit) {
                $perubahanList[] = "Unit: $oldUnit → $unit";
            }
            
            // Cek perubahan harga
            if ($oldHarga != $harga) {
                $perubahanList[] = "Harga: Rp " . number_format($oldHarga, 0, ',', '.') . " → Rp " . number_format($harga, 0, ',', '.');
            }
            
            // Jika ada perubahan, catat ke history
            if (!empty($perubahanList)) {
                $perubahanText = implode('; ', $perubahanList);
                $aktivitas = 'Update Produk';
                
                insertHistory($koneksi, $produkId, $currentUserId, $aktivitas, $perubahanText);
            }
            
            echo "<script>alert('Produk berhasil diupdate');window.location='ProdukFRP.php';</script>";
            exit;
        } else {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            echo "<script>alert('Terjadi kesalahan saat mengupdate data: " . addslashes($error) . "');window.location='ProdukFRP.php';</script>";
            exit;
        }
    } else {
        $error = mysqli_error($koneksi);
        echo "<script>alert('Terjadi kesalahan saat menyiapkan query: " . addslashes($error) . "');window.location='ProdukFRP.php';</script>";
        exit;
    }
}

// ============================================
// PROSES HAPUS PRODUK FRP
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnDeleteProduk'])) {
    $produkId = isset($_POST['produkId']) ? intval($_POST['produkId']) : 0;
    
    if ($produkId <= 0) {
        echo "<script>alert('ID produk tidak valid');window.location='ProdukFRP.php';</script>";
        exit;
    }
    
    // Ambil nama produk sebelum dihapus untuk history
    $namaProdukStmt = mysqli_prepare($koneksi, "SELECT namaProduk FROM produkfrp WHERE Produk_ID = ?");
    $namaProdukHapus = '';
    if ($namaProdukStmt) {
        mysqli_stmt_bind_param($namaProdukStmt, 'i', $produkId);
        mysqli_stmt_execute($namaProdukStmt);
        $namaProdukResult = mysqli_stmt_get_result($namaProdukStmt);
        if ($namaProdukResult && mysqli_num_rows($namaProdukResult) > 0) {
            $namaProdukData = mysqli_fetch_assoc($namaProdukResult);
            $namaProdukHapus = $namaProdukData['namaProduk'] ?? '';
        }
        mysqli_stmt_close($namaProdukStmt);
    }
    
    // Insert history SEBELUM menghapus produk (agar Produk_ID masih valid)
    insertHistory($koneksi, $produkId, $currentUserId, 'Hapus Produk', 'Produk dihapus: ' . $namaProdukHapus);
    
    $deleteStmt = mysqli_prepare($koneksi, "DELETE FROM produkfrp WHERE Produk_ID = ?");
    
    if ($deleteStmt) {
        mysqli_stmt_bind_param($deleteStmt, 'i', $produkId);
        
        if (mysqli_stmt_execute($deleteStmt)) {
            mysqli_stmt_close($deleteStmt);
            
            echo "<script>alert('Produk berhasil dihapus');window.location='ProdukFRP.php';</script>";
            exit;
        } else {
            $error = mysqli_stmt_error($deleteStmt);
            mysqli_stmt_close($deleteStmt);
            echo "<script>alert('Terjadi kesalahan saat menghapus data: " . addslashes($error) . "');window.location='ProdukFRP.php';</script>";
            exit;
        }
    } else {
        $error = mysqli_error($koneksi);
        echo "<script>alert('Terjadi kesalahan saat menyiapkan query: " . addslashes($error) . "');window.location='ProdukFRP.php';</script>";
        exit;
    }
}

// ============================================
// PROSES UPDATE UNIT (INCREMENT/DECREMENT)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnUpdateUnit'])) {
    $produkId = isset($_POST['produkId']) ? intval($_POST['produkId']) : 0;
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($produkId <= 0) {
        header('Location: ProdukFRP.php');
        exit;
    }
    
    // Ambil unit saat ini
    $currentUnitStmt = mysqli_prepare($koneksi, "SELECT unit FROM produkfrp WHERE Produk_ID = ?");
    if (!$currentUnitStmt) {
        header('Location: ProdukFRP.php');
        exit;
    }
    
    mysqli_stmt_bind_param($currentUnitStmt, 'i', $produkId);
    mysqli_stmt_execute($currentUnitStmt);
    $currentUnitResult = mysqli_stmt_get_result($currentUnitStmt);
    
    if (!$currentUnitResult || mysqli_num_rows($currentUnitResult) == 0) {
        mysqli_stmt_close($currentUnitStmt);
        header('Location: ProdukFRP.php');
        exit;
    }
    
    $currentData = mysqli_fetch_assoc($currentUnitResult);
    $currentUnit = intval($currentData['unit']);
    mysqli_stmt_close($currentUnitStmt);
    
    // Hitung unit baru
    $newUnit = $currentUnit;
    $aktivitas = '';
    if ($action === 'increment') {
        $newUnit = $currentUnit + 1;
        $aktivitas = 'Tambah Unit';
    } else if ($action === 'decrement') {
        $newUnit = max(0, $currentUnit - 1);
        $aktivitas = 'Kurangi Unit';
    }
    
    // Update unit
    $updateStmt = mysqli_prepare($koneksi, "UPDATE produkfrp SET unit = ? WHERE Produk_ID = ?");
    
    if ($updateStmt) {
        mysqli_stmt_bind_param($updateStmt, 'ii', $newUnit, $produkId);
        
        if (mysqli_stmt_execute($updateStmt)) {
            mysqli_stmt_close($updateStmt);
            
            // Insert history untuk perubahan Unit
            if (!empty($aktivitas)) {
                $perubahan = "Unit: $currentUnit → $newUnit";
                insertHistory($koneksi, $produkId, $currentUserId, $aktivitas, $perubahan);
            }
            
            header('Location: ProdukFRP.php');
            exit;
        } else {
            mysqli_stmt_close($updateStmt);
            header('Location: ProdukFRP.php');
            exit;
        }
    } else {
        header('Location: ProdukFRP.php');
        exit;
    }
}
?>

<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Produk FRP - Biofilter Mandiri Fibertech</title>
    <!-- Bootstrap CSS -->
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
      integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
      crossorigin="anonymous"
    />
    <!-- Icons (Bootstrap Icons) -->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
    />
    <!-- Custom CSS -->
    <link rel="stylesheet" href="ProdukFRP.css" />
    <style>
      /* Custom CSS untuk membuat semua header kolom sejajar */
      #produkTable th {
        text-align: center !important;
        vertical-align: middle !important;
      }

      /* Center align untuk semua kolom data agar sejajar dengan header */
      #produkTable td {
        text-align: center !important;
        vertical-align: middle !important;
      }

      /* Seragamkan padding untuk semua kolom agar jarak sejajar */
      #produkTable th,
      #produkTable td {
        padding: 0.75rem 1rem !important;
      }

      /* Custom CSS untuk kolom Unit agar unit-counter horizontal */
      #produkTable td:nth-child(7) {
        vertical-align: middle !important;
      }

      #produkTable td:nth-child(7) .unit-counter {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 0.75rem !important;
        width: 100% !important;
        flex-wrap: nowrap !important;
      }

      #produkTable td:nth-child(7) .unit-counter form {
        display: inline-flex !important;
        align-items: center !important;
        margin: 0 !important;
        padding: 0 !important;
        flex-shrink: 0 !important;
      }

      #produkTable td:nth-child(7) .unit-counter .btn {
        width: 20px !important;
        height: 20px !important;
        padding: 0 !important;
        margin: 0 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-weight: 900 !important;
        font-size: 0.9rem !important;
        line-height: 1 !important;
        border-radius: 50% !important;
        flex-shrink: 0 !important;
        vertical-align: middle !important;
      }

      #produkTable td:nth-child(7) .unit-counter .unit-value {
        min-width: 60px !important;
        text-align: center !important;
        padding: 0.25rem 0.75rem !important;
        margin: 0 !important;
        background-color: white !important;
        border: 1px solid #dee2e6 !important;
        border-radius: 0.25rem !important;
        font-weight: 500 !important;
        font-size: 0.875rem !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        height: 20px !important;
        flex-shrink: 0 !important;
        vertical-align: middle !important;
      }
    </style>
    <style>
      /* Page Container */
      .page-container {
        max-width: 1600px;
        margin: 0 auto;
        width: 100%;
      }
    </style>
  </head>
  <body>
    <!-- Page Container -->
    <div class="page-container">
      <!-- Top Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top shadow-sm">
      <div class="container-fluid">
        <a class="navbar-brand fw-semibold d-flex align-items-center fs-4" href="dashboardpemilik.php">
          Biofilter Mandiri Fibertech
        </a>
        <button
          class="navbar-toggler"
          type="button"
          data-bs-toggle="collapse"
          data-bs-target="#topNavbar"
          aria-controls="topNavbar"
          aria-expanded="false"
          aria-label="Toggle navigation"
        >
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="topNavbar">
          <ul class="navbar-nav ms-auto align-items-lg-center">
            <li class="nav-item dropdown">
              <a
                class="nav-link dropdown-toggle d-flex align-items-center"
                href="#"
                role="button"
                data-bs-toggle="dropdown"
                aria-expanded="false"
              >
                <img
                  src="https://i.pravatar.cc/40"
                  class="rounded-circle me-2"
                  alt="User"
                  width="32"
                  height="32"
                />
                <span><?= $currentUsername ?></span>
              </a>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="login.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
              </ul>
            </li>
          </ul>
        </div>
      </div>
    </nav>

    <!-- Layout -->
    <div class="container-fluid">
      <div class="row flex-nowrap">
        <!-- Sidebar -->
        <aside class="col-auto col-md-3 col-xl-2 px-sm-2 px-0 bg-body-tertiary border-end min-vh-100 sidebar">
          <div class="d-flex flex-column align-items-sm-start px-3 pt-3 text-dark">
            <ul class="nav nav-pills flex-column w-100" id="sidebarMenu">
              <!-- Produk FRP Section -->
              <li class="nav-item">
                <a class="nav-link link-dark d-flex align-items-center gap-2" data-bs-toggle="collapse" href="#produkFRP" role="button" aria-expanded="false" aria-controls="produkFRP">
                  <i class="bi bi-box-seam"></i>
                  Produk FRP
                  <i class="bi bi-chevron-down ms-auto"></i>
                </a>
                <div class="collapse" id="produkFRP">
                  <ul class="nav nav-pills flex-column ms-3 mt-2">
                    <li class="nav-item">
                      <a href="ProdukFRP.php" class="nav-link link-dark d-flex align-items-center gap-2">
                        <i class="bi bi-list-ul"></i>
                        Detail Produk
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="KategoriFRP.php" class="nav-link link-dark d-flex align-items-center gap-2">
                        <i class="bi bi-tags"></i>
                        Kategori FRP
                      </a>
                    </li>

                    <li class="nav-item">
                      <a href="HistoryProdukFRP.php" class="nav-link link-dark d-flex align-items-center gap-2">
                        <i class="bi bi-calendar-check"></i>
                        History FRP
                      </a>
                    </li>
                  </ul>
                </div>
              </li>

              <!-- Bahan Baku Section -->
              <li class="nav-item">
                <a class="nav-link link-dark d-flex align-items-center gap-2" data-bs-toggle="collapse" href="#bahanBaku" role="button" aria-expanded="false" aria-controls="bahanBaku">
                  <i class="bi bi-layers"></i>
                  Bahan Baku
                  <i class="bi bi-chevron-down ms-auto"></i>
                </a>
                <div class="collapse" id="bahanBaku">
                  <ul class="nav nav-pills flex-column ms-3 mt-2">
                    <li class="nav-item">
                      <a href="BahanBaku.php" class="nav-link link-dark d-flex align-items-center gap-2">
                        <i class="bi bi-list-ul"></i>
                        Detail Bahan
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="KategoriBB.php" class="nav-link link-dark d-flex align-items-center gap-2">
                        <i class="bi bi-tags"></i>
                        Kategori Bahan
                      </a>
                    </li>

                    <li class="nav-item">
                      <a href="HistoryBahanBaku.php" class="nav-link link-dark d-flex align-items-center gap-2">
                        <i class="bi bi-calendar-check"></i>
                        History Bahan
                      </a>
                    </li>
                  </ul>
                </div>
              </li>

              <!-- Other Menu Items -->
              <li class="nav-item">
                <a href="DetailBahanBakuProdukFRP.php" class="nav-link link-dark d-flex align-items-center gap-2">
                  <i class="bi bi-link-45deg"></i>
                  Detail Bahan Baku & Produk
                </a>
              </li>
              <li class="nav-item">
                <a href="Suppliers.php" class="nav-link link-dark d-flex align-items-center gap-2">
                  <i class="bi bi-people"></i>
                  Suppliers
                </a>
              </li>
              <li class="nav-item">
                <a href="ROP&SS.php" class="nav-link link-dark d-flex align-items-center gap-2">
                  <i class="bi bi-clipboard-data"></i>
                  ROP & SS
                </a>
              </li>
              <li class="nav-item">
                <a href="Karyawan.php" class="nav-link link-dark d-flex align-items-center gap-2">
                  <i class="bi bi-person"></i>
                  Karyawan
                </a>
              </li>
            </ul>
          </div>
        </aside>

        <!-- Main Content -->
        <main class="col py-4">
          <!-- Page Header -->
          <div class="page-header">
            <h1 class="h4 mb-1">Produk FRP</h1>
          </div>

          <!-- Search Bar -->
          <div class="search-container">
            <div class="row">
              <div class="col-md-6">
                <div class="input-group">
                  <span class="input-group-text bg-body-tertiary border-end-0">
                    <i class="bi bi-search"></i>
                  </span>
                  <input type="text" class="form-control border-start-0" placeholder="Search" id="searchInput" />
                </div>
              </div>
              <div class="col-md-6 d-flex justify-content-end align-items-center">
                <button class="btn btn-outline-dark" data-bs-toggle="modal" data-bs-target="#modalTambahProduk">
                  <i class="bi bi-plus-circle me-2"></i>Tambah Produk
                </button>
              </div>
            </div>
          </div>

          <!-- Data Table -->
          <div class="table-container">
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="produkTable">
                  <thead class="table-light">
                    <tr>
                      <th>No</th>
                      <th>Nama Produk</th>
                      <th>KategoriFRP</th>
                      <th>Tanggal Produksi</th>
                      <th>Spesifikasi</th>
                      <th>Satuan</th>
                      <th>Unit</th>
                      <th>Harga</th>
                      <th>Opsi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    // Cek apakah tabel ada dan ambil struktur kolom
                    $columns = [];
                    $result = @mysqli_query($koneksi, "SHOW COLUMNS FROM produkfrp");
                    if ($result) {
                        while ($col = mysqli_fetch_assoc($result)) {
                            $columns[] = $col['Field'];
                        }
                    }
                    
                    // Tentukan nama kolom foreign key - coba beberapa variasi nama
                    $fkColumn = null;
                    $possibleFKNames = ['KategoriFRP_ID', 'kategoriFRP_id', 'idKategoriProdukFRP', 'kategoriFRPId', 'kategoriFRP'];
                    foreach ($possibleFKNames as $name) {
                        if (in_array($name, $columns)) {
                            $fkColumn = $name;
                            break;
                        }
                    }
                    
                    // Query dengan atau tanpa JOIN tergantung apakah FK ada
                    $q = false;
                    if ($fkColumn && count($columns) > 0) {
                        $q = @mysqli_query($koneksi, "SELECT p.*, k.namaKategoriFRP FROM produkfrp p 
                                LEFT JOIN kategoriprodukfrp k ON p.$fkColumn = k.KategoriFRP_ID 
                                ORDER BY p.Produk_ID ASC");
                    } else if (count($columns) > 0) {
                        // Jika kolom FK belum ada tapi tabel ada, ambil data tanpa JOIN
                        $q = @mysqli_query($koneksi, "SELECT * FROM produkfrp ORDER BY idProdukFRP ASC");
                    }
                    
                    if ($q && mysqli_num_rows($q) > 0) {
                        $no = 1;
                        while($row = mysqli_fetch_assoc($q)){
                    ?>
                    <tr>
                      <td><?= $no++ ?></td>
                      <td><?= $row['namaProduk'] ?></td>
                      <td><?= isset($row['namaKategoriFRP']) ? $row['namaKategoriFRP'] : '-' ?></td>
                      <td><?= date('d/m/Y', strtotime($row['tanggalProduksi'])) ?></td>
                      <td><?= $row['spesifikasi'] ?></td>
                      <td><?= $row['satuan'] ?></td>
                      <td style="text-align: center;">
                        <div class="unit-counter">
                          <form method="POST" style="display: inline-block; margin: 0; padding: 0;">
                            <input type="hidden" name="produkId" value="<?= $row['Produk_ID'] ?>">
                            <input type="hidden" name="action" value="increment">
                            <button type="submit" name="btnUpdateUnit" class="btn btn-success btn-sm rounded-circle">+</button>
                          </form>
                          <span class="unit-value"><?= $row['unit'] ?></span>
                          <form method="POST" style="display: inline-block; margin: 0; padding: 0;">
                            <input type="hidden" name="produkId" value="<?= $row['Produk_ID'] ?>">
                            <input type="hidden" name="action" value="decrement">
                            <button type="submit" name="btnUpdateUnit" class="btn btn-danger btn-sm rounded-circle">-</button>
                          </form>
                        </div>
                      </td>
                      <td>Rp <?= number_format($row['harga'], 0, ',', '.') ?></td>
                      <td>
                        <div class="btn-group btn-group-sm">
                          <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditProduk" onclick="editProduk(<?= $row['Produk_ID'] ?>, <?= $row['KategoriFRP_ID'] ?>, '<?= htmlspecialchars(addslashes($row['namaProduk'])) ?>', '<?= date('Y-m-d', strtotime($row['tanggalProduksi'])) ?>', '<?= htmlspecialchars(addslashes($row['spesifikasi'])) ?>', '<?= htmlspecialchars(addslashes($row['satuan'])) ?>', <?= $row['unit'] ?>, <?= $row['harga'] ?>)">
                            <i class="bi bi-pencil"></i>
                          </button>
                          <button class="btn btn-outline-danger" onclick="confirmDelete(<?= $row['Produk_ID'] ?>)">
                            <i class="bi bi-trash"></i>
                          </button>
                        </div>
                      </td>
                    </tr>
                    <?php 
                        }
                    } else {
                        // Tampilkan pesan jika tidak ada data atau tabel belum ada
                        echo '<tr><td colspan="9" class="text-center">Belum ada data produk atau tabel belum dibuat.</td></tr>';
                    }
                    ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </main>
      </div>
    </div>

    <!-- Modal: Tambah Produk -->
    <div class="modal fade" id="modalTambahProduk" tabindex="-1" aria-labelledby="modalTambahProdukLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h1 class="modal-title fs-5" id="modalTambahProdukLabel">Tambah Produk FRP</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form id="formTambahProduk" method="POST">
            <div class="modal-body">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Kategori FRP</label>
                  <select class="form-select" name="KategoriFRP_ID" required>
                    <option value="">Pilih Kategori</option>
                    <?php
                    $kategoriQuery = mysqli_query($koneksi, "SELECT * FROM kategoriprodukfrp ORDER BY namaKategoriFRP");
                    while($kat = mysqli_fetch_assoc($kategoriQuery)){
                      echo '<option value="'.$kat['KategoriFRP_ID'].'">'.$kat['namaKategoriFRP'].'</option>';
                    }
                    ?>
                  </select>
                </div>
                <div class="col-12">
                  <label class="form-label">Nama Produk</label>
                  <input type="text" class="form-control" name="namaProduk" placeholder="Nama produk" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Tanggal Produksi</label>
                  <input type="date" class="form-control" name="tanggalProduksi" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Spesifikasi</label>
                  <input type="text" class="form-control" name="spesifikasi" placeholder="Contoh: 12000" required />
                </div>
                <div class="col-md-4">
                  <label class="form-label">Satuan</label>
                  <input type="text" class="form-control" name="satuan" placeholder="Contoh: m3, pcs, unit" required />
                </div>
                <div class="col-md-4">
                  <label class="form-label">Unit</label>
                  <input type="number" class="form-control" name="unit" min="1" value="1" required />
                </div>
                <div class="col-md-4">
                  <label class="form-label">Harga</label>
                  <input type="text" class="form-control" name="harga" placeholder="10000000" pattern="[0-9]+" title="Hanya angka yang diperbolehkan" required />
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
              <button type="submit" name="btnSimpanProduk" class="btn btn-primary">Simpan</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modal: Edit Produk -->
    <div class="modal fade" id="modalEditProduk" tabindex="-1" aria-labelledby="modalEditProdukLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h1 class="modal-title fs-5" id="modalEditProdukLabel">Edit Produk FRP</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form method="POST" action="">
            <div class="modal-body">
              <input type="hidden" name="produkId" id="editProdukId" />
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Kategori FRP</label>
                  <select class="form-select" name="KategoriFRP_ID" id="editKategoriFRP" required>
                    <option value="">Pilih Kategori</option>
                    <?php
                    $kategoriQuery = mysqli_query($koneksi, "SELECT * FROM kategoriprodukfrp ORDER BY namaKategoriFRP");
                    while($kat = mysqli_fetch_assoc($kategoriQuery)){
                      echo '<option value="'.$kat['KategoriFRP_ID'].'">'.$kat['namaKategoriFRP'].'</option>';
                    }
                    ?>
                  </select>
                </div>
                <div class="col-12">
                  <label class="form-label">Nama Produk</label>
                  <input type="text" class="form-control" name="namaProduk" id="editNamaProduk" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Tanggal Produksi</label>
                  <input type="date" class="form-control" name="tanggalProduksi" id="editTanggalProduksi" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Spesifikasi</label>
                  <input type="text" class="form-control" name="spesifikasi" id="editSpesifikasi" required />
                </div>
                <div class="col-md-4">
                  <label class="form-label">Satuan</label>
                  <input type="text" class="form-control" name="satuan" id="editSatuan" placeholder="Contoh: m3, pcs, unit" required />
                </div>
                <div class="col-md-4">
                  <label class="form-label">Unit</label>
                  <input type="number" class="form-control" name="unit" id="editUnit" min="1" required />
                </div>
                <div class="col-md-4">
                  <label class="form-label">Harga</label>
                  <input type="text" class="form-control" name="harga" id="editHarga" placeholder="10000000" pattern="[0-9]+" title="Hanya angka yang diperbolehkan" required />
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
              <button type="submit" name="btnUpdateProduk" class="btn btn-primary">Update</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Bootstrap JS -->
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
      crossorigin="anonymous"
    ></script>
    <!-- Custom JS -->
    <script>
      // Toggle chevron icon untuk menu Produk FRP
      document.addEventListener('DOMContentLoaded', function() {
        // Fungsi Search untuk memfilter tabel
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
          searchInput.addEventListener('input', function() {
            const filter = this.value.toLowerCase();
            const rows = document.querySelectorAll('#produkTable tbody tr');
            rows.forEach(row => {
              // Skip baris dengan colspan (pesan "Belum ada data" atau "Tidak ada hasil")
              if (row.querySelector('td[colspan]')) {
                row.style.display = 'none';
                return;
              }
              const text = row.textContent.toLowerCase();
              row.style.display = text.includes(filter) ? '' : 'none';
            });
          });
        }
        
        const produkFRPToggle = document.querySelector('a[href="#produkFRP"]');
        const produkFRPCollapse = document.getElementById('produkFRP');
        
        if (produkFRPToggle && produkFRPCollapse) {
          const produkFRPChevron = produkFRPToggle.querySelector('.bi-chevron-down, .bi-chevron-up');
          
          produkFRPCollapse.addEventListener('show.bs.collapse', function() {
            if (produkFRPChevron) {
              produkFRPChevron.classList.remove('bi-chevron-down');
              produkFRPChevron.classList.add('bi-chevron-up');
            }
            produkFRPToggle.setAttribute('aria-expanded', 'true');
          });
          
          produkFRPCollapse.addEventListener('hide.bs.collapse', function() {
            if (produkFRPChevron) {
              produkFRPChevron.classList.remove('bi-chevron-up');
              produkFRPChevron.classList.add('bi-chevron-down');
            }
            produkFRPToggle.setAttribute('aria-expanded', 'false');
          });
        }
      });
      
      // Fungsi untuk populate modal edit
      function editProduk(id, kategoriId, namaProduk, tanggalProduksi, spesifikasi, satuan, unit, harga) {
        document.getElementById('editProdukId').value = id;
        document.getElementById('editKategoriFRP').value = kategoriId;
        document.getElementById('editNamaProduk').value = namaProduk;
        document.getElementById('editTanggalProduksi').value = tanggalProduksi;
        document.getElementById('editSpesifikasi').value = spesifikasi;
        document.getElementById('editSatuan').value = satuan;
        document.getElementById('editUnit').value = unit;
        document.getElementById('editHarga').value = harga;
      }
      
      // Fungsi untuk konfirmasi hapus
      function confirmDelete(produkId) {
        if (confirm('Apakah Anda yakin ingin menghapus produk ini?')) {
          const form = document.createElement('form');
          form.method = 'POST';
          form.action = '';
          
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = 'btnDeleteProduk';
          input.value = '1';
          form.appendChild(input);
          
          const inputId = document.createElement('input');
          inputId.type = 'hidden';
          inputId.name = 'produkId';
          inputId.value = produkId;
          form.appendChild(inputId);
          
          document.body.appendChild(form);
          form.submit();
        }
      }
    </script>
    </div>
  </body>
</html>

