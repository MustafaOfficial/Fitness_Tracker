<?php
/**
 * Public Privacy Policy Page
 */
require_once __DIR__ . '/../includes/init.php';

$pageTitle = 'Privacy Policy - ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem; max-width: 900px;">
    <div class="card">
        <div class="card-header">
            <h1 class="card-title" style="margin: 0; font-size: 1.75rem;">
                <i class="fas fa-user-shield"></i> Privacy Policy
            </h1>
        </div>
        <div class="card-body" style="color: #4b5563; line-height: 1.8;">
            <p><strong>Effective Date:</strong> <?php echo date('F Y'); ?></p>

            <h3>1. Information We Collect</h3>
            <p>
                <?php echo e(APP_NAME); ?> collects account details you provide during registration (name, email address, and optional profile metrics such as date of birth, height, weight, and fitness goals) as well as workouts, meals, water intake, and routine feedback you choose to log.
            </p>

            <h3>2. How We Use Your Information</h3>
            <p>
                Your information is used solely to provide fitness tracking features, display personal progress charts, connect you with trainer routines and feedback responses, and maintain platform security.
            </p>

            <h3>3. Cookies &amp; Sessions</h3>
            <p>
                We use essential session cookies to keep you signed in securely while navigating the application. We do not use third-party advertising or tracking cookies.
            </p>

            <h3>4. Data Security &amp; Contact</h3>
            <p>
                Passwords are stored using strong one-way bcrypt hashing. If you have questions about your account data or wish to request updates or removal, please reach out via our <a href="<?php echo APP_URL; ?>/public/contact.php">Contact Us</a> page.
            </p>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
