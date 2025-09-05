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
	if ($name === '' || $email === '' || $password === '') { $errors[] = 'All fields are required'; }
	if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Invalid email'; }
	if ($password !== $confirm) { $errors[] = 'Passwords do not match'; }
	if (strlen($password) < 8) { $errors[] = 'Password must be at least 8 characters'; }
	if (!$errors) {
		[$ok, $msg] = auth_register($name, $email, $password);
		if ($ok) { 
			// Check if there's a redirect URL stored in session
			if (isset($_SESSION['intended_url'])) {
				$redirectUrl = $_SESSION['intended_url'];
				unset($_SESSION['intended_url']); // Clear the stored URL
				flash_set('auth', 'Registration successful. Please login to continue with your adoption application.', 'success'); 
				redirect('login.php?redirect=apply&child_id=' . (isset($_GET['child_id']) ? $_GET['child_id'] : ''));
			} else {
				flash_set('auth', 'Registration successful. Please login.', 'success'); 
				redirect('login.php'); 
			}
		}
		else { $errors[] = $msg; }
	}
}
?>

<div class="container py-4" style="max-width: 560px;">
	<h1 class="h3 mb-3">Create Account</h1>
	
	<?php if (isset($_GET['redirect']) && $_GET['redirect'] === 'apply'): ?>
		<div class="alert alert-info">
			<h6 class="alert-heading">🏠 Complete Your Adoption Application</h6>
			<p class="mb-0">Create an account to continue with your adoption application. After registration, you'll be redirected to login and then back to complete your application.</p>
		</div>
	<?php endif; ?>
	
	<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo '<li>'.sanitize($e).'</li>'; ?></ul></div><?php endif; ?>
	<form method="post" novalidate>
		<?php echo csrf_field(); ?>
		<div class="mb-3">
			<label class="form-label">Full Name</label>
			<input type="text" name="name" class="form-control" required value="<?php echo sanitize($_POST['name'] ?? ''); ?>">
		</div>
		<div class="mb-3">
			<label class="form-label">Email</label>
			<input type="email" name="email" class="form-control" required value="<?php echo sanitize($_POST['email'] ?? ''); ?>">
		</div>
		<div class="mb-3">
			<label class="form-label">Password</label>
			<input type="password" name="password" class="form-control" required>
			<div class="form-text">At least 8 characters</div>
		</div>
		<div class="mb-3">
			<label class="form-label">Confirm Password</label>
			<input type="password" name="confirm" class="form-control" required>
		</div>
		<div class="d-grid gap-2">
			<button class="btn btn-primary" type="submit">Register</button>
			<a class="btn btn-outline-secondary" href="<?php echo base_url('login.php'); ?>">Have an account? Login</a>
		</div>
	</form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


