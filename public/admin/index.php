<?php
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

auth_require_admin();

$conn = db_connect();

// Basic stats
$totChildren = $conn->query('SELECT COUNT(*) AS c FROM children')->fetch_assoc()['c'] ?? 0;
$available = $conn->query("SELECT COUNT(*) AS c FROM children WHERE status='available'")->fetch_assoc()['c'] ?? 0;
$totUsers = $conn->query('SELECT COUNT(*) AS c FROM users')->fetch_assoc()['c'] ?? 0;
$pendingApps = $conn->query("SELECT COUNT(*) AS c FROM applications WHERE status IN ('submitted','under_review')")->fetch_assoc()['c'] ?? 0;

$conn->close();
?>

<div class="container py-4">
	<h1 class="h3 mb-4">Admin Dashboard</h1>
	<div class="row g-3">
		<div class="col-md-3">
			<div class="card shadow-sm h-100"><div class="card-body">
				<div class="text-muted">Children</div>
				<div class="display-6"><?php echo (int)$totChildren; ?></div>
			</div></div>
		</div>
		<div class="col-md-3">
			<div class="card shadow-sm h-100"><div class="card-body">
				<div class="text-muted">Available</div>
				<div class="display-6"><?php echo (int)$available; ?></div>
			</div></div>
		</div>
		<div class="col-md-3">
			<div class="card shadow-sm h-100"><div class="card-body">
				<div class="text-muted">Users</div>
				<div class="display-6"><?php echo (int)$totUsers; ?></div>
			</div></div>
		</div>
		<div class="col-md-3">
			<div class="card shadow-sm h-100"><div class="card-body">
				<div class="text-muted">Pending</div>
				<div class="display-6"><?php echo (int)$pendingApps; ?></div>
			</div></div>
		</div>
	</div>

	<div class="mt-4 d-flex gap-2">
		<a class="btn btn-primary" href="children.php">Manage Children</a>
		<a class="btn btn-outline-primary" href="applications.php">Review Applications</a>
	</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


