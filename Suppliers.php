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
// PROSES HAPUS SUPPLIER
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['hapus'])) {
    $supplierId = isset($_GET['hapus']) ? intval($_GET['hapus']) : 0;
    
    if ($supplierId > 0) {
        // Deteksi nama tabel dan kolom ID
        $tableName = 'suppliers';
        $idColumn = 'Supplier_ID';
        
        $possibleTables = ['suppliers', 'supplier', 'supplierss'];
        $possibleIdColumns = ['Supplier_ID', 'id', 'supplier_id', 'supplier_ID'];
        
        foreach ($possibleTables as $table) {
            $checkTable = @mysqli_query($koneksi, "SHOW TABLES LIKE '$table'");
            if ($checkTable && mysqli_num_rows($checkTable) > 0) {
                $tableName = $table;
                
                $checkColumns = @mysqli_query($koneksi, "SHOW COLUMNS FROM $table");
                if ($checkColumns) {
                    while ($col = mysqli_fetch_assoc($checkColumns)) {
                        $colLower = strtolower($col['Field']);
                        foreach ($possibleIdColumns as $idCol) {
                            if ($colLower === strtolower($idCol)) {
                                $idColumn = $col['Field'];
                                break 2;
                            }
                        }
                    }
                }
                break;
            }
        }
        
        // Hapus data dari database
        $stmt = mysqli_prepare($koneksi, "DELETE FROM $tableName WHERE $idColumn = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $supplierId);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                echo "<script>alert('Supplier berhasil dihapus');window.location='Suppliers.php';</script>";
                exit;
            } else {
                $error = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
                echo "<script>alert('Terjadi kesalahan saat menghapus data: " . addslashes($error) . "');window.location='Suppliers.php';</script>";
                exit;
            }
        } else {
            $error = mysqli_error($koneksi);
            echo "<script>alert('Terjadi kesalahan saat menyiapkan query: " . addslashes($error) . "');window.location='Suppliers.php';</script>";
            exit;
        }
    }
}

// ============================================
// PROSES EDIT SUPPLIER
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnUpdateSupplier'])) {
    $supplierId = isset($_POST['supplierId']) ? intval($_POST['supplierId']) : 0;
    $fullName = isset($_POST['fullName']) ? trim($_POST['fullName']) : '';
    $alamat = isset($_POST['alamat']) ? trim($_POST['alamat']) : '';
    $no_Telp = isset($_POST['no_Telp']) ? trim($_POST['no_Telp']) : '';
    $no_Rekening = isset($_POST['no_Rekening']) ? trim($_POST['no_Rekening']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    
    // Validate required fields
    if ($supplierId <= 0 || $fullName === '' || $alamat === '' || $no_Telp === '' || $no_Rekening === '' || $email === '') {
        echo "<script>alert('Semua field harus diisi!');window.location='Suppliers.php';</script>";
        exit;
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Format email tidak valid!');window.location='Suppliers.php';</script>";
        exit;
    }
    
    // Deteksi nama tabel dan kolom
    $tableName = 'suppliers';
    $idColumn = 'Supplier_ID';
    
    $possibleTables = ['suppliers', 'supplier', 'supplierss'];
    $possibleIdColumns = ['Supplier_ID', 'id', 'supplier_id', 'supplier_ID'];
    $possibleFullNameColumns = ['fullName', 'fullname', 'full_name', 'nama', 'namaLengkap'];
    $possibleAlamatColumns = ['alamat', 'address', 'alamatSupplier'];
    $possibleNoTelpColumns = ['no_Telp', 'noTelp', 'no_telp', 'telepon', 'phone'];
    $possibleNoRekeningColumns = ['no_Rekening', 'noRekening', 'no_rekening', 'rekening'];
    $possibleEmailColumns = ['email', 'emailSupplier'];
    
    $fullNameColumn = 'fullName';
    $alamatColumn = 'alamat';
    $noTelpColumn = 'no_Telp';
    $noRekeningColumn = 'no_Rekening';
    $emailColumn = 'email';
    
    foreach ($possibleTables as $table) {
        $checkTable = @mysqli_query($koneksi, "SHOW TABLES LIKE '$table'");
        if ($checkTable && mysqli_num_rows($checkTable) > 0) {
            $tableName = $table;
            
            $checkColumns = @mysqli_query($koneksi, "SHOW COLUMNS FROM $table");
            if ($checkColumns) {
                while ($col = mysqli_fetch_assoc($checkColumns)) {
                    $colLower = strtolower($col['Field']);
                    
                    foreach ($possibleIdColumns as $idCol) {
                        if ($colLower === strtolower($idCol)) {
                            $idColumn = $col['Field'];
                            break;
                        }
                    }
                    
                    foreach ($possibleFullNameColumns as $colName) {
                        if ($colLower === strtolower($colName)) {
                            $fullNameColumn = $col['Field'];
                            break;
                        }
                    }
                    
                    foreach ($possibleAlamatColumns as $colName) {
                        if ($colLower === strtolower($colName)) {
                            $alamatColumn = $col['Field'];
                            break;
                        }
                    }
                    
                    foreach ($possibleNoTelpColumns as $colName) {
                        if ($colLower === strtolower($colName)) {
                            $noTelpColumn = $col['Field'];
                            break;
                        }
                    }
                    
                    foreach ($possibleNoRekeningColumns as $colName) {
                        if ($colLower === strtolower($colName)) {
                            $noRekeningColumn = $col['Field'];
                            break;
                        }
                    }
                    
                    foreach ($possibleEmailColumns as $colName) {
                        if ($colLower === strtolower($colName)) {
                            $emailColumn = $col['Field'];
                            break;
                        }
                    }
                }
            }
            break;
        }
    }
    
    // Update data
    $stmt = mysqli_prepare($koneksi, "UPDATE $tableName SET $fullNameColumn = ?, $alamatColumn = ?, $noTelpColumn = ?, $noRekeningColumn = ?, $emailColumn = ? WHERE $idColumn = ?");
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'sssssi', $fullName, $alamat, $no_Telp, $no_Rekening, $email, $supplierId);
        
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            echo "<script>alert('Supplier berhasil diupdate');window.location='Suppliers.php';</script>";
            exit;
        } else {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            echo "<script>alert('Terjadi kesalahan saat mengupdate data: " . addslashes($error) . "');window.location='Suppliers.php';</script>";
            exit;
        }
    } else {
        $error = mysqli_error($koneksi);
        echo "<script>alert('Terjadi kesalahan saat menyiapkan query: " . addslashes($error) . "');window.location='Suppliers.php';</script>";
        exit;
    }
}

