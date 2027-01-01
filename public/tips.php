<?php
/**
 * Public Fitness Tips Page
 * View fitness tips without login required
 */
require_once __DIR__ . '/../includes/init.php';

$pageTitle = 'Fitness Tips - ' . APP_NAME;
$db = Database::getInstance();

// Get filter parameters
$category = $_GET['category'] ?? '';
$search = cleanInput($_GET['search'] ?? '');
$featured = isset($_GET['featured']) ? 1 : null;
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 30;
$offset = ($page - 1) * $perPage;

// Build query
$whereConditions = ["fitness_tips.status = 'published'"];
$params = [];

if (!empty($category)) {
    $whereConditions[] = "fitness_tips.category = ?";
    $params[] = $category;
}

if ($featured !== null) {
    $whereConditions[] = "fitness_tips.is_featured = ?";
    $params[] = $featured;
}

if (!empty($search)) {
    $whereConditions[] = "(fitness_tips.title LIKE ? OR fitness_tips.content LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$whereClause = implode(' AND ', $whereConditions);

// Get total count (use separate params array)
$countQuery = "SELECT COUNT(*) as total FROM fitness_tips WHERE $whereClause";
$countParams = $params; // Copy params for count query
$countResult = $db->selectOne($countQuery, $countParams);
$totalCount = $countResult ? (int)$countResult['total'] : 0;
$totalPages = ceil($totalCount / $perPage);

// Get tips (add LIMIT and OFFSET to params)
// Replace fitness_tips with ft alias in WHERE clause for the main query
$queryWhereClause = str_replace('fitness_tips.', 'ft.', $whereClause);
$query = "SELECT 
            ft.*
          FROM fitness_tips ft
          WHERE $queryWhereClause
          ORDER BY ft.is_featured DESC, ft.created_at DESC
          LIMIT ? OFFSET ?";

$queryParams = $params; // Copy params for main query
$queryParams[] = $perPage;
$queryParams[] = $offset;
$tips = $db->select($query, $queryParams);
$tips = $tips ? $tips : []; // Ensure it's an array

// Get categories for filter
$categories = $db->select("SELECT DISTINCT category FROM fitness_tips WHERE status = 'published' ORDER BY category");
$categories = $categories ? $categories : []; // Ensure it's an array

include __DIR__ . '/../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
    <!-- Page Header -->
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin-bottom: 0.5rem;">
            <i class="fas fa-lightbulb"></i> Fitness Tips
        </h1>
        <p style="color: #6b7280;">Expert advice and tips to help you achieve your fitness goals</p>
    </div>
    
    <!-- Filters -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-body">
            <!-- filter-form: wrapping flex bar so fields drop to a new row instead of clipping on small screens -->
            <form method="GET" action="" class="filter-form">
                <div class="form-group filter-search" style="margin: 0;">
                    <label for="search">Search</label>
                    <input type="text" id="search" name="search" 
                           value="<?php echo e($search); ?>" 
                           placeholder="Search tips..." class="form-control">
                </div>
                
                <div class="form-group" style="margin: 0;">
                    <label for="category">Category</label>
                    <select id="category" name="category" class="form-control">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category']; ?>" 
                                    <?php echo $category === $cat['category'] ? 'selected' : ''; ?>>
                                <?php echo ucfirst(str_replace('_', ' ', $cat['category'])); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group" style="margin: 0;">
                    <label>&nbsp;</label>
                    <div style="display: flex; align-items: center; gap: 0.5rem; padding-top: 0.5rem;">
                        <input type="checkbox" id="featured" name="featured" value="1" 
                               <?php echo $featured ? 'checked' : ''; ?>>
                        <label for="featured" style="margin: 0; cursor: pointer;">Featured Only</label>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Filter
                </button>
            </form>
            
            <?php if (!empty($search) || !empty($category) || $featured): ?>
                <div style="margin-top: 1rem;">
                    <a href="<?php echo APP_URL; ?>/public/tips.php" class="btn btn-outline btn-sm">
                        <i class="fas fa-times"></i> Clear Filters
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Results Count -->
    <div style="margin-bottom: 1rem; color: #6b7280;">
        <p>Showing <?php echo count($tips); ?> of <?php echo $totalCount; ?> tips</p>
    </div>
    
    <!-- Tips Grid -->
    <?php if (empty($tips)): ?>
        <div class="card" style="text-align: center; padding: 3rem;">
            <i class="fas fa-lightbulb" style="font-size: 3rem; color: #e5e7eb; margin-bottom: 1rem;"></i>
            <p style="color: #6b7280; margin-bottom: 1rem;">No tips found matching your criteria.</p>
            <a href="<?php echo APP_URL; ?>/public/tips.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> View All Tips
            </a>
        </div>
    <?php else: ?>
        <!-- min(100%, 320px) prevents cards from overflowing narrow phones -->
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 320px), 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
            <?php foreach ($tips as $tip): ?>
                <div class="card tip-card" 
                     style="display: flex; flex-direction: column; cursor: pointer; transition: transform 0.2s ease, box-shadow 0.2s ease; <?php echo $tip['is_featured'] ? 'border: 2px solid #f59e0b;' : ''; ?>"
                     data-tip-id="<?php echo $tip['tip_id']; ?>"
                     data-tip-title="<?php echo htmlspecialchars($tip['title'], ENT_QUOTES, 'UTF-8'); ?>"
                     data-tip-content="<?php echo htmlspecialchars($tip['content'], ENT_QUOTES, 'UTF-8'); ?>"
                     data-tip-category="<?php echo htmlspecialchars($tip['category'], ENT_QUOTES, 'UTF-8'); ?>"
                     data-tip-date="<?php echo date('F d, Y', strtotime($tip['created_at'])); ?>"
                     data-tip-views="<?php echo $tip['views']; ?>"
                     data-tip-featured="<?php echo $tip['is_featured'] ? '1' : '0'; ?>">
                    <div class="card-body" style="flex: 1; display: flex; flex-direction: column;">
                        <!-- Tip Header -->
                        <div style="margin-bottom: 1rem;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
                                <h3 style="font-size: 1.25rem; margin: 0; color: var(--dark-color); flex: 1;">
                                    <?php echo sanitize($tip['title']); ?>
                                </h3>
                                <?php if ($tip['is_featured']): ?>
                                    <i class="fas fa-star" style="color: #f59e0b; margin-left: 0.5rem;"></i>
                                <?php endif; ?>
                            </div>
                            <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                                <span style="padding: 0.25rem 0.5rem; background-color: #e0e7ff; color: #4338ca; 
                                            border-radius: 4px; font-size: 0.75rem; font-weight: 600;">
                                    <?php echo ucfirst(str_replace('_', ' ', $tip['category'])); ?>
                                </span>
                            </div>
                        </div>
                        
                        <!-- Tip Content -->
                        <p style="color: #6b7280; font-size: 0.875rem; margin-bottom: 1rem; flex: 1;">
                            <?php echo substr(sanitize($tip['content']), 0, 150); ?>
                            <?php echo strlen($tip['content']) > 150 ? '...' : ''; ?>
                        </p>
                        
                        <!-- Stats -->
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.875rem; color: #6b7280;">
                            <div style="display: flex; gap: 1rem;">
                                <span>
                                    <i class="fas fa-eye"></i> <?php echo $tip['views']; ?> views
                                </span>
                                <span>
                                    <i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($tip['created_at'])); ?>
                                </span>
                            </div>
                            <?php if (strlen($tip['content']) > 150): ?>
                                <span style="color: #667eea; font-size: 0.75rem; font-weight: 500;">
                                    <i class="fas fa-chevron-right"></i> Click to view
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <!-- Allow pagination buttons to wrap cleanly on phones -->
        <?php if ($totalPages > 1): ?>
            <!-- Scope compact paging controls to result lists while preserving desktop spacing. -->
            <div class="result-pages" style="display: flex; justify-content: center; flex-wrap: wrap; gap: 0.5rem; margin-top: 2rem;">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?><?php echo $featured ? '&featured=1' : ''; ?>" 
                        class="btn btn-outline" aria-label="Previous page"><?php /* Keep an accessible name when only the arrow fits. */ ?>
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?page=<?php echo $i; ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?><?php echo $featured ? '&featured=1' : ''; ?>" 
                       class="btn <?php echo $i === $page ? 'btn-primary' : 'btn-outline'; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?><?php echo $featured ? '&featured=1' : ''; ?>" 
                        class="btn btn-outline" aria-label="Next page"><?php /* Name the forward action independently of the visible text. */ ?>
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
    
    <!-- Call to Action -->
    <?php if (!isLoggedIn()): ?>
        <div class="card" style="margin-top: 3rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-align: center; padding: 2rem;">
            <h2 style="color: white; margin-bottom: 1rem;">Ready to Start Your Fitness Journey?</h2>
            <p style="color: rgba(255,255,255,0.9); margin-bottom: 1.5rem;">Join our community to track your progress, follow routines, and achieve your goals!</p>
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

