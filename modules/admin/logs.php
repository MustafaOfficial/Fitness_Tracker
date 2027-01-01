<?php
/**
 * Admin - Logs Management
 * View activity logs and user feedback
 */
require_once __DIR__ . '/../../includes/init.php';

// Require admin authentication
requireRole('admin');

$pageTitle = 'View Logs & Feedback - ' . APP_NAME;
$db = Database::getInstance();

// Get filter
$filter = $_GET['view'] ?? 'logs';

// Get activity logs
$activityLogs = $db->select("
    SELECT a.*, CONCAT(u.first_name, ' ', u.last_name) as user_name, u.role
    FROM activity_logs a
    LEFT JOIN users u ON a.user_id = u.user_id
    ORDER BY a.created_at DESC
    LIMIT 50
");

// Get all feedback
$allFeedback = $db->select("
    SELECT 
        uf.*,
        CONCAT(u.first_name, ' ', u.last_name) as user_name,
        wr.title as routine_title,
        CONCAT(t_user.first_name, ' ', t_user.last_name) as trainer_name
    FROM user_feedback uf
    INNER JOIN users u ON uf.user_id = u.user_id
    INNER JOIN workout_routines wr ON uf.routine_id = wr.routine_id
    LEFT JOIN trainers t ON uf.trainer_id = t.trainer_id
    LEFT JOIN users t_user ON t.user_id = t_user.user_id
    ORDER BY uf.created_at DESC
");

include __DIR__ . '/../../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
    <!-- flex-wrap-mobile: allows title and header buttons to wrap cleanly on phones -->
    <div class="flex-wrap-mobile" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin: 0;">
            <i class="fas fa-file-alt"></i> View Logs & Feedback
        </h1>
        <div class="flex-wrap-mobile" style="display: flex; gap: 1rem;">
            <a href="<?php echo APP_URL; ?>/modules/admin/reports.php" class="btn btn-outline">
                <i class="fas fa-chart-bar"></i> System Reports
            </a>
            <a href="<?php echo APP_URL; ?>/modules/admin/dashboard.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>
    
    <!-- Tab Navigation -->
    <!-- Allow tabs to wrap cleanly on very narrow phones -->
    <div style="display: flex; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem; border-bottom: 2px solid #e5e7eb;">
        <a href="?view=logs" 
           style="padding: 1rem 1.5rem; text-decoration: none; color: <?php echo $filter === 'logs' ? 'var(--primary-color)' : '#6b7280'; ?>; 
                  border-bottom: 3px solid <?php echo $filter === 'logs' ? 'var(--primary-color)' : 'transparent'; ?>; 
                  margin-bottom: -2px; font-weight: 600;">
            <i class="fas fa-history"></i> Activity Logs
        </a>
        <a href="?view=feedback" 
           style="padding: 1rem 1.5rem; text-decoration: none; color: <?php echo $filter === 'feedback' ? 'var(--primary-color)' : '#6b7280'; ?>; 
                  border-bottom: 3px solid <?php echo $filter === 'feedback' ? 'var(--primary-color)' : 'transparent'; ?>; 
                  margin-bottom: -2px; font-weight: 600;">
            <i class="fas fa-comments"></i> User Feedback
        </a>
    </div>
    
    <?php if ($filter === 'logs'): ?>
        <!-- Activity Logs -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-history"></i> Recent Activity Logs (Last 50)</h3>
            </div>
            <div class="card-body">
                <?php if (empty($activityLogs)): ?>
                    <p style="text-align: center; color: #6b7280; padding: 2rem;">No activity logs found.</p>
                <?php else: ?>
                    <!-- table-cards: turns each row into a stacked card on phones (see responsive.css) -->
                    <table class="table table-cards">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Action</th>
                                <th>Details</th>
                                <th>IP Address</th>
                                <th>Date & Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activityLogs as $log): ?>
                                <tr>
                                    <td data-label="User">
                                        <strong><?php echo sanitize($log['user_name'] ?? 'System'); ?></strong>
                                    </td>
                                    <td data-label="Role">
                                        <?php if ($log['role']): ?>
                                            <span style="padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.875rem; 
                                                         background-color: <?php 
                                                            echo $log['role'] === 'admin' ? '#fef3c7' : 
                                                                ($log['role'] === 'trainer' ? '#10b981' : '#667eea'); 
                                                         ?>; 
                                                         color: <?php 
                                                            echo $log['role'] === 'admin' ? '#92400e' : 'white'; 
                                                         ?>;">
                                                <?php echo ucfirst($log['role']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #9ca3af;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Action">
                                        <code style="background-color: #f3f4f6; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.875rem;">
                                            <?php echo sanitize($log['action']); ?>
                                        </code>
                                    </td>
                                    <td data-label="Details">
                                        <?php if ($log['details']): ?>
                                            <span style="color: #6b7280; font-size: 0.875rem;">
                                                <?php echo sanitize($log['details']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #9ca3af;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="IP Address" style="font-family: monospace; font-size: 0.875rem;">
                                        <?php echo sanitize($log['ip_address'] ?? '-'); ?>
                                    </td>
                                    <!-- Removed white-space: nowrap so long timestamps wrap cleanly inside mobile cards -->
                                    <td data-label="Date & Time" style="font-size: 0.875rem;">
                                        <?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        
    <?php else: ?>
        <!-- User Feedback -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-comments"></i> All User Feedback</h3>
            </div>
            <div class="card-body">
                <?php if (empty($allFeedback)): ?>
                    <p style="text-align: center; color: #6b7280; padding: 2rem;">No feedback found.</p>
                <?php else: ?>
                    <?php foreach ($allFeedback as $feedback): ?>
                        <div style="padding: 1.5rem; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 1.5rem;">
                            <!-- flex-wrap-mobile: allows star rating to wrap under title on narrow phones -->
                            <div class="flex-wrap-mobile" style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                                <div>
                                    <h4 style="margin: 0 0 0.5rem; font-size: 1.125rem; color: var(--dark-color);">
                                        <?php echo sanitize($feedback['routine_title']); ?>
                                    </h4>
                                    <p style="margin: 0; color: #6b7280; font-size: 0.875rem;">
                                        by <strong><?php echo sanitize($feedback['user_name']); ?></strong>
                                        to trainer <strong><?php echo sanitize($feedback['trainer_name'] ?? 'Unknown'); ?></strong>
                                    </p>
                                </div>
                                <div style="display: flex; gap: 0.25rem;">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star" style="color: <?php echo $i <= $feedback['rating'] ? '#f59e0b' : '#e5e7eb'; ?>; font-size: 1.125rem;"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            
                            <?php if ($feedback['comment']): ?>
                                <div style="background-color: #f9fafb; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                                    <p style="margin: 0; color: #374151; font-size: 0.9375rem; line-height: 1.6;">
                                        "<?php echo nl2br(sanitize($feedback['comment'])); ?>"
                                    </p>
                                </div>
                            <?php endif; ?>
                            
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div style="display: flex; gap: 1rem; align-items: center;">
                                    <span style="padding: 0.375rem 0.75rem; border-radius: 9999px; font-size: 0.875rem;
                                                 background-color: <?php 
                                                    echo $feedback['status'] === 'replied' ? '#dcfce7' : 
                                                        ($feedback['status'] === 'reviewed' ? '#dbeafe' : '#fef3c7'); 
                                                 ?>; 
                                                 color: <?php 
                                                    echo $feedback['status'] === 'replied' ? '#15803d' : 
                                                        ($feedback['status'] === 'reviewed' ? '#1e40af' : '#92400e'); 
                                                 ?>;">
                                        <i class="fas fa-<?php echo $feedback['status'] === 'replied' ? 'check-circle' : 'clock'; ?>"></i>
                                        <?php echo ucfirst($feedback['status']); ?>
                                    </span>
                                    <span style="color: #9ca3af; font-size: 0.875rem;">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo date('M d, Y - H:i', strtotime($feedback['created_at'])); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>



