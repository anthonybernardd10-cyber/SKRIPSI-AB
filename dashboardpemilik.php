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

// Query untuk menghitung total produk
$queryTotalProduk = "SELECT COUNT(*) as total FROM produkfrp";
$resultTotalProduk = mysqli_query($koneksi, $queryTotalProduk);
$rowTotalProduk = mysqli_fetch_assoc($resultTotalProduk);
$totalProduk = $rowTotalProduk['total'] ?? 0;

// Query untuk menghitung total bahan baku
$queryTotalBahanBaku = "SELECT COUNT(*) as total FROM bahanbaku";
$resultTotalBahanBaku = mysqli_query($koneksi, $queryTotalBahanBaku);
$rowTotalBahanBaku = mysqli_fetch_assoc($resultTotalBahanBaku);
$totalBahanBaku = $rowTotalBahanBaku['total'] ?? 0;

// Query untuk menghitung total suppliers
$queryTotalSuppliers = "SELECT COUNT(*) as total FROM suppliers";
$resultTotalSuppliers = mysqli_query($koneksi, $queryTotalSuppliers);
$rowTotalSuppliers = mysqli_fetch_assoc($resultTotalSuppliers);
$totalSuppliers = $rowTotalSuppliers['total'] ?? 0;

// Query untuk menghitung total karyawan
$queryTotalKaryawan = "SELECT COUNT(*) as total FROM users";
$resultTotalKaryawan = mysqli_query($koneksi, $queryTotalKaryawan);
$rowTotalKaryawan = mysqli_fetch_assoc($resultTotalKaryawan);
$totalKaryawan = $rowTotalKaryawan['total'] ?? 0;

// Query untuk mengambil data Item Perlu Reorder (hanya yang stok < ROP)
$queryReorder = "SELECT 
                    b.BahanBaku_ID,
                    b.namaBahanBaku as namaBahan,
                    b.stok,
                    r.ReorderPoint as ROP
                  FROM bahanbaku b
                  INNER JOIN rop_ss r ON b.BahanBaku_ID = r.BahanBaku_ID
                  WHERE b.stok < r.ReorderPoint
                  ORDER BY b.BahanBaku_ID DESC";
$resultReorder = mysqli_query($koneksi, $queryReorder);

// Pagination untuk Data Inventory
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 4; // Jumlah data per halaman (maksimal 4 produk per halaman)
$offset = ($page - 1) * $perPage;

// Query untuk menghitung total data Inventory
$queryCountInventory = "SELECT COUNT(*) as total FROM produkfrp";
$resultCountInventory = mysqli_query($koneksi, $queryCountInventory);
$rowCountInventory = mysqli_fetch_assoc($resultCountInventory);
$totalInventory = intval($rowCountInventory['total'] ?? 0);
$totalPages = $totalInventory > 0 ? max(1, ceil($totalInventory / $perPage)) : 0;

// Query untuk mengambil data Inventory (Produk FRP) dengan pagination
$queryInventory = "SELECT 
                     p.Produk_ID,
                     p.namaProduk,
                     p.spesifikasi,
                     p.satuan,
                     p.unit,
                     p.harga,
                     k.namaKategoriFRP as kategori,
                     k.KategoriFRP_ID
                   FROM produkfrp p
                   LEFT JOIN kategoriprodukfrp k ON p.KategoriFRP_ID = k.KategoriFRP_ID
                   ORDER BY p.Produk_ID ASC
                   LIMIT $perPage OFFSET $offset";
$resultInventory = mysqli_query($koneksi, $queryInventory);

