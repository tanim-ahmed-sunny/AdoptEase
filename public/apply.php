<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/csrf.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$childId = isset($_GET['child_id']) ? (int)$_GET['child_id'] : (int)($_POST['child_id'] ?? 0);

// Check if user is logged in
$user = auth_user();
if (!$user) {
	// Store the intended destination and redirect to login
	$_SESSION['intended_url'] = 'apply.php?child_id=' . $childId;
	redirect('login.php?redirect=apply&child_id=' . $childId);
	exit;
}

$conn = db_connect();
$stmt = db_query($conn, 'SELECT id, name, status FROM children WHERE id = ? LIMIT 1', 'i', [$childId]);
$res = $stmt->get_result();
$child = $res->fetch_assoc();
$stmt->close();
if (!$child) { 
	echo '<div class="container py-5"><div class="alert alert-danger">Child not found.</div></div>'; 
	require_once __DIR__ . '/includes/footer.php'; 
	exit; 
}

if ($child['status'] !== 'available') { 
	echo '<div class="container py-5"><div class="alert alert-warning">Applications are closed for this child.</div></div>'; 
	require_once __DIR__ . '/includes/footer.php'; 
	exit; 
}

// Check if user already has an application for this child
$stmt = db_query($conn, 'SELECT id, status FROM applications WHERE user_id = ? AND child_id = ? LIMIT 1', 'ii', [$user['id'], $childId]);
$existingApp = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existingApp) {
	$statusText = ucfirst(str_replace('_', ' ', $existingApp['status']));
	echo '<div class="container py-5"><div class="alert alert-info">You already have a ' . $statusText . ' application for this child.</div></div>'; 
	require_once __DIR__ . '/includes/footer.php'; 
	exit; 
}

$errors = [];
$success = false;

if (is_post()) {
	if (!csrf_verify()) { 
		$errors[] = 'Invalid CSRF token'; 
	}
	
	$message = trim($_POST['message'] ?? '');
	$declarationAccepted = isset($_POST['declaration']) && $_POST['declaration'] === '1';
	
	if (!$declarationAccepted) {
		$errors[] = 'You must accept the declaration and consent to proceed.';
	}
	
	// Validate file uploads
	$allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
	$maxFileSize = 5 * 1024 * 1024; // 5MB
	$uploadedFiles = [];
	
	$categories = ['personal_info', 'financial_proof', 'legal_documents', 'application_files'];
	
	foreach ($categories as $category) {
		if (isset($_FILES[$category]) && is_array($_FILES[$category]['name'])) {
			$fileCount = count($_FILES[$category]['name']);
			
			for ($i = 0; $i < $fileCount; $i++) {
				if ($_FILES[$category]['error'][$i] !== UPLOAD_ERR_NO_FILE) {
					$file = [
						'name' => $_FILES[$category]['name'][$i],
						'type' => $_FILES[$category]['type'][$i],
						'tmp_name' => $_FILES[$category]['tmp_name'][$i],
						'error' => $_FILES[$category]['error'][$i],
						'size' => $_FILES[$category]['size'][$i]
					];
					
					// Validate file type
					if (!in_array($file['type'], $allowedTypes)) {
						$errors[] = "File '{$file['name']}' has an invalid format. Only PDF, JPG, and PNG files are allowed.";
						continue;
					}
					
					// Validate file size
					if ($file['size'] > $maxFileSize) {
						$errors[] = "File '{$file['name']}' is too large. Maximum size is 5MB.";
						continue;
					}
					
					// Handle upload
					[$ok, $msg, $saved] = handle_upload($file, $allowedTypes, __DIR__ . '/uploads/documents');
					if (!$ok) {
						$errors[] = "Failed to upload '{$file['name']}': $msg";
					} else {
						$uploadedFiles[] = [
							'category' => $category,
							'filename' => $saved,
							'original_filename' => $file['name'],
							'file_size' => $file['size'],
							'mime_type' => $file['type']
						];
					}
				}
			}
		}
	}
	
	if (!$errors) {
		// Start transaction
		$conn->begin_transaction();
		
		try {
			// Insert application
			$stmt = db_query($conn, 'INSERT INTO applications (user_id, child_id, message, declaration_accepted, status, created_at) VALUES (?, ?, ?, ?, "submitted", NOW())', 'iisi', [$user['id'], $childId, $message, $declarationAccepted ? 1 : 0]);
			
			if ($stmt->affected_rows > 0) {
				$applicationId = $conn->insert_id;
				
				// Insert document records
				foreach ($uploadedFiles as $file) {
					$stmt = db_query($conn, 'INSERT INTO application_documents (application_id, category, filename, original_filename, file_size, mime_type, uploaded_at) VALUES (?, ?, ?, ?, ?, ?, NOW())', 'isssss', [
						$applicationId,
						$file['category'],
						$file['filename'],
						$file['original_filename'],
						$file['file_size'],
						$file['mime_type']
					]);
				}
				
				$conn->commit();
				$success = true;
			} else {
				throw new Exception('Failed to submit application');
			}
		} catch (Exception $e) {
			$conn->rollback();
			$errors[] = 'Failed to submit application: ' . $e->getMessage();
		}
	}
}

