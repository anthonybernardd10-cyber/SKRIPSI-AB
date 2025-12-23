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
// PROSES HAPUS KARYAWAN
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['hapus'])) {
    $username = isset($_GET['hapus']) ? trim($_GET['hapus']) : '';
    
    if ($username !== '') {
        // Hapus data dari database
        $stmt = mysqli_prepare($koneksi, "DELETE FROM users WHERE username = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $username);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                echo "<script>alert('Data karyawan berhasil dihapus');window.location='Karyawan.php';</script>";
                exit;
            } else {
                $error = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
                echo "<script>alert('Terjadi kesalahan saat menghapus data: " . addslashes($error) . "');window.location='Karyawan.php';</script>";
                exit;
            }
        } else {
            $error = mysqli_error($koneksi);
            echo "<script>alert('Terjadi kesalahan saat menyiapkan query: " . addslashes($error) . "');window.location='Karyawan.php';</script>";
            exit;
        }
    }
}

// ============================================
// PROSES EDIT KARYAWAN
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnUpdateUser'])) {
    $usernameOld = isset($_POST['usernameOld']) ? trim($_POST['usernameOld']) : '';
    $fullname = isset($_POST['fullname']) ? trim($_POST['fullname']) : '';
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $no_Telp = isset($_POST['no_Telp']) ? trim($_POST['no_Telp']) : '';
    $dob = isset($_POST['dob']) ? trim($_POST['dob']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $role = isset($_POST['role']) ? trim($_POST['role']) : '';
    
    // Validate required fields
    if ($usernameOld === '' || $fullname === '' || $username === '' || $password === '' || $no_Telp === '' || $dob === '' || $email === '' || $role === '') {
        echo "<script>alert('Semua field harus diisi!');window.location='Karyawan.php';</script>";
        exit;
    }
    
    // Validate role
    if ($role !== 'pemilik' && $role !== 'karyawan') {
        echo "<script>alert('Role tidak valid!');window.location='Karyawan.php';</script>";
        exit;
    }
    
    // Deteksi nama kolom fullname yang benar di database
    $fullnameColumn = 'fullname'; // default
    $possibleFullnameNames = ['fullname', 'full_name', 'nama_lengkap', 'namalengkap', 'nama'];
    $result_columns = @mysqli_query($koneksi, "SHOW COLUMNS FROM users");
    if ($result_columns) {
        while ($col = mysqli_fetch_assoc($result_columns)) {
            $colLower = strtolower($col['Field']);
            foreach ($possibleFullnameNames as $name) {
                if ($colLower === strtolower($name)) {
                    $fullnameColumn = $col['Field'];
                    break 2;
                }
            }
        }
    }
    
    // Cek apakah username sudah ada (kecuali user yang sedang diupdate)
    if ($usernameOld !== $username) {
        $checkUsernameStmt = mysqli_prepare($koneksi, "SELECT username FROM users WHERE username = ? LIMIT 1");
        if ($checkUsernameStmt) {
            mysqli_stmt_bind_param($checkUsernameStmt, 's', $username);
            mysqli_stmt_execute($checkUsernameStmt);
            $checkUsernameResult = mysqli_stmt_get_result($checkUsernameStmt);
            if ($checkUsernameResult && mysqli_num_rows($checkUsernameResult) > 0) {
                mysqli_stmt_close($checkUsernameStmt);
                echo "<script>alert('Username sudah ada!');window.location='Karyawan.php';</script>";
                exit;
            }
            mysqli_stmt_close($checkUsernameStmt);
        }
    }
    
    // Update data
    $stmt = mysqli_prepare($koneksi, "UPDATE users SET $fullnameColumn = ?, username = ?, password = ?, no_Telp = ?, dob = ?, email = ?, role = ? WHERE username = ?");
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ssssssss', $fullname, $username, $password, $no_Telp, $dob, $email, $role, $usernameOld);
        
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            echo "<script>alert('Data karyawan berhasil diupdate');window.location='Karyawan.php';</script>";
            exit;
        } else {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            echo "<script>alert('Terjadi kesalahan saat mengupdate data: " . addslashes($error) . "');window.location='Karyawan.php';</script>";
            exit;
        }
    } else {
        $error = mysqli_error($koneksi);
        echo "<script>alert('Terjadi kesalahan saat menyiapkan query: " . addslashes($error) . "');window.location='Karyawan.php';</script>";
        exit;
    }
}

