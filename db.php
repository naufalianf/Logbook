<?php
date_default_timezone_set('Asia/Jakarta');
// db.php
// Koneksi ke MySQL dan fungsi CRUD dengan user management

function getDb() {
    try {
        $host = 'localhost';
        $dbname = 'absen';
        $username = 'root';
        $password = '';
        
        $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Create tables if they don't exist
        createTables($db);
        
        return $db;
    } catch (PDOException $e) {
        error_log("Database connection error: " . $e->getMessage());
        throw $e;
    }
}

function createTables($db) {
    // Create users table
    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'user') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Create kegiatan table
    $db->exec("CREATE TABLE IF NOT EXISTS kegiatan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        tanggal DATE NOT NULL,
        lokasi TEXT NOT NULL,
        kegiatan TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    
    // Only create default users if they don't exist (don't update existing ones)
    try {
        // Check if admin exists
        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
        $stmt->execute();
        if ($stmt->fetchColumn() == 0) {
            $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->execute(['admin', $hashedPassword, 'admin']);
            error_log("Admin user created");
        }
        
        // Check if user exists
        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = 'user'");
        $stmt->execute();
        if ($stmt->fetchColumn() == 0) {
            $hashedPassword = password_hash('user123', PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->execute(['user', $hashedPassword, 'user']);
            error_log("User created");
        }
    } catch (Exception $e) {
        error_log("User creation error: " . $e->getMessage());
    }
}

function tambahKegiatan($lokasi, $kegiatan, $user_id) {
    $db = getDb();
    $tanggal = date('Y-m-d');
    $stmt = $db->prepare("INSERT INTO kegiatan (user_id, tanggal, lokasi, kegiatan) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$user_id, $tanggal, $lokasi, $kegiatan]);
}

function getKegiatan($bulan = null, $user_id = null, $is_admin = false) {
    $db = getDb();
    
    if ($is_admin) {
        // Admin can see all activities
        if ($bulan) {
            $stmt = $db->prepare("
                SELECT k.*, u.username, u.full_name, u.department, u.position 
                FROM kegiatan k 
                JOIN users u ON k.user_id = u.id 
                WHERE DATE_FORMAT(k.tanggal, '%Y-%m') = ? 
                ORDER BY k.tanggal DESC, k.id DESC
            ");
            $stmt->execute([$bulan]);
        } else {
            $stmt = $db->query("
                SELECT k.*, u.username, u.full_name, u.department, u.position 
                FROM kegiatan k 
                JOIN users u ON k.user_id = u.id 
                ORDER BY k.tanggal DESC, k.id DESC
            ");
        }
    } else {
        // Regular users can only see their own activities
        if ($bulan) {
            $stmt = $db->prepare("
                SELECT k.*, u.username, u.full_name, u.department, u.position 
                FROM kegiatan k 
                JOIN users u ON k.user_id = u.id 
                WHERE k.user_id = ? AND DATE_FORMAT(k.tanggal, '%Y-%m') = ? 
                ORDER BY k.tanggal DESC, k.id DESC
            ");
            $stmt->execute([$user_id, $bulan]);
        } else {
            $stmt = $db->prepare("
                SELECT k.*, u.username, u.full_name, u.department, u.position 
                FROM kegiatan k 
                JOIN users u ON k.user_id = u.id 
                WHERE k.user_id = ? 
                ORDER BY k.tanggal DESC, k.id DESC
            ");
            $stmt->execute([$user_id]);
        }
    }
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function hapusKegiatan($id, $user_id = null, $is_admin = false) {
    $db = getDb();
    
    if ($is_admin) {
        // Admin can delete any activity
        $stmt = $db->prepare("DELETE FROM kegiatan WHERE id = ?");
        return $stmt->execute([$id]);
    } else {
        // Regular users can only delete their own activities
        $stmt = $db->prepare("DELETE FROM kegiatan WHERE id = ? AND user_id = ?");
        return $stmt->execute([$id, $user_id]);
    }
}

function getUserById($user_id) {
    $db = getDb();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getUserByUsername($username) {
    $db = getDb();
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getAllUsers() {
    $db = getDb();
    $stmt = $db->query("SELECT id, username, role, created_at FROM users ORDER BY created_at DESC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function createUser($username, $password, $role = 'user', $full_name = null, $email = null, $phone = null, $department = null, $position = null, $employee_id = null) {
    $db = getDb();
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (username, password, role, full_name, email, phone, department, position, employee_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    return $stmt->execute([$username, $hashedPassword, $role, $full_name, $email, $phone, $department, $position, $employee_id]);
}

function updateUserPassword($user_id, $newPassword) {
    $db = getDb();
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
    return $stmt->execute([$hashedPassword, $user_id]);
}

function updateUserProfile($user_id, $full_name, $email, $phone, $department, $position, $employee_id) {
    $db = getDb();
    $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, department = ?, position = ?, employee_id = ? WHERE id = ?");
    return $stmt->execute([$full_name, $email, $phone, $department, $position, $employee_id, $user_id]);
}

function getUserProfile($user_id) {
    $db = getDb();
    $stmt = $db->prepare("SELECT id, username, full_name, email, phone, department, position, employee_id, role, is_active, created_at FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getAllUsersWithProfile() {
    $db = getDb();
    $stmt = $db->query("SELECT id, username, full_name, email, phone, department, position, employee_id, role, is_active, created_at FROM users ORDER BY id");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function verifyPassword($username, $password) {
    $db = getDb();
    $stmt = $db->prepare("SELECT password FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $storedHash = $stmt->fetchColumn();
    
    if ($storedHash) {
        return password_verify($password, $storedHash);
    }
    return false;
}

function getKegiatanStats($user_id) {
    $db = getDb();
    
    // Get total activities
    $stmt = $db->prepare("SELECT COUNT(*) FROM kegiatan WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $totalKegiatan = $stmt->fetchColumn();
    
    // Get activities this month
    $currentMonth = date('Y-m');
    $stmt = $db->prepare("SELECT COUNT(*) FROM kegiatan WHERE user_id = ? AND DATE_FORMAT(tanggal, '%Y-%m') = ?");
    $stmt->execute([$user_id, $currentMonth]);
    $kegiatanBulanIni = $stmt->fetchColumn();
    
    // Get activities today
    $today = date('Y-m-d');
    $stmt = $db->prepare("SELECT COUNT(*) FROM kegiatan WHERE user_id = ? AND tanggal = ?");
    $stmt->execute([$user_id, $today]);
    $kegiatanHariIni = $stmt->fetchColumn();
    
    // Get latest activity date
    $stmt = $db->prepare("SELECT MAX(tanggal) FROM kegiatan WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $latestActivity = $stmt->fetchColumn();
    
    return [
        'total' => $totalKegiatan,
        'this_month' => $kegiatanBulanIni,
        'today' => $kegiatanHariIni,
        'latest_activity' => $latestActivity
    ];
} 