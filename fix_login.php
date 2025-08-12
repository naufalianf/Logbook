<?php
// Comprehensive fix script for login issues
echo "<h1>Absen Mandiri - Login Fix Script</h1>";

// Step 1: Check PHP and extensions
echo "<h2>Step 1: PHP Configuration Check</h2>";
echo "<p>PHP Version: " . phpversion() . "</p>";

$required_extensions = ['pdo', 'pdo_mysql', 'session'];
foreach ($required_extensions as $ext) {
    $status = extension_loaded($ext) ? "✅ Available" : "❌ Not Available";
    echo "<p>$ext: $status</p>";
}

// Step 2: Test MySQL connection
echo "<h2>Step 2: MySQL Connection Test</h2>";
try {
    $host = 'localhost';
    $username = 'root';
    $password = '';
    
    // Try to connect to MySQL
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p>✅ MySQL connection successful!</p>";
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS absen CHARACTER SET utf8 COLLATE utf8_general_ci");
    echo "<p>✅ Database 'absen' created or exists</p>";
    
    // Connect to the absen database
    $pdo = new PDO("mysql:host=$host;dbname=absen;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create users table
    $pdo->exec("DROP TABLE IF EXISTS kegiatan");
    $pdo->exec("DROP TABLE IF EXISTS users");
    
    $pdo->exec("CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'user') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "<p>✅ Users table created</p>";
    
    // Create kegiatan table
    $pdo->exec("CREATE TABLE kegiatan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        tanggal DATE NOT NULL,
        lokasi TEXT NOT NULL,
        kegiatan TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    echo "<p>✅ Kegiatan table created</p>";
    
    // Insert default users
    $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $stmt->execute(['admin', $hashedPassword, 'admin']);
    echo "<p>✅ Admin user created (admin/admin123)</p>";
    
    $hashedPassword = password_hash('user123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $stmt->execute(['user', $hashedPassword, 'user']);
    echo "<p>✅ User created (user/user123)</p>";
    
    // Test login functionality
    echo "<h2>Step 3: Login Test</h2>";
    
    // Test admin login
    $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->execute(['admin']);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin && password_verify('admin123', $admin['password'])) {
        echo "<p>✅ Admin login test successful</p>";
    } else {
        echo "<p>❌ Admin login test failed</p>";
    }
    
    // Test user login
    $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->execute(['user']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify('user123', $user['password'])) {
        echo "<p>✅ User login test successful</p>";
    } else {
        echo "<p>❌ User login test failed</p>";
    }
    
    echo "<h2>Step 4: Database Verification</h2>";
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $userCount = $stmt->fetchColumn();
    echo "<p>Total users in database: $userCount</p>";
    
    $stmt = $pdo->query("SELECT username, role FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($users as $user) {
        echo "<p>- {$user['username']} ({$user['role']})</p>";
    }
    
    echo "<h2>✅ Setup Complete!</h2>";
    echo "<p>You can now login with:</p>";
    echo "<ul>";
    echo "<li><strong>Admin:</strong> admin / admin123</li>";
    echo "<li><strong>User:</strong> user / user123</li>";
    echo "</ul>";
    echo "<p><a href='login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
    
} catch (PDOException $e) {
    echo "<p>❌ Database error: " . $e->getMessage() . "</p>";
    echo "<h3>Troubleshooting:</h3>";
    echo "<ol>";
    echo "<li>Make sure XAMPP is running</li>";
    echo "<li>Start MySQL service in XAMPP Control Panel</li>";
    echo "<li>Check if port 3306 is available</li>";
    echo "<li>Try restarting XAMPP</li>";
    echo "</ol>";
}
?> 