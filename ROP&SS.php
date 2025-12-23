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
// PROSES HAPUS KONFIGURASI ROP & SS
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['hapus'])) {
    $konfigId = isset($_GET['hapus']) ? intval($_GET['hapus']) : 0;
    
    if ($konfigId > 0) {
        // Hapus data dari database
        $stmt = mysqli_prepare($koneksi, "DELETE FROM rop_ss WHERE KonfigROPSS_ID = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $konfigId);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                echo "<script>alert('Konfigurasi ROP & SS berhasil dihapus');window.location='ROP&SS.php';</script>";
                exit;
            } else {
                $error = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
                echo "<script>alert('Terjadi kesalahan saat menghapus data: " . addslashes($error) . "');window.location='ROP&SS.php';</script>";
                exit;
            }
        } else {
            $error = mysqli_error($koneksi);
            echo "<script>alert('Terjadi kesalahan saat menyiapkan query: " . addslashes($error) . "');window.location='ROP&SS.php';</script>";
            exit;
        }
    }
}

// ============================================
// PROSES EDIT KONFIGURASI ROP & SS
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnUpdateROPSS'])) {
    $konfigId = isset($_POST['konfigId']) ? intval($_POST['konfigId']) : 0;
    $BahanBaku_ID = isset($_POST['BahanBaku_ID']) ? intval($_POST['BahanBaku_ID']) : 0;
    $PakaiHariMaks = isset($_POST['PakaiHariMaks']) ? floatval($_POST['PakaiHariMaks']) : 0;
    $AvgPakai = isset($_POST['AvgPakai']) ? floatval($_POST['AvgPakai']) : 0;
    $LeadtimeMaks = isset($_POST['LeadtimeMaks']) ? intval($_POST['LeadtimeMaks']) : 0;
    $latestLeadTime = isset($_POST['latestLeadTime']) ? intval($_POST['latestLeadTime']) : 0;
    $avgLeadTime = isset($_POST['avgLeadTime']) ? floatval($_POST['avgLeadTime']) : 0;
    $leadTimeDemand = isset($_POST['leadTimeDemand']) ? floatval($_POST['leadTimeDemand']) : 0;
    
    // Validasi: pastikan semua field terisi
    if ($konfigId <= 0 || $BahanBaku_ID <= 0 || $PakaiHariMaks <= 0 || $AvgPakai <= 0 || $LeadtimeMaks <= 0 || $latestLeadTime <= 0 || $avgLeadTime <= 0 || $leadTimeDemand <= 0) {
        echo "<script>alert('Semua field harus diisi dengan benar!');window.location='ROP&SS.php';</script>";
        exit;
    }
    
    // Validasi: cek apakah nama bahan sudah ada di tabel (kecuali record yang sedang diupdate)
    $checkDuplicateStmt = mysqli_prepare($koneksi, "SELECT KonfigROPSS_ID FROM rop_ss WHERE BahanBaku_ID = ? AND KonfigROPSS_ID != ?");
    if ($checkDuplicateStmt) {
        mysqli_stmt_bind_param($checkDuplicateStmt, 'ii', $BahanBaku_ID, $konfigId);
        mysqli_stmt_execute($checkDuplicateStmt);
        $checkResult = mysqli_stmt_get_result($checkDuplicateStmt);
        if (mysqli_num_rows($checkResult) > 0) {
            mysqli_stmt_close($checkDuplicateStmt);
            echo "<script>alert('Nama bahan sama dengan yang ada');window.location='ROP&SS.php';</script>";
            exit;
        }
        mysqli_stmt_close($checkDuplicateStmt);
    }
    
    // Ambil TotalStok dari tabel bahanbaku
    $queryStok = "SELECT stok FROM bahanbaku WHERE BahanBaku_ID = " . intval($BahanBaku_ID) . " LIMIT 1";
    $resultStok = @mysqli_query($koneksi, $queryStok);
    $TotalStok = 0;
    if ($resultStok && mysqli_num_rows($resultStok) > 0) {
        $rowStok = mysqli_fetch_assoc($resultStok);
        $TotalStok = isset($rowStok['stok']) ? intval($rowStok['stok']) : 0;
    }
    
    // Hitung SafetyStock (SS) = (Pemakaian Harian Maksimum × LeadTime Maksimum) - (Rata-rata Pemakaian Harian × Rata-rata Lead Time)
    // Hitung ReorderPoint (ROP) = LeadTime Demand + Safety Stock (SS)
    $SafetyStock = ($PakaiHariMaks * $LeadtimeMaks) - ($AvgPakai * $avgLeadTime);
    $ReorderPoint = $leadTimeDemand + $SafetyStock;
    
    // Update data ke tabel rop_ss
    $stmt = mysqli_prepare($koneksi, "UPDATE rop_ss SET BahanBaku_ID = ?, TotalStok = ?, PakaiHariMaks = ?, AvgPakai = ?, LeadtimeMaks = ?, latestLeadTime = ?, avgLeadTime = ?, leadTimeDemand = ?, ReorderPoint = ?, SafetyStock = ? WHERE KonfigROPSS_ID = ?");
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'iiddiiddddi', $BahanBaku_ID, $TotalStok, $PakaiHariMaks, $AvgPakai, $LeadtimeMaks, $latestLeadTime, $avgLeadTime, $leadTimeDemand, $ReorderPoint, $SafetyStock, $konfigId);
        
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            echo "<script>alert('Konfigurasi ROP & SS berhasil diupdate');window.location='ROP&SS.php';</script>";
            exit;
        } else {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            echo "<script>alert('Terjadi kesalahan saat mengupdate data: " . addslashes($error) . "');window.location='ROP&SS.php';</script>";
            exit;
        }
    } else {
        $error = mysqli_error($koneksi);
        echo "<script>alert('Terjadi kesalahan saat menyiapkan query: " . addslashes($error) . "');window.location='ROP&SS.php';</script>";
        exit;
    }
}

