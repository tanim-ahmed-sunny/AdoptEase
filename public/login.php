<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/csrf.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$errors = [];
$flash = flash_get('auth');
if (is_post()) {
	if (!csrf_verify()) { $errors[] = 'Invalid CSRF token'; }
	$email = trim($_POST['email'] ?? '');
	$password = $_POST['password'] ?? '';
	if ($email === '' || $password === '') { $errors[] = 'Email and password are required'; }
	if (!$errors) {
		[$ok, $msg] = auth_login($email, $password);
		if ($ok) { 
			// Check if there's a redirect URL stored in session
			if (isset($_SESSION['intended_url'])) {
				$redirectUrl = $_SESSION['intended_url'];
				unset($_SESSION['intended_url']); // Clear the stored URL
				redirect($redirectUrl);
			} else {
				redirect('index.php'); 
			}
		}
		else { $errors[] = $msg; }
	}
}
?>

<div class="container py-4" style="max-width: 480px;">
	<h1 class="h3 mb-3">Login</h1>
	
	<?php if (isset($_GET['redirect']) && $_GET['redirect'] === 'apply'): ?>
		<div class="alert alert-info">
			<h6 class="alert-heading">🏠 Complete Your Adoption Application</h6>
			<p class="mb-0">Please login to continue with your adoption application. If you don't have an account, you can create one below.</p>
		</div>
	<?php endif; ?>
	
	<?php if ($flash): ?><div class="alert alert-<?php echo sanitize($flash['type']); ?> alert-dismissible"><?php echo sanitize($flash['message']); ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endif; ?>
	<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo '<li>'.sanitize($e).'</li>'; ?></ul></div><?php endif; ?>
	<form method="post" novalidate>
		<?php echo csrf_field(); ?>
		<div class="mb-3">
			<label class="form-label">Email</label>
			<input type="email" name="email" class="form-control" required value="<?php echo sanitize($_POST['email'] ?? ''); ?>">
		</div>
		<div class="mb-3">
			<label class="form-label">Password</label>
			<input type="password" name="password" class="form-control" required>
		</div>
		<div class="d-grid gap-2">
			<button class="btn btn-primary" type="submit">Login</button>
			<a class="btn btn-outline-secondary" href="<?php echo base_url('register.php'); ?>">Create account</a>
		</div>
	</form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


