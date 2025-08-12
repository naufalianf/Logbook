<?php
require_once 'config.php';
require_once 'db.php';

echo "<h1>Login Debug Script</h1>";

try {
    $pdo = getDb();
    
    // Test 1: Check if users exist
    echo "<h2>Test 1: User Existence</h2>";
    $stmt = $pdo->query("SELECT id, username, role, LENGTH(password) as pass_length FROM users ORDER BY id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $user) {
        echo "<p>- {$user['username']} (ID: {$user['id']}, Role: {$user['role']}, Password Length: {$user['pass_length']})</p>";
    }
    
    // Test 2: Test password verification directly
    echo "<h2>Test 2: Direct Password Verification</h2>";
    
    $testCredentials = [
        ['admin', 'admin123'],
        ['user', 'user123']
    ];
    
    foreach ($testCredentials as $cred) {
        $username = $cred[0];
        $password = $cred[1];
        
        echo "<h3>Testing: $username / $password</h3>";
        
        // Get stored hash
        $stmt = $pdo->prepare("SELECT password FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $storedHash = $stmt->fetchColumn();
        
        if ($storedHash) {
            echo "<p>✅ User found</p>";
            echo "<p>Stored hash: " . substr($storedHash, 0, 20) . "...</p>";
            
            // Test password verification
            $result = password_verify($password, $storedHash);
            echo "<p>Password verification result: " . ($result ? "✅ TRUE" : "❌ FALSE") . "</p>";
            
            // Test our verifyPassword function
            $result2 = verifyPassword($username, $password);
            echo "<p>verifyPassword function result: " . ($result2 ? "✅ TRUE" : "❌ FALSE") . "</p>";
            
        } else {
            echo "<p>❌ User not found</p>";
        }
    }
    
    // Test 3: Simulate login process
    echo "<h2>Test 3: Simulate Login Process</h2>";
    
    foreach ($testCredentials as $cred) {
        $username = $cred[0];
        $password = $cred[1];
        
        echo "<h3>Simulating login for: $username</h3>";
        
        // Step 1: Get user details
        $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            echo "<p>✅ User found in database</p>";
            echo "<p>User ID: {$user['id']}</p>";
            echo "<p>User Role: {$user['role']}</p>";
            
            // Step 2: Verify password
            if (password_verify($password, $user['password'])) {
                echo "<p>✅ Password verification successful</p>";
                echo "<p>✅ Login would be successful</p>";
            } else {
                echo "<p>❌ Password verification failed</p>";
                echo "<p>❌ Login would fail</p>";
            }
        } else {
            echo "<p>❌ User not found</p>";
        }
    }
    
    // Test 4: Check session handling
    echo "<h2>Test 4: Session Test</h2>";
    session_start();
    echo "<p>Session ID: " . session_id() . "</p>";
    echo "<p>Session status: " . (session_status() === PHP_SESSION_ACTIVE ? "✅ Active" : "❌ Inactive") . "</p>";
    
    // Test 5: Database connection
    echo "<h2>Test 5: Database Connection</h2>";
    echo "<p>Database connection: ✅ Successful</p>";
    echo "<p>PDO driver: " . $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) . "</p>";
    
    echo "<h2>✅ Debug Complete!</h2>";
    echo "<p><a href='login_fixed.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Test Fixed Login</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?> 