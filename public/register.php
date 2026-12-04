<?php
/**
 * Registration Page
 * Handles new user registration
 */
require_once __DIR__ . '/../includes/init.php';

// If already logged in, redirect to dashboard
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

$pageTitle = 'Register - ' . APP_NAME;
$errors = [];
$formData = [
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'date_of_birth' => '',
    'gender' => '',
    'height' => '',
    'weight' => '',
    'phone' => '',
    'fitness_goal' => ''
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clientIp = getClientIp();
    $registerLimit = checkRateLimit('register_ip', $clientIp, 10, 900);

    // Sanitize inputs
    $formData['first_name'] = sanitize($_POST['first_name'] ?? '');
    $formData['last_name'] = sanitize($_POST['last_name'] ?? '');
    $formData['email'] = sanitize($_POST['email'] ?? '');
    $formData['date_of_birth'] = sanitize($_POST['date_of_birth'] ?? '');
    $formData['gender'] = sanitize($_POST['gender'] ?? '');
    $formData['height'] = sanitize($_POST['height'] ?? '');
    $formData['weight'] = sanitize($_POST['weight'] ?? '');
    $formData['phone'] = sanitize($_POST['phone'] ?? '');
    $formData['fitness_goal'] = sanitize($_POST['fitness_goal'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $agree_terms = isset($_POST['agree_terms']);

    if (!$registerLimit['allowed']) {
        $waitMinutes = max(1, (int)ceil($registerLimit['retry_after'] / 60));
        $errors[] = "Too many registration attempts. Please try again in {$waitMinutes} minute(s).";
    } else {
        recordRateLimitAttempt('register_ip', $clientIp, 900);
    }
    
    // Validation
    if (empty($formData['first_name'])) {
        $errors[] = 'First name is required.';
    }
    
    if (empty($formData['last_name'])) {
        $errors[] = 'Last name is required.';
    }
    
    if (empty($formData['email'])) {
        $errors[] = 'Email is required.';
    } elseif (!isValidEmail($formData['email'])) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }
    
    if (!$agree_terms) {
        $errors[] = 'You must agree to the terms and conditions.';
    }
    
    // Check if email already exists
    if (empty($errors)) {
        $db = Database::getInstance();
        $existingUser = $db->selectOne("SELECT user_id FROM users WHERE email = ?", [$formData['email']]);
        
        if ($existingUser) {
            $errors[] = 'An account with this email already exists.';
        }
    }
    
    // If no errors, create account
    if (empty($errors)) {
        $db = Database::getInstance();
        
        // Hash password
        $passwordHash = hashPassword($password);
        
        // Insert user
        $query = "INSERT INTO users (
            email, password_hash, first_name, last_name, role, status,
            date_of_birth, gender, height, weight, phone, fitness_goal,
            created_at
        ) VALUES (?, ?, ?, ?, 'user', 'active', ?, ?, ?, ?, ?, ?, NOW())";
        
        $params = [
            $formData['email'],
            $passwordHash,
            $formData['first_name'],
            $formData['last_name'],
            $formData['date_of_birth'] ?: null,
            $formData['gender'] ?: null,
            $formData['height'] ?: null,
            $formData['weight'] ?: null,
            $formData['phone'] ?: null,
            $formData['fitness_goal'] ?: null
        ];
        
        if ($db->execute($query, $params)) {
            $userId = $db->lastInsertId();
            
            // Log activity
            logActivity($userId, 'register', 'New user registration');
            
            // Regenerate session ID to prevent session fixation, then auto-login
            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_email'] = $formData['email'];
            $_SESSION['user_name'] = $formData['first_name'] . ' ' . $formData['last_name'];
            $_SESSION['user_role'] = 'user';
            $_SESSION['last_activity'] = time();
            
            // Set success message
            setFlashMessage('success', 'Welcome to ' . APP_NAME . '! Your account has been created successfully.');
            
            // Redirect to user dashboard
            redirect(APP_URL . '/modules/user/dashboard.php');
        } else {
            $errors[] = 'Registration failed. Please try again.';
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
        .register-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 3rem 1rem;
        }
        
        .register-box {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 700px;
            width: 100%;
            margin: 0 auto;
            padding: 3rem;
        }
        
        .register-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .register-header i {
            font-size: 3rem;
            color: #667eea;
            margin-bottom: 1rem;
        }
        
        .register-header h1 {
            font-size: 2rem;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }
        
        .register-header p {
            color: #6b7280;
            font-size: 1rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }
        
        .form-section {
            margin-bottom: 2rem;
        }
        
        .form-section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #667eea;
        }
        
        .form-check {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }
        
        .form-check input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin-top: 0.25rem;
            cursor: pointer;
            flex-shrink: 0;
        }
        
        .form-check label {
            cursor: pointer;
            color: #6b7280;
            margin: 0;
            line-height: 1.6;
        }
        
        .form-check label a {
            color: #667eea;
            text-decoration: none;
        }
        
        .form-check label a:hover {
            text-decoration: underline;
        }
        
        .register-footer {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e5e7eb;
        }
        
        .register-footer p {
            color: #6b7280;
        }
        
        .register-footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .register-footer a:hover {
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
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .register-box {
                padding: 2rem 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-box">
            <div class="register-header">
                <i class="fas fa-user-plus"></i>
                <h1>Create Your Account</h1>
                <p>Join <?php echo APP_NAME; ?> and start your fitness journey today</p>
            </div>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error" style="margin-bottom: 1.5rem;">
                    <span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span>
                    <div class="alert-message">
                        <strong>Please correct the following errors:</strong>
                        <ul style="margin: 0.5rem 0 0 1.5rem;">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo sanitize($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" data-validate>
                <!-- Basic Information -->
                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-user"></i> Basic Information
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="first_name">First Name *</label>
                            <input 
                                type="text" 
                                class="form-control" 
                                id="first_name" 
                                name="first_name" 
                                placeholder="Enter first name"
                                value="<?php echo sanitize($formData['first_name']); ?>"
                                required
                            >
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="last_name">Last Name *</label>
                            <input 
                                type="text" 
                                class="form-control" 
                                id="last_name" 
                                name="last_name" 
                                placeholder="Enter last name"
                                value="<?php echo sanitize($formData['last_name']); ?>"
                                required
                            >
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="email">Email Address *</label>
                        <input 
                            type="email" 
                            class="form-control" 
                            id="email" 
                            name="email" 
                            placeholder="Enter email address"
                            value="<?php echo sanitize($formData['email']); ?>"
                            required
                        >
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="password">Password *</label>
                            <input 
                                type="password" 
                                class="form-control" 
                                id="password" 
                                name="password" 
                                placeholder="Minimum 8 characters"
                                required
                            >
                            <small style="color: #6b7280; font-size: 0.875rem;">Minimum <?php echo PASSWORD_MIN_LENGTH; ?> characters</small>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="confirm_password">Confirm Password *</label>
                            <input 
                                type="password" 
                                class="form-control" 
                                id="confirm_password" 
                                name="confirm_password" 
                                placeholder="Re-enter password"
                                required
                            >
                        </div>
                    </div>
                </div>
                
                <!-- Personal Details (Optional) -->
                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-id-card"></i> Personal Details (Optional)
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="date_of_birth">Date of Birth</label>
                            <input 
                                type="date" 
                                class="form-control" 
                                id="date_of_birth" 
                                name="date_of_birth"
                                value="<?php echo sanitize($formData['date_of_birth']); ?>"
                                max="<?php echo date('Y-m-d'); ?>"
                            >
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="gender">Gender</label>
                            <select class="form-control" id="gender" name="gender">
                                <option value="">Select gender</option>
                                <option value="male" <?php echo $formData['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                                <option value="female" <?php echo $formData['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                                <option value="other" <?php echo $formData['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="height">Height (cm)</label>
                            <input 
                                type="number" 
                                class="form-control" 
                                id="height" 
                                name="height" 
                                placeholder="e.g., 170"
                                value="<?php echo sanitize($formData['height']); ?>"
                                min="50"
                                max="300"
                                step="0.1"
                            >
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="weight">Weight (kg)</label>
                            <input 
                                type="number" 
                                class="form-control" 
                                id="weight" 
                                name="weight" 
                                placeholder="e.g., 70"
                                value="<?php echo sanitize($formData['weight']); ?>"
                                min="20"
                                max="500"
                                step="0.1"
                            >
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="phone">Phone Number</label>
                        <input 
                            type="tel" 
                            class="form-control" 
                            id="phone" 
                            name="phone" 
                            placeholder="+92-300-1234567"
                            value="<?php echo sanitize($formData['phone']); ?>"
                        >
                    </div>
                </div>
                
                <!-- Fitness Goals -->
                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-bullseye"></i> Fitness Goal (Optional)
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="fitness_goal">What's your primary fitness goal?</label>
                        <select class="form-control" id="fitness_goal" name="fitness_goal">
                            <option value="">Select your goal</option>
                            <option value="weight_loss" <?php echo $formData['fitness_goal'] === 'weight_loss' ? 'selected' : ''; ?>>Weight Loss</option>
                            <option value="muscle_gain" <?php echo $formData['fitness_goal'] === 'muscle_gain' ? 'selected' : ''; ?>>Muscle Gain</option>
                            <option value="maintain" <?php echo $formData['fitness_goal'] === 'maintain' ? 'selected' : ''; ?>>Maintain Fitness</option>
                            <option value="endurance" <?php echo $formData['fitness_goal'] === 'endurance' ? 'selected' : ''; ?>>Improve Endurance</option>
                            <option value="flexibility" <?php echo $formData['fitness_goal'] === 'flexibility' ? 'selected' : ''; ?>>Improve Flexibility</option>
                        </select>
                    </div>
                </div>
                
                <!-- Terms and Conditions -->
                <div class="form-check">
                    <input type="checkbox" id="agree_terms" name="agree_terms" required>
                    <label for="agree_terms">
                        I agree to the <a href="<?php echo APP_URL; ?>/public/terms.php" target="_blank">Terms of Service</a> 
                        and <a href="<?php echo APP_URL; ?>/public/privacy.php" target="_blank">Privacy Policy</a>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.875rem; font-size: 1.125rem;">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
            </form>
            
            <div class="register-footer">
                <p>Already have an account? <a href="<?php echo APP_URL; ?>/public/login.php">Sign in here</a></p>
            </div>
        </div>
        
        <div class="back-home">
            <a href="<?php echo APP_URL; ?>">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="<?php echo APP_URL; ?>/assets/js/main.js"></script>
</body>
</html>
