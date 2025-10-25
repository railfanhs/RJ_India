<?php
/**
 * Post and Content Management
 */

class PostManager {
    private $db;
    private $auth;
    private const MEDIA_COMPRESSION_TARGET_BYTES = 409600; // 400 KB
    private const MEDIA_MAX_WIDTH = 1920;
    private const MEDIA_INITIAL_QUALITY = 85;
    private const MEDIA_MIN_QUALITY = 30;
    private const MEDIA_QUALITY_STEP = 5;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->auth = new Auth();
    }
    
    public function createPost($userId, $title, $content, $linkUrl = null, $flairType = null, $mediaFiles = [], $flairTrainNo = null, $flairLocoNo = null, $flairStationCode = null) {
        try {
            $this->db->beginTransaction();
            
            $cleanTitle = $this->sanitizeTitle($title);
            $cleanContent = $this->sanitizeContent($content);

            $normalizedFlairType = $this->normalizeFlairType($flairType);
            $cleanTrainNo = $this->sanitizeFlairValue($flairTrainNo);
            $cleanLocoNo = $this->sanitizeLocoNumber($flairLocoNo);
            $cleanStationCode = $this->sanitizeStationCode($flairStationCode);

            $flairDisplay = null;

            if ($cleanTrainNo) {
                $normalizedFlairType = $normalizedFlairType ?: 'train';
            }

            if ($cleanLocoNo) {
                $normalizedFlairType = $normalizedFlairType ?: 'locomotive';
            }

            if ($cleanStationCode) {
                $normalizedFlairType = $normalizedFlairType ?: 'station';
                $flairDisplay = 'Station: ' . $cleanStationCode;
            }

            if (!$flairDisplay && $normalizedFlairType && !$cleanTrainNo && !$cleanLocoNo) {
                $flairDisplay = ucfirst($normalizedFlairType);
            }
            
            // Create post first
            $postId = $this->db->insert('forum_posts', [
                'user_id' => $userId,
                'title' => $cleanTitle,
                'content' => $cleanContent,
                'link_url' => $linkUrl,
                'flair_type' => $normalizedFlairType,
                'flair_display' => $flairDisplay,
                'flair_trainno' => $cleanTrainNo,
                'flair_locono' => $cleanLocoNo,
                'flair_stationcode' => $cleanStationCode,
                'hot_rank' => $this->calculateHotRank(0, time())
            ]);
            
            error_log("Post created with ID: $postId");
            
            // Handle media uploads using the simple, working approach
            $uploadedMediaCount = 0;
            if (!empty($mediaFiles)) {
                error_log("Processing " . count($mediaFiles) . " media files for post $postId");
                $uploadedMediaCount = $this->handleMediaUploadsSimple($postId, $mediaFiles);
                error_log("Successfully processed $uploadedMediaCount media files");
            }
            
            // Award karma
            $karmaPoints = $this->getConfig('karma_post', 10);
            $this->auth->updateKarma($userId, $karmaPoints, 'Post created');
            
            $this->db->commit();
            
            // Verify media was actually saved
            $savedMediaCount = $this->db->fetch("SELECT COUNT(*) as count FROM forum_media WHERE post_id = ?", [$postId]);
            error_log("Post creation completed. Processed: $uploadedMediaCount, Actually saved: " . $savedMediaCount['count']);
            
            return ['success' => true, 'post_id' => $postId, 'media_count' => $savedMediaCount['count']];
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Post creation failed: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    public function getFeed($page = 1, $sort = 'hot') {
        $offset = ($page - 1) * POSTS_PER_PAGE;
        
        if ($sort === 'new') {
            $orderClause = 'p.created_at DESC';
        } elseif ($sort === 'oldest') {
            $orderClause = 'p.created_at ASC';
        } else {
            $orderClause = 'p.is_pinned DESC, p.hot_rank DESC, p.created_at DESC';
        }
        
        try {
            $posts = $this->db->fetchAll("
                SELECT p.*, u.username, u.karma as author_karma,
                       (SELECT vote_type FROM forum_votes WHERE user_id = ? AND voteable_type = 'post' AND voteable_id = p.id) as user_vote
                FROM forum_posts p
                LEFT JOIN forum_users u ON p.user_id = u.id
                WHERE p.is_deleted = 0
                ORDER BY {$orderClause}
                LIMIT ? OFFSET ?
            ", [
                $_SESSION['user_id'] ?? 0,
                POSTS_PER_PAGE,
                $offset
            ]);
        } catch (Exception $e) {
            // Log the error and return empty array
            error_log("Feed query failed: " . $e->getMessage());
            return [];
        }
        
        if (empty($posts)) {
            return [];
        }

        $mediaMap = $this->loadMediaForPosts(array_column($posts, 'id'));

        // Process posts
        foreach ($posts as &$post) {
            $postId = (int)($post['id'] ?? 0);
            $post['time_ago'] = $this->timeAgo($post['created_at']);
            $post['media'] = $mediaMap[$postId] ?? [];
            $post['content_preview'] = $this->getContentPreview($post['content']);
        }

        return $posts;
    }
    
    public function getTotalPostsCount() {
        return $this->db->fetchColumn("
            SELECT COUNT(*) FROM forum_posts 
            WHERE is_deleted = 0
        ");
    }
    
    public function getPost($id) {
        $post = $this->db->fetch("
            SELECT p.*, u.username, u.karma as author_karma, u.profile_photo as avatar,
                   (SELECT vote_type FROM forum_votes WHERE user_id = ? AND voteable_type = 'post' AND voteable_id = p.id) as user_vote
            FROM forum_posts p
            JOIN forum_users u ON p.user_id = u.id
            WHERE p.id = ? AND p.is_deleted = 0
        ", [$_SESSION['user_id'] ?? 0, $id]);
        
        if (!$post) return null;
        
        // Get media
        $media = $this->db->fetchAll(
            "SELECT * FROM forum_media WHERE post_id = ? ORDER BY sort_order",
            [$id]
        );
        $post['media'] = $media;
        
        // Get comments
        $comments = $this->db->fetchAll("
            SELECT c.*, u.username, u.karma as author_karma, u.profile_photo as avatar,
                   (SELECT vote_type FROM forum_votes WHERE user_id = ? AND voteable_type = 'comment' AND voteable_id = c.id) as user_vote
            FROM forum_comments c
            JOIN forum_users u ON c.user_id = u.id
            WHERE c.post_id = ? AND c.is_deleted = 0
            ORDER BY c.score DESC, c.created_at ASC
        ", [$_SESSION['user_id'] ?? 0, $id]);
        
        $totalComments = count($comments);

        foreach ($comments as &$comment) {
            $comment['time_ago'] = $this->timeAgo($comment['created_at']);
            $comment['can_edit'] = $this->canEditComment($comment);
            $comment['replies'] = [];
        }

        $commentMap = [];
        foreach ($comments as &$commentReference) {
            $commentMap[$commentReference['id']] = &$commentReference;
        }
        unset($commentReference);

        $threadedComments = [];
        foreach ($comments as &$structuredComment) {
            $parentId = (int)($structuredComment['parent_id'] ?? 0);
            if ($parentId > 0 && isset($commentMap[$parentId])) {
                $commentMap[$parentId]['replies'][] = &$structuredComment;
            } else {
                $threadedComments[] = &$structuredComment;
            }
        }
        unset($structuredComment);

        $post['comment_total'] = $totalComments;
        $post['comments'] = $threadedComments;
        $post['time_ago'] = $this->timeAgo($post['created_at']);
        
        return $post;
    }
    
    public function vote($userId, $type, $id, $voteType) {
        try {
            $this->db->beginTransaction();
            
            // Check existing vote
            $existingVote = $this->db->fetch(
                "SELECT * FROM forum_votes WHERE user_id = ? AND voteable_type = ? AND voteable_id = ?",
                [$userId, $type, $id]
            );
            
            $scoreChange = 0;
            $karmaPoints = 0;
            $notifyUpvote = false;
            
            if ($existingVote) {
                if ($existingVote['vote_type'] == $voteType) {
                    // Remove vote
                    $this->db->delete('forum_votes', 'id = ?', [$existingVote['id']]);
                    $scoreChange = -$voteType;
                    $karmaPoints = -($voteType == 1 ? $this->getConfig('karma_upvote_received', 1) : 0);
                } else {
                    // Change vote
                    $this->db->update('forum_votes', [
                        'vote_type' => $voteType,
                        'content_type' => $type,
                        'content_id' => $id,
                        'voteable_type' => $type,
                        'voteable_id' => $id
                    ], 'id = ?', [$existingVote['id']]);
                    $scoreChange = $voteType - $existingVote['vote_type'];
                    $karmaPoints = $voteType == 1 ? $this->getConfig('karma_upvote_received', 1) : -$this->getConfig('karma_upvote_received', 1);
                    if ($voteType == 1 && $existingVote['vote_type'] != 1) {
                        $notifyUpvote = true;
                    }
                }
            } else {
                // New vote attempt (handle potential race with duplicate entry)
                try {
                    $this->db->insert('forum_votes', [
                        'user_id' => $userId,
                        'content_type' => $type,
                        'content_id' => $id,
                        'voteable_type' => $type,
                        'voteable_id' => $id,
                        'vote_type' => $voteType
                    ]);
                    $scoreChange = $voteType;
                    $karmaPoints = $voteType == 1 ? $this->getConfig('karma_upvote_received', 1) : 0;
                    if ($voteType == 1) {
                        $notifyUpvote = true;
                    }
                } catch (Exception $insertException) {
                    $isDuplicate = $insertException instanceof \PDOException && $insertException->getCode() === '23000';
                    if (!$isDuplicate) {
                        throw $insertException;
                    }

                    // Record was inserted by another request; re-fetch and treat as an existing vote
                    $existingVote = $this->db->fetch(
                        "SELECT * FROM forum_votes WHERE user_id = ? AND voteable_type = ? AND voteable_id = ?",
                        [$userId, $type, $id]
                    );

                    if ($existingVote) {
                        if ($existingVote['vote_type'] == $voteType) {
                            $this->db->delete('forum_votes', 'id = ?', [$existingVote['id']]);
                            $scoreChange = -$voteType;
                            $karmaPoints = -($voteType == 1 ? $this->getConfig('karma_upvote_received', 1) : 0);
                        } else {
                            $this->db->update('forum_votes', [
                                'vote_type' => $voteType,
                                'content_type' => $type,
                                'content_id' => $id,
                                'voteable_type' => $type,
                                'voteable_id' => $id
                            ], 'id = ?', [$existingVote['id']]);
                            $scoreChange = $voteType - $existingVote['vote_type'];
                            $karmaPoints = $voteType == 1 ? $this->getConfig('karma_upvote_received', 1) : -$this->getConfig('karma_upvote_received', 1);
                            if ($voteType == 1 && $existingVote['vote_type'] != 1) {
                                $notifyUpvote = true;
                            }
                        }
                    } else {
                        // Could not recover, rethrow original exception
                        throw $insertException;
                    }
                }
            }
            
            // Update score and vote counts
            if ($type === 'post') {
                $post = $this->db->fetch("SELECT user_id, title FROM forum_posts WHERE id = ?", [$id]);
                $this->db->query("
                    UPDATE forum_posts 
                    SET upvotes = (SELECT COUNT(*) FROM forum_votes WHERE voteable_type = 'post' AND voteable_id = ? AND vote_type = 1),
                        downvotes = (SELECT COUNT(*) FROM forum_votes WHERE voteable_type = 'post' AND voteable_id = ? AND vote_type = -1),
                        score = (SELECT COUNT(*) FROM forum_votes WHERE voteable_type = 'post' AND voteable_id = ? AND vote_type = 1)
                                - (SELECT COUNT(*) FROM forum_votes WHERE voteable_type = 'post' AND voteable_id = ? AND vote_type = -1),
                        hot_rank = ?
                    WHERE id = ?
                ", [$id, $id, $id, $id, $this->calculateHotRank($scoreChange, time()), $id]);
                
                if ($post) {
                    if ($karmaPoints != 0) {
                        $this->auth->updateKarma($post['user_id'], $karmaPoints, 'Vote received');
                    }
                    if ($notifyUpvote && $post['user_id'] != $userId) {
                        $titleSnippet = trim((string)($post['title'] ?? ''));
                        if ($titleSnippet !== '' && strlen($titleSnippet) > 80) {
                            $titleSnippet = substr($titleSnippet, 0, 77) . '...';
                        }
                        $notificationMessage = $titleSnippet !== ''
                            ? 'Someone upvoted your post: ' . $titleSnippet
                            : 'Someone upvoted your post.';
                        $this->createNotification(
                            $post['user_id'],
                            'vote',
                            'Your post received an upvote',
                            $notificationMessage,
                            ['post_id' => $id]
                        );
                    }
                }
            } else {
                $comment = $this->db->fetch("SELECT user_id, post_id FROM forum_comments WHERE id = ?", [$id]);
                $this->db->query("
                    UPDATE forum_comments 
                    SET score = score + ?,
                        upvotes = (SELECT COUNT(*) FROM forum_votes WHERE voteable_type = 'comment' AND voteable_id = ? AND vote_type = 1),
                        downvotes = (SELECT COUNT(*) FROM forum_votes WHERE voteable_type = 'comment' AND voteable_id = ? AND vote_type = -1)
                    WHERE id = ?
                ", [$scoreChange, $id, $id, $id]);
                
                if ($comment) {
                    if ($karmaPoints != 0) {
                        $this->auth->updateKarma($comment['user_id'], $karmaPoints, 'Vote received');
                    }
                    if ($notifyUpvote && $comment['user_id'] != $userId) {
                        $this->createNotification(
                            $comment['user_id'],
                            'vote',
                            'Your comment received an upvote',
                            'Someone appreciated your comment.',
                            ['post_id' => $comment['post_id'], 'comment_id' => $id]
                        );
                    }
                }
            }
            
            $this->db->commit();
            return ['success' => true];
            
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    public function addComment($userId, $postId, $content, $parentId = null) {
        try {
            $this->db->beginTransaction();

            $postId = (int)$postId;
            $parentId = $parentId !== null ? (int)$parentId : null;

            $sanitizedContent = $this->sanitizeContent($content);
            $sanitizedContent = trim($sanitizedContent);

            if ($sanitizedContent === '') {
                $this->db->rollback();
                return ['success' => false, 'message' => 'Comment cannot be empty.'];
            }

            if (function_exists('mb_substr')) {
                $sanitizedContent = mb_substr($sanitizedContent, 0, 8000, 'UTF-8');
            } else {
                $sanitizedContent = substr($sanitizedContent, 0, 8000);
            }

            $parentComment = null;
            if ($parentId !== null) {
                $parentComment = $this->db->fetch(
                    "SELECT id, user_id, post_id, parent_id FROM forum_comments WHERE id = ? AND is_deleted = 0",
                    [$parentId]
                );

                if (!$parentComment || (int)$parentComment['post_id'] !== $postId) {
                    $this->db->rollback();
                    return ['success' => false, 'message' => 'Unable to find the comment you are replying to.'];
                }

                if (!empty($parentComment['parent_id'])) {
                    $this->db->rollback();
                    return ['success' => false, 'message' => 'Replies are limited to one level deep.'];
                }
            }
            
            $commentId = $this->db->insert('forum_comments', [
                'post_id' => $postId,
                'user_id' => $userId,
                'parent_id' => $parentId,
                'content' => $sanitizedContent
            ]);
            
            // Update post comment count
            $this->db->query("UPDATE forum_posts SET comment_count = comment_count + 1 WHERE id = ?", [$postId]);
            
            // Award karma
            $karmaPoints = $this->getConfig('karma_comment', 2);
            $this->auth->updateKarma($userId, $karmaPoints, 'Comment created');
            
            // Create notification for post author
            $post = $this->db->fetch("SELECT user_id, title FROM forum_posts WHERE id = ?", [$postId]);
            if ($post && $post['user_id'] != $userId) {
                $this->createNotification($post['user_id'], 'comment', 'New comment on your post', 
                    "Someone commented on your post: " . substr($post['title'], 0, 50) . "...", 
                    ['post_id' => $postId, 'comment_id' => $commentId]);
            }

            if ($parentComment && (int)$parentComment['user_id'] !== $userId) {
                $snippet = $sanitizedContent;
                if (function_exists('mb_substr')) {
                    $snippet = mb_substr($snippet, 0, 120, 'UTF-8');
                } else {
                    $snippet = substr($snippet, 0, 120);
                }
                $this->createNotification(
                    $parentComment['user_id'],
                    'comment',
                    'New reply to your comment',
                    "Someone replied: " . $snippet . '...',
                    ['post_id' => $postId, 'comment_id' => $commentId, 'parent_comment_id' => $parentId]
                );
            }
            
            $this->db->commit();
            return ['success' => true, 'comment_id' => $commentId];
            
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function deleteComment($commentId, $userId) {
        $commentId = (int)$commentId;
        $userId = (int)$userId;

        if ($commentId <= 0 || $userId <= 0) {
            return ['success' => false, 'message' => 'Invalid request.'];
        }

        $comment = $this->db->fetch(
            "SELECT id, user_id, post_id FROM forum_comments WHERE id = ? AND is_deleted = 0",
            [$commentId]
        );

        if (!$comment) {
            return ['success' => false, 'message' => 'Comment not found or already deleted.'];
        }

        $user = $this->db->fetch(
            "SELECT role FROM forum_users WHERE id = ?",
            [$userId]
        );

        $isOwner = (int)$comment['user_id'] === $userId;
        $userRole = isset($user['role']) ? strtolower((string)$user['role']) : '';
    $isModerator = in_array($userRole, ['admin', 'moderator', 'god'], true);

        if (!$isOwner && !$isModerator) {
            return ['success' => false, 'message' => 'You do not have permission to delete this comment.'];
        }

        try {
            $this->db->beginTransaction();

            $timestamp = date('Y-m-d H:i:s');

            $this->db->update(
                'forum_comments',
                ['is_deleted' => 1, 'updated_at' => $timestamp],
                'id = ?',
                [$commentId]
            );

            $replyCount = 0;
            $replies = $this->db->fetchAll(
                "SELECT id FROM forum_comments WHERE parent_id = ? AND is_deleted = 0",
                [$commentId]
            );

            if (!empty($replies)) {
                $replyIds = array_column($replies, 'id');
                $replyCount = count($replyIds);
                $placeholders = implode(',', array_fill(0, $replyCount, '?'));
                $params = array_merge([$timestamp], $replyIds);

                $this->db->query(
                    "UPDATE forum_comments SET is_deleted = 1, updated_at = ? WHERE id IN ($placeholders)",
                    $params
                );

                $replyNotificationPlaceholders = implode(',', array_fill(0, $replyCount, '?'));
                $replyNotificationParams = array_map(
                    function ($replyId) use ($comment) {
                        return 'post.php?id=' . $comment['post_id'] . '#comment-' . $replyId;
                    },
                    $replyIds
                );

                $this->db->query(
                    "DELETE FROM forum_notifications WHERE link_url IN ($replyNotificationPlaceholders)",
                    $replyNotificationParams
                );
            }

            $totalDeleted = 1 + $replyCount;

            $this->db->query(
                "UPDATE forum_posts SET comment_count = GREATEST(comment_count - ?, 0) WHERE id = ?",
                [$totalDeleted, $comment['post_id']]
            );

            $this->db->query(
                "DELETE FROM forum_notifications WHERE link_url = ?",
                ['post.php?id=' . $comment['post_id'] . '#comment-' . $commentId]
            );

            $this->db->commit();

            return ['success' => true, 'deleted' => $totalDeleted];
        } catch (Exception $exception) {
            $this->db->rollback();
            return ['success' => false, 'message' => 'Unable to delete comment right now.'];
        }
    }
    
    public function deletePost($postId, $userId) {
        try {
            // Get post details to verify ownership
            $post = $this->db->fetch("SELECT user_id FROM forum_posts WHERE id = ? AND is_deleted = 0", [$postId]);
            
            if (!$post) {
                return ['success' => false, 'message' => 'Post not found'];
            }
            
            // Check if user owns the post or is admin/moderator
            $user = $this->db->fetch("SELECT role FROM forum_users WHERE id = ?", [$userId]);
            
            if ($post['user_id'] != $userId && !in_array($user['role'], ['admin', 'moderator', 'god'], true)) {
                return ['success' => false, 'message' => 'Permission denied'];
            }
            
            $this->db->beginTransaction();

            $karmaDeduction = $this->calculatePostKarmaPenalty($postId);

            // Soft delete the post
            $this->db->update('forum_posts', 
                ['is_deleted' => 1, 'updated_at' => date('Y-m-d H:i:s')], 
                'id = ?', 
                [$postId]
            );

            // Also soft delete associated comments
            $this->db->query("UPDATE forum_comments SET is_deleted = 1 WHERE post_id = ?", [$postId]);

            if ($karmaDeduction > 0) {
                $this->auth->updateKarma($post['user_id'], -$karmaDeduction, 'Post deleted');
            }

            $this->db->commit();
            return ['success' => true, 'message' => 'Post deleted successfully'];
            
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function forceDeletePost($postId) {
        try {
            $post = $this->db->fetch("SELECT user_id, is_deleted FROM forum_posts WHERE id = ?", [$postId]);

            if (!$post) {
                return ['success' => false, 'message' => 'Post not found'];
            }

            $this->db->beginTransaction();

            $karmaDeduction = 0;
            if ((int)($post['is_deleted'] ?? 0) === 0) {
                $karmaDeduction = $this->calculatePostKarmaPenalty($postId);
            }

            $commentRows = $this->db->fetchAll("SELECT id FROM forum_comments WHERE post_id = ?", [$postId]);
            $commentIds = [];
            foreach ($commentRows as $row) {
                if (isset($row['id'])) {
                    $commentIds[] = (int)$row['id'];
                }
            }

            if (!empty($commentIds)) {
                $placeholder = implode(',', array_fill(0, count($commentIds), '?'));
                $this->db->query(
                    "DELETE FROM forum_votes WHERE voteable_type = 'comment' AND voteable_id IN ($placeholder)",
                    $commentIds
                );
                $this->db->query(
                    "DELETE FROM forum_reports WHERE content_type = 'comment' AND content_id IN ($placeholder)",
                    $commentIds
                );
                $this->db->query(
                    "DELETE FROM forum_comments WHERE id IN ($placeholder)",
                    $commentIds
                );
            }

            $this->db->query("DELETE FROM forum_votes WHERE voteable_type = 'post' AND voteable_id = ?", [$postId]);
            $this->db->query("DELETE FROM forum_reports WHERE content_type = 'post' AND content_id = ?", [$postId]);
            $this->db->query("DELETE FROM forum_media WHERE post_id = ?", [$postId]);
            $this->db->query("DELETE FROM forum_notifications WHERE link_url LIKE ?", ['%id=' . $postId . '%']);
            $this->db->query("DELETE FROM forum_posts WHERE id = ?", [$postId]);

            if ($karmaDeduction > 0) {
                $this->auth->updateKarma($post['user_id'], -$karmaDeduction, 'Post deleted');
            }

            $this->db->commit();
            return ['success' => true];
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    public function searchPosts($query, $userId = null, $flairType = null, $page = 1) {
        $offset = ($page - 1) * POSTS_PER_PAGE;
        $params = [];
        $whereConditions = ["p.is_hidden = 0", "p.is_deleted = 0"];
        
        if ($query) {
            $whereConditions[] = "MATCH(p.title, p.content) AGAINST(? IN NATURAL LANGUAGE MODE)";
            $params[] = $query;
        }
        
        if ($userId) {
            $whereConditions[] = "p.user_id = ?";
            $params[] = $userId;
        }
        
        if ($flairType) {
            $whereConditions[] = "p.flair_type = ?";
            $params[] = $flairType;
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        $params[] = POSTS_PER_PAGE;
        $params[] = $offset;
        
        return $this->db->fetchAll(
            "SELECT p.*, u.username, u.karma as author_karma,
                    GROUP_CONCAT(DISTINCT pm.file_path ORDER BY pm.sort_order) as media_paths
            FROM forum_posts p
            JOIN forum_users u ON p.user_id = u.id
            LEFT JOIN forum_media pm ON p.id = pm.post_id
            WHERE {$whereClause}
            GROUP BY p.id
            ORDER BY p.created_at DESC
            LIMIT ? OFFSET ?",
            $params
        );
    }

    public function getNotifications($userId, $limit = 20) {
        $limit = max(1, min(50, (int)$limit));
        $notifications = $this->db->fetchAll(
            "SELECT id, type, title, message, link_url, is_read, created_at FROM forum_notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?",
            [$userId, $limit]
        );

        foreach ($notifications as &$notification) {
            $notification['time_ago'] = $this->timeAgo($notification['created_at']);
        }

        return $notifications;
    }

    public function markNotificationsRead($userId) {
        return $this->db->update('forum_notifications', ['is_read' => 1], 'user_id = ?', [$userId]);
    }

    public function getUnreadNotificationCount($userId) {
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count FROM forum_notifications WHERE user_id = ? AND is_read = 0",
            [$userId]
        );

        return (int)($result['count'] ?? 0);
    }
    
    private function validateFlair($type, $value) {
        switch ($type) {
            case 'station':
                $station = $this->db->fetch("SELECT Name FROM all_stn WHERE Code = ?", [$value]);
                return $station ? 
                    ['valid' => true, 'display' => $station['Name'] . " ({$value})"] :
                    ['valid' => false, 'message' => 'Invalid station code'];
                    
            case 'train':
                $train = $this->db->fetch("SELECT TRAIN_NAME FROM Train_master WHERE TRAIN_NUMBER = ?", [$value]);
                return $train ? 
                    ['valid' => true, 'display' => $train['TRAIN_NAME'] . " ({$value})"] :
                    ['valid' => false, 'message' => 'Invalid train number'];
                    
            case 'loco':
                $loco = $this->db->fetch("SELECT * FROM loco_current_position WHERE loco_no = ?", [$value]);
                return $loco ? 
                    ['valid' => true, 'display' => "Loco {$value}"] :
                    ['valid' => false, 'message' => 'Invalid locomotive number'];
                    
            default:
                return ['valid' => false, 'message' => 'Invalid flair type'];
        }
    }
    
    private function handleMediaUploads($postId, $mediaFiles) {
        error_log("=== handleMediaUploads START ===");
        error_log("Post ID: $postId");
        error_log("Media files count: " . count($mediaFiles));
        
        $uploadDir = UPLOAD_DIR . '/' . date('Y') . '/' . date('m') . '/post/' . $postId;
        error_log("Upload directory: $uploadDir");
        
        if (!is_dir($uploadDir)) {
            error_log("Creating upload directory");
            $created = mkdir($uploadDir, 0755, true);
            error_log("Directory created: " . ($created ? 'Success' : 'Failed'));
        } else {
            error_log("Upload directory already exists");
        }
        
        $sortOrder = 0;
        foreach ($mediaFiles as $i => $file) {
            error_log("Processing file $i: " . $file['name']);
            error_log("File error code: " . $file['error']);
            
            if ($file['error'] === UPLOAD_ERR_OK) {
                error_log("File has no upload error, processing...");
                $fileInfo = $this->processMediaFile($file, $uploadDir);
                error_log("processMediaFile returned: " . ($fileInfo ? 'Success' : 'NULL/Failed'));
                
                if ($fileInfo) {
                    error_log("Inserting media record to database");
                    error_log("File path: " . $fileInfo['path']);
                    
                    try {
                        $insertId = $this->db->insert('forum_media', [
                            'post_id' => $postId,
                            'original_name' => $file['name'],
                            'file_path' => $fileInfo['path'],
                            'file_size' => $file['size'],
                            'mime_type' => $file['type'],
                            'sort_order' => $sortOrder++
                        ]);
                        error_log("Database insert successful, ID: $insertId");
                    } catch (Exception $e) {
                        error_log("Database insert failed: " . $e->getMessage());
                    }
                } else {
                    error_log("processMediaFile returned NULL - file processing failed");
                }
            } else {
                error_log("File has upload error: " . $file['error']);
            }
        }
        error_log("=== handleMediaUploads END ===");
    }
    
    private function handleMediaUploadsSimple($postId, $mediaFiles) {
        $uploadDir = UPLOAD_DIR . '/' . date('Y') . '/' . date('m') . '/post/' . $postId;
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
            error_log("Failed to create upload directory: $uploadDir");
            return 0;
        }

        $successCount = 0;
        $sortOrder = 0;

        foreach ($mediaFiles as $file) {
            if (!is_array($file) || !isset($file['error'])) {
                continue;
            }

            if ($file['error'] !== UPLOAD_ERR_OK) {
                error_log('File upload error: ' . $file['error']);
                continue;
            }

            $mimeType = $file['type'] ?? '';
            if (!in_array($mimeType, ALLOWED_MIME_TYPES, true)) {
                error_log('Invalid file type: ' . $mimeType);
                continue;
            }

            $originalSize = (int)($file['size'] ?? 0);
            if ($originalSize <= 0 || $originalSize > MAX_FILE_SIZE) {
                error_log('File size out of bounds: ' . $originalSize . ' bytes');
                continue;
            }

            $finalPath = null;
            $finalSize = $originalSize;
            $finalMime = $mimeType;
            $baseName = hash('sha256', ($file['name'] ?? 'media') . microtime(true) . random_int(0, PHP_INT_MAX));
            $shouldCompress = $originalSize > self::MEDIA_COMPRESSION_TARGET_BYTES;
            $storedViaCompression = false;

            if ($shouldCompress && $this->canProcessImageType($mimeType)) {
                $imageResource = $this->createImageResource($file['tmp_name'], $mimeType);
                if ($imageResource) {
                    $resizedImage = $this->resizeImageIfNeeded($imageResource);
                    $webpFilename = $baseName . '.webp';
                    $webpPath = $uploadDir . '/' . $webpFilename;

                    if ($this->saveImageAsWebpUnderTarget($resizedImage, $webpPath, self::MEDIA_COMPRESSION_TARGET_BYTES)) {
                        $storedViaCompression = true;
                        $finalPath = $webpPath;
                        clearstatcache(true, $webpPath);
                        $compressedSize = filesize($webpPath);
                        if ($compressedSize !== false) {
                            $finalSize = (int)$compressedSize;
                        }
                        $finalMime = 'image/webp';
                    } else {
                        if (file_exists($webpPath)) {
                            @unlink($webpPath);
                        }
                    }

                    imagedestroy($resizedImage);
                }
            }

            if (!$storedViaCompression) {
                $extension = $this->determineUploadExtension($file['name'] ?? '', $mimeType);
                $filename = $baseName . '.' . $extension;
                $destination = $uploadDir . '/' . $filename;

                if (!move_uploaded_file($file['tmp_name'], $destination)) {
                    error_log('Failed to store uploaded media: ' . ($file['name'] ?? 'unknown file'));
                    continue;
                }

                $finalPath = $destination;
                clearstatcache(true, $destination);
                $movedSize = filesize($destination);
                if ($movedSize !== false) {
                    $finalSize = (int)$movedSize;
                }
                $detectedMime = @mime_content_type($destination);
                if ($detectedMime) {
                    $finalMime = $detectedMime;
                }
            }

            if (!$finalPath) {
                continue;
            }

            $relativePath = 'uploads/' . date('Y') . '/' . date('m') . '/post/' . $postId . '/' . basename($finalPath);

            try {
                $this->db->insert('forum_media', [
                    'post_id' => $postId,
                    'original_name' => $file['name'],
                    'file_path' => $relativePath,
                    'file_size' => $finalSize,
                    'mime_type' => $finalMime,
                    'sort_order' => $sortOrder++
                ]);
                $successCount++;
            } catch (Exception $e) {
                error_log('Database insert failed: ' . $e->getMessage());
                @unlink($finalPath);
            }
        }

        return $successCount;
    }

    private function canProcessImageType($mimeType) {
        return in_array($mimeType, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'], true);
    }

    private function createImageResource($path, $mimeType) {
        switch ($mimeType) {
            case 'image/jpeg':
            case 'image/jpg':
                return @imagecreatefromjpeg($path);
            case 'image/png':
                $image = @imagecreatefrompng($path);
                if ($image && function_exists('imagepalettetotruecolor') && !imageistruecolor($image)) {
                    imagepalettetotruecolor($image);
                }
                return $image;
            case 'image/webp':
                return @imagecreatefromwebp($path);
            default:
                return null;
        }
    }

    private function resizeImageIfNeeded($image) {
        $width = imagesx($image);
        $height = imagesy($image);

        if ($width <= self::MEDIA_MAX_WIDTH) {
            imagealphablending($image, true);
            imagesavealpha($image, true);
            return $image;
        }

        $newWidth = self::MEDIA_MAX_WIDTH;
        $newHeight = (int)round(($height * $newWidth) / max($width, 1));
        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        imagedestroy($image);

        imagealphablending($resized, true);
        imagesavealpha($resized, true);

        return $resized;
    }

    private function saveImageAsWebpUnderTarget($image, $filepath, $targetBytes) {
        if (!function_exists('imagewebp')) {
            return false;
        }

        imagealphablending($image, true);
        imagesavealpha($image, true);

        $quality = self::MEDIA_INITIAL_QUALITY;

        while ($quality >= self::MEDIA_MIN_QUALITY) {
            if (!imagewebp($image, $filepath, $quality)) {
                return false;
            }

            clearstatcache(true, $filepath);
            $fileSize = filesize($filepath);
            if ($fileSize !== false && $fileSize <= $targetBytes) {
                return true;
            }

            $quality -= self::MEDIA_QUALITY_STEP;
        }

        clearstatcache(true, $filepath);
        return file_exists($filepath);
    }

    private function determineUploadExtension($originalName, $mimeType) {
        $extension = strtolower(pathinfo((string)$originalName, PATHINFO_EXTENSION));
        $extension = preg_replace('/[^a-z0-9]/', '', $extension ?? '');

        if ($extension !== '') {
            return $extension;
        }

        $map = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/heic' => 'heic',
            'image/heif' => 'heif',
        ];

        return $map[$mimeType] ?? 'bin';
    }
    
    private function preProcessMediaFiles($mediaFiles) {
        $processedData = [];
        $successCount = 0;
        
        foreach ($mediaFiles as $i => $file) {
            if ($file['error'] === UPLOAD_ERR_OK) {
                error_log("Pre-processing file: " . $file['name']);
                
                // Validate file type
                if (!in_array($file['type'], ALLOWED_MIME_TYPES)) {
                    error_log("Invalid file type: " . $file['type']);
                    continue;
                }
                
                // Validate file size
                if ($file['size'] > MAX_FILE_SIZE) {
                    error_log("File too large: " . $file['size'] . " bytes");
                    continue;
                }
                
                // Check if GD extension is loaded
                if (!extension_loaded('gd')) {
                    error_log("GD extension not loaded");
                    continue;
                }
                
                // Process the image
                $processedFile = $this->processImageToMemory($file);
                if ($processedFile) {
                    $processedData[] = [
                        'original_file' => $file,
                        'processed_data' => $processedFile,
                        'sort_order' => $successCount
                    ];
                    $successCount++;
                    error_log("Successfully pre-processed: " . $file['name']);
                } else {
                    error_log("Failed to pre-process: " . $file['name']);
                }
            }
        }
        
        return ['count' => $successCount, 'data' => $processedData];
    }
    
    private function processImageToMemory($file) {
        // Create image resource
        $image = null;
        switch ($file['type']) {
            case 'image/jpeg':
            case 'image/jpg':
                $image = @imagecreatefromjpeg($file['tmp_name']);
                break;
            case 'image/png':
                $image = @imagecreatefrompng($file['tmp_name']);
                break;
            case 'image/webp':
                $image = @imagecreatefromwebp($file['tmp_name']);
                break;
        }
        
        if (!$image) {
            return null;
        }
        
        $width = imagesx($image);
        $height = imagesy($image);
        
        // Resize if too large
        if ($width > 1920) {
            $newWidth = 1920;
            $newHeight = ($height * $newWidth) / $width;
            $resized = imagecreatetruecolor($newWidth, $newHeight);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);
            $image = $resized;
            $width = $newWidth;
            $height = $newHeight;
        }
        
        // Convert to WebP in memory
        ob_start();
        if (imagewebp($image, null, 85)) {
            $webpData = ob_get_contents();
            ob_end_clean();
            imagedestroy($image);
            
            return [
                'data' => $webpData,
                'width' => $width,
                'height' => $height
            ];
        }
        
        ob_end_clean();
        imagedestroy($image);
        return null;
    }
    
    private function saveProcessedMediaToDatabase($postId, $processedMediaData) {
        $uploadDir = UPLOAD_DIR . '/' . date('Y') . '/' . date('m') . '/post/' . $postId;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        foreach ($processedMediaData as $mediaData) {
            $file = $mediaData['original_file'];
            $processed = $mediaData['processed_data'];
            
            // Generate filename and save to disk
            $filename = hash('sha256', $file['name'] . time() . rand()) . '.webp';
            $filepath = $uploadDir . '/' . $filename;
            
            if (file_put_contents($filepath, $processed['data'])) {
                // Save to database
                $relativePath = 'uploads/' . date('Y') . '/' . date('m') . '/post/' . $postId . '/' . $filename;
                
                $this->db->insert('forum_media', [
                    'post_id' => $postId,
                    'original_name' => $file['name'],
                    'file_path' => $relativePath,
                    'file_size' => $file['size'],
                    'mime_type' => $file['type'],
                    'sort_order' => $mediaData['sort_order']
                ]);
                
                error_log("Saved media file: $relativePath");
            } else {
                error_log("Failed to save media file: $filepath");
            }
        }
    }
    
    private function processMediaFile($file, $uploadDir) {
        error_log("=== processMediaFile START ===");
        error_log("File name: " . $file['name']);
        error_log("File type: " . $file['type']);
        error_log("File size: " . $file['size']);
        error_log("Upload dir: " . $uploadDir);
        
        // Validate file type
        error_log("Allowed MIME types: " . implode(', ', ALLOWED_MIME_TYPES));
        if (!in_array($file['type'], ALLOWED_MIME_TYPES)) {
            error_log("Invalid file type: " . $file['type']);
            return null;
        }
        error_log("File type validation passed");
        
        // Validate file size
        error_log("Max file size: " . MAX_FILE_SIZE);
        if ($file['size'] > MAX_FILE_SIZE) {
            error_log("File too large: " . $file['size'] . " bytes");
            return null;
        }
        error_log("File size validation passed");
        
        // Check if GD extension is loaded
        if (!extension_loaded('gd')) {
            error_log("GD extension not loaded");
            return null;
        }
        error_log("GD extension check passed");
        
        // Generate filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = hash('sha256', $file['name'] . time()) . '.webp';
        $filepath = $uploadDir . '/' . $filename;
        
        // Convert to WebP
        $image = null;
        switch ($file['type']) {
            case 'image/jpeg':
            case 'image/jpg':
                $image = imagecreatefromjpeg($file['tmp_name']);
                break;
            case 'image/png':
                $image = imagecreatefrompng($file['tmp_name']);
                break;
            case 'image/webp':
                $image = imagecreatefromwebp($file['tmp_name']);
                break;
            case 'image/heic':
            case 'image/heif':
                // For HEIC/HEIF, we'll try to use ImageMagick or fall back to treating as JPEG
                if (extension_loaded('imagick')) {
                    try {
                        $imagick = new Imagick($file['tmp_name']);
                        $imagick->setImageFormat('jpeg');
                        $tempFile = tempnam(sys_get_temp_dir(), 'heic_convert');
                        $imagick->writeImage($tempFile);
                        $image = imagecreatefromjpeg($tempFile);
                        unlink($tempFile);
                        $imagick->destroy();
                    } catch (Exception $e) {
                        // Fall back to treating as JPEG (some HEIC files work with this)
                        $image = @imagecreatefromjpeg($file['tmp_name']);
                    }
                } else {
                    // Fall back to treating as JPEG
                    $image = @imagecreatefromjpeg($file['tmp_name']);
                }
                break;
        }
        
        if ($image) {
            $width = imagesx($image);
            $height = imagesy($image);
            
            // Resize if too large (max 1920px width)
            if ($width > 1920) {
                $newWidth = 1920;
                $newHeight = ($height * $newWidth) / $width;
                $resized = imagecreatetruecolor($newWidth, $newHeight);
                imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                imagedestroy($image);
                $image = $resized;
                $width = $newWidth;
                $height = $newHeight;
            }
            
            if (imagewebp($image, $filepath, 85)) {
                imagedestroy($image);
                // Generate relative web path based on upload directory structure
                $postId = basename(dirname($filepath)); // Extract post ID from path
                $relativePath = 'uploads/' . date('Y') . '/' . date('m') . '/post/' . $postId . '/' . $filename;
                error_log("Media uploaded successfully: " . $relativePath);
                return [
                    'filename' => $filename,
                    'path' => $relativePath,
                    'width' => $width,
                    'height' => $height
                ];
            } else {
                error_log("Failed to save WebP image: " . $filepath);
            }
            imagedestroy($image);
        } else {
            error_log("Failed to create image resource from: " . $file['tmp_name']);
        }
        
        return null;
    }
    
    private function sanitizeTitle($title) {
        $decoded = $this->decodeHtmlEntities($title);
        $stripped = strip_tags($decoded);
        $normalizedWhitespace = preg_replace('/\s+/u', ' ', $stripped ?? '');
        $trimmed = trim($normalizedWhitespace);

        if ($trimmed === '') {
            return '';
        }

        if (function_exists('mb_substr')) {
            return mb_substr($trimmed, 0, 300, 'UTF-8');
        }

        return substr($trimmed, 0, 300);
    }

    private function sanitizeContent($content) {
        // Allow basic markdown formatting
        $allowedTags = '<p><br><strong><em><u><a><ul><ol><li><blockquote><code><pre>';
        $decoded = $this->decodeHtmlEntities($content);
        return strip_tags($decoded, $allowedTags);
    }

    private function sanitizeFlairValue($value) {
        if ($value === null) {
            return null;
        }

        $decoded = $this->decodeHtmlEntities($value);
        $normalized = preg_replace('/\s+/u', ' ', $decoded ?? '');
        $trimmed = trim($normalized);

        if ($trimmed === '') {
            return null;
        }

        if (function_exists('mb_substr')) {
            return mb_substr($trimmed, 0, 50, 'UTF-8');
        }

        return substr($trimmed, 0, 50);
    }

    private function sanitizeLocoNumber($value) {
        if ($value === null) {
            return null;
        }

        $decoded = $this->decodeHtmlEntities($value);
        $digitsOnly = preg_replace('/\D/', '', $decoded ?? '');

        if ($digitsOnly === '') {
            return null;
        }

        return substr($digitsOnly, 0, 5);
    }

    private function sanitizeStationCode($stationCode) {
        if ($stationCode === null) {
            return null;
        }

        $decoded = $this->decodeHtmlEntities($stationCode);
        $trimmed = strtoupper(trim($decoded));

        return $trimmed === '' ? null : substr($trimmed, 0, 10);
    }

    private function normalizeFlairType($flairType) {
        if ($flairType === null) {
            return null;
        }

        $normalized = strtolower(trim($flairType));

        switch ($normalized) {
            case 'loco':
            case 'locomotive':
                return 'loco';
            case 'station':
            case 'route':
            case 'news':
            case 'photo':
            case 'video':
            case 'discussion':
            case 'question':
            case 'general':
                return $normalized;
            case 'train':
                return 'train';
            default:
                return $normalized;
        }
    }

    private function decodeHtmlEntities($value) {
        $flags = ENT_QUOTES;
        if (defined('ENT_HTML5')) {
            $flags |= ENT_HTML5;
        }
        return html_entity_decode((string)$value, $flags, 'UTF-8');
    }

    private function calculatePostKarmaPenalty($postId) {
        $base = (int)$this->getConfig('karma_post', 10);
        $penalty = max(0, $base);

        $perUpvote = (int)$this->getConfig('karma_upvote_received', 1);
        if ($perUpvote > 0) {
            $row = $this->db->fetch(
                "SELECT COUNT(*) AS count FROM forum_votes WHERE voteable_type = 'post' AND voteable_id = ? AND vote_type = 1",
                [$postId]
            );
            $upvoteCount = (int)($row['count'] ?? 0);
            if ($upvoteCount > 0) {
                $penalty += $upvoteCount * $perUpvote;
            }
        }

        return $penalty;
    }
    
    private function calculateHotRank($score, $timestamp) {
        $order = log10(max(abs($score), 1));
        $sign = $score > 0 ? 1 : ($score < 0 ? -1 : 0);
        $seconds = $timestamp - 1134028003; // Epoch
        return $sign * $order + $seconds / 45000;
    }
    
    private function timeAgo($datetime) {
        $time = time() - strtotime($datetime);
        
        if ($time < 60) return 'just now';
        if ($time < 3600) return floor($time/60) . 'm ago';
        if ($time < 86400) return floor($time/3600) . 'h ago';
        if ($time < 2592000) return floor($time/86400) . 'd ago';
        if ($time < 31536000) return floor($time/2592000) . 'mo ago';
        return floor($time/31536000) . 'y ago';
    }
    
    private function getContentPreview($content, $length = 200) {
        $text = strip_tags($content);
        return strlen($text) > $length ? substr($text, 0, $length) . '...' : $text;
    }
    
    private function canEditComment($comment) {
        if (!isset($_SESSION['user_id'])) return false;
        
        $editWindowDays = $this->getConfig('comment_edit_window_days', 7);
        $createdTime = strtotime($comment['created_at']);
        $editDeadline = $createdTime + ($editWindowDays * 24 * 3600);
        
        return $_SESSION['user_id'] == $comment['user_id'] && time() < $editDeadline;
    }
    

    private function loadMediaForPosts(array $postIds) {
        $postIds = array_values(array_filter(array_map('intval', $postIds)));
        if (empty($postIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($postIds), '?'));

        try {
            $rows = $this->db->fetchAll(
                "SELECT post_id, file_path, original_name, mime_type, file_size FROM forum_media WHERE post_id IN ($placeholders) ORDER BY post_id, sort_order",
                $postIds
            );
        } catch (Exception $e) {
            error_log('Failed to load media for posts: ' . $e->getMessage());
            return [];
        }

        if (empty($rows)) {
            return [];
        }

        $mediaMap = [];
        foreach ($rows as $row) {
            $postId = (int)($row['post_id'] ?? 0);
            if ($postId <= 0) {
                continue;
            }

            $relativePath = (string)($row['file_path'] ?? '');
            $publicPath = $relativePath;
            if ($relativePath !== '' && defined('APP_URL') && APP_URL !== '') {
                $publicPath = rtrim(APP_URL, '/') . '/' . ltrim($relativePath, '/');
            }

            $mediaRecord = [
                'path' => $publicPath,
                'name' => $row['original_name'] ?? '',
                'file_path' => $relativePath,
                'original_name' => $row['original_name'] ?? ''
            ];

            if (isset($row['mime_type'])) {
                $mediaRecord['mime_type'] = $row['mime_type'];
            }

            if (isset($row['file_size'])) {
                $mediaRecord['file_size'] = (int)$row['file_size'];
            }

            $mediaMap[$postId][] = $mediaRecord;
        }

        return $mediaMap;
    }

    private function createNotification($userId, $type, $title, $message, $data = null) {
        $linkUrl = null;

        if (is_array($data)) {
            if (isset($data['comment_id']) && isset($data['post_id'])) {
                $linkUrl = 'post.php?id=' . urlencode($data['post_id']) . '#comment-' . urlencode($data['comment_id']);
            } elseif (isset($data['post_id'])) {
                $linkUrl = 'post.php?id=' . urlencode($data['post_id']);
            }
        } elseif (is_string($data) && trim($data) !== '') {
            $linkUrl = $data;
        }

        $this->db->insert('forum_notifications', [
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'link_url' => $linkUrl
        ]);

        $this->maybeSendNotificationEmail($userId);
    }

    private function maybeSendNotificationEmail($userId) {
        $threshold = (int)$this->getConfig('notification_email_threshold', 10);
        if ($threshold <= 0) {
            return;
        }

        $unreadCount = $this->getUnreadNotificationCount($userId);
        if ($unreadCount < $threshold) {
            return;
        }

        $user = $this->db->fetch(
            "SELECT id, email, username, last_notification_email FROM forum_users WHERE id = ?",
            [$userId]
        );

        if (!$user || empty($user['email'])) {
            return;
        }

        $cooldownHours = (int)$this->getConfig('notification_email_cooldown_hours', 12);
        if (!empty($user['last_notification_email']) && $cooldownHours > 0) {
            $lastSent = strtotime($user['last_notification_email']);
            if ($lastSent !== false && $lastSent > strtotime("-{$cooldownHours} hours")) {
                return;
            }
        }

        $previewLimit = min(10, max(1, $threshold));
        $recentNotifications = $this->db->fetchAll(
            "SELECT title, message, link_url, created_at FROM forum_notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT ?",
            [$userId, $previewLimit]
        );

        if (empty($recentNotifications)) {
            return;
        }

        $sent = $this->auth->sendNotificationDigest($user, $recentNotifications, $unreadCount);

        if ($sent) {
            $this->db->update('forum_users', [
                'last_notification_email' => date('Y-m-d H:i:s')
            ], 'id = ?', [$userId]);
        }
    }
    
    private function getConfig($key, $default = null) {
        $config = $this->db->fetch("SELECT config_value FROM config WHERE config_key = ?", [$key]);
        return $config ? $config['config_value'] : $default;
    }
}
?>