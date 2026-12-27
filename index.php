<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/posts.php';

$page = max(1, (int) ($_GET['page'] ?? 1));
$tagSlug = trim((string) ($_GET['tag'] ?? ''));
$perPage = 10;

$dbError = '';
$posts = [];
$tags = [];
$totalPages = 1;
$activeTag = null;

try {
    $pdo = get_db();
    $result = get_published_posts($pdo, $page, $perPage, $tagSlug !== '' ? $tagSlug : null);
    $posts = $result['posts'];
    $page = $result['page'];
    $totalPages = $result['total_pages'];
    $activeTag = $result['active_tag'];
    $tags = get_all_tags($pdo, true);
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$pageTitle = $activeTag !== null
    ? '#' . $activeTag['name'] . ' — ' . blog_title()
    : blog_title();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?></title>
    <meta name="description" content="<?php echo e(blog_subtitle()); ?>">
    <?php echo theme_init_script(); ?>
    <link rel="stylesheet" href="<?php echo e(app_url('assets/style.css')); ?>">
</head>
<body>
    <div class="shell">
        <header class="site-header">
            <div class="brand-group">
                <a class="brand" href="<?php echo e(app_url('index.php')); ?>"><?php echo e(blog_title()); ?></a>
                <p class="subtitle"><?php echo e(blog_subtitle()); ?></p>
            </div>
            <nav class="site-nav" aria-label="Primary">
                <a href="<?php echo e(app_url('index.php')); ?>"<?php echo $activeTag === null ? ' aria-current="page"' : ''; ?>>Posts</a>
                <?php if (is_logged_in()) : ?>
                    <a href="<?php echo e(app_url('dashboard.php')); ?>">Dashboard</a>
                <?php else : ?>
                    <a href="<?php echo e(app_url('login.php')); ?>">Login</a>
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
            <?php else : ?>
                <?php if ($tags !== []) : ?>
                    <nav class="tag-bar" aria-label="Filter by tag">
                        <a class="tag<?php echo $activeTag === null ? ' tag-active' : ''; ?>" href="<?php echo e(app_url('index.php')); ?>">All</a>
                        <?php foreach ($tags as $tag) : ?>
                            <?php $isActive = $activeTag !== null && $activeTag['slug'] === $tag['slug']; ?>
                            <a class="tag<?php echo $isActive ? ' tag-active' : ''; ?>" href="<?php echo e(tag_url($tag['slug'])); ?>">
                                #<?php echo e($tag['name']); ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>

                <?php if ($tagSlug !== '' && $activeTag === null) : ?>
                    <div class="empty-state">
                        <p>No posts found for tag <strong>#<?php echo e($tagSlug); ?></strong>.</p>
                        <p><a href="<?php echo e(app_url('index.php')); ?>">View all posts</a></p>
                    </div>
                <?php elseif ($posts === []) : ?>
                    <div class="empty-state">
                        <p>No posts published yet.</p>
                    </div>
                <?php else : ?>
                    <div class="post-list">
                        <?php foreach ($posts as $post) : ?>
                            <?php $displayDate = $post['published_at'] ?: $post['created_at']; ?>
                            <article class="post-item">
                                <div class="post-meta">
                                    <time datetime="<?php echo e((string) $displayDate); ?>"><?php echo e(format_date((string) $displayDate)); ?></time>
                                    <span aria-hidden="true">·</span>
                                    <span><?php echo reading_time((string) $post['content']); ?> min read</span>
                                </div>
                                <h2 class="post-title">
                                    <a href="<?php echo e(post_url((string) $post['slug'])); ?>">
                                        <?php echo e((string) $post['title']); ?>
                                    </a>
                                </h2>
                                <p class="post-excerpt"><?php echo e((string) $post['description']); ?></p>
                                <?php if (!empty($post['tags'])) : ?>
                                    <div class="post-tags">
                                        <?php foreach ($post['tags'] as $tag) : ?>
                                            <a class="tag" href="<?php echo e(tag_url($tag['slug'])); ?>">#<?php echo e($tag['name']); ?></a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($totalPages > 1) : ?>
                        <?php
                        $pageLink = static function (int $targetPage) use ($activeTag): string {
                            $params = ['page' => $targetPage];
                            if ($activeTag !== null) {
                                $params['tag'] = $activeTag['slug'];
                            }
                            return app_url('index.php?' . http_build_query($params));
                        };
                        ?>
                        <nav class="pagination" aria-label="Pagination">
                            <span class="pagination-info">Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>
                            <div class="pagination-links">
                                <?php if ($page > 1) : ?>
                                    <a class="btn btn-ghost" href="<?php echo e($pageLink($page - 1)); ?>">← Previous</a>
                                <?php else : ?>
                                    <span class="btn btn-ghost btn-disabled" aria-disabled="true">← Previous</span>
                                <?php endif; ?>

                                <?php if ($page < $totalPages) : ?>
                                    <a class="btn btn-ghost" href="<?php echo e($pageLink($page + 1)); ?>">Next →</a>
                                <?php else : ?>
                                    <span class="btn btn-ghost btn-disabled" aria-disabled="true">Next →</span>
                                <?php endif; ?>
                            </div>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        </main>

        <footer class="site-footer">
            <span><?php echo e(blog_title()); ?></span>
        </footer>
    </div>

    <script src="<?php echo e(app_url('assets/app.js')); ?>"></script>
</body>
</html>
