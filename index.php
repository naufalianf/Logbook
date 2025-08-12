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

// Check if user is admin (redirect to admin panel)
if ($_SESSION['role'] === 'admin') {
    header('Location: admin.php');
    exit;
}

// Log user session untuk debugging
error_log("User session - ID: " . $_SESSION['user_id'] . ", Username: " . $_SESSION['username'] . ", Role: " . $_SESSION['role']);

// Handle tambah kegiatan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lokasi'], $_POST['kegiatan'])) {
    $result = tambahKegiatan($_POST['lokasi'], $_POST['kegiatan'], $_SESSION['user_id']);
    if ($result) {
        // Redirect dengan parameter untuk menandakan form telah di-submit
        header('Location: index.php?submitted=1');
        exit;
    } else {
        // Handle error jika gagal menambah kegiatan
        $error = 'Gagal menambah kegiatan. Silakan coba lagi.';
    }
}

// Reminder mechanism - WIB (Waktu Indonesia Barat)
$currentHour = (int)date('H');
$currentMinute = (int)date('i');
$currentTimezone = date_default_timezone_get();
$showReminder = false;
$reminderMessage = '';

// Check if current time matches reminder times (WIB)
if (($currentHour === 12 && $currentMinute >= 0 && $currentMinute <= 5) ||
    ($currentHour === 15 && $currentMinute >= 0 && $currentMinute <= 5) ||
    ($currentHour === 17 && $currentMinute >= 0 && $currentMinute <= 5)) {
    $showReminder = true;
    
    if ($currentHour === 12) {
        $reminderMessage = "Waktunya mencatat kegiatan siang hari! 📝 (WIB)";
    } elseif ($currentHour === 15) {
        $reminderMessage = "Jangan lupa catat kegiatan sore hari! ⏰ (WIB)";
    } elseif ($currentHour === 17) {
        $reminderMessage = "Waktunya review dan catat kegiatan hari ini! 📋 (WIB)";
    }
}

// Filter bulan/hari
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');
$harian = isset($_GET['harian']) ? $_GET['harian'] : '';

// User biasa hanya dapat melihat kegiatan sendiri
if ($harian) {
    $kegiatan = array_filter(getKegiatan($bulan, $_SESSION['user_id'], false), function($row) use ($harian) {
        return $row['tanggal'] === $harian;
    });
} else {
    $kegiatan = getKegiatan($bulan, $_SESSION['user_id'], false);
}

// Get user statistics
$userStats = getKegiatanStats($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Logbook Kegiatan Harian</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <script>
        // Auto-hide reminder after 10 seconds
        function hideReminder() {
            const reminder = document.getElementById('reminder-notification');
            if (reminder) {
                reminder.style.display = 'none';
            }
        }
        
        // Function to scroll to form and focus on it (disabled to prevent unwanted scrolling)
        function scrollToForm() {
            // Disabled to prevent unwanted scrolling
            // const form = document.querySelector('.form-kegiatan');
            // if (form) {
            //     form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            //     // Focus on the first input field
            //     const firstInput = form.querySelector('input[name="lokasi"]');
            //     if (firstInput) {
            //         firstInput.focus();
            //     }
            // }
        }
        
        // Function to scroll to table (only used after form submission)
        function scrollToTable() {
            const table = document.querySelector('.table-container');
            if (table) {
                table.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
        
        // Show reminder if it exists and handle form submission
        window.onload = function() {
            const reminder = document.getElementById('reminder-notification');
            if (reminder) {
                setTimeout(hideReminder, 10000); // Hide after 10 seconds
            }
            
            // Check if form was just submitted
            const urlParams = new URLSearchParams(window.location.search);
            const isFormSubmitted = urlParams.has('submitted');
            
            if (isFormSubmitted) {
                // Scroll to table to show the new entry
                setTimeout(scrollToTable, 300);
                
                // Clear the submitted parameter from URL
                const newUrl = window.location.pathname + window.location.search.replace(/[?&]submitted=1/, '');
                if (newUrl !== window.location.href) {
                    window.history.replaceState({}, document.title, newUrl);
                }
            }
        }
        
        // Handle form submission
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('.form-kegiatan');
            if (form) {
                form.addEventListener('submit', function() {
                    // Store current scroll position
                    sessionStorage.setItem('scrollPosition', window.scrollY);
                });
            }
            
            // Remove automatic scroll on input focus - let user control scroll position
            // const formInputs = document.querySelectorAll('.form-kegiatan input, .form-kegiatan textarea');
            // formInputs.forEach(input => {
            //     input.addEventListener('focus', function() {
            //         // Smooth scroll to form when input is focused
            //         setTimeout(() => {
            //             this.closest('.form-kegiatan').scrollIntoView({ 
            //                 behavior: 'smooth', 
            //                 block: 'center' 
            //             });
            //         }, 100);
            //     });
            // });
        });
            }
        }
    </script>
