<?php
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

auth_require_admin();

$conn = db_connect();
$successMessage = '';

if (is_post() && isset($_POST['agency_id'], $_POST['action'])) {
	if (!csrf_verify()) { die('Bad CSRF'); }
	$agencyId = (int)$_POST['agency_id'];
	$action = $_POST['action'];
	$adminNotes = trim($_POST['admin_notes'] ?? '');
	$adminUser = auth_user();
	
	if ($action === 'approve' || $action === 'reject') {
		$newStatus = $action === 'approve' ? 'approved' : 'rejected';
		$approvedAt = $action === 'approve' ? 'NOW()' : 'NULL';
		$approvedBy = $action === 'approve' ? $adminUser['id'] : 'NULL';
		
		// Set default admin notes based on action
		$defaultNotes = $action === 'approve' ? 'Agency approved by admin' : 'Agency rejected by admin';
		$finalNotes = !empty($adminNotes) ? $adminNotes : $defaultNotes;
		
		$stmt = db_query($conn, 'UPDATE users SET agency_status=?, admin_notes=?, approved_at=' . $approvedAt . ', approved_by=' . $approvedBy . ', updated_at=NOW() WHERE id=? AND role="agency"', 'ssi', [$newStatus, $finalNotes, $agencyId]);
		$stmt->close();
		
		$successMessage = "Agency registration " . ucfirst($newStatus);
	}
}

// Get pending agency registrations
$stmt = db_query($conn, 'SELECT u.id, u.name, u.email, u.registration_certificate, u.agency_status, u.admin_notes, u.created_at, u.approved_at, u.approved_by, a.name AS approved_by_name FROM users u LEFT JOIN users a ON u.approved_by = a.id WHERE u.role = "agency" ORDER BY u.created_at DESC');
$res = $stmt->get_result();
$agencies = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>

<div class="container py-4 admin-panel">
	<div class="d-flex justify-content-between align-items-center mb-4">
		<h1 class="h3 mb-0">Agency Registration Management</h1>
		<div class="badge bg-primary fs-6"><?php echo count($agencies); ?> Agencies</div>
	</div>
	
	<?php if ($successMessage): ?>
		<div class="alert alert-success alert-dismissible fade show" role="alert">
			<i class="bi bi-check-circle me-2"></i>
			<?php echo sanitize($successMessage); ?>
			<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
		</div>
	<?php endif; ?>
	
	<?php if (empty($agencies)): ?>
		<div class="text-center py-5">
			<div class="text-muted mb-3">
				<i class="bi bi-building" style="font-size: 4rem; opacity: 0.5;"></i>
			</div>
			<h5 class="text-muted">No agency registrations found</h5>
			<p class="text-muted">Agency registrations will appear here once they submit their applications.</p>
		</div>
	<?php else: ?>
		<div class="row g-4">
			<?php foreach ($agencies as $agency): ?>
			<div class="col-lg-6">
				<div class="card h-100 shadow-sm">
					<div class="card-header d-flex justify-content-between align-items-center">
						<div>
							<h6 class="mb-0"><?php echo sanitize($agency['name']); ?></h6>
							<small class="text-muted">Registered: <?php echo date('M j, Y', strtotime($agency['created_at'])); ?></small>
						</div>
						<div class="text-end">
							<?php
							$statusClass = 'bg-secondary';
							switch ($agency['agency_status']) {
								case 'pending': $statusClass = 'bg-warning text-dark'; break;
								case 'approved': $statusClass = 'bg-success'; break;
								case 'rejected': $statusClass = 'bg-danger'; break;
							}
							?>
							<span class="badge <?php echo $statusClass; ?> text-capitalize">
								<?php echo str_replace('_', ' ', $agency['agency_status']); ?>
							</span>
						</div>
					</div>
					
					<div class="card-body">
						<!-- Agency Info -->
						<div class="mb-3">
							<h6 class="text-primary mb-2">
								<i class="bi bi-building me-2"></i>Agency Information
							</h6>
							<div class="row">
								<div class="col-6">
									<strong>Name:</strong><br>
									<span class="text-muted"><?php echo sanitize($agency['name']); ?></span>
								</div>
								<div class="col-6">
									<strong>Email:</strong><br>
									<span class="text-muted"><?php echo sanitize($agency['email']); ?></span>
								</div>
							</div>
						</div>
						
						<!-- Certificate -->
						<div class="mb-3">
							<h6 class="text-info mb-2">
								<i class="bi bi-file-earmark-text me-2"></i>Registration Certificate
							</h6>
							<?php if (!empty($agency['registration_certificate'])): ?>
								<a href="<?php echo base_url('uploads/certificates/' . $agency['registration_certificate']); ?>" target="_blank" class="btn btn-outline-info btn-sm">
									<i class="bi bi-download me-1"></i>View Certificate
								</a>
							<?php else: ?>
								<span class="text-muted">No certificate uploaded</span>
							<?php endif; ?>
						</div>
						

						
						<!-- Approval Info -->
						<?php if ($agency['agency_status'] !== 'pending'): ?>
						<div class="mb-3">
							<h6 class="text-success mb-2">
								<i class="bi bi-check-circle me-2"></i>Approval Information
							</h6>
							<div class="row">
								<div class="col-6">
									<strong>Status:</strong><br>
									<span class="text-capitalize text-<?php echo $agency['agency_status'] === 'approved' ? 'success' : 'danger'; ?>">
										<?php echo ucfirst($agency['agency_status']); ?>
									</span>
								</div>
								<div class="col-6">
									<strong>Date:</strong><br>
									<span class="text-muted"><?php echo date('M j, Y', strtotime($agency['approved_at'])); ?></span>
								</div>
							</div>
							<?php if ($agency['approved_by_name']): ?>
							<div class="mt-2">
								<strong>Approved by:</strong> <?php echo sanitize($agency['approved_by_name']); ?>
							</div>
							<?php endif; ?>
						</div>
						<?php endif; ?>
						
						<!-- Action Buttons -->
						<?php if ($agency['agency_status'] === 'pending'): ?>
						<div class="border-top pt-3">
							<div class="d-flex gap-2">
								<button type="button" class="btn btn-outline-success btn-sm flex-fill" data-bs-toggle="modal" data-bs-target="#approveAgencyModal<?php echo $agency['id']; ?>">
									<i class="bi bi-check-circle me-1"></i>Approve
								</button>
								<button type="button" class="btn btn-outline-danger btn-sm flex-fill" data-bs-toggle="modal" data-bs-target="#rejectAgencyModal<?php echo $agency['id']; ?>">
									<i class="bi bi-x-circle me-1"></i>Reject
								</button>
							</div>
						</div>
						<?php else: ?>
						<div class="border-top pt-3">
							<div class="text-center">
								<small class="text-muted">
									<?php if ($agency['agency_status'] === 'approved'): ?>
										<i class="bi bi-check-circle text-success me-1"></i>Agency Approved
									<?php else: ?>
										<i class="bi bi-x-circle text-danger me-1"></i>Agency Rejected
									<?php endif; ?>
									on <?php echo date('M j, Y', strtotime($agency['approved_at'])); ?>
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

