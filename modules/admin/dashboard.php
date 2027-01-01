<?php
/**
 * Admin Dashboard
 * Main control panel for administrators
 */
require_once __DIR__ . '/../../includes/init.php';

// Require admin authentication
requireRole('admin');

$pageTitle = 'Admin Dashboard - ' . APP_NAME;

// Get statistics
$db = Database::getInstance();

// Total users
$totalUsers = (int)($db->selectOne("SELECT COUNT(*) as count FROM users WHERE role = 'user'")['count'] ?? 0);

// Total trainers
$totalTrainers = (int)($db->selectOne("
    SELECT COUNT(*) as count 
    FROM users u
    LEFT JOIN trainers t ON u.user_id = t.user_id
    WHERE u.role = 'trainer'
")['count'] ?? 0);

// Total routines
$totalRoutines = (int)($db->selectOne("SELECT COUNT(*) as count FROM workout_routines")['count'] ?? 0);

// Total tips
$totalTips = (int)($db->selectOne("SELECT COUNT(*) as count FROM fitness_tips")['count'] ?? 0);

// Recent users
$recentUsers = $db->select("
    SELECT user_id, email, CONCAT(first_name, ' ', last_name) as name, role, created_at 
    FROM users 
    WHERE role != 'admin'
    ORDER BY created_at DESC 
    LIMIT 5
") ?: [];

// Recent activities
$recentActivities = $db->select("
    SELECT a.*, CONCAT(u.first_name, ' ', u.last_name) as user_name
    FROM activity_logs a
    LEFT JOIN users u ON a.user_id = u.user_id
    ORDER BY a.created_at DESC
    LIMIT 10
") ?: [];

include __DIR__ . '/../../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
    <!-- Page Header -->
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin-bottom: 0.5rem;">
            <i class="fas fa-tachometer-alt"></i> Admin Dashboard
        </h1>
        <p style="color: #6b7280;">Welcome back, <?php echo sanitize($_SESSION['user_name']); ?>!</p>
    </div>
    
    <!-- Statistics Cards -->
    <!-- Scope the phone layout to the four totals so the wider dashboard panels keep their existing grid. -->
    <div class="dashboard-stats" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 3rem;">
        <!-- Total Users -->
        <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <p style="opacity: 0.9; margin-bottom: 0.5rem;">Total Users</p>
                    <h2 style="font-size: 2.5rem; margin: 0;"><?php echo $totalUsers; ?></h2>
                </div>
                <div style="font-size: 3rem; opacity: 0.3;">
                    <i class="fas fa-users"></i>
                </div>
            </div>
            <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid rgba(255,255,255,0.2);">
                <a href="<?php echo APP_URL; ?>/modules/admin/users.php" style="color: white; text-decoration: none; font-size: 0.875rem;">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
        
        <!-- Total Trainers -->
        <div class="card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <p style="opacity: 0.9; margin-bottom: 0.5rem;">Total Trainers</p>
                    <h2 style="font-size: 2.5rem; margin: 0;"><?php echo $totalTrainers; ?></h2>
                </div>
                <div style="font-size: 3rem; opacity: 0.3;">
                    <i class="fas fa-user-tie"></i>
                </div>
            </div>
            <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid rgba(255,255,255,0.2);">
                <a href="<?php echo APP_URL; ?>/modules/admin/trainers.php" style="color: white; text-decoration: none; font-size: 0.875rem;">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
        
        <!-- Total Routines -->
        <div class="card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; border: none;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <p style="opacity: 0.9; margin-bottom: 0.5rem;">Workout Routines</p>
                    <h2 style="font-size: 2.5rem; margin: 0;"><?php echo $totalRoutines; ?></h2>
                </div>
                <div style="font-size: 3rem; opacity: 0.3;">
                    <i class="fas fa-list-alt"></i>
                </div>
            </div>
            <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid rgba(255,255,255,0.2);">
                <a href="<?php echo APP_URL; ?>/modules/admin/routines.php" style="color: white; text-decoration: none; font-size: 0.875rem; opacity: 0.8;">
                    Manage Routines <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
        
        <!-- Total Tips -->
        <div class="card" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white; border: none;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <p style="opacity: 0.9; margin-bottom: 0.5rem;">Fitness Tips</p>
                    <h2 style="font-size: 2.5rem; margin: 0;"><?php echo $totalTips; ?></h2>
                </div>
                <div style="font-size: 3rem; opacity: 0.3;">
                    <i class="fas fa-lightbulb"></i>
                </div>
            </div>
            <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid rgba(255,255,255,0.2);">
                <a href="<?php echo APP_URL; ?>/modules/admin/tips.php" style="color: white; text-decoration: none; font-size: 0.875rem;">
                    Manage Tips <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
    
    <!-- min(100%, 400px) prevents dashboard cards from overflowing narrow phones -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 400px), 1fr)); gap: 2rem;">
        <!-- Recent Users -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title" style="font-size: 1.25rem;">
                    <i class="fas fa-user-clock"></i> Recent Users
                </h3>
            </div>
            <div class="card-body">
                <?php if (empty($recentUsers)): ?>
                    <p style="color: #6b7280; text-align: center; padding: 2rem;">No users yet.</p>
                <?php else: ?>
                    <!-- table-cards: turns each row into a stacked card on phones (see responsive.css) -->
                    <table class="table table-cards">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Role</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentUsers as $user): ?>
                                <tr>
                                    <td data-label="Name" class="card-value-stack"><!-- Group the main value and its supporting text in card mode. -->
                                        <strong><?php echo sanitize($user['name']); ?></strong><br>
                                        <small style="color: #6b7280;"><?php echo sanitize($user['email']); ?></small>
                                    </td>
                                    <td data-label="Role">
                                        <span style="padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.875rem; background-color: <?php echo $user['role'] === 'trainer' ? '#10b981' : '#667eea'; ?>; color: white;">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td data-label="Joined" style="color: #6b7280; font-size: 0.875rem;">
                                        <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Recent Activities -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title" style="font-size: 1.25rem;">
                    <i class="fas fa-history"></i> Recent Activities
                </h3>
            </div>
            <div class="card-body">
                <?php if (empty($recentActivities)): ?>
                    <p style="color: #6b7280; text-align: center; padding: 2rem;">No activities yet.</p>
                <?php else: ?>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php foreach ($recentActivities as $activity): ?>
                            <div style="padding: 0.75rem 0; border-bottom: 1px solid #e5e7eb;">
                                <div style="display: flex; align-items: center; gap: 0.75rem;">
                                    <div style="width: 8px; height: 8px; background-color: #10b981; border-radius: 50%; flex-shrink: 0;"></div>
                                    <div style="flex: 1;">
                                        <p style="margin: 0; font-size: 0.875rem;">
                                            <strong><?php echo sanitize($activity['user_name'] ?? 'Unknown'); ?></strong>
                                            <?php echo sanitize($activity['action']); ?>
                                        </p>
                                        <?php if ($activity['details']): ?>
                                            <p style="margin: 0.25rem 0 0; font-size: 0.8125rem; color: #6b7280;">
                                                <?php echo sanitize($activity['details']); ?>
                                            </p>
                                        <?php endif; ?>
                                        <p style="margin: 0.25rem 0 0; font-size: 0.75rem; color: #9ca3af;">
                                            <?php echo date('M d, Y H:i', strtotime($activity['created_at'])); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="card" style="margin-top: 2rem;">
        <div class="card-header">
            <h3 class="card-title" style="font-size: 1.25rem;">
                <i class="fas fa-bolt"></i> Quick Actions
            </h3>
        </div>
        <div class="card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <a href="<?php echo APP_URL; ?>/modules/admin/users.php?action=add" class="btn btn-primary" style="text-align: center;">
                    <i class="fas fa-user-plus"></i> Add User
                </a>
                <a href="<?php echo APP_URL; ?>/modules/admin/trainers.php?action=add" class="btn btn-secondary" style="text-align: center;">
                    <i class="fas fa-user-tie"></i> Add Trainer
                </a>
                <a href="<?php echo APP_URL; ?>/modules/admin/tips.php?action=add" class="btn" style="background-color: #8b5cf6; color: white; text-align: center;">
                    <i class="fas fa-lightbulb"></i> Add Fitness Tip
                </a>
                <a href="<?php echo APP_URL; ?>/modules/admin/reports.php" class="btn btn-outline" style="text-align: center;">
                    <i class="fas fa-chart-bar"></i> System Reports
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
