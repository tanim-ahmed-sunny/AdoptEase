<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$conn = db_connect();
$stmt = db_query($conn, 'SELECT * FROM children WHERE id = ? LIMIT 1', 'i', [$id]);
$res = $stmt->get_result();
$child = $res->fetch_assoc();
$stmt->close();
$conn->close();

if (!$child) { 
	echo '<div class="container py-5"><div class="alert alert-danger">Child not found.</div></div>'; 
	require_once __DIR__ . '/includes/footer.php'; 
	exit; 
}
?>

<div class="container py-4">
	<div class="row g-4">
		<div class="col-md-5">
			<div class="card shadow-sm">
				<?php if (!empty($child['photo'])): ?>
					<img src="<?php echo base_url('uploads/photos/' . $child['photo']); ?>" class="card-img-top" alt="<?php echo sanitize($child['name']); ?>">
				<?php else: ?>
					<img src="https://images.unsplash.com/photo-1503454537195-1dcabb73ffb9?q=80&w=800" class="card-img-top" alt="Child">
				<?php endif; ?>
			</div>
		</div>
		<div class="col-md-7">
			<h1 class="h3 mb-1"><?php echo sanitize($child['name']); ?>, <?php echo (int)$child['age']; ?></h1>
			<div class="text-muted mb-3"><?php echo sanitize(ucfirst($child['gender'])); ?> • <?php echo sanitize($child['location']); ?> • <span class="text-capitalize"><?php echo sanitize($child['status']); ?></span></div>
			<p><?php echo nl2br(sanitize($child['background'] ?? '')); ?></p>
			<?php 
			$user = auth_user();
			if ($child['status'] === 'available'): ?>
				<?php if ($user): ?>
					<a class="btn btn-primary" href="<?php echo base_url('apply.php?child_id=' . (int)$child['id']); ?>">Apply to Adopt</a>
				<?php else: ?>
					<div class="d-grid gap-2 child-auth-buttons">
						<a class="btn btn-primary" href="<?php echo base_url('login.php?redirect=apply&child_id=' . (int)$child['id']); ?>">Login to Apply</a>
						<a class="btn btn-outline-primary" href="<?php echo base_url('register.php?redirect=apply&child_id=' . (int)$child['id']); ?>">Register to Apply</a>
					</div>
					<small class="text-muted d-block mt-2">You need to be logged in to submit an adoption application.</small>
				<?php endif; ?>
			<?php elseif ($child['status'] === 'adopted'): ?>
				<div class="alert alert-success">
					<h6 class="alert-heading">🎉 This child has been adopted!</h6>
					<p class="mb-0">We're happy to share that this child has found their forever home. Thank you for your interest in adoption!</p>
				</div>
			<?php elseif ($child['status'] === 'matched'): ?>
				<div class="alert alert-warning">
					<h6 class="alert-heading">⏳ This child is currently matched</h6>
					<p class="mb-0">This child is currently in the process of being matched with a family. Please check back later or explore other available children.</p>
				</div>
			<?php else: ?>
				<div class="alert alert-secondary">This child is currently <?php echo sanitize($child['status']); ?>.</div>
			<?php endif; ?>
			<a class="btn btn-outline-secondary ms-2" href="<?php echo base_url('children.php'); ?>">Back to list</a>
		</div>
	</div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


