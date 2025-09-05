<?php 
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../config/db.php';

$success_message = '';
$error_message = '';

if (is_post()) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Validation
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error_message = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } else {
        try {
            $conn = db_connect();
            $sql = "INSERT INTO contact_messages (name, email, phone, subject, message, created_at) VALUES (?, ?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            
            if (!$stmt) {
                throw new Exception('Prepare failed: ' . $conn->error);
            }
            
            $stmt->bind_param('sssss', $name, $email, $phone, $subject, $message);
            
            if ($stmt->execute()) {
                $success_message = 'Thank you for your message! We will get back to you soon.';
                // Clear form data on success
                $name = $email = $phone = $subject = $message = '';
            } else {
                throw new Exception('Execute failed: ' . $stmt->error);
            }
            
            $stmt->close();
            $conn->close();
        } catch (Exception $e) {
            $error_message = 'Sorry, there was an error sending your message. Please try again later.';
            // For debugging, you can uncomment the line below:
            // $error_message .= ' Error: ' . $e->getMessage();
        }
    }
}
?>

<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="text-center mb-5">
                    <h1 class="display-5 fw-bold">Contact Us</h1>
                    <p class="lead">We're here to help you on your adoption journey. Get in touch with us for any questions or support.</p>
                </div>

                <?php if ($success_message): ?>
                    <div class="alert alert-success" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <?php echo sanitize($success_message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error_message): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?php echo sanitize($error_message); ?>
                    </div>
                <?php endif; ?>

                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <form method="POST" action="">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" value="<?php echo sanitize($name ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo sanitize($email ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo sanitize($phone ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="subject" class="form-label">Subject <span class="text-danger">*</span></label>
                                    <select class="form-select" id="subject" name="subject" required>
                                        <option value="">Choose a subject...</option>
                                        <option value="General Inquiry" <?php echo ($subject ?? '') === 'General Inquiry' ? 'selected' : ''; ?>>General Inquiry</option>
                                        <option value="Adoption Process" <?php echo ($subject ?? '') === 'Adoption Process' ? 'selected' : ''; ?>>Adoption Process</option>
                                        <option value="Documentation Help" <?php echo ($subject ?? '') === 'Documentation Help' ? 'selected' : ''; ?>>Documentation Help</option>
                                        <option value="Agency Registration" <?php echo ($subject ?? '') === 'Agency Registration' ? 'selected' : ''; ?>>Agency Registration</option>
                                        <option value="Technical Support" <?php echo ($subject ?? '') === 'Technical Support' ? 'selected' : ''; ?>>Technical Support</option>
                                        <option value="Other" <?php echo ($subject ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="message" name="message" rows="5" placeholder="Please describe your inquiry in detail..." required><?php echo sanitize($message ?? ''); ?></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="bi bi-send me-2"></i>Send Message
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4 text-center">
                <div class="mb-3">
                    <i class="bi bi-geo-alt-fill text-primary" style="font-size: 2rem;"></i>
                </div>
                <h5>Our Office</h5>
                <p class="text-muted mb-0">
                    123 Adoption Street<br>
                    Dhaka 1000, Bangladesh
                </p>
            </div>
            <div class="col-md-4 text-center">
                <div class="mb-3">
                    <i class="bi bi-telephone-fill text-primary" style="font-size: 2rem;"></i>
                </div>
                <h5>Phone</h5>
                <p class="text-muted mb-0">
                    +880 1234 567890<br>
                    +880 9876 543210
                </p>
            </div>
            <div class="col-md-4 text-center">
                <div class="mb-3">
                    <i class="bi bi-envelope-fill text-primary" style="font-size: 2rem;"></i>
                </div>
                <h5>Email</h5>
                <p class="text-muted mb-0">
                    info@adoptease.com<br>
                    support@adoptease.com
                </p>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <h3 class="mb-4">Office Hours</h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-body">
                                <h6 class="card-title">Monday - Friday</h6>
                                <p class="card-text">9:00 AM - 6:00 PM</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-body">
                                <h6 class="card-title">Saturday - Sunday</h6>
                                <p class="card-text">10:00 AM - 4:00 PM</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <p class="text-muted">
                        <i class="bi bi-info-circle me-2"></i>
                        We typically respond to messages within 24 hours during business days.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
