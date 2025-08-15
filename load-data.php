<?php
require 'config.php';

set_time_limit(0);
ini_set('memory_limit', '512M');

function loadData($type)
{
    $apiUrls = [
        'posts' => 'https://jsonplaceholder.typicode.com/posts',
        'comments' => 'https://jsonplaceholder.typicode.com/comments'
    ];

    $localFiles = [
        'posts' => 'posts.json',
        'comments' => 'comments.json'
    ];

    try {
        echo "Пробуем загрузить $type из API...\n";
        $data = file_get_contents($apiUrls[$type]);
        if ($data === false) {
            throw new Exception("Не удалось загрузить данные из API");
        }

        $decoded = json_decode($data, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Ошибка декодирования JSON из API");
        }

        echo "Данные $type успешно загружены из API\n";
        return $decoded;
    } catch (Exception $e) {
        echo "Не удалось загрузить из API: " . $e->getMessage() . "\n";
    }

    try {
        echo "Пробуем загрузить $type из локального файла...\n";
        if (!file_exists($localFiles[$type])) {
            throw new Exception("Локальный файл не найден");
        }

        $data = file_get_contents($localFiles[$type]);
        $decoded = json_decode($data, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Ошибка декодирования JSON из файла");
        }

        echo "Данные $type успешно загружены из локального файла\n";
        return $decoded;
    } catch (Exception $e) {
        die("Не удалось загрузить данные: " . $e->getMessage() . "\n");
    }
}

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
        DB_USER,
        DB_PASSWORD
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $posts = loadData('posts');
    $post_count = 0;

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO posts (id, user_id, title, body) VALUES (?, ?, ?, ?)");

    foreach ($posts as $post) {
        $stmt->execute([$post['id'], $post['userId'], $post['title'], $post['body']]);
        $post_count++;

        if ($post_count % 50 === 0) {
            $pdo->commit();
            $pdo->beginTransaction();
            echo "Добавлено записей: $post_count\n";
        }
    }
    $pdo->commit();
    echo "Всего добавлено записей: $post_count\n";

    $comments = loadData('comments');
    $comment_count = 0;

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO comments (id, post_id, name, email, body) VALUES (?, ?, ?, ?, ?)");

    foreach ($comments as $comment) {
        $stmt->execute([$comment['id'], $comment['postId'], $comment['name'], $comment['email'], $comment['body']]);
        $comment_count++;

        if ($comment_count % 100 === 0) {
            $pdo->commit();
            $pdo->beginTransaction();
            echo "Добавлено комментариев: $comment_count\n";
        }
    }
    $pdo->commit();
    echo "Всего добавлено комментариев: $comment_count\n";

    echo "Успешно завершено. Всего: $post_count записей и $comment_count комментариев\n";
} catch (PDOException $e) {
    if (isset($pdo)) $pdo->rollBack();
    die("Ошибка БД: " . $e->getMessage());
} catch (Exception $e) {
    die("Ошибка: " . $e->getMessage());
}
