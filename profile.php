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

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username']) || !isset($_SESSION['role'])) {
    header('Location: login.php');
    exit;
}

$success = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $employee_id = trim($_POST['employee_id'] ?? '');
    
    if (empty($full_name)) {
        $error = 'Nama lengkap harus diisi!';
    } else {
        try {
            $result = updateUserProfile($_SESSION['user_id'], $full_name, $email, $phone, $department, $position, $employee_id);
            if ($result) {
                $success = 'Profil berhasil diperbarui!';
            } else {
                $error = 'Gagal memperbarui profil. Silakan coba lagi.';
            }
        } catch (Exception $e) {
            $error = 'Terjadi kesalahan sistem. Silakan coba lagi.';
            error_log('Profile update error: ' . $e->getMessage());
        }
    }
}

// Get current user profile
$userProfile = getUserProfile($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil User - Logbook Kegiatan Harian</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="header-container">
        <div class="header-info">
            <h2>Profil User 👤</h2>
            <p class="date-info"><?php echo date('l, d F Y | H:i'); ?> WIB</p>
            <p class="user-info">User: <?php echo htmlspecialchars($userProfile['full_name'] ?: $_SESSION['username']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</p>
        </div>
        <div class="header-right">
            <div class="logo-section">
                <img src="Logo BGN.jpg" alt="Logo BGN" class="logo-image">
            </div>
            <div class="user-actions">
                <a href="index.php" class="logout-btn" style="background: #28a745;">Dashboard</a>
                <a href="logout.php" class="logout-btn">Keluar</a>
            </div>
        </div>
    </div>
    
    <div class="profile-container" style="max-width: 800px; margin: 20px auto; padding: 20px;">
        <?php if ($success): ?>
        <div class="success-message" style="background: #d4edda; color: #155724; padding: 12px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #c3e6cb;">
            <?php echo htmlspecialchars($success); ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="error-message" style="background: #f8d7da; color: #721c24; padding: 12px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #f5c6cb;">
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>
        
        <div class="profile-card" style="background: white; border-radius: 12px; padding: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="text-align: center; margin-bottom: 30px; color: #1e3a8a;">📋 Informasi Profil</h1>
            
            <form method="post" class="profile-form">
                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div class="form-group">
                        <label for="full_name">Nama Lengkap *</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($userProfile['full_name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" value="<?php echo htmlspecialchars($userProfile['username']); ?>" readonly style="background: #f8f9fa;">
                    </div>
                </div>
                
                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($userProfile['email'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="phone">Nomor Telepon</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($userProfile['phone'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div class="form-group">
                        <label for="department">Departemen</label>
                        <input type="text" id="department" name="department" value="<?php echo htmlspecialchars($userProfile['department'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="position">Jabatan</label>
                        <input type="text" id="position" name="position" value="<?php echo htmlspecialchars($userProfile['position'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div class="form-group">
                        <label for="employee_id">ID Karyawan</label>
                        <input type="text" id="employee_id" name="employee_id" value="<?php echo htmlspecialchars($userProfile['employee_id'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="role">Role</label>
                        <input type="text" id="role" value="<?php echo htmlspecialchars($userProfile['role']); ?>" readonly style="background: #f8f9fa;">
                    </div>
                </div>
                
                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
                    <div class="form-group">
                        <label for="created_at">Tanggal Dibuat</label>
                        <input type="text" id="created_at" value="<?php echo htmlspecialchars($userProfile['created_at']); ?>" readonly style="background: #f8f9fa;">
                    </div>
                    <div class="form-group">
                        <label for="status">Status</label>
                        <input type="text" id="status" value="<?php echo $userProfile['is_active'] ? 'Aktif' : 'Nonaktif'; ?>" readonly style="background: <?php echo $userProfile['is_active'] ? '#d4edda' : '#f8d7da'; ?>;">
                    </div>
                </div>
                
                <div class="form-actions" style="text-align: center;">
                    <button type="submit" class="btn-primary" style="background: #007bff; color: white; padding: 12px 30px; border: none; border-radius: 6px; font-size: 16px; cursor: pointer;">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                    <a href="index.php" class="btn-secondary" style="background: #6c757d; color: white; padding: 12px 30px; border: none; border-radius: 6px; font-size: 16px; text-decoration: none; margin-left: 10px;">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </form>
        </div>
        
        <div class="profile-stats" style="background: white; border-radius: 12px; padding: 20px; margin-top: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h3 style="margin-bottom: 15px; color: #1e3a8a;">📊 Statistik Kegiatan</h3>
            <?php 
            $userStats = getKegiatanStats($_SESSION['user_id']);
            ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px;">
                <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                    <div style="font-size: 2rem; font-weight: 700; color: #007bff;"><?php echo $userStats['total']; ?></div>
                    <div style="font-size: 0.9rem; color: #6c757d;">Total Kegiatan</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                    <div style="font-size: 2rem; font-weight: 700; color: #28a745;"><?php echo isset($userStats['this_month']) ? $userStats['this_month'] : '0'; ?></div>
                    <div style="font-size: 0.9rem; color: #6c757d;">Bulan Ini</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                    <div style="font-size: 1.2rem; font-weight: 600; color: #ffc107;">
                        <?php echo (isset($userStats['latest_activity']) && $userStats['latest_activity']) ? date('d/m/Y', strtotime($userStats['latest_activity'])) : 'Belum ada'; ?>
                    </div>
                    <div style="font-size: 0.9rem; color: #6c757d;">Kegiatan Terakhir</div>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="app-footer">
        <div class="footer-content">
            <div class="footer-right">
                <p class="copyright">© 2025 Logbook Kegiatan Harian.<br>Semua hak dilindungi.</p>
            </div>
        </div>
    </footer>
</body>
</html> 