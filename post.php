<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/posts.php';
require __DIR__ . '/includes/markdown.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$post = null;
$dbError = '';

if ($slug !== '') {
    try {
        $pdo = get_db();
        $post = get_post_by_slug($pdo, $slug, is_logged_in());
    } catch (Throwable $e) {
        $dbError = $e->getMessage();
    }
}

if ($dbError === '' && $post === null) {
    http_response_code(404);
}

$pageTitle = $post !== null
    ? $post['title'] . ' — ' . blog_title()
    : 'Not Found — ' . blog_title();
$metaDescription = $post !== null
    ? (string) $post['description']
    : blog_subtitle();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?></title>
    <meta name="description" content="<?php echo e($metaDescription); ?>">
    <?php echo theme_init_script(); ?>
    <link rel="stylesheet" href="<?php echo e(app_url('assets/style.css')); ?>">
</head>
<body>
    <div class="shell">
        <header class="site-header">
            <div class="brand-group">
                <a class="brand" href="<?php echo e(app_url('index.php')); ?>"><?php echo e(blog_title()); ?></a>
            </div>
            <nav class="site-nav" aria-label="Primary">
                <a href="<?php echo e(app_url('index.php')); ?>">← All Posts</a>
                <?php if (is_logged_in()) : ?>
                    <a href="<?php echo e(app_url('dashboard.php')); ?>">Dashboard</a>
                    <?php if ($post !== null) : ?>
                        <a href="<?php echo e(app_url('edit.php?id=' . (int) $post['id'])); ?>">Edit</a>
                    <?php endif; ?>
                <?php endif; ?>
                <button type="button" class="theme-toggle" data-theme-toggle aria-label="Toggle color theme" aria-pressed="false">
                    Theme
                </button>
            </nav>
        </header>

        <main>
            <?php if ($dbError !== '') : ?>
                <div class="alert alert-error" role="alert">
                    <?php echo e($dbError); ?>
                </div>
            <?php elseif ($post === null) : ?>
                <div class="empty-state">
                    <h1>Post not found</h1>
                    <p>The article you are looking for does not exist or has not been published yet.</p>
                    <p><a href="<?php echo e(app_url('index.php')); ?>">Return to all posts</a></p>
                </div>
            <?php else : ?>
                <?php if ($post['status'] !== 'published') : ?>
                    <div class="alert alert-notice" role="status">
                        Draft preview — only visible while signed in.
                    </div>
                <?php endif; ?>

                <article class="article">
                    <header class="article-header">
                        <?php $displayDate = $post['published_at'] ?: $post['created_at']; ?>
                        <div class="post-meta">
                            <time datetime="<?php echo e((string) $displayDate); ?>"><?php echo e(format_date((string) $displayDate)); ?></time>
                            <span aria-hidden="true">·</span>
                            <span><?php echo reading_time((string) $post['content']); ?> min read</span>
                        </div>
                        <h1 class="article-title"><?php echo e((string) $post['title']); ?></h1>
                        <p class="article-lead"><?php echo e((string) $post['description']); ?></p>
                        <?php if (!empty($post['tags'])) : ?>
                            <div class="post-tags">
                                <?php foreach ($post['tags'] as $tag) : ?>
                                    <a class="tag" href="<?php echo e(tag_url($tag['slug'])); ?>">#<?php echo e($tag['name']); ?></a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </header>

                    <div class="prose">
                        <?php echo markdown_to_html((string) $post['content']); ?>
                    </div>
                </article>
            <?php endif; ?>
        </main>

        <footer class="site-footer">
            <a href="<?php echo e(app_url('index.php')); ?>">← Back to <?php echo e(blog_title()); ?></a>
        </footer>
    </div>

    <script src="<?php echo e(app_url('assets/app.js')); ?>"></script>
</body>
</html>
