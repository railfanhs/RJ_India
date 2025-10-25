<?php
require_once 'config.php';
require_once 'Database.php';
require_once 'Auth.php';

$auth = new Auth();

if ($auth->isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';
$step = 1; // 1 = email entry, 2 = OTP verification, 3 = new password

if (isset($_GET['email'])) {
    $email = $_GET['email'];
    $step = 1;
}

if ($_POST) {
    if (isset($_POST['step']) && $_POST['step'] == '1') {
        // Step 1: Send OTP to email
        $email = trim($_POST['email']);
        
        if (empty($email)) {
            $error = 'Please enter your email address';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address';
        } else {
            // Check if email exists
            $db = Database::getInstance();
            $user = $db->fetch("SELECT id, email FROM forum_users WHERE email = ? AND is_verified = 1", [$email]);
            
            if ($user) {
                // Send OTP
                $result = $auth->sendOTP($email, 'reset');
                if ($result['success']) {
                    $success = 'A verification code has been sent to your email address.';
                    $step = 2;
                } else {
                    $error = $result['message'];
                }
            } else {
                $error = 'No account found with this email address';
            }
        }
    } elseif (isset($_POST['step']) && $_POST['step'] == '2') {
        // Step 2: Verify OTP
        $email = $_POST['email'];
        $otp = $_POST['otp'];
        
        if (empty($otp)) {
            $error = 'Please enter the verification code';
            $step = 2;
        } else {
            // Verify OTP
            $db = Database::getInstance();
            $validOtp = $db->fetch(
                "SELECT * FROM otps WHERE email = ? AND otp_code = ? AND type = 'reset' AND expires_at > NOW()",
                [$email, $otp]
            );
            
            if ($validOtp) {
                $success = 'Code verified! Please enter your new password.';
                $step = 3;
            } else {
                $error = 'Invalid or expired verification code';
                $step = 2;
            }
        }
    } elseif (isset($_POST['step']) && $_POST['step'] == '3') {
        // Step 3: Reset password
        $email = $_POST['email'];
        $otp = $_POST['otp'];
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];
        
        if (empty($newPassword) || empty($confirmPassword)) {
            $error = 'Please fill in all fields';
            $step = 3;
        } elseif (strlen($newPassword) < 6) {
            $error = 'Password must be at least 6 characters long';
            $step = 3;
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Passwords do not match';
            $step = 3;
        } else {
            // Verify OTP again and update password
            $db = Database::getInstance();
            $validOtp = $db->fetch(
                "SELECT * FROM otps WHERE email = ? AND otp_code = ? AND type = 'reset' AND expires_at > NOW()",
                [$email, $otp]
            );
            
            if ($validOtp) {
                try {
                    $db->beginTransaction();
                    
                    // Update password
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $db->update('forum_users', [
                        'password_hash' => $hashedPassword,
                        'last_password_change' => date('Y-m-d H:i:s')
                    ], 'email = ?', [$email]);
                    
                    // Delete used OTP
                    $db->delete('otps', 'email = ? AND type = ?', [$email, 'reset']);
                    
                    $db->commit();
                    
                    $success = 'Password reset successfully! You can now log in with your new password.';
                    $step = 4; // Success step
                } catch (Exception $e) {
                    $db->rollback();
                    $error = 'Failed to reset password. Please try again.';
                    $step = 3;
                }
            } else {
                $error = 'Session expired. Please start over.';
                $step = 1;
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
    <title>Reset Password - RailJournal</title>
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
            --hover: #f1f5f9;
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
            display: flex;
            align-items: center;
            justify-content: center;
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
        
        .auth-container {
            background: #fff;
            border-radius: 12px;
            padding: 40px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 8px 25px rgba(15, 101, 201, 0.1);
            animation: slideIn 0.8s ease-out;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .logo h1 {
            color: var(--blue);
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 8px;
            letter-spacing: -0.02em;
        }
        
        .logo p {
            color: var(--muted);
            font-size: 16px;
            font-weight: 500;
        }
        
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
            gap: 8px;
        }
        
        .step {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--border);
            transition: all 0.3s ease;
        }
        
        .step.active {
            background: var(--blue);
            transform: scale(1.2);
        }
        
        .step.completed {
            background: var(--green);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text);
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
        
        .otp-input {
            text-align: center;
            font-size: 24px;
            font-weight: 600;
            letter-spacing: 0.5em;
            padding-left: 0.25em;
        }
        
        .btn {
            width: 100%;
            padding: 16px;
            background: var(--blue);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(15, 101, 201, 0.2);
        }
        
        .btn:hover {
            background: #0d5bb3;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(15, 101, 201, 0.3);
        }
        
        .btn:disabled {
            background: var(--muted);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .btn-secondary {
            background: transparent;
            color: var(--blue);
            border: 2px solid var(--blue);
            box-shadow: none;
        }
        
        .btn-secondary:hover {
            background: var(--blue);
            color: white;
        }
        
        .error {
            background: #fef2f2;
            color: #dc2626;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #fecaca;
            font-size: 14px;
        }
        
        .success {
            background: #f0fdf4;
            color: #16a34a;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #bbf7d0;
            font-size: 14px;
        }
        
        .info-text {
            color: var(--muted);
            font-size: 14px;
            text-align: center;
            margin-bottom: 20px;
            line-height: 1.5;
        }
        
        .auth-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
        }
        
        .auth-footer a {
            color: var(--blue);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s ease;
        }
        
        .auth-footer a:hover {
            color: #0d5bb3;
        }
        
        .resend-link {
            text-align: center;
            margin-top: 15px;
        }
        
        .resend-link button {
            background: none;
            border: none;
            color: var(--blue);
            text-decoration: underline;
            cursor: pointer;
            font-size: 14px;
        }
        
        .success-icon {
            text-align: center;
            font-size: 48px;
            color: var(--green);
            margin-bottom: 20px;
        }
        
        @media (max-width: 480px) {
            .auth-container {
                padding: 30px 20px;
            }
            
            .logo h1 {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    <div class="bg-glow"></div>
    <div class="auth-container">
        <div class="logo">
            <h1>🚂 RailJournal</h1>
            <p>Reset your password</p>
        </div>

        <?php if ($step < 4): ?>
            <div class="step-indicator">
                <div class="step <?= $step >= 1 ? 'active' : '' ?> <?= $step > 1 ? 'completed' : '' ?>"></div>
                <div class="step <?= $step >= 2 ? 'active' : '' ?> <?= $step > 2 ? 'completed' : '' ?>"></div>
                <div class="step <?= $step >= 3 ? 'active' : '' ?> <?= $step > 3 ? 'completed' : '' ?>"></div>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($step == 1): ?>
            <!-- Step 1: Email Entry -->
            <div class="info-text">
                Enter your email address and we'll send you a verification code to reset your password.
            </div>
            
            <form method="POST">
                <input type="hidden" name="step" value="1">
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" required 
                           value="<?= htmlspecialchars($email ?? '') ?>" placeholder="your@email.com">
                </div>
                
                <button type="submit" class="btn">Send Verification Code</button>
            </form>

        <?php elseif ($step == 2): ?>
            <!-- Step 2: OTP Verification -->
            <div class="info-text">
                We've sent a 6-digit verification code to <strong><?= htmlspecialchars($email) ?></strong>. 
                Please enter it below.
            </div>
            
            <form method="POST">
                <input type="hidden" name="step" value="2">
                <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
                
                <div class="form-group">
                    <label for="otp">Verification Code</label>
                    <input type="text" id="otp" name="otp" class="form-control otp-input" required 
                           maxlength="6" pattern="[0-9]{6}" placeholder="000000">
                </div>
                
                <button type="submit" class="btn">Verify Code</button>
            </form>
            
            <div class="resend-link">
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="step" value="1">
                    <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
                    <button type="submit">Resend verification code</button>
                </form>
            </div>

        <?php elseif ($step == 3): ?>
            <!-- Step 3: New Password -->
            <div class="info-text">
                Code verified! Now create a new secure password for your account.
            </div>
            
            <form method="POST">
                <input type="hidden" name="step" value="3">
                <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
                <input type="hidden" name="otp" value="<?= htmlspecialchars($_POST['otp'] ?? '') ?>">
                
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" required
                           minlength="6" placeholder="At least 6 characters">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required
                           minlength="6" placeholder="Confirm your new password">
                </div>
                
                <button type="submit" class="btn">Reset Password</button>
            </form>

        <?php else: ?>
            <!-- Step 4: Success -->
            <div class="success-icon">✅</div>
            <div class="info-text">
                <strong>Password reset successfully!</strong><br>
                Your password has been updated. You can now log in with your new password.
            </div>
            
            <a href="login.php" class="btn">Go to Login</a>
        <?php endif; ?>

        <div class="auth-footer">
            Remember your password? <a href="login.php">Back to Login</a>
        </div>
    </div>

    <script>
        // Auto-focus first input field
        document.addEventListener('DOMContentLoaded', function() {
            const firstInput = document.querySelector('input[type="email"], input[type="text"]');
            if (firstInput) {
                firstInput.focus();
            }
            
            // OTP input formatting
            const otpInput = document.getElementById('otp');
            if (otpInput) {
                otpInput.addEventListener('input', function() {
                    this.value = this.value.replace(/\D/g, '');
                });
            }
            
            // Password confirmation validation
            const newPassword = document.getElementById('new_password');
            const confirmPassword = document.getElementById('confirm_password');
            
            if (newPassword && confirmPassword) {
                function validatePasswords() {
                    if (confirmPassword.value && newPassword.value !== confirmPassword.value) {
                        confirmPassword.setCustomValidity('Passwords do not match');
                    } else {
                        confirmPassword.setCustomValidity('');
                    }
                }
                
                newPassword.addEventListener('input', validatePasswords);
                confirmPassword.addEventListener('input', validatePasswords);
            }
        });
    </script>
</body>
</html>