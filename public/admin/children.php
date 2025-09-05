<?php
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

auth_require_admin_or_agency();

$conn = db_connect();

// Handle delete
if (is_post() && isset($_POST['delete_id'])) {
	if (!csrf_verify()) { die('Bad CSRF'); }
	$id = (int)$_POST['delete_id'];
	$stmt = db_query($conn, 'DELETE FROM children WHERE id = ?', 'i', [$id]);
	$stmt->close();
}

$user = auth_user();
if ($user['role'] === 'agency') {
	$stmt = db_query($conn, 'SELECT id, name, age, gender, location, status FROM children WHERE agency_id = ? ORDER BY created_at DESC', 'i', [$user['id']]);
	$res = $stmt->get_result();
} else {
	$res = $conn->query('SELECT id, name, age, gender, location, status FROM children ORDER BY created_at DESC');
}
$children = $res->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>

<div class="container py-4">
	<?php 
	$flash = flash_get('child_edit');
	if ($flash): ?>
		<div class="alert alert-<?php echo sanitize($flash['type']); ?> alert-dismissible fade show" role="alert">
			<?php echo sanitize($flash['message']); ?>
			<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
		</div>
	<?php endif; ?>
	
	<div class="d-flex justify-content-between align-items-center mb-3">
		<h1 class="h4 mb-0">Manage Children</h1>
		<a class="btn btn-primary" href="child_edit.php">Add Child</a>
	</div>
	<div class="table-responsive">
		<table class="table table-striped align-middle">
			<thead><tr><th>ID</th><th>Name</th><th>Age</th><th>Gender</th><th>Location</th><th>Status</th><th></th></tr></thead>
			<tbody>
				<?php foreach ($children as $c): ?>
				<tr>
					<td><?php echo (int)$c['id']; ?></td>
					<td><?php echo sanitize($c['name']); ?></td>
					<td><?php echo (int)$c['age']; ?></td>
					<td class="text-capitalize"><?php echo sanitize($c['gender']); ?></td>
					<td><?php echo sanitize($c['location']); ?></td>
					<td class="text-capitalize"><?php echo sanitize($c['status']); ?></td>
					<td class="text-end">
						<a class="btn btn-sm btn-outline-primary" href="child_edit.php?id=<?php echo (int)$c['id']; ?>">Edit</a>
						<form method="post" class="d-inline" onsubmit="return confirm('Delete this child?');">
							<?php echo csrf_field(); ?>
							<input type="hidden" name="delete_id" value="<?php echo (int)$c['id']; ?>">
							<button class="btn btn-sm btn-outline-danger">Delete</button>
						</form>
					</td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


