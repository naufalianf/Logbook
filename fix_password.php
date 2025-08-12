<?php
require_once 'config.php';
require_once 'db.php';

echo "<h1>Password Fix Script</h1>";

try {
    $pdo = getDb();
    
    // Define consistent passwords
    $adminPassword = 'admin123';
    $userPassword = 'user123';
    
    // Clear existing users to start fresh
    $pdo->exec("DELETE FROM users WHERE username IN ('admin', 'user')");
    echo "<p>✅ Cleared existing users</p>";
    
    // Create admin user with consistent password
    $adminHash = password_hash($adminPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $stmt->execute(['admin', $adminHash, 'admin']);
    echo "<p>✅ Admin user created with password: $adminPassword</p>";
    
    // Create user with consistent password
    $userHash = password_hash($userPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $stmt->execute(['user', $userHash, 'user']);
    echo "<p>✅ User created with password: $userPassword</p>";
    
    // Test password verification
    echo "<h2>Password Verification Test</h2>";
    
    // Test admin
    $stmt = $pdo->prepare("SELECT password FROM users WHERE username = 'admin'");
    $stmt->execute();
    $adminStoredHash = $stmt->fetchColumn();
    
    if (password_verify($adminPassword, $adminStoredHash)) {
        echo "<p>✅ Admin password verification successful</p>";
    } else {
        echo "<p>❌ Admin password verification failed</p>";
    }
    
    // Test user
    $stmt = $pdo->prepare("SELECT password FROM users WHERE username = 'user'");
    $stmt->execute();
    $userStoredHash = $stmt->fetchColumn();
    
    if (password_verify($userPassword, $userStoredHash)) {
        echo "<p>✅ User password verification successful</p>";
    } else {
        echo "<p>❌ User password verification failed</p>";
    }
    
    // Show current users
    echo "<h2>Current Users</h2>";
    $stmt = $pdo->query("SELECT username, role, created_at FROM users ORDER BY id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $user) {
        echo "<p>- {$user['username']} ({$user['role']}) - Created: {$user['created_at']}</p>";
    }
    
    echo "<h2>✅ Password Fix Complete!</h2>";
    echo "<p><strong>Login Credentials:</strong></p>";
    echo "<ul>";
    echo "<li>Admin: admin / $adminPassword</li>";
    echo "<li>User: user / $userPassword</li>";
    echo "</ul>";
    echo "<p><a href='login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?> 