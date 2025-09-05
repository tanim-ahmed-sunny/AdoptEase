<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/helpers.php';

echo "<h1>Database Test</h1>";

try {
    $conn = db_connect();
    echo "<p>✅ Database connected successfully</p>";
    
    // Check if children table exists
    $result = $conn->query("SHOW TABLES LIKE 'children'");
    if ($result->num_rows > 0) {
        echo "<p>✅ Children table exists</p>";
        
        // Count children
        $count = $conn->query("SELECT COUNT(*) as total FROM children");
        $total = $count->fetch_assoc()['total'];
        echo "<p>📊 Total children in database: $total</p>";
        
        // Show first few children
        if ($total > 0) {
            $children = $conn->query("SELECT id, name, age, gender, location, status FROM children LIMIT 5");
            echo "<h3>Sample Children:</h3>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>Name</th><th>Age</th><th>Gender</th><th>Location</th><th>Status</th></tr>";
            
            while ($child = $children->fetch_assoc()) {
                echo "<tr>";
                echo "<td>{$child['id']}</td>";
                echo "<td>{$child['name']}</td>";
                echo "<td>{$child['age']}</td>";
                echo "<td>{$child['gender']}</td>";
                echo "<td>{$child['location']}</td>";
                echo "<td>{$child['status']}</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // Test URL generation
            $firstChild = $conn->query("SELECT id FROM children LIMIT 1")->fetch_assoc();
            if ($firstChild) {
                $testUrl = base_url('child.php?id=' . $firstChild['id']);
                echo "<p>🔗 Test URL: <a href='$testUrl' target='_blank'>$testUrl</a></p>";
            }
        } else {
            echo "<p>⚠️ No children found in database</p>";
        }
    } else {
        echo "<p>❌ Children table does not exist</p>";
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><strong>Config Info:</strong></p>";
echo "<p>DB Host: " . DB_HOST . "</p>";
echo "<p>DB Name: " . DB_NAME . "</p>";
echo "<p>Base URL: " . APP_BASE_URL . "</p>";
?>
