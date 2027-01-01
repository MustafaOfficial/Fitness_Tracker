<?php
/**
 * Home Page - Personal Fitness Tracker
 */
require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Home - ' . APP_NAME;
?>

<?php include __DIR__ . '/includes/header.php'; ?>



<!-- Hero Section -->
<section class="hero" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 2rem 0; text-align: center;">
    <div class="container">
        <h1 style="font-size: 1.75rem; margin-bottom: 0.5rem; font-weight: 700;">
            <i class="fas fa-dumbbell" style="margin-right: 0.5rem;"></i>
            Welcome to <?php echo APP_NAME; ?>
        </h1>
        <p style="font-size: 1rem; margin-bottom: 0.5rem; opacity: 0.95; font-weight: 400;">
            Track Your Fitness Journey, Achieve Your Goals
        </p>
        <p style="font-size: 0.875rem; margin-bottom: 1rem; max-width: 700px; margin-left: auto; margin-right: auto; opacity: 0.9; line-height: 1.4;">
            Monitor your workouts, track your meals, follow professional routines, and get personalized feedback from certified trainers.
        </p>
        <?php if (!isLoggedIn()): ?>
            <div style="display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap;">
                <a href="<?php echo APP_URL; ?>/public/register.php" class="btn" style="background-color: #10b981; color: white; padding: 0.5rem 1.5rem; font-size: 0.875rem;">
                    <i class="fas fa-user-plus" style="margin-right: 0.5rem;"></i> Get Started Free
                </a>
                <a href="<?php echo APP_URL; ?>/public/login.php" class="btn" style="background-color: white; color: #667eea; padding: 0.5rem 1.5rem; font-size: 0.875rem;">
                    <i class="fas fa-sign-in-alt" style="margin-right: 0.5rem;"></i> Login
                </a>
            </div>
        <?php else: ?>
            <?php $dashboardUrl = getDashboardUrlForCurrentUser(); ?>
            <a href="<?php echo $dashboardUrl; ?>" class="btn" style="background-color: #10b981; color: white; padding: 0.5rem 1.5rem; font-size: 0.875rem;">
                <i class="fas fa-tachometer-alt" style="margin-right: 0.5rem;"></i> Go to Dashboard
            </a>
        <?php endif; ?>
    </div>
</section>

<!-- Features Section -->
<section style="padding: 0; background-color:rgb(253, 253, 253);">
        <!-- <h2 class="text-center" style="font-size: 1.25rem; margin-bottom: 0.5rem; color: var(--dark-color); font-weight: 700;">
            Everything You Need to Stay Fit
        </h2>
        <p class="text-center" style="font-size: 0.8rem; color: #6b7280; margin-bottom: 1rem;">
            Comprehensive tools and features to help you achieve your fitness goals
        </p> -->
        
        <div class="feature-cards-container">
            <!-- Feature 1 -->
            <div class="feature-card" >
                <div class="feature-icon icon-primary">
                    <i class="fas fa-running"></i>
                </div>
                <h3 class="feature-title">Track Activities</h3>
                <p class="feature-text">Log workouts, meals & water intake</p>
            </div>
            
            <!-- Feature 2 -->
            <div class="feature-card">
                <div class="feature-icon icon-secondary">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3 class="feature-title">View Progress</h3>
                <p class="feature-text">Interactive charts & statistics</p>
            </div>
            
            <!-- Feature 3 -->
            <div class="feature-card">
                <div class="feature-icon icon-warning">
                    <i class="fas fa-list-alt"></i>
                </div>
                <h3 class="feature-title">Follow Routines</h3>
                <p class="feature-text">Professional workout & diet plans</p>
            </div>
            
            <!-- Feature 4 -->
            <div class="feature-card">
                <div class="feature-icon icon-purple">
                    <i class="fas fa-user-friends"></i>
                </div>
                <h3 class="feature-title">Trainer Feedback</h3>
                <p class="feature-text">Personalized suggestions & tips</p>
            </div>
            
            <!-- Feature 5 -->
            <div class="feature-card">
                <div class="feature-icon icon-pink">
                    <i class="fas fa-lightbulb"></i>
                </div>
                <h3 class="feature-title">Fitness Tips</h3>
                <p class="feature-text">Expert advice & best practices</p>
            </div>
        </div>
</section>

