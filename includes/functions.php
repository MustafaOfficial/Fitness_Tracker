<?php
/**
 * Helper Functions
 * Common utility functions used throughout the application
 */

/**
 * Clean raw input without HTML entity encoding (safe for DB storage and SQL LIKE queries).
 */
function cleanInput($data) {
    return trim((string)($data ?? ''));
}

/**
 * Escape string for safe HTML output without double-encoding existing entities.
 */
function e($data) {
    return htmlspecialchars((string)($data ?? ''), ENT_QUOTES, 'UTF-8', false);
}

/**
 * Sanitize input/output data
 */
function sanitize($data) {
    $data = trim((string)($data ?? ''));
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8', false);
    return $data;
}

/**
 * Validate email format
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Hash password
 */
function hashPassword($password) {
    return password_hash($password, HASH_ALGO, ['cost' => HASH_COST]);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role
 */
function getCurrentUserRole() {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Get dashboard URL for current user based on role
 */
function getDashboardUrlForCurrentUser() {
    $role = getCurrentUserRole();

    if ($role === 'admin') {
        return APP_URL . '/modules/admin/dashboard.php';
    }

    if ($role === 'trainer') {
        return APP_URL . '/modules/trainer/dashboard.php';
    }

    return APP_URL . '/modules/user/dashboard.php';
}

/**
 * Check if user has specific role
 */
function hasRole($role) {
    return getCurrentUserRole() === $role;
}

/**
 * Redirect to a page
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Check authentication and redirect if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        redirect(APP_URL . '/public/login.php');
    }
}

/**
 * Check role authorization
 */
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        redirect(APP_URL . '/error-pages/403.php');
    }
}

/**
 * Set flash message
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_type'] = $type;
    $_SESSION['flash_message'] = $message;
}

/**
 * Get and clear flash message
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'] ?? 'info';
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_type'], $_SESSION['flash_message']);
        return ['type' => $type, 'message' => $message];
    }
    return null;
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'Y-m-d H:i:s') {
    return date($format, strtotime($date));
}

/**
 * Calculate age from date of birth
 */
function calculateAge($dateOfBirth) {
    $dob = new DateTime($dateOfBirth);
    $now = new DateTime();
    return $now->diff($dob)->y;
}

/**
 * Generate random token
 */
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Get the client IP address from REMOTE_ADDR.
 */
function getClientIp() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'unknown';
}

/**
 * Read/update pruned rate-limit timestamps safely using file locking with session fallback.
 */
function mutateRateLimitAttempts($action, $identifier, $windowSeconds, callable $mutator) {
    $bucketKey = hash('sha256', $action . '|' . $identifier);
    $rateDir = BASE_PATH . 'logs/ratelimit';
    $now = time();
    $cutoff = $now - $windowSeconds;

    if (!is_dir($rateDir)) {
        @mkdir($rateDir, 0750, true);
    }

    $filePath = $rateDir . '/' . $bucketKey . '.json';
    $fp = @fopen($filePath, 'c+');
    if ($fp !== false) {
        if (flock($fp, LOCK_EX)) {
            $raw = stream_get_contents($fp);
            $decoded = $raw ? json_decode($raw, true) : null;
            $attempts = is_array($decoded) && isset($decoded['attempts']) && is_array($decoded['attempts'])
                ? $decoded['attempts']
                : [];
            $attempts = array_values(array_filter($attempts, function ($ts) use ($cutoff) {
                return is_int($ts) && $ts > $cutoff;
            }));

            [$result, $updatedAttempts] = $mutator($attempts, $now);

            if ($updatedAttempts === null) {
                flock($fp, LOCK_UN);
                fclose($fp);
                @unlink($filePath);
                return $result;
            }

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode(['attempts' => $updatedAttempts]));
            fflush($fp);
            flock($fp, LOCK_UN);
            fclose($fp);
            return $result;
        }
        fclose($fp);
    }

    // Session fallback if filesystem storage is unavailable
    if (!isset($_SESSION['rate_limit']) || !is_array($_SESSION['rate_limit'])) {
        $_SESSION['rate_limit'] = [];
    }
    $attempts = $_SESSION['rate_limit'][$bucketKey] ?? [];
    $attempts = array_values(array_filter($attempts, function ($ts) use ($cutoff) {
        return is_int($ts) && $ts > $cutoff;
    }));
    [$result, $updatedAttempts] = $mutator($attempts, $now);
    if ($updatedAttempts === null) {
        unset($_SESSION['rate_limit'][$bucketKey]);
    } else {
        $_SESSION['rate_limit'][$bucketKey] = $updatedAttempts;
    }
    return $result;
}

