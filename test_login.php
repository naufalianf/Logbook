<?php
require_once 'config.php';
require_once 'db.php';

echo "<h1>Login Test</h1>";

try {
    $pdo = getDb();
    
    // Test admin login
    echo "<h2>Testing Admin Login</h2>";
    $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->execute(['admin']);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "<p>✅ Admin user found in database</p>";
        if (password_verify('admin123', $admin['password'])) {
            echo "<p>✅ Admin password verification successful</p>";
        } else {
            echo "<p>❌ Admin password verification failed</p>";
        }
    } else {
        echo "<p>❌ Admin user not found</p>";
    }
    
    // Test user login
    echo "<h2>Testing User Login</h2>";
    $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->execute(['user']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "<p>✅ User found in database</p>";
        if (password_verify('user123', $user['password'])) {
            echo "<p>✅ User password verification successful</p>";
        } else {
            echo "<p>❌ User password verification failed</p>";
        }
    } else {
        echo "<p>❌ User not found</p>";
    }
    
    echo "<h2>Database Status</h2>";
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $userCount = $stmt->fetchColumn();
    echo "<p>Total users: $userCount</p>";
    
    $stmt = $pdo->query("SELECT username, role FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($users as $user) {
        echo "<p>- {$user['username']} ({$user['role']})</p>";
    }
    
    echo "<h2>✅ Login System Ready!</h2>";
    echo "<p><a href='login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?> 