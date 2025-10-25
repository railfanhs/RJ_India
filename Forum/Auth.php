<?php
/**
 * Authentication and User Management
 */

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function generateOTP() {
        return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
    
    public function sendOTP($email, $type = 'signup') {
        if ($type === 'signup') {
            $existing = $this->db->fetch(
                "SELECT id FROM forum_users WHERE email = ? AND is_verified = 1",
                [$email]
            );

            if ($existing) {
                return ['success' => false, 'message' => 'An account with this email already exists. Please sign in or reset your password.'];
            }
        }

        // Check rate limiting
        $hourAgo = date('Y-m-d H:i:s', strtotime('-1 hour'));
        $otpCount = $this->db->fetch(
            "SELECT COUNT(*) as count FROM otps WHERE email = ? AND created_at > ?",
            [$email, $hourAgo]
        )['count'];
        
        $maxOtps = $this->getConfig('max_otps_per_hour', 30);
        if ($otpCount >= $maxOtps) {
            return ['success' => false, 'message' => 'Too many OTP requests. Please try again later.'];
        }
        
        // Check cooldown
        $cooldownSeconds = $this->getConfig('otp_resend_cooldown_seconds', 60);
        $lastOtp = $this->db->fetch(
            "SELECT created_at FROM otps WHERE email = ? AND type = ? ORDER BY created_at DESC LIMIT 1",
            [$email, $type]
        );
        
        if ($lastOtp && (time() - strtotime($lastOtp['created_at'])) < $cooldownSeconds) {
            return ['success' => false, 'message' => 'Please wait before requesting another OTP.'];
        }
        
        $otp = $this->generateOTP();
        $expiryMinutes = $this->getConfig('otp_expiry_minutes', 30);
        $expiresAt = date('Y-m-d H:i:s', strtotime("+{$expiryMinutes} minutes"));
        
        // Store OTP
        $this->db->insert('otps', [
            'email' => $email,
            'otp_code' => $otp,
            'type' => $type,
            'expires_at' => $expiresAt
        ]);
        
        // Send email with attractive template
            $subject = 'Your RailJournal Verification Code';
            $message = $this->getOTPEmailTemplate($otp, $type, $expiryMinutes);
        
        if ($this->sendEmail($email, $subject, $message)) {
            return ['success' => true, 'message' => 'OTP sent successfully.'];
        } else {
            return ['success' => false, 'message' => 'Failed to send OTP. Please try again.'];
        }
    }
    
    public function verifyOTP($email, $otp, $type = 'signup') {
        $otpRecord = $this->db->fetch(
            "SELECT * FROM otps WHERE email = ? AND otp_code = ? AND type = ? AND is_used = 0 AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1",
            [$email, $otp, $type]
        );
        
        if (!$otpRecord) {
            return ['success' => false, 'message' => 'Invalid or expired OTP.'];
        }
        
        // Mark OTP as used
        $this->db->update('otps', ['is_used' => 1], 'id = ?', [$otpRecord['id']]);
        
        return ['success' => true, 'otp_id' => $otpRecord['id']];
    }
    
    public function register($username, $email, $password, $profileData = []) {
        // Check if verified user exists
        $existingUser = $this->db->fetch(
            "SELECT id FROM forum_users WHERE (username = ? OR email = ?) AND is_verified = 1",
            [$username, $email]
        );
        
        if ($existingUser) {
            return ['success' => false, 'message' => 'Username or email already exists.'];
        }
        
        // Delete any unverified accounts with same username or email
        $this->db->query(
            "DELETE FROM forum_users WHERE (username = ? OR email = ?) AND is_verified = 0",
            [$username, $email]
        );
        
        // Validate password
        if (!$this->validatePassword($password)) {
            return ['success' => false, 'message' => 'Password must be at least 8 characters with letters and numbers.'];
        }
        
        // Prepare user data
        $userData = [
            'username' => $username,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'is_verified' => 1, // Since OTP was verified
            'completed_registration' => 1 // Registration completed
        ];
        
        // Add profile data if provided
        $allowedFields = ['first_name', 'last_name', 'gender', 'dob', 'bio', 'home_station_code', 'current_station_code', 'about_me', 'instagram_url', 'youtube_url', 'x_url', 'website_url'];
        foreach ($allowedFields as $field) {
            if (isset($profileData[$field]) && !empty($profileData[$field])) {
                $userData[$field] = $profileData[$field];
            }
        }
        
        // Handle train number pairing (odd/even)
        if (isset($profileData['fav_train_no']) && !empty($profileData['fav_train_no'])) {
            $trainNo = intval($profileData['fav_train_no']);
            if ($trainNo > 0) {
                // Generate paired train numbers (odd and even)
                if ($trainNo % 2 == 1) {
                    // Odd number, pair is trainNo + 1
                    $pairedTrainNo = $trainNo + 1;
                } else {
                    // Even number, pair is trainNo - 1
                    $pairedTrainNo = $trainNo - 1;
                }
                $userData['fav_train_no'] = $trainNo . ',' . $pairedTrainNo;
            }
        }
        
        // Handle date of birth safely
        if (isset($profileData['dob']) && !empty($profileData['dob'])) {
            $userData['dob'] = $profileData['dob'];
        }
        
        $userId = $this->db->insert('forum_users', $userData);
        
        // Award karma for joining
            $this->updateKarma($userId, 10, 'Welcome bonus');

            // Attempt to send welcome email (non-blocking)
            $this->sendWelcomeEmail($email, $username);
        
        return ['success' => true, 'user_id' => $userId];
    }
    
    public function login($identifier, $password, $rememberMe = false) {
        // Find user by email or username
        $user = $this->db->fetch(
            "SELECT * FROM forum_users WHERE (email = ? OR username = ?) AND is_banned = 0",
            [$identifier, $identifier]
        );
        
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Invalid credentials.'];
        }
        
        // Check if password needs to be changed
        $forceLogoutDays = $this->getConfig('force_logout_days', 15);
        $passwordAge = 0;
        if (!empty($user['last_password_change'])) {
            $passwordAge = (time() - strtotime($user['last_password_change'])) / (24 * 3600);
        }
        
        if ($passwordAge > $forceLogoutDays) {
            return ['success' => false, 'message' => 'Password expired. Please reset your password.', 'force_reset' => true];
        }
        
        // Update last login (skip if column doesn't exist yet)
        try {
            $this->db->update('forum_users', ['last_login' => date('Y-m-d H:i:s')], 'id = ?', [$user['id']]);
        } catch (Exception $e) {
            // Column might not exist yet, ignore
        }
        
        // Set session
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['username'] = (string)$user['username'];
        $_SESSION['role'] = (string)$user['role'];

        unset(
            $_SESSION['proxy_active'],
            $_SESSION['proxy_original'],
            $_SESSION['proxy_target_id'],
            $_SESSION['proxy_target_username'],
            $_SESSION['proxy_started_at']
        );

        $this->refreshCSRFToken();
        
        // Handle remember me
        if ($rememberMe) {
            $token = bin2hex(random_bytes(32));
            $rememberDays = $this->getConfig('remember_me_days', 30);
            $expiresAt = date('Y-m-d H:i:s', strtotime("+{$rememberDays} days"));
            
            $this->db->update('forum_users', [
                'remember_token' => $token,
                'remember_expires_at' => $expiresAt
            ], 'id = ?', [$user['id']]);
            
            setcookie('remember_token', $token, time() + ($rememberDays * 24 * 3600), '/', '', true, true);
        }
        
        return ['success' => true, 'user' => $user];
    }
    
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            // Clear remember token
            $this->db->update('forum_users', [
                'remember_token' => null,
                'remember_expires_at' => null
            ], 'id = ?', [$_SESSION['user_id']]);
        }
        
        session_destroy();
        setcookie('remember_token', '', time() - 3600, '/', '', true, true);
    }
    
    public function getCurrentUser() {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        
        return $this->db->fetch(
            "SELECT * FROM forum_users WHERE id = ? AND is_banned = 0",
            [$_SESSION['user_id']]
        );
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function hasRole($roles) {
        if (!$this->isLoggedIn()) {
            return false;
        }

        if (is_string($roles)) {
            $roles = [$roles];
        }

        $currentRole = $_SESSION['role'] ?? null;
        if ($currentRole === 'god') {
            return true;
        }

        return in_array($currentRole, $roles, true);
    }

    public function isProxyActive() {
        return !empty($_SESSION['proxy_active']) && !empty($_SESSION['proxy_original']);
    }

    public function getProxyMeta() {
        if (!$this->isProxyActive()) {
            return null;
        }

        return [
            'original' => $_SESSION['proxy_original'] ?? null,
            'target' => [
                'user_id' => $_SESSION['user_id'] ?? null,
                'username' => $_SESSION['username'] ?? null,
                'role' => $_SESSION['role'] ?? null,
            ],
            'started_at' => $_SESSION['proxy_started_at'] ?? null,
        ];
    }

    public function refreshCSRFToken() {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf_token'];
    }

    public function proxyLogin($targetUserId) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'message' => 'You must be signed in.'];
        }

        if ($this->isProxyActive()) {
            return ['success' => false, 'message' => 'A proxy session is already active.'];
        }

        if (!$this->hasRole(['admin', 'god'])) {
            return ['success' => false, 'message' => 'You do not have permission to proxy other accounts.'];
        }

        $targetUserId = (int)$targetUserId;
        if ($targetUserId <= 0) {
            return ['success' => false, 'message' => 'Invalid user selected.'];
        }

        $currentUser = $this->getCurrentUser();
        if (!$currentUser) {
            return ['success' => false, 'message' => 'Unable to load your profile.'];
        }

        if ((int)$currentUser['id'] === $targetUserId) {
            return ['success' => false, 'message' => 'You are already signed in as this user.'];
        }

        $targetUser = $this->db->fetch(
            "SELECT * FROM forum_users WHERE id = ? AND is_banned = 0",
            [$targetUserId]
        );

        if (!$targetUser) {
            return ['success' => false, 'message' => 'The selected user could not be found or is unavailable.'];
        }

        $_SESSION['proxy_original'] = [
            'user_id' => (int)$currentUser['id'],
            'username' => (string)$currentUser['username'],
            'role' => (string)$currentUser['role'],
        ];
        $_SESSION['proxy_active'] = true;
        $_SESSION['proxy_started_at'] = time();
        $_SESSION['proxy_target_id'] = (int)$targetUser['id'];
        $_SESSION['proxy_target_username'] = (string)$targetUser['username'];

        $_SESSION['user_id'] = (int)$targetUser['id'];
        $_SESSION['username'] = (string)$targetUser['username'];
        $_SESSION['role'] = (string)$targetUser['role'];

        $this->refreshCSRFToken();

        return ['success' => true, 'target' => $targetUser];
    }

    public function endProxySession() {
        if (!$this->isProxyActive()) {
            return ['success' => false, 'message' => 'No proxy session is active.'];
        }

        $original = $_SESSION['proxy_original'];
        $originalRecord = $this->db->fetch(
            "SELECT id, username, role FROM forum_users WHERE id = ?",
            [$original['user_id']]
        );

        if ($originalRecord) {
            $_SESSION['user_id'] = (int)$originalRecord['id'];
            $_SESSION['username'] = (string)$originalRecord['username'];
            $_SESSION['role'] = (string)$originalRecord['role'];
        } else {
            $_SESSION['user_id'] = (int)$original['user_id'];
            $_SESSION['username'] = (string)$original['username'];
            $_SESSION['role'] = (string)$original['role'];
        }

        unset(
            $_SESSION['proxy_active'],
            $_SESSION['proxy_original'],
            $_SESSION['proxy_target_id'],
            $_SESSION['proxy_target_username'],
            $_SESSION['proxy_started_at']
        );

        $this->refreshCSRFToken();

        return ['success' => true];
    }
    
    public function validatePassword($password) {
        return strlen($password) >= 8 && 
               preg_match('/[A-Za-z]/', $password) && 
               preg_match('/[0-9]/', $password);
    }
    
    public function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    public function validateCSRF($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    public function updateKarma($userId, $points, $reason = '') {
        $this->db->query(
            "UPDATE forum_users SET karma = COALESCE(karma, 0) + ? WHERE id = ?",
            [$points, $userId]
        );
    }
    
    private function sendEmail($to, $subject, $message) {
        // Get email configuration from database
        $fromEmail = $this->getConfig('from_email', 'noreply@railjournal.in');
        $fromName = $this->getConfig('from_name', 'RailJournal');
        
        // Set headers
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: $fromName <$fromEmail>" . "\r\n";
        $headers .= "Reply-To: $fromEmail" . "\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();
        
        // Send email using PHP's built-in mail function
        try {
            return mail($to, $subject, $message, $headers);
        } catch (Exception $e) {
            error_log("Mail Error: " . $e->getMessage());
            return false;
        }
    }
    
    private function getOTPEmailTemplate($otp, $type, $expiryMinutes = 30) {
        $actionText = $type === 'signup' ? 'complete your registration' : 
                     ($type === 'login' ? 'sign in to your account' : 'reset your password');
        
            $intro = "Enter this code to {$actionText}.";

            $content = "<p style='margin: 0 0 16px; font-size: 16px; line-height: 1.5; color: #111827;'>{$intro}</p>" .
                "<div style='display: inline-block; padding: 16px 24px; border-radius: 12px; font-size: 28px; font-weight: 700; letter-spacing: 0.16em; background: #111827; color: #ffffff; margin: 16px 0;'>" .
                htmlspecialchars($otp) .
                "</div>" .
                "<p style='margin: 16px 0; font-size: 14px; color: #4b5563;'>This code will expire in <strong>{$expiryMinutes} minutes</strong>.</p>" .
                "<p style='margin: 24px 0 0; font-size: 12px; color: #6b7280;'>For your security, never share this code with anyone. RailJournal support will never ask for your verification code.</p>";

            return $this->buildEmailTemplate('Your verification code', $content);
    }

    public function sendNotificationDigest($user, $notifications, $unreadCount) {
        if (empty($user['email'])) {
            return false;
        }

        $username = htmlspecialchars($user['username'] ?? 'there');
        $intro = "<p style='margin: 0 0 16px; font-size: 16px; line-height: 1.6;'>Hi <strong>{$username}</strong>,</p>" .
                 "<p style='margin: 0 0 16px; font-size: 15px; line-height: 1.6; color: #374151;'>" .
                 "You have <strong>{$unreadCount} unread notifications</strong> on RailJournal. Here are the most recent updates:</p>";

        $itemsHtml = '';
        foreach ($notifications as $item) {
            $title = htmlspecialchars($item['title'] ?? 'Notification');
            $message = htmlspecialchars($item['message'] ?? '');
            $timeAgo = $this->formatTimeAgo($item['created_at'] ?? null);
            $link = '';

            $linkUrl = $item['link_url'] ?? '';
            if ($this->isSafeExternalUrl($linkUrl)) {
                $url = htmlspecialchars($linkUrl);
                $link = "<div style='margin-top: 8px;'><a href='{$url}' style='font-size: 13px; color: #2563eb; text-decoration: none;'>View activity -></a></div>";
            }

            $itemsHtml .= "<li style='margin-bottom: 16px; padding-bottom: 16px; border-bottom: 1px solid #e5e7eb;'>" .
                          "<div style='font-size: 15px; font-weight: 600; color: #111827;'>{$title}</div>" .
                          ($message !== '' ? "<div style='margin-top: 6px; font-size: 14px; color: #4b5563;'>{$message}</div>" : '') .
                          "<div style='margin-top: 8px; font-size: 12px; color: #6b7280;'>{$timeAgo}</div>" .
                          $link .
                          "</li>";
        }

        if ($itemsHtml === '') {
            $itemsHtml = "<li style='font-size: 14px; color: #4b5563;'>You're all caught up! We'll let you know when there's something new.</li>";
        }

        $body = $intro .
                "<ul style='margin: 0 0 12px 0; padding: 0; list-style: none;'>{$itemsHtml}</ul>" .
                "<p style='margin: 24px 0 0; font-size: 14px; color: #4b5563;'>Sign in to see everything waiting for you.</p>";

        $message = $this->buildEmailTemplate('You have unread notifications', $body, 'Update your notification preferences anytime from your account settings.');

        return $this->sendEmail($user['email'], 'You have unread RailJournal notifications', $message);
    }

    private function formatTimeAgo($datetime) {
        if (!$datetime) {
            return 'just now';
        }

        $time = time() - strtotime($datetime);

        if ($time < 60) return 'just now';
        if ($time < 3600) return floor($time / 60) . ' minutes ago';
        if ($time < 86400) return floor($time / 3600) . ' hours ago';
        if ($time < 2592000) return floor($time / 86400) . ' days ago';
        if ($time < 31536000) return floor($time / 2592000) . ' months ago';
        return floor($time / 31536000) . ' years ago';
    }

    private function isSafeExternalUrl($url) {
        if (!is_string($url) || $url === '') {
            return false;
        }

        return preg_match('/^https?:\/\//i', $url) === 1;
    }

        private function buildEmailTemplate($headline, $bodyHtml, $footerNote = null) {
            $headlineHtml = "<h1 style='margin: 0 0 16px; font-size: 22px; font-weight: 600; color: #111827;'>{$headline}</h1>";
            $footerHtml = $footerNote
                ? "<p style='margin: 0; font-size: 12px; color: #6b7280;'>{$footerNote}</p>"
                : "<p style='margin: 0; font-size: 12px; color: #9ca3af;'>You received this email because you have an account on RailJournal.</p>";

            return "<!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>RailJournal Notification</title>
    </head>
    <body style='margin: 0; padding: 24px; background-color: #f5f5f5; font-family: -apple-system, BlinkMacSystemFont, &quot;Segoe UI&quot;, sans-serif; color: #111827;'>
        <table role='presentation' cellpadding='0' cellspacing='0' width='100%'>
            <tr>
                <td align='center'>
                    <table role='presentation' cellpadding='0' cellspacing='0' width='100%' style='max-width: 640px; background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 32px;'>
                        <tr>
                            <td style='padding-bottom: 12px;'>
                                {$headlineHtml}
                                {$bodyHtml}
                            </td>
                        </tr>
                        <tr>
                            <td style='padding-top: 24px; border-top: 1px solid #e5e7eb;' align='center'>
                                {$footerHtml}
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
    </html>";
        }

        private function sendWelcomeEmail($email, $username) {
            $greeting = "<p style='margin: 0 0 16px; font-size: 16px; line-height: 1.5;'>Hi <strong>" . htmlspecialchars($username) . "</strong>,</p>";
            $intro = "<p style='margin: 0 0 16px; font-size: 16px; line-height: 1.6;'>Welcome to RailJournal! We're thrilled to have you on board. Share your sightings, dive into community stories, and keep an eye on the latest railway chatter.</p>";
            $tips = "<ul style='margin: 0 0 16px 20px; padding: 0; color: #4b5563; font-size: 14px; line-height: 1.6;'>" .
                "<li>Post your first spotting with photos or timetable insights.</li>" .
                "<li>Add train, loco, or station flairs to give your posts more context.</li>" .
                "<li>Explore the community feed to connect with fellow rail enthusiasts.</li>" .
                "</ul>";
            $closing = "<p style='margin: 24px 0 0; font-size: 16px;'>Happy spotting!<br><strong>The RailJournal Team</strong></p>";

            $body = $greeting . $intro . $tips . $closing;
            $message = $this->buildEmailTemplate('Thanks for joining RailJournal', $body, 'Need help getting started? Reply to this email and we will be happy to guide you.');

            try {
                $this->sendEmail($email, 'Welcome to RailJournal', $message);
            } catch (Exception $e) {
                error_log('Welcome email send failed: ' . $e->getMessage());
            }
        }
    
    public function logSignupAttempt($email, $step) {
        $this->db->insert('signup_attempts', [
            'email' => $email,
            'step' => $step,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'session_id' => session_id()
        ]);
    }
    
    private function getConfig($key, $default = null) {
        $config = $this->db->fetch("SELECT config_value FROM config WHERE config_key = ?", [$key]);
        return $config ? $config['config_value'] : $default;
    }
}
?>