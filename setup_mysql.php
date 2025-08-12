<?php
// MySQL Database Setup Script
echo "Setting up MySQL database...\n";

try {
    // Connect to MySQL without specifying database
    $host = 'localhost';
    $username = 'root';
    $password = '';
    
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connected to MySQL successfully.\n";
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS absen CHARACTER SET utf8 COLLATE utf8_general_ci");
    echo "Database 'absen' created or already exists.\n";
    
    // Connect to the absen database
    $pdo = new PDO("mysql:host=$host;dbname=absen;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'user') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "Users table created.\n";
    
    // Create kegiatan table
    $pdo->exec("CREATE TABLE IF NOT EXISTS kegiatan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        tanggal DATE NOT NULL,
        lokasi TEXT NOT NULL,
        kegiatan TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    echo "Kegiatan table created.\n";
    
    // Insert default admin user
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $stmt->execute(['admin', $hashedPassword, 'admin']);
        echo "Default admin user created (admin/admin123).\n";
    }
    
    // Insert default user
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = 'user'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $hashedPassword = password_hash('user123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $stmt->execute(['user', $hashedPassword, 'user']);
        echo "Default user created (user/user123).\n";
    }
    
    echo "\nDatabase setup completed successfully!\n";
    echo "You can now access the application with:\n";
    echo "- Admin: admin / admin123\n";
    echo "- User: user / user123\n";
    
} catch (PDOException $e) {
    echo "Database setup error: " . $e->getMessage() . "\n";
    echo "\nMake sure MySQL is running in XAMPP.\n";
}
?> 