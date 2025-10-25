<?php
/**
 * Anti-scraping protection utilities
 */

class ScrapingProtection {
    
    private static $blocked_agents = [
        'bot', 'crawler', 'spider', 'scraper', 'wget', 'curl', 'python', 
        'requests', 'scrapy', 'beautifulsoup', 'selenium', 'phantomjs',
        'headless', 'automation', 'postman', 'httpie'
    ];
    
    /**
     * Check if user agent appears to be a bot/scraper
     */
    public static function checkUserAgent() {
        $user_agent = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
        
        // Allow empty user agents (some legitimate browsers)
        if (empty($user_agent)) {
            return true;
        }
        
        // Check against blocked patterns
        foreach (self::$blocked_agents as $agent) {
            if (strpos($user_agent, $agent) !== false) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Validate JavaScript-generated token
     */
    public static function validateToken($provided_token = null) {
        if ($provided_token === null) {
            $provided_token = $_POST['js_token'] ?? $_GET['js_token'] ?? '';
        }
        
        // Allow requests without tokens for now (gradual implementation)
        if (empty($provided_token)) {
            return true; // Changed from false to true
        }
        
        // Simple validation - token should be base64 encoded timestamp + random
        $decoded = @base64_decode($provided_token);
        if (!$decoded) {
            return true; // Don't block on decode failure
        }
        
        // Token should be recent (within last 10 minutes) - increased from 5
        $parts = explode('_', $decoded);
        if (count($parts) !== 2) {
            return true; // Don't block on format issues
        }
        
        $timestamp = intval($parts[0]);
        $current_time = time();
        
        // Token must be recent but not from the future (more lenient)
        return ($timestamp > ($current_time - 600) && $timestamp <= ($current_time + 60));
    }
    
    /**
     * Block access with 403 response
     */
    public static function blockAccess($reason = 'Access denied') {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $reason]);
        exit;
    }
    
    /**
     * Apply all protection checks
     */
    public static function protect($require_token = false) {
        // Check user agent (but be more lenient)
        if (!self::checkUserAgent()) {
            // Log but don't block for now - just for monitoring
            error_log("Suspicious user agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'none'));
            // Uncomment next line to actually block: self::blockAccess('Invalid user agent');
        }
        
        // Check token if required (but be lenient during testing)
        if ($require_token && !self::validateToken()) {
            // Log but allow for now
            error_log("Invalid token attempt from: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            // Uncomment next line to actually block: self::blockAccess('Invalid or missing token');
        }
        
        return true;
    }
}