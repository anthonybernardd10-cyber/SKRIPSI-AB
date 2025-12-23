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
// PROSES HAPUS DETAIL
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['hapus'])) {
    $detailId = isset($_GET['hapus']) ? intval($_GET['hapus']) : 0;
    
    if ($detailId > 0) {
        $stmt = mysqli_prepare($koneksi, "DELETE FROM detailbahanbakuprodukFRP WHERE DetailBBFRP_ID = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $detailId);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                echo "<script>alert('Data detail berhasil dihapus');window.location='DetailBahanBakuProdukFRP.php';</script>";
                exit;
            } else {
                $error = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
                echo "<script>alert('Terjadi kesalahan saat menghapus data: " . addslashes($error) . "');window.location='DetailBahanBakuProdukFRP.php';</script>";
                exit;
            }
        }
    }
}

// Hapus semua detail untuk produk tertentu
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['hapusProduk'])) {
    $produkId = isset($_GET['hapusProduk']) ? intval($_GET['hapusProduk']) : 0;
    
    if ($produkId > 0) {
        $stmt = mysqli_prepare($koneksi, "DELETE FROM detailbahanbakuprodukFRP WHERE Produk_ID = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $produkId);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                echo "<script>alert('Semua data detail bahan baku & produk berhasil dihapus');window.location='DetailBahanBakuProdukFRP.php';</script>";
                exit;
            } else {
                $error = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
                echo "<script>alert('Terjadi kesalahan saat menghapus data: " . addslashes($error) . "');window.location='DetailBahanBakuProdukFRP.php';</script>";
                exit;
            }
        }
    }
}


