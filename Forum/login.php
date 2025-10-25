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

if ($_POST) {
    $identifier = isset($_POST['identifier']) ? trim((string)$_POST['identifier']) : '';
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';
    $rememberMe = isset($_POST['remember_me']);
    $isAjax = isset($_POST['ajax']) && $_POST['ajax'] === '1';

    if ($identifier === '' || $password === '') {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Please fill in all fields']);
            exit;
        }
        $error = 'Please fill in all fields';
    } else {
        $result = $auth->login($identifier, $password, $rememberMe);
        if (isset($result['success']) && $result['success']) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
                exit;
            }
            header('Location: index.php');
            exit;
        }

        $message = isset($result['message']) ? $result['message'] : 'Unable to sign in. Please try again.';
        $needsReset = isset($result['force_reset']) && $result['force_reset'];

        if ($isAjax) {
            header('Content-Type: application/json');
            $response = ['success' => false, 'message' => $message];
            if ($needsReset) {
                $response['redirect'] = 'forgot.php?email=' . urlencode($identifier);
            }
            echo json_encode($response);
            exit;
        }

        if ($needsReset) {
            header('Location: forgot.php?email=' . urlencode($identifier));
            exit;
        }

        $error = $message;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - RailJournal</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }\n        \n        .bg-glow {
            position: fixed;
            inset: -20vmax;
            z-index: -2;
            filter: blur(60px);
            background:
                radial-gradient(40vmax 35vmax at 20% 25%, rgba(15,101,201,.06), transparent 60%),
                radial-gradient(40vmax 35vmax at 75% 80%, rgba(46,125,50,.04), transparent 60%);
            animation: bgFloat 14s ease-in-out infinite alternate;
        }\n        \n        @keyframes bgFloat {\n            from { transform: translate(-1%, -1%); }\n            to { transform: translate(1%, 1%); }\n        }
        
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
            max-width: 400px;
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
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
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
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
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
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            border: 1px solid #f1aeb5;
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
        
        .forgot-password {
            text-align: center;
            margin-top: 15px;
        }
        
        .forgot-password a {
            color: #007bff;
            text-decoration: none;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="bg-glow"></div>
    <div class="auth-container">
        <div class="logo">
            <h1>🚂 RailJournal</h1>
            <p>Welcome back</p>
        </div>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="identifier">Email or Username</label>
                <input type="text" id="identifier" name="identifier" class="form-control" required 
                       value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            
            <div class="checkbox-group">
                <input type="checkbox" id="remember_me" name="remember_me">
                <label for="remember_me">Remember me for 30 days</label>
            </div>
            
            <button type="submit" class="btn">Sign In</button>
        </form>

        <div class="forgot-password">
            <a href="forgot.php">Forgot your password?</a>
        </div>

        <div class="auth-footer">
            Don't have an account? <a href="signup.php">Sign Up</a>
        </div>
    </div>
</body>
</html>