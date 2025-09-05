<?php
require_once __DIR__ . '/config.php';

function db_connect(): mysqli {
	$mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
	if ($mysqli->connect_errno) {
		die('Database connection failed: ' . $mysqli->connect_error);
	}
	$mysqli->set_charset('utf8mb4');
	return $mysqli;
}

function db_query(mysqli $conn, string $sql, string $types = '', array $params = []) {
	$stmt = $conn->prepare($sql);
	if (!$stmt) {
		die('Prepare failed: ' . $conn->error);
	}
	if ($types !== '' && !empty($params)) {
		$stmt->bind_param($types, ...$params);
	}
	if (!$stmt->execute()) {
		die('Execute failed: ' . $stmt->error);
	}
	return $stmt;
}


