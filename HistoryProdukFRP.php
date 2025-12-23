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
// PROSES CLEAR HISTORY
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnClearHistory'])) {
    // Hapus semua data dari tabel historyprodukfrp
    $clearQuery = "TRUNCATE TABLE historyprodukfrp";
    $result = mysqli_query($koneksi, $clearQuery);
    
    if ($result) {
        echo "<script>alert('History berhasil dihapus');window.location='HistoryProdukFRP.php';</script>";
        exit;
    } else {
        echo "<script>alert('Terjadi kesalahan saat menghapus history');window.location='HistoryProdukFRP.php';</script>";
        exit;
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>History Produk FRP - Biofilter Mandiri Fibertech</title>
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
      /* History Page CSS*/
      .history-header {
        background: white;
        border-radius: 0.75rem;
        padding: 0.75rem 1rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
      }

      .history-filters {
        display: flex;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
      }

      .filter-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #8B5A9F;
        cursor: pointer;
        padding: 0.5rem;
        border-radius: 0.5rem;
        transition: background-color 0.2s;
      }

      .filter-item:hover {
        background-color: #f8f9fa;
      }

      .filter-item i {
        font-size: 1.1rem;
      }

      .filter-divider {
        width: 1px;
        height: 24px;
        background-color: #dee2e6;
      }

      .history-list {
        background: white;
        border-radius: 0.75rem;
        padding: 1.5rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
      }

      .history-entry {
        position: relative;
        padding: 1.5rem 1rem;
        margin-bottom: 0;
      }

      .history-entry:not(:last-child) {
        border-bottom: 1px solid #000;
      }

      .history-entry-header {
        font-size: 1rem;
        font-weight: 600;
        margin-bottom: 0.75rem;
        color: #212529;
      }

      .history-entry-body {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
      }

      .history-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9rem;
      }

      .history-item-label {
        font-weight: 600;
        color: #495057;
      }

      .history-item-value {
        color: #212529;
      }

      .activity-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.25rem 0.75rem;
        border-radius: 1rem;
        font-size: 0.875rem;
        font-weight: 500;
      }

      .activity-icon {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
      }

      .activity-update {
        color: #8B5A9F;
      }

      .activity-update .activity-icon {
        background-color: #8B5A9F;
      }

      .activity-add {
        color: #28a745;
      }

      .activity-add .activity-icon {
        background-color: #28a745;
      }

      .activity-delete {
        color: #dc3545;
      }

      .activity-delete .activity-icon {
        background-color: #dc3545;
      }

      .user-name {
        color: #8B5A9F;
        font-weight: 600;
      }

      .export-btn {
        color: #000;
        text-decoration: none;
        font-weight: 500;
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        transition: background-color 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
      }

      .export-btn:hover {
        background-color: #f8f9fa;
        color: #8B5A9F;
      }

      .export-btn i {
        font-size: 1rem;
      }

      .search-input-custom {
        border: none;
        border-bottom: 2px solid #dee2e6;
        border-radius: 0;
        padding: 0.5rem 0;
        background: transparent;
      }

      .search-input-custom:focus {
        border-bottom-color: #8B5A9F;
        box-shadow: none;
        outline: none;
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
            <h1 class="h4 mb-1">History Produk FRP</h1>
          </div>

          <!-- Clear History Header -->
          <div class="history-header">
            <div class="history-filters">
              <div class="ms-auto">
                <form method="POST" style="display: inline;" onsubmit="return confirmClearHistory()">
                  <button type="submit" name="btnClearHistory" class="export-btn" style="background: none; border: none; cursor: pointer;">
                    <i class="bi bi-trash"></i> Clear History
                  </button>
                </form>
              </div>
            </div>
          </div>

          <!-- History List -->
          <div class="history-list">
            <?php
            // Deteksi nama kolom User_ID di tabel users
            $userIdColumn = 'User_ID';
            $usernameColumn = 'username';
            
            // Cek struktur kolom tabel users
            $checkUsersColumns = @mysqli_query($koneksi, "SHOW COLUMNS FROM users");
            if ($checkUsersColumns) {
                while ($col = mysqli_fetch_assoc($checkUsersColumns)) {
                    $colName = strtolower($col['Field']);
                    if (in_array($colName, ['user_id', 'id', 'userid'])) {
                        $userIdColumn = $col['Field'];
                    }
                    if (in_array($colName, ['username', 'user_name', 'user'])) {
                        $usernameColumn = $col['Field'];
                    }
                }
            }
            
            // Query untuk mengambil data history dengan JOIN ke produkfrp dan users
            // Escape nama kolom untuk keamanan
            $usernameColumnEscaped = mysqli_real_escape_string($koneksi, $usernameColumn);
            $userIdColumnEscaped = mysqli_real_escape_string($koneksi, $userIdColumn);
            $query = "SELECT h.History_ID, h.Produk_ID, h.User_ID, h.Aktivitas, h.Perubahan, h.Tanggal,
                             p.namaProduk, u.`$usernameColumnEscaped` as username
                      FROM historyprodukfrp h
                      LEFT JOIN produkfrp p ON h.Produk_ID = p.Produk_ID
                      LEFT JOIN users u ON h.User_ID = u.`$userIdColumnEscaped`
                      ORDER BY h.Tanggal DESC";
            $result = mysqli_query($koneksi, $query);
            
            if ($result && mysqli_num_rows($result) > 0) {
                while($row = mysqli_fetch_assoc($result)) {
                    // Format tanggal
                    $tanggal = '';
                    $tanggalShort = '';
                    if (!empty($row['Tanggal'])) {
                        $tanggal = date('d/m/Y H:i', strtotime($row['Tanggal']));
                        $tanggalShort = date('d/m/Y H:i', strtotime($row['Tanggal']));
                    }
                    
                    $produkId = intval($row['Produk_ID'] ?? 0);
                    $namaProduk = htmlspecialchars($row['namaProduk'] ?? '-');
                    $username = htmlspecialchars($row['username'] ?? '-');
                    $aktivitas = htmlspecialchars($row['Aktivitas'] ?? '-');
                    $perubahan = htmlspecialchars($row['Perubahan'] ?? '-');
                    
                    // Jika produk sudah dihapus (namaProduk NULL), ambil nama dari Perubahan
                    if (empty($namaProduk) || $namaProduk === '-') {
                        // Coba ekstrak nama produk dari Perubahan jika formatnya "Produk dihapus: [nama]"
                        if (preg_match('/Produk dihapus:\s*(.+)/i', $perubahan, $matches)) {
                            $namaProduk = trim($matches[1]);
                        } elseif (!empty($perubahan) && $perubahan !== '-') {
                            // Jika tidak ada format khusus, gunakan perubahan sebagai fallback
                            $namaProduk = $perubahan;
                        }
                    }
                    
                    // Format ID produk seperti BT-2042 (hanya jika Produk_ID tidak NULL)
                    $produkIdFormatted = '';
                    if ($produkId > 0) {
                        $produkIdFormatted = 'BT-' . str_pad($produkId, 4, '0', STR_PAD_LEFT);
                    }
                    
                    // Tentukan class activity berdasarkan jenis aktivitas
                    $activityClass = 'activity-update';
                    if (stripos($aktivitas, 'Tambah') !== false || stripos($aktivitas, 'Add') !== false) {
                        $activityClass = 'activity-add';
                    } elseif (stripos($aktivitas, 'Delete') !== false || stripos($aktivitas, 'Hapus') !== false) {
                        $activityClass = 'activity-delete';
                    }
            ?>
            <div class="history-entry" data-search="<?= strtolower($namaProduk . ' ' . $username . ' ' . $aktivitas . ' ' . $perubahan) ?>">
              <div class="history-entry-header">
                [<?= $tanggalShort ?>] <?= $namaProduk ?>
              </div>
              <div class="history-entry-body">
                <div class="history-item">
                  <span class="history-item-label">Aktivitas:</span>
                  <span class="activity-badge <?= $activityClass ?>">
                    <span class="activity-icon"></span>
                    <span><?= $aktivitas ?></span>
                  </span>
                </div>
                <?php if (!empty($perubahan) && $perubahan !== '-') { ?>
                <div class="history-item">
                  <span class="history-item-label">Perubahan:</span>
                  <span class="history-item-value"><?= $perubahan ?></span>
                </div>
                <?php } ?>
                <div class="history-item">
                  <span class="history-item-label">User:</span>
                  <span class="history-item-value user-name"><?= $username ?></span>
                </div>
              </div>
            </div>
            <?php
                }
            } else {
            ?>
            <div class="text-center py-5">
              <p class="text-muted">Tidak ada data history</p>
            </div>
            <?php
            }
            ?>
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

    <!-- Clear History Confirmation -->
    <script>
      // Konfirmasi sebelum clear history
      function confirmClearHistory() {
        return confirm('Apakah Anda yakin ingin menghapus semua data history?');
      }
    </script>
    </div>
  </body>
</html>

