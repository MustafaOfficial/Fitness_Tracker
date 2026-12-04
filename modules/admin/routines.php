<?php
/**
 * Admin - Workout Routines Management
 * List, view, and delete workout routines created by trainers/admins
 */
require_once __DIR__ . '/../../includes/init.php';

// Require admin authentication
requireRole('admin');

$pageTitle = 'Manage Workout Routines - ' . APP_NAME;
$db = Database::getInstance();

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $routineId = (int)$_GET['id'];

    // Best-effort load for logging
    $routine = $db->selectOne("
        SELECT routine_id, title 
        FROM workout_routines 
        WHERE routine_id = ?
    ", [$routineId]);

    if ($db->execute("DELETE FROM workout_routines WHERE routine_id = ?", [$routineId])) {
        $titleForLog = $routine ? $routine['title'] : ('ID ' . $routineId);
        logActivity(
            getCurrentUserId(),
            'admin_delete_routine',
            "Deleted routine: {$titleForLog} (ID {$routineId})"
        );
        setFlashMessage('success', 'Workout routine deleted successfully.');
    } else {
        setFlashMessage('error', 'Failed to delete workout routine.');
    }

    redirect(APP_URL . '/modules/admin/routines.php');
}

// Get all routines with creator info
$routines = $db->select("
    SELECT 
        wr.*,
        CONCAT(u.first_name, ' ', u.last_name) AS creator_name,
        t.specialization
    FROM workout_routines wr
    LEFT JOIN users u ON wr.creator_id = u.user_id
    LEFT JOIN trainers t ON u.user_id = t.user_id
    ORDER BY wr.created_at DESC
");

include __DIR__ . '/../../includes/header.php';
?>

<div class="container" style="padding: 2rem 0;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin: 0;">
            <i class="fas fa-list-check"></i> Manage Workout Routines
        </h1>
        <a href="<?php echo APP_URL; ?>/modules/admin/dashboard.php" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-list"></i> All Workout Routines
            </h3>
        </div>
        <div class="card-body">
            <?php if (empty($routines)): ?>
                <p style="text-align: center; color: #6b7280; padding: 2rem;">
                    No workout routines found.
                </p>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Difficulty</th>
                            <th>Category</th>
                            <th>Duration</th>
                            <th>Public</th>
                            <th>Status</th>
                            <th>Views</th>
                            <th>Followers</th>
                            <th>Creator</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($routines as $routine): ?>
                            <tr>
                                <td>
                                    <strong><?php echo sanitize($routine['title']); ?></strong>
                                    <br>
                                    <small style="color: #6b7280;">
                                        <?php echo substr(sanitize($routine['description']), 0, 60); ?>
                                        <?php echo strlen($routine['description']) > 60 ? '...' : ''; ?>
                                    </small>
                                </td>
                                <td>
                                    <span style="padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.875rem;
                                                 background-color: #e0e7ff; color: #4338ca;">
                                        <?php echo ucfirst($routine['difficulty_level']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.875rem;
                                                 background-color: #dcfce7; color: #15803d;">
                                        <?php echo ucfirst($routine['category']); ?>
                                    </span>
                                </td>
                                <td><?php echo (int)$routine['duration_minutes']; ?> mins</td>
                                <td>
                                    <?php if ($routine['is_public']): ?>
                                        <span style="color: #15803d; font-weight: 600;">Yes</span>
                                    <?php else: ?>
                                        <span style="color: #9ca3af;">No</span>
                                    <?php endif; ?>
                                </td>
                                <td>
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
                                </td>
                                <td><?php echo (int)$routine['views']; ?></td>
                                <td><?php echo (int)$routine['followers_count']; ?></td>
                                <td>
                                    <?php echo $routine['creator_name'] ? sanitize($routine['creator_name']) : 'Unknown'; ?>
                                    <?php if (!empty($routine['specialization'])): ?>
                                        <br>
                                        <small style="color: #6b7280;">
                                            <?php echo sanitize($routine['specialization']); ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($routine['created_at'])); ?></td>
                                <td>
                                    <div style="display: flex; gap: 0.25rem; flex-wrap: wrap;">
                                        <a href="<?php echo APP_URL; ?>/public/routine-details.php?id=<?php echo $routine['routine_id']; ?>"
                                           class="btn btn-sm btn-outline">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="<?php echo APP_URL; ?>/modules/admin/edit-routine.php?id=<?php echo $routine['routine_id']; ?>"
                                           class="btn btn-sm" style="background-color: #f59e0b; color: white;">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?action=delete&id=<?php echo $routine['routine_id']; ?>"
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Are you sure you want to delete this routine? This action cannot be undone.');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

