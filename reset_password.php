<?php
require_once 'config.php';
require_once 'db.php';

// Set timezone to WIB (Jakarta, Indonesia)
date_default_timezone_set('Asia/Jakarta');

session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$message = '';
$error = '';
$token = $_GET['token'] ?? '';

if (empty($token)) {
    header('Location: login.php');
    exit;
}

// Verify token
$pdo = getDb();
$stmt = $pdo->prepare("SELECT id, username FROM users WHERE reset_token = ? AND reset_expires > NOW()");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $error = 'Token reset password tidak valid atau sudah kadaluarsa!';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($password) || empty($confirm_password)) {
        $error = 'Password dan konfirmasi password harus diisi!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } elseif ($password !== $confirm_password) {
        $error = 'Password dan konfirmasi password tidak sama!';
    } else {
        // Update password and clear reset token
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
        $stmt->execute([$hashedPassword, $user['id']]);
        
        $message = 'Password berhasil diubah! Silakan login dengan password baru Anda.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Reset Password - Logbook Kegiatan Harian</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <!-- Top-left Logo -->
        <div class="login-logo-top-left">
            <img src="Logo BGN.jpg" alt="Logo BGN" class="logo-small">
        </div>
        
        <!-- Top-right Decorative Elements -->
        <div class="login-decorative">
            <div class="decorative-circle circle-1"></div>
            <div class="decorative-circle circle-2"></div>
            <div class="decorative-circle circle-3"></div>
        </div>
        
        <!-- Main Reset Password Form -->
        <div class="login-box">
            <div class="login-header">
                <h1>Reset Password</h1>
                <h2>Password Baru</h2>
                <p>Masukkan password baru untuk akun Anda</p>
            </div>
            
            <?php if ($message): ?>
            <div id="successModal" class="modal" style="display: block;">
                <div class="modal-content">
                    <div class="modal-header" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                        <h3>Berhasil</h3>
                        <span class="close" onclick="closeSuccessModal()">&times;</span>
                    </div>
                    <div class="confirm-content">
                        <p><?php echo htmlspecialchars($message); ?></p>
                        <div class="modal-actions">
                            <a href="login.php" class="btn-primary" style="text-decoration: none; display: inline-block;">Klik di sini untuk login</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div id="errorModal" class="modal" style="display: block;">
                <div class="modal-content">
                    <div class="modal-header" style="background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%);">
                        <h3>Error</h3>
                        <span class="close" onclick="closeErrorModal()">&times;</span>
                    </div>
                    <div class="confirm-content">
                        <p><?php echo htmlspecialchars($error); ?></p>
                        <div class="modal-actions">
                            <button type="button" class="btn-secondary" onclick="closeErrorModal()">OK</button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($user && !$message): ?>
            <form method="post" class="login-form">
                <div class="form-group">
                    <div class="input-wrapper">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="password" name="password" placeholder="Password baru" required>
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('password')"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="input-wrapper">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Konfirmasi password baru" required>
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('confirm_password')"></i>
                    </div>
                </div>
                
                <button type="submit" class="login-btn primary">
                    <i class="fas fa-key"></i>
                    Ubah Password
                </button>
                
                <div class="form-actions">
                    <a href="login.php" class="back-to-login">
                        <i class="fas fa-arrow-left"></i>
                        Kembali ke Login
                    </a>
                </div>
            </form>
            <?php endif; ?>
            
            <div class="login-footer">
                <p>© 2025 Pusat Data dan Sistem Informasi BGN</p>
            </div>
        </div>
        
        <!-- Right-side Feedback Button -->
        <div class="feedback-button">
            <button class="feedback-btn">
                <i class="fas fa-comment"></i>
                Feedback
            </button>
        </div>
    </div>
    
    <script>
        function togglePassword(inputId) {
            const passwordInput = document.getElementById(inputId);
            const toggleIcon = passwordInput.nextElementSibling;
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
        
        function closeSuccessModal() {
            document.getElementById('successModal').style.display = 'none';
        }
        
        function closeErrorModal() {
            document.getElementById('errorModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const successModal = document.getElementById('successModal');
            const errorModal = document.getElementById('errorModal');
            
            if (event.target == successModal) {
                successModal.style.display = 'none';
            }
            if (event.target == errorModal) {
                errorModal.style.display = 'none';
            }
        }
    </script>
</body>
</html> 