// ============================================
// PROSES TAMBAH KONFIGURASI ROP & SS
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['BahanBaku_ID'])) {
    // Ambil data dari form
    $BahanBaku_ID = isset($_POST['BahanBaku_ID']) ? intval($_POST['BahanBaku_ID']) : 0;
    $PakaiHariMaks = isset($_POST['PakaiHariMaks']) ? floatval($_POST['PakaiHariMaks']) : 0;
    $AvgPakai = isset($_POST['AvgPakai']) ? floatval($_POST['AvgPakai']) : 0;
    $LeadtimeMaks = isset($_POST['LeadtimeMaks']) ? intval($_POST['LeadtimeMaks']) : 0;
    $latestLeadTime = isset($_POST['latestLeadTime']) ? intval($_POST['latestLeadTime']) : 0;
    $avgLeadTime = isset($_POST['avgLeadTime']) ? floatval($_POST['avgLeadTime']) : 0;
    $leadTimeDemand = isset($_POST['leadTimeDemand']) ? floatval($_POST['leadTimeDemand']) : 0;
    
    // Validasi: pastikan semua field terisi
    if ($BahanBaku_ID <= 0 || $PakaiHariMaks <= 0 || $AvgPakai <= 0 || $LeadtimeMaks <= 0 || $latestLeadTime <= 0 || $avgLeadTime <= 0 || $leadTimeDemand <= 0) {
        echo "<script>alert('Semua field harus diisi dengan benar!');window.location='ROP&SS.php';</script>";
        exit;
    }
    
    // Validasi: cek apakah nama bahan sudah ada di tabel
    $checkDuplicateStmt = mysqli_prepare($koneksi, "SELECT KonfigROPSS_ID FROM rop_ss WHERE BahanBaku_ID = ?");
    if ($checkDuplicateStmt) {
        mysqli_stmt_bind_param($checkDuplicateStmt, 'i', $BahanBaku_ID);
        mysqli_stmt_execute($checkDuplicateStmt);
        $checkResult = mysqli_stmt_get_result($checkDuplicateStmt);
        if (mysqli_num_rows($checkResult) > 0) {
            mysqli_stmt_close($checkDuplicateStmt);
            echo "<script>alert('Nama bahan sudah ada di data tabel. Data tidak bisa ditambahkan!');window.location='ROP&SS.php';</script>";
            exit;
        }
        mysqli_stmt_close($checkDuplicateStmt);
    }
    
    // Ambil TotalStok dari tabel bahanbaku
    $queryStok = "SELECT stok FROM bahanbaku WHERE BahanBaku_ID = " . intval($BahanBaku_ID) . " LIMIT 1";
    $resultStok = @mysqli_query($koneksi, $queryStok);
    $TotalStok = 0;
    if ($resultStok && mysqli_num_rows($resultStok) > 0) {
        $rowStok = mysqli_fetch_assoc($resultStok);
        $TotalStok = isset($rowStok['stok']) ? intval($rowStok['stok']) : 0;
    }
    
    // Hitung SafetyStock (SS) = (Pemakaian Harian Maksimum × LeadTime Maksimum) - (Rata-rata Pemakaian Harian × Rata-rata Lead Time)
    // Hitung ReorderPoint (ROP) = LeadTime Demand + Safety Stock (SS)
    $SafetyStock = ($PakaiHariMaks * $LeadtimeMaks) - ($AvgPakai * $avgLeadTime);
    $ReorderPoint = $leadTimeDemand + $SafetyStock;
    
    // Insert data ke tabel rop_ss
    $stmt = mysqli_prepare($koneksi, "INSERT INTO rop_ss (BahanBaku_ID, TotalStok, PakaiHariMaks, AvgPakai, LeadtimeMaks, latestLeadTime, avgLeadTime, leadTimeDemand, ReorderPoint, SafetyStock) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'iiddiidddd', $BahanBaku_ID, $TotalStok, $PakaiHariMaks, $AvgPakai, $LeadtimeMaks, $latestLeadTime, $avgLeadTime, $leadTimeDemand, $ReorderPoint, $SafetyStock);
        
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            echo "<script>alert('Konfigurasi ROP & SS berhasil ditambahkan');window.location='ROP&SS.php';</script>";
            exit;
        } else {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            echo "<script>alert('Terjadi kesalahan saat menambahkan data: " . addslashes($error) . "');window.location='ROP&SS.php';</script>";
            exit;
        }
    } else {
        $error = mysqli_error($koneksi);
        echo "<script>alert('Terjadi kesalahan saat menyiapkan query: " . addslashes($error) . "');window.location='ROP&SS.php';</script>";
        exit;
    }
}

