<?php
session_start();
$conn = mysqli_connect("localhost","root","","biofilter");

// Cek koneksi database
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

if(isset($_POST['login'])){
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    if(empty($username) || empty($password)){
        $error = "Username dan password harus diisi!";
    } else {
        // Escape input untuk keamanan
        $username = mysqli_real_escape_string($conn, $username);
        $password = mysqli_real_escape_string($conn, $password);
        
        $q = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' AND password='$password'");
        
        if($q === false){
            // Jika query gagal, tampilkan error
            $error = "Terjadi kesalahan saat memproses login. Silakan coba lagi.";
        } else {
            $d = mysqli_fetch_array($q);
            
            if($d && !empty($d['username'])){
                // Simpan username ke session sesuai role untuk menghindari konflik saat login bersamaan
                $_SESSION['user_id'] = $d['User_ID'] ?? $d['user_id'] ?? null;
                $_SESSION['role'] = $d['role'] ?? '';
                
                if(isset($d['role']) && $d['role']=="pemilik"){
                    $_SESSION['pemilik_username'] = $d['username'];
                    header("Location: dashboardpemilik.php");
                    exit;
                } else if(isset($d['role']) && $d['role']=="karyawan"){
                    $_SESSION['karyawan_username'] = $d['username'];
                    header("Location: dashboardkaryawan.php");
                    exit;
                } else {
                    $error = "Role tidak valid!";
                }
            } else {
                $error = "username / password salah!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login</title>
  <link rel="stylesheet" href="login.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
</head>

<body>
  <div class="container">
    <div class="page-kiri" style="background: white; display: flex; justify-content: center; align-items: center; text-align: center; border-right: 1px solid #ddd;">
      <img src="images/logo2.png" alt="..." style="width: 90%; max-width: 400px; height: auto; margin: 0 auto; display: block;">
    </div>

    <div class="page-kanan">
      <h2>Login Dashboard</h2>

      <!-- Form login -->
      <form action="login.php" method="POST">
      <?php if(!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>
        <label for="user">Username</label>
        <input type="text" id="user" name="username" placeholder="Masukkan username" required>
      
        <label for="password">Password</label>
        <div class="password-container">
          <input type="password" id="password" name="password" placeholder="Masukkan password" required />
          <i class="fa-regular fa-eye" id="togglePassword"></i>
        </div>
      
        <button type="submit" class="login-btn" name="login">Log in</button>
      </form>

    </div>
  </div>

  <script>
    const togglePassword = document.getElementById("togglePassword");
    const passwordInput = document.getElementById("password");

    togglePassword.addEventListener("click", function () {
      const type = passwordInput.getAttribute("type") === "password" ? "text" : "password";
      passwordInput.setAttribute("type", type);

      // Ubah ikon juga jika kamu pakai icon font seperti Font Awesome
      this.classList.toggle("fa-eye");
      this.classList.toggle("fa-eye-slash");
    });
  </script>

</body>
</html>