// ============================================
// PROSES EDIT DETAIL
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnUpdateDetail'])) {
    $produkIdBaru = isset($_POST['produkId']) ? intval($_POST['produkId']) : 0;
    $produkIdAsal = isset($_POST['originalProdukId']) ? intval($_POST['originalProdukId']) : $produkIdBaru;
    $detailIds = isset($_POST['detailId']) ? $_POST['detailId'] : [];
    $bahanBakuIds = isset($_POST['editBahanBakuId']) ? $_POST['editBahanBakuId'] : [];
    $qtyPemakaians = isset($_POST['editQtyPemakaian']) ? $_POST['editQtyPemakaian'] : [];

    if ($produkIdBaru <= 0 || $produkIdAsal <= 0) {
        echo "<script>alert('Produk harus dipilih!');window.location='DetailBahanBakuProdukFRP.php';</script>";
        exit;
    }

    if (!is_array($detailIds) || !is_array($bahanBakuIds) || !is_array($qtyPemakaians)) {
        echo "<script>alert('Data detail tidak valid!');window.location='DetailBahanBakuProdukFRP.php';</script>";
        exit;
    }

    if (count($bahanBakuIds) !== count($qtyPemakaians) || count($detailIds) !== count($bahanBakuIds)) {
        echo "<script>alert('Data detail tidak lengkap!');window.location='DetailBahanBakuProdukFRP.php';</script>";
        exit;
    }

    $detailRows = [];
    foreach ($bahanBakuIds as $index => $bahanIdRaw) {
        $detailId = isset($detailIds[$index]) ? intval($detailIds[$index]) : 0;
        $bahanId = intval($bahanIdRaw);
        $qty = isset($qtyPemakaians[$index]) ? floatval($qtyPemakaians[$index]) : 0;

        if ($bahanId <= 0 || $qty <= 0) {
            echo "<script>alert('Bahan baku dan Qty harus diisi dengan benar!');window.location='DetailBahanBakuProdukFRP.php';</script>";
            exit;
        }

        $detailRows[] = [
            'detailId' => $detailId,
            'bahanId' => $bahanId,
            'qty' => $qty
        ];
    }

    if (empty($detailRows)) {
        echo "<script>alert('Tidak ada detail yang dikirimkan!');window.location='DetailBahanBakuProdukFRP.php';</script>";
        exit;
    }

    // Pastikan tidak ada bahan baku yang sama dalam satu produk
    $seenBahan = [];
    foreach ($detailRows as $row) {
        if (in_array($row['bahanId'], $seenBahan, true)) {
            echo "<script>alert('Bahan baku tidak boleh duplikat dalam satu produk!');window.location='DetailBahanBakuProdukFRP.php';</script>";
            exit;
        }
        $seenBahan[] = $row['bahanId'];
    }

    mysqli_begin_transaction($koneksi);
    try {
        // Ambil semua detail ID yang ada untuk produk asal
        $existingIds = [];
        $existingStmt = mysqli_prepare($koneksi, "SELECT DetailBBFRP_ID FROM detailbahanbakuprodukFRP WHERE Produk_ID = ?");
        if ($existingStmt) {
            mysqli_stmt_bind_param($existingStmt, 'i', $produkIdAsal);
            mysqli_stmt_execute($existingStmt);
            $existingResult = mysqli_stmt_get_result($existingStmt);
            if ($existingResult) {
                while ($row = mysqli_fetch_assoc($existingResult)) {
                    $existingIds[] = intval($row['DetailBBFRP_ID']);
                }
            }
            mysqli_stmt_close($existingStmt);
        }

        $updateStmt = mysqli_prepare($koneksi, "UPDATE detailbahanbakuprodukFRP SET Produk_ID = ?, BahanBaku_ID = ?, QtyPemakaian = ? WHERE DetailBBFRP_ID = ?");
        $insertStmt = mysqli_prepare($koneksi, "INSERT INTO detailbahanbakuprodukFRP (Produk_ID, BahanBaku_ID, QtyPemakaian) VALUES (?, ?, ?)");
        $deleteStmt = mysqli_prepare($koneksi, "DELETE FROM detailbahanbakuprodukFRP WHERE DetailBBFRP_ID = ?");
        $checkDuplicateStmt = mysqli_prepare($koneksi, "SELECT DetailBBFRP_ID FROM detailbahanbakuprodukFRP WHERE Produk_ID = ? AND BahanBaku_ID = ? AND DetailBBFRP_ID != ? LIMIT 1");

        if (!$updateStmt || !$insertStmt || !$deleteStmt || !$checkDuplicateStmt) {
            throw new Exception('Gagal mempersiapkan statement database.');
        }

        $processedIds = [];

        foreach ($detailRows as $row) {
            $detailId = $row['detailId'];
            $bahanId = $row['bahanId'];
            $qty = $row['qty'];

            // Cek duplikasi terhadap data lain di database
            mysqli_stmt_bind_param($checkDuplicateStmt, 'iii', $produkIdBaru, $bahanId, $detailId);
            mysqli_stmt_execute($checkDuplicateStmt);
            $dupResult = mysqli_stmt_get_result($checkDuplicateStmt);
            if ($dupResult) {
                $dupCount = mysqli_num_rows($dupResult);
                mysqli_free_result($dupResult);
            } else {
                $dupCount = 0;
            }
            if ($dupCount > 0) {
                throw new Exception('Bahan baku sudah terdaftar untuk produk tersebut.');
            }

            if ($detailId > 0) {
                mysqli_stmt_bind_param($updateStmt, 'iidi', $produkIdBaru, $bahanId, $qty, $detailId);
                if (!mysqli_stmt_execute($updateStmt)) {
                    throw new Exception(mysqli_stmt_error($updateStmt));
                }
                $processedIds[] = $detailId;
            } else {
                mysqli_stmt_bind_param($insertStmt, 'iid', $produkIdBaru, $bahanId, $qty);
                if (!mysqli_stmt_execute($insertStmt)) {
                    throw new Exception(mysqli_stmt_error($insertStmt));
                }
                $processedIds[] = mysqli_insert_id($koneksi);
            }
        }

        // Hapus detail yang tidak lagi dikirim
        $idsToDelete = array_diff($existingIds, array_filter($processedIds));
        foreach ($idsToDelete as $deleteId) {
            mysqli_stmt_bind_param($deleteStmt, 'i', $deleteId);
            if (!mysqli_stmt_execute($deleteStmt)) {
                throw new Exception(mysqli_stmt_error($deleteStmt));
            }
        }

        mysqli_commit($koneksi);

        mysqli_stmt_close($updateStmt);
        mysqli_stmt_close($insertStmt);
        mysqli_stmt_close($deleteStmt);
        mysqli_stmt_close($checkDuplicateStmt);

        echo "<script>alert('Data detail berhasil diperbarui');window.location='DetailBahanBakuProdukFRP.php';</script>";
        exit;
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        $msg = addslashes($e->getMessage());
        echo "<script>alert('Terjadi kesalahan saat memperbarui data: {$msg}');window.location='DetailBahanBakuProdukFRP.php';</script>";
        exit;
    }
}