<!-- Approval/Rejection Modals -->
<?php if (!empty($agencies)): ?>
	<?php foreach ($agencies as $agency): ?>
		<?php if ($agency['agency_status'] === 'pending'): ?>
		<!-- Approve Modal -->
		<div class="modal fade" id="approveAgencyModal<?php echo $agency['id']; ?>" tabindex="-1" aria-labelledby="approveAgencyModalLabel<?php echo $agency['id']; ?>" aria-hidden="true">
			<div class="modal-dialog">
				<div class="modal-content">
					<div class="modal-header bg-success text-white">
						<h5 class="modal-title" id="approveAgencyModalLabel<?php echo $agency['id']; ?>">
							<i class="bi bi-check-circle me-2"></i>Approve Agency
						</h5>
						<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<form method="post">
						<div class="modal-body">
							<?php echo csrf_field(); ?>
							<input type="hidden" name="agency_id" value="<?php echo (int)$agency['id']; ?>">
							<input type="hidden" name="action" value="approve">
							
							<div class="alert alert-info">
								<h6 class="alert-heading">Agency Details</h6>
								<p class="mb-1"><strong>Name:</strong> <?php echo sanitize($agency['name']); ?></p>
								<p class="mb-1"><strong>Email:</strong> <?php echo sanitize($agency['email']); ?></p>
								<p class="mb-0"><strong>Registered:</strong> <?php echo date('M j, Y', strtotime($agency['created_at'])); ?></p>
							</div>
							

							
							<div class="alert alert-success">
								<i class="bi bi-info-circle me-2"></i>
								<strong>Note:</strong> This will approve the agency registration and allow them to login and access the platform.
							</div>
						</div>
						<div class="modal-footer">
							<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
							<button type="submit" class="btn btn-success">
								<i class="bi bi-check-circle me-2"></i>Approve Agency
							</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		
		<!-- Reject Modal -->
		<div class="modal fade" id="rejectAgencyModal<?php echo $agency['id']; ?>" tabindex="-1" aria-labelledby="rejectAgencyModalLabel<?php echo $agency['id']; ?>" aria-hidden="true">
			<div class="modal-dialog">
				<div class="modal-content">
					<div class="modal-header bg-danger text-white">
						<h5 class="modal-title" id="rejectAgencyModalLabel<?php echo $agency['id']; ?>">
							<i class="bi bi-x-circle me-2"></i>Reject Agency
						</h5>
						<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<form method="post">
						<div class="modal-body">
							<?php echo csrf_field(); ?>
							<input type="hidden" name="agency_id" value="<?php echo (int)$agency['id']; ?>">
							<input type="hidden" name="action" value="reject">
							
							<div class="alert alert-info">
								<h6 class="alert-heading">Agency Details</h6>
								<p class="mb-1"><strong>Name:</strong> <?php echo sanitize($agency['name']); ?></p>
								<p class="mb-1"><strong>Email:</strong> <?php echo sanitize($agency['email']); ?></p>
								<p class="mb-0"><strong>Registered:</strong> <?php echo date('M j, Y', strtotime($agency['created_at'])); ?></p>
							</div>
							

							
							<div class="alert alert-warning">
								<i class="bi bi-exclamation-triangle me-2"></i>
								<strong>Note:</strong> This will reject the agency registration. They will not be able to login until their application is reviewed again.
							</div>
						</div>
						<div class="modal-footer">
							<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
							<button type="submit" class="btn btn-danger">
								<i class="bi bi-x-circle me-2"></i>Reject Agency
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