// Query untuk mengambil data kategori untuk dropdown
$queryKategori = "SELECT KategoriFRP_ID, namaKategoriFRP FROM kategoriprodukfrp ORDER BY namaKategoriFRP ASC";
$resultKategori = mysqli_query($koneksi, $queryKategori);
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dashboard Inventory Biofilter Mandiri Fibertech</title>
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
    <link rel="stylesheet" href="dashboardpemilik.css" />
  </head>
  <body>
    <!-- Top Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top shadow-sm">
      <div class="container-fluid">
        <a class="navbar-brand fw-semibold d-flex align-items-center fs-4" href="#">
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
          <div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
            <div>
              <h1 class="h4 mb-1">Dashboard Inventory Pemilik</h1>
            </div>
          </div>

          <!-- KPI Cards -->
          <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-lg-3">
              <div class="card kpi-card shadow-sm">
                <div class="card-body">
                  <div class="d-flex justify-content-between align-items-center">
                    <div>
                      <p class="text-secondary text-uppercase small mb-1">Total Produk</p>
                      <h2 class="fs-3 mb-0"><?= number_format($totalProduk, 0, ',', '.') ?></h2>
                    </div>
                    <div class="kpi-icon bg-primary-subtle text-primary">
                      <i class="bi bi-box-seam"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
              <div class="card kpi-card shadow-sm">
                <div class="card-body">
                  <div class="d-flex justify-content-between align-items-center">
                    <div>
                      <p class="text-secondary text-uppercase small mb-1">Total Bahan Baku</p>
                      <h2 class="fs-3 mb-0"><?= number_format($totalBahanBaku, 0, ',', '.') ?></h2>
                    </div>
                    <div class="kpi-icon bg-primary-subtle text-primary">
                      <i class="bi bi-layers"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
              <div class="card kpi-card shadow-sm">
                <div class="card-body">
                  <div class="d-flex justify-content-between align-items-center">
                    <div>
                      <p class="text-secondary text-uppercase small mb-1">Total Suppliers</p>
                      <h2 class="fs-3 mb-0"><?= number_format($totalSuppliers, 0, ',', '.') ?></h2>
                    </div>
                    <div class="kpi-icon bg-primary-subtle text-primary">
                      <i class="bi bi-people"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
              <div class="card kpi-card shadow-sm">
                <div class="card-body">
                  <div class="d-flex justify-content-between align-items-center">
                    <div>
                      <p class="text-secondary text-uppercase small mb-1">TOTAL KARYAWAN</p>
                      <h2 class="fs-3 mb-0"><?= number_format($totalKaryawan, 0, ',', '.') ?></h2>
                    </div>
                    <div class="kpi-icon bg-primary-subtle text-primary">
                      <i class="bi bi-person"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Inventory Table -->
          <div class="card shadow-sm mb-4">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between bg-body">
              <div class="d-flex align-items-center gap-2">
                <i class="bi bi-boxes"></i>
                <span class="fw-semibold">Data Inventory Produk</span>
              </div>
              <div class="d-flex gap-2">
                <div class="input-group input-group-sm">
                  <span class="input-group-text bg-body-tertiary border-end-0"><i class="bi bi-search"></i></span>
                  <input type="text" id="searchInventory" class="form-control border-start-0" placeholder="Cari nama produk" />
                </div>
                <select id="filterKategori" class="form-select form-select-sm w-auto">
                  <option value="">Semua Kategori</option>
                  <?php
                  if ($resultKategori && mysqli_num_rows($resultKategori) > 0) {
                    while($rowKategori = mysqli_fetch_assoc($resultKategori)) {
                      $kategoriId = $rowKategori['KategoriFRP_ID'];
                      $namaKategori = htmlspecialchars($rowKategori['namaKategoriFRP']);
                      echo '<option value="' . $kategoriId . '">' . $namaKategori . '</option>';
                    }
                  }
                  ?>
                </select>
              </div>
            </div>
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0" id="inventoryTable">
                <thead class="table-light">
                  <tr>
                    <th>No</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Spesifikasi</th>
                    <th>Satuan</th>
                    <th>Unit</th>
                    <th>Harga</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  if ($resultInventory && mysqli_num_rows($resultInventory) > 0) {
                    $no = $offset + 1; // Nomor urut dimulai dari offset + 1 agar berlanjut dari halaman sebelumnya
                    while($rowInv = mysqli_fetch_assoc($resultInventory)) {
                      $produkId = $rowInv['Produk_ID'];
                      $namaProduk = htmlspecialchars($rowInv['namaProduk'] ?? '-');
                      $kategori = htmlspecialchars($rowInv['kategori'] ?? '-');
                      $kategoriId = $rowInv['KategoriFRP_ID'] ?? 0;
                      $spesifikasi = htmlspecialchars($rowInv['spesifikasi'] ?? '-');
                      $satuan = htmlspecialchars($rowInv['satuan'] ?? '-');
                      $unit = intval($rowInv['unit'] ?? 0);
                      $harga = floatval($rowInv['harga'] ?? 0);
                  ?>
                  <tr data-kategori-id="<?= $kategoriId ?>">
                    <td><?= $no++ ?></td>
                    <td class="nama-produk"><?= $namaProduk ?></td>
                    <td><?= $kategori ?></td>
                    <td><?= $spesifikasi ?></td>
                    <td><?= $satuan ?></td>
                    <td>
                      <?php
                      if ($unit >= 1) {
                        $badgeClass = 'bg-success-subtle text-success';
                      } else {
                        $badgeClass = 'bg-danger-subtle text-danger';
                      }
                      ?>
                      <span class="badge <?= $badgeClass ?>"><?= number_format($unit, 0, ',', '.') ?></span>
                    </td>
                    <td>Rp. <?= number_format($harga, 0, ',', '.') ?></td>
                    <td>
                      <a href="ProdukFRP.php" class="btn btn-outline-primary btn-sm" title="Lihat Detail"><i class="bi bi-eye"></i></a>
                    </td>
                  </tr>
                  <?php
                    }
                  } else {
                    echo '<tr><td colspan="8" class="text-center">Belum ada data inventory.</td></tr>';
                  }
                  ?>
                </tbody>
              </table>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center">
              <small class="text-secondary">
                Menampilkan <?= $totalInventory > 0 ? ($offset + 1) : '0' ?>–<?= min($offset + $perPage, $totalInventory) ?> dari <?= $totalInventory ?> Produk
              </small>
              <?php if ($totalInventory > 0 && $totalPages > 0): ?>
              <nav>
                <ul class="pagination pagination-sm mb-0">
                  <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item">
                      <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                    </li>
                  <?php endfor; ?>
                </ul>
              </nav>
              <?php endif; ?>
            </div>
          </div>

          <!-- Cadangan Stok Item -->
          <div class="row g-3">
            <div class="col-12 col-lg-6">
              <div class="card shadow-sm h-100">
                <div class="card-header bg-body">
                  <i class="bi bi-box-seam me-2"></i>
                  Cadangan Stok Item
                </div>
                <div class="card-body">
                  <div class="table-responsive">
                    <table class="table table-sm align-middle" id="cadanganTable">
                      <thead class="table-light">
                        <tr>
                          <th style="font-size: 0.875rem; font-weight: 600; line-height: 1.5; padding: 0.5rem 0.75rem; min-height: 2.5rem; text-align: left;">No</th>
                          <th style="font-size: 0.875rem; font-weight: 600; line-height: 1.5; padding: 0.5rem 0.75rem; min-height: 2.5rem; text-align: left;">Nama Bahan</th>
                          <th style="font-size: 0.875rem; font-weight: 600; line-height: 1.5; padding: 0.5rem 0.75rem; min-height: 2.5rem; text-align: left;">Stok</th>
                          <th style="font-size: 0.875rem; font-weight: 600; line-height: 1.5; padding: 0.5rem 0.75rem; min-height: 2.5rem; text-align: left;">SS</th>
                          <th style="font-size: 0.875rem; font-weight: 600; line-height: 1.5; padding: 0.5rem 0.75rem; min-height: 2.5rem; text-align: center !important;">Info</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        // Query untuk mengambil data bahan baku dengan SS dari ROP&SS
                        // Hanya menampilkan bahan yang ada di ROP&SS
                        $queryCadangan = "SELECT 
                                            b.BahanBaku_ID,
                                            b.namaBahanBaku as namaBahan,
                                            b.stok,
                                            COALESCE(r.SafetyStock, 0) as SS
                                          FROM bahanbaku b
                                          INNER JOIN rop_ss r ON b.BahanBaku_ID = r.BahanBaku_ID
                                          WHERE b.KategoriBB_ID IS NOT NULL AND b.KategoriBB_ID > 0
                                          ORDER BY b.BahanBaku_ID DESC";
                        $resultCadangan = mysqli_query($koneksi, $queryCadangan);
                        
                        if ($resultCadangan && mysqli_num_rows($resultCadangan) > 0) {
                          $no = 1;
                          while($rowCadangan = mysqli_fetch_assoc($resultCadangan)) {
                            $namaBahan = htmlspecialchars($rowCadangan['namaBahan'] ?? '-');
                            $stok = floatval($rowCadangan['stok'] ?? 0);
                            $ss = floatval($rowCadangan['SS'] ?? 0);
                            
                            // Logika: stok < SS = Kurang (kuning), stok >= SS = Aman (hijau)
                            if ($stok < $ss) {
                              $status = 'Kurang';
                              $statusClass = 'btn-warning';
                            } else {
                              $status = 'Aman';
                              $statusClass = 'btn-success';
                            }
                        ?>
                        <tr style="height: 2.5rem;">
                          <td style="font-size: 0.875rem; line-height: 1.5; padding: 0.5rem 0.75rem; text-align: left; vertical-align: middle;"><?= $no++ ?></td>
                          <td style="font-size: 0.875rem; line-height: 1.5; padding: 0.5rem 0.75rem; text-align: left; vertical-align: middle;"><?= $namaBahan ?></td>
                          <td style="font-size: 0.875rem; line-height: 1.5; padding: 0.5rem 0.75rem; text-align: left; vertical-align: middle;"><?= number_format($stok, 0, ',', '.') ?></td>
                          <td style="font-size: 0.875rem; line-height: 1.5; padding: 0.5rem 0.75rem; text-align: left; vertical-align: middle;"><?= number_format($ss, 2, ',', '.') ?></td>
                          <td style="font-size: 0.875rem; line-height: 1.5; padding: 0.5rem 0.75rem; text-align: center !important; vertical-align: middle;">
                            <?php
                            if ($statusClass == 'btn-success') {
                              $badgeClass = 'bg-success text-white';
                            } else {
                              $badgeClass = 'bg-warning text-dark';
                            }
                            ?>
                            <span class="badge <?= $badgeClass ?>"><?= $status ?></span>
                          </td>
                        </tr>
                        <?php
                          }
                        } else {
                          echo '<tr><td colspan="5" class="text-center">Belum ada data cadangan stok.</td></tr>';
                        }
                        ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-12 col-lg-6">
              <div class="card shadow-sm h-100">
                <div class="card-header bg-body">
                  <i class="bi bi-clipboard-check me-2"></i>
                  Item Perlu Reorder
                </div>
                <div class="card-body">
                  <div class="table-responsive">
                    <table class="table table-sm align-middle" id="reorderTable">
                      <thead class="table-light">
                        <tr>
                          <th style="font-size: 0.875rem; font-weight: 600; line-height: 1.5; padding: 0.5rem 0.75rem; min-height: 2.5rem; text-align: left;">No</th>
                          <th style="font-size: 0.875rem; font-weight: 600; line-height: 1.5; padding: 0.5rem 0.75rem; min-height: 2.5rem; text-align: left;">Nama Bahan</th>
                          <th style="font-size: 0.875rem; font-weight: 600; line-height: 1.5; padding: 0.5rem 0.75rem; min-height: 2.5rem; text-align: left;">Stok</th>
                          <th style="font-size: 0.875rem; font-weight: 600; line-height: 1.5; padding: 0.5rem 0.75rem; min-height: 2.5rem; text-align: left;">ROP</th>
                          <th style="font-size: 0.875rem; font-weight: 600; line-height: 1.5; padding: 0.5rem 0.75rem; min-height: 2.5rem; text-align: center !important;">Info</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        if ($resultReorder && mysqli_num_rows($resultReorder) > 0) {
                          $no = 1;
                          while($rowReorder = mysqli_fetch_assoc($resultReorder)) {
                            $namaBahan = htmlspecialchars($rowReorder['namaBahan'] ?? '-');
                            $stok = intval($rowReorder['stok'] ?? 0);
                            $rop = floatval($rowReorder['ROP'] ?? 0);
                        ?>
                        <tr style="height: 2.5rem;">
                          <td style="font-size: 0.875rem; line-height: 1.5; padding: 0.5rem 0.75rem; text-align: left; vertical-align: middle;"><?= $no++ ?></td>
                          <td style="font-size: 0.875rem; line-height: 1.5; padding: 0.5rem 0.75rem; text-align: left; vertical-align: middle;"><?= $namaBahan ?></td>
                          <td style="font-size: 0.875rem; line-height: 1.5; padding: 0.5rem 0.75rem; text-align: left; vertical-align: middle;"><?= number_format($stok, 0, ',', '.') ?></td>
                          <td style="font-size: 0.875rem; line-height: 1.5; padding: 0.5rem 0.75rem; text-align: left; vertical-align: middle;"><?= number_format($rop, 2, ',', '.') ?></td>
                          <td style="font-size: 0.875rem; line-height: 1.5; padding: 0.5rem 0.75rem; text-align: right; vertical-align: middle; padding-right: 8px;">
                            <span class="badge bg-warning text-dark">Pesan Kembali</span>
                          </td>
                        </tr>
                        <?php
                          }
                        } else {
                          echo '<tr><td colspan="5" class="text-center">Belum ada data reorder.</td></tr>';
                        }
                        ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </main>
      </div>
    </div>

    <!-- Modal: Detail Item -->
    <div class="modal fade" id="modalDetailItem" tabindex="-1" aria-labelledby="modalDetailItemLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h1 class="modal-title fs-5" id="modalDetailItemLabel">Detail Item</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-6">
                <div class="border rounded p-3 h-100">
                  <div class="d-flex align-items-center mb-2">
                    <i class="bi bi-info-circle me-2"></i>
                    <strong>Informasi</strong>
                  </div>
                  <dl class="row mb-0 small">
                    <dt class="col-5 text-secondary">Kode</dt><dd class="col-7">BFM-001</dd>
                    <dt class="col-5 text-secondary">Nama</dt><dd class="col-7">Biofilter Media 1"</dd>
                    <dt class="col-5 text-secondary">Kategori</dt><dd class="col-7">Filter Media</dd>
                    <dt class="col-5 text-secondary">Satuan</dt><dd class="col-7">pcs</dd>
                  </dl>
                </div>
              </div>
              <div class="col-md-6">
                <div class="border rounded p-3 h-100">
                  <div class="d-flex align-items-center mb-2">
                    <i class="bi bi-geo-alt me-2"></i>
                    <strong>Gudang & Lokasi</strong>
                  </div>
                  <dl class="row mb-0 small">
                    <dt class="col-5 text-secondary">Gudang</dt><dd class="col-7">Gudang A</dd>
                    <dt class="col-5 text-secondary">Rak</dt><dd class="col-7">R-12</dd>
                    <dt class="col-5 text-secondary">Stok</dt><dd class="col-7"><span class="badge bg-success-subtle text-success">230</span></dd>
                    <dt class="col-5 text-secondary">Min Stok</dt><dd class="col-7">50</dd>
                  </dl>
                </div>
              </div>
              <div class="col-12">
                <div class="border rounded p-3">
                  <div class="d-flex align-items-center mb-2">
                    <i class="bi bi-activity me-2"></i>
                    <strong>Riwayat Transaksi</strong>
                  </div>
                  <div class="table-responsive">
                    <table class="table table-sm">
                      <thead class="table-light">
                        <tr>
                          <th>Tanggal</th>
                          <th>Jenis</th>
                          <th>Kuantitas</th>
                          <th>Keterangan</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr>
                          <td>20-10-2025</td>
                          <td class="text-success">Masuk</td>
                          <td>+120</td>
                          <td>PT. Sumber Jaya</td>
                        </tr>
                        <tr>
                          <td>19-10-2025</td>
                          <td class="text-danger">Keluar</td>
                          <td>-6</td>
                          <td>Proyek A</td>
                        </tr>
                        <tr>
                          <td>17-10-2025</td>
                          <td class="text-warning">Penyesuaian</td>
                          <td>+2</td>
                          <td>Audit Stok</td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
            <button class="btn btn-primary">Edit Item</button>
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
      // Toggle chevron icon untuk menu Produk FRP
      document.addEventListener('DOMContentLoaded', function() {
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
          });
          
          bahanBakuCollapse.addEventListener('hide.bs.collapse', function() {
            if (bahanBakuChevron) {
              bahanBakuChevron.classList.remove('bi-chevron-up');
              bahanBakuChevron.classList.add('bi-chevron-down');
            }
          });
        }
        
        // Fungsi Search dan Filter untuk Data Inventory
        const searchInventory = document.getElementById('searchInventory');
        const filterKategori = document.getElementById('filterKategori');
        const inventoryTable = document.getElementById('inventoryTable');
        
        if (searchInventory && filterKategori && inventoryTable) {
          function filterInventoryTable() {
            const searchValue = (searchInventory.value || '').toLowerCase().trim();
            const kategoriValue = filterKategori.value || '';
            const rows = inventoryTable.querySelectorAll('tbody tr');
            let visibleCount = 0;
            
            rows.forEach((row) => {
              // Skip baris dengan colspan (pesan "Belum ada data")
              if (row.querySelector('td[colspan]')) {
                row.style.display = 'none';
                return;
              }
              
              const namaProdukCell = row.querySelector('.nama-produk');
              const namaProduk = namaProdukCell ? namaProdukCell.textContent.toLowerCase().trim() : '';
              const kategoriId = row.getAttribute('data-kategori-id') || '';
              
              // Filter berdasarkan search dan kategori
              const matchSearch = searchValue === '' || namaProduk.includes(searchValue);
              const matchKategori = kategoriValue === '' || kategoriId === kategoriValue;
              
              if (matchSearch && matchKategori) {
                row.style.display = '';
                visibleCount++;
              } else {
                row.style.display = 'none';
              }
            });
          }
          
          searchInventory.addEventListener('input', filterInventoryTable);
          filterKategori.addEventListener('change', filterInventoryTable);
        }
        
      });
    </script>
  </body>
</html>
