<?php
require_once 'config.php';
require_once 'db.php';

// Set timezone to WIB (Jakarta, Indonesia)
date_default_timezone_set('Asia/Jakarta');

// Start session with error handling
try {
    session_start();
} catch (Exception $e) {
    error_log('Session start error: ' . $e->getMessage());
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi!';
    } else {
        try {
            // Use our verifyPassword function for better consistency
            if (verifyPassword($username, $password)) {
                // Get user details
                $pdo = getDb();
                $stmt = $pdo->prepare("SELECT id, username, role FROM users WHERE username = ?");
                $stmt->execute([$username]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user) {
                    // Login successful
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    
                    // Log successful login
                    error_log('User logged in: ' . $username . ' (ID: ' . $user['id'] . ', Role: ' . $user['role'] . ')');
                    
                    // Redirect based on role to prevent form resubmission
                    if ($user['role'] === 'admin') {
                        header('Location: admin.php');
                    } else {
                        header('Location: index.php');
                    }
                    exit;
                } else {
                    $error = 'User tidak ditemukan!';
                }
            } else {
                $error = 'Username atau password salah!';
                error_log('Failed login attempt for username: ' . $username);
            }
        } catch (Exception $e) {
            $error = 'Terjadi kesalahan sistem. Silakan coba lagi.';
            error_log('Login error: ' . $e->getMessage());
        }
    }
    
    // If there's an error, redirect to prevent form resubmission
    if ($error) {
        $_SESSION['login_error'] = $error;
        header('Location: login.php');
        exit;
    }
}

// Get error from session (if any)
if (isset($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - Logbook Kegiatan Harian</title>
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
        
        <!-- Main Login Form -->
        <div class="login-box">
            <div class="login-header">
                <h1>Masuk ke</h1>
                <h2>Logbook Kegiatan Harian</h2>
                <p>Pusat Data dan Sistem Informasi BGN</p>
            </div>
            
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
                        <input type="text" id="username" name="username" placeholder="Username atau Email" required 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="input-wrapper">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="password" name="password" placeholder="Password" required>
                        <i class="fas fa-eye password-toggle" onclick="togglePassword()"></i>
                    </div>
                </div>
                
                <div class="form-actions">
                    <a href="forgot_password.php" class="forgot-password">Lupa password?</a>
                </div>
                
                <button type="submit" class="login-btn primary">
                    <i class="fas fa-sign-in-alt"></i>
                    Masuk
                </button>
                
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
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.querySelector('.password-toggle');
            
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
        
        function closeErrorModal() {
            document.getElementById('errorModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const errorModal = document.getElementById('errorModal');
            if (event.target == errorModal) {
                errorModal.style.display = 'none';
            }
        }
    </script>
</body>
</html> 