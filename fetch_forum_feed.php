<?php
// Lightweight API endpoint to surface the forum feed for the RailRadar UI.
header('Content-Type: application/json');

require_once __DIR__ . '/Forum/config.php';
require_once __DIR__ . '/Forum/Database.php';
require_once __DIR__ . '/Forum/Auth.php';
require_once __DIR__ . '/Forum/PostManager.php';

$response = [
    'success' => false,
    'posts' => [],
    'has_more' => false,
    'next_page' => null,
    'page' => 1,
    'sort' => 'hot'
];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        $response['message'] = 'Method not allowed';
        echo json_encode($response);
        return;
    }

    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) {
        $page = 1;
    }

    $sort = isset($_GET['sort']) ? strtolower((string)$_GET['sort']) : 'hot';
    $allowedSorts = ['hot', 'new', 'oldest'];
    if (!in_array($sort, $allowedSorts, true)) {
        $sort = 'hot';
    }

    $postManager = new PostManager();
    $posts = $postManager->getFeed($page, $sort);

    $formatted = [];
    foreach ($posts as $post) {
        $media = [];
        if (!empty($post['media']) && is_array($post['media'])) {
            foreach ($post['media'] as $item) {
                $rawPath = null;
                if (isset($item['file_path']) && $item['file_path']) {
                    $rawPath = $item['file_path'];
                } elseif (isset($item['path']) && $item['path']) {
                    $rawPath = $item['path'];
                }

                if (!$rawPath) {
                    continue;
                }

                $media[] = [
                    'url' => (string)$rawPath,
                    'name' => isset($item['original_name'])
                        ? (string)$item['original_name']
                        : (isset($item['name']) ? (string)$item['name'] : null)
                ];
            }
        }

        $flair = null;
        if (!empty($post['flair_display'])) {
            $flair = $post['flair_display'];
        } elseif (!empty($post['flair_trainno'])) {
            $flair = 'Train ' . $post['flair_trainno'];
        } elseif (!empty($post['flair_locono'])) {
            $flair = 'Loco ' . $post['flair_locono'];
        } elseif (!empty($post['flair_stationcode'])) {
            $flair = 'Station ' . strtoupper($post['flair_stationcode']);
        }

        $formatted[] = [
            'id' => (int)$post['id'],
            'title' => (string)$post['title'],
            'content_preview' => isset($post['content_preview']) ? (string)$post['content_preview'] : '',
            'username' => isset($post['username']) ? (string)$post['username'] : 'unknown',
            'time_ago' => isset($post['time_ago']) ? (string)$post['time_ago'] : '',
            'score' => isset($post['score']) ? (int)$post['score'] : 0,
            'comment_count' => isset($post['comment_count']) ? (int)$post['comment_count'] : 0,
            'flair' => $flair,
            'link_url' => isset($post['link_url']) ? (string)$post['link_url'] : null,
            'permalink' => 'Forum/post.php?id=' . urlencode((string)$post['id']),
            'media' => $media,
            'user_vote' => isset($post['user_vote']) ? (int)$post['user_vote'] : 0
        ];
    }

    $pageSize = defined('POSTS_PER_PAGE') ? (int)POSTS_PER_PAGE : 20;
    $hasMore = count($formatted) >= $pageSize;

    $response['success'] = true;
    $response['posts'] = $formatted;
    $response['page'] = $page;
    $response['sort'] = $sort;
    $response['has_more'] = $hasMore;
    $response['next_page'] = $hasMore ? $page + 1 : null;
    $response['page_size'] = $pageSize;

    echo json_encode($response);
} catch (Throwable $exception) {
    http_response_code(500);
    $response['message'] = 'Unable to fetch forum feed.';
    if (defined('APP_ENV') && APP_ENV === 'development') {
        $response['error'] = $exception->getMessage();
    }
    error_log('fetch_forum_feed error: ' . $exception->getMessage());
    echo json_encode($response);
}
