<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/posts.php';

require_auth();

$idParam = isset($_GET['id']) ? (int) $_GET['id'] : null;
$isEditing = $idParam !== null && $idParam > 0;

$error = '';
$form = [
    'title' => '',
    'slug' => '',
    'description' => '',
    'content' => '',
    'tags' => '',
    'status' => 'draft',
];

try {
    $pdo = get_db();

    if ($isEditing) {
        $existing = get_post_by_id($pdo, $idParam);
        if ($existing === null) {
            flash_set('error', 'Post not found.');
            redirect_to(app_url('dashboard.php'));
        }

        $form = [
            'title' => (string) $existing['title'],
            'slug' => (string) $existing['slug'],
            'description' => (string) $existing['description'],
            'content' => (string) $existing['content'],
            'tags' => implode(', ', array_map(static fn (array $t): string => $t['name'], $existing['tags'])),
            'status' => (string) $existing['status'],
        ];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();

        $form = [
            'title' => trim((string) ($_POST['title'] ?? '')),
            'slug' => trim((string) ($_POST['slug'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'content' => trim((string) ($_POST['content'] ?? '')),
            'tags' => trim((string) ($_POST['tags'] ?? '')),
            'status' => ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft',
        ];

        if ($form['title'] === '' || $form['description'] === '' || $form['content'] === '') {
            $error = 'Title, short description, and content are required.';
        } elseif (mb_strlen($form['title']) > 255) {
            $error = 'Title must be 255 characters or fewer.';
        } elseif (mb_strlen($form['description']) > 500) {
            $error = 'Short description must be 500 characters or fewer.';
        } else {
            $saved = save_post($pdo, $form, $isEditing ? $idParam : null);
            $verb = $isEditing ? 'updated' : 'created';
            flash_set('notice', 'Post ' . $verb . ' (' . $saved['status'] . ').');
            redirect_to(app_url('dashboard.php'));
        }
    }
} catch (Throwable $e) {
    $error = $e->getMessage();
}

$heading = $isEditing ? 'Edit Post' : 'New Post';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($heading); ?> — <?php echo e(blog_title()); ?></title>
    <?php echo theme_init_script(); ?>
    <link rel="stylesheet" href="<?php echo e(app_url('assets/style.css')); ?>">
</head>
<body>
    <div class="shell">
        <header class="site-header">
            <div class="brand-group">
                <a class="brand" href="<?php echo e(app_url('dashboard.php')); ?>"><?php echo e($heading); ?></a>
            </div>
            <nav class="site-nav" aria-label="Editor">
                <a href="<?php echo e(app_url('dashboard.php')); ?>">← Dashboard</a>
                <?php if ($isEditing && $form['slug'] !== '') : ?>
                    <a href="<?php echo e(post_url($form['slug'])); ?>">Preview</a>
                <?php endif; ?>
                <button type="button" class="theme-toggle" data-theme-toggle aria-label="Toggle color theme" aria-pressed="false">
                    Theme
                </button>
            </nav>
        </header>

        <main>
            <?php if ($error !== '') : ?>
                <div class="alert alert-error" role="alert"><?php echo e($error); ?></div>
            <?php endif; ?>

            <form method="post" class="form-stack">
                <?php echo csrf_field(); ?>

                <label class="field">
                    <span>Title</span>
                    <input
                        type="text"
                        name="title"
                        maxlength="255"
                        value="<?php echo e($form['title']); ?>"
                        required
                    >
                </label>

                <div class="field-row">
                    <label class="field">
                        <span>Slug <small class="muted">(optional, auto-generated)</small></span>
                        <input
                            type="text"
                            name="slug"
                            maxlength="160"
                            placeholder="my-tech-post"
                            value="<?php echo e($form['slug']); ?>"
                        >
                    </label>

                    <label class="field">
                        <span>Status</span>
                        <select name="status">
                            <option value="draft"<?php echo $form['status'] === 'draft' ? ' selected' : ''; ?>>Draft</option>
                            <option value="published"<?php echo $form['status'] === 'published' ? ' selected' : ''; ?>>Published</option>
                        </select>
                    </label>
                </div>

                <label class="field">
                    <span>Short Description</span>
                    <input
                        type="text"
                        name="description"
                        maxlength="500"
                        value="<?php echo e($form['description']); ?>"
                        required
                    >
                </label>

                <label class="field">
                    <span>Content <small class="muted">(Markdown supported: # headings, **bold**, `code`, ```fenced```, - lists, [links](https://...))</small></span>
                    <textarea
                        name="content"
                        rows="16"
                        class="editor-textarea"
                        required
                    ><?php echo e($form['content']); ?></textarea>
                </label>

                <label class="field">
                    <span>Tags <small class="muted">(comma-separated)</small></span>
                    <input
                        type="text"
                        name="tags"
                        placeholder="php, mysql, hosting"
                        value="<?php echo e($form['tags']); ?>"
                    >
                </label>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $isEditing ? 'Save Changes' : 'Save Post'; ?>
                    </button>
                    <a class="btn btn-ghost" href="<?php echo e(app_url('dashboard.php')); ?>">Cancel</a>
                </div>
            </form>
        </main>
    </div>

    <script src="<?php echo e(app_url('assets/app.js')); ?>"></script>
</body>
</html>
