<?php
/**
 * Trainer - My Routines
 * View, edit, and delete my routines
 */
require_once __DIR__ . '/../../includes/init.php';

// Require trainer authentication
requireRole('trainer');

$pageTitle = 'My Routines - ' . APP_NAME;
$userId = getCurrentUserId();
$db = Database::getInstance();

// Get trainer ID
$trainerInfo = $db->selectOne("
    SELECT trainer_id 
    FROM trainers 
    WHERE user_id = ?
", [$userId]);
$trainerId = $trainerInfo['trainer_id'];

// Handle delete action
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'delete'
    && isset($_POST['id'])
) {
    $routineId = (int)$_POST['id'];
    
    // Verify routine belongs to this trainer
    $routine = $db->selectOne("
        SELECT routine_id, title 
        FROM workout_routines 
        WHERE routine_id = ? AND creator_id = ?
    ", [$routineId, $userId]);
    
    if ($routine) {
        if ($db->execute("DELETE FROM workout_routines WHERE routine_id = ?", [$routineId])) {
            logActivity($userId, 'delete_routine', "Deleted routine: {$routine['title']}");
            setFlashMessage('success', 'Routine deleted successfully.');
        } else {
            setFlashMessage('error', 'Failed to delete routine.');
        }
    } else {
        setFlashMessage('error', 'Routine not found or you do not have permission to delete it.');
    }
    redirect(APP_URL . '/modules/trainer/routines.php');
}

// Get all my routines
$routines = $db->select("
    SELECT 
        wr.*,
        (SELECT COUNT(DISTINCT ur.user_id) FROM user_routines ur WHERE ur.routine_id = wr.routine_id) as followers,
        (SELECT COUNT(*) FROM user_feedback uf WHERE uf.routine_id = wr.routine_id) as total_feedback,
        (SELECT AVG(uf.rating) FROM user_feedback uf WHERE uf.routine_id = wr.routine_id) as avg_rating
    FROM workout_routines wr
    WHERE wr.creator_id = ?
    ORDER BY wr.created_at DESC
", [$userId]) ?: [];

include __DIR__ . '/../../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
    <!-- flex-wrap-mobile: allows title and header buttons to wrap cleanly on phones -->
    <div class="flex-wrap-mobile" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin: 0;">
            <i class="fas fa-list-check"></i> My Routines
        </h1>
        <div class="flex-wrap-mobile" style="display: flex; gap: 1rem;">
            <a href="<?php echo APP_URL; ?>/modules/trainer/create-routine.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create New Routine
            </a>
            <a href="<?php echo APP_URL; ?>/modules/trainer/dashboard.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>
    
    <?php if (empty($routines)): ?>
        <div class="card" style="text-align: center; padding: 3rem;">
            <i class="fas fa-list-alt" style="font-size: 4rem; color: #e5e7eb; margin-bottom: 1rem;"></i>
            <h3 style="color: #6b7280; margin-bottom: 1rem;">No routines created yet</h3>
            <p style="color: #9ca3af; margin-bottom: 2rem;">Start by creating your first workout routine!</p>
            <a href="<?php echo APP_URL; ?>/modules/trainer/create-routine.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create Your First Routine
            </a>
        </div>
    <?php else: ?>
        <!-- min(100%, 350px) prevents routine cards from overflowing narrow phones -->
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 350px), 1fr)); gap: 1.5rem;">
            <?php foreach ($routines as $routine): ?>
                <div class="card trainer-routine" style="display: flex; flex-direction: column;"><!-- Isolate compact trainer styling from public workout cards. -->
                    <div class="card-header" style="flex: 1;">
                        <h3 class="card-title" style="font-size: 1.25rem; margin-bottom: 0.5rem;">
                            <?php echo sanitize($routine['title']); ?>
                        </h3>
                        <p style="color: #6b7280; font-size: 0.875rem; margin: 0; line-height: 1.5;">
                            <?php echo substr(sanitize($routine['description']), 0, 100); ?>
                            <?php echo strlen($routine['description']) > 100 ? '...' : ''; ?>
                        </p>
                    </div>
                    <div class="card-body" style="flex: 1;">
                        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1rem;">
                            <span style="padding: 0.25rem 0.75rem; background-color: #e0e7ff; color: #4338ca; border-radius: 9999px; font-size: 0.875rem;">
                                <i class="fas fa-signal"></i> <?php echo ucfirst($routine['difficulty_level']); ?>
                            </span>
                            <span style="padding: 0.25rem 0.75rem; background-color: #dcfce7; color: #15803d; border-radius: 9999px; font-size: 0.875rem;">
                                <i class="fas fa-tag"></i> <?php echo ucfirst($routine['category']); ?>
                            </span>
                            <span style="padding: 0.25rem 0.75rem; background-color: #fef3c7; color: #92400e; border-radius: 9999px; font-size: 0.875rem;">
                                <i class="fas fa-clock"></i> <?php echo $routine['duration_minutes']; ?> mins
                            </span>
                        </div>
                        
                        <!-- Keep this statistics grid paired on phones without changing two-column form layouts. -->
                        <div class="grid-2" style="margin-bottom: 1rem; padding: 1rem; background-color: #f9fafb; border-radius: 8px;">
                            <div>
                                <p style="margin: 0; font-size: 0.75rem; color: #6b7280;">Followers</p>
                                <p style="margin: 0.25rem 0 0; font-size: 1.25rem; font-weight: 600; color: var(--dark-color);">
                                    <i class="fas fa-users" style="color: #10b981;"></i> <?php echo $routine['followers']; ?>
                                </p>
                            </div>
                            <div>
                                <p style="margin: 0; font-size: 0.75rem; color: #6b7280;">Views</p>
                                <p style="margin: 0.25rem 0 0; font-size: 1.25rem; font-weight: 600; color: var(--dark-color);">
                                    <i class="fas fa-eye" style="color: #3b82f6;"></i> <?php echo $routine['views']; ?>
                                </p>
                            </div>
                            <div>
                                <p style="margin: 0; font-size: 0.75rem; color: #6b7280;">Feedback</p>
                                <p style="margin: 0.25rem 0 0; font-size: 1.25rem; font-weight: 600; color: var(--dark-color);">
                                    <i class="fas fa-comments" style="color: #8b5cf6;"></i> <?php echo $routine['total_feedback']; ?>
                                </p>
                            </div>
                            <div>
                                <p style="margin: 0; font-size: 0.75rem; color: #6b7280;">Rating</p>
                                <p style="margin: 0.25rem 0 0; font-size: 1.25rem; font-weight: 600; color: var(--dark-color);">
                                    <i class="fas fa-star" style="color: #f59e0b;"></i> 
                                    <?php echo $routine['avg_rating'] ? number_format($routine['avg_rating'], 1) : 'N/A'; ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="flex-wrap-mobile" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;"><!-- Wrap the date below the status when necessary. -->
                            <span style="padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.875rem;
                                        background-color: <?php 
                                            echo $routine['status'] === 'active' ? '#dcfce7' : 
                                                ($routine['status'] === 'draft' ? '#fef3c7' : '#fee2e2'); 
                                        ?>; 
                                        color: <?php 
                                            echo $routine['status'] === 'active' ? '#15803d' : 
                                                ($routine['status'] === 'draft' ? '#92400e' : '#991b1b'); 
                                        ?>;">
                                <?php echo ucfirst($routine['status']); ?>
                            </span>
                            <span style="font-size: 0.875rem; color: #9ca3af;">
                                Created <?php echo date('M d, Y', strtotime($routine['created_at'])); ?>
                            </span>
                        </div>
                    </div>
                    <div class="card-footer" style="display: flex; gap: 0.5rem; padding: 1rem; border-top: 1px solid #e5e7eb;">
                        <a href="<?php echo APP_URL; ?>/modules/trainer/create-routine.php?action=edit&id=<?php echo $routine['routine_id']; ?>" 
                           class="btn btn-sm" style="background-color: #f59e0b; color: white; flex: 1;">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <form method="POST" style="display: flex;"
                            onsubmit="return confirm('Are you sure you want to delete this routine? This action cannot be undone.');">
                            <input type="hidden" name="id" value="<?= (int)$routine['routine_id'] ?>">
                            <button type="submit" name="action" value="delete" class="btn btn-sm btn-danger">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