<!-- How It Works Section -->
<section class="home-guide" style="background-color: white; padding: 1.5rem 0;"><!-- Scope compact mobile spacing to How It Works. -->
    <div class="container">
        <h2 class="text-center" style="font-size: 1.25rem; margin-bottom: 0.5rem; color: var(--dark-color); font-weight: 700;">
            How It Works
        </h2>
        <p class="text-center" style="font-size: 0.8rem; color: #6b7280; margin-bottom: 1rem;">
            Get started in just four simple steps
        </p>
        
        <div class="home-steps" style="display: flex; justify-content: center; gap: 2rem; flex-wrap: wrap;"><!-- Keep four steps balanced as two pairs on narrow screens. -->
            <div style="text-align: center;">
                <div style="width: 50px; height: 50px; background-color: var(--primary-color); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; font-weight: bold; margin: 0 auto 0.5rem; box-shadow: 0 2px 4px rgba(37, 99, 235, 0.3);">1</div>
                <h3 style="font-size: 0.9rem; margin-bottom: 0.25rem; font-weight: 600; color: var(--dark-color);">Sign Up</h3>
                <p style="color: #6b7280; font-size: 0.75rem;">Create free account</p>
            </div>
            
            <div style="text-align: center;">
                <div style="width: 50px; height: 50px; background-color: var(--secondary-color); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; font-weight: bold; margin: 0 auto 0.5rem; box-shadow: 0 2px 4px rgba(16, 185, 129, 0.3);">2</div>
                <h3 style="font-size: 0.9rem; margin-bottom: 0.25rem; font-weight: 600; color: var(--dark-color);">Set Goals</h3>
                <p style="color: #6b7280; font-size: 0.75rem;">Define your objectives</p>
            </div>
            
            <div style="text-align: center;">
                <div style="width: 50px; height: 50px; background-color: #f59e0b; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; font-weight: bold; margin: 0 auto 0.5rem; box-shadow: 0 2px 4px rgba(245, 158, 11, 0.3);">3</div>
                <h3 style="font-size: 0.9rem; margin-bottom: 0.25rem; font-weight: 600; color: var(--dark-color);">Track Progress</h3>
                <p style="color: #6b7280; font-size: 0.75rem;">Log your activities</p>
            </div>
            
            <div style="text-align: center;">
                <div style="width: 50px; height: 50px; background-color: #8b5cf6; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; font-weight: bold; margin: 0 auto 0.5rem; box-shadow: 0 2px 4px rgba(139, 92, 246, 0.3);">4</div>
                <h3 style="font-size: 0.9rem; margin-bottom: 0.25rem; font-weight: 600; color: var(--dark-color);">Achieve Goals</h3>
                <p style="color: #6b7280; font-size: 0.75rem;">Reach milestones</p>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<?php if (!isLoggedIn()): ?>
<section class="home-signup" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 1.5rem 0; text-align: center;"><!-- Target the guest invitation independently of the signed-in dashboard link. -->
    <div class="container" style="display: flex; align-items: center; justify-content: center; gap: 2rem; flex-wrap: wrap;">
        <div>
            <h2 style="font-size: 1.25rem; margin-bottom: 0.25rem; font-weight: 700;">Ready to Transform Your Fitness?</h2>
            <p style="font-size: 0.85rem; opacity: 0.95;">Join thousands achieving their fitness goals</p>
        </div>
        <a href="<?php echo APP_URL; ?>/public/register.php" class="btn" style="background-color: white; color: #10b981; padding: 0.5rem 1.5rem; font-size: 0.875rem; font-weight: 600; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <i class="fas fa-rocket" style="margin-right: 0.5rem;"></i> Start Your Journey
        </a>
    </div>
</section>
<?php endif; ?>

<!-- Statistics Section -->
<!-- <section style="padding: 1rem 0; background-color: #f9fafb;">
    <div class="container">
        <div style="display: flex; justify-content: center; gap: 3rem; flex-wrap: wrap; text-align: center;">
            <div>
                <div style="font-size: 1.75rem; font-weight: 800; color: var(--primary-color); margin-bottom: 0.25rem;">1000+</div>
                <p style="font-size: 0.75rem; color: #6b7280; font-weight: 500;">Active Users</p>
            </div>
            <div>
                <div style="font-size: 1.75rem; font-weight: 800; color: var(--secondary-color); margin-bottom: 0.25rem;">500+</div>
                <p style="font-size: 0.75rem; color: #6b7280; font-weight: 500;">Workout Routines</p>
            </div>
            <div>
                <div style="font-size: 1.75rem; font-weight: 800; color: #f59e0b; margin-bottom: 0.25rem;">50+</div>
                <p style="font-size: 0.75rem; color: #6b7280; font-weight: 500;">Certified Trainers</p>
            </div>
            <div>
                <div style="font-size: 1.75rem; font-weight: 800; color: #8b5cf6; margin-bottom: 0.25rem;">10K+</div>
                <p style="font-size: 0.75rem; color: #6b7280; font-weight: 500;">Activities Logged</p>
            </div>
        </div>
    </div>
</section> -->

<?php include __DIR__ . '/includes/footer.php'; ?>

