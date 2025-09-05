<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/helpers.php';

echo "<h2>AdoptEase Upload Test</h2>";

// Check upload directories
$uploadDirs = [
    'photos' => __DIR__ . '/uploads/photos',
    'documents' => __DIR__ . '/uploads/documents', 
    'certificates' => __DIR__ . '/uploads/certificates'
];

echo "<h3>Upload Directory Status:</h3>";
foreach ($uploadDirs as $name => $path) {
    echo "<h4>$name Directory:</h4>";
    echo "<p><strong>Path:</strong> $path</p>";
    
    if (is_dir($path)) {
        echo "<p>✅ Directory exists</p>";
        echo "<p><strong>Permissions:</strong> " . substr(sprintf('%o', fileperms($path)), -4) . "</p>";
        echo "<p><strong>Writable:</strong> " . (is_writable($path) ? '✅ Yes' : '❌ No') . "</p>";
    } else {
        echo "<p>❌ Directory does not exist</p>";
        echo "<p>Creating directory...</p>";
        if (mkdir($path, 0777, true)) {
            echo "<p>✅ Directory created successfully</p>";
        } else {
            echo "<p>❌ Failed to create directory</p>";
        }
    }
}

// Check PHP upload settings
echo "<h3>PHP Upload Settings:</h3>";
echo "<p><strong>upload_max_filesize:</strong> " . ini_get('upload_max_filesize') . "</p>";
echo "<p><strong>post_max_size:</strong> " . ini_get('post_max_size') . "</p>";
echo "<p><strong>max_file_uploads:</strong> " . ini_get('max_file_uploads') . "</p>";
echo "<p><strong>file_uploads:</strong> " . (ini_get('file_uploads') ? '✅ Enabled' : '❌ Disabled') . "</p>";

// Test file creation
echo "<h3>File Creation Test:</h3>";
$testFile = __DIR__ . '/uploads/certificates/test.txt';
if (file_put_contents($testFile, 'test')) {
    echo "<p>✅ Can create files in certificates directory</p>";
    unlink($testFile);
} else {
    echo "<p>❌ Cannot create files in certificates directory</p>";
}

echo "<hr>";
echo "<p><a href='register_agency.php'>Go to Agency Registration</a></p>";
?>
