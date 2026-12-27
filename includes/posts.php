<?php

declare(strict_types=1);

/**
 * Normalize a comma-separated tag string into unique [name, slug] pairs.
 *
 * @return list<array{name: string, slug: string}>
 */
function normalize_tag_names(string $raw): array
{
    if (trim($raw) === '') {
        return [];
    }

    $seen = [];
    $result = [];
    foreach (explode(',', $raw) as $item) {
        $name = trim($item);
        if ($name === '') {
            continue;
        }
        $name = mb_substr($name, 0, 64);
        $slug = slugify($name);
        if (isset($seen[$slug])) {
            continue;
        }
        $seen[$slug] = true;
        $result[] = [
            'name' => $name,
            'slug' => $slug,
        ];
    }

    return $result;
}

function generate_unique_slug(PDO $pdo, string $source, ?int $excludeId = null): string
{
    $base = slugify($source);
    $candidate = $base;
    $suffix = 2;

    while (true) {
        if ($excludeId !== null) {
            $stmt = $pdo->prepare('SELECT id FROM posts WHERE slug = ? AND id <> ? LIMIT 1');
            $stmt->execute([$candidate, $excludeId]);
        } else {
            $stmt = $pdo->prepare('SELECT id FROM posts WHERE slug = ? LIMIT 1');
            $stmt->execute([$candidate]);
        }

        if ($stmt->fetch() === false) {
            return $candidate;
        }

        $candidate = substr($base, 0, 140) . '-' . $suffix;
        $suffix++;
    }
}

/**
 * Attach tags to an array of post rows in a single batched query.
 *
 * @param list<array<string, mixed>> $posts
 * @return list<array<string, mixed>>
 */
function attach_tags_to_posts(PDO $pdo, array $posts): array
{
    if ($posts === []) {
        return [];
    }

    $ids = array_map(static fn (array $p): int => (int) $p['id'], $posts);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $sql = "SELECT pt.post_id, t.id, t.name, t.slug
            FROM post_tags pt
            INNER JOIN tags t ON t.id = pt.tag_id
            WHERE pt.post_id IN ({$placeholders})
            ORDER BY t.name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($ids);

    $grouped = [];
    foreach ($stmt->fetchAll() as $row) {
        $pid = (int) $row['post_id'];
        $grouped[$pid][] = [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'slug' => (string) $row['slug'],
        ];
    }

    foreach ($posts as &$post) {
        $post['tags'] = $grouped[(int) $post['id']] ?? [];
    }
    unset($post);

    return $posts;
}

/**
 * Fetch paginated published posts, optionally filtered by tag slug.
 *
 * @return array{
 *   posts: list<array<string, mixed>>,
 *   total: int,
 *   page: int,
 *   total_pages: int,
 *   active_tag: array{id: int, name: string, slug: string}|null
 * }
 */
