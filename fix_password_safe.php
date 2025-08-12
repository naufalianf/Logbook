<?php
require_once 'config.php';
require_once 'db.php';

echo "<h1>Safe Password Fix Script</h1>";
echo "<p><strong>⚠️ Aman: Tidak menghapus user, hanya update password</strong></p>";

try {
    $pdo = getDb();
    
    // Step 1: Check current user status and activities
    echo "<h2>Step 1: Current User Status & Activities</h2>";
    $stmt = $pdo->query("SELECT id, username, role, LENGTH(password) as pass_length, created_at FROM users ORDER BY id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $user) {
        // Count activities for each user
        $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM kegiatan WHERE user_id = ?");
        $stmt2->execute([$user['id']]);
        $activityCount = $stmt2->fetchColumn();
        
        echo "<p>- {$user['username']} (ID: {$user['id']}, Role: {$user['role']}, Activities: {$activityCount}, Created: {$user['created_at']})</p>";
    }
    
    // Step 2: Update passwords without deleting users
    echo "<h2>Step 2: Update Passwords Safely</h2>";
    
    $passwords = [
        ['admin', 'admin123'],
        ['user', 'user123']
    ];
    
    foreach ($passwords as $cred) {
        $username = $cred[0];
        $password = $cred[1];
        
        // Get current user
        $stmt = $pdo->prepare("SELECT id, username, role, created_at FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Count activities before update
            $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM kegiatan WHERE user_id = ?");
            $stmt2->execute([$user['id']]);
            $activityCountBefore = $stmt2->fetchColumn();
            
            // Update password only
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt3 = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
            $stmt3->execute([$newHash, $username]);
            
            // Count activities after update
            $stmt2->execute([$user['id']]);
            $activityCountAfter = $stmt2->fetchColumn();
            
            echo "<p>✅ Updated password for '{$username}' (ID: {$user['id']})</p>";
            echo "<p>  - Activities before: {$activityCountBefore}</p>";
            echo "<p>  - Activities after: {$activityCountAfter}</p>";
            echo "<p>  - Created date preserved: {$user['created_at']}</p>";
            
            if ($activityCountBefore == $activityCountAfter) {
                echo "<p>  ✅ Activities preserved!</p>";
            } else {
                echo "<p>  ❌ Activities lost!</p>";
            }
        } else {
            echo "<p>❌ User '{$username}' not found</p>";
        }
    }
    
    // Step 3: Test passwords
    echo "<h2>Step 3: Test Updated Passwords</h2>";
    
    foreach ($passwords as $cred) {
        $username = $cred[0];
        $password = $cred[1];
        
        echo "<h3>Testing: $username / $password</h3>";
        
        // Test our verifyPassword function
        $result = verifyPassword($username, $password);
        echo "<p>Login result: " . ($result ? "✅ SUCCESS" : "❌ FAILED") . "</p>";
        
        if ($result) {
            $stmt = $pdo->prepare("SELECT id, role, created_at FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "<p>User ID: {$user['id']}, Created: {$user['created_at']}</p>";
            
            // Count activities
            $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM kegiatan WHERE user_id = ?");
            $stmt2->execute([$user['id']]);
            $activityCount = $stmt2->fetchColumn();
            echo "<p>Total activities: {$activityCount}</p>";
        }
    }
    
    // Step 4: Show final status
    echo "<h2>Step 4: Final Status</h2>";
    $stmt = $pdo->query("SELECT u.id, u.username, u.role, u.created_at, COUNT(k.id) as activity_count 
                         FROM users u 
                         LEFT JOIN kegiatan k ON u.id = k.user_id 
                         GROUP BY u.id 
                         ORDER BY u.id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $user) {
        echo "<p>- {$user['username']} (ID: {$user['id']}, Role: {$user['role']}, Activities: {$user['activity_count']}, Created: {$user['created_at']})</p>";
    }
    
    echo "<h2>✅ Safe Password Fix Complete!</h2>";
    echo "<p><strong>✅ Keuntungan metode ini:</strong></p>";
    echo "<ul>";
    echo "<li>✅ User ID tidak berubah</li>";
    echo "<li>✅ Kegiatan tetap terhubung</li>";
    echo "<li>✅ Tanggal created_at tidak berubah</li>";
    echo "<li>✅ Password tetap konsisten</li>";
    echo "</ul>";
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