// ============================================
// PROSES TAMBAH DETAIL
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnSimpanDetail'])) {
    $produkId = isset($_POST['produkId']) ? intval($_POST['produkId']) : 0;
    $bahanBakuIds = isset($_POST['bahanBakuId']) ? $_POST['bahanBakuId'] : [];
    $qtyPemakaians = isset($_POST['qtyPemakaian']) ? $_POST['qtyPemakaian'] : [];
    
    if ($produkId <= 0 || empty($bahanBakuIds) || empty($qtyPemakaians)) {
        echo "<script>alert('Semua field harus diisi dengan benar!');window.location='DetailBahanBakuProdukFRP.php';</script>";
        exit;
    }
    
    // Pastikan jumlah bahan baku dan qty sama
    if (count($bahanBakuIds) != count($qtyPemakaians)) {
        echo "<script>alert('Jumlah bahan baku dan qty pemakaian harus sama!');window.location='DetailBahanBakuProdukFRP.php';</script>";
        exit;
    }
    
    $successCount = 0;
    $errorMessages = [];
    
    // Insert setiap bahan baku
    foreach ($bahanBakuIds as $index => $bahanBakuId) {
        $bahanBakuId = intval($bahanBakuId);
        $qtyPemakaian = floatval($qtyPemakaians[$index] ?? 0);
        
        if ($bahanBakuId <= 0 || $qtyPemakaian <= 0) {
            continue;
        }
        
        // Cek apakah kombinasi Produk_ID dan BahanBaku_ID sudah ada
        $checkStmt = mysqli_prepare($koneksi, "SELECT DetailBBFRP_ID FROM detailbahanbakuprodukFRP WHERE Produk_ID = ? AND BahanBaku_ID = ? LIMIT 1");
        if ($checkStmt) {
            mysqli_stmt_bind_param($checkStmt, 'ii', $produkId, $bahanBakuId);
            mysqli_stmt_execute($checkStmt);
            $checkResult = mysqli_stmt_get_result($checkStmt);
            if ($checkResult && mysqli_num_rows($checkResult) > 0) {
                mysqli_stmt_close($checkStmt);
                continue; // Skip jika sudah ada
            }
            mysqli_stmt_close($checkStmt);
        }
        
        $stmt = mysqli_prepare($koneksi, "INSERT INTO detailbahanbakuprodukFRP (Produk_ID, BahanBaku_ID, QtyPemakaian) VALUES (?, ?, ?)");
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'iid', $produkId, $bahanBakuId, $qtyPemakaian);
            
            if (mysqli_stmt_execute($stmt)) {
                $successCount++;
            } else {
                $errorMessages[] = mysqli_stmt_error($stmt);
            }
            mysqli_stmt_close($stmt);
        }
    }
    
    if ($successCount > 0) {
        echo "<script>alert('Data detail berhasil ditambahkan');window.location='DetailBahanBakuProdukFRP.php';</script>";
        exit;
    } else {
        $errorMsg = !empty($errorMessages) ? implode(', ', $errorMessages) : 'Semua data sudah ada atau terjadi kesalahan';
        echo "<script>alert('Terjadi kesalahan: " . addslashes($errorMsg) . "');window.location='DetailBahanBakuProdukFRP.php';</script>";
        exit;
    }
}

// Query untuk mengambil data produk
$queryProduk = "SELECT Produk_ID, namaProduk FROM produkfrp ORDER BY namaProduk ASC";
$resultProduk = mysqli_query($koneksi, $queryProduk);

