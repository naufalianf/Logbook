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

$message = '';
$error = '';

// Handle user management actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_user':
                $username = trim($_POST['username'] ?? '');
                $full_name = trim($_POST['full_name'] ?? '');
                $password = $_POST['password'] ?? '';
                $role = $_POST['role'] ?? 'user';
                
                if (empty($username) || empty($password)) {
                    $error = 'Username dan password harus diisi!';
                } else {
                    $pdo = getDb();
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    
                    try {
                        $stmt = $pdo->prepare("INSERT INTO users (username, full_name, password, role, created_at) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$username, $full_name, $hashedPassword, $role, date('Y-m-d H:i:s')]);
                        $message = 'User berhasil ditambahkan!';
                    } catch (PDOException $e) {
                        $error = 'Username sudah ada atau terjadi error!';
                    }
                }
                break;
                
            case 'delete_user':
                $user_id = $_POST['user_id'] ?? 0;
                if ($user_id != $_SESSION['user_id']) { // Prevent self-deletion
                    $pdo = getDb();
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $message = 'User berhasil dihapus!';
                } else {
                    $error = 'Tidak bisa menghapus akun sendiri!';
                }
                break;
                
            case 'edit_user':
                $user_id = $_POST['user_id'] ?? 0;
                $username = trim($_POST['username'] ?? '');
                $full_name = trim($_POST['full_name'] ?? '');
                $password = $_POST['password'] ?? '';
                $role = $_POST['role'] ?? 'user';
                
                if (empty($username)) {
                    $error = 'Username harus diisi!';
                } else {
                    $pdo = getDb();
                    
                    if (!empty($password)) {
                        // Update with new password
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE users SET username = ?, full_name = ?, password = ?, role = ? WHERE id = ?");
                        $stmt->execute([$username, $full_name, $hashedPassword, $role, $user_id]);
                    } else {
                        // Update without changing password
                        $stmt = $pdo->prepare("UPDATE users SET username = ?, full_name = ?, role = ? WHERE id = ?");
                        $stmt->execute([$username, $full_name, $role, $user_id]);
                    }
                    
                    $message = 'User berhasil diupdate!';
                }
                break;
        }
    }
}

