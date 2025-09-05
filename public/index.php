<?php require_once __DIR__ . '/includes/header.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<section class="hero">
	<div class="container">
		<div class="row align-items-center">
			<div class="col-lg-7">
				<h1 class="display-5 fw-bold">AdoptEase</h1>
				<p class="lead">Our mission is to connect loving families with children who need a home, with transparency, care, and support at every step.</p>
				<a class="btn btn-primary btn-lg" href="<?php echo base_url('children.php'); ?>">Explore Children</a>
			</div>
			<div class="col-lg-5 text-center">
				<img src="https://images.unsplash.com/photo-1503454537195-1dcabb73ffb9?q=80&w=800" alt="Children" class="img-fluid rounded shadow-sm">
			</div>
		</div>
	</div>
</section>

<section class="py-5 procedure-section">
	<div class="container position-relative">
		<div class="row align-items-center">
			<div class="col-lg-6">
				<h2 class="h3 mb-4">Adoption Procedure in Bangladesh</h2>
				<p class="lead mb-4">Understanding the legal and procedural requirements for child adoption in Bangladesh is crucial for prospective parents. Our comprehensive guide outlines the step-by-step process to ensure a smooth adoption journey.</p>
				<div class="row g-3">
					<div class="col-md-6">
						<div class="d-flex align-items-center mb-3 procedure-step">
							<div class="step-number text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
								<span class="fw-bold">1</span>
							</div>
							<span class="fw-semibold">Initial Consultation</span>
						</div>
						<div class="d-flex align-items-center mb-3 procedure-step">
							<div class="step-number text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
								<span class="fw-bold">2</span>
							</div>
							<span class="fw-semibold">Documentation</span>
						</div>
						<div class="d-flex align-items-center mb-3 procedure-step">
							<div class="step-number text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
								<span class="fw-bold">3</span>
							</div>
							<span class="fw-semibold">Home Study</span>
						</div>
					</div>
					<div class="col-md-6">
						<div class="d-flex align-items-center mb-3 procedure-step">
							<div class="step-number text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
								<span class="fw-bold">4</span>
							</div>
							<span class="fw-semibold">Matching</span>
						</div>
						<div class="d-flex align-items-center mb-3 procedure-step">
							<div class="step-number text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
								<span class="fw-bold">5</span>
							</div>
							<span class="fw-semibold">Legal Process</span>
						</div>
						<div class="d-flex align-items-center mb-3 procedure-step">
							<div class="step-number text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
								<span class="fw-bold">6</span>
							</div>
							<span class="fw-semibold">Finalization</span>
						</div>
					</div>
				</div>
				<a href="<?php echo base_url('children.php'); ?>" class="btn btn-outline-primary">Start Your Journey</a>
			</div>
			<div class="col-lg-6 text-center">
				<div class="procedure-image">
					<?php if (file_exists(__DIR__ . '/assets/images/apb.png')): ?>
						<img src="<?php echo base_url('assets/images/apb.png'); ?>" alt="Adoption Procedure in Bangladesh" class="img-fluid">
						<div class="shadow-overlay"></div>
					<?php else: ?>
						<div class="bg-light rounded p-5 text-center d-flex align-items-center justify-content-center" style="min-height: 300px;">
							<div>
								<div class="text-muted mb-3">
									<i class="bi bi-image" style="font-size: 4rem; opacity: 0.5;"></i>
								</div>
								<h6 class="text-muted">Adoption Procedure Diagram</h6>
								<p class="text-muted small mb-0">Place your apb.png file in the assets/images folder</p>
								<p class="text-muted small">This will show the adoption procedure for Bangladesh</p>
							</div>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</section>

<section class="py-5">
	<div class="container">
		<h2 class="h3 mb-4">Success Stories</h2>
		<div class="row g-4">
			<div class="col-md-4">
				<div class="card h-100 shadow-sm">
					<div class="card-body">
						<h5 class="card-title">Mr. Kamal</h5>
						<p class="card-text">“AdoptEase guided us with kindness. Our family is complete.”</p>
					</div>
				</div>
			</div>
			<div class="col-md-4">
				<div class="card h-100 shadow-sm">
					<div class="card-body">
						<h5 class="card-title">A New Beginning</h5>
						<p class="card-text">From first application to homecoming, the process was smooth and caring.</p>
					</div>
				</div>
			</div>
			<div class="col-md-4">
				<div class="card h-100 shadow-sm">
					<div class="card-body">
						<h5 class="card-title">Growing Together</h5>
						<p class="card-text">Support resources helped us prepare and thrive.</p>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