/**
 * Check whether an action is currently within its rate limit.
 */
function checkRateLimit($action, $identifier, $maxAttempts = 5, $windowSeconds = 900) {
    return mutateRateLimitAttempts($action, $identifier, $windowSeconds, function ($attempts, $now) use ($maxAttempts, $windowSeconds) {
        $count = count($attempts);
        $allowed = $count < $maxAttempts;
        $retryAfter = 0;
        if (!$allowed && !empty($attempts)) {
            $oldest = min($attempts);
            $retryAfter = max(1, ($oldest + $windowSeconds) - $now);
        }
        return [
            [
                'allowed' => $allowed,
                'remaining' => max(0, $maxAttempts - $count),
                'retry_after' => $retryAfter,
            ],
            $attempts,
        ];
    });
}

/**
 * Record a rate-limited attempt.
 */
function recordRateLimitAttempt($action, $identifier, $windowSeconds = 900) {
    mutateRateLimitAttempts($action, $identifier, $windowSeconds, function ($attempts, $now) {
        $attempts[] = $now;
        return [true, $attempts];
    });
}

/**
 * Clear stored rate-limit attempts after a successful action.
 */
function clearRateLimit($action, $identifier) {
    mutateRateLimitAttempts($action, $identifier, 1, function () {
        return [true, null];
    });
}

/**
 * Debug print (only in debug mode)
 */
function debug($data, $die = false) {
    if (DEBUG_MODE) {
        echo '<pre>';
        print_r($data);
        echo '</pre>';
        if ($die) die();
    }
}

/**
 * Log activity
 */
function logActivity($userId, $action, $details = '') {
    $db = Database::getInstance();
    $query = "INSERT INTO activity_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())";
    $db->execute($query, [$userId, $action, $details]);
}

/**
 * Get user full name
 */
function getUserFullName($userId) {
    $db = Database::getInstance();
    $query = "SELECT CONCAT(first_name, ' ', last_name) as full_name FROM users WHERE user_id = ?";
    $result = $db->selectOne($query, [$userId]);
    return $result ? $result['full_name'] : 'Unknown User';
}

/**
 * Format number with decimals
 */
function formatNumber($number, $decimals = 2) {
    return number_format($number, $decimals);
}

/**
 * Check if string is valid JSON
 */
function isJson($string) {
    json_decode($string);
    return json_last_error() === JSON_ERROR_NONE;
}

/**
 * Generate pagination HTML
 */
function generatePagination($currentPage, $totalPages, $baseUrl) {
    if ($totalPages <= 1) return '';
    
    $html = '<div class="pagination">';
    
    // Previous button
    if ($currentPage > 1) {
        $html .= '<a href="' . $baseUrl . '?page=' . ($currentPage - 1) . '">&laquo; Previous</a>';
    }
    
    // Page numbers
    for ($i = 1; $i <= $totalPages; $i++) {
        $active = ($i == $currentPage) ? 'active' : '';
        $html .= '<a href="' . $baseUrl . '?page=' . $i . '" class="' . $active . '">' . $i . '</a>';
    }
    
    // Next button
    if ($currentPage < $totalPages) {
        $html .= '<a href="' . $baseUrl . '?page=' . ($currentPage + 1) . '">Next &raquo;</a>';
    }
    
    $html .= '</div>';
    return $html;
}

/**
 * Get routines with filtering and pagination
 * 
 * @param array $options Configuration options:
 *   - 'userId' (int|null): Current user ID (null for public)
 *   - 'incrementViews' (bool): Whether to increment view counts
 *   - 'perPage' (int): Items per page (default: 12)
 * @return array Returns ['routines', 'totalCount', 'totalPages', 'categories', 'difficulties', 'followedRoutineIds', 'filters']
 */
