<?php
/**
 * 404 Error Page - Page Not Found
 */
require_once __DIR__ . '/../includes/init.php';

http_response_code(404);
$pageTitle = '404 - Page Not Found - ' . APP_NAME;

include __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding: 4rem 0; text-align: center;">
    <div style="max-width: 600px; margin: 0 auto;">
        <div style="font-size: 6rem; color: #e5e7eb; margin-bottom: 1rem;">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <h1 style="font-size: 3rem; color: var(--dark-color); margin-bottom: 1rem;">404</h1>
        <h2 style="font-size: 1.5rem; color: #6b7280; margin-bottom: 1rem;">Page Not Found</h2>
        <p style="color: #6b7280; line-height: 1.8; margin-bottom: 2rem;">
            Sorry, the page you are looking for could not be found. It may have been moved, deleted, or the URL might be incorrect.
        </p>
        <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <a href="<?php echo APP_URL; ?>" class="btn btn-primary">
                <i class="fas fa-home"></i> Go to Home
            </a>
            <a href="javascript:history.back()" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Go Back
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

