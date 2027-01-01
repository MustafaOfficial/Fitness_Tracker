<?php
/**
 * Public About Page
 * Information about the fitness tracker application
 */
require_once __DIR__ . '/../includes/init.php';

$pageTitle = 'About - ' . APP_NAME;

include __DIR__ . '/../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
    <!-- Hero Section -->
    <div style="text-align: center; margin-bottom: 4rem;">
        <h1 style="font-size: 3rem; color: var(--dark-color); margin-bottom: 1rem;">
            <i class="fas fa-dumbbell"></i> About <?php echo APP_NAME; ?>
        </h1>
        <p style="font-size: 1.25rem; color: #6b7280; max-width: 800px; margin: 0 auto;">
            Your comprehensive fitness tracking solution designed to help you achieve your health and wellness goals.
        </p>
    </div>
    
    <!-- Project Information -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-body">
            <h2 style="color: var(--dark-color); margin-bottom: 1rem;">
                <i class="fas fa-info-circle"></i> Project Information
            </h2>
            <p style="color: #6b7280; line-height: 1.8; margin-bottom: 1rem;">
                <?php echo APP_NAME; ?> is a modern fitness tracking platform that connects trainers with users, 
                enabling personalized workout routines, activity logging, and progress tracking. Our mission is to 
                make fitness accessible and trackable for everyone.
            </p>
            <p style="color: #6b7280; line-height: 1.8;">
                <strong>Group ID:</strong> F25PROJECT7E8A5<br>
                <strong>Version:</strong> 1.0<br>
                <strong>Platform:</strong> Web-based PHP Application
            </p>
        </div>
    </div>
    
    <!-- Features Overview -->
    <div style="margin-bottom: 2rem;">
        <h2 style="color: var(--dark-color); margin-bottom: 2rem; text-align: center;">
            <i class="fas fa-star"></i> Key Features
        </h2>
        
        <!-- min(100%, 300px) prevents overflow on narrow viewports -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 1fr)); gap: 1.5rem;">
            <!-- Feature 1 -->
            <div class="card">
                <div class="card-body">
                    <div style="font-size: 2.5rem; color: #667eea; margin-bottom: 1rem;">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <h3 style="color: var(--dark-color); margin-bottom: 0.5rem;">For Trainers</h3>
                    <p style="color: #6b7280; line-height: 1.6;">
                        Create and manage workout routines, respond to user feedback, and build your fitness community.
                    </p>
                    <ul style="color: #6b7280; margin-top: 1rem; padding-left: 1.5rem;">
                        <li>Create custom workout routines</li>
                        <li>Manage routine details and exercises</li>
                        <li>Respond to user feedback</li>
                        <li>Track routine popularity</li>
                    </ul>
                </div>
            </div>
            
            <!-- Feature 2 -->
            <div class="card">
                <div class="card-body">
                    <div style="font-size: 2.5rem; color: #f59e0b; margin-bottom: 1rem;">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3 style="color: var(--dark-color); margin-bottom: 0.5rem;">For Users</h3>
                    <p style="color: #6b7280; line-height: 1.6;">
                        Track your fitness journey with comprehensive logging and progress visualization.
                    </p>
                    <ul style="color: #6b7280; margin-top: 1rem; padding-left: 1.5rem;">
                        <li>Log workouts, meals, and water intake</li>
                        <li>Browse and follow trainer routines</li>
                        <li>View progress charts and statistics</li>
                        <li>Submit feedback and get trainer responses</li>
                    </ul>
                </div>
            </div>
            
            <!-- Feature 3 -->
            <div class="card">
                <div class="card-body">
                    <div style="font-size: 2.5rem; color: #10b981; margin-bottom: 1rem;">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3 style="color: var(--dark-color); margin-bottom: 0.5rem;">For Administrators</h3>
                    <p style="color: #6b7280; line-height: 1.6;">
                        Manage the platform with comprehensive admin tools and reporting.
                    </p>
                    <ul style="color: #6b7280; margin-top: 1rem; padding-left: 1.5rem;">
                        <li>Manage users and trainers</li>
                        <li>Create and manage fitness tips</li>
                        <li>View activity logs and feedback</li>
                        <li>Access system reports and statistics</li>
                    </ul>
                </div>
            </div>
            
            <!-- Feature 4 -->
            <div class="card">
                <div class="card-body">
                    <div style="font-size: 2.5rem; color: #8b5cf6; margin-bottom: 1rem;">
                        <i class="fas fa-globe"></i>
                    </div>
                    <h3 style="color: var(--dark-color); margin-bottom: 0.5rem;">Public Access</h3>
                    <p style="color: #6b7280; line-height: 1.6;">
                        Browse fitness tips and routines without registration to get started.
                    </p>
                    <ul style="color: #6b7280; margin-top: 1rem; padding-left: 1.5rem;">
                        <li>Browse fitness tips by category</li>
                        <li>View public workout routines</li>
                        <li>Search and filter content</li>
                        <li>No login required for browsing</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <!-- How It Works -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-body">
            <h2 style="color: var(--dark-color); margin-bottom: 1.5rem;">
                <i class="fas fa-cogs"></i> How It Works
            </h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem;">
                <div>
                    <div style="width: 50px; height: 50px; background: #667eea; color: white; border-radius: 50%; 
                                display: flex; align-items: center; justify-content: center; font-size: 1.5rem; 
                                font-weight: bold; margin-bottom: 1rem;">
                        1
                    </div>
                    <h4 style="color: var(--dark-color); margin-bottom: 0.5rem;">Register & Login</h4>
                    <p style="color: #6b7280; line-height: 1.6;">
                        Create your account as a user, trainer, or administrator to access platform features.
                    </p>
                </div>
                
                <div>
                    <div style="width: 50px; height: 50px; background: #f59e0b; color: white; border-radius: 50%; 
                                display: flex; align-items: center; justify-content: center; font-size: 1.5rem; 
                                font-weight: bold; margin-bottom: 1rem;">
                        2
                    </div>
                    <h4 style="color: var(--dark-color); margin-bottom: 0.5rem;">Explore Content</h4>
                    <p style="color: #6b7280; line-height: 1.6;">
                        Browse fitness tips and routines, or create your own routines if you're a trainer.
                    </p>
                </div>
                
                <div>
                    <div style="width: 50px; height: 50px; background: #10b981; color: white; border-radius: 50%; 
                                display: flex; align-items: center; justify-content: center; font-size: 1.5rem; 
                                font-weight: bold; margin-bottom: 1rem;">
                        3
                    </div>
                    <h4 style="color: var(--dark-color); margin-bottom: 0.5rem;">Track Progress</h4>
                    <p style="color: #6b7280; line-height: 1.6;">
                        Log your activities, follow routines, and visualize your progress with charts and statistics.
                    </p>
                </div>
                
                <div>
                    <div style="width: 50px; height: 50px; background: #8b5cf6; color: white; border-radius: 50%; 
                                display: flex; align-items: center; justify-content: center; font-size: 1.5rem; 
                                font-weight: bold; margin-bottom: 1rem;">
                        4
                    </div>
                    <h4 style="color: var(--dark-color); margin-bottom: 0.5rem;">Engage & Improve</h4>
                    <p style="color: #6b7280; line-height: 1.6;">
                        Provide feedback, receive trainer responses, and continuously improve your fitness journey.
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Contact Information -->
    <div class="card">
        <div class="card-body">
            <h2 style="color: var(--dark-color); margin-bottom: 1rem;">
                <i class="fas fa-envelope"></i> Get Started
            </h2>
            <p style="color: #6b7280; line-height: 1.8; margin-bottom: 1.5rem;">
                Ready to start your fitness journey? Register now to access all features and begin tracking your progress!
            </p>
            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <?php if (!isLoggedIn()): ?>
                    <a href="<?php echo APP_URL; ?>/public/register.php" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Register Now
                    </a>
                    <a href="<?php echo APP_URL; ?>/public/login.php" class="btn btn-outline">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                <?php else: ?>
                    <?php $dashboardUrl = getDashboardUrlForCurrentUser(); ?>
                    <a href="<?php echo $dashboardUrl; ?>" class="btn btn-primary">
                        <i class="fas fa-tachometer-alt"></i> Go to Dashboard
                    </a>
                <?php endif; ?>
                <a href="<?php echo APP_URL; ?>/public/tips.php" class="btn btn-outline">
                    <i class="fas fa-lightbulb"></i> View Tips
                </a>
                <a href="<?php echo APP_URL; ?>/public/routines.php" class="btn btn-outline">
                    <i class="fas fa-list"></i> Browse Routines
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

