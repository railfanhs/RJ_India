<?php
require_once 'config.php';
require_once 'Database.php';
require_once 'Auth.php';

$auth = new Auth();
$db = Database::getInstance();

if ($auth->isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';
$step = $_POST['step'] ?? 'email';

if ($_POST) {
    if ($step === 'email') {
        $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
        if (!$email) {
            $error = 'Invalid email address';
        } else {
            $result = $auth->sendOTP($email, 'signup');
            if ($result['success']) {
                $success = $result['message'];
                $step = 'verify';
            } else {
                $error = $result['message'];
            }
        }
    } elseif ($step === 'verify') {
        $email = $_POST['email'];
        $otp = $_POST['otp'];
        
        $result = $auth->verifyOTP($email, $otp, 'signup');
        if ($result['success']) {
            $step = 'register';
            $success = 'Email verified! Please complete your registration.';
        } else {
            $error = $result['message'];
        }
    } elseif ($step === 'register') {
        $email = $_POST['email'];
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $confirmPassword = $_POST['confirm_password'];
        
        if (empty($username) || strlen($username) < 3) {
                $error = 'Username must be at least 3 characters long';
            } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
                $error = 'Username can only contain letters, numbers, and underscores';
            } elseif ($password !== $confirmPassword) {
                $error = 'Passwords do not match';
            } elseif (empty($_POST['gender'])) {
                $error = 'Gender is required';
            } elseif (empty($_POST['current_station_code'])) {
                $error = 'Current station code is required';
            } elseif (empty($_POST['fav_train_no'])) {
                $error = 'Favorite train number is required';
            } elseif (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Profile photo is required';
            } else {
            // Validate station codes if provided
            $homeStationCode = strtoupper(trim($_POST['home_station_code'] ?? ''));
            $currentStationCode = strtoupper(trim($_POST['current_station_code'] ?? ''));
            $trainNo = trim($_POST['fav_train_no'] ?? '');
            
            if (!empty($homeStationCode)) {
                $validStation = $db->fetch("SELECT Code FROM all_stn WHERE Code = ?", [$homeStationCode]);
                if (!$validStation) {
                    $error = 'Invalid home station code. Please select from suggestions.';
                }
            }
            
            if (!$error && !empty($currentStationCode)) {
                $validStation = $db->fetch("SELECT Code FROM all_stn WHERE Code = ?", [$currentStationCode]);
                if (!$validStation) {
                    $error = 'Invalid current station code. Please select from suggestions.';
                }
            }
            
            if (!$error && !empty($trainNo)) {
                $validTrain = $db->fetch("SELECT TRAIN_NUMBER FROM train_master WHERE TRAIN_NUMBER = ?", [$trainNo]);
                if (!$validTrain) {
                    $error = 'Invalid train number. Please select from suggestions.';
                }
            }
            
            if (!$error) {
                // Handle profile photo upload
                $profilePhotoPath = null;
                if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
                    $profilePhotoPath = handleProfilePhotoUpload($_FILES['profile_photo']);
                    if (!$profilePhotoPath) {
                        $error = 'Failed to upload profile photo';
                    }
                }
            }
            
            if (!$error) {
                // Collect profile data
                $profileData = [
                    'first_name' => trim($_POST['first_name'] ?? ''),
                    'last_name' => trim($_POST['last_name'] ?? ''),
                    'gender' => $_POST['gender'] ?? null,
                    'dob' => $_POST['dob'] ?? null,
                    'profile_photo' => $profilePhotoPath,
                    'bio' => trim($_POST['bio'] ?? ''),
                    'home_station_code' => $homeStationCode,
                    'current_station_code' => $currentStationCode,
                    'fav_train_no' => $trainNo,
                    'instagram_url' => trim($_POST['instagram_url'] ?? ''),
                    'youtube_url' => trim($_POST['youtube_url'] ?? ''),
                    'x_url' => trim($_POST['x_url'] ?? ''),
                    'website_url' => trim($_POST['website_url'] ?? '')
                ];
            
                $result = $auth->register($username, $email, $password, $profileData);
                if ($result['success']) {
                    // Auto login
                    $loginResult = $auth->login($username, $password);
                    if ($loginResult['success']) {
                        header('Location: index.php');
                        exit;
                    }
                } else {
                    $error = $result['message'];
                }
            }
        }
    }
}

