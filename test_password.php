<?php
require_once 'config.php';
require_once 'db.php';

echo "<h1>Password Consistency Test</h1>";

try {
    $pdo = getDb();
    
    // Test credentials
    $testCredentials = [
        ['admin', 'admin123'],
        ['user', 'user123']
    ];
    
    echo "<h2>Testing Login Credentials</h2>";
    
    foreach ($testCredentials as $cred) {
        $username = $cred[0];
        $password = $cred[1];
        
        // Test using verifyPassword function
        $result1 = verifyPassword($username, $password);
        
        // Test using direct database query
        $stmt = $pdo->prepare("SELECT password FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $storedHash = $stmt->fetchColumn();
        $result2 = password_verify($password, $storedHash);
        
        if ($result1 && $result2) {
            echo "<p>✅ $username: Password verification successful</p>";
        } else {
            echo "<p>❌ $username: Password verification failed</p>";
        }
    }
    
    // Show current users and their creation time
    echo "<h2>Current Users</h2>";
    $stmt = $pdo->query("SELECT username, role, created_at FROM users ORDER BY id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $user) {
        echo "<p>- {$user['username']} ({$user['role']}) - Created: {$user['created_at']}</p>";
    }
    
    // Test multiple login attempts to ensure consistency
    echo "<h2>Consistency Test</h2>";
    $adminTests = 0;
    $userTests = 0;
    
    for ($i = 0; $i < 5; $i++) {
        if (verifyPassword('admin', 'admin123')) {
            $adminTests++;
        }
        if (verifyPassword('user', 'user123')) {
            $userTests++;
        }
    }
    
    if ($adminTests == 5) {
        echo "<p>✅ Admin password consistent across 5 tests</p>";
    } else {
        echo "<p>❌ Admin password inconsistent</p>";
    }
    
    if ($userTests == 5) {
        echo "<p>✅ User password consistent across 5 tests</p>";
    } else {
        echo "<p>❌ User password inconsistent</p>";
    }
    
    echo "<h2>✅ Password Test Complete!</h2>";
    echo "<p><strong>Stable Login Credentials:</strong></p>";
    echo "<ul>";
    echo "<li>Admin: admin / admin123</li>";
    echo "<li>User: user / user123</li>";
    echo "</ul>";
    echo "<p><a href='login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?> 