<!-- Tip Detail Modal -->
<div id="tipModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; 
                          background: rgba(0, 0, 0, 0.6); backdrop-filter: blur(4px); z-index: 1000; 
                          overflow-y: auto; padding: 2rem; opacity: 0; transition: opacity 0.3s ease;">
    <!-- width: 100% with max-width keeps modal margins clean on small phones -->
    <div id="tipModalContent" style="width: 100%; max-width: 700px; margin: 2rem auto; background: white; border-radius: 16px; 
                                      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); overflow: hidden;
                                      transform: translateY(20px) scale(0.95); transition: transform 0.3s ease;">
        <!-- Modal Header -->
        <div style="position: relative; padding: 1.5rem 2rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <!-- Name the icon so keyboard and screen reader users can identify the close action. -->
            <button id="tipModalClose" type="button" aria-label="Close fitness tip"
                    style="position: absolute; top: 1rem; right: 1rem; background: rgba(255,255,255,0.2); 
                           border: none; color: white; width: 36px; height: 36px; border-radius: 50%; 
                           cursor: pointer; font-size: 1.25rem; display: flex; align-items: center; 
                           justify-content: center; transition: background 0.2s ease;">
                <i class="fas fa-times"></i>
            </button>
            <div id="tipModalFeatured" style="display: none; margin-bottom: 0.5rem;">
                <span style="background: rgba(245, 158, 11, 0.9); color: white; padding: 0.25rem 0.75rem; 
                             border-radius: 20px; font-size: 0.75rem; font-weight: 600;">
                    <i class="fas fa-star"></i> Featured Tip
                </span>
            </div>
            <h2 id="tipModalTitle" style="color: white; margin: 0; font-size: 1.5rem; padding-right: 2.5rem;"></h2>
        </div>
        
        <!-- Modal Meta -->
        <div style="padding: 1rem 2rem; background: #f9fafb; border-bottom: 1px solid #e5e7eb; 
                    display: flex; flex-wrap: wrap; gap: 1rem; align-items: center;">
            <span id="tipModalCategory" style="padding: 0.375rem 0.75rem; background: #e0e7ff; color: #4338ca; 
                                               border-radius: 6px; font-size: 0.8rem; font-weight: 600;"></span>
            <span style="color: #6b7280; font-size: 0.875rem;">
                <i class="fas fa-calendar-alt"></i> <span id="tipModalDate"></span>
            </span>
            <span style="color: #6b7280; font-size: 0.875rem;">
                <i class="fas fa-eye"></i> <span id="tipModalViews"></span> views
            </span>
        </div>
        
        <!-- Modal Body -->
        <div style="padding: 2rem;">
            <div id="tipModalBody" style="color: #374151; font-size: 1rem; line-height: 1.7; 
                                          white-space: pre-wrap; word-wrap: break-word;"></div>
        </div>
    </div>