// ============================================
// PROSES TAMBAH SUPPLIER
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnSimpanSupplier'])) {
    // Get form data
    $fullName = isset($_POST['fullName']) ? trim($_POST['fullName']) : '';
    $alamat = isset($_POST['alamat']) ? trim($_POST['alamat']) : '';
    $no_Telp = isset($_POST['no_Telp']) ? trim($_POST['no_Telp']) : '';
    $no_Rekening = isset($_POST['no_Rekening']) ? trim($_POST['no_Rekening']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    
    // Validate required fields
    if ($fullName === '' || $alamat === '' || $no_Telp === '' || $no_Rekening === '' || $email === '') {
        echo "<script>alert('Semua field harus diisi!');window.location='Suppliers.php';</script>";
        exit;
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Format email tidak valid!');window.location='Suppliers.php';</script>";
        exit;
    }
    
    // Deteksi nama tabel
    $tableName = 'suppliers';
    $idColumn = 'Supplier_ID';
    $possibleTables = ['suppliers', 'supplier', 'supplierss'];
    $possibleIdColumns = ['Supplier_ID', 'id', 'supplier_id', 'supplier_ID'];
    
    $tableFound = false;
    foreach ($possibleTables as $table) {
        $checkTable = @mysqli_query($koneksi, "SHOW TABLES LIKE '$table'");
        if ($checkTable && mysqli_num_rows($checkTable) > 0) {
            $tableName = $table;
            $tableFound = true;
            break;
        }
    }
    
    // Jika tabel tidak ditemukan, buat tabel
    if (!$tableFound) {
        $createTable = @mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS suppliers (
            Supplier_ID INT AUTO_INCREMENT PRIMARY KEY,
            fullName VARCHAR(255) NOT NULL,
            alamat TEXT NOT NULL,
            no_Telp VARCHAR(50) NOT NULL,
            no_Rekening VARCHAR(50) NOT NULL,
            email VARCHAR(255) NOT NULL
        )");
        $tableName = 'suppliers';
    }
    
    // Deteksi nama kolom yang benar
    $fullNameColumn = 'fullName';
    $alamatColumn = 'alamat';
    $noTelpColumn = 'no_Telp';
    $noRekeningColumn = 'no_Rekening';
    $emailColumn = 'email';
    
    $possibleFullNameColumns = ['fullName', 'fullname', 'full_name', 'nama', 'namaLengkap'];
    $possibleAlamatColumns = ['alamat', 'address', 'alamatSupplier'];
    $possibleNoTelpColumns = ['no_Telp', 'noTelp', 'no_telp', 'telepon', 'phone'];
    $possibleNoRekeningColumns = ['no_Rekening', 'noRekening', 'no_rekening', 'rekening'];
    $possibleEmailColumns = ['email', 'emailSupplier'];
    
    $checkColumns = @mysqli_query($koneksi, "SHOW COLUMNS FROM $tableName");
    if ($checkColumns) {
        while ($col = mysqli_fetch_assoc($checkColumns)) {
            $colLower = strtolower($col['Field']);
            
            foreach ($possibleIdColumns as $idCol) {
                if ($colLower === strtolower($idCol)) {
                    $idColumn = $col['Field'];
                    break;
                }
            }
            
            foreach ($possibleFullNameColumns as $colName) {
                if ($colLower === strtolower($colName)) {
                    $fullNameColumn = $col['Field'];
                    break;
                }
            }
            
            foreach ($possibleAlamatColumns as $colName) {
                if ($colLower === strtolower($colName)) {
                    $alamatColumn = $col['Field'];
                    break;
                }
            }
            
            foreach ($possibleNoTelpColumns as $colName) {
                if ($colLower === strtolower($colName)) {
                    $noTelpColumn = $col['Field'];
                    break;
                }
            }
            
            foreach ($possibleNoRekeningColumns as $colName) {
                if ($colLower === strtolower($colName)) {
                    $noRekeningColumn = $col['Field'];
                    break;
                }
            }
            
            foreach ($possibleEmailColumns as $colName) {
                if ($colLower === strtolower($colName)) {
                    $emailColumn = $col['Field'];
                    break;
                }
            }
        }
    }
    
    // Cek apakah semua data sudah ada (semua field sama)
    $checkDuplicateStmt = mysqli_prepare($koneksi, "SELECT `$idColumn` FROM `$tableName` WHERE `$fullNameColumn` = ? AND `$alamatColumn` = ? AND `$noTelpColumn` = ? AND `$noRekeningColumn` = ? AND `$emailColumn` = ? LIMIT 1");
    if ($checkDuplicateStmt) {
        mysqli_stmt_bind_param($checkDuplicateStmt, 'sssss', $fullName, $alamat, $no_Telp, $no_Rekening, $email);
        mysqli_stmt_execute($checkDuplicateStmt);
        $checkDuplicateResult = mysqli_stmt_get_result($checkDuplicateStmt);
        if ($checkDuplicateResult && mysqli_num_rows($checkDuplicateResult) > 0) {
            mysqli_stmt_close($checkDuplicateStmt);
            echo "<script>alert('Data supplier sudah ada!');window.location='Suppliers.php';</script>";
            exit;
        }
        mysqli_stmt_close($checkDuplicateStmt);
    }
    
    // Insert data
    $stmt = mysqli_prepare($koneksi, "INSERT INTO $tableName ($fullNameColumn, $alamatColumn, $noTelpColumn, $noRekeningColumn, $emailColumn) VALUES (?, ?, ?, ?, ?)");
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'sssss', $fullName, $alamat, $no_Telp, $no_Rekening, $email);
        
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            echo "<script>alert('Supplier berhasil ditambahkan');window.location='Suppliers.php';</script>";
            exit;
        } else {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            echo "<script>alert('Terjadi kesalahan saat menambahkan data: " . addslashes($error) . "');window.location='Suppliers.php';</script>";
            exit;
        }
    } else {
        $error = mysqli_error($koneksi);
        echo "<script>alert('Terjadi kesalahan saat menyiapkan query: " . addslashes($error) . "');window.location='Suppliers.php';</script>";
        exit;
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Suppliers - Biofilter Mandiri Fibertech</title>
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
      /* Kolom Nomor Telepon - align ke kanan */
      #produkTable th:nth-child(4),
      #produkTable td:nth-child(4) {
        text-align: center !important;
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
            <h1 class="h4 mb-1">Data Suppliers Bahan Baku</h1>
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
                  <i class="bi bi-plus-circle me-2"></i>Tambah Suppliers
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
                      <th>Nama Lengkap</th>
                      <th>Alamat</th>
                      <th>Nomor Telepon</th>
                      <th>Nomor Rekening</th>
                      <th>Email</th>
                      <th>Opsi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    // Deteksi nama tabel dan kolom
                    $tableName = 'suppliers';
                    $idColumn = 'Supplier_ID';
                    
                    $possibleTables = ['suppliers', 'supplier', 'supplierss'];
                    $possibleIdColumns = ['Supplier_ID', 'id', 'supplier_id', 'supplier_ID'];
                    $possibleFullNameColumns = ['fullName', 'fullname', 'full_name', 'nama', 'namaLengkap'];
                    $possibleAlamatColumns = ['alamat', 'address', 'alamatSupplier'];
                    $possibleNoTelpColumns = ['no_Telp', 'noTelp', 'no_telp', 'telepon', 'phone'];
                    $possibleNoRekeningColumns = ['no_Rekening', 'noRekening', 'no_rekening', 'rekening'];
                    $possibleEmailColumns = ['email', 'emailSupplier'];
                    
                    $fullNameColumn = 'fullName';
                    $alamatColumn = 'alamat';
                    $noTelpColumn = 'no_Telp';
                    $noRekeningColumn = 'no_Rekening';
                    $emailColumn = 'email';
                    
                    foreach ($possibleTables as $table) {
                        $checkTable = @mysqli_query($koneksi, "SHOW TABLES LIKE '$table'");
                        if ($checkTable && mysqli_num_rows($checkTable) > 0) {
                            $tableName = $table;
                            
                            $checkColumns = @mysqli_query($koneksi, "SHOW COLUMNS FROM $table");
                            if ($checkColumns) {
                                while ($col = mysqli_fetch_assoc($checkColumns)) {
                                    $colLower = strtolower($col['Field']);
                                    
                                    foreach ($possibleIdColumns as $idCol) {
                                        if ($colLower === strtolower($idCol)) {
                                            $idColumn = $col['Field'];
                                            break;
                                        }
                                    }
                                    
                                    foreach ($possibleFullNameColumns as $colName) {
                                        if ($colLower === strtolower($colName)) {
                                            $fullNameColumn = $col['Field'];
                                            break;
                                        }
                                    }
                                    
                                    foreach ($possibleAlamatColumns as $colName) {
                                        if ($colLower === strtolower($colName)) {
                                            $alamatColumn = $col['Field'];
                                            break;
                                        }
                                    }
                                    
                                    foreach ($possibleNoTelpColumns as $colName) {
                                        if ($colLower === strtolower($colName)) {
                                            $noTelpColumn = $col['Field'];
                                            break;
                                        }
                                    }
                                    
                                    foreach ($possibleNoRekeningColumns as $colName) {
                                        if ($colLower === strtolower($colName)) {
                                            $noRekeningColumn = $col['Field'];
                                            break;
                                        }
                                    }
                                    
                                    foreach ($possibleEmailColumns as $colName) {
                                        if ($colLower === strtolower($colName)) {
                                            $emailColumn = $col['Field'];
                                            break;
                                        }
                                    }
                                }
                            }
                            break;
                        }
                    }
                    
                    // Query untuk mengambil data (tanpa Supplier_ID)
                    $query = "SELECT $idColumn, $fullNameColumn, $alamatColumn, $noTelpColumn, $noRekeningColumn, $emailColumn FROM $tableName ORDER BY $idColumn ASC";
                    $result = @mysqli_query($koneksi, $query);
                    
                    if ($result && mysqli_num_rows($result) > 0) {
                        $no = 1;
                        while($row = mysqli_fetch_assoc($result)){
                            $supplierId = $row[$idColumn] ?? '';
                    ?>
                    <tr>
                      <td><?= $no++ ?></td>
                      <td><?= htmlspecialchars($row[$fullNameColumn] ?? '') ?></td>
                      <td><?= htmlspecialchars($row[$alamatColumn] ?? '') ?></td>
                      <td><?= htmlspecialchars($row[$noTelpColumn] ?? '') ?></td>
                      <td><?= htmlspecialchars($row[$noRekeningColumn] ?? '') ?></td>
                      <td><?= htmlspecialchars($row[$emailColumn] ?? '') ?></td>
                      <td>
                        <div class="btn-group btn-group-sm">
                          <button class="btn btn-outline-primary" onclick="editSupplier(<?= htmlspecialchars($supplierId) ?>, '<?= htmlspecialchars(addslashes($row[$fullNameColumn] ?? '')) ?>', '<?= htmlspecialchars(addslashes($row[$alamatColumn] ?? '')) ?>', '<?= htmlspecialchars(addslashes($row[$noTelpColumn] ?? '')) ?>', '<?= htmlspecialchars(addslashes($row[$noRekeningColumn] ?? '')) ?>', '<?= htmlspecialchars(addslashes($row[$emailColumn] ?? '')) ?>')" data-bs-toggle="modal" data-bs-target="#modalEditProduk">
                            <i class="bi bi-pencil"></i>
                          </button>
                          <button class="btn btn-outline-danger" onclick="confirmDelete(<?= htmlspecialchars($supplierId) ?>)">
                            <i class="bi bi-trash"></i>
                          </button>
                        </div>
                      </td>
                    </tr>
                    <?php 
                        }
                    } else {
                        echo '<tr><td colspan="7" class="text-center">Belum ada data supplier.</td></tr>';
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

    <!-- Modal: Tambah Supplier -->
    <div class="modal fade" id="modalTambahProduk" tabindex="-1" aria-labelledby="modalTambahProdukLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h1 class="modal-title fs-5" id="modalTambahProdukLabel">Tambah Supplier</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form id="formTambahProduk" method="POST" action="">
            <div class="modal-body">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Nama Lengkap</label>
                  <input type="text" class="form-control" name="fullName" placeholder="Contoh: CV. Andi" required />
                </div>
                <div class="col-12">
                  <label class="form-label">Alamat</label>
                  <textarea class="form-control" name="alamat" rows="3" placeholder="Masukkan alamat lengkap" required></textarea>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Nomor Telepon</label>
                  <input type="text" class="form-control" name="no_Telp" placeholder="Contoh: 089712345678" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Nomor Rekening</label>
                  <input type="text" class="form-control" name="no_Rekening" placeholder="Contoh: 7580907483" required />
                </div>
                <div class="col-12">
                  <label class="form-label">Email</label>
                  <input type="email" class="form-control" name="email" placeholder="Contoh: supplier@example.com" required />
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
              <button type="submit" name="btnSimpanSupplier" class="btn btn-primary">Simpan</button>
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
            <h1 class="modal-title fs-5" id="modalEditProdukLabel">Edit Supplier</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form id="formEditProduk" method="POST" action="">
              <input type="hidden" name="supplierId" id="editSupplierId" />
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Nama Lengkap</label>
                  <input type="text" class="form-control" name="fullName" id="editFullName" placeholder="Contoh: CV. Andi" required />
                </div>
                <div class="col-12">
                  <label class="form-label">Alamat</label>
                  <textarea class="form-control" name="alamat" id="editAlamat" rows="3" placeholder="Masukkan alamat lengkap" required></textarea>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Nomor Telepon</label>
                  <input type="text" class="form-control" name="no_Telp" id="editNoTelp" placeholder="Contoh: 089712345678" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Nomor Rekening</label>
                  <input type="text" class="form-control" name="no_Rekening" id="editNoRekening" placeholder="Contoh: 7580907483" required />
                </div>
                <div class="col-12">
                  <label class="form-label">Email</label>
                  <input type="email" class="form-control" name="email" id="editEmail" placeholder="Contoh: supplier@example.com" required />
                </div>
              </div>
            </form>
          </div>
          <div class="modal-footer">
            <button class="btn btn-light" data-bs-dismiss="modal">Batal</button>
            <button type="submit" form="formEditProduk" name="btnUpdateSupplier" class="btn btn-primary">Update</button>
          </div>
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
      // Fungsi untuk mengisi data ke modal edit
      function editSupplier(id, fullName, alamat, noTelp, noRekening, email) {
        document.getElementById('editSupplierId').value = id;
        document.getElementById('editFullName').value = fullName;
        document.getElementById('editAlamat').value = alamat;
        document.getElementById('editNoTelp').value = noTelp;
        document.getElementById('editNoRekening').value = noRekening;
        document.getElementById('editEmail').value = email;
      }
      
      // Fungsi untuk konfirmasi hapus
      function confirmDelete(id) {
        if (confirm('Apakah Anda yakin ingin menghapus supplier ini?')) {
          window.location.href = 'Suppliers.php?hapus=' + id;
        }
      }
      
      // Fungsi Search dan Toggle Menu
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
        
        // Toggle chevron icon untuk menu Produk FRP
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
        
        // Toggle chevron icon untuk menu Bahan Baku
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

