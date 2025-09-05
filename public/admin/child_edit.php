<?php
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

auth_require_admin_or_agency();

$id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];
$conn = db_connect();
$child = [
	'name' => '', 'gender' => 'male', 'age' => 0,
	'location' => '', 'background' => '', 'status' => 'available', 'photo' => null,
];
if ($isEdit) {
	$user = auth_user();
	if ($user['role'] === 'agency') {
		$stmt = db_query($conn, 'SELECT * FROM children WHERE id = ? AND agency_id = ? LIMIT 1', 'ii', [$id, $user['id']]);
	} else {
		$stmt = db_query($conn, 'SELECT * FROM children WHERE id = ? LIMIT 1', 'i', [$id]);
	}
	$res = $stmt->get_result();
	$child = $res->fetch_assoc() ?: $child;
	$stmt->close();
}

if (is_post()) {
	if (!csrf_verify()) { $errors[] = 'Invalid CSRF token'; }
	$name = trim($_POST['name'] ?? '');
	$gender = $_POST['gender'] ?? 'male';
	$age = (int)($_POST['age'] ?? 0);
	$location = trim($_POST['location'] ?? '');
	$background = trim($_POST['background'] ?? '');
	$status = $_POST['status'] ?? 'available';
	$photoFile = $_FILES['photo'] ?? null;
	$currentPhoto = $_POST['current_photo'] ?? $child['photo'] ?? null;
	$photoName = $currentPhoto;
	
	// Handle photo upload only if a new file is actually selected
	if ($photoFile && ($photoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
		// New file uploaded - process it
		[$ok, $msg, $saved] = handle_upload($photoFile, ['image/jpeg','image/png','image/webp'], __DIR__ . '/../uploads/photos');
		if (!$ok) { 
			$errors[] = $msg; 
		} else { 
			$photoName = $saved; 
		}
	} else {
		// No new file uploaded - keep existing photo
		$photoName = $currentPhoto;
	}
	if ($name === '' || $age <= 0 || $location === '') { $errors[] = 'Name, age, and location are required'; }
	if (!$errors) {
		// Debug: Log photo handling for troubleshooting
		error_log("Child Edit - Photo Debug: Original: " . ($child['photo'] ?? 'NULL') . ", New: " . ($photoName ?? 'NULL'));
		
		$user = auth_user();
		if ($isEdit) {
			if ($user['role'] === 'agency') {
				$stmt = db_query($conn, 'UPDATE children SET name=?, gender=?, age=?, location=?, background=?, status=?, photo=?, updated_at=NOW() WHERE id=? AND agency_id=?', 'ssissssii', [$name, $gender, $age, $location, $background, $status, $photoName, $id, $user['id']]);
			} else {
				$stmt = db_query($conn, 'UPDATE children SET name=?, gender=?, age=?, location=?, background=?, status=?, photo=?, updated_at=NOW() WHERE id=?', 'ssissssi', [$name, $gender, $age, $location, $background, $status, $photoName, $id]);
			}
		} else {
			if ($user['role'] === 'agency') {
				$stmt = db_query($conn, 'INSERT INTO children (agency_id, name, gender, age, location, background, status, photo, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())', 'ississss', [$user['id'], $name, $gender, $age, $location, $background, $status, $photoName]);
			} else {
				$stmt = db_query($conn, 'INSERT INTO children (name, gender, age, location, background, status, photo, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())', 'ssissss', [$name, $gender, $age, $location, $background, $status, $photoName]);
			}
		}
		$stmt->close();
		
		// Set success message
		if ($isEdit) {
			flash_set('child_edit', 'Child information updated successfully!', 'success');
		} else {
			flash_set('child_edit', 'Child created successfully!', 'success');
		}
		
		redirect('children.php');
	}
}
$conn->close();
?>

<div class="container py-4" style="max-width: 720px;">
	<h1 class="h4 mb-3"><?php echo $isEdit ? 'Edit Child' : 'Add Child'; ?></h1>
	<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo '<li>'.sanitize($e).'</li>'; ?></ul></div><?php endif; ?>
	<form method="post" enctype="multipart/form-data" class="child-edit-form">
		<?php echo csrf_field(); ?>
		<input type="hidden" name="id" value="<?php echo (int)$id; ?>">
		<?php if (!empty($child['photo'])): ?>
		<input type="hidden" name="current_photo" value="<?php echo sanitize($child['photo']); ?>">
		<?php endif; ?>
		<div class="row g-3">
			<div class="col-md-6">
				<label class="form-label">Name</label>
				<input type="text" name="name" class="form-control" value="<?php echo sanitize($child['name'] ?? ''); ?>" required>
			</div>
			<div class="col-md-3">
				<label class="form-label">Gender</label>
				<select name="gender" class="form-select">
					<?php foreach (['male','female','other'] as $g): ?>
					<option value="<?php echo $g; ?>" <?php echo ($child['gender'] ?? '')===$g?'selected':''; ?>><?php echo ucfirst($g); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-3">
				<label class="form-label">Age</label>
				<input type="number" name="age" class="form-control" value="<?php echo (int)($child['age'] ?? 0); ?>" min="0" max="18" required>
			</div>
			<div class="col-md-6">
				<label class="form-label">Location</label>
				<input type="text" name="location" class="form-control" value="<?php echo sanitize($child['location'] ?? ''); ?>" required>
			</div>
			<div class="col-md-6">
				<label class="form-label">Status</label>
				<select name="status" class="form-select">
					<?php foreach (['available','matched','adopted'] as $st): ?>
					<option value="<?php echo $st; ?>" <?php echo ($child['status'] ?? '')===$st?'selected':''; ?>><?php echo ucfirst($st); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-12">
				<label class="form-label">Background</label>
				<textarea name="background" class="form-control" rows="5"><?php echo sanitize($child['background'] ?? ''); ?></textarea>
			</div>
			<div class="col-12">
				<label class="form-label">Photo (JPG/PNG/WebP)</label>
				
				<?php if (!empty($child['photo'])): ?>
					<div class="mb-3">
						<div class="form-text mb-2">Current Photo:</div>
						<img src="<?php echo base_url('uploads/photos/' . $child['photo']); ?>" 
							 alt="Current photo" 
							 class="img-thumbnail" 
							 style="max-width: 200px; max-height: 200px; object-fit: cover;">
						<div class="form-text mt-1">Leave empty to keep current photo</div>
					</div>
				<?php endif; ?>
				
				<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control">
				<div class="form-text">
					<?php if (!empty($child['photo'])): ?>
						Upload a new photo to replace the current one, or leave empty to keep the existing photo.
					<?php else: ?>
						Select a photo for this child (optional).
					<?php endif; ?>
				</div>
			</div>
		</div>
		<div class="mt-3 d-grid gap-2">
			<button class="btn btn-primary" type="submit"><?php echo $isEdit ? 'Save Changes' : 'Add Child'; ?></button>
			<a class="btn btn-outline-secondary" href="children.php">Cancel</a>
		</div>
	</form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


