<?php
// Simple anti-scraping - just check user agent
$user_agent = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');

// Block obvious bots/scrapers
$blocked = ['wget', 'curl', 'python-requests', 'scrapy', 'bot', 'crawler', 'spider'];

foreach ($blocked as $agent) {
    if (strpos($user_agent, $agent) !== false) {
        http_response_code(403);
        exit('Access denied');
    }
}
?>