</head>
<body>
    <?php
    // Get current time in WIB (Waktu Indonesia Barat)
    $jam = date('H');
    $tanggal = date('d F Y');
    $hari = date('l');
    $waktu = date('H:i');
    
    // Mapping hari ke bahasa Indonesia
    $mapHari = [
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu',
    ];
    
    // Mapping bulan ke bahasa Indonesia
    $mapBulan = [
        'January' => 'Januari',
        'February' => 'Februari',
        'March' => 'Maret',
        'April' => 'April',
        'May' => 'Mei',
        'June' => 'Juni',
        'July' => 'Juli',
        'August' => 'Agustus',
        'September' => 'September',
        'October' => 'Oktober',
        'November' => 'November',
        'December' => 'Desember',
    ];
    
    $hariIndonesia = $mapHari[$hari] ?? $hari;
    $tanggalIndonesia = str_replace(array_keys($mapBulan), array_values($mapBulan), $tanggal);
    
    if ($jam >= 5 && $jam < 12) {
        $greeting = "Good Morning";
    } elseif ($jam >= 12 && $jam < 17) {
        $greeting = "Good Afternoon";
    } else {
        $greeting = "Good Evening";
    }
    ?>
    
    <?php if ($showReminder): ?>
    <div id="reminder-notification" class="reminder-notification">
        <div class="reminder-content">
            <span class="reminder-icon">🔔</span>
            <span class="reminder-text"><?php echo $reminderMessage; ?></span>
            <button class="reminder-close" onclick="hideReminder()">×</button>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="header-container">
        <div class="header-info">
            <h2><?php echo $greeting; ?>! 👋</h2>
            <p class="date-info"><?php echo $hariIndonesia . ', ' . $tanggalIndonesia . ' | ' . $waktu . ' WIB'; ?></p>
            <?php 
            $userProfile = getUserProfile($_SESSION['user_id']);
            $displayName = $userProfile['full_name'] ? $userProfile['full_name'] : $_SESSION['username'];
            ?>
            <p class="user-info">User: <?php echo htmlspecialchars($displayName); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</p>
        </div>
        <div class="header-right">
            <div class="logo-section">
                <img src="Logo BGN.jpg" alt="Logo BGN" class="logo-image">
            </div>
            <div class="user-actions">
                <a href="profile.php" class="logout-btn" style="background: #17a2b8;">Profil</a>
                <a href="logout.php" class="logout-btn">Keluar</a>
            </div>
        </div>
    </div>
    <h1>Logbook Kegiatan Harian</h1>
    
    <?php if (isset($error)): ?>
    <div class="error-message" style="background: #f8d7da; color: #721c24; padding: 12px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #f5c6cb;">
        <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>
    
    <!-- User Statistics -->
    <div class="user-stats" style="background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); color: white; padding: 20px; border-radius: 12px; margin-bottom: 25px; box-shadow: 0 4px 15px rgba(30, 64, 175, 0.2);">
        <h3 style="margin: 0 0 15px 0; font-size: 1.2rem;">📊 Statistik Kegiatan Anda</h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px;">
            <div style="text-align: center;">
                <div style="font-size: 2rem; font-weight: 700; margin-bottom: 5px;"><?php echo $userStats['total']; ?></div>
                <div style="font-size: 0.9rem; opacity: 0.9;">Total Kegiatan</div>
            </div>
            <div style="text-align: center;">
                <div style="font-size: 2rem; font-weight: 700; margin-bottom: 5px;"><?php echo isset($userStats['this_month']) ? $userStats['this_month'] : '0'; ?></div>
                <div style="font-size: 0.9rem; opacity: 0.9;">Kegiatan Bulan Ini</div>
            </div>
            <div style="text-align: center;">
                <div style="font-size: 1.2rem; font-weight: 600; margin-bottom: 5px;">
                    <?php echo (isset($userStats['latest_activity']) && $userStats['latest_activity']) ? date('d/m/Y', strtotime($userStats['latest_activity'])) : 'Belum ada'; ?>
                </div>
                <div style="font-size: 0.9rem; opacity: 0.9;">Kegiatan Terakhir</div>
            </div>
        </div>
    </div>
    <form method="post" class="form-kegiatan">
        <label>Lokasi:<br><input type="text" name="lokasi" required placeholder="Lokasi kegiatan"></label>
        <label>Kegiatan:<br><textarea name="kegiatan" required rows="4" placeholder="Tuliskan kegiatan, bisa multi-baris..."></textarea></label>
        <button type="submit">Catat</button>
    </form>
    <form method="get" class="form-bulan">
        <label>Bulan: <input type="month" name="bulan" value="<?php echo htmlspecialchars($bulan); ?>"></label>
        <label>atau Hari: <input type="date" name="harian" value="<?php echo isset($_GET['harian']) ? htmlspecialchars($_GET['harian']) : ''; ?>"></label>
        <button type="submit">Tampilkan</button>
        <a href="export_xlsx.php?bulan=<?php echo htmlspecialchars($bulan); ?>&harian=<?php echo htmlspecialchars($harian); ?>" class="btn-export" style="background:#388e3c">Unduh Excel</a>
    </form>
    <div class="table-container">
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Lokasi</th>
                <th>Kegiatan</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($kegiatan): $no=1; foreach ($kegiatan as $row): ?>
            <?php 
            // Validasi tambahan: pastikan data milik user yang login
            if (isset($row['user_id']) && $row['user_id'] != $_SESSION['user_id']) {
                continue; // Skip jika bukan milik user yang login
            }
            ?>
            <tr>
                <td><?php echo $no++; ?></td>
                <td><?php 
                    // Format tanggal dari YYYY-MM-DD menjadi DD/MM/YYYY
                    $tanggal = $row['tanggal'];
                    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $matches)) {
                        $formattedTanggal = $matches[3] . '/' . $matches[2] . '/' . $matches[1];
                    } else {
                        $formattedTanggal = $tanggal; // Fallback jika format tidak sesuai
                    }
                    echo htmlspecialchars($formattedTanggal); 
                ?></td>
                <td><?php echo htmlspecialchars($row['lokasi']); ?></td>
                <td class="kegiatan-cell" style="white-space: pre-line;"><?php echo htmlspecialchars($row['kegiatan']); ?></td>
            </tr>
        <?php endforeach; else: ?>
            <tr><td colspan="4">Belum ada kegiatan bulan ini untuk user <?php echo htmlspecialchars($_SESSION['username']); ?>.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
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