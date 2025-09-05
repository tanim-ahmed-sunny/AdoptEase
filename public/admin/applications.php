<?php
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

auth_require_admin_or_agency();

$conn = db_connect();
$successMessage = '';

if (is_post() && isset($_POST['app_id'], $_POST['action'])) {
	if (!csrf_verify()) { die('Bad CSRF'); }
	$appId = (int)$_POST['app_id'];
	$action = $_POST['action'];
	$newStatus = null;
	
	if ($action === 'approve') { 
		$newStatus = 'approved'; 
		// Get home study details if provided
		$homeStudyDate = $_POST['home_study_date'] ?? null;
		$homeStudyTime = $_POST['home_study_time'] ?? null;
		$homeStudyNotes = trim($_POST['home_study_notes'] ?? '');
	} else if ($action === 'reject') { 
		$newStatus = 'rejected'; 
	} else if ($action === 'review') { 
		$newStatus = 'under_review'; 
	}
	
	if ($newStatus) {
		// Update application status and home study details
		if ($action === 'approve' && $homeStudyDate && $homeStudyTime) {
			$stmt = db_query($conn, 'UPDATE applications SET status=?, home_study_date=?, home_study_time=?, home_study_notes=?, updated_at=NOW() WHERE id=?', 'ssssi', [$newStatus, $homeStudyDate, $homeStudyTime, $homeStudyNotes, $appId]);
		} else {
			$stmt = db_query($conn, 'UPDATE applications SET status=?, updated_at=NOW() WHERE id=?', 'si', [$newStatus, $appId]);
		}
		$stmt->close();
		
		// If application is approved, mark the child as adopted
		if ($newStatus === 'approved') {
			// Get the child ID from the approved application
			$stmt = db_query($conn, 'SELECT child_id FROM applications WHERE id=?', 'i', [$appId]);
			$res = $stmt->get_result();
			$childId = $res->fetch_assoc()['child_id'];
			$stmt->close();
			
			if ($childId) {
				// Update child status to adopted
				$stmt = db_query($conn, 'UPDATE children SET status="adopted", updated_at=NOW() WHERE id=?', 'i', [$childId]);
				$stmt->close();
				
				// Reject all other pending applications for this child
				$stmt = db_query($conn, 'UPDATE applications SET status="rejected", updated_at=NOW() WHERE child_id=? AND id!=? AND status IN ("submitted", "under_review")', 'ii', [$childId, $appId]);
				$stmt->close();
			}
		}
		
		$successMessage = "Application status updated to " . ucfirst(str_replace('_', ' ', $newStatus));
	}
}

