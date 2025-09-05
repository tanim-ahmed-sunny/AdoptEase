<?php
require_once __DIR__ . '/../config/db.php';

const ROLE_ADMIN = 'admin';
const ROLE_PARENT = 'parent';
const ROLE_AGENCY = 'agency';

function auth_register(string $name, string $email, string $password): array {
	$conn = db_connect();
	// Check existing
	$stmt = db_query($conn, 'SELECT id FROM users WHERE email = ?', 's', [$email]);
	$stmt->store_result();
	if ($stmt->num_rows > 0) { return [false, 'Email already registered']; }
	$stmt->close();

	$hash = password_hash($password, PASSWORD_DEFAULT);
	$role = ROLE_PARENT;
	$stmt = db_query($conn, 'INSERT INTO users (name, email, password_hash, role, created_at) VALUES (?, ?, ?, ?, NOW())', 'ssss', [$name, $email, $hash, $role]);
	$ok = $stmt->affected_rows > 0;
	$stmt->close();
	$conn->close();
	return [$ok, $ok ? 'Registered successfully' : 'Registration failed'];
}

function auth_login(string $email, string $password): array {
	$conn = db_connect();
	$stmt = db_query($conn, 'SELECT id, name, email, password_hash, role, agency_status FROM users WHERE email = ? LIMIT 1', 's', [$email]);
	$res = $stmt->get_result();
	$user = $res->fetch_assoc();
	$stmt->close();
	$conn->close();
	if (!$user || !password_verify($password, $user['password_hash'])) {
		return [false, 'Invalid credentials'];
	}
	
	// Check if agency is approved
	if ($user['role'] === ROLE_AGENCY && $user['agency_status'] !== 'approved') {
		if ($user['agency_status'] === 'pending') {
			return [false, 'Your agency registration is pending approval. Please wait for admin review.'];
		} elseif ($user['agency_status'] === 'rejected') {
			return [false, 'Your agency registration has been rejected. Please contact admin for more information.'];
		}
	}
	
	$_SESSION['user'] = [
		'id' => (int)$user['id'],
		'name' => $user['name'],
		'email' => $user['email'],
		'role' => $user['role'],
	];
	return [true, 'Logged in'];
}

function auth_logout(): void { unset($_SESSION['user']); }

function auth_user(): ?array { return $_SESSION['user'] ?? null; }

function auth_require(): void {
	if (!auth_user()) { header('Location: ' . base_url('login.php')); exit; }
}

function auth_require_admin(): void {
	$user = auth_user();
	if (!$user || $user['role'] !== ROLE_ADMIN) { header('Location: ' . base_url('login.php')); exit; }
}

function auth_require_admin_or_agency(): void {
	$user = auth_user();
	if (!$user || !in_array($user['role'], [ROLE_ADMIN, ROLE_AGENCY], true)) {
		header('Location: ' . base_url('login.php'));
		exit;
	}
}


