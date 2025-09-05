<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/helpers.php';

echo "<h1>Child Debug Test</h1>";

// Test with ID 5
$id = 5;
echo "<p>Testing with ID: $id</p>";

try {
    $conn = db_connect();
    echo "<p>✅ Database connected</p>";
    
    // Check if child exists
    $stmt = db_query($conn, 'SELECT * FROM children WHERE id = ? LIMIT 1', 'i', [$id]);
    $res = $stmt->get_result();
    $child = $res->fetch_assoc();
    $stmt->close();
    
    if ($child) {
        echo "<p>✅ Child found:</p>";
        echo "<ul>";
        echo "<li>ID: {$child['id']}</li>";
        echo "<li>Name: {$child['name']}</li>";
        echo "<li>Age: {$child['age']}</li>";
        echo "<li>Gender: {$child['gender']}</li>";
        echo "<li>Location: {$child['location']}</li>";
        echo "<li>Status: {$child['status']}</li>";
        echo "<li>Agency ID: " . ($child['agency_id'] ?? 'NULL') . "</li>";
        echo "</ul>";
        
        // Test URL generation
        $testUrl = base_url('child.php?id=' . $child['id']);
        echo "<p>🔗 Test URL: <a href='$testUrl' target='_blank'>$testUrl</a></p>";
        
        // Test the actual child.php page
        echo "<p>📄 <a href='child.php?id=$id' target='_blank'>Open child.php?id=$id</a></p>";
        
    } else {
        echo "<p>❌ Child with ID $id not found</p>";
        
        // Show all children
        $allChildren = $conn->query("SELECT id, name FROM children ORDER BY id");
        echo "<p>Available children:</p>";
        echo "<ul>";
        while ($c = $allChildren->fetch_assoc()) {
            echo "<li>ID: {$c['id']} - Name: {$c['name']}</li>";
        }
        echo "</ul>";
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><strong>Config Info:</strong></p>";
echo "<p>Base URL: " . APP_BASE_URL . "</p>";
echo "<p>Current URL: " . $_SERVER['REQUEST_URI'] . "</p>";
?>
