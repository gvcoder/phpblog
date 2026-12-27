<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect_to(app_url('dashboard.php'));
}

$error = '';
$usernameValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $usernameValue = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $result = attempt_login($usernameValue, $password);
    if ($result['ok']) {
        redirect_to(app_url('dashboard.php'));
    }

    $error = $result['error'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?php echo e(blog_title()); ?></title>
    <?php echo theme_init_script(); ?>
    <link rel="stylesheet" href="<?php echo e(app_url('assets/style.css')); ?>">
</head>
<body>
    <div class="shell shell-narrow">
        <header class="site-header">
            <div class="brand-group">
                <a class="brand" href="<?php echo e(app_url('index.php')); ?>"><?php echo e(blog_title()); ?></a>
            </div>
            <nav class="site-nav" aria-label="Primary">
                <a href="<?php echo e(app_url('index.php')); ?>">← Blog</a>
                <button type="button" class="theme-toggle" data-theme-toggle aria-label="Toggle color theme" aria-pressed="false">
                    Theme
                </button>
            </nav>
        </header>

        <main>
            <section class="card form-card">
                <h1 class="page-heading">Author Login</h1>
                <p class="muted">Sign in to manage posts.</p>

                <?php if ($error !== '') : ?>
                    <div class="alert alert-error" role="alert"><?php echo e($error); ?></div>
                <?php endif; ?>

                <form method="post" class="form-stack" autocomplete="on">
                    <?php echo csrf_field(); ?>
                    <label class="field">
                        <span>Username</span>
                        <input
                            type="text"
                            name="username"
                            value="<?php echo e($usernameValue); ?>"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </label>
                    <label class="field">
                        <span>Password</span>
                        <input
                            type="password"
                            name="password"
                            autocomplete="current-password"
                            required
                        >
                    </label>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Sign In</button>
                    </div>
                </form>
            </section>
        </main>
    </div>

    <script src="<?php echo e(app_url('assets/app.js')); ?>"></script>
</body>
</html>
