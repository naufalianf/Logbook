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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Email harus diisi!';
    } else {
        // Check if email exists in database
        $pdo = getDb();
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE username = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store reset token in database
            $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
            $stmt->execute([$token, $expires, $user['id']]);
            
            // In a real application, you would send an email here
            // For demo purposes, we'll show the reset link
            $resetLink = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "/reset_password.php?token=" . $token;
            
            $message = "Link reset password telah dikirim ke email Anda. Untuk demo, link reset: <a href='$resetLink' target='_blank'>$resetLink</a>";
        } else {
            $error = 'Email tidak ditemukan dalam sistem!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lupa Password - Logbook Kegiatan Harian</title>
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
        
        <!-- Main Forgot Password Form -->
        <div class="login-box">
            <div class="login-header">
                <h1>Lupa Password</h1>
                <h2>Reset Password</h2>
                <p>Masukkan username Anda untuk reset password</p>
            </div>
            
            <?php if ($message): ?>
            <div id="successModal" class="modal" style="display: block;">
                <div class="modal-content">
                    <div class="modal-header" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                        <h3>Berhasil</h3>
                        <span class="close" onclick="closeSuccessModal()">&times;</span>
                    </div>
                    <div class="confirm-content">
                        <p><?php echo $message; ?></p>
                        <div class="modal-actions">
                            <button type="button" class="btn-primary" onclick="closeSuccessModal()">OK</button>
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
            
            <form method="post" class="login-form">
                <div class="form-group">
                    <div class="input-wrapper">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" id="email" name="email" placeholder="Masukkan username" required 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                </div>
                
                <button type="submit" class="login-btn primary">
                    <i class="fas fa-paper-plane"></i>
                    Kirim Link Reset
                </button>
                
                <div class="form-actions">
                    <a href="login.php" class="back-to-login">
                        <i class="fas fa-arrow-left"></i>
                        Kembali ke Login
                    </a>
                </div>
            </form>
            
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