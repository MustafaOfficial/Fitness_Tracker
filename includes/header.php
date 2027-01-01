<?php
if (!defined('APP_NAME')) {
    die('Direct access not permitted');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? APP_NAME; ?></title>

    <!--Linking CSS -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/responsive.css">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom page CSS -->
    <?php if (isset($customCSS)): ?>
        <link rel="stylesheet" href="<?php echo APP_URL . $customCSS; ?>">
    <?php endif; ?>
</head>

<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <a href="<?php echo APP_URL; ?>">
                    <i class="fas fa-dumbbell"></i>
                    <?php echo APP_NAME; ?>
                </a>
            </div>

            <button type="button" class="mobile-menu-toggle" aria-label="Toggle navigation menu" aria-controls="site-navigation" aria-expanded="false"><!-- Keep keyboard focus before the links opened by this button. -->
                <i class="fas fa-bars" aria-hidden="true"></i><!-- Let the button label describe both icon states. -->
            </button><!-- Use native Space and Enter activation for mobile navigation. -->
            <div class="nav-menu" id="site-navigation"><!-- Connect the collapsible panel to its controlling button. -->
                <?php if (isLoggedIn()): ?>
                    <!-- Logged in navigation -->
                    <?php if (hasRole('admin')): ?>
                        <a href="<?php echo APP_URL; ?>/modules/admin/dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                        <a href="<?php echo APP_URL; ?>/modules/admin/users.php">
                            <i class="fas fa-users"></i> Users
                        </a>
                        <a href="<?php echo APP_URL; ?>/modules/admin/trainers.php">
                            <i class="fas fa-user-tie"></i> Trainers
                        </a>
                        <a href="<?php echo APP_URL; ?>/modules/admin/reports.php">
                            <i class="fas fa-chart-bar"></i> Reports
                        </a>
                        <a href="<?php echo APP_URL; ?>/modules/admin/logs.php">
                            <i class="fas fa-file-alt"></i> Logs
                        </a>
                        <a href="<?php echo APP_URL; ?>/modules/admin/routines.php">
                            <i class="fas fa-list"></i> Routines
                        </a>
                        <a href="<?php echo APP_URL; ?>/modules/admin/tips.php">
                            <i class="fas fa-lightbulb"></i> Tips
                        </a>
                    <?php elseif (hasRole('trainer')): ?>
                        <a href="<?php echo APP_URL; ?>/modules/trainer/dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                        <a href="<?php echo APP_URL; ?>/modules/trainer/routines.php">
                            <i class="fas fa-list"></i> My Routines
                        </a>
                        <a href="<?php echo APP_URL; ?>/modules/trainer/feedback.php">
                            <i class="fas fa-comments"></i> Feedback
                        </a>
                        <a href="<?php echo APP_URL; ?>/public/routines.php">
                            <i class="fas fa-list"></i> Routines
                        </a>
                        <a href="<?php echo APP_URL; ?>/public/tips.php">
                            <i class="fas fa-lightbulb"></i> Tips
                        </a>
                    <?php elseif (hasRole('user')): ?>
                        <a href="<?php echo APP_URL; ?>/modules/user/dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                        <a href="<?php echo APP_URL; ?>/modules/user/activities.php">
                            <i class="fas fa-running"></i> Activities
                        </a>
                        <a href="<?php echo APP_URL; ?>/public/routines.php">
                            <i class="fas fa-list"></i> Routines
                        </a>
                        <a href="<?php echo APP_URL; ?>/modules/user/progress.php">
                            <i class="fas fa-chart-line"></i> Progress
                        </a>
                        <a href="<?php echo APP_URL; ?>/public/tips.php">
                            <i class="fas fa-lightbulb"></i> Tips
                        </a>
                    <?php endif; ?>

                    <?php
                    $roleClass = '';
                    if (hasRole('admin')) {
                        $roleClass = 'role-admin';
                    } elseif (hasRole('trainer')) {
                        $roleClass = 'role-trainer';
                    } elseif (hasRole('user')) {
                        $roleClass = 'role-user';
                    }
                    ?>
                    <div class="user-dropdown">
                        <a href="#" class="user-menu-toggle <?php echo $roleClass; ?>">
                            <i class="fas fa-user-circle"></i>
                            <?php echo sanitize($_SESSION['user_name'] ?? 'User'); ?>
                            <i class="fas fa-chevron-down"></i>
                        </a>
                        <div class="dropdown-menu">
                            <a href="<?php echo APP_URL; ?>/modules/user/profile.php">
                                <i class="fas fa-user"></i> My Profile
                            </a>
                            <hr>
                            <a href="<?php echo APP_URL; ?>/public/logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- Public navigation -->
                    <a href="<?php echo APP_URL; ?>">
                        <i class="fas fa-home"></i> Home
                    </a>
                    <a href="<?php echo APP_URL; ?>/public/tips.php">
                        <i class="fas fa-lightbulb"></i> Fitness Tips
                    </a>
                    <a href="<?php echo APP_URL; ?>/public/routines.php">
                        <i class="fas fa-list"></i> Routines
                    </a>
                    <a href="<?php echo APP_URL; ?>/public/about.php">
                        <i class="fas fa-info-circle"></i> About
                    </a>
                    <a href="<?php echo APP_URL; ?>/public/login.php" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                    <a href="<?php echo APP_URL; ?>/public/register.php" class="btn-register">
                        <i class="fas fa-user-plus"></i> Register
                    </a>
                <?php endif; ?>
            </div>

        </div><!-- Close the navbar container after both navigation controls. -->
    </nav>

    <!-- Flash Messages -->
    <?php
    $flash = getFlashMessage();
    if ($flash):
    ?>
        <div class="alert alert-<?php echo $flash['type']; ?>">
            <div class="container">
                <span class="alert-icon">
                    <?php if ($flash['type'] == 'success'): ?>
                        <i class="fas fa-check-circle"></i>
                    <?php elseif ($flash['type'] == 'error'): ?>
                        <i class="fas fa-exclamation-circle"></i>
                    <?php elseif ($flash['type'] == 'warning'): ?>
                        <i class="fas fa-exclamation-triangle"></i>
                    <?php else: ?>
                        <i class="fas fa-info-circle"></i>
                    <?php endif; ?>
                </span>
                <?php
                $flashLines = preg_split('/<br\s*\/?>|\r?\n/i', (string)$flash['message']);
                $safeFlashHtml = implode('<br>', array_map('e', $flashLines ?: []));
                ?>
                <span class="alert-message"><?php echo $safeFlashHtml; ?></span>
                <span class="alert-close">&times;</span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Content -->
    <main class="main-content">
