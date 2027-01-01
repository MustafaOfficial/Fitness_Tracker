<?php
/**
 * Login Page
 * Handles user authentication for all roles (admin, trainer, user)
 */
require_once __DIR__ . '/../includes/init.php';

// If already logged in, redirect to appropriate dashboard
if (isLoggedIn()) {
    $role = getCurrentUserRole();
    if ($role === 'admin') {
        redirect(APP_URL . '/modules/admin/dashboard.php');
    } elseif ($role === 'trainer') {
        redirect(APP_URL . '/modules/trainer/dashboard.php');
    } else {
        redirect(APP_URL . '/modules/user/dashboard.php');
    }
}

$pageTitle = 'Login - ' . APP_NAME;
$error = '';
$email = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $clientIp = getClientIp();
    $emailKey = $clientIp . '|' . strtolower($email);

    $ipLimit = checkRateLimit('login_ip', $clientIp, 15, 900);
    $emailLimit = checkRateLimit('login_email', $emailKey, 5, 900);

    if (!$ipLimit['allowed'] || !$emailLimit['allowed']) {
        $waitSeconds = max($ipLimit['retry_after'], $emailLimit['retry_after']);
        $waitMinutes = max(1, (int)ceil($waitSeconds / 60));
        $error = "Too many failed login attempts. Please try again in {$waitMinutes} minute(s).";
    } elseif (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } elseif (!isValidEmail($email)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Check credentials
        $db = Database::getInstance();
        $query = "SELECT user_id, email, password_hash, first_name, last_name, role, status 
                  FROM users WHERE email = ? LIMIT 1";
        $user = $db->selectOne($query, [$email]);
        
        if ($user && verifyPassword($password, $user['password_hash'])) {
            // Check account status
            if ($user['status'] !== 'active') {
                recordRateLimitAttempt('login_ip', $clientIp, 900);
                recordRateLimitAttempt('login_email', $emailKey, 900);
                $error = 'Your account is ' . $user['status'] . '. Please contact support.';
            } else {
                // Clear rate limits and regenerate session ID to prevent session fixation
                clearRateLimit('login_ip', $clientIp);
                clearRateLimit('login_email', $emailKey);
                session_regenerate_id(true);

                // Login successful
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['last_activity'] = time();
                
                // Update last login
                $db->execute("UPDATE users SET last_login = NOW() WHERE user_id = ?", [$user['user_id']]);
                
                // Log activity
                logActivity($user['user_id'], 'login', 'User logged in successfully');
                
                // Redirect based on role
                if ($user['role'] === 'admin') {
                    redirect(APP_URL . '/modules/admin/dashboard.php');
                } elseif ($user['role'] === 'trainer') {
                    redirect(APP_URL . '/modules/trainer/dashboard.php');
                } else {
                    redirect(APP_URL . '/modules/user/dashboard.php');
                }
            }
        } else {
            recordRateLimitAttempt('login_ip', $clientIp, 900);
            recordRateLimitAttempt('login_email', $emailKey, 900);
            $error = 'Invalid email or password.';
            // Log failed attempt
            if ($user) {
                logActivity($user['user_id'], 'login_failed', 'Failed login attempt');
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/responsive.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 2rem;
        }
        
        .login-box {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 450px;
            width: 100%;
            padding: 3rem;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .login-header i {
            font-size: 3rem;
            color: #667eea;
            margin-bottom: 1rem;
        }
        
        .login-header h1 {
            font-size: 2rem;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }
        
        .login-header p {
            color: #6b7280;
            font-size: 1rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .input-group {
            position: relative;
        }
        
        .input-group i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 1.125rem;
        }
        
        .input-group input {
            padding-left: 3rem;
        }
        
        .form-check {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }
        
        .form-check input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .form-check label {
            cursor: pointer;
            color: #6b7280;
            margin: 0;
        }
        
        .demo-login {
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .demo-buttons {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .5rem;
            margin: .6rem 0;
        }

        .demo-buttons button {
            display: grid;
            width: 100%;
            gap: .4rem;
            padding: .75rem 0;
            border: 1px solid #c7d2fe;
            border-radius: 8px;
            background: #eef2ff;
            color: #4338ca;
            cursor: pointer;
            font-family: inherit;
            font-size: .875rem;
            font-weight: 600;
        }

        .demo-buttons button:hover, .demo-buttons button:focus-visible {
            background: #4338ca;
            color: white;
        }

        .demo-login small { color: #4b5563; }

        @media (max-width: 480px) {
            .login-container, .login-box { padding: 1rem; }
        }

        .login-footer {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e5e7eb;
        }
        
        .login-footer p {
            color: #6b7280;
            margin-bottom: 0.5rem;
        }
        
        .login-footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .login-footer a:hover {
            text-decoration: underline;
        }
        
        .back-home {
            text-align: center;
            margin-top: 1.5rem;
        }
        
        .back-home a {
            color: white;
            text-decoration: none;
            font-size: 1rem;
        }
        
        .back-home a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div>
            <div class="login-box">
                <div class="login-header">
                    <i class="fas fa-dumbbell"></i>
                    <h1>Welcome Back</h1>
                    <p>Sign in to continue to <?php echo APP_NAME; ?></p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-error" style="margin-bottom: 1.5rem;">
                        <span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span>
                        <span class="alert-message"><?php echo sanitize($error); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (APP_ENV === 'demo'): ?>
                    <section class="demo-login" aria-label="Demo login">
                        <strong>Try a demo account</strong>
                        <div class="demo-buttons">
                            <form method="POST">
                                <input type="hidden" name="email" value="admin@fitness.com">
                                <input type="hidden" name="password" value="password123">
                                <button type="submit">
                                    <i class="fas fa-user-shield" aria-hidden="true"></i> Admin
                                </button>
                            </form>
                            <form method="POST">
                                <input type="hidden" name="email" value="trainer@fitness.com">
                                <input type="hidden" name="password" value="password123">
                                <button type="submit">
                                    <i class="fas fa-dumbbell" aria-hidden="true"></i> Trainer
                                </button>
                            </form>
                            <form method="POST">
                                <input type="hidden" name="email" value="user@fitness.com">
                                <input type="hidden" name="password" value="password123">
                                <button type="submit">
                                    <i class="fas fa-user" aria-hidden="true"></i> User
                                </button>
                            </form>
                        </div>
                        <small>Shared demo. Please use sample data only.</small>
                    </section>
                <?php endif; ?>

                <form method="POST" action="" data-validate>
                    <div class="form-group">
                        <label class="form-label" for="email">
                            <i class="fas fa-envelope"></i> Email Address
                        </label>
                        <div class="input-group">
                            <i class="fas fa-envelope"></i>
                            <input 
                                type="email" 
                                class="form-control" 
                                id="email" 
                                name="email" 
                                placeholder="Enter your email"
                                value="<?php echo sanitize($email); ?>"
                                required
                                autocomplete="email"
                            >
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="password">
                            <i class="fas fa-lock"></i> Password
                        </label>
                        <div class="input-group">
                            <i class="fas fa-lock"></i>
                            <input 
                                type="password" 
                                class="form-control" 
                                id="password" 
                                name="password" 
                                placeholder="Enter your password"
                                required
                                autocomplete="current-password"
                            >
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.875rem; font-size: 1.125rem;">
                        <i class="fas fa-sign-in-alt"></i> Sign In
                    </button>
                </form>
                
                <div class="login-footer">
                    <p>Don't have an account? <a href="<?php echo APP_URL; ?>/public/register.php">Sign up here</a></p>
                    <p><a href="<?php echo APP_URL; ?>/public/forgot-password.php">Forgot your password?</a></p>
                </div>
            </div>
            
            <div class="back-home">
                <a href="<?php echo APP_URL; ?>">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="<?php echo APP_URL; ?>/assets/js/main.js"></script>
</body>
</html>
