<?php
/**
 * AJAX Endpoint - Increment Tip View Count
 * Increments view count only when user clicks "Read More"
 */
require_once __DIR__ . '/../includes/init.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get tip ID from POST data
$tipId = isset($_POST['tip_id']) ? (int)$_POST['tip_id'] : 0;

if ($tipId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid tip ID']);
    exit;
}

// Initialize session array for viewed tips if not exists
if (!isset($_SESSION['viewed_tips'])) {
    $_SESSION['viewed_tips'] = [];
}

// Check if this tip has already been viewed in this session
if (in_array($tipId, $_SESSION['viewed_tips'])) {
    echo json_encode(['success' => true, 'message' => 'Already viewed in this session', 'incremented' => false]);
    exit;
}

// Increment the view count
$db = Database::getInstance();
$result = $db->execute("UPDATE fitness_tips SET views = views + 1 WHERE tip_id = ? AND status = 'published'", [$tipId]);

if ($result) {
    // Mark this tip as viewed in the session
    $_SESSION['viewed_tips'][] = $tipId;
    
    // Get updated view count
    $tip = $db->selectOne("SELECT views FROM fitness_tips WHERE tip_id = ?", [$tipId]);
    $newViews = $tip ? $tip['views'] : 0;
    
    echo json_encode([
        'success' => true, 
        'message' => 'View count incremented',
        'incremented' => true,
        'new_views' => $newViews
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to increment view count']);
}
