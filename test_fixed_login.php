<?php
require_once 'config.php';
require_once 'db.php';

echo "<h1>Fixed Login Test</h1>";

try {
    $pdo = getDb();
    
    // Test credentials
    $testCredentials = [
        ['admin', 'admin123'],
        ['user', 'user123']
    ];
    
    echo "<h2>Testing Login System</h2>";
    
    foreach ($testCredentials as $cred) {
        $username = $cred[0];
        $password = $cred[1];
        
        echo "<h3>Testing: $username / $password</h3>";
        
        // Test 1: verifyPassword function
        $result1 = verifyPassword($username, $password);
        echo "<p>verifyPassword result: " . ($result1 ? "✅ TRUE" : "❌ FALSE") . "</p>";
        
        // Test 2: Direct database verification
        $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $result2 = password_verify($password, $user['password']);
            echo "<p>Direct password_verify result: " . ($result2 ? "✅ TRUE" : "❌ FALSE") . "</p>";
            echo "<p>User ID: {$user['id']}, Role: {$user['role']}</p>";
        } else {
            echo "<p>❌ User not found in database</p>";
        }
        
        // Test 3: Simulate complete login process
        if ($result1 && $user) {
            echo "<p>✅ Login simulation successful</p>";
            echo "<p>Would redirect to: " . ($user['role'] === 'admin' ? 'admin.php' : 'index.php') . "</p>";
        } else {
            echo "<p>❌ Login simulation failed</p>";
        }
        
        echo "<hr>";
    }
    
    // Test session handling
    echo "<h2>Session Test</h2>";
    session_start();
    echo "<p>Session ID: " . session_id() . "</p>";
    echo "<p>Session status: " . (session_status() === PHP_SESSION_ACTIVE ? "✅ Active" : "❌ Inactive") . "</p>";
    
    // Test database connection
    echo "<h2>Database Test</h2>";
    echo "<p>Database connection: ✅ Successful</p>";
    echo "<p>Total users: " . $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() . "</p>";
    
    echo "<h2>✅ Fixed Login Test Complete!</h2>";
    echo "<p><strong>Login Credentials:</strong></p>";
    echo "<ul>";
    echo "<li>Admin: admin / admin123</li>";
    echo "<li>User: user / user123</li>";
    echo "</ul>";
    echo "<p><a href='login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?> 