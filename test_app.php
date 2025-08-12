<?php
require_once 'config.php';
require_once 'db.php';

echo "<h1>Absen Mandiri - Application Test</h1>";

try {
    // Test database connection
    $pdo = getDb();
    echo "<p>✅ Database connection successful</p>";
    
    // Test user stats function
    $userStats = getKegiatanStats(2); // Test with user ID 2
    echo "<p>✅ User stats function working</p>";
    echo "<p>Stats: " . json_encode($userStats) . "</p>";
    
    // Test if all required keys exist
    $requiredKeys = ['total', 'this_month', 'today', 'latest_activity'];
    $missingKeys = [];
    
    foreach ($requiredKeys as $key) {
        if (!isset($userStats[$key])) {
            $missingKeys[] = $key;
        }
    }
    
    if (empty($missingKeys)) {
        echo "<p>✅ All required stats keys present</p>";
    } else {
        echo "<p>❌ Missing keys: " . implode(', ', $missingKeys) . "</p>";
    }
    
    // Test login functionality
    $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->execute(['user']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify('user123', $user['password'])) {
        echo "<p>✅ User login test successful</p>";
    } else {
        echo "<p>❌ User login test failed</p>";
    }
    
    echo "<h2>✅ Application Ready!</h2>";
    echo "<p><a href='login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?> 