$conn->close();
?>

<?php if ($success): ?>
<div class="container py-5 application-success">
	<div class="row justify-content-center">
		<div class="col-lg-8">
			<div class="card border-0 shadow-lg">
				<div class="card-body text-center p-5">
					<div class="mb-4">
						<div class="display-1 text-success mb-3">🎉</div>
						<h1 class="h2 text-success mb-3">Application Submitted Successfully!</h1>
						<p class="lead text-muted">Thank you for submitting your adoption application.</p>
					</div>
					
					<div class="alert alert-info text-start">
						<p class="mb-3"><strong>Our adoption review team will carefully verify your documents and application details.</strong></p>
						
						<div class="mb-3">
							<h6 class="text-primary mb-2">📌 What's Next:</h6>
							<ul class="mb-0">
								<li>Our team may contact you if any additional information is needed.</li>
								<li>You can track your application status from your dashboard.</li>
								<li>We appreciate your patience during this process. ❤️</li>
							</ul>
						</div>
					</div>
					
					<div class="d-grid gap-2 d-md-flex justify-content-md-center">
						<a href="<?php echo base_url('profile.php'); ?>" class="btn btn-primary btn-lg">View My Applications</a>
						<a href="<?php echo base_url('children.php'); ?>" class="btn btn-outline-secondary btn-lg">Browse More Children</a>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
<?php else: ?>

