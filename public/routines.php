<?php
/**
 * Unified Routines Page
 * View public routines - works for both public and authenticated users
 * Authenticated users can follow/unfollow routines
 */
require_once __DIR__ . '/../includes/init.php';

$pageTitle = 'Browse Routines - ' . APP_NAME;
$db = Database::getInstance();

// Determine user context
$isLoggedIn = isLoggedIn();
$userId = $isLoggedIn ? getCurrentUserId() : null;
$userRole = $isLoggedIn ? getCurrentUserRole() : null;
$isUserRole = ($userRole === 'user'); // Only 'user' role can follow routines

// Handle follow/unfollow action (only for authenticated users with 'user' role)
if ($isUserRole && isset($_GET['action']) && isset($_GET['routine_id'])) {
    $action = $_GET['action'];
    $routineId = (int)$_GET['routine_id'];
    
    if ($action === 'follow') {
        // Check if already following
        $existing = $db->selectOne(
            "SELECT user_routine_id FROM user_routines WHERE user_id = ? AND routine_id = ? AND is_active = TRUE",
            [$userId, $routineId]
        );
        
        if (!$existing) {
            // Check if routine exists and is public
            $routine = $db->selectOne(
                "SELECT routine_id FROM workout_routines WHERE routine_id = ? AND is_public = 1 AND status = 'active'",
                [$routineId]
            );
            
            if ($routine) {
                $query = "INSERT INTO user_routines (user_id, routine_id, is_active, started_at) 
                         VALUES (?, ?, TRUE, NOW())";
                if ($db->execute($query, [$userId, $routineId])) {
                    syncRoutineFollowersCount($db, $routineId);
                    logActivity($userId, 'follow_routine', "Started following routine ID: $routineId");
                    setFlashMessage('success', 'You are now following this routine!');
                } else {
                    setFlashMessage('error', 'Failed to follow routine.');
                }
            } else {
                setFlashMessage('error', 'Routine not found or not available.');
            }
        } else {
            setFlashMessage('info', 'You are already following this routine.');
        }
        // Preserve filter parameters in redirect
        $queryParams = $_GET;
        unset($queryParams['action'], $queryParams['routine_id']);
        $redirectUrl = APP_URL . '/public/routines.php';
        if (!empty($queryParams)) {
            $redirectUrl .= '?' . http_build_query($queryParams);
        }
        redirect($redirectUrl);
        
    } elseif ($action === 'unfollow') {
        // First set is_active to FALSE
        $updateQuery = "UPDATE user_routines SET is_active = FALSE WHERE user_id = ? AND routine_id = ?";
        $db->execute($updateQuery, [$userId, $routineId]);
        
        // Then delete the record
        $query = "DELETE FROM user_routines WHERE user_id = ? AND routine_id = ?";
        if ($db->execute($query, [$userId, $routineId])) {
            syncRoutineFollowersCount($db, $routineId);
            logActivity($userId, 'unfollow_routine', "Stopped following routine ID: $routineId");
            setFlashMessage('success', 'You have unfollowed this routine.');
        } else {
            setFlashMessage('error', 'Failed to unfollow routine.');
        }
        // Preserve filter parameters in redirect
        $queryParams = $_GET;
        unset($queryParams['action'], $queryParams['routine_id']);
        $redirectUrl = APP_URL . '/public/routines.php';
        if (!empty($queryParams)) {
            $redirectUrl .= '?' . http_build_query($queryParams);
        }
        redirect($redirectUrl);
    }
}

// Get routines data
$data = getRoutinesData([
    'userId' => $userId,
    'incrementViews' => true, // Increment views for all users
    'perPage' => 12
]);

$routines = $data['routines'];
$totalCount = $data['totalCount'];
$totalPages = $data['totalPages'];
$categories = $data['categories'];
$difficulties = $data['difficulties'];
$followedRoutineIds = $data['followedRoutineIds'];
$filters = $data['filters'];

// Determine detail page URL based on user type
$detailPageUrl = $isUserRole 
    ? APP_URL . '/modules/user/routine-details.php'
    : APP_URL . '/public/routine-details.php';

// Determine page title and description based on context
$pageTitleText = $isUserRole 
    ? 'Discover and follow workout routines created by trainers'
    : 'Discover workout routines created by expert trainers';

