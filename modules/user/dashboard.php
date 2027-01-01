<?php
/**
 * User Dashboard
 * Main dashboard for regular users
 */
require_once __DIR__ . '/../../includes/init.php';

// Require user authentication
requireRole('user');

$pageTitle = 'My Dashboard - ' . APP_NAME;
$userId = getCurrentUserId();

// Get user statistics
$db = Database::getInstance();

// Total workouts
$totalWorkouts = (int)($db->selectOne("SELECT COUNT(*) as count FROM workout_logs WHERE user_id = ?", [$userId])['count'] ?? 0);

// This week's workouts
$weekStart = date('Y-m-d', strtotime('monday this week'));
$weekWorkouts = (int)($db->selectOne("
    SELECT COUNT(*) as count 
    FROM workout_logs 
    WHERE user_id = ? AND workout_date >= ?
", [$userId, $weekStart])['count'] ?? 0);

// Total calories burned
$totalCalories = (int)($db->selectOne("
    SELECT COALESCE(SUM(calories_burned), 0) as total 
    FROM workout_logs 
    WHERE user_id = ?
", [$userId])['total'] ?? 0);

// Active routines
$activeRoutines = (int)($db->selectOne("
    SELECT COUNT(*) as count 
    FROM user_routines 
    WHERE user_id = ? AND is_active = TRUE
", [$userId])['count'] ?? 0);

// Get user info
$userInfo = $db->selectOne("
    SELECT first_name, last_name, weight, height, fitness_goal, created_at
    FROM users 
    WHERE user_id = ?
", [$userId]) ?: [];

// Recent workouts
$recentWorkouts = $db->select("
    SELECT wl.*, wr.title as routine_name
    FROM workout_logs wl
    LEFT JOIN workout_routines wr ON wl.routine_id = wr.routine_id
    WHERE wl.user_id = ?
    ORDER BY wl.workout_date DESC, wl.created_at DESC
    LIMIT 5
", [$userId]) ?: [];

// Followed routines
$followedRoutines = $db->select("
    SELECT ur.*, wr.routine_id, wr.title, wr.difficulty_level, wr.category, wr.duration_minutes
    FROM user_routines ur
    INNER JOIN workout_routines wr ON ur.routine_id = wr.routine_id
    WHERE ur.user_id = ? AND ur.is_active = TRUE
    ORDER BY ur.started_at DESC
    LIMIT 4
", [$userId]) ?: [];

include __DIR__ . '/../../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
    <!-- Page Header -->
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin-bottom: 0.5rem;">
            <i class="fas fa-tachometer-alt"></i> Welcome Back, <?php echo sanitize($userInfo['first_name'] ?? ($_SESSION['user_name'] ?? 'User')); ?>!
        </h1>
        <p style="color: #6b7280;">Let's continue your fitness journey today</p>
    </div>
    
    <!-- Statistics Cards -->
    <!-- Scope the phone layout to the four totals so the wider dashboard panels keep their existing grid. -->
    <div class="dashboard-stats" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; margin-bottom: 3rem;">
        <!-- Total Workouts -->
        <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <p style="opacity: 0.9; margin-bottom: 0.5rem; font-size: 0.875rem;">Total Workouts</p>
                    <h2 style="font-size: 2.5rem; margin: 0;"><?php echo $totalWorkouts; ?></h2>
                </div>
                <div style="font-size: 3rem; opacity: 0.3;">
                    <i class="fas fa-dumbbell"></i>
                </div>
            </div>
        </div>
        
        <!-- This Week -->
        <div class="card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <p style="opacity: 0.9; margin-bottom: 0.5rem; font-size: 0.875rem;">This Week</p>
                    <h2 style="font-size: 2.5rem; margin: 0;"><?php echo $weekWorkouts; ?></h2>
                </div>
                <div style="font-size: 3rem; opacity: 0.3;">
                    <i class="fas fa-calendar-week"></i>
                </div>
            </div>
        </div>
        
        <!-- Calories Burned -->
        <div class="card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; border: none;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <p style="opacity: 0.9; margin-bottom: 0.5rem; font-size: 0.875rem;">Calories Burned</p>
                    <h2 style="font-size: 2.5rem; margin: 0;"><?php echo number_format($totalCalories); ?></h2>
                </div>
                <div style="font-size: 3rem; opacity: 0.3;">
                    <i class="fas fa-fire"></i>
                </div>
            </div>
        </div>
        
        <!-- Active Routines -->
        <div class="card" style="background: linear-gradient(135deg, #ec4899 0%, #db2777 100%); color: white; border: none;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <p style="opacity: 0.9; margin-bottom: 0.5rem; font-size: 0.875rem;">Active Routines</p>
                    <h2 style="font-size: 2.5rem; margin: 0;"><?php echo $activeRoutines; ?></h2>
                </div>
                <div style="font-size: 3rem; opacity: 0.3;">
                    <i class="fas fa-list-check"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Main Content Grid -->
    <!-- min(100%, 400px) prevents dashboard cards from overflowing phones narrower than 400px -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 400px), 1fr)); gap: 2rem; margin-bottom: 2rem;">
        <!-- Recent Workouts -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title" style="font-size: 1.25rem;">
                    <i class="fas fa-running"></i> Recent Workouts
                </h3>
            </div>
            <div class="card-body">
                <?php if (empty($recentWorkouts)): ?>
                    <div style="text-align: center; padding: 2rem;">
                        <i class="fas fa-dumbbell" style="font-size: 3rem; color: #e5e7eb; margin-bottom: 1rem;"></i>
                        <p style="color: #6b7280; margin-bottom: 1rem;">No workouts logged yet</p>
                        <a href="<?php echo APP_URL; ?>/modules/user/activities.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Log Your First Workout
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentWorkouts as $workout): ?>
                        <div style="padding: 1rem; border-bottom: 1px solid #e5e7eb; display: flex; align-items: center; gap: 1rem;">
                            <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.25rem; flex-shrink: 0;">
                                <i class="fas fa-running"></i>
                            </div>
                            <div style="flex: 1;">
                                <h4 style="margin: 0 0 0.25rem; font-size: 1rem;">
                                    <?php echo sanitize($workout['workout_type']); ?>
                                </h4>
                                <p style="margin: 0; font-size: 0.875rem; color: #6b7280;">
                                    <?php echo $workout['duration_minutes']; ?> mins
                                    <?php if ($workout['calories_burned']): ?>
                                        • <?php echo $workout['calories_burned']; ?> cal
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div style="text-align: right; font-size: 0.875rem; color: #9ca3af;">
                                <?php echo date('M d', strtotime($workout['workout_date'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div style="padding-top: 1rem; text-align: center;">
                        <a href="<?php echo APP_URL; ?>/modules/user/activities.php" class="btn btn-outline btn-sm">
                            View All Workouts <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- My Routines -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title" style="font-size: 1.25rem;">
                    <i class="fas fa-list-check"></i> My Active Routines
                </h3>
            </div>
            <div class="card-body">
                <?php if (empty($followedRoutines)): ?>
                    <div style="text-align: center; padding: 2rem;">
                        <i class="fas fa-list-alt" style="font-size: 3rem; color: #e5e7eb; margin-bottom: 1rem;"></i>
                        <p style="color: #6b7280; margin-bottom: 1rem;">No active routines yet</p>
                        <a href="<?php echo APP_URL; ?>/modules/user/routines.php" class="btn btn-secondary btn-sm">
                            <i class="fas fa-search"></i> Browse Routines
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($followedRoutines as $routine): ?>
                        <div style="padding: 1rem; border-bottom: 1px solid #e5e7eb;">
                            <h4 style="margin: 0 0 0.5rem; font-size: 1rem;">
                                <?php echo sanitize($routine['title']); ?>
                            </h4>
                            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.5rem;">
                                <span style="padding: 0.25rem 0.5rem; background-color: #e0e7ff; color: #4338ca; border-radius: 4px; font-size: 0.75rem;">
                                    <?php echo ucfirst($routine['difficulty_level']); ?>
                                </span>
                                <span style="padding: 0.25rem 0.5rem; background-color: #dcfce7; color: #15803d; border-radius: 4px; font-size: 0.75rem;">
                                    <?php echo ucfirst($routine['category']); ?>
                                </span>
                                <span style="padding: 0.25rem 0.5rem; background-color: #fef3c7; color: #92400e; border-radius: 4px; font-size: 0.75rem;">
                                    <?php echo $routine['duration_minutes']; ?> mins
                                </span>
                            </div>
                            <div style="background-color: #f3f4f6; border-radius: 4px; height: 8px; margin-bottom: 0.5rem;">
                                <div style="background-color: #10b981; border-radius: 4px; height: 100%; width: <?php echo $routine['progress_percentage']; ?>%;"></div>
                            </div>
                            <p style="margin: 0; font-size: 0.875rem; color: #6b7280; margin-bottom: 0.75rem;">
                                Progress: <?php echo number_format($routine['progress_percentage'], 0); ?>%
                                • <?php echo $routine['total_workouts_completed']; ?> workouts completed
                            </p>
                            <a href="<?php echo APP_URL; ?>/modules/user/routine-details.php?id=<?php echo $routine['routine_id']; ?>" 
                               class="btn btn-primary btn-sm">
                                <i class="fas fa-eye"></i> View Details
                            </a>
                        </div>
                    <?php endforeach; ?>
                    <div style="padding-top: 1rem; text-align: center;">
                        <a href="<?php echo APP_URL; ?>/modules/user/routines.php" class="btn btn-outline btn-sm">
                            View All Routines <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title" style="font-size: 1.25rem;">
                <i class="fas fa-bolt"></i> Quick Actions
            </h3>
        </div>
        <div class="card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <a href="<?php echo APP_URL; ?>/modules/user/activities.php?action=log_workout" class="btn btn-primary" style="text-align: center;">
                    <i class="fas fa-plus-circle"></i> Log Workout
                </a>
                <a href="<?php echo APP_URL; ?>/modules/user/activities.php?action=log_meal" class="btn btn-secondary" style="text-align: center;">
                    <i class="fas fa-utensils"></i> Log Meal
                </a>
                <a href="<?php echo APP_URL; ?>/modules/user/routines.php" class="btn" style="background-color: #8b5cf6; color: white; text-align: center;">
                    <i class="fas fa-search"></i> Browse Routines
                </a>
                <a href="<?php echo APP_URL; ?>/modules/user/progress.php" class="btn" style="background-color: #f59e0b; color: white; text-align: center;">
                    <i class="fas fa-chart-line"></i> View Progress
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
