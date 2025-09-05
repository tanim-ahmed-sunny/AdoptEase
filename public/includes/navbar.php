<?php require_once __DIR__ . '/../../lib/auth.php'; require_once __DIR__ . '/../../lib/helpers.php'; ?>
<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top">
	<div class="container">
		<a class="navbar-brand brand-logo" href="<?php echo base_url('index.php'); ?>">AdoptEase</a>
		<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarsExample" aria-controls="navbarsExample" aria-expanded="false" aria-label="Toggle navigation">
			<span class="navbar-toggler-icon"></span>
		</button>
		<div class="collapse navbar-collapse" id="navbarsExample">
			<ul class="navbar-nav me-auto mb-2 mb-lg-0">
				<!-- <li class="nav-item">
					<a class="nav-link" href="<?php echo base_url('index.php'); ?>">Home</a>
				</li> -->
				<li class="nav-item">
					<a class="nav-link" href="<?php echo base_url('children.php'); ?>">Children</a>
				</li>
				<li class="nav-item">
					<a class="nav-link" href="<?php echo base_url('contact.php'); ?>">Contact Us</a>
				</li>
			</ul>
			<ul class="navbar-nav ms-auto">
				<?php $user = auth_user(); if ($user): ?>
					<?php if ($user['role'] === 'admin'): ?>
					<li class="nav-item"><a class="nav-link" href="<?php echo base_url('admin/index.php'); ?>">Admin</a></li>
					<?php endif; ?>

					<li class="nav-item"><a class="nav-link" href="<?php echo base_url('profile.php'); ?>" title="Click to view/edit your profile">Hello, <?php echo sanitize($user['name']); ?></a></li>
					<li class="nav-item"><a class="btn btn-outline-secondary" href="<?php echo base_url('logout.php'); ?>">Logout</a></li>
				<?php else: ?>
					<li class="nav-item"><a class="nav-link" href="<?php echo base_url('login.php'); ?>">Login</a></li>
					<li class="nav-item"><a class="btn btn-primary ms-2" href="<?php echo base_url('register.php'); ?>">Register</a></li>
					<li class="nav-item"><a class="btn btn-outline-primary ms-2" href="<?php echo base_url('register_agency.php'); ?>">Register Agency</a></li>
				<?php endif; ?>
			</ul>
		</div>
	</div>
</nav>
