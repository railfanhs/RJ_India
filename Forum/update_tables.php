<?php
// Script to update all table references to use forum_ prefix

$files = [
    'Auth.php',
    'PostManager.php', 
    'index.php',
    'search.php',
    'profile.php',
    'post.php'
];

$replacements = [
    'FROM users' => 'FROM forum_users',
    'FROM posts' => 'FROM forum_posts', 
    'FROM comments' => 'FROM forum_comments',
    'FROM votes' => 'FROM forum_votes',
    'FROM media' => 'FROM forum_media',
    'FROM notifications' => 'FROM forum_notifications',
    'FROM reports' => 'FROM forum_reports',
    'JOIN users' => 'JOIN forum_users',
    'JOIN posts' => 'JOIN forum_posts',
    'JOIN comments' => 'JOIN forum_comments', 
    'INSERT INTO users' => 'INSERT INTO forum_users',
    'INSERT INTO posts' => 'INSERT INTO forum_posts',
    'INSERT INTO comments' => 'INSERT INTO forum_comments',
    'INSERT INTO votes' => 'INSERT INTO forum_votes',
    'INSERT INTO media' => 'INSERT INTO forum_media',
    'UPDATE users' => 'UPDATE forum_users',
    'UPDATE posts' => 'UPDATE forum_posts',
    'UPDATE comments' => 'UPDATE forum_comments'
];

foreach ($files as $filename) {
    $filepath = __DIR__ . '/' . $filename;
    if (file_exists($filepath)) {
        $content = file_get_contents($filepath);
        $originalContent = $content;
        
        foreach ($replacements as $search => $replace) {
            $content = str_replace($search, $replace, $content);
        }
        
        if ($content !== $originalContent) {
            file_put_contents($filepath, $content);
            echo "✅ Updated table references in $filename\n";
        } else {
            echo "ℹ️ No changes needed in $filename\n";
        }
    } else {
        echo "⚠️ File not found: $filename\n";
    }
}

echo "\n🎉 Table reference update complete!\n";
echo "Now run the SQL commands in phpMyAdmin to create the forum tables.\n";
?>