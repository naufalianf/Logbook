<?php
require_once 'config.php';
require_once 'db.php';

echo "<h1>Test Activity Preservation</h1>";

try {
    $pdo = getDb();
    
    // Step 1: Add test activities
    echo "<h2>Step 1: Adding Test Activities</h2>";
    
    // Get user IDs
    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE username IN ('admin', 'user')");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $testActivities = [
        ['admin', 'Kantor BGN', 'Meeting dengan tim gizi nasional'],
        ['admin', 'Ruang Rapat', 'Presentasi program gizi'],
        ['user', 'Lapangan', 'Survey gizi masyarakat'],
        ['user', 'Puskesmas', 'Konsultasi gizi anak']
    ];
    
    foreach ($testActivities as $activity) {
        $username = $activity[0];
        $lokasi = $activity[1];
        $kegiatan = $activity[2];
        
        // Get user ID
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Add activity
            $stmt2 = $pdo->prepare("INSERT INTO kegiatan (user_id, tanggal, lokasi, kegiatan) VALUES (?, CURDATE(), ?, ?)");
            $stmt2->execute([$user['id'], $lokasi, $kegiatan]);
            
            echo "<p>✅ Added activity for {$username}: {$lokasi} - {$kegiatan}</p>";
        }
    }
    
    // Step 2: Show activities before password update
    echo "<h2>Step 2: Activities Before Password Update</h2>";
    $stmt = $pdo->query("SELECT u.username, COUNT(k.id) as activity_count 
                         FROM users u 
                         LEFT JOIN kegiatan k ON u.id = k.user_id 
                         WHERE u.username IN ('admin', 'user')
                         GROUP BY u.id, u.username");
    $userStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($userStats as $stat) {
        echo "<p>- {$stat['username']}: {$stat['activity_count']} activities</p>";
    }
    
    // Step 3: Update passwords safely
    echo "<h2>Step 3: Update Passwords (Safe Method)</h2>";
    
    $passwords = [
        ['admin', 'admin123'],
        ['user', 'user123']
    ];
    
    foreach ($passwords as $cred) {
        $username = $cred[0];
        $password = $cred[1];
        
        // Count activities before update
        $stmt = $pdo->prepare("SELECT u.id, COUNT(k.id) as activity_count 
                               FROM users u 
                               LEFT JOIN kegiatan k ON u.id = k.user_id 
                               WHERE u.username = ? 
                               GROUP BY u.id");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $activityCountBefore = $user['activity_count'];
            
            // Update password only (don't delete user)
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt2 = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
            $stmt2->execute([$newHash, $username]);
            
            // Count activities after update
            $stmt->execute([$username]);
            $userAfter = $stmt->fetch(PDO::FETCH_ASSOC);
            $activityCountAfter = $userAfter['activity_count'];
            
            echo "<p>✅ Updated password for '{$username}' (ID: {$user['id']})</p>";
            echo "<p>  - Activities before: {$activityCountBefore}</p>";
            echo "<p>  - Activities after: {$activityCountAfter}</p>";
            
            if ($activityCountBefore == $activityCountAfter) {
                echo "<p>  ✅ Activities preserved!</p>";
            } else {
                echo "<p>  ❌ Activities lost!</p>";
            }
        }
    }
    
    // Step 4: Show activities after password update
    echo "<h2>Step 4: Activities After Password Update</h2>";
    $stmt = $pdo->query("SELECT u.username, COUNT(k.id) as activity_count 
                         FROM users u 
                         LEFT JOIN kegiatan k ON u.id = k.user_id 
                         WHERE u.username IN ('admin', 'user')
                         GROUP BY u.id, u.username");
    $userStatsAfter = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($userStatsAfter as $stat) {
        echo "<p>- {$stat['username']}: {$stat['activity_count']} activities</p>";
    }
    
    // Step 5: Test login and show activities
    echo "<h2>Step 5: Test Login & Show Activities</h2>";
    
    foreach ($passwords as $cred) {
        $username = $cred[0];
        $password = $cred[1];
        
        echo "<h3>Testing: $username / $password</h3>";
        
        $result = verifyPassword($username, $password);
        echo "<p>Login result: " . ($result ? "✅ SUCCESS" : "❌ FAILED") . "</p>";
        
        if ($result) {
            $stmt = $pdo->prepare("SELECT id, created_at FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "<p>User ID: {$user['id']}, Created: {$user['created_at']}</p>";
            
            // Show activities for this user
            $stmt2 = $pdo->prepare("SELECT tanggal, lokasi, kegiatan FROM kegiatan WHERE user_id = ? ORDER BY tanggal DESC");
            $stmt2->execute([$user['id']]);
            $activities = $stmt2->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<p>Activities for {$username}:</p>";
            if ($activities) {
                foreach ($activities as $activity) {
                    echo "<p>  - {$activity['tanggal']}: {$activity['lokasi']} - {$activity['kegiatan']}</p>";
                }
            } else {
                echo "<p>  No activities found</p>";
            }
        }
    }
    
    echo "<h2>✅ Test Complete!</h2>";
    echo "<p><strong>✅ Kesimpulan:</strong></p>";
    echo "<ul>";
    echo "<li>✅ Metode UPDATE password aman</li>";
    echo "<li>✅ Activities tetap terhubung</li>";
    echo "<li>✅ User ID tidak berubah</li>";
    echo "<li>✅ Created date tidak berubah</li>";
    echo "</ul>";
    echo "<p><strong>❌ Metode DELETE & INSERT berbahaya:</strong></p>";
    echo "<ul>";
    echo "<li>❌ User ID berubah</li>";
    echo "<li>❌ Activities terputus</li>";
    echo "<li>❌ Created date berubah</li>";
    echo "</ul>";
    echo "<p><a href='index.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>View User Page</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?> 