include __DIR__ . '/../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
    <!-- Page Header -->
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin-bottom: 0.5rem;">
            <i class="fas fa-list"></i> Browse Routines
        </h1>
        <p style="color: #6b7280;"><?php echo $pageTitleText; ?></p>
    </div>
    
    <!-- Filters -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-body">
            <!-- filter-form: wrapping flex bar so fields drop to a new row instead of clipping on small screens -->
            <form method="GET" action="" class="filter-form">
                <div class="form-group filter-search" style="margin: 0;">
                    <label for="search">Search</label>
                    <input type="text" id="search" name="search" 
                           value="<?php echo e($filters['search']); ?>" 
                           placeholder="Search routines..." class="form-control">
                </div>
                
                <div class="form-group" style="margin: 0;">
                    <label for="category">Category</label>
                    <select id="category" name="category" class="form-control">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category']; ?>" 
                                    <?php echo $filters['category'] === $cat['category'] ? 'selected' : ''; ?>>
                                <?php echo ucfirst($cat['category']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group" style="margin: 0;">
                    <label for="difficulty">Difficulty</label>
                    <select id="difficulty" name="difficulty" class="form-control">
                        <option value="">All Levels</option>
                        <?php foreach ($difficulties as $diff): ?>
                            <option value="<?php echo $diff; ?>" 
                                    <?php echo $filters['difficulty'] === $diff ? 'selected' : ''; ?>>
                                <?php echo ucfirst($diff); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Filter
                </button>
            </form>
            
            <?php if (!empty($filters['search']) || !empty($filters['category']) || !empty($filters['difficulty'])): ?>
                <div style="margin-top: 1rem;">
                    <a href="<?php echo APP_URL; ?>/public/routines.php" class="btn btn-outline btn-sm">
                        <i class="fas fa-times"></i> Clear Filters
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Results Count -->
    <div style="margin-bottom: 1rem; color: #6b7280;">
        <p>Showing <?php echo min(count($routines), $totalCount); ?> of <?php echo $totalCount; ?> routines</p>
    </div>
    
    <!-- Routines Grid -->
    <?php if (empty($routines)): ?>
        <div class="card" style="text-align: center; padding: 3rem;">
            <i class="fas fa-search" style="font-size: 3rem; color: #e5e7eb; margin-bottom: 1rem;"></i>
            <p style="color: #6b7280; margin-bottom: 1rem;">No routines found matching your criteria.</p>
            <a href="<?php echo APP_URL; ?>/public/routines.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> View All Routines
            </a>
        </div>
    <?php else: ?>
        <!-- min(100%, 320px) prevents cards from overflowing viewports narrower than 320px + padding -->
        <!-- Use one mobile gutter between routine cards without affecting filters or pagination. -->
        <div class="routine-list" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 320px), 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
            <?php foreach ($routines as $routine): ?>
                <?php echo renderRoutineCard($routine, [
                    'isFollowing' => $isUserRole && in_array($routine['routine_id'], $followedRoutineIds),
                    'showFollowButton' => $isUserRole, // Only show follow button for 'user' role
                    'detailPageUrl' => $detailPageUrl,
                    'followActionUrl' => APP_URL . '/public/routines.php',
                    'titleLink' => $isUserRole // Make title clickable for authenticated users
                ]); ?>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php echo renderRoutinesPagination($filters['page'], $totalPages, $filters, APP_URL . '/public/routines.php'); ?>
    <?php endif; ?>
    
    <!-- Call to Action (only for non-authenticated users) -->
    <?php if (!$isLoggedIn): ?>
        <div class="card" style="margin-top: 3rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-align: center; padding: 2rem;">
            <h2 style="color: white; margin-bottom: 1rem;">Want to Follow Routines and Track Progress?</h2>
            <p style="color: rgba(255,255,255,0.9); margin-bottom: 1.5rem;">Register now to follow routines, log your workouts, and track your fitness journey!</p>
            <!-- flex-wrap-mobile: allows CTA buttons to wrap cleanly on narrow phones -->
            <div class="flex-wrap-mobile" style="display: flex; gap: 1rem; justify-content: center;">
                <a href="<?php echo APP_URL; ?>/public/register.php" class="btn" style="background: white; color: #667eea;">
                    <i class="fas fa-user-plus"></i> Register Now
                </a>
                <a href="<?php echo APP_URL; ?>/public/login.php" class="btn" style="background: rgba(255,255,255,0.2); color: white; border: 1px solid white;">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
