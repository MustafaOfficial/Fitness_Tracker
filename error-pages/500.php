<?php
/**
 * 500 Error Page - Server Error
 */
require_once __DIR__ . '/../includes/init.php';

http_response_code(500);
$pageTitle = '500 - Server Error - ' . APP_NAME;

include __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding: 4rem 0; text-align: center;">
    <div style="max-width: 600px; margin: 0 auto;">
        <div style="font-size: 6rem; color: #ef4444; margin-bottom: 1rem;">
            <i class="fas fa-server"></i>
        </div>
        <h1 style="font-size: 3rem; color: var(--dark-color); margin-bottom: 1rem;">500</h1>
        <h2 style="font-size: 1.5rem; color: #6b7280; margin-bottom: 1rem;">Server Error</h2>
        <p style="color: #6b7280; line-height: 1.8; margin-bottom: 2rem;">
            Something went wrong on our end. We're working to fix the issue. Please try again later or contact support if the problem persists.
        </p>
        <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <a href="<?php echo APP_URL; ?>" class="btn btn-primary">
                <i class="fas fa-home"></i> Go to Home
            </a>
            <a href="javascript:location.reload()" class="btn btn-outline">
                <i class="fas fa-redo"></i> Try Again
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

