<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/csrf.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$errors = [];
if (is_post()) {
	if (!csrf_verify()) { $errors[] = 'Invalid CSRF token'; }
	$name = trim($_POST['name'] ?? '');
	$email = trim($_POST['email'] ?? '');
	$password = $_POST['password'] ?? '';
	$confirm = $_POST['confirm'] ?? '';
	
	if ($name === '' || $email === '' || $password === '') { 
		$errors[] = 'All fields are required'; 
	}
	if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { 
		$errors[] = 'Invalid email format'; 
	}
	if ($password !== $confirm) { 
		$errors[] = 'Passwords do not match'; 
	}
	if (strlen($password) < 8) { 
		$errors[] = 'Password must be at least 8 characters'; 
	}
	
	// Handle certificate upload
	$certificateFilename = null;
	$certificate = $_FILES['registration_certificate'] ?? null;
	
	if ($certificate && ($certificate['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
		$allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
		$maxFileSize = 5 * 1024 * 1024; // 5MB
		
		// Validate file type
		if (!in_array($certificate['type'], $allowedTypes)) {
			$errors[] = 'Certificate must be a PDF, JPG, or PNG file';
		}
		
		// Validate file size
		if ($certificate['size'] > $maxFileSize) {
			$errors[] = 'Certificate file is too large. Maximum size is 5MB';
		}
		
		// Handle upload if no errors
		if (!in_array('Certificate must be a PDF, JPG, or PNG file', $errors) && 
			!in_array('Certificate file is too large. Maximum size is 5MB', $errors)) {
			[$ok, $msg, $saved] = handle_upload($certificate, $allowedTypes, __DIR__ . '/uploads/certificates');
			if (!$ok) { 
				$errors[] = 'Failed to upload certificate: ' . $msg; 
			} else { 
				$certificateFilename = $saved; 
			}
		}
	} else {
		$errors[] = 'Certificate of Registration is required';
	}
	
	if (!$errors) {
		$conn = db_connect();
		$stmt = db_query($conn, 'SELECT id FROM users WHERE email = ?', 's', [$email]);
		$stmt->store_result();
		if ($stmt->num_rows > 0) { 
			$errors[] = 'Email already registered'; 
		}
		$stmt->close();
		
		if (!$errors) {
			$hash = password_hash($password, PASSWORD_DEFAULT);
			$stmt = db_query($conn, 'INSERT INTO users (name, email, password_hash, role, registration_certificate, agency_status, created_at) VALUES (?, ?, ?, "agency", ?, "pending", NOW())', 'ssss', [$name, $email, $hash, $certificateFilename]);
			$stmt->close();
			$conn->close();
			flash_set('auth', 'Agency registration submitted successfully! Please wait for admin approval. You will be notified via email once approved.', 'success');
			redirect('login.php');
		}
		$conn->close();
	}
}
?>

<div class="container py-4">
	<div class="row justify-content-center">
		<div class="col-lg-8">
			<div class="card border-0 shadow agency-registration">
				<div class="card-header bg-primary text-white">
					<h1 class="h4 mb-0">
						<i class="bi bi-building me-2"></i>Register Orphanage/Agency
					</h1>
					<p class="mb-0 text-white-50">Join our platform to help children find loving families</p>
				</div>
				<div class="card-body p-4">
					<?php if ($errors): ?>
						<div class="alert alert-danger">
							<h6 class="alert-heading">Please correct the following errors:</h6>
							<ul class="mb-0"><?php foreach ($errors as $e) echo '<li>'.sanitize($e).'</li>'; ?></ul>
						</div>
					<?php endif; ?>
					
					<form method="post" enctype="multipart/form-data" novalidate>
						<?php echo csrf_field(); ?>
						
						<div class="row g-3">
							<div class="col-md-6">
								<label class="form-label fw-bold">Agency Name <span class="text-danger">*</span></label>
								<input type="text" name="name" class="form-control" required value="<?php echo sanitize($_POST['name'] ?? ''); ?>" placeholder="Enter your agency name">
								<div class="form-text">The official name of your orphanage or agency</div>
							</div>
							
							<div class="col-md-6">
								<label class="form-label fw-bold">Agency Email <span class="text-danger">*</span></label>
								<input type="email" name="email" class="form-control" required value="<?php echo sanitize($_POST['email'] ?? ''); ?>" placeholder="agency@example.com">
								<div class="form-text">This will be your login email</div>
							</div>
							
							<div class="col-md-6">
								<label class="form-label fw-bold">Password <span class="text-danger">*</span></label>
								<input type="password" name="password" class="form-control" required minlength="8" placeholder="Create a strong password">
								<div class="form-text">Minimum 8 characters</div>
							</div>
							
							<div class="col-md-6">
								<label class="form-label fw-bold">Confirm Password <span class="text-danger">*</span></label>
								<input type="password" name="confirm" class="form-control" required minlength="8" placeholder="Confirm your password">
								<div class="form-text">Must match your password</div>
							</div>
							
							<div class="col-12">
								<label class="form-label fw-bold">Certificate of Registration <span class="text-danger">*</span></label>
								<div class="card border-primary">
									<div class="card-body">
										<div class="mb-3">
											<input type="file" name="registration_certificate" accept=".pdf,.jpg,.jpeg,.png" class="form-control" required>
											<div class="form-text">
												<strong>Accepted formats:</strong> PDF, JPG, PNG<br>
												<strong>Maximum size:</strong> 5MB<br>
												<strong>Required:</strong> Official registration certificate from relevant authorities
											</div>
										</div>
										<div class="alert alert-info mb-0">
											<h6 class="alert-heading">
												<i class="bi bi-info-circle me-2"></i>Certificate Requirements
											</h6>
											<ul class="mb-0 small">
												<li>Must be an official registration certificate</li>
												<li>Should be issued by relevant government authorities</li>
												<li>Must be clearly readable and valid</li>
												<li>Will be verified by our team before approval</li>
											</ul>
										</div>
									</div>
								</div>
							</div>
						</div>
						
						<hr class="my-4">
						
						<div class="alert alert-warning">
							<h6 class="alert-heading">
								<i class="bi bi-exclamation-triangle me-2"></i>Important Information
							</h6>
							<ul class="mb-0 small">
								<li>Your registration will be reviewed by our team</li>
								<li>You will be notified via email once approved</li>
								<li>Only verified agencies can add children to the platform</li>
								<li>All information provided will be kept confidential</li>
							</ul>
						</div>
						
						<div class="d-grid gap-2 d-md-flex justify-content-md-end">
							<a href="<?php echo base_url('login.php'); ?>" class="btn btn-outline-secondary">
								<i class="bi bi-arrow-left me-2"></i>Back to Login
							</a>
							<button class="btn btn-primary btn-lg" type="submit">
								<i class="bi bi-check-circle me-2"></i>Register Agency
							</button>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


