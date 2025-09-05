<?php
require_once __DIR__ . '/../config/db.php';

echo "<h2>AdoptEase Login Test</h2>";

$conn = db_connect();

// Test agency user
$email = 'agency@adoptease.local';
$password = 'Agency@12345';

echo "<h3>Testing Agency Login:</h3>";
echo "<p><strong>Email:</strong> $email</p>";
echo "<p><strong>Password:</strong> $password</p>";

// Check if user exists
$stmt = db_query($conn, 'SELECT id, name, email, password_hash, role FROM users WHERE email = ?', 's', [$email]);
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$stmt->close();

if ($user) {
    echo "<p>✅ User found in database</p>";
    echo "<p><strong>Name:</strong> " . $user['name'] . "</p>";
    echo "<p><strong>Role:</strong> " . $user['role'] . "</p>";
    echo "<p><strong>Password Hash:</strong> " . $user['password_hash'] . "</p>";
    
    // Test password verification
    if (password_verify($password, $user['password_hash'])) {
        echo "<p>✅ Password verification successful!</p>";
        echo "<p>🎉 You can now login with these credentials:</p>";
        echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "<strong>Email:</strong> $email<br>";
        echo "<strong>Password:</strong> $password";
        echo "</div>";
    } else {
        echo "<p>❌ Password verification failed!</p>";
        echo "<p>Current hash: " . $user['password_hash'] . "</p>";
        
        // Generate new hash
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        echo "<p>New hash: " . $newHash . "</p>";
        
        // Update the password
        $stmt = db_query($conn, 'UPDATE users SET password_hash = ? WHERE email = ?', 'ss', [$newHash, $email]);
        if ($stmt->affected_rows > 0) {
            echo "<p>✅ Password updated successfully!</p>";
            echo "<p>🎉 You can now login with these credentials:</p>";
            echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
            echo "<strong>Email:</strong> $email<br>";
            echo "<strong>Password:</strong> $password";
            echo "</div>";
        } else {
            echo "<p>❌ Failed to update password</p>";
        }
        $stmt->close();
    }
} else {
    echo "<p>❌ User not found in database</p>";
    echo "<p>Creating agency user...</p>";
    
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = db_query($conn, 'INSERT INTO users (name, email, password_hash, role, created_at) VALUES (?, ?, ?, ?, NOW())', 'ssss', ['Sunrise Orphanage', $email, $hash, 'agency']);
    
    if ($stmt->affected_rows > 0) {
        echo "<p>✅ Agency user created successfully!</p>";
        echo "<p>🎉 You can now login with these credentials:</p>";
        echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "<strong>Email:</strong> $email<br>";
        echo "<strong>Password:</strong> $password";
        echo "</div>";
    } else {
        echo "<p>❌ Failed to create agency user</p>";
    }
    $stmt->close();
}

// Test admin user too
echo "<hr>";
echo "<h3>Testing Admin Login:</h3>";
$adminEmail = 'admin@adoptease.local';
$adminPassword = 'Admin@12345';

echo "<p><strong>Email:</strong> $adminEmail</p>";
echo "<p><strong>Password:</strong> $adminPassword</p>";

$stmt = db_query($conn, 'SELECT id, name, email, password_hash, role FROM users WHERE email = ?', 's', [$adminEmail]);
$res = $stmt->get_result();
$admin = $res->fetch_assoc();
$stmt->close();

if ($admin) {
	echo "<p>✅ Admin user found</p>";
	if (password_verify($adminPassword, $admin['password_hash'])) {
		echo "<p>✅ Admin password verification successful!</p>";
	} else {
		echo "<p>❌ Admin password verification failed!</p>";
		echo "<p>Current hash: " . $admin['password_hash'] . "</p>";
		
		// Generate new hash and update
		$newHash = password_hash($adminPassword, PASSWORD_DEFAULT);
		echo "<p>New hash: " . $newHash . "</p>";
		
		$stmt = db_query($conn, 'UPDATE users SET password_hash = ? WHERE email = ?', 'ss', [$newHash, $adminEmail]);
		if ($stmt->affected_rows > 0) {
			echo "<p>✅ Admin password updated successfully!</p>";
			echo "<p>🎉 You can now login with these credentials:</p>";
			echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
			echo "<strong>Email:</strong> $adminEmail<br>";
			echo "<strong>Password:</strong> $adminPassword";
			echo "</div>";
		} else {
			echo "<p>❌ Failed to update admin password</p>";
		}
		$stmt->close();
	}
} else {
	echo "<p>❌ Admin user not found</p>";
	echo "<p>Creating admin user...</p>";
	
	$hash = password_hash($adminPassword, PASSWORD_DEFAULT);
	$stmt = db_query($conn, 'INSERT INTO users (name, email, password_hash, role, created_at) VALUES (?, ?, ?, ?, NOW())', 'ssss', ['Administrator', $adminEmail, $hash, 'admin']);
	
	if ($stmt->affected_rows > 0) {
		echo "<p>✅ Admin user created successfully!</p>";
		echo "<p>🎉 You can now login with these credentials:</p>";
		echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
		echo "<strong>Email:</strong> $adminEmail<br>";
		echo "<strong>Password:</strong> $adminPassword";
		echo "</div>";
	} else {
		echo "<p>❌ Failed to create admin user</p>";
	}
	$stmt->close();
}

$conn->close();

echo "<hr>";
echo "<p><a href='login.php'>Go to Login Page</a></p>";
?>
