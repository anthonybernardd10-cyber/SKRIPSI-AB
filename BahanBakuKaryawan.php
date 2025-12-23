<?php
session_start();
include "koneksi.php";

// Ambil username dari session karyawan atau database
$currentUsername = 'User';
if (isset($_SESSION['karyawan_username'])) {
    $currentUsername = $_SESSION['karyawan_username'];
} else {
    // Jika tidak ada session, ambil username pertama dengan role karyawan dari database
    $userQuery = @mysqli_query($koneksi, "SELECT username FROM users WHERE role='karyawan' LIMIT 1");
    if ($userQuery && mysqli_num_rows($userQuery) > 0) {
        $userRow = mysqli_fetch_assoc($userQuery);
        $currentUsername = htmlspecialchars($userRow['username'] ?? 'User');
    }
}

// ============================================
// FUNGSI HELPER UNTUK HISTORY LOGGING
// ============================================
function insertHistory($koneksi, $bahanId, $userId, $aktivitas, $perubahan = '') {
    // Pastikan tabel historybahanbaku ada
    $checkTable = @mysqli_query($koneksi, "SHOW TABLES LIKE 'historybahanbaku'");
    if (!$checkTable || mysqli_num_rows($checkTable) == 0) {
        $createTableQuery = "CREATE TABLE IF NOT EXISTS historybahanbaku (
            HistoryBB_ID INT AUTO_INCREMENT PRIMARY KEY,
            BahanBaku_ID INT NULL,
            User_ID INT NOT NULL,
            Aktivitas VARCHAR(255) NOT NULL,
            Perubahan TEXT NOT NULL,
            Tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_bahan (BahanBaku_ID),
            INDEX idx_user (User_ID),
            FOREIGN KEY (BahanBaku_ID) REFERENCES bahanbaku(BahanBaku_ID) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        @mysqli_query($koneksi, $createTableQuery);
    } else {
        // Update kolom Aktivitas menjadi VARCHAR(255) jika masih ENUM
        $checkColumn = @mysqli_query($koneksi, "SHOW COLUMNS FROM historybahanbaku WHERE Field = 'Aktivitas'");
        if ($checkColumn && mysqli_num_rows($checkColumn) > 0) {
            $colInfo = mysqli_fetch_assoc($checkColumn);
            if (stripos($colInfo['Type'], 'enum') !== false) {
                $alterQuery = "ALTER TABLE historybahanbaku MODIFY COLUMN Aktivitas VARCHAR(255) NOT NULL";
                @mysqli_query($koneksi, $alterQuery);
            }
        }
        
        // Pastikan Perubahan dan Tanggal NOT NULL
        $alterPerubahan = "ALTER TABLE historybahanbaku MODIFY COLUMN Perubahan TEXT NOT NULL";
        @mysqli_query($koneksi, $alterPerubahan);
        
        $alterTanggal = "ALTER TABLE historybahanbaku MODIFY COLUMN Tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP";
        @mysqli_query($koneksi, $alterTanggal);
        
        // Pastikan BahanBaku_ID NULL (bisa NULL agar history tidak ikut terhapus saat bahan dihapus)
        // Cek apakah ada foreign key constraint
        $fkCheck = @mysqli_query($koneksi, "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'historybahanbaku' AND COLUMN_NAME = 'BahanBaku_ID' AND REFERENCED_TABLE_NAME IS NOT NULL");
        if ($fkCheck && mysqli_num_rows($fkCheck) > 0) {
            $fkRow = mysqli_fetch_assoc($fkCheck);
            $fkName = $fkRow['CONSTRAINT_NAME'] ?? 'historybahanbaku_ibfk_1';
            // Hapus foreign key constraint yang ada
            $dropFK = "ALTER TABLE historybahanbaku DROP FOREIGN KEY `$fkName`";
            @mysqli_query($koneksi, $dropFK);
        }
        
        // Ubah kolom BahanBaku_ID menjadi NULL (agar history tidak ikut terhapus saat bahan dihapus)
        $alterColumn = "ALTER TABLE historybahanbaku MODIFY COLUMN BahanBaku_ID INT NULL";
        @mysqli_query($koneksi, $alterColumn);
        
        // Pastikan kolom User_ID NOT NULL
        $alterUserColumn = "ALTER TABLE historybahanbaku MODIFY COLUMN User_ID INT NOT NULL";
        @mysqli_query($koneksi, $alterUserColumn);
        
        // Cek apakah foreign key sudah ada sebelum membuat ulang
        $fkExists = @mysqli_query($koneksi, "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'historybahanbaku' AND COLUMN_NAME = 'BahanBaku_ID' AND REFERENCED_TABLE_NAME = 'bahanbaku'");
        if (!$fkExists || mysqli_num_rows($fkExists) == 0) {
            // Buat ulang foreign key dengan ON DELETE SET NULL (agar history tidak ikut terhapus)
            $addFK = "ALTER TABLE historybahanbaku ADD CONSTRAINT historybahanbaku_ibfk_1 FOREIGN KEY (BahanBaku_ID) REFERENCES bahanbaku(BahanBaku_ID) ON DELETE SET NULL ON UPDATE CASCADE";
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
        // Untuk semua operasi, gunakan BahanBaku_ID yang valid
        // Untuk operasi hapus, history diinsert SEBELUM delete, jadi BahanBaku_ID masih valid
        // Setelah bahan dihapus, BahanBaku_ID akan menjadi NULL karena ON DELETE SET NULL, tapi history tetap ada
        $stmt = mysqli_prepare($koneksi, "INSERT INTO historybahanbaku (BahanBaku_ID, User_ID, Aktivitas, Perubahan) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'iiss', $bahanId, $validUserId, $aktivitas, $perubahan);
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
    
    // ============================================
// PROSES UPDATE STOK (INCREMENT/DECREMENT)
    // ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnUpdateStok'])) {
    $bahanId = isset($_POST['bahanId']) ? intval($_POST['bahanId']) : 0;
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($bahanId <= 0) {
        header('Location: BahanBakuKaryawan.php');
        exit;
    }
    
    // Ambil stok dan nama bahan saat ini
    $currentStokStmt = mysqli_prepare($koneksi, "SELECT stok, hargaPerSatuan, namaBahanBaku FROM bahanbaku WHERE BahanBaku_ID = ?");
    if (!$currentStokStmt) {
        header('Location: BahanBakuKaryawan.php');
        exit;
    }
    
    mysqli_stmt_bind_param($currentStokStmt, 'i', $bahanId);
    mysqli_stmt_execute($currentStokStmt);
    $currentStokResult = mysqli_stmt_get_result($currentStokStmt);
    
    if (!$currentStokResult || mysqli_num_rows($currentStokResult) == 0) {
        mysqli_stmt_close($currentStokStmt);
        header('Location: BahanBakuKaryawan.php');
        exit;
    }
    
    $currentData = mysqli_fetch_assoc($currentStokResult);
    $currentStok = intval($currentData['stok']);
    $hargaPerSatuan = floatval($currentData['hargaPerSatuan']);
    $namaBahan = htmlspecialchars($currentData['namaBahanBaku'] ?? '');
    mysqli_stmt_close($currentStokStmt);
    
    // Hitung stok baru - hanya decrement (karyawan hanya bisa mengurangi stok)
    $newStok = $currentStok;
    $aktivitas = '';
    if ($action === 'decrement') {
        $newStok = max(0, $currentStok - 1);
        $aktivitas = 'Kurangi Stok';
    } else {
        // Jika bukan decrement, redirect tanpa perubahan
        header('Location: BahanBakuKaryawan.php');
        exit;
    }
    
    // Hitung total harga baru
    $newTotalHarga = $newStok * $hargaPerSatuan;
    
    // Update stok dan total harga
    $updateStmt = mysqli_prepare($koneksi, "UPDATE bahanbaku SET stok = ?, totalHarga = ? WHERE BahanBaku_ID = ?");
    
    if ($updateStmt) {
        mysqli_stmt_bind_param($updateStmt, 'idi', $newStok, $newTotalHarga, $bahanId);
        
        if (mysqli_stmt_execute($updateStmt)) {
            mysqli_stmt_close($updateStmt);
            
            // Insert history untuk perubahan stok
            if (!empty($aktivitas)) {
                $perubahan = "Stok: $currentStok → $newStok";
                insertHistory($koneksi, $bahanId, $currentUserId, $aktivitas, $perubahan);
            }
            
            header('Location: BahanBakuKaryawan.php');
            exit;
        } else {
            mysqli_stmt_close($updateStmt);
            header('Location: BahanBakuKaryawan.php');
            exit;
        }
    } else {
        header('Location: BahanBakuKaryawan.php');
        exit;
    }
}


// ============================================
// AMBIL DATA UNTUK DROPDOWN
// ============================================
// Deteksi nama tabel kategori
$kategoriTable = 'kategoribahanbaku';
$kategoriIdColumn = 'KategoriBB_ID';
$kategoriColumnName = 'namaKategoriBB';
$possibleKategoriTables = ['kategoribahanbaku', 'kategoribb', 'kategori_bahan_baku', 'kategori_bb'];

$kategoriTableFound = false;
foreach ($possibleKategoriTables as $table) {
    $checkTable = @mysqli_query($koneksi, "SHOW TABLES LIKE '$table'");
    if ($checkTable && mysqli_num_rows($checkTable) > 0) {
        $kategoriTable = $table;
        $kategoriTableFound = true;
                        break;
                    }
                }

// Jika tabel tidak ditemukan, buat tabel
if (!$kategoriTableFound) {
    $createTable = @mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS kategoribahanbaku (
        KategoriBB_ID INT AUTO_INCREMENT PRIMARY KEY,
        namaKategoriBB VARCHAR(255) NOT NULL
    )");
    $kategoriTable = 'kategoribahanbaku';
}

// Ambil data kategori
$kategoriQuery = mysqli_query($koneksi, "SELECT KategoriBB_ID, namaKategoriBB FROM $kategoriTable ORDER BY namaKategoriBB");
$kategoriList = [];
if ($kategoriQuery) {
    while ($kat = mysqli_fetch_assoc($kategoriQuery)) {
        $kategoriList[] = $kat;
    }
}

// Ambil data supplier
$supplierQuery = mysqli_query($koneksi, "SELECT Supplier_ID, fullName FROM suppliers ORDER BY fullName");
$supplierList = [];
if ($supplierQuery) {
    while ($sup = mysqli_fetch_assoc($supplierQuery)) {
        $supplierList[] = $sup;
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Bahan Baku - Biofilter Mandiri Fibertech</title>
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
    <link rel="stylesheet" href="BahanBaku.css" />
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

      /* Custom CSS untuk kolom Stok */
      #produkTable th:nth-child(7),
      #produkTable td:nth-child(7) {
        text-align: center !important;
        vertical-align: middle !important;
      }

      /* Custom CSS untuk kolom Total Harga agar sejajar horizontal */
      #produkTable th:nth-child(9),
      #produkTable td:nth-child(9) {
        text-align: center !important;
        vertical-align: middle !important;
        white-space: nowrap !important;
      }

      /* Pastikan konten kolom Total Harga center-aligned */
      #produkTable td:nth-child(9) {
        display: table-cell !important;
        text-align: center !important;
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
        background-color: white;
        border: 1px solid #dee2e6;
        border-radius: 0.25rem;
        font-weight: 500;
        font-size: 0.875rem;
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
        <a class="navbar-brand fw-semibold d-flex align-items-center fs-4" href="dashboardkaryawan.php">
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
                        <a href="ProdukFRPKaryawan.php" class="nav-link link-dark d-flex align-items-center gap-2">
                          <i class="bi bi-list-ul"></i>
                          Detail Produk
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="KategoriFRPKaryawan.php" class="nav-link link-dark d-flex align-items-center gap-2">
                          <i class="bi bi-tags"></i>
                          Kategori FRP
                        </a>
                      </li>

                      <li class="nav-item">
                        <a href="HistoryProdukFRPKaryawan.php" class="nav-link link-dark d-flex align-items-center gap-2">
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
                        <a href="BahanBakuKaryawan.php" class="nav-link link-dark d-flex align-items-center gap-2">
                          <i class="bi bi-list-ul"></i>
                          Detail Bahan
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="KategoriBBKaryawan.php" class="nav-link link-dark d-flex align-items-center gap-2">
                          <i class="bi bi-tags"></i>
                          Kategori Bahan
                        </a>
                      </li>

                      <li class="nav-item">
                        <a href="HistoryBahanBakuKaryawan.php" class="nav-link link-dark d-flex align-items-center gap-2">
                          <i class="bi bi-calendar-check"></i>
                          History Bahan
                        </a>
                      </li>
                    </ul>
                  </div>
                </li>
  
                <!-- Other Menu Items -->
                <li class="nav-item">
                  <a href="ROP&SSKaryawan.php" class="nav-link link-dark d-flex align-items-center gap-2">
                    <i class="bi bi-clipboard-data"></i>
                    ROP & SS
                  </a>
                </li>
              </ul>
            </div>
          </aside>
  
          <!-- Main Content -->
          <main class="col py-4">
            <!-- Page Header -->
            <div class="page-header">
                <h1 class="h4 mb-1">Bahan Baku</h1>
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
                      <th>Nama Bahan</th>
                      <th>KategoriBB</th>
                      <th>Tanggal Masuk</th>
                      <th>Tanggal Kadaluarsa</th>
                      <th>Satuan</th>
                      <th>Stok</th>
                      <th>Harga Satuan</th>
                      <th>Total Harga</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    // Query untuk menampilkan data dengan JOIN
                    $query = "SELECT b.BahanBaku_ID, b.KategoriBB_ID, b.Supplier_ID, b.namaBahanBaku, 
                                     b.tanggalMasuk, b.tanggalKadaluwarsa, 
                                     b.satuan, b.stok, b.hargaPerSatuan, b.totalHarga,
                                     k.namaKategoriBB as namaKategori, s.fullName as namaSupplier
                              FROM bahanbaku b
                              LEFT JOIN $kategoriTable k ON b.KategoriBB_ID = k.KategoriBB_ID
                              LEFT JOIN suppliers s ON b.Supplier_ID = s.Supplier_ID
                              WHERE b.KategoriBB_ID IS NOT NULL AND b.KategoriBB_ID > 0
                              ORDER BY b.BahanBaku_ID ASC";
                    $result = mysqli_query($koneksi, $query);
                    
                    if ($result && mysqli_num_rows($result) > 0) {
                        $no = 1;
                        while($row = mysqli_fetch_assoc($result)){
                            // Ambil data
                            $bahanId = $row['BahanBaku_ID'] ?? 0;
                            $namaKategori = $row['namaKategori'] ?? '-';
                            $namaSupplier = $row['namaSupplier'] ?? '-';
                            $namaBahan = trim($row['namaBahanBaku'] ?? '');
                            
                            // Format tanggal
                            $tanggalMasuk = '';
                            if (!empty($row['tanggalMasuk'])) {
                                $tanggalMasuk = date('d/m/Y', strtotime($row['tanggalMasuk']));
                            }
                            
                            // Format tanggal kadaluarsa
                            $tanggalKadaluarsa = '';
                            $tanggalKadaluarsaValue = $row['tanggalKadaluwarsa'] ?? '';
                            if (!empty($tanggalKadaluarsaValue)) {
                                $tanggalKadaluarsa = date('d/m/Y', strtotime($tanggalKadaluarsaValue));
                            }
                            
                            // Format harga
                            $hargaSatuanValue = floatval($row['hargaPerSatuan'] ?? 0);
                            $hargaSatuan = number_format($hargaSatuanValue, 0, ',', '.');
                            $totalHargaValue = floatval($row['totalHarga'] ?? 0);
                            $totalHarga = number_format($totalHargaValue, 0, ',', '.');
                            
                            // Skip jika tidak ada kategori
                            if (empty($namaKategori) || $namaKategori === '-') {
                                continue;
                            }
                    ?>
                    <tr>
                      <td><?= $no++ ?></td>
                      <td><?= htmlspecialchars($namaBahan) ?></td>
                      <td><?= htmlspecialchars($namaKategori) ?></td>
                      <td><?= $tanggalMasuk ?></td>
                      <td><?= $tanggalKadaluarsa ?></td>
                      <td><?= htmlspecialchars($row['satuan'] ?? '') ?></td>
                      <td style="text-align: center;">
                        <div class="unit-counter">
                          <span class="unit-value"><?= htmlspecialchars($row['stok'] ?? '0') ?></span>
                          <form method="POST" style="display: inline-block; margin: 0; padding: 0;">
                            <input type="hidden" name="bahanId" value="<?= $bahanId ?>">
                            <input type="hidden" name="action" value="decrement">
                            <button type="submit" name="btnUpdateStok" class="btn btn-danger btn-sm rounded-circle">-</button>
                          </form>
                        </div>
                      </td>
                      <td>Rp. <?= $hargaSatuan ?></td>
                      <td>Rp. <?= $totalHarga ?></td>
                    </tr>
                    <?php 
                        }
                    } else {
                        echo '<tr><td colspan="9" class="text-center">Belum ada data bahan baku.</td></tr>';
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


    <!-- Bootstrap JS -->
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
      crossorigin="anonymous"
    ></script>
    <!-- Custom JS -->
    <script>
      // Toggle chevron icon untuk menu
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
        
        // Toggle untuk menu Produk FRP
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
        
        // Toggle untuk menu Bahan Baku
        const bahanBakuToggle = document.querySelector('a[href="#bahanBaku"]');
        const bahanBakuCollapse = document.getElementById('bahanBaku');
        if (bahanBakuToggle && bahanBakuCollapse) {
          const bahanBakuChevron = bahanBakuToggle.querySelector('.bi-chevron-down, .bi-chevron-up');
          bahanBakuCollapse.addEventListener('show.bs.collapse', function() {
            if (bahanBakuChevron) {
              bahanBakuChevron.classList.remove('bi-chevron-down');
              bahanBakuChevron.classList.add('bi-chevron-up');
            }
            bahanBakuToggle.setAttribute('aria-expanded', 'true');
          });
          bahanBakuCollapse.addEventListener('hide.bs.collapse', function() {
            if (bahanBakuChevron) {
              bahanBakuChevron.classList.remove('bi-chevron-up');
              bahanBakuChevron.classList.add('bi-chevron-down');
            }
            bahanBakuToggle.setAttribute('aria-expanded', 'false');
          });
        }
      });
      
    </script>
    </div>
  </body>
</html>

