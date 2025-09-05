<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

function csrf_token(): string {
	if (empty($_SESSION['csrf_token'])) {
		$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
	}
	return $_SESSION['csrf_token'];
}

function csrf_field(): string {
	$token = csrf_token();
	return '<input type="hidden" name="_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_verify(): bool {
	$sent = $_POST['_token'] ?? '';
	$isValid = hash_equals($_SESSION['csrf_token'] ?? '', $sent);
	return $isValid;
}