// Deteksi nama kolom namaBahan di tabel bahanbaku
$namaBahanColumn = null;
$checkColumns = @mysqli_query($koneksi, "SHOW COLUMNS FROM bahanbaku");
$possibleNamaBahanColumns = ['namaBahan', 'nama_bahan', 'namabahan', 'namaBahanBaku', 'bahan'];
if ($checkColumns) {
    while ($col = mysqli_fetch_assoc($checkColumns)) {
        $colLower = strtolower($col['Field']);
        foreach ($possibleNamaBahanColumns as $possible) {
            if ($colLower === strtolower($possible)) {
                $namaBahanColumn = $col['Field'];
                break 2;
            }
        }
    }
}

// Jika kolom tidak ditemukan, gunakan nama default
if (!$namaBahanColumn) {
    $namaBahanColumn = 'namaBahan';
}

// Query untuk mengambil data bahan baku untuk dropdown
$queryBahanBaku = "SELECT BahanBaku_ID, `$namaBahanColumn` as namaBahan FROM bahanbaku ORDER BY `$namaBahanColumn` ASC";
$resultBahanBaku = @mysqli_query($koneksi, $queryBahanBaku);

// Query untuk mengambil data ROP & SS dengan join ke tabel bahanbaku
// Cek apakah kolom namaBahan ditemukan sebelum membuat query dengan join
if ($namaBahanColumn) {
    // Escape nama kolom untuk keamanan
    $namaBahanColumnEscaped = mysqli_real_escape_string($koneksi, $namaBahanColumn);
    $query = "SELECT 
                r.KonfigROPSS_ID,
                r.BahanBaku_ID,
                COALESCE(b.stok, r.TotalStok, 0) as TotalStok,
                r.PakaiHariMaks,
                r.AvgPakai,
                r.LeadtimeMaks,
                r.latestLeadTime,
                r.avgLeadTime,
                r.leadTimeDemand,
                r.ReorderPoint,
                r.SafetyStock,
                b.`$namaBahanColumnEscaped` as namaBahan
              FROM rop_ss r
              LEFT JOIN bahanbaku b ON r.BahanBaku_ID = b.BahanBaku_ID
              ORDER BY r.KonfigROPSS_ID ASC";
} else {
    // Jika kolom tidak ditemukan, query dengan join untuk ambil stok real-time
    $query = "SELECT 
                r.KonfigROPSS_ID,
                r.BahanBaku_ID,
                COALESCE(b.stok, r.TotalStok, 0) as TotalStok,
                r.PakaiHariMaks,
                r.AvgPakai,
                r.LeadtimeMaks,
                r.latestLeadTime,
                r.avgLeadTime,
                r.leadTimeDemand,
                r.ReorderPoint,
                r.SafetyStock
              FROM rop_ss r
              LEFT JOIN bahanbaku b ON r.BahanBaku_ID = b.BahanBaku_ID
              ORDER BY r.KonfigROPSS_ID ASC";
}

