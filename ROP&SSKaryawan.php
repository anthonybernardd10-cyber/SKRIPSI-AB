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
                    </tr>
                    <?php 
                      }
                    } else {
                      echo '<tr><td colspan="11" class="text-center">Belum ada data konfigurasi ROP & SS.</td></tr>';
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

