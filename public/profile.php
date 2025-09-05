<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/csrf.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

auth_require();

$user = auth_user();
$conn = db_connect();

// Get user's adoption requests if they're a parent
$applications = [];
if ($user['role'] === 'parent') {
	$stmt = db_query($conn, 'SELECT a.id, a.status, a.created_at, a.message, a.declaration_accepted, a.home_study_date, a.home_study_time, a.home_study_notes, a.updated_at,
		c.id AS child_id, c.name AS child_name, c.age, c.gender, c.location, c.background, c.photo, c.status AS child_status
		FROM applications a
		JOIN children c ON a.child_id = c.id
		WHERE a.user_id = ?
		ORDER BY a.created_at DESC', 'i', [$user['id']]);
	$res = $stmt->get_result();
	$applications = $res->fetch_all(MYSQLI_ASSOC);
	$stmt->close();
}

$conn->close();

// Handle profile update
$errors = [];
$success = '';
if (is_post()) {
	if (!csrf_verify()) { $errors[] = 'Invalid CSRF token'; }
	$name = trim($_POST['name'] ?? '');
	$email = trim($_POST['email'] ?? '');
	$currentPassword = $_POST['current_password'] ?? '';
	$newPassword = $_POST['new_password'] ?? '';
	$confirmPassword = $_POST['confirm_password'] ?? '';
	
	if ($name === '' || $email === '') { $errors[] = 'Name and email are required'; }
	if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Invalid email format'; }
	
	// Check if email is already taken by another user
	if ($email !== $user['email']) {
		$conn = db_connect();
		$stmt = db_query($conn, 'SELECT id FROM users WHERE email = ? AND id != ?', 'si', [$email, $user['id']]);
		$stmt->store_result();
		if ($stmt->num_rows > 0) { $errors[] = 'Email is already taken'; }
		$stmt->close();
		$conn->close();
	}
	
	// Password change validation
	if ($newPassword !== '') {
		if ($currentPassword === '') { $errors[] = 'Current password is required to change password'; }
		else {
			$conn = db_connect();
			$stmt = db_query($conn, 'SELECT password_hash FROM users WHERE id = ?', 'i', [$user['id']]);
			$res = $stmt->get_result();
			$currentHash = $res->fetch_assoc()['password_hash'];
			$stmt->close();
			$conn->close();
			
			if (!password_verify($currentPassword, $currentHash)) {
				$errors[] = 'Current password is incorrect';
			} elseif ($newPassword !== $confirmPassword) {
				$errors[] = 'New passwords do not match';
			} elseif (strlen($newPassword) < 8) {
				$errors[] = 'New password must be at least 8 characters';
			}
		}
	}
	
	if (!$errors) {
		$conn = db_connect();
		if ($newPassword !== '') {
			$hash = password_hash($newPassword, PASSWORD_DEFAULT);
			$stmt = db_query($conn, 'UPDATE users SET name=?, email=?, password_hash=?, updated_at=NOW() WHERE id=?', 'sssi', [$name, $email, $hash, $user['id']]);
		} else {
			$stmt = db_query($conn, 'UPDATE users SET name=?, email=?, updated_at=NOW() WHERE id=?', 'ssi', [$name, $email, $user['id']]);
		}
		$stmt->close();
		$conn->close();
		
		// Update session
		$_SESSION['user']['name'] = $name;
		$_SESSION['user']['email'] = $email;
		
		$success = 'Profile updated successfully';
		$user['name'] = $name;
		$user['email'] = $email;
	}
}
?>

<div class="container py-4">
	<div class="row">
		<div class="col-md-8">
			<h1 class="h3 mb-4">My Profile</h1>
			
			<?php if ($user['role'] === 'parent'): ?>
			<div class="row g-3 mb-4">
				<div class="col-md-3">
					<div class="card text-center border-0 shadow-sm">
						<div class="card-body py-3">
							<div class="h4 mb-1 text-primary"><?php echo count($applications); ?></div>
							<small class="text-muted">Total Applications</small>
						</div>
					</div>
				</div>
				<div class="col-md-3">
					<div class="card text-center border-0 shadow-sm">
						<div class="card-body py-3">
							<div class="h4 mb-1 text-warning"><?php echo count(array_filter($applications, fn($app) => $app['status'] === 'pending')); ?></div>
							<small class="text-muted">Pending</small>
						</div>
					</div>
				</div>
				<div class="col-md-3">
					<div class="card text-center border-0 shadow-sm">
						<div class="card-body py-3">
							<div class="h4 mb-1 text-success"><?php echo count(array_filter($applications, fn($app) => $app['status'] === 'approved')); ?></div>
							<small class="text-muted">Approved</small>
						</div>
					</div>
				</div>
				<div class="col-md-3">
					<div class="card text-center border-0 shadow-sm">
						<div class="card-body py-3">
							<div class="h4 mb-1 text-danger"><?php echo count(array_filter($applications, fn($app) => $app['status'] === 'rejected')); ?></div>
							<small class="text-muted">Rejected</small>
						</div>
					</div>
				</div>
			</div>
			<?php endif; ?>
			
			<?php if ($success): ?>
				<div class="alert alert-success"><?php echo sanitize($success); ?></div>
			<?php endif; ?>
			
			<?php if ($errors): ?>
				<div class="alert alert-danger">
					<ul class="mb-0">
						<?php foreach ($errors as $error): ?>
							<li><?php echo sanitize($error); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
			
			<div class="card mb-4">
				<div class="card-header">
					<h5 class="mb-0">Profile Information</h5>
				</div>
				<div class="card-body">
					<form method="post">
						<?php echo csrf_field(); ?>
						<div class="row g-3">
							<div class="col-md-6">
								<label class="form-label">Name</label>
								<input type="text" name="name" class="form-control" value="<?php echo sanitize($user['name']); ?>" required>
							</div>
							<div class="col-md-6">
								<label class="form-label">Email</label>
								<input type="text" name="email" class="form-control" value="<?php echo sanitize($user['email']); ?>" required>
							</div>
							<div class="col-md-4">
								<label class="form-label">Role</label>
								<input type="text" class="form-control" value="<?php echo ucfirst(sanitize($user['role'])); ?>" readonly>
							</div>
							<div class="col-md-4">
								<label class="form-label">Member Since</label>
								<input type="text" class="form-control" value="<?php echo date('M j, Y', strtotime($user['created_at'] ?? 'now')); ?>" readonly>
							</div>
						</div>
						
						<hr class="my-4">
						<h6>Change Password (optional)</h6>
						<div class="row g-3">
							<div class="col-md-4">
								<label class="form-label">Current Password</label>
								<input type="password" name="current_password" class="form-control">
							</div>
							<div class="col-md-4">
								<label class="form-label">New Password</label>
								<input type="password" name="new_password" class="form-control">
								<div class="form-text">Min 8 characters</div>
							</div>
							<div class="col-md-4">
								<label class="form-label">Confirm New Password</label>
								<input type="password" name="confirm_password" class="form-control">
							</div>
						</div>
						
						<div class="mt-4">
							<button type="submit" class="btn btn-primary">Update Profile</button>
						</div>
					</form>
				</div>
			</div>
			
			<?php if ($user['role'] === 'parent'): ?>
			<div class="card mb-4 adoption-requests">
				<div class="card-header">
					<h5 class="mb-0">My Adoption Requests</h5>
				</div>
				<div class="card-body">
					<?php if (empty($applications)): ?>
						<div class="text-center py-4">
							<div class="text-muted mb-3">
								<i class="bi bi-heart" style="font-size: 3rem; opacity: 0.5;"></i>
							</div>
							<h6 class="text-muted">No adoption requests yet</h6>
							<p class="text-muted small">Start your adoption journey by exploring available children</p>
							<a href="<?php echo base_url('children.php'); ?>" class="btn btn-primary">Find a Child</a>
						</div>
					<?php else: ?>
						<div class="row g-4">
							<?php foreach ($applications as $app): ?>
							<div class="col-12">
								<div class="card border-0 shadow-sm h-100">
									<div class="row g-0">
										<div class="col-md-3">
											<?php if (!empty($app['photo'])): ?>
												<img src="<?php echo base_url('uploads/photos/' . $app['photo']); ?>" class="img-fluid rounded-start h-100 w-100" style="object-fit: cover; height: 200px;" alt="<?php echo sanitize($app['child_name']); ?>">
											<?php else: ?>
												<img src="https://images.unsplash.com/photo-1503454537195-1dcabb73ffb9?q=80&w=800" class="img-fluid rounded-start h-100 w-100" style="object-fit: cover; height: 200px;" alt="Child">
											<?php endif; ?>
										</div>
										<div class="col-md-9">
											<div class="card-body">
												<div class="d-flex justify-content-between align-items-start mb-2">
													<h5 class="card-title mb-1"><?php echo sanitize($app['child_name']); ?>, <?php echo (int)$app['age']; ?></h5>
													<div class="d-flex gap-2">
														<span class="badge bg-<?php echo $app['status'] === 'approved' ? 'success' : ($app['status'] === 'rejected' ? 'danger' : 'secondary'); ?> text-capitalize">
															<?php echo ucfirst(str_replace('_', ' ', $app['status'])); ?>
														</span>
														<span class="badge bg-info text-capitalize">
															<?php echo ucfirst($app['child_status']); ?>
														</span>
													</div>
												</div>
												
												<div class="row g-3 mb-3">
													<div class="col-6 col-md-3">
														<small class="text-muted d-block">Gender</small>
														<strong><?php echo ucfirst(sanitize($app['gender'])); ?></strong>
													</div>
													<div class="col-6 col-md-3">
														<small class="text-muted d-block">Location</small>
														<strong><?php echo sanitize($app['location']); ?></strong>
													</div>
													<div class="col-6 col-md-3">
														<small class="text-muted d-block">Applied</small>
														<strong><?php echo date('M j, Y', strtotime($app['created_at'])); ?></strong>
													</div>
													<div class="col-6 col-md-3">
														<small class="text-muted d-block">Last Updated</small>
														<strong><?php echo date('M j, Y', strtotime($app['updated_at'] ?? $app['created_at'])); ?></strong>
													</div>
												</div>
												
												<?php if (!empty($app['background'])): ?>
												<div class="mb-3">
													<small class="text-muted d-block">Child's Background</small>
													<p class="mb-0 small"><?php echo sanitize(mb_strimwidth($app['background'], 0, 200, '…')); ?></p>
												</div>
												<?php endif; ?>
												
												<?php if (!empty($app['message'])): ?>
												<div class="mb-3">
													<small class="text-muted d-block">Your Message</small>
													<p class="mb-0 small fst-italic">"<?php echo sanitize($app['message']); ?>"</p>
												</div>
												<?php endif; ?>
												
												<!-- Declaration Status -->
												<div class="mb-3">
													<small class="text-muted d-block">Declaration Status</small>
													<?php if ($app['declaration_accepted']): ?>
														<div class="alert alert-success mb-0 py-2">
															<i class="bi bi-check-circle me-2"></i>
															<strong>✅ Declaration accepted.</strong> All provided information has been recorded. Please continue with the remaining steps of your application or wait for further instructions.
														</div>
													<?php else: ?>
														<div class="alert alert-danger mb-0 py-2">
															<i class="bi bi-x-circle me-2"></i>
															<strong>❌ Declaration not accepted.</strong> You must accept the declaration to proceed with your application.
														</div>
													<?php endif; ?>
												</div>
												
												<!-- Uploaded Documents -->
												<div class="mb-3">
													<small class="text-muted d-block">Uploaded Documents</small>
													<?php
													// Get documents for this application
													$conn = db_connect();
													$stmt = db_query($conn, 'SELECT category, original_filename, filename, file_size, mime_type FROM application_documents WHERE application_id = ? ORDER BY category, uploaded_at', 'i', [$app['id']]);
													$documents = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
													$stmt->close();
													$conn->close();
													
													if (empty($documents)):
													?>
														<span class="text-muted small">No documents uploaded</span>
													<?php else: ?>
														<div class="row g-1">
															<?php
															$categories = [
																'personal_info' => ['Personal Info', 'primary'],
																'financial_proof' => ['Financial Proof', 'success'],
																'legal_documents' => ['Legal Documents', 'warning'],
																'application_files' => ['Application Files', 'info']
															];
															
															foreach ($categories as $catKey => $catInfo):
																$catDocs = array_filter($documents, function($doc) use ($catKey) {
																	return $doc['category'] === $catKey;
																});
																
																if (!empty($catDocs)):
															?>
																<div class="col-12">
																	<div class="card border-<?php echo $catInfo[1]; ?>">
																		<div class="card-header bg-<?php echo $catInfo[1]; ?> text-white py-1">
																			<h6 class="mb-0 small"><?php echo $catInfo[0]; ?></h6>
																		</div>
																		<div class="card-body py-1">
																			<?php foreach ($catDocs as $doc): ?>
																			<div class="d-flex justify-content-between align-items-center mb-1">
																				<div class="d-flex align-items-center">
																					<i class="bi bi-file-earmark me-1 text-<?php echo $catInfo[1]; ?>"></i>
																					<span class="small"><?php echo sanitize($doc['original_filename']); ?></span>
																				</div>
																				<div class="d-flex align-items-center">
																					<span class="badge bg-secondary small me-1"><?php echo round($doc['file_size'] / 1024 / 1024, 2); ?> MB</span>
																					<a href="<?php echo base_url('uploads/documents/' . $doc['filename']); ?>" target="_blank" class="btn btn-sm btn-outline-<?php echo $catInfo[1]; ?>">
																						<i class="bi bi-download"></i>
																					</a>
																				</div>
																			</div>
																			<?php endforeach; ?>
																		</div>
																	</div>
																</div>
															<?php 
																endif;
															endforeach; 
															?>
														</div>
													<?php endif; ?>
												</div>
												
												<div class="d-flex gap-2">
													<a href="<?php echo base_url('child.php?id=' . $app['child_id']); ?>" class="btn btn-outline-primary btn-sm">View Child Details</a>
													
													<?php if ($app['status'] === 'submitted' || $app['status'] === 'under_review'): ?>
														<span class="text-muted small">Decision pending from agency</span>
													<?php elseif ($app['status'] === 'approved'): ?>
														<div class="alert alert-success mb-0 application-status-message">
															<div class="d-flex align-items-start">
																<div class="flex-shrink-0">
																	<i class="bi bi-check-circle-fill text-success fs-4"></i>
																</div>
																<div class="flex-grow-1 ms-3">
																	<h6 class="alert-heading mb-2">✅ Congratulations! Your application has been approved by the agency.</h6>
																	<p class="mb-2">According to Bangladesh's adoption and guardianship laws, the next steps are:</p>
																	<ol class="mb-0">
																		<li>
																			<strong>Home Study / Visit:</strong> 
																			<?php if ($app['home_study_date'] && $app['home_study_time']): ?>
																				The agency has scheduled a home visit on <strong><?php echo date('F j, Y', strtotime($app['home_study_date'])); ?></strong> at <strong><?php echo date('g:i A', strtotime($app['home_study_time'])); ?></strong> to ensure your environment is suitable for the child.
																				<?php if (!empty($app['home_study_notes'])): ?>
																					<br><em class="text-muted">Note: <?php echo sanitize($app['home_study_notes']); ?></em>
																				<?php endif; ?>
																			<?php else: ?>
																				The agency will schedule a home visit to ensure your environment is suitable for the child.
																			<?php endif; ?>
																		</li>
																		<li><strong>Submission to Court (if applicable):</strong> Your application may be forwarded to the appropriate court for legal approval of adoption/guardianship.</li>
																		<li><strong>Legal Formalities:</strong> You may be required to submit additional documents or attend hearings as instructed.</li>
																		<li><strong>Child Placement:</strong> After all legal approvals, the child will be formally placed with you.</li>
																	</ol>
																</div>
															</div>
														</div>
													<?php elseif ($app['status'] === 'rejected'): ?>
														<div class="alert alert-danger mb-0 application-status-message">
															<div class="d-flex align-items-start">
																<div class="flex-shrink-0">
																	<i class="bi bi-x-circle-fill text-danger fs-4"></i>
																</div>
																<div class="flex-grow-1 ms-3">
																	<h6 class="alert-heading mb-2">Application Rejected</h6>
																	<p class="mb-2">After review, your application did not meet the agency's requirements. For further guidance or clarification, please contact the agency directly.</p>
																	<?php
																	// Get agency information for this child
																	$conn = db_connect();
																	$stmt = db_query($conn, 'SELECT u.name AS agency_name, u.email AS agency_email FROM children c JOIN users u ON c.agency_id = u.id WHERE c.id = ?', 'i', [$app['child_id']]);
																	$agency = $stmt->get_result()->fetch_assoc();
																	$stmt->close();
																	$conn->close();
																	
																	if ($agency):
																	?>
																	<div class="mt-3">
																		<button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#contactAgencyModal<?php echo $app['id']; ?>">
																			<i class="bi bi-envelope me-2"></i>Contact Agency
																		</button>
																	</div>
																	<?php endif; ?>
																</div>
															</div>
														</div>
													<?php endif; ?>
												</div>
											</div>
										</div>
									</div>
								</div>
							</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
			<?php endif; ?>
			
			<?php if ($user['role'] === 'admin'): ?>
			<div class="card mb-4 admin-dashboard">
				<div class="card-header bg-primary text-white">
					<h5 class="mb-0">
						<i class="bi bi-shield-check me-2"></i>Admin Dashboard
					</h5>
				</div>
				<div class="card-body">
					<div class="row g-3">
						<div class="col-md-6">
							<div class="d-grid">
								<a href="<?php echo base_url('admin/agency_approvals.php'); ?>" class="btn btn-primary btn-lg">
									<i class="bi bi-building me-2"></i>Manage Agency Registrations
								</a>
							</div>
						</div>
						<div class="col-md-6">
							<div class="d-grid">
								<a href="<?php echo base_url('admin/index.php'); ?>" class="btn btn-outline-primary btn-lg">
									<i class="bi bi-speedometer2 me-2"></i>Admin Dashboard
								</a>
							</div>
						</div>
					</div>
					<div class="mt-3">
						<div class="alert alert-info mb-0">
							<h6 class="alert-heading">
								<i class="bi bi-info-circle me-2"></i>Admin Responsibilities
							</h6>
							<ul class="mb-0 small">
								<li>Review and approve/reject agency registration applications</li>
								<li>Monitor platform activity and ensure compliance</li>
								<li>Manage system settings and user accounts</li>
								<li>Provide support and guidance to agencies and parents</li>
							</ul>
						</div>
					</div>
				</div>
			</div>
			<?php endif; ?>
			
			<?php if ($user['role'] === 'agency'): ?>
			<div class="card mb-4 agency-dashboard">
				<div class="card-header">
					<h5 class="mb-0">Agency Dashboard</h5>
				</div>
				<div class="card-body">
					<div class="row g-3">
						<div class="col-md-6">
							<div class="d-grid">
								<a href="<?php echo base_url('admin/children.php'); ?>" class="btn btn-primary btn-lg">
									👥 Manage Children
								</a>
							</div>
						</div>
						<div class="col-md-6">
							<div class="d-grid">
								<a href="<?php echo base_url('admin/applications.php'); ?>" class="btn btn-outline-primary btn-lg">
									📋 View Applications
								</a>
							</div>
						</div>
					</div>
				</div>
			</div>
			<?php endif; ?>
		</div>
		
		<div class="col-md-4">
			<?php if ($user['role'] === 'agency'): ?>
			<div class="card mb-4">
				<div class="card-header bg-primary text-white">
					<h5 class="mb-0">🚀 Agency Quick Access</h5>
				</div>
				<div class="card-body">
					<div class="d-grid gap-2">
						<a href="<?php echo base_url('admin/children.php'); ?>" class="btn btn-primary">
							👥 Manage Children
						</a>
						<a href="<?php echo base_url('admin/applications.php'); ?>" class="btn btn-outline-primary">
							📋 View Applications
						</a>
						<a href="<?php echo base_url('admin/child_edit.php'); ?>" class="btn btn-success">
							➕ Add New Child
						</a>
					</div>
				</div>
			</div>
			<?php endif; ?>
			
			<div class="card">
				<div class="card-header">
					<h5 class="mb-0">Quick Actions</h5>
				</div>
				<div class="card-body">
					<?php if ($user['role'] === 'parent'): ?>
						<a href="<?php echo base_url('children.php'); ?>" class="btn btn-primary w-100 mb-2">Find a Child</a>
					<?php endif; ?>
					
					<?php if ($user['role'] === 'admin'): ?>
						<a href="<?php echo base_url('admin/agency_approvals.php'); ?>" class="btn btn-primary w-100 mb-2">
							<i class="bi bi-shield-check me-2"></i>Agency Approvals
						</a>
						<a href="<?php echo base_url('admin/index.php'); ?>" class="btn btn-outline-primary w-100 mb-2">Admin Dashboard</a>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- Contact Agency Modals -->
<?php if ($user['role'] === 'parent' && !empty($applications)): ?>
	<?php foreach ($applications as $app): ?>
		<?php if ($app['status'] === 'rejected'): ?>
			<?php
			// Get agency information for this child
			$conn = db_connect();
			$stmt = db_query($conn, 'SELECT u.name AS agency_name, u.email AS agency_email FROM children c JOIN users u ON c.agency_id = u.id WHERE c.id = ?', 'i', [$app['child_id']]);
			$agency = $stmt->get_result()->fetch_assoc();
			$stmt->close();
			$conn->close();
			
			if ($agency):
			?>
			<div class="modal fade contact-agency-modal" id="contactAgencyModal<?php echo $app['id']; ?>" tabindex="-1" aria-labelledby="contactAgencyModalLabel<?php echo $app['id']; ?>" aria-hidden="true">
				<div class="modal-dialog">
					<div class="modal-content">
						<div class="modal-header">
							<h5 class="modal-title" id="contactAgencyModalLabel<?php echo $app['id']; ?>">
								<i class="bi bi-envelope me-2"></i>Contact Agency
							</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
						</div>
						<div class="modal-body">
							<div class="alert alert-info">
								<h6 class="alert-heading">Agency Information</h6>
								<p class="mb-2"><strong>Agency Name:</strong> <?php echo sanitize($agency['agency_name']); ?></p>
								<p class="mb-0"><strong>Email:</strong> <?php echo sanitize($agency['agency_email']); ?></p>
							</div>
							<p class="text-muted small">
								You can contact the agency directly via email for further guidance or clarification about your application.
							</p>
							<div class="d-grid gap-2">
								<a href="mailto:<?php echo sanitize($agency['agency_email']); ?>?subject=Application Inquiry - <?php echo sanitize($app['child_name']); ?>" class="btn btn-primary">
									<i class="bi bi-envelope me-2"></i>Send Email
								</a>
								<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
							</div>
						</div>
					</div>
				</div>
			</div>
			<?php endif; ?>
		<?php endif; ?>
	<?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