$user = auth_user();
if ($user['role'] === 'agency') {
	$stmt = db_query($conn, 'SELECT a.id, a.status, a.message, a.declaration_accepted, a.home_study_date, a.home_study_time, a.home_study_notes, a.created_at, a.updated_at, u.name AS user_name, u.email, u.registration_certificate, c.name AS child_name, c.age, c.gender
		FROM applications a
		JOIN users u ON a.user_id = u.id
		JOIN children c ON a.child_id = c.id
		WHERE c.agency_id = ?
		ORDER BY a.created_at DESC', 'i', [$user['id']]);
	$res = $stmt->get_result();
} else {
	$sql = 'SELECT a.id, a.status, a.message, a.declaration_accepted, a.home_study_date, a.home_study_time, a.home_study_notes, a.created_at, a.updated_at, u.name AS user_name, u.email, u.registration_certificate, c.name AS child_name, c.age, c.gender
		FROM applications a
		JOIN users u ON a.user_id = u.id
		JOIN children c ON a.child_id = c.id
		ORDER BY a.created_at DESC';
	$res = $conn->query($sql);
}
$apps = $res->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>

<div class="container py-4">
	<div class="d-flex justify-content-between align-items-center mb-4">
		<h1 class="h3 mb-0">Adoption Applications</h1>
		<div class="badge bg-primary fs-6"><?php echo count($apps); ?> Applications</div>
	</div>
	
	<?php if ($successMessage): ?>
		<div class="alert alert-success alert-dismissible fade show" role="alert">
			<i class="bi bi-check-circle me-2"></i>
			<?php echo sanitize($successMessage); ?>
			<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
		</div>
	<?php endif; ?>
	
	<?php if (empty($apps)): ?>
		<div class="text-center py-5">
			<div class="text-muted mb-3">
				<i class="bi bi-inbox" style="font-size: 4rem; opacity: 0.5;"></i>
			</div>
			<h5 class="text-muted">No applications found</h5>
			<p class="text-muted">Applications will appear here once parents submit them.</p>
		</div>
	<?php else: ?>
		<div class="row g-4">
			<?php foreach ($apps as $app): ?>
			<div class="col-lg-6">
				<div class="card h-100 shadow-sm application-card">
					<div class="card-header d-flex justify-content-between align-items-center">
						<div>
							<h6 class="mb-0">Application #<?php echo (int)$app['id']; ?></h6>
							<small class="text-muted">Submitted: <?php echo date('M j, Y', strtotime($app['created_at'])); ?></small>
						</div>
						<div class="text-end">
							<?php
							$statusClass = 'bg-secondary';
							switch ($app['status']) {
								case 'submitted': $statusClass = 'bg-primary'; break;
								case 'under_review': $statusClass = 'bg-warning text-dark'; break;
								case 'approved': $statusClass = 'bg-success'; break;
								case 'rejected': $statusClass = 'bg-danger'; break;
							}
							?>
							<span class="badge <?php echo $statusClass; ?> text-capitalize">
								<?php echo str_replace('_', ' ', $app['status']); ?>
							</span>
						</div>
					</div>
					
					<div class="card-body">
						<!-- Applicant Info -->
						<div class="mb-3">
							<h6 class="text-primary mb-2">
								<i class="bi bi-person-circle me-2"></i>Applicant Information
							</h6>
							<div class="row">
								<div class="col-6">
									<strong>Name:</strong><br>
									<span class="text-muted"><?php echo sanitize($app['user_name']); ?></span>
								</div>
								<div class="col-6">
									<strong>Email:</strong><br>
									<span class="text-muted"><?php echo sanitize($app['email']); ?></span>
								</div>
							</div>
							<?php if (!empty($app['registration_certificate'])): ?>
							<div class="mt-2">
								<strong>Registration Certificate:</strong><br>
								<a href="<?php echo base_url('uploads/certificates/' . $app['registration_certificate']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
									<i class="bi bi-file-earmark-text me-1"></i>View Certificate
								</a>
							</div>
							<?php endif; ?>
						</div>
						
						<!-- Child Info -->
						<div class="mb-3">
							<h6 class="text-success mb-2">
								<i class="bi bi-heart me-2"></i>Child Information
							</h6>
							<div class="row">
								<div class="col-6">
									<strong>Name:</strong><br>
									<span class="text-muted"><?php echo sanitize($app['child_name']); ?></span>
								</div>
								<div class="col-6">
									<strong>Age/Gender:</strong><br>
									<span class="text-muted"><?php echo (int)$app['age']; ?> years, <?php echo ucfirst($app['gender']); ?></span>
								</div>
							</div>
						</div>
						
						<!-- Message -->
						<?php if (!empty($app['message'])): ?>
						<div class="mb-3">
							<h6 class="text-info mb-2">
								<i class="bi bi-chat-quote me-2"></i>Applicant's Message
							</h6>
							<div class="p-3 bg-light rounded">
								<p class="mb-0 text-muted"><?php echo nl2br(sanitize($app['message'])); ?></p>
							</div>
						</div>
						<?php endif; ?>
						
						<!-- Declaration Status -->
						<div class="mb-3">
							<h6 class="text-warning mb-2">
								<i class="bi bi-shield-check me-2"></i>Declaration Status
							</h6>
							<?php if ($app['declaration_accepted']): ?>
								<div class="alert alert-success mb-0">
									<i class="bi bi-check-circle me-2"></i>
									<strong>✅ Declaration accepted.</strong> All provided information has been recorded. Please continue with the remaining steps of your application or wait for further instructions.
								</div>
							<?php else: ?>
								<div class="alert alert-danger mb-0">
									<i class="bi bi-x-circle me-2"></i>
									<strong>❌ Declaration not accepted.</strong> The applicant must accept the declaration to proceed with the application.
								</div>
							<?php endif; ?>
						</div>
						
						<!-- Documents -->
						<div class="mb-3">
							<h6 class="text-dark mb-2">
								<i class="bi bi-folder me-2"></i>Uploaded Documents
							</h6>
							<?php
							// Get documents for this application
							$conn = db_connect();
							$stmt = db_query($conn, 'SELECT category, original_filename, filename, file_size, mime_type FROM application_documents WHERE application_id = ? ORDER BY category, uploaded_at', 'i', [$app['id']]);
							$documents = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
							$stmt->close();
							$conn->close();
							
							if (empty($documents)):
							?>
								<p class="text-muted small mb-0">No documents uploaded</p>
							<?php else: ?>
								<div class="row g-2">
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
												<div class="card-header bg-<?php echo $catInfo[1]; ?> text-white py-2">
													<h6 class="mb-0 small"><?php echo $catInfo[0]; ?></h6>
												</div>
												<div class="card-body py-2">
													<?php foreach ($catDocs as $doc): ?>
													<div class="d-flex justify-content-between align-items-center mb-1">
														<div class="d-flex align-items-center">
															<i class="bi bi-file-earmark me-2 text-<?php echo $catInfo[1]; ?>"></i>
															<span class="small"><?php echo sanitize($doc['original_filename']); ?></span>
														</div>
														<div class="d-flex align-items-center">
															<span class="badge bg-secondary small me-2"><?php echo round($doc['file_size'] / 1024 / 1024, 2); ?> MB</span>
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
						
						<!-- Action Buttons -->
						<?php if ($app['status'] !== 'approved' && $app['status'] !== 'rejected'): ?>
						<div class="border-top pt-3">
							<div class="d-flex gap-2">
								<?php if ($app['status'] === 'submitted'): ?>
									<form method="post" class="flex-fill">
										<?php echo csrf_field(); ?>
										<input type="hidden" name="app_id" value="<?php echo (int)$app['id']; ?>">
										<button name="action" value="review" class="btn btn-outline-warning btn-sm w-100">
											<i class="bi bi-eye me-1"></i>Review
										</button>
									</form>
								<?php endif; ?>
								
								<button type="button" class="btn btn-outline-success btn-sm flex-fill" data-bs-toggle="modal" data-bs-target="#approveModal<?php echo $app['id']; ?>">
									<i class="bi bi-check-circle me-1"></i>Approve
								</button>
								
								<form method="post" class="flex-fill">
									<?php echo csrf_field(); ?>
									<input type="hidden" name="app_id" value="<?php echo (int)$app['id']; ?>">
									<button name="action" value="reject" class="btn btn-outline-danger btn-sm w-100">
										<i class="bi bi-x-circle me-1"></i>Reject
									</button>
								</form>
							</div>
						</div>
						<?php else: ?>
						<div class="border-top pt-3">
							<div class="text-center">
								<small class="text-muted">
									<?php if ($app['status'] === 'approved'): ?>
										<i class="bi bi-check-circle text-success me-1"></i>Application Approved
									<?php else: ?>
										<i class="bi bi-x-circle text-danger me-1"></i>Application Rejected
									<?php endif; ?>
									on <?php echo date('M j, Y', strtotime($app['updated_at'])); ?>
								</small>
							</div>
						</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>

<!-- Approval Modals -->
<?php if (!empty($apps)): ?>
	<?php foreach ($apps as $app): ?>
		<?php if ($app['status'] !== 'approved' && $app['status'] !== 'rejected'): ?>
		<div class="modal fade" id="approveModal<?php echo $app['id']; ?>" tabindex="-1" aria-labelledby="approveModalLabel<?php echo $app['id']; ?>" aria-hidden="true">
			<div class="modal-dialog">
				<div class="modal-content">
					<div class="modal-header bg-success text-white">
						<h5 class="modal-title" id="approveModalLabel<?php echo $app['id']; ?>">
							<i class="bi bi-check-circle me-2"></i>Approve Application
						</h5>
						<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<form method="post">
						<div class="modal-body">
							<?php echo csrf_field(); ?>
							<input type="hidden" name="app_id" value="<?php echo (int)$app['id']; ?>">
							<input type="hidden" name="action" value="approve">
							
							<div class="alert alert-info">
								<h6 class="alert-heading">Application Details</h6>
								<p class="mb-1"><strong>Applicant:</strong> <?php echo sanitize($app['user_name']); ?></p>
								<p class="mb-1"><strong>Child:</strong> <?php echo sanitize($app['child_name']); ?></p>
								<p class="mb-0"><strong>Applied:</strong> <?php echo date('M j, Y', strtotime($app['created_at'])); ?></p>
							</div>
							
							<h6 class="mb-3">Schedule Home Study Visit</h6>
							
							<div class="row g-3">
								<div class="col-md-6">
									<label class="form-label">Date <span class="text-danger">*</span></label>
									<input type="date" name="home_study_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
									<div class="form-text">Select the date for home study visit</div>
								</div>
								<div class="col-md-6">
									<label class="form-label">Time <span class="text-danger">*</span></label>
									<input type="time" name="home_study_time" class="form-control" required>
									<div class="form-text">Select the time for home study visit</div>
								</div>
								<div class="col-12">
									<label class="form-label">Additional Notes (Optional)</label>
									<textarea name="home_study_notes" class="form-control" rows="3" placeholder="Any special instructions or notes for the home study visit..."></textarea>
									<div class="form-text">Provide any additional information or instructions for the applicant</div>
								</div>
							</div>
							
							<div class="alert alert-warning mt-3">
								<i class="bi bi-exclamation-triangle me-2"></i>
								<strong>Note:</strong> This will approve the application and schedule the home study visit. The applicant will be notified with the scheduled date and time.
							</div>
						</div>
						<div class="modal-footer">
							<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
							<button type="submit" class="btn btn-success">
								<i class="bi bi-check-circle me-2"></i>Approve & Schedule
							</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php endif; ?>
	<?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


