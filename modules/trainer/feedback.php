<?php
/**
 * Trainer - Feedback Management
 * View feedback on my routines, reply to feedback, mark as reviewed
 */
require_once __DIR__ . '/../../includes/init.php';

// Require trainer authentication
requireRole('trainer');

$pageTitle = 'Feedback Management - ' . APP_NAME;
$userId = getCurrentUserId();
$db = Database::getInstance();

// Get trainer ID
$trainerInfo = $db->selectOne("
    SELECT trainer_id 
    FROM trainers 
    WHERE user_id = ?
", [$userId]);
$trainerId = $trainerInfo['trainer_id'];

// Handle mark as reviewed
if (isset($_GET['action']) && $_GET['action'] === 'mark_reviewed' && isset($_GET['id'])) {
    $feedbackId = (int)$_GET['id'];
    
    // Verify feedback belongs to this trainer
    $feedback = $db->selectOne("
        SELECT feedback_id 
        FROM user_feedback 
        WHERE feedback_id = ? AND trainer_id = ?
    ", [$feedbackId, $trainerId]);
    
    if ($feedback) {
        if ($db->execute("UPDATE user_feedback SET status = 'reviewed' WHERE feedback_id = ?", [$feedbackId])) {
            logActivity($userId, 'mark_feedback_reviewed', "Marked feedback #$feedbackId as reviewed");
            setFlashMessage('success', 'Feedback marked as reviewed.');
        } else {
            setFlashMessage('error', 'Failed to update feedback status.');
        }
    } else {
        setFlashMessage('error', 'Feedback not found or you do not have permission to modify it.');
    }
    redirect(APP_URL . '/modules/trainer/feedback.php' . (isset($_GET['status']) ? '?status=' . $_GET['status'] : ''));
}

// Handle reply submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'])) {
    $feedbackId = (int)$_POST['feedback_id'];
    $responseText = sanitize($_POST['response_text']);
    $suggestions = sanitize($_POST['suggestions'] ?? '');
    
    // Verify feedback belongs to this trainer
    $feedback = $db->selectOne("
        SELECT uf.feedback_id, uf.routine_id, uf.user_id, wr.title AS routine_title
        FROM user_feedback uf
        INNER JOIN workout_routines wr ON uf.routine_id = wr.routine_id
        WHERE uf.feedback_id = ? AND uf.trainer_id = ?
    ", [$feedbackId, $trainerId]);
    
    if ($feedback) {
        if (empty($responseText)) {
            setFlashMessage('error', 'Response text is required.');
        } else {
            $db->beginTransaction();
            try {
                // Insert trainer response
                $query = "INSERT INTO trainer_responses (feedback_id, trainer_id, response_text, suggestions, created_at) 
                         VALUES (?, ?, ?, ?, NOW())";
                if (!$db->execute($query, [$feedbackId, $trainerId, $responseText, $suggestions])) {
                    throw new Exception('Failed to save trainer response.');
                }
                
                // Update feedback status to 'replied'
                if (!$db->execute("UPDATE user_feedback SET status = 'replied' WHERE feedback_id = ?", [$feedbackId])) {
                    throw new Exception('Failed to update feedback status.');
                }
                
                // Notify user of the trainer reply
                $notificationMessage = 'You received a response for your feedback on "' . $feedback['routine_title'] . '"';
                if (!$db->execute(
                    "INSERT INTO notifications (user_id, type, title, message, related_id) VALUES (?, 'feedback_reply', 'Trainer Response Received', ?, ?)",
                    [(int)$feedback['user_id'], $notificationMessage, $feedbackId]
                )) {
                    throw new Exception('Failed to create notification.');
                }
                
                $db->commit();
                logActivity($userId, 'reply_to_feedback', "Replied to feedback #$feedbackId");
                setFlashMessage('success', 'Response sent successfully.');
            } catch (Exception $e) {
                $db->rollback();
                setFlashMessage('error', 'Failed to send response.');
            }
        }
    } else {
        setFlashMessage('error', 'Feedback not found or you do not have permission to reply.');
    }
    redirect(APP_URL . '/modules/trainer/feedback.php' . (isset($_GET['status']) ? '?status=' . $_GET['status'] : ''));
}

// Filter by status
$statusFilter = $_GET['status'] ?? 'all';
$statusCondition = '';
$statusParams = [];

if ($statusFilter !== 'all') {
    $statusCondition = "AND uf.status = ?";
    $statusParams = [$statusFilter];
}

// Get all feedback on my routines
$feedbackList = $db->select("
    SELECT 
        uf.*,
        CONCAT(u.first_name, ' ', u.last_name) as user_name,
        u.email as user_email,
        wr.title as routine_title,
        wr.routine_id,
        (SELECT COUNT(*) FROM trainer_responses tr WHERE tr.feedback_id = uf.feedback_id) as response_count
    FROM user_feedback uf
    INNER JOIN users u ON uf.user_id = u.user_id
    INNER JOIN workout_routines wr ON uf.routine_id = wr.routine_id
    WHERE uf.trainer_id = ? $statusCondition
    ORDER BY uf.created_at DESC
", array_merge([$trainerId], $statusParams));

// Get response details for each feedback
foreach ($feedbackList as &$feedback) {
    $feedback['responses'] = $db->select("
        SELECT tr.*, CONCAT(u.first_name, ' ', u.last_name) as trainer_name
        FROM trainer_responses tr
        INNER JOIN trainers t ON tr.trainer_id = t.trainer_id
        INNER JOIN users u ON t.user_id = u.user_id
        WHERE tr.feedback_id = ?
        ORDER BY tr.created_at ASC
    ", [$feedback['feedback_id']]);
}
unset($feedback);

// Statistics
$stats = [
    'total' => $db->selectOne("SELECT COUNT(*) as count FROM user_feedback WHERE trainer_id = ?", [$trainerId])['count'],
    'pending' => $db->selectOne("SELECT COUNT(*) as count FROM user_feedback WHERE trainer_id = ? AND status = 'pending'", [$trainerId])['count'],
    'reviewed' => $db->selectOne("SELECT COUNT(*) as count FROM user_feedback WHERE trainer_id = ? AND status = 'reviewed'", [$trainerId])['count'],
    'replied' => $db->selectOne("SELECT COUNT(*) as count FROM user_feedback WHERE trainer_id = ? AND status = 'replied'", [$trainerId])['count'],
];

include __DIR__ . '/../../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
    <!-- flex-wrap-mobile: allows title and back button to wrap cleanly on phones -->
    <div class="flex-wrap-mobile" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin: 0;">
            <i class="fas fa-comments"></i> Feedback Management
        </h1>
        <a href="<?php echo APP_URL; ?>/modules/trainer/dashboard.php" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
    
    <!-- Statistics Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
            <div style="text-align: center;">
                <p style="opacity: 0.9; margin-bottom: 0.5rem; font-size: 0.875rem;">Total Feedback</p>
                <h2 style="font-size: 2.5rem; margin: 0;"><?php echo $stats['total']; ?></h2>
            </div>
        </div>
        
        <div class="card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; border: none;">
            <div style="text-align: center;">
                <p style="opacity: 0.9; margin-bottom: 0.5rem; font-size: 0.875rem;">Pending</p>
                <h2 style="font-size: 2.5rem; margin: 0;"><?php echo $stats['pending']; ?></h2>
            </div>
        </div>
        
        <div class="card" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; border: none;">
            <div style="text-align: center;">
                <p style="opacity: 0.9; margin-bottom: 0.5rem; font-size: 0.875rem;">Reviewed</p>
                <h2 style="font-size: 2.5rem; margin: 0;"><?php echo $stats['reviewed']; ?></h2>
            </div>
        </div>
        
        <div class="card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none;">
            <div style="text-align: center;">
                <p style="opacity: 0.9; margin-bottom: 0.5rem; font-size: 0.875rem;">Replied</p>
                <h2 style="font-size: 2.5rem; margin: 0;"><?php echo $stats['replied']; ?></h2>
            </div>
        </div>
    </div>
    
    <!-- Filter Tabs -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-body">
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <a href="?status=all" 
                   class="btn <?php echo $statusFilter === 'all' ? 'btn-primary' : 'btn-outline'; ?>" 
                   style="padding: 0.5rem 1rem;">
                    All (<?php echo $stats['total']; ?>)
                </a>
                <a href="?status=pending" 
                   class="btn <?php echo $statusFilter === 'pending' ? 'btn-primary' : 'btn-outline'; ?>" 
                   style="padding: 0.5rem 1rem;">
                    Pending (<?php echo $stats['pending']; ?>)
                </a>
                <a href="?status=reviewed" 
                   class="btn <?php echo $statusFilter === 'reviewed' ? 'btn-primary' : 'btn-outline'; ?>" 
                   style="padding: 0.5rem 1rem;">
                    Reviewed (<?php echo $stats['reviewed']; ?>)
                </a>
                <a href="?status=replied" 
                   class="btn <?php echo $statusFilter === 'replied' ? 'btn-primary' : 'btn-outline'; ?>" 
                   style="padding: 0.5rem 1rem;">
                    Replied (<?php echo $stats['replied']; ?>)
                </a>
            </div>
        </div>
    </div>
    
    <!-- Feedback List -->
    <?php if (empty($feedbackList)): ?>
        <div class="card" style="text-align: center; padding: 3rem;">
            <i class="fas fa-comments" style="font-size: 4rem; color: #e5e7eb; margin-bottom: 1rem;"></i>
            <h3 style="color: #6b7280; margin-bottom: 0.5rem;">No feedback found</h3>
            <p style="color: #9ca3af;"><?php echo $statusFilter !== 'all' ? 'No feedback with this status.' : 'No feedback on your routines yet.'; ?></p>
        </div>
    <?php else: ?>
        <?php foreach ($feedbackList as $feedback): ?>
            <div class="card trainer-feedback" style="margin-bottom: 1.5rem;"><!-- Constrain long comments and replies to the feedback panel. -->
                <!-- flex-wrap-mobile: allows rating/status badges to wrap below the title on narrow phones -->
                <div class="card-header flex-wrap-mobile" style="display: flex; justify-content: space-between; align-items: start;">
                    <div style="flex: 1;">
                        <h3 class="card-title" style="font-size: 1.25rem; margin-bottom: 0.5rem;">
                            <?php echo sanitize($feedback['routine_title']); ?>
                        </h3>
                        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                            <p style="margin: 0; color: #6b7280; font-size: 0.875rem;">
                                <i class="fas fa-user"></i> <?php echo sanitize($feedback['user_name']); ?>
                            </p>
                            <p style="margin: 0; color: #6b7280; font-size: 0.875rem;">
                                <i class="fas fa-calendar"></i> <?php echo date('M d, Y g:i A', strtotime($feedback['created_at'])); ?>
                            </p>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <div style="display: flex; gap: 0.25rem; margin-right: 1rem;">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star" style="color: <?php echo $i <= $feedback['rating'] ? '#f59e0b' : '#e5e7eb'; ?>;"></i>
                            <?php endfor; ?>
                        </div>
                        <span style="padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.875rem;
                                    background-color: <?php 
                                        echo $feedback['status'] === 'replied' ? '#dcfce7' : 
                                            ($feedback['status'] === 'reviewed' ? '#dbeafe' : '#fef3c7'); 
                                    ?>; 
                                    color: <?php 
                                        echo $feedback['status'] === 'replied' ? '#15803d' : 
                                            ($feedback['status'] === 'reviewed' ? '#1e40af' : '#92400e'); 
                                    ?>;">
                            <?php echo ucfirst($feedback['status']); ?>
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($feedback['comment']): ?>
                        <div style="padding: 1rem; background-color: #f9fafb; border-radius: 8px; margin-bottom: 1rem;">
                            <p style="margin: 0; color: #374151; line-height: 1.6;">
                                <?php echo nl2br(sanitize($feedback['comment'])); ?>
                            </p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Existing Responses -->
                    <?php if (!empty($feedback['responses'])): ?>
                        <div style="margin-bottom: 1rem;">
                            <h4 style="font-size: 1rem; color: var(--dark-color); margin-bottom: 0.75rem;">
                                <i class="fas fa-reply"></i> Your Responses
                            </h4>
                            <?php foreach ($feedback['responses'] as $response): ?>
                                <div style="padding: 1rem; background-color: #eff6ff; border-left: 4px solid #3b82f6; border-radius: 4px; margin-bottom: 0.5rem;">
                                    <p style="margin: 0 0 0.5rem; color: #374151; line-height: 1.6;">
                                        <?php echo nl2br(sanitize($response['response_text'])); ?>
                                    </p>
                                    <?php if ($response['suggestions']): ?>
                                        <div style="margin-top: 0.5rem; padding-top: 0.5rem; border-top: 1px solid #bfdbfe;">
                                            <p style="margin: 0; font-size: 0.875rem; color: #6b7280;">
                                                <strong>Suggestions:</strong> <?php echo nl2br(sanitize($response['suggestions'])); ?>
                                            </p>
                                        </div>
                                    <?php endif; ?>
                                    <p style="margin: 0.5rem 0 0; font-size: 0.75rem; color: #9ca3af;">
                                        <?php echo date('M d, Y g:i A', strtotime($response['created_at'])); ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Reply Form (only if not already replied) -->
                    <?php if ($feedback['status'] !== 'replied'): ?>
                        <div style="border-top: 1px solid #e5e7eb; padding-top: 1rem; margin-top: 1rem;">
                            <h4 style="font-size: 1rem; color: var(--dark-color); margin-bottom: 0.75rem;">
                                <i class="fas fa-reply"></i> Reply to Feedback
                            </h4>
                            <form method="POST" action="">
                                <input type="hidden" name="feedback_id" value="<?php echo $feedback['feedback_id']; ?>">
                                
                                <div class="form-group" style="margin-bottom: 1rem;">
                                    <label class="form-label" for="response_text_<?php echo $feedback['feedback_id']; ?>">Response *</label>
                                    <textarea class="form-control" id="response_text_<?php echo $feedback['feedback_id']; ?>" 
                                              name="response_text" rows="4" 
                                              placeholder="Type your response to the user..." required></textarea>
                                </div>
                                
                                <div class="form-group" style="margin-bottom: 1rem;">
                                    <label class="form-label" for="suggestions_<?php echo $feedback['feedback_id']; ?>">Suggestions (Optional)</label>
                                    <textarea class="form-control" id="suggestions_<?php echo $feedback['feedback_id']; ?>" 
                                              name="suggestions" rows="2" 
                                              placeholder="Any suggestions for routine modifications..."></textarea>
                                </div>
                                
                                <div class="flex-wrap-mobile" style="display: flex; gap: 0.5rem;"><!-- Let reply actions move to separate lines on small phones. -->
                                    <button type="submit" name="reply" class="btn btn-primary btn-sm">
                                        <i class="fas fa-paper-plane"></i> Send Reply
                                    </button>
                                    <?php if ($feedback['status'] === 'pending'): ?>
                                        <a href="?action=mark_reviewed&id=<?php echo $feedback['feedback_id']; ?><?php echo $statusFilter !== 'all' ? '&status=' . $statusFilter : ''; ?>" 
                                           class="btn btn-outline btn-sm">
                                            <i class="fas fa-check"></i> Mark as Reviewed
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="flex-wrap-mobile" style="display: flex; gap: 0.5rem; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #e5e7eb;"><!-- Separate review actions from the reply status when space runs out. -->
                            <span style="padding: 0.5rem 1rem; background-color: #dcfce7; color: #15803d; border-radius: 4px; font-size: 0.875rem;">
                                <i class="fas fa-check-circle"></i> Replied
                            </span>
                            <?php if ($feedback['status'] === 'replied'): ?>
                                <a href="?action=mark_reviewed&id=<?php echo $feedback['feedback_id']; ?><?php echo $statusFilter !== 'all' ? '&status=' . $statusFilter : ''; ?>" 
                                   class="btn btn-outline btn-sm">
                                    <i class="fas fa-check"></i> Mark as Reviewed
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

