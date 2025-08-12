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

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Get user ID from URL parameter
$target_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

if (!$target_user_id) {
    header('Location: admin.php');
    exit;
}

// Get target user profile
$userProfile = getUserProfile($target_user_id);

if (!$userProfile) {
    header('Location: admin.php');
    exit;
}

// Get user activities
$userActivities = getKegiatan(null, $target_user_id, false);
$userStats = getKegiatanStats($target_user_id);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil User - Admin Panel</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="header-container">
        <div class="header-info">
            <h2>Profil User 👤</h2>
            <p class="date-info"><?php echo date('l, d F Y | H:i'); ?> WIB</p>
            <p class="user-info">Admin: <?php echo htmlspecialchars($_SESSION['username']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</p>
        </div>
        <div class="header-right">
            <div class="logo-section">
                <img src="Logo BGN.jpg" alt="Logo BGN" class="logo-image">
            </div>
            <div class="user-actions">
                <a href="admin.php" class="logout-btn" style="background: #28a745;">Admin Panel</a>
                <a href="profile.php" class="logout-btn" style="background: #17a2b8;">Profil Saya</a>
                <a href="logout.php" class="logout-btn">Keluar</a>
            </div>
        </div>
    </div>
    
    <div class="profile-container" style="max-width: 1000px; margin: 20px auto; padding: 20px;">
        <div class="profile-card" style="background: white; border-radius: 12px; padding: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                <h1 style="color: #1e3a8a;">📋 Profil User: <?php echo htmlspecialchars($userProfile['full_name'] ?: $userProfile['username']); ?></h1>
                <div style="display: flex; gap: 10px;">
                    <a href="admin.php" class="btn-secondary" style="background: #6c757d; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; font-size: 14px;">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                <!-- User Information -->
                <div>
                    <h3 style="color: #1e3a8a; margin-bottom: 20px;">👤 Informasi User</h3>
                    
                    <div class="info-row" style="margin-bottom: 15px;">
                        <label style="font-weight: 600; color: #495057; display: block; margin-bottom: 5px;">Nama Lengkap:</label>
                        <div style="padding: 10px; background: #f8f9fa; border-radius: 6px; border: 1px solid #dee2e6;">
                            <?php echo htmlspecialchars($userProfile['full_name'] ?: 'Belum diisi'); ?>
                        </div>
                    </div>
                    
                    <div class="info-row" style="margin-bottom: 15px;">
                        <label style="font-weight: 600; color: #495057; display: block; margin-bottom: 5px;">Username:</label>
                        <div style="padding: 10px; background: #f8f9fa; border-radius: 6px; border: 1px solid #dee2e6;">
                            <?php echo htmlspecialchars($userProfile['username']); ?>
                        </div>
                    </div>
                    
                    <div class="info-row" style="margin-bottom: 15px;">
                        <label style="font-weight: 600; color: #495057; display: block; margin-bottom: 5px;">Email:</label>
                        <div style="padding: 10px; background: #f8f9fa; border-radius: 6px; border: 1px solid #dee2e6;">
                            <?php echo htmlspecialchars($userProfile['email'] ?: 'Belum diisi'); ?>
                        </div>
                    </div>
                    
                    <div class="info-row" style="margin-bottom: 15px;">
                        <label style="font-weight: 600; color: #495057; display: block; margin-bottom: 5px;">Nomor Telepon:</label>
                        <div style="padding: 10px; background: #f8f9fa; border-radius: 6px; border: 1px solid #dee2e6;">
                            <?php echo htmlspecialchars($userProfile['phone'] ?: 'Belum diisi'); ?>
                        </div>
                    </div>
                    
                    <div class="info-row" style="margin-bottom: 15px;">
                        <label style="font-weight: 600; color: #495057; display: block; margin-bottom: 5px;">Departemen:</label>
                        <div style="padding: 10px; background: #f8f9fa; border-radius: 6px; border: 1px solid #dee2e6;">
                            <?php echo htmlspecialchars($userProfile['department'] ?: 'Belum diisi'); ?>
                        </div>
                    </div>
                    
                    <div class="info-row" style="margin-bottom: 15px;">
                        <label style="font-weight: 600; color: #495057; display: block; margin-bottom: 5px;">Jabatan:</label>
                        <div style="padding: 10px; background: #f8f9fa; border-radius: 6px; border: 1px solid #dee2e6;">
                            <?php echo htmlspecialchars($userProfile['position'] ?: 'Belum diisi'); ?>
                        </div>
                    </div>
                    
                    <div class="info-row" style="margin-bottom: 15px;">
                        <label style="font-weight: 600; color: #495057; display: block; margin-bottom: 5px;">ID Karyawan:</label>
                        <div style="padding: 10px; background: #f8f9fa; border-radius: 6px; border: 1px solid #dee2e6;">
                            <?php echo htmlspecialchars($userProfile['employee_id'] ?: 'Belum diisi'); ?>
                        </div>
                    </div>
                    
                    <div class="info-row" style="margin-bottom: 15px;">
                        <label style="font-weight: 600; color: #495057; display: block; margin-bottom: 5px;">Role:</label>
                        <div style="padding: 10px; background: <?php echo $userProfile['role'] === 'admin' ? '#f8d7da' : '#d4edda'; ?>; border-radius: 6px; border: 1px solid <?php echo $userProfile['role'] === 'admin' ? '#f5c6cb' : '#c3e6cb'; ?>;">
                            <span style="color: <?php echo $userProfile['role'] === 'admin' ? '#721c24' : '#155724'; ?>; font-weight: 600;">
                                <?php echo ucfirst($userProfile['role']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="info-row" style="margin-bottom: 15px;">
                        <label style="font-weight: 600; color: #495057; display: block; margin-bottom: 5px;">Status:</label>
                        <div style="padding: 10px; background: <?php echo $userProfile['is_active'] ? '#d4edda' : '#f8d7da'; ?>; border-radius: 6px; border: 1px solid <?php echo $userProfile['is_active'] ? '#c3e6cb' : '#f5c6cb'; ?>;">
                            <span style="color: <?php echo $userProfile['is_active'] ? '#155724' : '#721c24'; ?>; font-weight: 600;">
                                <?php echo $userProfile['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="info-row" style="margin-bottom: 15px;">
                        <label style="font-weight: 600; color: #495057; display: block; margin-bottom: 5px;">Tanggal Dibuat:</label>
                        <div style="padding: 10px; background: #f8f9fa; border-radius: 6px; border: 1px solid #dee2e6;">
                            <?php echo htmlspecialchars($userProfile['created_at']); ?>
                        </div>
                    </div>
                </div>
                
                <!-- User Statistics -->
                <div>
                    <h3 style="color: #1e3a8a; margin-bottom: 20px;">📊 Statistik Kegiatan</h3>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 30px;">
                        <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 8px; border: 1px solid #dee2e6;">
                            <div style="font-size: 2rem; font-weight: 700; color: #007bff;"><?php echo $userStats['total']; ?></div>
                            <div style="font-size: 0.9rem; color: #6c757d;">Total Kegiatan</div>
                        </div>
                        <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 8px; border: 1px solid #dee2e6;">
                            <div style="font-size: 2rem; font-weight: 700; color: #28a745;"><?php echo isset($userStats['this_month']) ? $userStats['this_month'] : '0'; ?></div>
                            <div style="font-size: 0.9rem; color: #6c757d;">Bulan Ini</div>
                        </div>
                        <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 8px; border: 1px solid #dee2e6;">
                            <div style="font-size: 1.2rem; font-weight: 600; color: #ffc107;">
                                <?php echo (isset($userStats['latest_activity']) && $userStats['latest_activity']) ? date('d/m/Y', strtotime($userStats['latest_activity'])) : 'Belum ada'; ?>
                            </div>
                            <div style="font-size: 0.9rem; color: #6c757d;">Kegiatan Terakhir</div>
                        </div>
                        <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 8px; border: 1px solid #dee2e6;">
                            <div style="font-size: 2rem; font-weight: 700; color: #6f42c1;"><?php echo count($userActivities); ?></div>
                            <div style="font-size: 0.9rem; color: #6c757d;">Kegiatan Tampil</div>
                        </div>
                    </div>
                    
                    <h4 style="color: #1e3a8a; margin-bottom: 15px;">📝 Kegiatan Terbaru</h4>
                    <div style="max-height: 300px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 6px;">
                        <?php if ($userActivities): ?>
                            <table style="width: 100%; border-collapse: collapse;">
                                <thead style="background: #f8f9fa;">
                                    <tr>
                                        <th style="padding: 10px; text-align: left; border-bottom: 1px solid #dee2e6;">Tanggal</th>
                                        <th style="padding: 10px; text-align: left; border-bottom: 1px solid #dee2e6;">Lokasi</th>
                                        <th style="padding: 10px; text-align: left; border-bottom: 1px solid #dee2e6;">Kegiatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (array_slice($userActivities, 0, 10) as $activity): ?>
                                    <tr>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;"><?php echo date('d/m/Y', strtotime($activity['tanggal'])); ?></td>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;"><?php echo htmlspecialchars($activity['lokasi']); ?></td>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;"><?php echo htmlspecialchars($activity['kegiatan']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div style="padding: 20px; text-align: center; color: #6c757d;">
                                <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 10px;"></i>
                                <p>Belum ada kegiatan</p>
                            </div>
                        <?php endif; ?>
                    </div>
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