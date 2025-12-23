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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnSimpanKategori'])) {
    $nama = isset($_POST['namaKategori']) ? trim($_POST['namaKategori']) : '';

    if ($nama === '') {
        echo "<script>alert('Nama kategori tidak boleh kosong');window.location='KategoriFRP.php';</script>";
        exit;
    }

    // Cek apakah nama kategori sudah ada
    $checkNamaStmt = mysqli_prepare($koneksi, "SELECT KategoriFRP_ID FROM kategoriprodukfrp WHERE namaKategoriFRP = ? LIMIT 1");
    if ($checkNamaStmt) {
        mysqli_stmt_bind_param($checkNamaStmt, 's', $nama);
        mysqli_stmt_execute($checkNamaStmt);
        $checkNamaResult = mysqli_stmt_get_result($checkNamaStmt);
        if ($checkNamaResult && mysqli_num_rows($checkNamaResult) > 0) {
            mysqli_stmt_close($checkNamaStmt);
            echo "<script>alert('Nama kategori sudah ada!');window.location='KategoriFRP.php';</script>";
            exit;
        }
        mysqli_stmt_close($checkNamaStmt);
    }

    $stmt = mysqli_prepare($koneksi, "INSERT INTO kategoriprodukfrp (namaKategoriFRP) VALUES (?)");

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $nama);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            echo "<script>alert('Nama kategori berhasil ditambahkan');window.location='KategoriFRP.php';</script>";
            exit;
        }

        mysqli_stmt_close($stmt);
    }

    echo "<script>alert('Terjadi kesalahan saat menambahkan kategori. Silakan coba lagi.');window.location='KategoriFRP.php';</script>";
    exit;
}

// Handler untuk delete kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnDeleteKategori'])) {
    $kategoriId = isset($_POST['kategoriId']) ? intval($_POST['kategoriId']) : 0;
    
    if ($kategoriId <= 0) {
        echo "<script>alert('ID kategori tidak valid');window.location='KategoriFRP.php';</script>";
        exit;
    }
    
    // Cek apakah ada produk yang menggunakan kategori ini
    $checkQuery = "SELECT COUNT(*) as total FROM produkfrp WHERE KategoriFRP_ID = ?";
    $checkStmt = mysqli_prepare($koneksi, $checkQuery);
    
    if ($checkStmt) {
        mysqli_stmt_bind_param($checkStmt, 'i', $kategoriId);
        mysqli_stmt_execute($checkStmt);
        $result = mysqli_stmt_get_result($checkStmt);
        $row = mysqli_fetch_assoc($result);
        $totalProduk = $row['total'] ?? 0;
        mysqli_stmt_close($checkStmt);
        
        if ($totalProduk > 0) {
            echo "<script>alert('Kategori tidak dapat dihapus karena masih digunakan oleh $totalProduk produk. Silakan hapus atau ubah kategori produk terlebih dahulu.');window.location='KategoriFRP.php';</script>";
            exit;
        }
    }
    
    // Jika tidak ada produk yang menggunakan, lakukan delete
    $deleteStmt = mysqli_prepare($koneksi, "DELETE FROM kategoriprodukfrp WHERE KategoriFRP_ID = ?");
    
    if ($deleteStmt) {
        mysqli_stmt_bind_param($deleteStmt, 'i', $kategoriId);
        
        if (mysqli_stmt_execute($deleteStmt)) {
            mysqli_stmt_close($deleteStmt);
            echo "<script>alert('Kategori berhasil dihapus');window.location='KategoriFRP.php';</script>";
            exit;
        } else {
            $error = mysqli_stmt_error($deleteStmt);
            mysqli_stmt_close($deleteStmt);
            echo "<script>alert('Terjadi kesalahan saat menghapus kategori: " . addslashes($error) . "');window.location='KategoriFRP.php';</script>";
            exit;
        }
    } else {
        $error = mysqli_error($koneksi);
        echo "<script>alert('Terjadi kesalahan saat menyiapkan query: " . addslashes($error) . "');window.location='KategoriFRP.php';</script>";
        exit;
    }
}

// Handler untuk edit kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnUpdateKategori'])) {
    $kategoriId = isset($_POST['kategoriId']) ? intval($_POST['kategoriId']) : 0;
    $nama = isset($_POST['namaKategori']) ? trim($_POST['namaKategori']) : '';
    
    if ($kategoriId <= 0 || $nama === '') {
        echo "<script>alert('ID kategori dan nama kategori tidak boleh kosong');window.location='KategoriFRP.php';</script>";
        exit;
    }
    
    // Ambil nama kategori lama
    $oldNamaStmt = mysqli_prepare($koneksi, "SELECT namaKategoriFRP FROM kategoriprodukfrp WHERE KategoriFRP_ID = ?");
    $oldNama = '';
    if ($oldNamaStmt) {
        mysqli_stmt_bind_param($oldNamaStmt, 'i', $kategoriId);
        mysqli_stmt_execute($oldNamaStmt);
        $oldNamaResult = mysqli_stmt_get_result($oldNamaStmt);
        if ($oldNamaResult && mysqli_num_rows($oldNamaResult) > 0) {
            $oldData = mysqli_fetch_assoc($oldNamaResult);
            $oldNama = $oldData['namaKategoriFRP'] ?? '';
        }
        mysqli_stmt_close($oldNamaStmt);
    }
    
        // Cek apakah nama kategori sudah ada (kecuali kategori yang sedang diupdate)
        if ($oldNama !== $nama) {
            $checkNamaStmt = mysqli_prepare($koneksi, "SELECT KategoriFRP_ID FROM kategoriprodukfrp WHERE namaKategoriFRP = ? AND KategoriFRP_ID != ? LIMIT 1");
            if ($checkNamaStmt) {
                mysqli_stmt_bind_param($checkNamaStmt, 'si', $nama, $kategoriId);
                mysqli_stmt_execute($checkNamaStmt);
                $checkNamaResult = mysqli_stmt_get_result($checkNamaStmt);
                if ($checkNamaResult && mysqli_num_rows($checkNamaResult) > 0) {
                    mysqli_stmt_close($checkNamaStmt);
                    echo "<script>alert('Nama kategori sudah ada!');window.location='KategoriFRP.php';</script>";
                    exit;
                }
                mysqli_stmt_close($checkNamaStmt);
            }
        }
    
    $stmt = mysqli_prepare($koneksi, "UPDATE kategoriprodukfrp SET namaKategoriFRP = ? WHERE KategoriFRP_ID = ?");
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'si', $nama, $kategoriId);
        
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            echo "<script>alert('Kategori berhasil diupdate');window.location='KategoriFRP.php';</script>";
            exit;
        } else {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            echo "<script>alert('Terjadi kesalahan saat mengupdate kategori: " . addslashes($error) . "');window.location='KategoriFRP.php';</script>";
            exit;
        }
    } else {
        $error = mysqli_error($koneksi);
        echo "<script>alert('Terjadi kesalahan saat menyiapkan query: " . addslashes($error) . "');window.location='KategoriFRP.php';</script>";
        exit;
    }
}
?>

