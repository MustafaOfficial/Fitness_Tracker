<?php
/**
 * Forgot Password Page
 * Provides password reset guidance when SMTP email is not configured.
 */
require_once __DIR__ . '/../includes/init.php';

if (isLoggedIn()) {
    redirect(getDashboardUrlForCurrentUser());
}

$pageTitle = 'Forgot Password - ' . APP_NAME;
$email = '';
$submitted = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = cleanInput($_POST['email'] ?? '');
    if ($email === '' || !isValidEmail($email)) {
        $error = 'Please enter a valid email address.';
    } else {
        $submitted = true;
        $db = Database::getInstance();
        $user = $db->selectOne("SELECT user_id FROM users WHERE email = ? LIMIT 1", [$email]);
        if ($user) {
            logActivity((int)$user['user_id'], 'password_reset_request', 'User requested password reset assistance');
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 3rem; padding-bottom: 3rem; max-width: 600px;">
    <div class="card">
        <div class="card-header">
            <h1 class="card-title" style="margin: 0; font-size: 1.5rem;">
                <i class="fas fa-key"></i> Forgot Password
            </h1>
        </div>
        <div class="card-body">
            <?php if ($error): ?>
                <div class="alert alert-error" style="margin-bottom: 1.5rem;">
                    <span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span>
                    <span class="alert-message"><?php echo e($error); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($submitted): ?>
                <div class="alert alert-info" style="margin-bottom: 1.5rem;">
                    <span class="alert-icon"><i class="fas fa-info-circle"></i></span>
                    <span class="alert-message">
                        If an account matches <strong><?php echo e($email); ?></strong>, please contact the site administrator to reset your password (automated email delivery is disabled on this server).
                    </span>
                </div>
            <?php else: ?>
                <p style="color: #6b7280; line-height: 1.7; margin-bottom: 1.5rem;">
                    Enter the email address associated with your account to submit a password reset request.
                    Because automated SMTP email is not configured on this deployment, an administrator will assist with resetting your password.
                </p>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control"
                           placeholder="Enter your registered email"
                           value="<?php echo e($email); ?>" required>
                </div>

                <div style="display: flex; gap: 1rem; flex-wrap: wrap; margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Request Password Reset
                    </button>
                    <a href="<?php echo APP_URL; ?>/public/login.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Login
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