function getRoutinesData($options = []) {
    $db = Database::getInstance();
    $userId = $options['userId'] ?? null;
    $incrementViews = $options['incrementViews'] ?? false;
    $perPage = $options['perPage'] ?? 12;
    
    // Get filter parameters
    $category = $_GET['category'] ?? '';
    $difficulty = $_GET['difficulty'] ?? '';
    $search = cleanInput($_GET['search'] ?? '');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $offset = ($page - 1) * $perPage;
    
    // Build query conditions
    $whereConditions = ["wr.is_public = 1", "wr.status = 'active'"];
    $params = [];
    
    if (!empty($category)) {
        $whereConditions[] = "wr.category = ?";
        $params[] = $category;
    }
    
    if (!empty($difficulty)) {
        $whereConditions[] = "wr.difficulty_level = ?";
        $params[] = $difficulty;
    }
    
    if (!empty($search)) {
        $whereConditions[] = "(wr.title LIKE ? OR wr.description LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM workout_routines wr WHERE $whereClause";
    $countResult = $db->selectOne($countQuery, $params);
    $totalCount = $countResult ? (int)$countResult['total'] : 0;
    $totalPages = ceil($totalCount / $perPage);
    
    // Get routines
    $query = "SELECT 
                wr.*,
                CONCAT(u.first_name, ' ', u.last_name) as creator_name,
                t.specialization,
                (SELECT COUNT(*) FROM user_feedback uf WHERE uf.routine_id = wr.routine_id) as feedback_count,
                (SELECT COALESCE(AVG(rating), 0) FROM user_feedback uf WHERE uf.routine_id = wr.routine_id) as avg_rating,
                (SELECT COUNT(*) FROM user_routines ur WHERE ur.routine_id = wr.routine_id) as followers
              FROM workout_routines wr
              LEFT JOIN users u ON wr.creator_id = u.user_id
              LEFT JOIN trainers t ON u.user_id = t.user_id
              WHERE $whereClause
              ORDER BY wr.followers_count DESC, wr.created_at DESC
              LIMIT ? OFFSET ?";
    
    $queryParams = $params;
    $queryParams[] = $perPage;
    $queryParams[] = $offset;
    $routines = $db->select($query, $queryParams);
    $routines = $routines ? $routines : [];
    
    // Get user's followed routine IDs (if logged in)
    $followedRoutineIds = [];
    if ($userId) {
        $followedRoutines = $db->select(
            "SELECT routine_id FROM user_routines WHERE user_id = ? AND is_active = TRUE",
            [$userId]
        ) ?: [];
        foreach ($followedRoutines as $fr) {
            $followedRoutineIds[] = $fr['routine_id'];
        }
    }
    
    // Get categories and difficulties for filter
    $categories = $db->select("SELECT DISTINCT category FROM workout_routines WHERE is_public = 1 AND status = 'active' ORDER BY category");
    $categories = $categories ? $categories : [];
    $difficulties = ['beginner', 'intermediate', 'advanced'];
    
    // Increment views if requested
    if ($incrementViews && is_array($routines) && !empty($routines)) {
        foreach ($routines as $routine) {
            $db->execute("UPDATE workout_routines SET views = views + 1 WHERE routine_id = ?", [$routine['routine_id']]);
        }
    }
    
    return [
        'routines' => $routines,
        'totalCount' => $totalCount,
        'totalPages' => $totalPages,
        'categories' => $categories,
        'difficulties' => $difficulties,
        'followedRoutineIds' => $followedRoutineIds,
        'filters' => [
            'category' => $category,
            'difficulty' => $difficulty,
            'search' => $search,
            'page' => $page
        ]
    ];
}

/**
 * Render routine card HTML
 * 
 * @param array $routine Routine data
 * @param array $options Configuration options:
 *   - 'isFollowing' (bool): Whether user is following this routine
 *   - 'showFollowButton' (bool): Show follow/unfollow button
 *   - 'detailPageUrl' (string): URL for routine details page
 *   - 'followActionUrl' (string): Base URL for follow/unfollow actions
 *   - 'titleLink' (bool): Make title clickable
 * @return string HTML for routine card
 */
function renderRoutineCard($routine, $options = []) {
    $isFollowing = $options['isFollowing'] ?? false;
    $showFollowButton = $options['showFollowButton'] ?? false;
    $detailPageUrl = $options['detailPageUrl'] ?? '';
    $followActionUrl = $options['followActionUrl'] ?? '';
    $titleLink = $options['titleLink'] ?? false;
    
    $titleHtml = $titleLink 
        ? '<a href="' . $detailPageUrl . '?id=' . $routine['routine_id'] . '" style="color: inherit; text-decoration: none;">' . sanitize($routine['title']) . '</a>'
        : sanitize($routine['title']);
    
    ob_start();
    ?>
    <div class="card" style="display: flex; flex-direction: column;">
        <div class="card-body routine-preview" style="flex: 1; display: flex; flex-direction: column;"><!-- Scope compact phone spacing to routine summaries. -->
            <!-- Routine Header -->
            <div style="margin-bottom: 1rem;">
                <h3 style="font-size: 1.25rem; margin: 0 0 0.5rem; color: var(--dark-color);">
                    <?php echo $titleHtml; ?>
                </h3>
                <p style="color: #6b7280; font-size: 0.875rem; margin: 0;">
                    by <?php echo $routine['creator_name'] ? sanitize($routine['creator_name']) : 'Trainer No Longer Available'; ?>
                    <?php if ($routine['specialization']): ?>
                        • <?php echo sanitize($routine['specialization']); ?>
                    <?php endif; ?>
                </p>
            </div>
            
            <!-- Routine Description -->
            <p style="color: #6b7280; font-size: 0.875rem; margin-bottom: 1rem; flex: 1;">
                <?php echo substr(sanitize($routine['description']), 0, 120); ?>
                <?php echo strlen($routine['description']) > 120 ? '...' : ''; ?>
            </p>
            
            <!-- Badges -->
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1rem;">
                <span style="padding: 0.25rem 0.5rem; background-color: #e0e7ff; color: #4338ca; 
                            border-radius: 4px; font-size: 0.75rem; font-weight: 600;">
                    <?php echo ucfirst($routine['difficulty_level']); ?>
                </span>
                <span style="padding: 0.25rem 0.5rem; background-color: #dcfce7; color: #15803d; 
                            border-radius: 4px; font-size: 0.75rem; font-weight: 600;">
                    <?php echo ucfirst($routine['category']); ?>
                </span>
                <span style="padding: 0.25rem 0.5rem; background-color: #fef3c7; color: #92400e; 
                            border-radius: 4px; font-size: 0.75rem; font-weight: 600;">
                    <i class="fas fa-clock"></i> <?php echo $routine['duration_minutes']; ?> min
                </span>
            </div>
            
            <!-- Stats -->
            <div style="display: flex; gap: 1rem; margin-bottom: 1rem; font-size: 0.875rem; color: #6b7280;">
                <span>
                    <i class="fas fa-users"></i> <?php echo $routine['followers']; ?> followers
                </span>
                <?php if ($routine['avg_rating'] > 0): ?>
                    <span>
                        <i class="fas fa-star" style="color: #fbbf24;"></i> 
                        <?php echo number_format($routine['avg_rating'], 1); ?> 
                        (<?php echo $routine['feedback_count']; ?>)
                    </span>
                <?php endif; ?>
            </div>
            
            <!-- Action Buttons -->
            <div class="routine-actions" style="display: flex; gap: 0.5rem; margin-top: auto;"><!-- Let both actions wrap together when enlarged. -->
                <a href="<?php echo $detailPageUrl; ?>?id=<?php echo $routine['routine_id']; ?>" 
                   class="btn <?php echo $showFollowButton ? 'btn-outline' : 'btn-primary'; ?> btn-sm" 
                   style="flex: 1; text-align: center;">
                    <i class="fas fa-eye"></i> View Details
                </a>
                <?php if ($showFollowButton): ?>
                    <?php if ($isFollowing): ?>
                        <a href="<?php echo $followActionUrl; ?>?action=unfollow&routine_id=<?php echo $routine['routine_id']; ?>" 
                           class="btn btn-secondary btn-sm" 
                           onclick="return confirm('Are you sure you want to unfollow this routine?');">
                            <i class="fas fa-check"></i> Following
                        </a>
                    <?php else: ?>
                        <a href="<?php echo $followActionUrl; ?>?action=follow&routine_id=<?php echo $routine['routine_id']; ?>" 
                           class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Follow
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Render pagination HTML
 * 
 * @param int $currentPage Current page number
 * @param int $totalPages Total number of pages
 * @param array $filters Current filter values
 * @param string $baseUrl Base URL for pagination links
 * @return string HTML for pagination
 */
function renderRoutinesPagination($currentPage, $totalPages, $filters, $baseUrl) {
    if ($totalPages <= 1) {
        return '';
    }
    
    $category = urlencode($filters['category'] ?? '');
    $difficulty = urlencode($filters['difficulty'] ?? '');
    $search = urlencode($filters['search'] ?? '');
    
    ob_start();
    ?>
    <!-- Scope compact paging controls to result lists while preserving desktop spacing. -->
    <div class="result-pages" style="display: flex; justify-content: center; gap: 0.5rem; margin-top: 2rem;">
        <?php if ($currentPage > 1): ?>
            <a href="?page=<?php echo $currentPage - 1; ?>&category=<?php echo $category; ?>&difficulty=<?php echo $difficulty; ?>&search=<?php echo $search; ?>" 
                class="btn btn-outline" aria-label="Previous page"><?php /* Keep an accessible name when only the arrow fits. */ ?>
                <i class="fas fa-chevron-left"></i> Previous
            </a>
        <?php endif; ?>
        
        <?php for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++): ?>
            <a href="?page=<?php echo $i; ?>&category=<?php echo $category; ?>&difficulty=<?php echo $difficulty; ?>&search=<?php echo $search; ?>" 
               class="btn <?php echo $i === $currentPage ? 'btn-primary' : 'btn-outline'; ?>">
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>
        
        <?php if ($currentPage < $totalPages): ?>
            <a href="?page=<?php echo $currentPage + 1; ?>&category=<?php echo $category; ?>&difficulty=<?php echo $difficulty; ?>&search=<?php echo $search; ?>" 
                class="btn btn-outline" aria-label="Next page"><?php /* Name the forward action independently of the visible text. */ ?>
                Next <i class="fas fa-chevron-right"></i>
            </a>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Save exercises for a workout routine
 *
 * @param Database $db Database instance
 * @param int $routineId Routine ID
 * @param array $exercises Array of exercise data
 * @return array Array of error messages
 */
function saveExercises($db, $routineId, $exercises) {
    $errors = [];
    $orderPosition = 1;

    foreach ($exercises as $exercise) {
        // Skip empty exercises
        if (empty(trim($exercise['exercise_name'] ?? ''))) {
            continue;
        }

        $exerciseName = sanitize($exercise['exercise_name'] ?? '');
        $description = sanitize($exercise['description'] ?? '');
        $sets = !empty($exercise['sets']) ? (int)$exercise['sets'] : null;
        $reps = !empty($exercise['reps']) ? (int)$exercise['reps'] : null;
        $durationSeconds = !empty($exercise['duration_seconds']) ? (int)$exercise['duration_seconds'] : null;
        $restSeconds = !empty($exercise['rest_seconds']) ? (int)$exercise['rest_seconds'] : null;

        // Validate that at least one of sets/reps or duration is provided
        if (empty($sets) && empty($reps) && empty($durationSeconds)) {
            $errors[] = "Exercise '{$exerciseName}' must have either sets/reps or duration.";
            continue;
        }

        $query = "INSERT INTO routine_exercises 
                 (routine_id, exercise_name, description, sets, reps, duration_seconds, rest_seconds, order_position) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $params = [$routineId, $exerciseName, $description, $sets, $reps, $durationSeconds, $restSeconds, $orderPosition];

        if (!$db->execute($query, $params)) {
            $errors[] = "Failed to save exercise '{$exerciseName}'.";
        }

        $orderPosition++;
    }

    return $errors;
}

/**
 * Recalculate and update a trainer's average rating and total review count.
 */
function updateTrainerRating($db, $trainerId) {
    if (empty($trainerId)) {
        return false;
    }

    $stats = $db->selectOne(
        "SELECT COUNT(*) AS total_reviews, COALESCE(ROUND(AVG(rating), 2), 0) AS avg_rating
         FROM user_feedback
         WHERE trainer_id = ?",
        [(int)$trainerId]
    );

    if (!$stats) {
        return false;
    }

    return $db->execute(
        "UPDATE trainers SET rating = ?, total_reviews = ? WHERE trainer_id = ?",
        [(float)$stats['avg_rating'], (int)$stats['total_reviews'], (int)$trainerId]
    );
}

/**
 * Ensure a trainer profile row exists for a user with the 'trainer' role.
 */
function ensureTrainerProfile($db, $userId) {
    $userId = (int)$userId;
    if ($userId <= 0) {
        return false;
    }

    return (bool)$db->execute(
        "INSERT IGNORE INTO trainers (user_id) VALUES (?)",
        [$userId]
    );
}

/**
 * Synchronize workout_routines.followers_count from user_routines.
 */
function syncRoutineFollowersCount($db, $routineId) {
    $routineId = (int)$routineId;
    if ($routineId <= 0) {
        return false;
    }

    return (bool)$db->execute(
        "UPDATE workout_routines
         SET followers_count = (
             SELECT COUNT(*) FROM user_routines WHERE routine_id = ?
         )
         WHERE routine_id = ?",
        [$routineId, $routineId]
    );
}

