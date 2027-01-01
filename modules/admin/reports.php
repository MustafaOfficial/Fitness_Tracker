<?php
/**
 * Admin - System Reports
 * View system usage statistics and reports
 */
require_once __DIR__ . '/../../includes/init.php';

// Require admin authentication
requireRole('admin');

$pageTitle = 'System Reports - ' . APP_NAME;
$db = Database::getInstance();

// User Statistics
$totalUsers = (int)($db->selectOne("SELECT COUNT(*) as count FROM users WHERE role = 'user'")['count'] ?? 0);
$activeUsers = (int)($db->selectOne("SELECT COUNT(*) as count FROM users WHERE role = 'user' AND status = 'active'")['count'] ?? 0);
$newUsersThisMonth = (int)($db->selectOne("
    SELECT COUNT(*) as count FROM users 
    WHERE role = 'user' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())
")['count'] ?? 0);

// Trainer Statistics
$totalTrainers = (int)($db->selectOne("SELECT COUNT(*) as count FROM users WHERE role = 'trainer'")['count'] ?? 0);
$activeTrainers = (int)($db->selectOne("SELECT COUNT(*) as count FROM users WHERE role = 'trainer' AND status = 'active'")['count'] ?? 0);

// Content Statistics
$totalRoutines = (int)($db->selectOne("SELECT COUNT(*) as count FROM workout_routines")['count'] ?? 0);
$activeRoutines = (int)($db->selectOne("SELECT COUNT(*) as count FROM workout_routines WHERE status = 'active'")['count'] ?? 0);
$totalTips = (int)($db->selectOne("SELECT COUNT(*) as count FROM fitness_tips")['count'] ?? 0);
$publishedTips = (int)($db->selectOne("SELECT COUNT(*) as count FROM fitness_tips WHERE status = 'published'")['count'] ?? 0);

// Activity Statistics
$totalWorkouts = (int)($db->selectOne("SELECT COUNT(*) as count FROM workout_logs")['count'] ?? 0);
$workoutsThisMonth = (int)($db->selectOne("
    SELECT COUNT(*) as count FROM workout_logs 
    WHERE MONTH(workout_date) = MONTH(CURRENT_DATE()) AND YEAR(workout_date) = YEAR(CURRENT_DATE())
")['count'] ?? 0);

$totalMeals = (int)($db->selectOne("SELECT COUNT(*) as count FROM meal_logs")['count'] ?? 0);
$mealsThisMonth = (int)($db->selectOne("
    SELECT COUNT(*) as count FROM meal_logs 
    WHERE MONTH(meal_date) = MONTH(CURRENT_DATE()) AND YEAR(meal_date) = YEAR(CURRENT_DATE())
")['count'] ?? 0);

// Feedback Statistics
$totalFeedback = (int)($db->selectOne("SELECT COUNT(*) as count FROM user_feedback")['count'] ?? 0);
$pendingFeedback = (int)($db->selectOne("SELECT COUNT(*) as count FROM user_feedback WHERE status = 'pending'")['count'] ?? 0);
$repliedFeedback = (int)($db->selectOne("SELECT COUNT(*) as count FROM user_feedback WHERE status = 'replied'")['count'] ?? 0);

// Most Active Users
$mostActiveUsers = $db->select("
    SELECT 
        u.user_id,
        CONCAT(u.first_name, ' ', u.last_name) as name,
        u.email,
        COUNT(wl.log_id) as workout_count,
        COALESCE(SUM(wl.calories_burned), 0) as total_calories
    FROM users u
    INNER JOIN workout_logs wl ON u.user_id = wl.user_id
    WHERE u.role = 'user'
    GROUP BY u.user_id, u.email, u.first_name, u.last_name
    ORDER BY workout_count DESC
    LIMIT 5
") ?: [];

// Most Popular Routines
$popularRoutines = $db->select("
    SELECT 
        wr.routine_id,
        wr.title,
        wr.category,
        wr.difficulty_level,
        wr.followers_count,
        wr.views,
        CONCAT(u.first_name, ' ', u.last_name) as creator_name
    FROM workout_routines wr
    LEFT JOIN users u ON wr.creator_id = u.user_id
    WHERE wr.status = 'active'
    ORDER BY wr.followers_count DESC, wr.views DESC
    LIMIT 5
") ?: [];

// Top Rated Trainers
$topTrainers = $db->select("
    SELECT 
        t.trainer_id,
        CONCAT(u.first_name, ' ', u.last_name) as name,
        t.specialization,
        t.rating,
        t.total_reviews,
        COUNT(DISTINCT wr.routine_id) as routine_count
    FROM trainers t
    INNER JOIN users u ON t.user_id = u.user_id
    LEFT JOIN workout_routines wr ON u.user_id = wr.creator_id
    WHERE u.status = 'active'
    GROUP BY t.trainer_id, u.first_name, u.last_name, t.specialization, t.rating, t.total_reviews
    ORDER BY t.rating DESC, t.total_reviews DESC
    LIMIT 5
") ?: [];

include __DIR__ . '/../../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
    <!-- flex-wrap-mobile: allows title and header buttons to wrap cleanly on phones -->
    <div class="flex-wrap-mobile" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin: 0;">
            <i class="fas fa-chart-bar"></i> System Reports
        </h1>
        <div class="flex-wrap-mobile" style="display: flex; gap: 1rem;">
            <a href="<?php echo APP_URL; ?>/modules/admin/logs.php" class="btn btn-outline">
                <i class="fas fa-file-alt"></i> View Logs & Feedback
            </a>
            <a href="<?php echo APP_URL; ?>/modules/admin/dashboard.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>
    
    <!-- Overview Statistics -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 3rem;">
        <!-- Users Card -->
        <div class="card">
            <h3 style="margin: 0 0 1rem; font-size: 1.125rem; color: var(--dark-color);">
                <i class="fas fa-users"></i> Users
            </h3>
            <div style="margin-bottom: 0.5rem;">
                <span style="font-size: 2rem; font-weight: 700; color: #667eea;"><?php echo $totalUsers; ?></span>
                <span style="color: #6b7280; font-size: 0.875rem;"> total</span>
            </div>
            <div style="color: #6b7280; font-size: 0.875rem;">
                <div><?php echo $activeUsers; ?> active users</div>
                <div><?php echo $newUsersThisMonth; ?> joined this month</div>
            </div>
        </div>
        
        <!-- Trainers Card -->
        <div class="card">
            <h3 style="margin: 0 0 1rem; font-size: 1.125rem; color: var(--dark-color);">
                <i class="fas fa-user-tie"></i> Trainers
            </h3>
            <div style="margin-bottom: 0.5rem;">
                <span style="font-size: 2rem; font-weight: 700; color: #10b981;"><?php echo $totalTrainers; ?></span>
                <span style="color: #6b7280; font-size: 0.875rem;"> total</span>
            </div>
            <div style="color: #6b7280; font-size: 0.875rem;">
                <div><?php echo $activeTrainers; ?> active trainers</div>
            </div>
        </div>
        
        <!-- Content Card -->
        <div class="card">
            <h3 style="margin: 0 0 1rem; font-size: 1.125rem; color: var(--dark-color);">
                <i class="fas fa-file-alt"></i> Content
            </h3>
            <div style="margin-bottom: 0.5rem;">
                <span style="font-size: 2rem; font-weight: 700; color: #f59e0b;"><?php echo $totalRoutines + $totalTips; ?></span>
                <span style="color: #6b7280; font-size: 0.875rem;"> items</span>
            </div>
            <div style="color: #6b7280; font-size: 0.875rem;">
                <div><?php echo $activeRoutines; ?> routines</div>
                <div><?php echo $publishedTips; ?> tips published</div>
            </div>
        </div>
        
        <!-- Activity Card -->
        <div class="card">
            <h3 style="margin: 0 0 1rem; font-size: 1.125rem; color: var(--dark-color);">
                <i class="fas fa-running"></i> Activity
            </h3>
            <div style="margin-bottom: 0.5rem;">
                <span style="font-size: 2rem; font-weight: 700; color: #8b5cf6;"><?php echo $totalWorkouts; ?></span>
                <span style="color: #6b7280; font-size: 0.875rem;"> workouts</span>
            </div>
            <div style="color: #6b7280; font-size: 0.875rem;">
                <div><?php echo $workoutsThisMonth; ?> this month</div>
                <div><?php echo $totalMeals; ?> meals logged</div>
            </div>
        </div>
    </div>
    
    <!-- Detailed Reports -->
    <!-- min(100%, 400px) prevents report cards from overflowing narrow phones -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 400px), 1fr)); gap: 2rem;">
        
        <!-- Most Active Users -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-fire"></i> Most Active Users</h3>
            </div>
            <div class="card-body">
                <?php if (empty($mostActiveUsers)): ?>
                    <p style="text-align: center; color: #6b7280; padding: 2rem;">No data available.</p>
                <?php else: ?>
                    <?php foreach ($mostActiveUsers as $index => $user): ?>
                        <!-- flex-wrap-mobile: allows stats to wrap below user/trainer name on narrow phones -->
                        <div class="flex-wrap-mobile" style="padding: 1rem; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <div style="font-size: 1.5rem; font-weight: 700; color: #667eea; margin-right: 1rem; display: inline-block;">
                                    #<?php echo $index + 1; ?>
                                </div>
                                <div style="display: inline-block;">
                                    <strong><?php echo sanitize($user['name']); ?></strong>
                                    <br>
                                    <small style="color: #6b7280;"><?php echo sanitize($user['email']); ?></small>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-weight: 600; color: var(--dark-color);">
                                    <?php echo $user['workout_count']; ?> workouts
                                </div>
                                <small style="color: #6b7280;">
                                    <?php echo number_format($user['total_calories']); ?> cal
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Most Popular Routines -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-trophy"></i> Most Popular Routines</h3>
            </div>
            <div class="card-body">
                <?php if (empty($popularRoutines)): ?>
                    <p style="text-align: center; color: #6b7280; padding: 2rem;">No data available.</p>
                <?php else: ?>
                    <?php foreach ($popularRoutines as $index => $routine): ?>
                        <div style="padding: 1rem; border-bottom: 1px solid #e5e7eb;">
                            <div style="display: flex; align-items: start; gap: 1rem; margin-bottom: 0.5rem;">
                                <div style="font-size: 1.5rem; font-weight: 700; color: #10b981;">
                                    #<?php echo $index + 1; ?>
                                </div>
                                <div style="flex: 1;">
                                    <strong><?php echo sanitize($routine['title']); ?></strong>
                                    <br>
                                    <small style="color: #6b7280;">by <?php echo $routine['creator_name'] ? sanitize($routine['creator_name']) : 'Trainer No Longer Available'; ?></small>
                                </div>
                            </div>
                            <div style="display: flex; gap: 1rem; padding-left: 3rem;">
                                <span style="color: #6b7280; font-size: 0.875rem;">
                                    <i class="fas fa-users"></i> <?php echo $routine['followers_count']; ?> followers
                                </span>
                                <span style="color: #6b7280; font-size: 0.875rem;">
                                    <i class="fas fa-eye"></i> <?php echo $routine['views']; ?> views
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Top Rated Trainers -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-star"></i> Top Rated Trainers</h3>
            </div>
            <div class="card-body">
                <?php if (empty($topTrainers)): ?>
                    <p style="text-align: center; color: #6b7280; padding: 2rem;">No data available.</p>
                <?php else: ?>
                    <?php foreach ($topTrainers as $index => $trainer): ?>
                        <!-- flex-wrap-mobile: allows stats to wrap below user/trainer name on narrow phones -->
                        <div class="flex-wrap-mobile" style="padding: 1rem; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <div style="font-size: 1.5rem; font-weight: 700; color: #f59e0b; margin-right: 1rem; display: inline-block;">
                                    #<?php echo $index + 1; ?>
                                </div>
                                <div style="display: inline-block;">
                                    <strong><?php echo sanitize($trainer['name']); ?></strong>
                                    <br>
                                    <small style="color: #6b7280;"><?php echo sanitize($trainer['specialization'] ?? 'General'); ?></small>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-weight: 600; color: #f59e0b;">
                                    <i class="fas fa-star"></i> <?php echo number_format($trainer['rating'], 1); ?>
                                </div>
                                <small style="color: #6b7280;">
                                    <?php echo $trainer['total_reviews']; ?> reviews
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Feedback Statistics -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-comments"></i> Feedback Statistics</h3>
            </div>
            <div class="card-body">
                <div style="margin-bottom: 1.5rem;">
                    <div style="font-size: 2.5rem; font-weight: 700; color: var(--primary-color); margin-bottom: 0.5rem;">
                        <?php echo $totalFeedback; ?>
                    </div>
                    <div style="color: #6b7280;">Total Feedback Received</div>
                </div>
                
                <div style="margin-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span style="color: #6b7280;">Pending</span>
                        <span style="font-weight: 600;"><?php echo $pendingFeedback; ?></span>
                    </div>
                    <div style="background-color: #f3f4f6; border-radius: 4px; height: 8px;">
                        <div style="background-color: #f59e0b; border-radius: 4px; height: 100%; width: <?php echo $totalFeedback > 0 ? ($pendingFeedback / $totalFeedback * 100) : 0; ?>%;"></div>
                    </div>
                </div>
                
                <div style="margin-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span style="color: #6b7280;">Replied</span>
                        <span style="font-weight: 600;"><?php echo $repliedFeedback; ?></span>
                    </div>
                    <div style="background-color: #f3f4f6; border-radius: 4px; height: 8px;">
                        <div style="background-color: #10b981; border-radius: 4px; height: 100%; width: <?php echo $totalFeedback > 0 ? ($repliedFeedback / $totalFeedback * 100) : 0; ?>%;"></div>
                    </div>
                </div>
                
                <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #e5e7eb;">
                    <div style="color: #6b7280; font-size: 0.875rem;">
                        Response Rate: <strong style="color: #10b981;">
                            <?php echo $totalFeedback > 0 ? number_format(($repliedFeedback / $totalFeedback * 100), 1) : 0; ?>%
                        </strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
