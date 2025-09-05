<?php
require_once __DIR__ . '/../config/config.php';

function base_url(string $path = ''): string {
	return rtrim(APP_BASE_URL, '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): void {
	header('Location: ' . base_url($path));
	exit;
}

function sanitize(string $value): string {
	return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_post(): bool { return strtoupper($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }

function flash_set(string $key, string $message, string $type = 'info'): void {
	$_SESSION['flash'][$key] = ['message' => $message, 'type' => $type];
}

function flash_get(string $key): ?array {
	if (!empty($_SESSION['flash'][$key])) {
		$val = $_SESSION['flash'][$key];
		unset($_SESSION['flash'][$key]);
		return $val;
	}
	return null;
}

function handle_upload(array $file, array $allowedMime, string $targetDir, int $maxSizeBytes = 5_000_000): array {
	if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
		return [false, 'No file uploaded', null];
	}
	if ($file['error'] !== UPLOAD_ERR_OK) {
		return [false, 'Upload error', null];
	}
	if ($file['size'] > $maxSizeBytes) {
		return [false, 'File too large', null];
	}
	$finfo = finfo_open(FILEINFO_MIME_TYPE);
	$mime = finfo_file($finfo, $file['tmp_name']);
	finfo_close($finfo);
	if (!in_array($mime, $allowedMime, true)) {
		return [false, 'Invalid file type', null];
	}
	$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
	$basename = bin2hex(random_bytes(8)) . '.' . strtolower($ext);
	$target = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $basename;
	if (!is_dir($targetDir)) { mkdir($targetDir, 0775, true); }
	if (!move_uploaded_file($file['tmp_name'], $target)) {
		return [false, 'Failed to save file', null];
	}
	return [true, 'ok', $basename];
}


