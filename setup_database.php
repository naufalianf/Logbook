<?php
// Simple database setup script
echo "Setting up database...\n";

try {
    // Check if SQLite extension is available
    if (!extension_loaded('pdo_sqlite')) {
        echo "SQLite extension not available. Please enable pdo_sqlite in your php.ini file.\n";
        echo "You can also use MySQL instead by updating the database connection.\n";
        exit(1);
    }
    
    // Create database connection
    $db = new PDO('sqlite:absen.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connected to SQLite database successfully.\n";
    
    // Create users table
    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL,
        role TEXT DEFAULT 'user',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    echo "Users table created.\n";
    
    // Create kegiatan table
    $db->exec("CREATE TABLE IF NOT EXISTS kegiatan (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        tanggal TEXT NOT NULL,
        lokasi TEXT NOT NULL,
        kegiatan TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    echo "Kegiatan table created.\n";
    
    // Insert default admin user
    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (username, password, role, created_at) VALUES (?, ?, ?, ?)");
        $stmt->execute(['admin', $hashedPassword, 'admin', date('Y-m-d H:i:s')]);
        echo "Default admin user created (admin/admin123).\n";
    }
    
    // Insert default user
    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = 'user'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $hashedPassword = password_hash('user123', PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (username, password, role, created_at) VALUES (?, ?, ?, ?)");
        $stmt->execute(['user', $hashedPassword, 'user', date('Y-m-d H:i:s')]);
        echo "Default user created (user/user123).\n";
    }
    
    echo "\nDatabase setup completed successfully!\n";
    echo "You can now access the application with:\n";
    echo "- Admin: admin / admin123\n";
    echo "- User: user / user123\n";
    
} catch (PDOException $e) {
    echo "Database setup error: " . $e->getMessage() . "\n";
    echo "\nTo fix this issue:\n";
    echo "1. Enable SQLite extension in php.ini\n";
    echo "2. Or use MySQL database instead\n";
}
?> 