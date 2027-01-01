<?php
/**
 * Public Contact Page
 */
require_once __DIR__ . '/../includes/init.php';

$pageTitle = 'Contact Us - ' . APP_NAME;
$errors = [];
$formData = [
    'name'    => '',
    'email'   => '',
    'subject' => '',
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['name'] = cleanInput($_POST['name'] ?? '');
    $formData['email'] = cleanInput($_POST['email'] ?? '');
    $formData['subject'] = cleanInput($_POST['subject'] ?? '');
    $formData['message'] = cleanInput($_POST['message'] ?? '');

    if ($formData['name'] === '') {
        $errors[] = 'Your name is required.';
    }
    if ($formData['email'] === '' || !isValidEmail($formData['email'])) {
        $errors[] = 'A valid email address is required.';
    }
    if ($formData['subject'] === '') {
        $errors[] = 'Subject is required.';
    }
    if ($formData['message'] === '') {
        $errors[] = 'Message is required.';
    }

    if (empty($errors)) {
        if (isLoggedIn()) {
            logActivity((int)getCurrentUserId(), 'contact_message', 'Submitted contact inquiry: ' . $formData['subject']);
        }
        setFlashMessage('success', 'Thank you for reaching out! Your message has been received.');
        redirect(APP_URL . '/public/contact.php');
    } else {
        setFlashMessage('error', implode('<br>', $errors));
    }
}

include __DIR__ . '/../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin-bottom: 0.5rem;">
            <i class="fas fa-envelope"></i> Contact Us
        </h1>
        <p style="color: #6b7280;">Have questions or need assistance? Get in touch with our team.</p>
    </div>

    <!-- min(100%, 300px) prevents overflow on narrow viewports -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 1fr)); gap: 2rem;">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title" style="margin: 0;"><i class="fas fa-paper-plane"></i> Send a Message</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-group">
                        <label class="form-label" for="name">Full Name *</label>
                        <input type="text" id="name" name="name" class="form-control"
                               value="<?php echo e($formData['name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="email">Email Address *</label>
                        <input type="email" id="email" name="email" class="form-control"
                               value="<?php echo e($formData['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="subject">Subject *</label>
                        <input type="text" id="subject" name="subject" class="form-control"
                               value="<?php echo e($formData['subject']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="message">Message *</label>
                        <textarea id="message" name="message" rows="5" class="form-control" required><?php echo e($formData['message']); ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title" style="margin: 0;"><i class="fas fa-address-book"></i> Contact Information</h2>
            </div>
            <div class="card-body" style="color: #4b5563; line-height: 1.8;">
                <p><i class="fas fa-envelope" style="color: var(--primary-color); margin-right: 0.5rem;"></i> <strong>Email:</strong> info@fitnesstracker.com</p>
                <p><i class="fas fa-phone" style="color: var(--primary-color); margin-right: 0.5rem;"></i> <strong>Phone:</strong> +92 300 1234567</p>
                <p><i class="fas fa-map-marker-alt" style="color: var(--primary-color); margin-right: 0.5rem;"></i> <strong>Location:</strong> Peshawar, Pakistan</p>
                <hr style="margin: 1.5rem 0; border: 0; border-top: 1px solid #e5e7eb;">
                <p style="margin: 0;">
                    Looking for quick answers? Check our <a href="<?php echo APP_URL; ?>/public/faq.php">Frequently Asked Questions</a>.
                </p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