</div>

<style>
    #tipModalClose:hover {
        background: rgba(255,255,255,0.35) !important;
    }
    
    .tip-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15) !important;
    }
    
    @media (max-width: 768px) {
        #tipModal {
            padding: 1rem !important;
        }
        #tipModalContent {
            margin: 1rem auto !important;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('tipModal');
    const modalContent = document.getElementById('tipModalContent');
    const modalTitle = document.getElementById('tipModalTitle');
    const modalCategory = document.getElementById('tipModalCategory');
    const modalDate = document.getElementById('tipModalDate');
    const modalViews = document.getElementById('tipModalViews');
    const modalBody = document.getElementById('tipModalBody');
    const modalFeatured = document.getElementById('tipModalFeatured');
    const closeBtn = document.getElementById('tipModalClose');
    const smallScreen = matchMedia('(max-width: 1024px)'); // Keep tip previews keyboard accessible through tablet landscape widths.
    let opener; // Track the selected article so focus can return to it.
    
    // Open modal function
    function openModal(button) {
        const tipId = button.getAttribute('data-tip-id');
        const title = button.getAttribute('data-tip-title');
        const content = button.getAttribute('data-tip-content');
        const category = button.getAttribute('data-tip-category');
        const date = button.getAttribute('data-tip-date');
        const views = button.getAttribute('data-tip-views');
        const featured = button.getAttribute('data-tip-featured') === '1';
        
        // Populate modal
        modalTitle.textContent = title;
        modalCategory.textContent = category.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
        modalDate.textContent = date;
        modalViews.textContent = views;
        modalBody.textContent = content;
        modalFeatured.style.display = featured ? 'block' : 'none';
        
        // Prevent body scroll and compensate for scrollbar width to avoid jitter
        const scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;
        document.body.style.overflow = 'hidden';
        document.body.style.paddingRight = scrollbarWidth + 'px';
        
        // Show modal with animation
        modal.style.display = 'block';
        if (smallScreen.matches) { // Keep the close button reachable when reopening a long article.
            opener = button; // Remember which card initiated this dialog.
            modal.scrollTop = 0; // Start each article at the heading.
            closeBtn.focus({preventScroll: true}); // Expose the close action without moving the page.
        } // Preserve desktop opening behavior.
        
        // Trigger animation
        requestAnimationFrame(() => {
            modal.style.opacity = '1';
            modalContent.style.transform = 'translateY(0) scale(1)';
        });
        
        // Increment view count via AJAX
        incrementTipView(tipId);
    }
    
    // Function to increment tip view count
    function incrementTipView(tipId) {
        fetch('<?php echo APP_URL; ?>/public/increment-tip-view.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'tip_id=' + encodeURIComponent(tipId)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.incremented && data.new_views) {
                // Update the view count in the modal
                modalViews.textContent = data.new_views;
                
                // Also update the view count in the card on the page
                const cardViewElement = document.querySelector(`[data-tip-id="${tipId}"]`)
                    ?.closest('.card')
                    ?.querySelector('.fas.fa-eye')
                    ?.parentElement;
                
                if (cardViewElement) {
                    cardViewElement.innerHTML = '<i class="fas fa-eye"></i> ' + data.new_views + ' views';
                }
            }
        })
        .catch(error => {
            console.error('Error incrementing view count:', error);
            // Silently fail - don't disrupt user experience
        });
    }
    
    // Close modal function
    function closeModal() {
        modal.style.opacity = '0';
        modalContent.style.transform = 'translateY(20px) scale(0.95)';
        
        setTimeout(() => {
            modal.style.display = 'none';
            document.body.style.overflow = '';
            document.body.style.paddingRight = ''; // Remove padding compensation
            opener?.focus({preventScroll: true}); // Return mobile keyboard focus to the original article.
            opener = null; // Avoid restoring focus after a subsequent desktop interaction.
        }, 300);
    }
    
    // Add click event to all tip cards (makes entire card clickable)
    document.querySelectorAll('.tip-card').forEach(card => {
        const syncCard = () => { // Enable keyboard discovery only in the mobile layout.
            if (smallScreen.matches) card.tabIndex = 0; // Include each interactive preview in phone and tablet tab order.
            else card.removeAttribute('tabindex'); // Restore the original PC tab sequence.
        }; // End per-card focus setup.
        syncCard(); // Apply the current screen mode on load.
        smallScreen.addEventListener('change', syncCard); // Update on rotation across the breakpoint.
        card.addEventListener('keydown', event => { // Offer keyboard activation alongside touch.
            if (!smallScreen.matches || event.target !== card || !['Enter', ' '].includes(event.key)) return; // Preserve other keys and nested controls.
            event.preventDefault(); // Avoid scrolling when Space opens the article.
            card.click(); // Reuse the existing modal handler.
        }); // End card activation.
        card.addEventListener('click', function() {
            openModal(this);
        });
    });
    
    // Close modal events
    closeBtn.addEventListener('click', closeModal);
    
    // Close on backdrop click
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeModal();
        }
    });
    
    // Close on Escape key
    document.addEventListener('keydown', function(e) {
        if (smallScreen.matches && e.key === 'Tab' && modal.style.display === 'block') { // The close button is the only interactive item in this overlay.
            e.preventDefault(); // Prevent focus moving behind the dialog.
            closeBtn.focus(); // Keep both Tab directions inside the open article.
        } // Leave normal page navigation untouched when closed.
        if (e.key === 'Escape' && modal.style.display === 'block') {
            closeModal();
        }
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