$result = @mysqli_query($koneksi, $query);
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Konfigurasi ROP & SS - Biofilter Mandiri Fibertech</title>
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
    <link rel="stylesheet" href="ROP&SS.css" />
    <style>
      /* Page Container */
      .page-container {
        max-width: 1600px;
        margin: 0 auto;
        width: 100%;
      }
      
      /* Kolom Nama Bahan - tidak bold */
      #produkTable tbody td:nth-child(2) {
        font-weight: normal;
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
            <h1 class="h4 mb-1">Konfigurasi ROP & SS</h1>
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
                  <i class="bi bi-plus-circle me-2"></i>Tambah Konfigurasi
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
                      <th>Nama Bahan</th>
                      <th style="text-align: center;">Total Stok</th>
                      <th class="two-lines">Pemakaian<br>Harian Maksimum</th>
                      <th class="two-lines">Rata-rata<br>Pemakaian Harian</th>
                      <th class="two-lines">Lead Time<br>Maksimum</th>
                      <th class="two-lines">Latest<br>Lead Time</th>
                      <th class="two-lines">Rata-rata<br>Lead Time</th>
                      <th class="two-lines">Lead Time<br>Demand</th>
                      <th>SS</th>
                      <th>ROP</th>
                      <th>Opsi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    if ($result && mysqli_num_rows($result) > 0) {
                      $no = 1;
                      while($row = mysqli_fetch_assoc($result)){
                        $konfigId = $row['KonfigROPSS_ID'];
                        $bahanBakuId = $row['BahanBaku_ID'] ?? 0;
                        
                        // Ambil nama bahan jika belum ada dari join
                        $namaBahan = '-';
                        if (isset($row['namaBahan']) && !empty($row['namaBahan'])) {
                          $namaBahan = htmlspecialchars($row['namaBahan']);
                        } else if ($bahanBakuId > 0 && $namaBahanColumn) {
                          // Jika join gagal, ambil nama bahan secara terpisah
                          $bahanQuery = @mysqli_query($koneksi, "SELECT `$namaBahanColumn` FROM bahanbaku WHERE BahanBaku_ID = " . intval($bahanBakuId) . " LIMIT 1");
                          if ($bahanQuery && mysqli_num_rows($bahanQuery) > 0) {
                            $bahanRow = mysqli_fetch_assoc($bahanQuery);
                            if (isset($bahanRow[$namaBahanColumn])) {
                              $namaBahan = htmlspecialchars($bahanRow[$namaBahanColumn]);
                            }
                            mysqli_free_result($bahanQuery);
                          }
                        }
                        
                        $totalStok = $row['TotalStok'] ?? 0;
                        $pakaiHariMaks = $row['PakaiHariMaks'] ?? 0;
                        $avgPakai = $row['AvgPakai'] ?? 0;
                        $leadtimeMaks = $row['LeadtimeMaks'] ?? 0;
                        $latestLeadTime = $row['latestLeadTime'] ?? 0;
                        $avgLeadTime = $row['avgLeadTime'] ?? 0;
                        $leadTimeDemand = $row['leadTimeDemand'] ?? 0;
                        $reorderPoint = $row['ReorderPoint'] ?? 0;
                        $safetyStock = $row['SafetyStock'] ?? 0;
                    ?>
                    <tr>
                      <td><?= $no++ ?></td>
                      <td><?= $namaBahan ?></td>
                      <td style="text-align: center;"><?= $totalStok ?></td>
                      <td><?= $pakaiHariMaks ?></td>
                      <td><?= $avgPakai ?></td>
                      <td><?= $leadtimeMaks ?></td>
                      <td><?= $latestLeadTime ?></td>
                      <td><?= $avgLeadTime ?></td>
                      <td><?= $leadTimeDemand ?></td>
                      <td><?= $safetyStock ?></td>
                      <td><?= $reorderPoint ?></td>
                      <td>
                        <div class="btn-group btn-group-sm">
                          <button class="btn btn-outline-primary" onclick="editROPSS(<?= $konfigId ?>, <?= $bahanBakuId ?>, <?= $pakaiHariMaks ?>, <?= $avgPakai ?>, <?= $leadtimeMaks ?>, <?= $latestLeadTime ?>, <?= $avgLeadTime ?>, <?= $leadTimeDemand ?>)" data-bs-toggle="modal" data-bs-target="#modalEditProduk">
                            <i class="bi bi-pencil"></i>
                          </button>
                          <button class="btn btn-outline-danger" onclick="confirmDelete(<?= $konfigId ?>)">
                            <i class="bi bi-trash"></i>
                          </button>
                        </div>
                      </td>
                    </tr>
                    <?php 
                      }
                    } else {
                      echo '<tr><td colspan="12" class="text-center">Belum ada data konfigurasi ROP & SS.</td></tr>';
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

    <!-- Modal: Tambah Konfigurasi ROP & SS -->
    <div class="modal fade" id="modalTambahProduk" tabindex="-1" aria-labelledby="modalTambahProdukLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h1 class="modal-title fs-5" id="modalTambahProdukLabel">Tambah Konfigurasi ROP & SS</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form id="formTambahProduk" method="POST" action="">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Nama Bahan <span class="text-danger">*</span></label>
                  <select class="form-select" name="BahanBaku_ID" id="BahanBaku_ID" required>
                    <option value="">Pilih Nama Bahan</option>
                    <?php
                    if ($resultBahanBaku && mysqli_num_rows($resultBahanBaku) > 0) {
                      while($bahan = mysqli_fetch_assoc($resultBahanBaku)){
                        $bahanId = $bahan['BahanBaku_ID'];
                        $bahanNama = htmlspecialchars($bahan['namaBahan']);
                        echo "<option value=\"$bahanId\">$bahanNama</option>";
                      }
                    } else {
                      echo "<option value=\"\" disabled>Tidak ada data bahan baku</option>";
                    }
                    ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Pemakaian Harian Maksimum <span class="text-danger">*</span></label>
                  <input type="number" class="form-control" name="PakaiHariMaks" id="PakaiHariMaks" step="0.01" min="0" placeholder="0.00" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Rata-rata Pemakaian Harian <span class="text-danger">*</span></label>
                  <input type="number" class="form-control" name="AvgPakai" id="AvgPakai" step="0.01" min="0" placeholder="0.00" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Lead Time Maksimum <span class="text-danger">*</span></label>
                  <input type="number" class="form-control" name="LeadtimeMaks" id="LeadtimeMaks" min="0" placeholder="0" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Latest Lead Time <span class="text-danger">*</span></label>
                  <input type="number" class="form-control" name="latestLeadTime" id="latestLeadTime" min="0" placeholder="0" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Rata-rata Lead Time <span class="text-danger">*</span></label>
                  <input type="number" class="form-control" name="avgLeadTime" id="avgLeadTime" step="0.01" min="0" placeholder="0.00" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Lead Time Demand <span class="text-danger">*</span></label>
                  <input type="number" class="form-control" name="leadTimeDemand" id="leadTimeDemand" step="0.01" min="0" placeholder="0.00" required />
                </div>
              </div>
            </form>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
            <button type="submit" form="formTambahProduk" class="btn btn-primary">Simpan</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Edit Konfigurasi ROP & SS -->
    <div class="modal fade" id="modalEditProduk" tabindex="-1" aria-labelledby="modalEditProdukLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h1 class="modal-title fs-5" id="modalEditProdukLabel">Edit Konfigurasi ROP & SS</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form id="formEditProduk" method="POST" action="">
              <input type="hidden" name="konfigId" id="editKonfigId" />
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Nama Bahan <span class="text-danger">*</span></label>
                  <select class="form-select" name="BahanBaku_ID" id="editBahanBaku_ID" required>
                    <option value="">Pilih Nama Bahan</option>
                    <?php
                    // Query ulang untuk dropdown bahan baku
                    $queryBahanBakuEdit = "SELECT BahanBaku_ID, `$namaBahanColumn` as namaBahan FROM bahanbaku ORDER BY `$namaBahanColumn` ASC";
                    $resultBahanBakuEdit = @mysqli_query($koneksi, $queryBahanBakuEdit);
                    if ($resultBahanBakuEdit && mysqli_num_rows($resultBahanBakuEdit) > 0) {
                      while($bahan = mysqli_fetch_assoc($resultBahanBakuEdit)){
                        $bahanId = $bahan['BahanBaku_ID'];
                        $bahanNama = htmlspecialchars($bahan['namaBahan']);
                        echo "<option value=\"$bahanId\">$bahanNama</option>";
                      }
                    } else {
                      echo "<option value=\"\" disabled>Tidak ada data bahan baku</option>";
                    }
                    ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Pemakaian Harian Maksimum <span class="text-danger">*</span></label>
                  <input type="number" class="form-control" name="PakaiHariMaks" id="editPakaiHariMaks" step="0.01" min="0" placeholder="0.00" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Rata-rata Pemakaian Harian <span class="text-danger">*</span></label>
                  <input type="number" class="form-control" name="AvgPakai" id="editAvgPakai" step="0.01" min="0" placeholder="0.00" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Lead Time Maksimum <span class="text-danger">*</span></label>
                  <input type="number" class="form-control" name="LeadtimeMaks" id="editLeadtimeMaks" min="0" placeholder="0" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Latest Lead Time <span class="text-danger">*</span></label>
                  <input type="number" class="form-control" name="latestLeadTime" id="editLatestLeadTime" min="0" placeholder="0" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Rata-rata Lead Time <span class="text-danger">*</span></label>
                  <input type="number" class="form-control" name="avgLeadTime" id="editAvgLeadTime" step="0.01" min="0" placeholder="0.00" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Lead Time Demand <span class="text-danger">*</span></label>
                  <input type="number" class="form-control" name="leadTimeDemand" id="editLeadTimeDemand" step="0.01" min="0" placeholder="0.00" required />
                </div>
              </div>
            </form>
          </div>
          <div class="modal-footer">
            <button class="btn btn-light" data-bs-dismiss="modal">Batal</button>
            <button type="submit" form="formEditProduk" name="btnUpdateROPSS" class="btn btn-primary">Update</button>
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
      });
      
      // Fungsi untuk mengisi data ke modal edit
      function editROPSS(konfigId, bahanBakuId, pakaiHariMaks, avgPakai, leadtimeMaks, latestLeadTime, avgLeadTime, leadTimeDemand) {
        document.getElementById('editKonfigId').value = konfigId;
        document.getElementById('editBahanBaku_ID').value = bahanBakuId;
        document.getElementById('editPakaiHariMaks').value = pakaiHariMaks;
        document.getElementById('editAvgPakai').value = avgPakai;
        document.getElementById('editLeadtimeMaks').value = leadtimeMaks;
        document.getElementById('editLatestLeadTime').value = latestLeadTime;
        document.getElementById('editAvgLeadTime').value = avgLeadTime;
        document.getElementById('editLeadTimeDemand').value = leadTimeDemand;
      }
      
      // Fungsi untuk konfirmasi hapus
      function confirmDelete(id) {
        if (confirm('Apakah Anda yakin ingin menghapus konfigurasi ROP & SS ini?')) {
          window.location.href = 'ROP&SS.php?hapus=' + id;
        }
      }
      
      // Toggle chevron icon untuk menu Produk FRP
      document.addEventListener('DOMContentLoaded', function() {
        const produkFRPToggle = document.querySelector('a[href="#produkFRP"]');
        const produkFRPCollapse = document.getElementById('produkFRP');
        
        if (produkFRPToggle && produkFRPCollapse) {
          const produkFRPChevron = produkFRPToggle.querySelector('.bi-chevron-up, .bi-chevron-down');
          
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