<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Kategori Produk - Biofilter Mandiri Fibertech</title>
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
      /* Page Container */
      .page-container {
        max-width: 1600px;
        margin: 0 auto;
        width: 100%;
      }
      
      /* Tabel dengan lebar kolom sama */
      #produkTable {
        table-layout: fixed;
        width: 100%;
      }
      
      #produkTable th,
      #produkTable td {
        width: 33.33%;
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
            <h1 class="h4 mb-1">Kategori Produk FRP</h1>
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
                <button class="btn btn-outline-dark" data-bs-toggle="modal" data-bs-target="#modalTambahKategori">
                  <i class="bi bi-plus-circle me-2"></i>Tambah Kategori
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
                      <th>Nama Kategori</th>
                      <th>Opsi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $q = mysqli_query($koneksi,"SELECT * FROM kategoriprodukfrp ORDER BY KategoriFRP_ID ASC");
                    $no = 1;
                    while($row = mysqli_fetch_assoc($q)){
                      $kategoriId = $row['KategoriFRP_ID'];
                    ?>
                    <tr>
                      <td><?= $no++ ?></td>
                      <td><?= htmlspecialchars($row['namaKategoriFRP']) ?></td>
                      <td>
                        <div class="btn-group btn-group-sm">
                          <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditKategori" onclick="editKategori(<?= $kategoriId ?>, '<?= htmlspecialchars(addslashes($row['namaKategoriFRP'])) ?>')">
                            <i class="bi bi-pencil"></i>
                          </button>
                          <button class="btn btn-outline-danger" onclick="confirmDelete(<?= $kategoriId ?>)">
                            <i class="bi bi-trash"></i>
                          </button>
                        </div>
                      </td>
                    </tr>
                    <?php } 
                    ?>
                    </tbody>                    
                </table>
              </div>
            </div>
          </div>
        </main>
      </div>
    </div>

    <!-- Modal: Tambah Kategori -->
    <div class="modal fade" id="modalTambahKategori" tabindex="-1" aria-labelledby="modalTambahKategoriLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h1 class="modal-title fs-5" id="modalTambahKategoriLabel">Tambah Kategori FRP</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form id="formTambahKategori" method="POST">
            <div class="modal-body">
              <div class="mb-3">
                <label class="form-label" for="namaKategoriBaru">Nama Kategori</label>
                <input type="text" class="form-control" id="namaKategoriBaru" name="namaKategori" placeholder="Contoh: IPAL" required />
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
              <button type="submit" name="btnSimpanKategori" class="btn btn-primary">Simpan</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modal: Edit Kategori -->
    <div class="modal fade" id="modalEditKategori" tabindex="-1" aria-labelledby="modalEditKategoriLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h1 class="modal-title fs-5" id="modalEditKategoriLabel">Edit Kategori FRP</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form method="POST" action="">
            <div class="modal-body">
              <input type="hidden" name="kategoriId" id="editKategoriId" />
              <div class="mb-3">
                <label class="form-label" for="editNamaKategori">Nama Kategori</label>
                <input type="text" class="form-control" id="editNamaKategori" name="namaKategori" required />
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
              <button type="submit" name="btnUpdateKategori" class="btn btn-primary">Update</button>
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
      // Fungsi untuk konfirmasi delete kategori
      function confirmDelete(kategoriId) {
        if (confirm('Apakah Anda yakin ingin menghapus kategori ini?')) {
          // Buat form untuk submit delete
          const form = document.createElement('form');
          form.method = 'POST';
          form.action = '';
          
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = 'btnDeleteKategori';
          input.value = '1';
          form.appendChild(input);
          
          const inputId = document.createElement('input');
          inputId.type = 'hidden';
          inputId.name = 'kategoriId';
          inputId.value = kategoriId;
          form.appendChild(inputId);
          
          document.body.appendChild(form);
          form.submit();
        }
      }
      
      // Fungsi untuk populate modal edit
      function editKategori(kategoriId, namaKategori) {
        document.getElementById('editKategoriId').value = kategoriId;
        document.getElementById('editNamaKategori').value = namaKategori;
      }
      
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
    </script>
    </div>
  </body>
</html>