<div class="container py-4">
	<div class="row justify-content-center">
		<div class="col-lg-10">
			<div class="card border-0 shadow application-form">
				<div class="card-header bg-primary text-white">
					<h1 class="h4 mb-0">Apply to Adopt</h1>
					<p class="mb-0 text-white-50">Child: <?php echo sanitize($child['name']); ?></p>
				</div>
				<div class="card-body p-4">
					<?php if ($errors): ?>
						<div class="alert alert-danger">
							<h6 class="alert-heading">Please correct the following errors:</h6>
							<ul class="mb-0"><?php foreach ($errors as $e) echo '<li>'.sanitize($e).'</li>'; ?></ul>
						</div>
					<?php endif; ?>
					
					<form method="post" enctype="multipart/form-data" id="applicationForm">
						<?php echo csrf_field(); ?>
						<input type="hidden" name="child_id" value="<?php echo (int)$childId; ?>">
						
						<!-- Personal Message -->
						<div class="mb-4">
							<label class="form-label fw-bold">Message to the Agency (Optional)</label>
							<textarea name="message" class="form-control" rows="4" placeholder="Tell us about your family, why you want to adopt, and any special considerations..."><?php echo sanitize($_POST['message'] ?? ''); ?></textarea>
							<div class="form-text">Share your story and motivation for adoption.</div>
						</div>
						
						<!-- File Upload Categories -->
						<div class="row g-4 mb-4">
							<!-- Personal Info -->
							<div class="col-md-6">
								<div class="card h-100 border-primary">
									<div class="card-header bg-primary text-white">
										<h6 class="mb-0"><i class="bi bi-person-circle me-2"></i>Personal Information</h6>
									</div>
									<div class="card-body">
										<p class="text-muted small mb-3">NID, passport-size photos, marriage certificate</p>
										<div class="mb-3">
											<input type="file" name="personal_info[]" accept=".pdf,.jpg,.jpeg,.png" class="form-control" multiple>
											<div class="form-text">PDF, JPG, PNG (max 5MB each)</div>
										</div>
										<div class="selected-files" id="personal_info_files"></div>
									</div>
								</div>
							</div>
							
							<!-- Financial Proof -->
							<div class="col-md-6">
								<div class="card h-100 border-success">
									<div class="card-header bg-success text-white">
										<h6 class="mb-0"><i class="bi bi-bank me-2"></i>Financial Proof</h6>
									</div>
									<div class="card-body">
										<p class="text-muted small mb-3">Bank statements, salary certificates</p>
										<div class="mb-3">
											<input type="file" name="financial_proof[]" accept=".pdf,.jpg,.jpeg,.png" class="form-control" multiple>
											<div class="form-text">PDF, JPG, PNG (max 5MB each)</div>
										</div>
										<div class="selected-files" id="financial_proof_files"></div>
									</div>
								</div>
							</div>
							
							<!-- Legal Documents -->
							<div class="col-md-6">
								<div class="card h-100 border-warning">
									<div class="card-header bg-warning text-dark">
										<h6 class="mb-0"><i class="bi bi-shield-check me-2"></i>Legal Documents</h6>
									</div>
									<div class="card-body">
										<p class="text-muted small mb-3">Police clearance, affidavits</p>
										<div class="mb-3">
											<input type="file" name="legal_documents[]" accept=".pdf,.jpg,.jpeg,.png" class="form-control" multiple>
											<div class="form-text">PDF, JPG, PNG (max 5MB each)</div>
										</div>
										<div class="selected-files" id="legal_documents_files"></div>
									</div>
								</div>
							</div>
							
							<!-- Application Files -->
							<div class="col-md-6">
								<div class="card h-100 border-info">
									<div class="card-header bg-info text-white">
										<h6 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>Application Files</h6>
									</div>
									<div class="card-body">
										<p class="text-muted small mb-3">Filled adoption/guardianship form</p>
										<div class="mb-3">
											<input type="file" name="application_files[]" accept=".pdf,.jpg,.jpeg,.png" class="form-control" multiple>
											<div class="form-text">PDF, JPG, PNG (max 5MB each)</div>
										</div>
										<div class="selected-files" id="application_files_files"></div>
									</div>
								</div>
							</div>
						</div>
						
						<!-- Declaration -->
						<div class="mb-4">
							<div class="card border-danger">
								<div class="card-body">
									<div class="form-check">
										<input class="form-check-input" type="checkbox" name="declaration" value="1" id="declaration" <?php echo (isset($_POST['declaration']) && $_POST['declaration'] === '1') ? 'checked' : ''; ?> required>
										<label class="form-check-label" for="declaration">
											<strong>Declaration & Consent</strong>
										</label>
									</div>
									<div class="mt-2 p-3 bg-light rounded">
										<p class="mb-0 text-muted">I hereby declare that all the information and documents provided are true and correct. I understand that providing false information may lead to rejection of my application.</p>
									</div>
								</div>
							</div>
						</div>
						
						<!-- Submit Buttons -->
						<div class="d-grid gap-2 d-md-flex justify-content-md-end">
							<a href="<?php echo base_url('child.php?id=' . (int)$childId); ?>" class="btn btn-outline-secondary">Cancel</a>
							<button class="btn btn-primary btn-lg" type="submit">
								<i class="bi bi-send me-2"></i>Submit Application
							</button>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>

<script>
// Dynamic filename display
document.addEventListener('DOMContentLoaded', function() {
	const fileInputs = document.querySelectorAll('input[type="file"]');
	
	fileInputs.forEach(input => {
		input.addEventListener('change', function() {
			const category = this.name.replace('[]', '');
			const filesContainer = document.getElementById(category + '_files');
			filesContainer.innerHTML = '';
			
			if (this.files.length > 0) {
				const fileList = document.createElement('div');
				fileList.className = 'mt-2';
				
				Array.from(this.files).forEach(file => {
					const fileItem = document.createElement('div');
					fileItem.className = 'd-flex align-items-center justify-content-between p-2 bg-light rounded mb-1';
					fileItem.innerHTML = `
						<div class="d-flex align-items-center">
							<i class="bi bi-file-earmark me-2 text-primary"></i>
							<span class="small">${file.name}</span>
						</div>
						<span class="badge bg-secondary small">${(file.size / 1024 / 1024).toFixed(2)} MB</span>
					`;
					fileList.appendChild(fileItem);
				});
				
				filesContainer.appendChild(fileList);
			}
		});
	});
});
</script>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


