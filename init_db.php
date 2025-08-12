<?php
require_once 'config.php';

// Initialize SQLite database with proper structure
function initDatabase() {
    try {
        $db = new PDO('sqlite:absen.db');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Create users table
        $db->exec("CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            role TEXT DEFAULT 'user',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Create kegiatan table with proper structure
        $db->exec("CREATE TABLE IF NOT EXISTS kegiatan (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            tanggal TEXT NOT NULL,
            lokasi TEXT NOT NULL,
            kegiatan TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )");
        
        // Insert default admin user if not exists
        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
        $stmt->execute();
        if ($stmt->fetchColumn() == 0) {
            $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username, password, role, created_at) VALUES (?, ?, ?, ?)");
            $stmt->execute(['admin', $hashedPassword, 'admin', date('Y-m-d H:i:s')]);
        }
        
        // Insert default user if not exists
        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = 'user'");
        $stmt->execute();
        if ($stmt->fetchColumn() == 0) {
            $hashedPassword = password_hash('user123', PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username, password, role, created_at) VALUES (?, ?, ?, ?)");
            $stmt->execute(['user', $hashedPassword, 'user', date('Y-m-d H:i:s')]);
        }
        
        echo "Database initialized successfully!\n";
        echo "Default users created:\n";
        echo "- Admin: admin / admin123\n";
        echo "- User: user / user123\n";
        
    } catch (PDOException $e) {
        echo "Database initialization error: " . $e->getMessage() . "\n";
    }
}

// Run initialization
initDatabase();
?> 