function handleProfilePhotoUpload($file) {
    // Create upload directory
    $uploadDir = __DIR__ . '/uploads/profiles/' . date('Y') . '/' . date('m');
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/heic', 'image/heif'];
    if (!in_array($file['type'], $allowedTypes)) {
        return false;
    }
    
    // Validate file size (max 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        return false;
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filePath = $uploadDir . '/' . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        // Return relative path for database storage
        return 'uploads/profiles/' . date('Y') . '/' . date('m') . '/' . $filename;
    }
    
    return false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - RailJournal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --blue: #0f65c9;
            --green: #2e7d32;
            --orange: #ff9800;
            --text: #0f172a;
            --muted: #64748b;
            --bg: #ffffff;
            --border: #e2e8f0;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            min-height: 100vh;
            padding: 40px 20px;
        }
        
        .bg-glow {
            position: fixed;
            inset: -20vmax;
            z-index: -2;
            filter: blur(60px);
            background:
                radial-gradient(40vmax 35vmax at 20% 25%, rgba(15,101,201,.06), transparent 60%),
                radial-gradient(40vmax 35vmax at 75% 80%, rgba(46,125,50,.04), transparent 60%);
            animation: bgFloat 14s ease-in-out infinite alternate;
        }
        
        @keyframes bgFloat {
            from { transform: translate(-1%, -1%); }
            to { transform: translate(1%, 1%); }
        }
        
        .auth-container {
            background: #fff;
            border-radius: 12px;
            padding: 40px;
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
            box-shadow: 0 8px 25px rgba(15, 101, 201, 0.1);
            animation: slideIn 0.8s ease-out;
        }
        
        @keyframes slideIn {
            from { 
                opacity: 0; 
                transform: translateY(20px); 
            }
            to { 
                opacity: 1; 
                transform: translateY(0); 
            }
        }
        
        .logo {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .logo h1 {
            color: var(--blue);
            font-size: 32px;
            font-weight: 700;
            letter-spacing: -0.02em;
            margin-bottom: 8px;
        }
        
        .logo p {
            color: var(--muted);
            font-size: 16px;
            font-weight: 500;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }
        
        /* Style required field borders */
        .form-control[required]:focus,
        select[required]:focus {
            border-color: #0f65c9;
            box-shadow: 0 0 0 3px rgba(15, 101, 201, 0.1);
        }
        
        .form-control {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 15px;
            font-family: inherit;
            background: var(--bg);
            transition: all 0.2s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(15, 101, 201, 0.1);
        }
        
        .btn {
            width: 100%;
            padding: 16px 24px;
            background: linear-gradient(135deg, var(--blue), #0b4ea2);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(15, 101, 201, 0.2);
        }
        
        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(15, 101, 201, 0.3);
        }        .btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            border: 1px solid #f1aeb5;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        
        .step {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #e1e5e9;
            color: #666;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
            margin: 0 5px;
        }
        
        .step.active {
            background: #007bff;
            color: #fff;
        }
        
        .step.completed {
            background: #28a745;
            color: #fff;
        }
        
        .auth-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e1e5e9;
        }
        
        .auth-footer a {
            color: #007bff;
            text-decoration: none;
        }
        
        .auth-footer a:hover {
            text-decoration: underline;
        }
        
        .resend-otp {
            text-align: center;
            margin-top: 15px;
        }
        
        .resend-otp button {
            background: none;
            border: none;
            color: #007bff;
            cursor: pointer;
            text-decoration: underline;
        }
        
        .password-requirements {
            font-size: 14px;
            color: #666;
            margin-top: 5px;
        }
        
        .otp-input {
            text-align: center;
            font-size: 24px;
            letter-spacing: 5px;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-8px) rotate(2deg); }
        }
        
        @media (min-width: 768px) {
            body {
                display: flex;
                align-items: flex-start;
                justify-content: center;
                padding: 60px 20px;
            }
            
            .auth-container {
                margin-top: 0;
            }
        }
        
        @media (max-width: 767px) {
            .auth-container {
                margin: 20px auto;
                max-width: 100%;
            }
            
            body {
                padding: 20px;
            }
        }
        
        .autocomplete-container {
            position: relative;
        }
        
        .suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 2px solid var(--border);
            border-top: none;
            border-radius: 0 0 12px 12px;
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }
        
        .suggestion-item {
            padding: 12px 16px;
            cursor: pointer;
            border-bottom: 1px solid var(--border);
            transition: background 0.2s ease;
        }
        
        .suggestion-item:hover,
        .suggestion-item.selected {
            background: var(--hover);
        }
        
        .suggestion-item:last-child {
            border-bottom: none;
        }
        
        .suggestion-code {
            font-weight: 600;
            color: var(--blue);
        }
        
        .suggestion-name {
            color: var(--muted);
            font-size: 14px;
        }
        
        .train-suggestion {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .train-number {
            font-weight: 600;
            color: var(--blue);
        }
        
        .train-name {
            color: var(--muted);
            font-size: 14px;
            flex: 1;
            margin-left: 10px;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="bg-glow"></div>
    <div class="auth-container">
        <div class="logo">
            <h1>🚂 RailJournal</h1>
            <p>Join the railway community</p>
        </div>

        <div class="step-indicator">
            <div class="step <?= $step === 'email' ? 'active' : ($step !== 'email' ? 'completed' : '') ?>">1</div>
            <div class="step <?= $step === 'verify' ? 'active' : ($step === 'register' ? 'completed' : '') ?>">2</div>
            <div class="step <?= $step === 'register' ? 'active' : '' ?>">3</div>
        </div>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($step === 'email'): ?>
            <form method="POST">
                <input type="hidden" name="step" value="email">
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" required 
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                
                <button type="submit" class="btn">Send Verification Code</button>
            </form>

                <?php elseif ($step === 'verify'): ?>
            <div style="text-align: center; margin-bottom: 30px; animation: fadeIn 0.6s ease-out;">
                <div style="width: 60px; height: 60px; margin: 0 auto 20px; background: linear-gradient(135deg, var(--blue), var(--green)); clip-path: polygon(50% 0%, 80% 88%, 50% 70%, 20% 88%); animation: float 3s ease-in-out infinite;"></div>
                <h2 style="color: var(--text); margin-bottom: 10px;">Check Your Email</h2>
                <p style="color: var(--muted); margin-bottom: 5px;">We've sent a verification code to:</p>
                <p style="color: var(--blue); font-weight: 600; font-size: 16px;"><?= htmlspecialchars($_POST['email']) ?></p>
            </div>

            <form method="POST">
                <input type="hidden" name="step" value="verify">
                <input type="hidden" name="email" value="<?= htmlspecialchars($_POST['email']) ?>">
                
                <div class="form-group">
                    <label for="otp">Enter 6-digit code</label>
                    <input type="text" id="otp" name="otp" class="form-control otp-input" 
                           maxlength="6" pattern="[0-9]{6}" required placeholder="000000">
                </div>
                
                <button type="submit" class="btn">Verify & Continue</button>
            </form>

            <div class="resend-otp" style="text-align: center; margin-top: 20px;">
                <p style="color: var(--muted); font-size: 14px;">Didn't receive the code?</p>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="step" value="email">
                    <input type="hidden" name="email" value="<?= htmlspecialchars($_POST['email']) ?>">
                    <button type="submit">Resend Code</button>
                </form>
            </div>

        <?php elseif ($step === 'register'): ?>
            <div style="text-align: center; margin-bottom: 30px;">
                <h2 style="color: var(--text); margin-bottom: 10px;">Complete Your Profile</h2>
                <p style="color: var(--muted);">Tell us about yourself and your railway interests</p>
            </div>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="step" value="register">
                <input type="hidden" name="email" value="<?= htmlspecialchars($_POST['email']) ?>">
                
                <!-- Account Details -->
                <h3 style="color: var(--blue); margin-bottom: 15px; font-size: 16px;">Account Details</h3>
                
                <div class="form-group">
                    <label for="username">Username *</label>
                    <input type="text" id="username" name="username" class="form-control" required 
                           minlength="3" maxlength="50" pattern="[a-zA-Z0-9_]+"
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                    <div class="password-requirements">3-50 characters, letters, numbers, and underscores only</div>
                </div>
                
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                    <div class="password-requirements">At least 8 characters with letters and numbers</div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                </div>
                
                <!-- Personal Information -->
                <h3 style="color: var(--blue); margin: 25px 0 15px 0; font-size: 16px;">Personal Information</h3>
                
                <div class="form-group">
                    <label for="profile_photo">Profile Photo *</label>
                    <input type="file" id="profile_photo" name="profile_photo" class="form-control" 
                           accept="image/jpeg,image/jpg,image/png,image/webp,image/heic,image/heif" required>
                    <small style="color: var(--muted); font-size: 12px;">Max size: 5MB. Supported formats: JPG, JPEG, PNG, WebP, HEIC</small>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="first_name">First Name</label>
                        <input type="text" id="first_name" name="first_name" class="form-control" 
                               value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name</label>
                        <input type="text" id="last_name" name="last_name" class="form-control"
                               value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>">
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="gender">Gender *</label>
                        <select id="gender" name="gender" class="form-control" required>
                            <option value="">Select gender...</option>
                            <option value="male" <?= ($_POST['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                            <option value="female" <?= ($_POST['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                            <option value="other" <?= ($_POST['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                            <option value="prefer_not_to_say" <?= ($_POST['gender'] ?? '') === 'prefer_not_to_say' ? 'selected' : '' ?>>Prefer not to say</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="dob">Date of Birth</label>
                        <input type="date" id="dob" name="dob" class="form-control"
                               value="<?= htmlspecialchars($_POST['dob'] ?? '') ?>">
                    </div>
                </div>
                
                <!-- Railway Information -->
                <h3 style="color: var(--blue); margin: 25px 0 15px 0; font-size: 16px;">🚂 Railway Details</h3>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="home_station_code">Home Station Code</label>
                        <div class="autocomplete-container">
                            <input type="text" id="home_station_code" name="home_station_code" class="form-control station-input" 
                                   placeholder="Type station code..." maxlength="10" style="text-transform: uppercase;"
                                   value="<?= htmlspecialchars($_POST['home_station_code'] ?? '') ?>" autocomplete="off">
                            <div class="suggestions" id="home_suggestions"></div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="current_station_code">Current Station Code *</label>
                        <div class="autocomplete-container">
                            <input type="text" id="current_station_code" name="current_station_code" class="form-control station-input" required
                                   placeholder="Type station code..." maxlength="10" style="text-transform: uppercase;"
                                   value="<?= htmlspecialchars($_POST['current_station_code'] ?? '') ?>" autocomplete="off">
                            <div class="suggestions" id="current_suggestions"></div>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="fav_train_no">Favorite Train Number *</label>
                    <div class="autocomplete-container">
                        <input type="text" id="fav_train_no" name="fav_train_no" class="form-control train-input" required
                               placeholder="Type train number..." maxlength="20"
                               value="<?= htmlspecialchars($_POST['fav_train_no'] ?? '') ?>" autocomplete="off">
                        <div class="suggestions" id="train_suggestions"></div>
                    </div>
                    <div class="password-requirements">Required - Enter train number (we'll automatically include both up/down directions)</div>
                </div>
                
                <div class="form-group">
                    <label for="bio">Short Bio</label>
                    <textarea id="bio" name="bio" class="form-control" rows="3" maxlength="500"
                              placeholder="Tell us about your railway interests..."><?= htmlspecialchars($_POST['bio'] ?? '') ?></textarea>
                    <div class="password-requirements">Max 500 characters</div>
                </div>
                
                <!-- Optional Information -->
                <h3 style="color: var(--blue); margin: 25px 0 15px 0; font-size: 16px;">Additional Information (Optional)</h3>
                
                <!-- Social Links -->
                <h3 style="color: var(--blue); margin: 25px 0 15px 0; font-size: 16px;">Social Links (Optional)</h3>
                
                <div class="form-group">
                    <label for="instagram_url">Instagram URL</label>
                    <input type="url" id="instagram_url" name="instagram_url" class="form-control"
                           placeholder="https://instagram.com/username"
                           value="<?= htmlspecialchars($_POST['instagram_url'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label for="youtube_url">YouTube URL</label>
                    <input type="url" id="youtube_url" name="youtube_url" class="form-control"
                           placeholder="https://youtube.com/@username"
                           value="<?= htmlspecialchars($_POST['youtube_url'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label for="x_url">X (Twitter) URL</label>
                    <input type="url" id="x_url" name="x_url" class="form-control"
                           placeholder="https://x.com/username"
                           value="<?= htmlspecialchars($_POST['x_url'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label for="website_url">Personal Website</label>
                    <input type="url" id="website_url" name="website_url" class="form-control"
                           placeholder="https://yourwebsite.com"
                           value="<?= htmlspecialchars($_POST['website_url'] ?? '') ?>">
                </div>
                
                <button type="submit" class="btn" style="margin-top: 20px;">🚂 Join RailJournal</button>
            </form>
        <?php endif; ?>

        <div class="auth-footer">
            Already have an account? <a href="login.php">Sign In</a>
        </div>
    </div>

    <script>
        // Auto-format OTP input
        const otpInput = document.getElementById('otp');
        if (otpInput) {
            otpInput.addEventListener('input', function(e) {
                e.target.value = e.target.value.replace(/[^0-9]/g, '');
            });
            
            otpInput.addEventListener('paste', function(e) {
                e.preventDefault();
                const paste = (e.clipboardData || window.clipboardData).getData('text');
                const numbers = paste.replace(/[^0-9]/g, '').substring(0, 6);
                e.target.value = numbers;
            });
        }

        // Password confirmation validation
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');
        
        if (confirmPassword) {
            confirmPassword.addEventListener('input', function() {
                if (password.value !== confirmPassword.value) {
                    confirmPassword.setCustomValidity('Passwords do not match');
                } else {
                    confirmPassword.setCustomValidity('');
                }
            });
        }
        
        // Station code autocomplete
        function setupStationAutocomplete(inputId, suggestionsId) {
            const input = document.getElementById(inputId);
            const suggestions = document.getElementById(suggestionsId);
            let selectedIndex = -1;
            
            if (!input) return;
            
            input.addEventListener('input', function() {
                const query = this.value.trim().toUpperCase();
                if (query.length < 1) {
                    suggestions.style.display = 'none';
                    return;
                }
                
                fetch(`station_search.php?q=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(data => {
                        suggestions.innerHTML = '';
                        selectedIndex = -1;
                        
                        if (data.length > 0) {
                            data.forEach((station, index) => {
                                const item = document.createElement('div');
                                item.className = 'suggestion-item';
                                item.innerHTML = `
                                    <div class="suggestion-code">${station.code}</div>
                                    <div class="suggestion-name">${station.name}</div>
                                `;
                                item.addEventListener('click', () => {
                                    input.value = station.code;
                                    suggestions.style.display = 'none';
                                });
                                suggestions.appendChild(item);
                            });
                            suggestions.style.display = 'block';
                        } else {
                            suggestions.style.display = 'none';
                        }
                    })
                    .catch(() => {
                        suggestions.style.display = 'none';
                    });
            });
            
            input.addEventListener('keydown', function(e) {
                const items = suggestions.querySelectorAll('.suggestion-item');
                if (items.length === 0) return;
                
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    selectedIndex = Math.min(selectedIndex + 1, items.length - 1);
                    updateSelection(items);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    selectedIndex = Math.max(selectedIndex - 1, -1);
                    updateSelection(items);
                } else if (e.key === 'Enter' && selectedIndex >= 0) {
                    e.preventDefault();
                    items[selectedIndex].click();
                } else if (e.key === 'Escape') {
                    suggestions.style.display = 'none';
                    selectedIndex = -1;
                }
            });
            
            input.addEventListener('blur', function() {
                setTimeout(() => {
                    suggestions.style.display = 'none';
                }, 200);
            });
            
            function updateSelection(items) {
                items.forEach((item, index) => {
                    item.classList.toggle('selected', index === selectedIndex);
                });
            }
        }
        
        // Train number autocomplete
        function setupTrainAutocomplete() {
            const input = document.getElementById('fav_train_no');
            const suggestions = document.getElementById('train_suggestions');
            let selectedIndex = -1;
            
            if (!input) return;
            
            input.addEventListener('input', function() {
                const query = this.value.trim();
                if (query.length < 2) {
                    suggestions.style.display = 'none';
                    return;
                }
                
                fetch(`train_search.php?q=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(data => {
                        suggestions.innerHTML = '';
                        selectedIndex = -1;
                        
                        if (data.length > 0) {
                            data.forEach((train, index) => {
                                const item = document.createElement('div');
                                item.className = 'suggestion-item';
                                item.innerHTML = `
                                    <div class="train-suggestion">
                                        <div class="train-number">${train.train_number}</div>
                                        <div class="train-name">${train.train_name}</div>
                                    </div>
                                `;
                                item.addEventListener('click', () => {
                                    input.value = train.train_number;
                                    suggestions.style.display = 'none';
                                });
                                suggestions.appendChild(item);
                            });
                            suggestions.style.display = 'block';
                        } else {
                            suggestions.style.display = 'none';
                        }
                    })
                    .catch(() => {
                        suggestions.style.display = 'none';
                    });
            });
            
            input.addEventListener('keydown', function(e) {
                const items = suggestions.querySelectorAll('.suggestion-item');
                if (items.length === 0) return;
                
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    selectedIndex = Math.min(selectedIndex + 1, items.length - 1);
                    updateSelection(items);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    selectedIndex = Math.max(selectedIndex - 1, -1);
                    updateSelection(items);
                } else if (e.key === 'Enter' && selectedIndex >= 0) {
                    e.preventDefault();
                    items[selectedIndex].click();
                } else if (e.key === 'Escape') {
                    suggestions.style.display = 'none';
                    selectedIndex = -1;
                }
            });
            
            input.addEventListener('blur', function() {
                setTimeout(() => {
                    suggestions.style.display = 'none';
                }, 200);
            });
            
            function updateSelection(items) {
                items.forEach((item, index) => {
                    item.classList.toggle('selected', index === selectedIndex);
                });
            }
        }
        
        // Initialize autocomplete when page loads
        setupStationAutocomplete('home_station_code', 'home_suggestions');
        setupStationAutocomplete('current_station_code', 'current_suggestions');
        setupTrainAutocomplete();
    </script>
</body>
</html>