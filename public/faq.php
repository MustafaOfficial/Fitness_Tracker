<?php
/**
 * Public FAQ Page
 */
require_once __DIR__ . '/../includes/init.php';

$pageTitle = 'FAQ - ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem; max-width: 900px;">
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin-bottom: 0.5rem;">
            <i class="fas fa-question-circle"></i> Frequently Asked Questions
        </h1>
        <p style="color: #6b7280;">Common questions about using <?php echo e(APP_NAME); ?></p>
    </div>

    <div style="display: grid; gap: 1.25rem;">
        <div class="card">
            <div class="card-body">
                <h3 style="margin-top: 0; color: var(--dark-color);">How do I create an account?</h3>
                <p style="color: #6b7280; margin-bottom: 0;">
                    Visit the <a href="<?php echo APP_URL; ?>/public/register.php">Registration page</a>, fill in your basic details, accept the Terms of Service and Privacy Policy, and submit to start logging activities right away.
                </p>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h3 style="margin-top: 0; color: var(--dark-color);">How do I track workouts, meals, and water intake?</h3>
                <p style="color: #6b7280; margin-bottom: 0;">
                    Once logged in as a user, open the <strong>Activities</strong> page from the top navigation bar and switch between the Workout, Meal, and Water tabs. Your charts update automatically on the <strong>Progress</strong> page.
                </p>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h3 style="margin-top: 0; color: var(--dark-color);">Can I follow workout routines and leave feedback?</h3>
                <p style="color: #6b7280; margin-bottom: 0;">
                    Yes. Browse all public plans on the <a href="<?php echo APP_URL; ?>/public/routines.php">Routines</a> page, open any routine to view its exercises, click <strong>Follow</strong>, and submit a rating and comment for the trainer.
                </p>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h3 style="margin-top: 0; color: var(--dark-color);">What should I do if I forget my password?</h3>
                <p style="color: #6b7280; margin-bottom: 0;">
                    Use the <a href="<?php echo APP_URL; ?>/public/forgot-password.php">Forgot Password</a> page or contact the site administrator via our <a href="<?php echo APP_URL; ?>/public/contact.php">Contact page</a> for assistance.
                </p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
