<?php
/**
 * Public Terms of Service Page
 */
require_once __DIR__ . '/../includes/init.php';

$pageTitle = 'Terms of Service - ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem; max-width: 900px;">
    <div class="card">
        <div class="card-header">
            <h1 class="card-title" style="margin: 0; font-size: 1.75rem;">
                <i class="fas fa-file-contract"></i> Terms of Service
            </h1>
        </div>
        <div class="card-body" style="color: #4b5563; line-height: 1.8;">
            <p><strong>Effective Date:</strong> <?php echo date('F Y'); ?></p>

            <h3>1. Acceptance of Terms</h3>
            <p>
                By creating an account or using <?php echo e(APP_NAME); ?>, you agree to comply with these Terms of Service and our <a href="<?php echo APP_URL; ?>/public/privacy.php">Privacy Policy</a>.
            </p>

            <h3>2. Health &amp; Fitness Disclaimer</h3>
            <p>
                Workout routines, fitness tips, and trainer feedback provided on this platform are for informational and educational purposes only and do not substitute for professional medical advice. Consult a qualified healthcare provider before starting any new exercise or nutrition program.
            </p>

            <h3>3. Account Responsibility</h3>
            <p>
                You are responsible for maintaining the confidentiality of your login credentials and for all activities recorded under your account.
            </p>

            <h3>4. Acceptable Use</h3>
            <p>
                Users and trainers agree not to submit abusive feedback, misleading health content, or attempt unauthorized access to other accounts or system resources.
            </p>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