function get_published_posts(PDO $pdo, int $page = 1, int $perPage = 10, ?string $tagSlug = null): array
{
    $page = max(1, $page);
    $perPage = max(1, min(50, $perPage));
    $activeTag = null;

    if ($tagSlug !== null && $tagSlug !== '') {
        $tagStmt = $pdo->prepare('SELECT id, name, slug FROM tags WHERE slug = ? LIMIT 1');
        $tagStmt->execute([$tagSlug]);
        $found = $tagStmt->fetch();
        if ($found === false) {
            return [
                'posts' => [],
                'total' => 0,
                'page' => 1,
                'total_pages' => 1,
                'active_tag' => null,
            ];
        }
        $activeTag = [
            'id' => (int) $found['id'],
            'name' => (string) $found['name'],
            'slug' => (string) $found['slug'],
        ];

        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM posts p
             INNER JOIN post_tags pt ON pt.post_id = p.id
             WHERE p.status = 'published' AND pt.tag_id = ?"
        );
        $countStmt->execute([$activeTag['id']]);
        $total = (int) $countStmt->fetchColumn();
    } else {
        $total = (int) $pdo->query("SELECT COUNT(*) FROM posts WHERE status = 'published'")->fetchColumn();
    }

    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    if ($activeTag !== null) {
        $stmt = $pdo->prepare(
            "SELECT p.* FROM posts p
             INNER JOIN post_tags pt ON pt.post_id = p.id
             WHERE p.status = 'published' AND pt.tag_id = ?
             ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC
             LIMIT ? OFFSET ?"
        );
        $stmt->bindValue(1, $activeTag['id'], PDO::PARAM_INT);
        $stmt->bindValue(2, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();
    } else {
        $stmt = $pdo->prepare(
            "SELECT * FROM posts
             WHERE status = 'published'
             ORDER BY COALESCE(published_at, created_at) DESC, id DESC
             LIMIT ? OFFSET ?"
        );
        $stmt->bindValue(1, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(2, $offset, PDO::PARAM_INT);
        $stmt->execute();
    }

    $posts = attach_tags_to_posts($pdo, $stmt->fetchAll());

    return [
        'posts' => $posts,
        'total' => $total,
        'page' => $page,
        'total_pages' => $totalPages,
        'active_tag' => $activeTag,
    ];
}

/**
 * @return list<array{id: int, name: string, slug: string, post_count: int}>
 */
function get_all_tags(PDO $pdo, bool $publishedOnly = true): array
{
    if ($publishedOnly) {
        $sql = "SELECT t.id, t.name, t.slug, COUNT(p.id) AS post_count
                FROM tags t
                INNER JOIN post_tags pt ON pt.tag_id = t.id
                INNER JOIN posts p ON p.id = pt.post_id AND p.status = 'published'
                GROUP BY t.id, t.name, t.slug
                ORDER BY t.name ASC";
    } else {
        $sql = "SELECT t.id, t.name, t.slug, COUNT(pt.post_id) AS post_count
                FROM tags t
                LEFT JOIN post_tags pt ON pt.tag_id = t.id
                GROUP BY t.id, t.name, t.slug
                ORDER BY t.name ASC";
    }

    $rows = $pdo->query($sql)->fetchAll();
    return array_map(static fn (array $r): array => [
        'id' => (int) $r['id'],
        'name' => (string) $r['name'],
        'slug' => (string) $r['slug'],
        'post_count' => (int) $r['post_count'],
    ], $rows);
}

/**
 * @return array<string, mixed>|null
 */
function get_post_by_slug(PDO $pdo, string $slug, bool $includeDrafts = false): ?array
{
    if ($includeDrafts) {
        $stmt = $pdo->prepare('SELECT * FROM posts WHERE slug = ? LIMIT 1');
    } else {
        $stmt = $pdo->prepare("SELECT * FROM posts WHERE slug = ? AND status = 'published' LIMIT 1");
    }
    $stmt->execute([$slug]);
    $post = $stmt->fetch();
    if ($post === false) {
        return null;
    }

    return attach_tags_to_posts($pdo, [$post])[0];
}

/**
 * @return array<string, mixed>|null
 */
function get_post_by_id(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM posts WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $post = $stmt->fetch();
    if ($post === false) {
        return null;
    }

    return attach_tags_to_posts($pdo, [$post])[0];
}

/**
 * @return list<array<string, mixed>>
 */
function get_admin_posts(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT * FROM posts ORDER BY created_at DESC, id DESC');
    return attach_tags_to_posts($pdo, $stmt->fetchAll());
}

/**
 * Create or update a post and sync its tags atomically.
 *
 * @param array{title: string, slug?: string, description: string, content: string, status: string, tags: string} $data
 * @return array<string, mixed>
 */
function save_post(PDO $pdo, array $data, ?int $id = null): array
{
    $title = trim($data['title']);
    $description = trim($data['description']);
    $content = trim($data['content']);
    $status = $data['status'] === 'published' ? 'published' : 'draft';
    $rawSlug = trim((string) ($data['slug'] ?? ''));
    $slugSource = $rawSlug !== '' ? $rawSlug : $title;
    $tags = normalize_tag_names((string) ($data['tags'] ?? ''));

    $pdo->beginTransaction();
    try {
        $slug = generate_unique_slug($pdo, $slugSource, $id);
        $now = date('Y-m-d H:i:s');

        if ($id === null) {
            $publishedAt = $status === 'published' ? $now : null;
            $stmt = $pdo->prepare(
                'INSERT INTO posts (slug, title, description, content, status, created_at, updated_at, published_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$slug, $title, $description, $content, $status, $now, $now, $publishedAt]);
            $postId = (int) $pdo->lastInsertId();
        } else {
            $existing = get_post_by_id($pdo, $id);
            if ($existing === null) {
                throw new RuntimeException('Post not found.');
            }
            $publishedAt = $existing['published_at'];
            if ($status === 'published' && empty($publishedAt)) {
                $publishedAt = $now;
            }

            $stmt = $pdo->prepare(
                'UPDATE posts
                 SET slug = ?, title = ?, description = ?, content = ?, status = ?, updated_at = ?, published_at = ?
                 WHERE id = ?'
            );
            $stmt->execute([$slug, $title, $description, $content, $status, $now, $publishedAt, $id]);
            $postId = $id;
        }

        // Sync tags
        $pdo->prepare('DELETE FROM post_tags WHERE post_id = ?')->execute([$postId]);

        $findTag = $pdo->prepare('SELECT id FROM tags WHERE slug = ? LIMIT 1');
        $insertTag = $pdo->prepare('INSERT INTO tags (name, slug) VALUES (?, ?)');
        $linkTag = $pdo->prepare('INSERT INTO post_tags (post_id, tag_id) VALUES (?, ?)');

        foreach ($tags as $tag) {
            $findTag->execute([$tag['slug']]);
            $tagId = $findTag->fetchColumn();
            if ($tagId === false) {
                $insertTag->execute([$tag['name'], $tag['slug']]);
                $tagId = (int) $pdo->lastInsertId();
            } else {
                $tagId = (int) $tagId;
            }
            $linkTag->execute([$postId, $tagId]);
        }

        // Prune orphaned tags so tag lists stay clean
        $pdo->exec('DELETE FROM tags WHERE id NOT IN (SELECT DISTINCT tag_id FROM post_tags)');

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    $saved = get_post_by_id($pdo, $postId);
    if ($saved === null) {
        throw new RuntimeException('Unable to load saved post.');
    }
    return $saved;
}

function delete_post(PDO $pdo, int $id): bool
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('DELETE FROM posts WHERE id = ?');
        $stmt->execute([$id]);
        $deleted = $stmt->rowCount() > 0;

        if ($deleted) {
            $pdo->exec('DELETE FROM tags WHERE id NOT IN (SELECT DISTINCT tag_id FROM post_tags)');
        }

        $pdo->commit();
        return $deleted;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