// Get all users with profile information
$pdo = getDb();
$users = $pdo->query("SELECT id, username, full_name, role, created_at FROM users ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get filter parameters
$filterUser = isset($_GET['filter_user']) ? $_GET['filter_user'] : '';
$filterMonth = isset($_GET['filter_month']) ? $_GET['filter_month'] : '';

// Get all activities with user information and apply filters
$activities = getKegiatan($filterMonth, null, true); // Admin can see all activities

// Apply user filter if specified
if (!empty($filterUser)) {
    $activities = array_filter($activities, function($activity) use ($filterUser) {
        return $activity['username'] === $filterUser;
    });
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel - Logbook Kegiatan Harian</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        function confirmDelete(username, userId) {
            // Set confirmation modal values
            document.getElementById('confirmMessage').textContent = 'Yakin ingin menghapus user "' + username + '"?\n\nTindakan ini tidak dapat dibatalkan.';
            document.getElementById('confirmModal').style.display = 'block';
            document.getElementById('deleteUserId').value = userId;
        }
        
        function executeDelete() {
            // Create and submit delete form
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete_user">
                <input type="hidden" name="user_id" value="${document.getElementById('deleteUserId').value}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
        
        function editUser(userId, username, fullName, role) {
            // Set form values
            document.getElementById('edit_user_id').value = userId;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_full_name').value = fullName || '';
            document.getElementById('edit_role').value = role;
            
            // Show modal
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        function closeConfirmModal() {
            document.getElementById('confirmModal').style.display = 'none';
        }
        
        function closeSuccessModal() {
            document.getElementById('successModal').style.display = 'none';
        }
        
        function closeErrorModal() {
            document.getElementById('errorModal').style.display = 'none';
        }
        
        function toggleEditPassword() {
            const passwordInput = document.getElementById('edit_password');
            const toggleIcon = document.querySelector('.edit-user-form .password-toggle');
            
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
        
        function toggleAddPassword() {
            const passwordInput = document.getElementById('add_password');
            const toggleIcon = document.querySelector('.add-user-form .password-toggle');
            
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
        
        function clearFilters() {
            // Redirect to admin page without filter parameters
            window.location.href = 'admin.php';
        }
        
        // Handle filter form submission with smooth scroll
        document.addEventListener('DOMContentLoaded', function() {
            const filterForm = document.getElementById('filterForm');
            if (filterForm) {
                filterForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    // Get form data
                    const formData = new FormData(filterForm);
                    const params = new URLSearchParams(formData);
                    
                    // Update URL without page reload
                    const newUrl = 'admin.php?' + params.toString();
                    window.history.pushState({}, '', newUrl);
                    
                    // Reload the page content without full page reload
                    location.reload();
                });
            }
        });
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const editModal = document.getElementById('editModal');
            const confirmModal = document.getElementById('confirmModal');
            const successModal = document.getElementById('successModal');
            const errorModal = document.getElementById('errorModal');
            
            if (event.target == editModal) {
                editModal.style.display = 'none';
            }
            if (event.target == confirmModal) {
                confirmModal.style.display = 'none';
            }
            if (event.target == successModal) {
                successModal.style.display = 'none';
            }
            if (event.target == errorModal) {
                errorModal.style.display = 'none';
            }
        }
    </script>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <div class="admin-header-left">
                <img src="Logo BGN.jpg" alt="Logo BGN" class="admin-logo">
                <div>
                    <h1>Admin Panel</h1>
                    <p>Logbook Kegiatan Harian - BGN</p>
                </div>
            </div>
            <div class="admin-header-right">
                <span>Selamat datang, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="profile.php" class="logout-btn" style="background: #17a2b8;">Profil</a>
                <a href="logout.php" class="logout-btn">Keluar</a>
            </div>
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
        
        <div class="admin-content">
            <!-- User Management Section -->
            <div class="admin-section">
                <h2>Manajemen User</h2>
                
                <!-- Add User Form -->
                <div class="add-user-form">
                    <h3>Tambah User Baru</h3>
                    <form method="post">
                        <input type="hidden" name="action" value="add_user">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Username:</label>
                                <input type="text" name="username" required>
                            </div>
                            <div class="form-group">
                                <label>Nama Lengkap:</label>
                                <input type="text" name="full_name" placeholder="Masukkan nama lengkap">
                            </div>
                            <div class="form-group">
                                <label>Password:</label>
                                <div class="input-wrapper">
                                    <input type="password" id="add_password" name="password" required>
                                    <i class="fas fa-eye password-toggle" onclick="toggleAddPassword()"></i>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Role:</label>
                                <select name="role">
                                    <option value="user">User</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn-primary">Tambah User</button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Users List -->
                <div class="users-list">
                    <h3>Daftar User</h3>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Role</th>
                                <th>Tanggal Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['full_name'] ?: 'Belum diisi'); ?></td>
                                <td>
                                    <span class="role-badge role-<?php echo $user['role']; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td><?php echo $user['created_at']; ?></td>
                                <td>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <div class="action-buttons">
                                        <a href="view_user_profile.php?user_id=<?php echo $user['id']; ?>" class="btn-view" style="background: #17a2b8; color: white; padding: 5px 10px; text-decoration: none; border-radius: 4px; font-size: 12px;">
                                            <i class="fas fa-user"></i> Profil
                                        </a>
                                        <button type="button" class="btn-edit" 
                                                onclick="editUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>', '<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>', '<?php echo $user['role']; ?>')">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button type="button" class="btn-danger" 
                                                onclick="confirmDelete('<?php echo htmlspecialchars($user['username']); ?>', <?php echo $user['id']; ?>)">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    </div>
                                    <?php else: ?>
                                    <span class="current-user">Akun Anda</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Activities Overview Section -->
            <div class="admin-section">
                <h2>Overview Kegiatan</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Kegiatan</h3>
                        <p class="stat-number"><?php echo count($activities); ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Total User</h3>
                        <p class="stat-number"><?php echo count($users); ?></p>
                    </div>
                </div>
                
                <div class="activities-list">
                    <h3>Semua Kegiatan</h3>
                    
                    <!-- Filter Form -->
                    <div class="filter-section">
                        <form method="get" class="filter-form" id="filterForm">
                            <div class="filter-row">
                                <div class="filter-group">
                                    <label>Filter by User:</label>
                                    <select name="filter_user" id="filterUser">
                                        <option value="">Semua User</option>
                                        <?php foreach ($users as $user): ?>
                                        <option value="<?php echo htmlspecialchars($user['username']); ?>" 
                                                <?php echo ($filterUser === $user['username']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($user['username']); ?> (<?php echo ucfirst($user['role']); ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="filter-group">
                                    <label>Filter by Month:</label>
                                    <input type="month" name="filter_month" id="filterMonth" value="<?php echo htmlspecialchars($filterMonth); ?>">
                                </div>
                                
                                <div class="filter-group">
                                    <button type="submit" class="btn-primary">
                                        <i class="fas fa-filter"></i> Apply Filters
                                    </button>
                                </div>
                                
                                <div class="filter-group">
                                    <button type="button" class="btn-secondary" onclick="clearFilters()">
                                        <i class="fas fa-times"></i> Clear Filters
                                    </button>
                                </div>
                                
                                <div class="filter-group">
                                    <a href="export_admin_xlsx.php?filter_user=<?php echo urlencode($filterUser); ?>&filter_month=<?php echo urlencode($filterMonth); ?>" class="btn-export-admin">
                                        <i class="fas fa-file-excel"></i> Unduh Excel
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Filter Info -->
                    <?php if (!empty($filterUser) || !empty($filterMonth)): ?>
                    <div class="filter-info">
                        <p>
                            <strong>Filter Aktif:</strong>
                            <?php if (!empty($filterUser)): ?>
                                <span class="filter-tag">User: <?php echo htmlspecialchars($filterUser); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($filterMonth)): ?>
                                <span class="filter-tag">Bulan: <?php echo htmlspecialchars($filterMonth); ?></span>
                            <?php endif; ?>
                            <span class="filter-count">(<?php echo count($activities); ?> kegiatan ditemukan)</span>
                        </p>
                    </div>
                    <?php endif; ?>
                    
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>User</th>
                                <th>Tanggal</th>
                                <th>Lokasi</th>
                                <th>Kegiatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($activities): $no = 1; foreach ($activities as $activity): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><?php echo htmlspecialchars($activity['username'] ?? 'Unknown'); ?></td>
                                <td><?php 
                                    // Format tanggal dari YYYY-MM-DD menjadi DD/MM/YYYY
                                    $tanggal = $activity['tanggal'];
                                    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $matches)) {
                                        $formattedTanggal = $matches[3] . '/' . $matches[2] . '/' . $matches[1];
                                    } else {
                                        $formattedTanggal = $tanggal; // Fallback jika format tidak sesuai
                                    }
                                    echo htmlspecialchars($formattedTanggal); 
                                ?></td>
                                <td><?php echo htmlspecialchars($activity['lokasi']); ?></td>
                                <td><?php echo htmlspecialchars($activity['kegiatan']); ?></td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr>
                                <td colspan="5">Belum ada kegiatan.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Edit User Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit User</h3>
                <span class="close" onclick="closeEditModal()">&times;</span>
            </div>
            <form method="post" class="edit-user-form">
                <input type="hidden" name="action" value="edit_user">
                <input type="hidden" id="edit_user_id" name="user_id">
                
                <div class="form-group">
                    <label>Username:</label>
                    <input type="text" id="edit_username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label>Nama Lengkap:</label>
                    <input type="text" id="edit_full_name" name="full_name" placeholder="Masukkan nama lengkap">
                </div>
                
                <div class="form-group">
                    <label>Password Baru (kosongkan jika tidak ingin mengubah):</label>
                    <div class="input-wrapper">
                        <input type="password" id="edit_password" name="password" placeholder="Kosongkan untuk tidak mengubah password">
                        <i class="fas fa-eye password-toggle" onclick="toggleEditPassword()"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Role:</label>
                    <select id="edit_role" name="role">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn-secondary" onclick="closeEditModal()">Batal</button>
                    <button type="submit" class="btn-primary">Update User</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Confirm Delete Modal -->
    <div id="confirmModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Konfirmasi Hapus</h3>
                <span class="close" onclick="closeConfirmModal()">&times;</span>
            </div>
            <div class="confirm-content">
                <p id="confirmMessage"></p>
                <input type="hidden" id="deleteUserId">
                <div class="modal-actions">
                    <button type="button" class="btn-secondary" onclick="closeConfirmModal()">Batal</button>
                    <button type="button" class="btn-danger" onclick="executeDelete()">Hapus</button>
                </div>
            </div>
        </div>
    </div>
</body>
</html> 