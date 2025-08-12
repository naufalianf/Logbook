<?php
require_once 'config.php';
require_once 'db.php';

echo "<h1>Fix User Password Script</h1>";

try {
    $pdo = getDb();
    
    // Step 1: Check current user status
    echo "<h2>Step 1: Current User Status</h2>";
    $stmt = $pdo->query("SELECT id, username, role, LENGTH(password) as pass_length FROM users ORDER BY id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $user) {
        echo "<p>- {$user['username']} (ID: {$user['id']}, Role: {$user['role']}, Password Length: {$user['pass_length']})</p>";
    }
    
    // Step 2: Delete existing user
    echo "<h2>Step 2: Delete Existing User</h2>";
    $stmt = $pdo->prepare("DELETE FROM users WHERE username = 'user'");
    $stmt->execute();
    echo "<p>✅ User 'user' deleted</p>";
    
    // Step 3: Create fresh user with new password
    echo "<h2>Step 3: Create Fresh User</h2>";
    $userPassword = 'user123';
    $userHash = password_hash($userPassword, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $stmt->execute(['user', $userHash, 'user']);
    echo "<p>✅ User 'user' created with password: $userPassword</p>";
    
    // Step 4: Test the new password
    echo "<h2>Step 4: Test New Password</h2>";
    
    // Test direct verification
    $stmt = $pdo->prepare("SELECT password FROM users WHERE username = 'user'");
    $stmt->execute();
    $storedHash = $stmt->fetchColumn();
    
    $result1 = password_verify($userPassword, $storedHash);
    echo "<p>Direct password_verify result: " . ($result1 ? "✅ TRUE" : "❌ FALSE") . "</p>";
    
    // Test our verifyPassword function
    $result2 = verifyPassword('user', $userPassword);
    echo "<p>verifyPassword function result: " . ($result2 ? "✅ TRUE" : "❌ FALSE") . "</p>";
    
    // Step 5: Show final user list
    echo "<h2>Step 5: Final User List</h2>";
    $stmt = $pdo->query("SELECT id, username, role, created_at FROM users ORDER BY id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $user) {
        echo "<p>- {$user['username']} (ID: {$user['id']}, Role: {$user['role']}, Created: {$user['created_at']})</p>";
    }
    
    // Step 6: Test both credentials
    echo "<h2>Step 6: Test Both Credentials</h2>";
    
    $testCredentials = [
        ['admin', 'admin123'],
        ['user', 'user123']
    ];
    
    foreach ($testCredentials as $cred) {
        $username = $cred[0];
        $password = $cred[1];
        
        echo "<h3>Testing: $username / $password</h3>";
        
        $result = verifyPassword($username, $password);
        echo "<p>Login result: " . ($result ? "✅ SUCCESS" : "❌ FAILED") . "</p>";
        
        if ($result) {
            $stmt = $pdo->prepare("SELECT id, role FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "<p>Would redirect to: " . ($user['role'] === 'admin' ? 'admin.php' : 'index.php') . "</p>";
        }
    }
    
    echo "<h2>✅ User Password Fix Complete!</h2>";
    echo "<p><strong>Login Credentials:</strong></p>";
    echo "<ul>";
    echo "<li>Admin: admin / admin123</li>";
    echo "<li>User: user / user123</li>";
    echo "</ul>";
    echo "<p><a href='login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Test Login</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?> 