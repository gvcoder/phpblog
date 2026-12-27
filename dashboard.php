<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/posts.php';

require_auth();

$flash = flash_get();
$dbError = '';
$posts = [];

try {
    $pdo = get_db();
    $posts = get_admin_posts($pdo);
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — <?php echo e(blog_title()); ?></title>
    <?php echo theme_init_script(); ?>
    <link rel="stylesheet" href="<?php echo e(app_url('assets/style.css')); ?>">
</head>
<body>
    <div class="shell">
        <header class="site-header">
            <div class="brand-group">
                <a class="brand" href="<?php echo e(app_url('dashboard.php')); ?>">Dashboard</a>
                <p class="subtitle"><?php echo count($posts); ?> <?php echo count($posts) === 1 ? 'post' : 'posts'; ?></p>
            </div>
            <nav class="site-nav" aria-label="Admin">
                <a href="<?php echo e(app_url('index.php')); ?>">View Blog</a>
                <a class="btn btn-primary" href="<?php echo e(app_url('edit.php')); ?>">+ New Post</a>
                <form method="post" action="<?php echo e(app_url('logout.php')); ?>" class="inline-form">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn btn-ghost">Logout</button>
                </form>
                <button type="button" class="theme-toggle" data-theme-toggle aria-label="Toggle color theme" aria-pressed="false">
                    Theme
                </button>
            </nav>
        </header>

        <main>
            <?php if ($flash !== null) : ?>
                <div class="alert alert-<?php echo e($flash['type']); ?>" role="status">
                    <?php echo e($flash['message']); ?>
                </div>
            <?php endif; ?>

            <?php if ($dbError !== '') : ?>
                <div class="alert alert-error" role="alert">
                    <?php echo e($dbError); ?>
                </div>
            <?php elseif ($posts === []) : ?>
                <div class="empty-state">
                    <p>No posts yet.</p>
                    <p><a class="btn btn-primary" href="<?php echo e(app_url('edit.php')); ?>">Write your first post</a></p>
                </div>
            <?php else : ?>
                <div class="admin-list">
                    <?php foreach ($posts as $post) : ?>
                        <?php
                        $isPublished = $post['status'] === 'published';
                        $displayDate = $isPublished
                            ? format_date((string) ($post['published_at'] ?: $post['created_at']))
                            : 'Updated ' . format_date((string) $post['updated_at']);
                        ?>
                        <div class="admin-row">
                            <div class="admin-row-main">
                                <div class="admin-row-title">
                                    <a href="<?php echo e(app_url('edit.php?id=' . (int) $post['id'])); ?>">
                                        <?php echo e((string) $post['title']); ?>
                                    </a>
                                    <span class="badge <?php echo $isPublished ? 'badge-published' : 'badge-draft'; ?>">
                                        <?php echo $isPublished ? 'Published' : 'Draft'; ?>
                                    </span>
                                </div>
                                <div class="admin-row-meta">
                                    <span>/<?php echo e((string) $post['slug']); ?></span>
                                    <span aria-hidden="true">·</span>
                                    <span><?php echo e($displayDate); ?></span>
                                </div>
                            </div>

                            <div class="admin-row-actions">
                                <a class="btn btn-ghost" href="<?php echo e(post_url((string) $post['slug'])); ?>">
                                    <?php echo $isPublished ? 'View' : 'Preview'; ?>
                                </a>
                                <a class="btn btn-ghost" href="<?php echo e(app_url('edit.php?id=' . (int) $post['id'])); ?>">Edit</a>
                                <form
                                    method="post"
                                    action="<?php echo e(app_url('delete.php')); ?>"
                                    class="inline-form"
                                    data-confirm="Delete &quot;<?php echo e((string) $post['title']); ?>&quot;? This cannot be undone."
                                >
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="id" value="<?php echo (int) $post['id']; ?>">
                                    <button type="submit" class="btn btn-ghost btn-danger">Delete</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script src="<?php echo e(app_url('assets/app.js')); ?>"></script>
</body>
</html>