// Query untuk mengambil data bahan baku
$queryBahanBaku = "SELECT BahanBaku_ID, namaBahanBaku, satuan FROM bahanbaku ORDER BY namaBahanBaku ASC";
$resultBahanBaku = mysqli_query($koneksi, $queryBahanBaku);
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Detail Bahan Baku & Produk FRP - Biofilter Mandiri Fibertech</title>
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

      /* Hilangkan border bawah untuk baris yang sama produk */
      #produkTable tbody tr {
        border-bottom: 1px solid #dee2e6;
      }

      /* Hilangkan spinner pada input number */
      input[type=number]::-webkit-inner-spin-button,
      input[type=number]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
      }
      input[type=number] {
        -moz-appearance: textfield;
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
            <h1 class="h4 mb-1">Detail Bahan Baku & Produk FRP</h1>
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
                <button class="btn btn-outline-dark" data-bs-toggle="modal" data-bs-target="#modalTambahDetail">
                  <i class="bi bi-plus-circle me-2"></i>Tambah Detail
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
                      <th>Nama Bahan</th>
                      <th>Opsi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    // Query untuk mengambil data dengan GROUP BY Produk_ID
                    $query = "SELECT 
                                d.Produk_ID,
                                p.namaProduk,
                                GROUP_CONCAT(
                                  CONCAT(b.namaBahanBaku, ' (', d.QtyPemakaian, ' ', b.satuan, ')')
                                  ORDER BY b.namaBahanBaku
                                  SEPARATOR ', '
                                ) as bahanBakuList,
                                GROUP_CONCAT(
                                  CONCAT(
                                    d.DetailBBFRP_ID, ':',
                                    d.BahanBaku_ID, ':',
                                    d.QtyPemakaian, ':',
                                    REPLACE(REPLACE(IFNULL(b.namaBahanBaku, ''), ':', ' - '), '|', ' / '), ':',
                                    IFNULL(b.satuan, '')
                                  )
                                  ORDER BY b.namaBahanBaku
                                  SEPARATOR '|'
                                ) as detailData
                              FROM detailbahanbakuprodukFRP d
                              LEFT JOIN produkfrp p ON d.Produk_ID = p.Produk_ID
                              LEFT JOIN bahanbaku b ON d.BahanBaku_ID = b.BahanBaku_ID
                              GROUP BY d.Produk_ID, p.namaProduk
                              ORDER BY p.namaProduk ASC";
                    $result = mysqli_query($koneksi, $query);
                    
                    if ($result && mysqli_num_rows($result) > 0) {
                        $no = 1;
                        while($row = mysqli_fetch_assoc($result)){
                            $produkId = $row['Produk_ID'];
                            $namaProduk = htmlspecialchars($row['namaProduk'] ?? '');
                            $bahanBakuList = htmlspecialchars($row['bahanBakuList'] ?? '');
                            $detailData = $row['detailData'] ?? '';
                            // Ambil detail ID pertama untuk edit (akan edit detail pertama)
                            $firstDetailId = !empty($detailData) ? explode('|', $detailData)[0] : '';
                            $firstDetailParts = !empty($firstDetailId) ? explode(':', $firstDetailId) : [];
                            $firstDetailIdValue = !empty($firstDetailParts) ? $firstDetailParts[0] : '';
                    ?>
                    <tr>
                      <td><?= $no++ ?></td>
                      <td><?= $namaProduk ?></td>
                      <td><?= $bahanBakuList ?></td>
                      <td>
                        <div class="btn-group btn-group-sm">
                          <button type="button"
                                  class="btn btn-outline-primary"
                                  data-produk="<?= $produkId ?>"
                                  data-detail="<?= htmlspecialchars($detailData ?? '', ENT_QUOTES) ?>"
                                  onclick="openEditModal(this)">
                            <i class="bi bi-pencil"></i>
                          </button>
                          <button class="btn btn-outline-danger" onclick="confirmDelete(<?= $produkId ?>, '<?= addslashes($namaProduk) ?>')">
                            <i class="bi bi-trash"></i>
                          </button>
                        </div>
                      </td>
                    </tr>
                    <?php
                        }
                    } else {
                        // Jika tidak ada data
                        echo '<tr><td colspan="4" class="text-center">Belum ada data detail bahan baku & produk.</td></tr>';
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

    <!-- Modal: Tambah Detail -->
    <div class="modal fade" id="modalTambahDetail" tabindex="-1" aria-labelledby="modalTambahDetailLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h1 class="modal-title fs-5" id="modalTambahDetailLabel">Tambah Detail Bahan Baku & Produk</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form id="formTambahDetail" method="POST" action="">
            <div class="modal-body">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Produk</label>
                  <select class="form-select" name="produkId" id="tambahProdukId" required>
                    <option value="">Pilih Produk</option>
                    <?php
                    if ($resultProduk && mysqli_num_rows($resultProduk) > 0) {
                        mysqli_data_seek($resultProduk, 0);
                        while($produk = mysqli_fetch_assoc($resultProduk)){
                            echo '<option value="' . $produk['Produk_ID'] . '">' . htmlspecialchars($produk['namaProduk']) . '</option>';
                        }
                    }
                    ?>
                  </select>
                </div>
                <div class="col-12">
                  <label class="form-label">Bahan Baku</label>
                  <div id="bahanBakuContainer">
                    <div class="bahan-baku-item mb-3">
                      <div class="d-flex gap-2">
                        <select class="form-select" name="bahanBakuId[]" required>
                          <option value="">Pilih Bahan Baku</option>
                          <?php
                          if ($resultBahanBaku && mysqli_num_rows($resultBahanBaku) > 0) {
                              mysqli_data_seek($resultBahanBaku, 0);
                              while($bahan = mysqli_fetch_assoc($resultBahanBaku)){
                                  echo '<option value="' . $bahan['BahanBaku_ID'] . '">' . htmlspecialchars($bahan['namaBahanBaku']) . ' (' . htmlspecialchars($bahan['satuan']) . ')</option>';
                              }
                          }
                          ?>
                        </select>
                        <input type="number" step="0.01" min="0.01" class="form-control" name="qtyPemakaian[]" placeholder="Qty" style="max-width: 150px;" required />
                        <button type="button" class="btn btn-outline-danger btn-remove-bahan" style="display: none;">
                          <i class="bi bi-trash"></i>
                        </button>
                      </div>
                    </div>
                  </div>
                  <button type="button" class="btn btn-outline-dark btn-sm" id="btnTambahBahanBaku">
                    <i class="bi bi-plus-circle me-1"></i>Tambah Bahan Baku Lain
                  </button>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
              <button type="submit" name="btnSimpanDetail" class="btn btn-primary">Simpan</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modal: Edit Detail -->
    <div class="modal fade" id="modalEditDetail" tabindex="-1" aria-labelledby="modalEditDetailLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h1 class="modal-title fs-5" id="modalEditDetailLabel">Edit Detail Bahan Baku & Produk</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form id="formEditDetail" method="POST" action="">
            <div class="modal-body">
              <input type="hidden" name="originalProdukId" id="editOriginalProdukId" />
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Produk</label>
                  <select class="form-select" name="produkId" id="editProdukId" required>
                    <option value="">Pilih Produk</option>
                    <?php
                    if ($resultProduk && mysqli_num_rows($resultProduk) > 0) {
                        mysqli_data_seek($resultProduk, 0);
                        while($produk = mysqli_fetch_assoc($resultProduk)){
                            echo '<option value="' . $produk['Produk_ID'] . '">' . htmlspecialchars($produk['namaProduk']) . '</option>';
                        }
                    }
                    ?>
                  </select>
                </div>
                <div class="col-12">
                  <label class="form-label">Bahan Baku</label>
                  <div id="editBahanBakuContainer"></div>
                  <button type="button" class="btn btn-outline-dark btn-sm mt-2" id="btnEditTambahBahan">
                    <i class="bi bi-plus-circle me-1"></i>Tambah Bahan Baku Lain
                  </button>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
              <button type="submit" name="btnUpdateDetail" class="btn btn-primary">Update</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <template id="editBahanTemplate">
      <div class="edit-bahan-item mb-3">
        <div class="d-flex gap-2">
          <input type="hidden" name="detailId[]" value="0" />
          <select class="form-select" name="editBahanBakuId[]" required>
            <option value="">Pilih Bahan Baku</option>
            <?php
            if ($resultBahanBaku && mysqli_num_rows($resultBahanBaku) > 0) {
                mysqli_data_seek($resultBahanBaku, 0);
                while($bahan = mysqli_fetch_assoc($resultBahanBaku)){
                    echo '<option value="' . $bahan['BahanBaku_ID'] . '">' . htmlspecialchars($bahan['namaBahanBaku']) . ' (' . htmlspecialchars($bahan['satuan']) . ')</option>';
                }
            }
            ?>
          </select>
          <input type="number" step="0.01" min="0.01" class="form-control" name="editQtyPemakaian[]" placeholder="Qty" style="max-width: 150px;" required />
          <button type="button" class="btn btn-outline-danger btn-remove-edit-bahan">
            <i class="bi bi-trash"></i>
          </button>
        </div>
      </div>
    </template>

    <!-- Bootstrap JS -->
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
      crossorigin="anonymous"
    ></script>
    <!-- Custom JS -->
    <script>
      let editBahanTemplate;
      let editBahanBakuContainer;
      let btnEditTambahBahan;

      // Fungsi Search
      document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
          searchInput.addEventListener('input', function() {
            const filter = this.value.toLowerCase();
            const rows = document.querySelectorAll('#produkTable tbody tr');
            rows.forEach(row => {
              if (row.querySelector('td[colspan]')) {
                row.style.display = 'none';
                return;
              }
              const text = row.textContent.toLowerCase();
              row.style.display = text.includes(filter) ? '' : 'none';
            });
          });
        }

        // Fungsi untuk update opsi yang sudah dipilih
        function updateBahanBakuOptions() {
          const bahanBakuItems = bahanBakuContainer.querySelectorAll('.bahan-baku-item');
          const allSelects = bahanBakuContainer.querySelectorAll('select[name="bahanBakuId[]"]');
          const selectedValues = [];
          
          // Kumpulkan semua nilai yang sudah dipilih
          allSelects.forEach(select => {
            if (select.value) {
              selectedValues.push(select.value);
            }
          });
          
          // Update setiap select
          allSelects.forEach(select => {
            const currentValue = select.value;
            const options = select.querySelectorAll('option');
            
            options.forEach(option => {
              if (option.value === '' || option.value === currentValue) {
                // Biarkan option kosong dan option yang sedang dipilih
                option.disabled = false;
              } else if (selectedValues.includes(option.value)) {
                // Disable option yang sudah dipilih di select lain
                option.disabled = true;
              } else {
                // Enable option yang belum dipilih
                option.disabled = false;
              }
            });
          });
        }
        
        // Fungsi untuk menambah field bahan baku
        const btnTambahBahanBaku = document.getElementById('btnTambahBahanBaku');
        const bahanBakuContainer = document.getElementById('bahanBakuContainer');
        
        if (btnTambahBahanBaku && bahanBakuContainer) {
          btnTambahBahanBaku.addEventListener('click', function() {
            const bahanBakuItems = bahanBakuContainer.querySelectorAll('.bahan-baku-item');
            const firstItem = bahanBakuItems[0];
            const newItem = firstItem.cloneNode(true);
            
            // Reset value
            const select = newItem.querySelector('select');
            const input = newItem.querySelector('input[type="number"]');
            if (select) {
              select.value = '';
              // Enable semua option di select baru
              const options = select.querySelectorAll('option');
              options.forEach(option => {
                if (option.value !== '') {
                  option.disabled = false;
                }
              });
            }
            if (input) input.value = '';
            
            // Tampilkan tombol hapus
            const btnRemove = newItem.querySelector('.btn-remove-bahan');
            if (btnRemove) btnRemove.style.display = 'block';
            
            // Event listener untuk tombol hapus
            if (btnRemove) {
              btnRemove.addEventListener('click', function() {
                newItem.remove();
                updateRemoveButtons();
                updateBahanBakuOptions();
              });
            }
            
            // Event listener untuk select change
            if (select) {
              select.addEventListener('change', function() {
                updateBahanBakuOptions();
              });
            }
            
            bahanBakuContainer.appendChild(newItem);
            updateRemoveButtons();
            updateBahanBakuOptions();
          });
        }
        
        // Fungsi untuk update tombol hapus
        function updateRemoveButtons() {
          const bahanBakuItems = bahanBakuContainer.querySelectorAll('.bahan-baku-item');
          bahanBakuItems.forEach((item, index) => {
            const btnRemove = item.querySelector('.btn-remove-bahan');
            if (btnRemove) {
              // Tampilkan tombol hapus jika lebih dari 1 item
              btnRemove.style.display = bahanBakuItems.length > 1 ? 'block' : 'none';
            }
          });
        }
        
        // Event listener untuk tombol hapus yang sudah ada
        const existingRemoveButtons = bahanBakuContainer.querySelectorAll('.btn-remove-bahan');
        existingRemoveButtons.forEach(btn => {
          btn.addEventListener('click', function() {
            this.closest('.bahan-baku-item').remove();
            updateRemoveButtons();
            updateBahanBakuOptions();
          });
        });
        
        // Event listener untuk select change pada field yang sudah ada
        const existingSelects = bahanBakuContainer.querySelectorAll('select[name="bahanBakuId[]"]');
        existingSelects.forEach(select => {
          select.addEventListener('change', function() {
            updateBahanBakuOptions();
          });
        });

        editBahanTemplate = document.getElementById('editBahanTemplate');
        editBahanBakuContainer = document.getElementById('editBahanBakuContainer');
        btnEditTambahBahan = document.getElementById('btnEditTambahBahan');

        if (btnEditTambahBahan && editBahanTemplate && editBahanBakuContainer) {
          btnEditTambahBahan.addEventListener('click', function() {
            addEditBahanRow();
          });
        }
      });

      function addEditBahanRow(detailId = 0, bahanId = '', qty = '') {
        if (!editBahanTemplate || !editBahanBakuContainer) return;
        const fragment = editBahanTemplate.content.cloneNode(true);
        const newItem = fragment.querySelector('.edit-bahan-item');
        const hiddenInput = newItem.querySelector('input[name="detailId[]"]');
        const select = newItem.querySelector('select[name="editBahanBakuId[]"]');
        const qtyInput = newItem.querySelector('input[name="editQtyPemakaian[]"]');
        const btnRemove = newItem.querySelector('.btn-remove-edit-bahan');

        if (hiddenInput) hiddenInput.value = detailId || 0;
        if (select) {
          select.value = bahanId || '';
          select.addEventListener('change', updateEditBahanOptions);
        }
        if (qtyInput) qtyInput.value = qty || '';
        if (btnRemove) {
          btnRemove.addEventListener('click', function() {
            newItem.remove();
            updateEditRemoveButtons();
            updateEditBahanOptions();
          });
        }

        editBahanBakuContainer.appendChild(newItem);
        updateEditRemoveButtons();
        updateEditBahanOptions();
      }

      function resetEditBahanContainer() {
        if (editBahanBakuContainer) {
          editBahanBakuContainer.innerHTML = '';
        }
      }

      function updateEditRemoveButtons() {
        if (!editBahanBakuContainer) return;
        const items = editBahanBakuContainer.querySelectorAll('.edit-bahan-item');
        items.forEach(item => {
          const btn = item.querySelector('.btn-remove-edit-bahan');
          if (btn) {
            btn.style.display = items.length > 1 ? 'block' : 'none';
          }
        });
      }

      function updateEditBahanOptions() {
        if (!editBahanBakuContainer) return;
        const selects = editBahanBakuContainer.querySelectorAll('select[name="editBahanBakuId[]"]');
        const selectedValues = [];

        selects.forEach(select => {
          if (select.value) {
            selectedValues.push(select.value);
          }
        });

        selects.forEach(select => {
          const currentValue = select.value;
          const options = select.querySelectorAll('option');
          options.forEach(option => {
            if (option.value === '' || option.value === currentValue) {
              option.disabled = false;
            } else {
              option.disabled = selectedValues.includes(option.value);
            }
          });
        });
      }

      function openEditModal(button) {
        const produkId = button.getAttribute('data-produk');
        const detailData = button.getAttribute('data-detail') || '';
        document.getElementById('editProdukId').value = produkId || '';
        const originalProdukInput = document.getElementById('editOriginalProdukId');
        if (originalProdukInput) {
          originalProdukInput.value = produkId || '';
        }

        resetEditBahanContainer();

        if (detailData && editBahanTemplate) {
          const entries = detailData.split('|');
          entries.forEach(entry => {
            if (!entry) return;
            const parts = entry.split(':');
            if (parts.length >= 3) {
              addEditBahanRow(parts[0], parts[1], parts[2]);
            }
          });
        }

        if (!editBahanBakuContainer || editBahanBakuContainer.children.length === 0) {
          addEditBahanRow();
        } else {
          updateEditRemoveButtons();
          updateEditBahanOptions();
        }
        
        const modalElement = document.getElementById('modalEditDetail');
        if (modalElement) {
          const editModal = new bootstrap.Modal(modalElement);
          editModal.show();
        }
      }
      
      // Fungsi untuk konfirmasi hapus
      function confirmDelete(produkId, namaProduk) {
        if (confirm('Apakah Anda yakin ingin menghapus semua detail untuk produk "' + namaProduk + '"?')) {
          // Hapus semua detail untuk produk ini
          window.location.href = 'DetailBahanBakuProdukFRP.php?hapusProduk=' + produkId;
        }
      }
      
      // Toggle chevron icon untuk menu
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

