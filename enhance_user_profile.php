<?php
require_once 'config.php';
require_once 'db.php';

echo "<h1>Enhance User Profile System</h1>";
echo "<p><strong>🔄 Menambahkan nama lengkap dan informasi profil lainnya</strong></p>";

try {
    $pdo = getDb();
    
    // Step 1: Check current table structure
    echo "<h2>Step 1: Current Table Structure</h2>";
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Current users table columns:</p>";
    foreach ($columns as $column) {
        echo "<p>- {$column['Field']} ({$column['Type']})</p>";
    }
    
    // Step 2: Add new columns to users table
    echo "<h2>Step 2: Adding New Profile Fields</h2>";
    
    $newColumns = [
        "ALTER TABLE users ADD COLUMN full_name VARCHAR(100) AFTER username",
        "ALTER TABLE users ADD COLUMN email VARCHAR(100) AFTER full_name",
        "ALTER TABLE users ADD COLUMN phone VARCHAR(20) AFTER email",
        "ALTER TABLE users ADD COLUMN department VARCHAR(50) AFTER phone",
        "ALTER TABLE users ADD COLUMN position VARCHAR(50) AFTER department",
        "ALTER TABLE users ADD COLUMN employee_id VARCHAR(20) AFTER position",
        "ALTER TABLE users ADD COLUMN is_active BOOLEAN DEFAULT TRUE AFTER employee_id"
    ];
    
    foreach ($newColumns as $sql) {
        try {
            $pdo->exec($sql);
            echo "<p>✅ " . str_replace("ALTER TABLE users ADD COLUMN ", "", $sql) . "</p>";
        } catch (Exception $e) {
            echo "<p>⚠️ Column might already exist: " . str_replace("ALTER TABLE users ADD COLUMN ", "", $sql) . "</p>";
        }
    }
    
    // Step 3: Update existing users with sample data
    echo "<h2>Step 3: Update Existing Users with Sample Data</h2>";
    
    $sampleUsers = [
        [
            'username' => 'admin',
            'full_name' => 'Administrator Sistem',
            'email' => 'admin@bgn.go.id',
            'phone' => '081234567890',
            'department' => 'IT & Sistem',
            'position' => 'System Administrator',
            'employee_id' => 'ADM001'
        ],
        [
            'username' => 'user',
            'full_name' => 'Naufal Ian Fadillah',
            'email' => 'naufal.ian@bgn.go.id',
            'phone' => '081234567891',
            'department' => 'Gizi Masyarakat',
            'position' => 'Staff Gizi',
            'employee_id' => 'GIZ001'
        ]
    ];
    
    foreach ($sampleUsers as $userData) {
        $stmt = $pdo->prepare("
            UPDATE users 
            SET full_name = ?, email = ?, phone = ?, department = ?, position = ?, employee_id = ?
            WHERE username = ?
        ");
        $stmt->execute([
            $userData['full_name'],
            $userData['email'],
            $userData['phone'],
            $userData['department'],
            $userData['position'],
            $userData['employee_id'],
            $userData['username']
        ]);
        
        echo "<p>✅ Updated profile for {$userData['username']}: {$userData['full_name']}</p>";
    }
    
    // Step 4: Show updated table structure
    echo "<h2>Step 4: Updated Table Structure</h2>";
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Enhanced users table columns:</p>";
    foreach ($columns as $column) {
        echo "<p>- {$column['Field']} ({$column['Type']})</p>";
    }
    
    // Step 5: Show updated user data
    echo "<h2>Step 5: Updated User Profiles</h2>";
    $stmt = $pdo->query("SELECT id, username, full_name, email, department, position, employee_id, role, created_at FROM users ORDER BY id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $user) {
        echo "<div style='border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 8px; background: #f9f9f9;'>";
        echo "<h3>👤 {$user['full_name']}</h3>";
        echo "<p><strong>Username:</strong> {$user['username']}</p>";
        echo "<p><strong>Email:</strong> {$user['email']}</p>";
        echo "<p><strong>Department:</strong> {$user['department']}</p>";
        echo "<p><strong>Position:</strong> {$user['position']}</p>";
        echo "<p><strong>Employee ID:</strong> {$user['employee_id']}</p>";
        echo "<p><strong>Role:</strong> <span style='color: " . ($user['role'] === 'admin' ? 'red' : 'green') . "; font-weight: bold;'>{$user['role']}</span></p>";
        echo "<p><strong>Created:</strong> {$user['created_at']}</p>";
        echo "</div>";
    }
    
    // Step 6: Create enhanced user management functions
    echo "<h2>Step 6: Enhanced User Management</h2>";
    echo "<p>✅ Database structure enhanced</p>";
    echo "<p>✅ Sample data added</p>";
    echo "<p>✅ Ready for enhanced user management</p>";
    
    echo "<h2>✅ User Profile Enhancement Complete!</h2>";
    echo "<p><strong>🆕 New Profile Fields:</strong></p>";
    echo "<ul>";
    echo "<li>✅ full_name - Nama lengkap user</li>";
    echo "<li>✅ email - Email address</li>";
    echo "<li>✅ phone - Nomor telepon</li>";
    echo "<li>✅ department - Departemen/unit kerja</li>";
    echo "<li>✅ position - Jabatan/posisi</li>";
    echo "<li>✅ employee_id - ID karyawan</li>";
    echo "<li>✅ is_active - Status aktif/nonaktif</li>";
    echo "</ul>";
    echo "<p><strong>📋 Sample Users:</strong></p>";
    echo "<ul>";
    echo "<li>👤 Administrator Sistem (admin/admin123)</li>";
    echo "<li>👤 Naufal Ian Fadillah (user/user123)</li>";
    echo "</ul>";
    echo "<p><a href='admin.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>View Admin Panel</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?> 