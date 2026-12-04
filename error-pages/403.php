<?php
/**
 * 403 Error Page - Access Forbidden
 */
require_once __DIR__ . '/../includes/init.php';

http_response_code(403);
$pageTitle = '403 - Access Forbidden - ' . APP_NAME;

include __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding: 4rem 0; text-align: center;">
    <div style="max-width: 600px; margin: 0 auto;">
        <div style="font-size: 6rem; color: #fbbf24; margin-bottom: 1rem;">
            <i class="fas fa-lock"></i>
        </div>
        <h1 style="font-size: 3rem; color: var(--dark-color); margin-bottom: 1rem;">403</h1>
        <h2 style="font-size: 1.5rem; color: #6b7280; margin-bottom: 1rem;">Access Forbidden</h2>
        <p style="color: #6b7280; line-height: 1.8; margin-bottom: 2rem;">
            You don't have permission to access this page. If you believe this is an error, please contact an administrator.
        </p>
        <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <a href="<?php echo APP_URL; ?>" class="btn btn-primary">
                <i class="fas fa-home"></i> Go to Home
            </a>
            <?php if (!isLoggedIn()): ?>
                <a href="<?php echo APP_URL; ?>/public/login.php" class="btn btn-outline">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
            <?php else: ?>
                <?php $dashboardUrl = getDashboardUrlForCurrentUser(); ?>
                <a href="<?php echo $dashboardUrl; ?>" class="btn btn-outline">
                    <i class="fas fa-tachometer-alt"></i> Go to Dashboard
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

