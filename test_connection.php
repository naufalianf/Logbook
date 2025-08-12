<?php
// Test connection and provide setup instructions
echo "<h1>Absen Mandiri - Connection Test</h1>";

// Check PHP version
echo "<h2>PHP Configuration</h2>";
echo "<p>PHP Version: " . phpversion() . "</p>";

// Check available extensions
echo "<h2>Available Extensions</h2>";
$required_extensions = ['pdo', 'pdo_mysql', 'session', 'json'];
foreach ($required_extensions as $ext) {
    $status = extension_loaded($ext) ? "✅ Available" : "❌ Not Available";
    echo "<p>$ext: $status</p>";
}

// Test database connection
echo "<h2>Database Connection Test</h2>";
try {
    $host = 'localhost';
    $username = 'root';
    $password = '';
    
    // Try to connect to MySQL
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p>✅ MySQL connection successful!</p>";
    
    // Check if absen database exists
    $stmt = $pdo->query("SHOW DATABASES LIKE 'absen'");
    if ($stmt->rowCount() > 0) {
        echo "<p>✅ Database 'absen' exists</p>";
    } else {
        echo "<p>❌ Database 'absen' does not exist</p>";
        echo "<p><strong>To create the database, run:</strong></p>";
        echo "<pre>php setup_mysql.php</pre>";
    }
    
} catch (PDOException $e) {
    echo "<p>❌ MySQL connection failed: " . $e->getMessage() . "</p>";
    echo "<h3>Setup Instructions:</h3>";
    echo "<ol>";
    echo "<li>Start XAMPP Control Panel</li>";
    echo "<li>Start Apache and MySQL services</li>";
    echo "<li>Run: <code>php setup_mysql.php</code></li>";
    echo "<li>Access the application at: <a href='http://localhost/Absen%20Mandiri/'>http://localhost/Absen%20Mandiri/</a></li>";
    echo "</ol>";
}

// Test file permissions
echo "<h2>File Permissions</h2>";
$files_to_check = ['index.php', 'login.php', 'admin.php', 'db.php', 'config.php'];
foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "<p>✅ $file exists</p>";
    } else {
        echo "<p>❌ $file missing</p>";
    }
}

echo "<h2>Next Steps</h2>";
echo "<p>If all tests pass, you can:</p>";
echo "<ul>";
echo "<li>Access the login page: <a href='login.php'>login.php</a></li>";
echo "<li>Default credentials: admin/admin123 or user/user123</li>";
echo "<li>If database setup fails, manually create the 'absen' database in phpMyAdmin</li>";
echo "</ul>";
?> 