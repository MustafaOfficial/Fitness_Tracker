<?php
/**
 * Trainer Dashboard
 * Main dashboard for fitness trainers
 */
require_once __DIR__ . '/../../includes/init.php';

// Require trainer authentication
requireRole('trainer');

$pageTitle = 'Trainer Dashboard - ' . APP_NAME;
$userId = getCurrentUserId();

// Get trainer info
$db = Database::getInstance();
$trainerInfo = $db->selectOne("
    SELECT t.*, u.first_name, u.last_name, u.email
    FROM trainers t
    INNER JOIN users u ON t.user_id = u.user_id
    WHERE t.user_id = ?
", [$userId]);

if (!$trainerInfo) {
    setFlashMessage('error', 'Trainer profile not found.');
    redirect(APP_URL . '/index.php');
}

$trainerId = (int)$trainerInfo['trainer_id'];

// Get statistics
$totalRoutines = (int)($db->selectOne("
    SELECT COUNT(*) as count 
    FROM workout_routines 
    WHERE creator_id = ?
", [$userId])['count'] ?? 0);

$totalFollowers = (int)($db->selectOne("
    SELECT COUNT(DISTINCT ur.user_id) as count
    FROM user_routines ur
    INNER JOIN workout_routines wr ON ur.routine_id = wr.routine_id
    WHERE wr.creator_id = ?
", [$userId])['count'] ?? 0);

$pendingFeedback = (int)($db->selectOne("
    SELECT COUNT(*) as count
    FROM user_feedback
    WHERE trainer_id = ? AND status = 'pending'
", [$trainerId])['count'] ?? 0);

$avgRating = $trainerInfo['rating'] ?? 0;
$totalReviews = $trainerInfo['total_reviews'] ?? 0;

// Recent feedback
$recentFeedback = $db->select("
    SELECT 
        uf.*,
        CONCAT(u.first_name, ' ', u.last_name) as user_name,
        wr.title as routine_title
    FROM user_feedback uf
    INNER JOIN users u ON uf.user_id = u.user_id
    INNER JOIN workout_routines wr ON uf.routine_id = wr.routine_id
    WHERE uf.trainer_id = ?
    ORDER BY uf.created_at DESC
    LIMIT 5
", [$trainerId]) ?: [];

// My routines
$myRoutines = $db->select("
    SELECT 
        wr.*,
        (SELECT COUNT(DISTINCT ur.user_id) FROM user_routines ur WHERE ur.routine_id = wr.routine_id) as followers
    FROM workout_routines wr
    WHERE wr.creator_id = ?
    ORDER BY wr.created_at DESC
    LIMIT 5
", [$userId]) ?: [];

include __DIR__ . '/../../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
    <!-- Page Header -->
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin-bottom: 0.5rem;">
            <i class="fas fa-user-tie"></i> Trainer Dashboard
        </h1>
        <p style="color: #6b7280;">Welcome back, <?php echo sanitize($trainerInfo['first_name'] . ' ' . $trainerInfo['last_name']); ?>!</p>
    </div>
    
    <!-- Statistics Cards -->
    <!-- Scope the phone layout to the four totals so the wider dashboard panels keep their existing grid. -->
    <div class="dashboard-stats" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; margin-bottom: 3rem;">
        <!-- My Routines -->
        <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <p style="opacity: 0.9; margin-bottom: 0.5rem; font-size: 0.875rem;">My Routines</p>
                    <h2 style="font-size: 2.5rem; margin: 0;"><?php echo $totalRoutines; ?></h2>
                </div>
                <div style="font-size: 3rem; opacity: 0.3;">
                    <i class="fas fa-list-alt"></i>
                </div>
            </div>
        </div>
        
        <!-- Total Followers -->
        <div class="card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <p style="opacity: 0.9; margin-bottom: 0.5rem; font-size: 0.875rem;">Total Followers</p>
                    <h2 style="font-size: 2.5rem; margin: 0;"><?php echo $totalFollowers; ?></h2>
                </div>
                <div style="font-size: 3rem; opacity: 0.3;">
                    <i class="fas fa-users"></i>
                </div>
            </div>
        </div>
        
        <!-- Pending Feedback -->
        <div class="card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; border: none;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <p style="opacity: 0.9; margin-bottom: 0.5rem; font-size: 0.875rem;">Pending Feedback</p>
                    <h2 style="font-size: 2.5rem; margin: 0;"><?php echo $pendingFeedback; ?></h2>
                </div>
                <div style="font-size: 3rem; opacity: 0.3;">
                    <i class="fas fa-comments"></i>
                </div>
            </div>
        </div>
        
        <!-- Average Rating -->
        <div class="card" style="background: linear-gradient(135deg, #ec4899 0%, #db2777 100%); color: white; border: none;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <p style="opacity: 0.9; margin-bottom: 0.5rem; font-size: 0.875rem;">Average Rating</p>
                    <h2 style="font-size: 2.5rem; margin: 0;">
                        <?php echo number_format($avgRating, 1); ?>
                        <span style="font-size: 1rem;">/ 5.0</span>
                    </h2>
                    <p style="opacity: 0.8; margin: 0.5rem 0 0; font-size: 0.75rem;"><?php echo $totalReviews; ?> reviews</p>
                </div>
                <div style="font-size: 3rem; opacity: 0.3;">
                    <i class="fas fa-star"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Main Content Grid -->
    <!-- min(100%, 400px) prevents dashboard cards from overflowing narrow phones -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 400px), 1fr)); gap: 2rem; margin-bottom: 2rem;">
        <!-- Recent Feedback -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title" style="font-size: 1.25rem;">
                    <i class="fas fa-comments"></i> Recent Feedback
                </h3>
            </div>
            <div class="card-body">
                <?php if (empty($recentFeedback)): ?>
                    <div style="text-align: center; padding: 2rem;">
                        <i class="fas fa-comments" style="font-size: 3rem; color: #e5e7eb; margin-bottom: 1rem;"></i>
                        <p style="color: #6b7280;">No feedback yet</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentFeedback as $feedback): ?>
                        <div style="padding: 1rem; border-bottom: 1px solid #e5e7eb;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
                                <div>
                                    <h4 style="margin: 0 0 0.25rem; font-size: 1rem;">
                                        <?php echo sanitize($feedback['user_name']); ?>
                                    </h4>
                                    <p style="margin: 0; font-size: 0.875rem; color: #6b7280;">
                                        <?php echo sanitize($feedback['routine_title']); ?>
                                    </p>
                                </div>
                                <div style="display: flex; gap: 0.25rem;">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star" style="color: <?php echo $i <= $feedback['rating'] ? '#f59e0b' : '#e5e7eb'; ?>; font-size: 0.875rem;"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <?php if ($feedback['comment']): ?>
                                <p style="margin: 0.5rem 0; font-size: 0.875rem; color: #374151;">
                                    "<?php echo sanitize($feedback['comment']); ?>"
                                </p>
                            <?php endif; ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.5rem;">
                                <span style="padding: 0.25rem 0.5rem; background-color: <?php 
                                    echo $feedback['status'] === 'replied' ? '#dcfce7' : 
                                        ($feedback['status'] === 'reviewed' ? '#dbeafe' : '#fef3c7'); 
                                ?>; color: <?php 
                                    echo $feedback['status'] === 'replied' ? '#15803d' : 
                                        ($feedback['status'] === 'reviewed' ? '#1e40af' : '#92400e'); 
                                ?>; border-radius: 4px; font-size: 0.75rem;">
                                    <?php echo ucfirst($feedback['status']); ?>
                                </span>
                                <span style="font-size: 0.75rem; color: #9ca3af;">
                                    <?php echo date('M d, Y', strtotime($feedback['created_at'])); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div style="padding-top: 1rem; text-align: center;">
                        <a href="<?php echo APP_URL; ?>/modules/trainer/feedback.php" class="btn btn-outline btn-sm">
                            View All Feedback <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- My Routines -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title" style="font-size: 1.25rem;">
                    <i class="fas fa-list-check"></i> My Routines
                </h3>
            </div>
            <div class="card-body">
                <?php if (empty($myRoutines)): ?>
                    <div style="text-align: center; padding: 2rem;">
                        <i class="fas fa-list-alt" style="font-size: 3rem; color: #e5e7eb; margin-bottom: 1rem;"></i>
                        <p style="color: #6b7280; margin-bottom: 1rem;">No routines created yet</p>
                        <a href="<?php echo APP_URL; ?>/modules/trainer/routines.php?action=create" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Create Your First Routine
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($myRoutines as $routine): ?>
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
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <p style="margin: 0; font-size: 0.875rem; color: #6b7280;">
                                    <i class="fas fa-users"></i> <?php echo $routine['followers']; ?> followers
                                    • <i class="fas fa-eye"></i> <?php echo $routine['views']; ?> views
                                </p>
                                <span style="padding: 0.25rem 0.5rem; background-color: <?php echo $routine['status'] === 'active' ? '#dcfce7' : '#fef3c7'; ?>; color: <?php echo $routine['status'] === 'active' ? '#15803d' : '#92400e'; ?>; border-radius: 4px; font-size: 0.75rem;">
                                    <?php echo ucfirst($routine['status']); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div style="padding-top: 1rem; text-align: center;">
                        <a href="<?php echo APP_URL; ?>/modules/trainer/routines.php" class="btn btn-outline btn-sm">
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
                <a href="<?php echo APP_URL; ?>/modules/trainer/routines.php?action=create" class="btn btn-primary" style="text-align: center;">
                    <i class="fas fa-plus-circle"></i> Create Routine
                </a>
                <a href="<?php echo APP_URL; ?>/modules/trainer/routines.php" class="btn btn-secondary" style="text-align: center;">
                    <i class="fas fa-list"></i> My Routines
                </a>
                <a href="<?php echo APP_URL; ?>/modules/trainer/feedback.php" class="btn" style="background-color: #8b5cf6; color: white; text-align: center;">
                    <i class="fas fa-comments"></i> View Feedback
                </a>
                <a href="<?php echo APP_URL; ?>/modules/user/profile.php" class="btn" style="background-color: #f59e0b; color: white; text-align: center;">
                    <i class="fas fa-user"></i> Edit Profile
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
