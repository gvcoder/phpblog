<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/posts.php';

require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(app_url('dashboard.php'));
}

require_csrf();

$id = (int) ($_POST['id'] ?? 0);
if ($id > 0) {
    try {
        $pdo = get_db();
        if (delete_post($pdo, $id)) {
            flash_set('notice', 'Post deleted.');
        } else {
            flash_set('error', 'Post not found.');
        }
    } catch (Throwable $e) {
        flash_set('error', $e->getMessage());
    }
}

redirect_to(app_url('dashboard.php'));
