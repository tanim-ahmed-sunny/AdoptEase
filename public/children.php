<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/../lib/helpers.php';

$conn = db_connect();

// Filters
$ageMin = isset($_GET['age_min']) ? (int)$_GET['age_min'] : null;
$ageMax = isset($_GET['age_max']) ? (int)$_GET['age_max'] : null;
$gender = $_GET['gender'] ?? '';
$location = trim($_GET['location'] ?? '');
$status = $_GET['status'] ?? 'available';

$where = ['status = "available"']; // Only show available children by default
$params = [];
$types = '';

if ($ageMin !== null) { $where[] = 'age >= ?'; $types .= 'i'; $params[] = $ageMin; }
if ($ageMax !== null) { $where[] = 'age <= ?'; $types .= 'i'; $params[] = $ageMax; }
if ($gender !== '') { $where[] = 'gender = ?'; $types .= 's'; $params[] = $gender; }
if ($location !== '') { $where[] = 'location LIKE ?'; $types .= 's'; $params[] = "%$location%"; }
if ($status !== '' && $status !== 'available') { $where[] = 'status = ?'; $types .= 's'; $params[] = $status; }

$sql = 'SELECT id, name, age, gender, location, background, photo, status FROM children WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC';
$stmt = db_query($conn, $sql, $types, $params);
$res = $stmt->get_result();
$children = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

// No children found message
if (empty($children)) {
	$noChildrenMessage = '<div class="container py-4"><div class="alert alert-info">No children found matching your criteria.</div></div>';
}
?>

<div class="container py-4">
	<h1 class="h3 mb-3">Find a Child</h1>
	

	
	<form class="row g-2 mb-4" method="get">
		<div class="col-6 col-md-2">
			<label class="form-label">Age Min</label>
			<input type="number" name="age_min" value="<?php echo sanitize((string)($ageMin ?? '')); ?>" class="form-control" min="0" max="18">
		</div>
		<div class="col-6 col-md-2">
			<label class="form-label">Age Max</label>
			<input type="number" name="age_max" value="<?php echo sanitize((string)($ageMax ?? '')); ?>" class="form-control" min="0" max="18">
		</div>
		<div class="col-6 col-md-2">
			<label class="form-label">Gender</label>
			<select name="gender" class="form-select">
				<option value="">Any</option>
				<option value="male" <?php echo $gender==='male'? 'selected':''; ?>>Male</option>
				<option value="female" <?php echo $gender==='female'? 'selected':''; ?>>Female</option>
				<option value="other" <?php echo $gender==='other'? 'selected':''; ?>>Other</option>
			</select>
		</div>
		<div class="col-6 col-md-3">
			<label class="form-label">Location</label>
			<input type="text" name="location" value="<?php echo sanitize($location); ?>" class="form-control" placeholder="City (e.g., Dhaka, Chattogram)">
		</div>
		<div class="col-6 col-md-2">
			<label class="form-label">Status</label>
			<select name="status" class="form-select">
				<option value="">Any</option>
				<option value="available" <?php echo $status==='available'? 'selected':''; ?>>Available</option>
				<option value="matched" <?php echo $status==='matched'? 'selected':''; ?>>Matched</option>
			</select>
		</div>
		<div class="col-12 col-md-1 d-grid">
			<label class="form-label d-none d-md-block">&nbsp;</label>
			<button class="btn btn-primary" type="submit">Search</button>
		</div>
	</form>

	<?php if (isset($noChildrenMessage)): ?>
		<?php echo $noChildrenMessage; ?>
	<?php else: ?>
	<div class="row g-4">
		<?php foreach ($children as $c): ?>
			<div class="col-sm-6 col-lg-4">
				<div class="card h-100 shadow-sm card-child">
					<?php if (!empty($c['photo'])): ?>
						<img src="<?php echo base_url('uploads/photos/' . $c['photo']); ?>" class="card-img-top" alt="<?php echo sanitize($c['name']); ?>">
					<?php else: ?>
						<img src="https://images.unsplash.com/photo-1503454537195-1dcabb73ffb9?q=80&w=800" class="card-img-top" alt="Child">
					<?php endif; ?>
					<div class="card-body">
						<h5 class="card-title mb-1"><?php echo sanitize($c['name']); ?>, <?php echo (int)$c['age']; ?></h5>
						<div class="text-muted small mb-2"><?php echo sanitize(ucfirst($c['gender'])); ?> • <?php echo sanitize($c['location']); ?></div>
						<p class="card-text"><?php echo sanitize(mb_strimwidth($c['background'] ?? '', 0, 120, '…')); ?></p>
						<div class="d-flex justify-content-between align-items-center">
							<a class="btn btn-outline-primary" href="<?php echo base_url('child.php?id=' . (int)$c['id']); ?>">View Details</a>
							<span class="badge bg-<?php echo $c['status']; ?> text-capitalize"><?php echo sanitize($c['status']); ?></span>
						</div>
					</div>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