// ============================================
// PROSES TAMBAH KARYAWAN
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnSimpanUser'])) {
    // Get form data
    $fullname = isset($_POST['fullname']) ? trim($_POST['fullname']) : '';
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $no_Telp = isset($_POST['no_Telp']) ? trim($_POST['no_Telp']) : '';
    $dob = isset($_POST['dob']) ? trim($_POST['dob']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $role = isset($_POST['role']) ? trim($_POST['role']) : '';
    
    // Validate required fields
    if ($fullname === '' || $username === '' || $password === '' || $no_Telp === '' || $dob === '' || $email === '' || $role === '') {
        echo "<script>alert('Semua field harus diisi!');window.location='Karyawan.php';</script>";
        exit;
    }
    
    // Validate role
    if ($role !== 'pemilik' && $role !== 'karyawan') {
        echo "<script>alert('Role tidak valid!');window.location='Karyawan.php';</script>";
        exit;
    }
    
    // Deteksi nama kolom fullname yang benar di database
    $fullnameColumn = 'fullname'; // default
    $possibleFullnameNames = ['fullname', 'full_name', 'nama_lengkap', 'namalengkap', 'nama'];
    $result_columns = @mysqli_query($koneksi, "SHOW COLUMNS FROM users");
    if ($result_columns) {
        while ($col = mysqli_fetch_assoc($result_columns)) {
            $colLower = strtolower($col['Field']);
            foreach ($possibleFullnameNames as $name) {
                if ($colLower === strtolower($name)) {
                    $fullnameColumn = $col['Field'];
                    break 2;
                }
            }
        }
    }
    
    // Cek apakah username sudah ada
    $checkUsernameStmt = mysqli_prepare($koneksi, "SELECT username FROM users WHERE username = ? LIMIT 1");
    if ($checkUsernameStmt) {
        mysqli_stmt_bind_param($checkUsernameStmt, 's', $username);
        mysqli_stmt_execute($checkUsernameStmt);
        $checkUsernameResult = mysqli_stmt_get_result($checkUsernameStmt);
        if ($checkUsernameResult && mysqli_num_rows($checkUsernameResult) > 0) {
            mysqli_stmt_close($checkUsernameStmt);
            echo "<script>alert('Username sudah ada!');window.location='Karyawan.php';</script>";
            exit;
        }
        mysqli_stmt_close($checkUsernameStmt);
    }
    
    // Prepare and execute insert statement dengan nama kolom yang benar
    $stmt = mysqli_prepare($koneksi, "INSERT INTO users ($fullnameColumn, username, password, no_Telp, dob, email, role) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'sssssss', $fullname, $username, $password, $no_Telp, $dob, $email, $role);
        
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            echo "<script>alert('Data berhasil ditambahkan');window.location='Karyawan.php';</script>";
            exit;
        } else {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            echo "<script>alert('Terjadi kesalahan saat menambahkan data: " . addslashes($error) . "');window.location='Karyawan.php';</script>";
            exit;
        }
    } else {
        $error = mysqli_error($koneksi);
        echo "<script>alert('Terjadi kesalahan saat menyiapkan query: " . addslashes($error) . "');window.location='Karyawan.php';</script>";
        exit;
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Data Account Karyawan - Biofilter Mandiri Fibertech</title>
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

      /* Atur lebar kolom: No */
      #produkTable th:nth-child(1),
      #produkTable td:nth-child(1) {
        width: 50px;
      }

      /* Atur lebar kolom: Nama Lengkap - diperkecil */
      #produkTable th:nth-child(2),
      #produkTable td:nth-child(2) {
        width: 140px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
      }

      /* Atur lebar kolom: Username - diperkecil */
      #produkTable th:nth-child(3),
      #produkTable td:nth-child(3) {
        width: 100px;
      }

      /* Atur lebar kolom: Password - diperkecil */
      #produkTable th:nth-child(4),
      #produkTable td:nth-child(4) {
        width: 100px;
      }

      /* Atur lebar kolom: Nomor Telepon */
      #produkTable th:nth-child(5),
      #produkTable td:nth-child(5) {
        width: 140px;
      }

      /* Atur lebar kolom: Tanggal Lahir */
      #produkTable th:nth-child(6),
      #produkTable td:nth-child(6) {
        width: 150px;
        white-space: nowrap;
      }

      /* Atur lebar kolom: Email - diperbesar */
      #produkTable th:nth-child(7),
      #produkTable td:nth-child(7) {
        width: 180px;
      }

      /* Atur lebar kolom: Role */
      #produkTable th:nth-child(8),
      #produkTable td:nth-child(8) {
        width: 100px;
      }

      /* Atur lebar kolom: Opsi */
      #produkTable th:nth-child(9),
      #produkTable td:nth-child(9) {
        width: 120px;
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
            <h1 class="h4 mb-1">Data Account Karyawan</h1>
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
                  <i class="bi bi-plus-circle me-2"></i>Tambah Account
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
                      <th>Nama Lengkap </th>
                      <th>Username</th>
                      <th>Password</th>
                      <th>Nomor Telepon</th>
                      <th>Tanggal Lahir</th>
                      <th>Email</th>
                      <th>Role</th>
                      <th>Opsi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    // Cek struktur kolom tabel users untuk memastikan nama kolom yang benar
                    $fullnameColumnOriginal = 'fullname'; // default
                    $possibleFullnameNames = ['fullname', 'full_name', 'nama_lengkap', 'namalengkap', 'nama'];
                    
                    // Ambil nama asli kolom dari database 
                    $result_columns = @mysqli_query($koneksi, "SHOW COLUMNS FROM users");
                    if ($result_columns) {
                        while ($col = mysqli_fetch_assoc($result_columns)) {
                            $colLower = strtolower($col['Field']);
                            foreach ($possibleFullnameNames as $name) {
                                if ($colLower === strtolower($name)) {
                                    $fullnameColumnOriginal = $col['Field'];
                                    break 2;
                                }
                            }
                        }
                    }
                    
                    // Query untuk mengambil data dari tabel users
                    // Urutkan berdasarkan ID ASC agar data baru muncul di bawah
                    $query = "SELECT * FROM users ORDER BY User_ID ASC";
                    $result = mysqli_query($koneksi, $query);
                    
                    if ($result && mysqli_num_rows($result) > 0) {
                        $no = 1;
                        while($row = mysqli_fetch_assoc($result)){
                            // Format tanggal lahir dari YYYY-MM-DD ke format D/M/YYYY (contoh: 3/11/2025)
                            $tanggalLahir = '';
                            if (!empty($row['dob'])) {
                                $date = new DateTime($row['dob']);
                                $tanggalLahir = $date->format('j/n/Y');
                            }
                            
                            // Ambil fullname dengan mencoba beberapa variasi nama kolom
                            $namaLengkap = '';
                            if (isset($row[$fullnameColumnOriginal])) {
                                $namaLengkap = $row[$fullnameColumnOriginal];
                            } elseif (isset($row['fullname'])) {
                                $namaLengkap = $row['fullname'];
                            } elseif (isset($row['full_name'])) {
                                $namaLengkap = $row['full_name'];
                            } elseif (isset($row['nama_lengkap'])) {
                                $namaLengkap = $row['nama_lengkap'];
                            } elseif (isset($row['namalengkap'])) {
                                $namaLengkap = $row['namalengkap'];
                            }
                    ?>
                    <tr>
                      <td><?= $no++ ?></td>
                      <td><?= htmlspecialchars($namaLengkap ?? '') ?></td>
                      <td><?= htmlspecialchars($row['username'] ?? '') ?></td>
                      <td><?= htmlspecialchars($row['password'] ?? '') ?></td>
                      <td><?= htmlspecialchars($row['no_Telp'] ?? '') ?></td>
                      <td><?= $tanggalLahir ?></td>
                      <td><?= htmlspecialchars($row['email'] ?? '') ?></td>
                      <td><?= ucfirst(htmlspecialchars($row['role'] ?? '')) ?></td>
                      <td>
                        <div class="btn-group btn-group-sm">
                          <button class="btn btn-outline-primary" onclick="editKaryawan('<?= htmlspecialchars(addslashes($row['username'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($namaLengkap ?? '')) ?>', '<?= htmlspecialchars(addslashes($row['password'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($row['no_Telp'] ?? '')) ?>', '<?= htmlspecialchars($row['dob'] ?? '') ?>', '<?= htmlspecialchars(addslashes($row['email'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($row['role'] ?? '')) ?>')" data-bs-toggle="modal" data-bs-target="#modalEditProduk">
                            <i class="bi bi-pencil"></i>
                          </button>
                          <button class="btn btn-outline-danger" onclick="confirmDelete('<?= htmlspecialchars(addslashes($row['username'] ?? '')) ?>')">
                            <i class="bi bi-trash"></i>
                          </button>
                        </div>
                      </td>
                    </tr>
                    <?php
                        }
                    } else {
                        // Jika tidak ada data
                        echo '<tr><td colspan="9" class="text-center">Belum ada data karyawan.</td></tr>';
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

    <!-- Modal: Tambah Account Karyawan -->
    <div class="modal fade" id="modalTambahProduk" tabindex="-1" aria-labelledby="modalTambahProdukLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h1 class="modal-title fs-5" id="modalTambahProdukLabel">Tambah Account Karyawan</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form id="formTambahProduk" method="POST" action="">
            <div class="modal-body">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Nama Lengkap</label>
                  <input type="text" class="form-control" name="fullname" placeholder="Nama lengkap" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Username</label>
                  <input type="text" class="form-control" name="username" placeholder="Username" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Password</label>
                  <input type="password" class="form-control" name="password" placeholder="Password" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Nomor Telepon</label>
                  <input type="text" class="form-control" name="no_Telp" placeholder="Contoh: 089712345678" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Tanggal Lahir</label>
                  <input type="date" class="form-control" name="dob" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Email</label>
                  <input type="email" class="form-control" name="email" placeholder="email@example.com" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Role</label>
                  <select class="form-select" name="role" required>
                    <option value="">Pilih Role</option>
                    <option value="pemilik">Pemilik</option>
                    <option value="karyawan">Karyawan</option>
                  </select>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
              <button type="submit" name="btnSimpanUser" class="btn btn-primary">Simpan</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modal: Edit Account Karyawan -->
    <div class="modal fade" id="modalEditProduk" tabindex="-1" aria-labelledby="modalEditProdukLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h1 class="modal-title fs-5" id="modalEditProdukLabel">Edit Account Karyawan</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form id="formEditProduk" method="POST" action="">
            <div class="modal-body">
              <input type="hidden" name="usernameOld" id="editUsernameOld" />
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Nama Lengkap</label>
                  <input type="text" class="form-control" name="fullname" id="editFullname" placeholder="Nama lengkap" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Username</label>
                  <input type="text" class="form-control" name="username" id="editUsername" placeholder="Username" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Password</label>
                  <input type="password" class="form-control" name="password" id="editPassword" placeholder="Password" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Nomor Telepon</label>
                  <input type="text" class="form-control" name="no_Telp" id="editNoTelp" placeholder="Contoh: 089712345678" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Tanggal Lahir</label>
                  <input type="date" class="form-control" name="dob" id="editDob" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Email</label>
                  <input type="email" class="form-control" name="email" id="editEmail" placeholder="email@example.com" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Role</label>
                  <select class="form-select" name="role" id="editRole" required>
                    <option value="">Pilih Role</option>
                    <option value="pemilik">Pemilik</option>
                    <option value="karyawan">Karyawan</option>
                  </select>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
              <button type="submit" name="btnUpdateUser" class="btn btn-primary">Update</button>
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
      function editKaryawan(username, fullname, password, noTelp, dob, email, role) {
        document.getElementById('editUsernameOld').value = username;
        document.getElementById('editFullname').value = fullname;
        document.getElementById('editUsername').value = username;
        document.getElementById('editPassword').value = password;
        document.getElementById('editNoTelp').value = noTelp;
        document.getElementById('editDob').value = dob;
        document.getElementById('editEmail').value = email;
        document.getElementById('editRole').value = role;
      }
      
      // Fungsi untuk konfirmasi hapus
      function confirmDelete(username) {
        if (confirm('Apakah Anda yakin ingin menghapus data karyawan ini?')) {
          window.location.href = 'Karyawan.php?hapus=' + encodeURIComponent(username);
        }
      }
      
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

