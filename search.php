<?php
set_time_limit(0);
ini_set('memory_limit', '512M');

$db_host = 'localhost';
$db_name = 'blog_db';
$db_user = 'root';
$db_pass = '';

function fetchDataInParts($baseUrl, $limit = 50, $timeout = 30)
{
    $allData = [];
    $start = 0;

    do {
        $url = $baseUrl . "?_start=$start&_limit=$limit";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);

        $response = curl_exec($ch);
        if (curl_errno($ch)) {
            curl_close($ch);
            throw new Exception('CURL error: ' . curl_error($ch));
        }
        curl_close($ch);

        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('JSON decode error: ' . json_last_error_msg());
        }

        if (empty($data)) {
            break;
        }

        $allData = array_merge($allData, $data);
        $start += $limit;

        usleep(100000); // 100ms

    } while (true);

    return $allData;
}

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    try {
        echo "Начинаем загрузку записей...\n";
        $posts = fetchDataInParts('https://jsonplaceholder.typicode.com/posts', 50);
        echo "Записи загружены (" . count($posts) . " шт.)\n";
    } catch (Exception $e) {
        die("Ошибка при загрузке записей: " . $e->getMessage());
    }

    $post_count = 0;
    echo "Начинаем вставку записей в БД...\n";
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO posts (id, user_id, title, body) VALUES (?, ?, ?, ?)");

    foreach ($posts as $post) {
        $stmt->execute([$post['id'], $post['userId'], $post['title'], $post['body']]);
        $post_count++;

        if ($post_count % 10 === 0) {
            echo "Обработано записей: $post_count\r";
        }
    }
    $pdo->commit();
    echo "\nЗаписи добавлены в БД ($post_count шт.)\n";

    try {
        echo "Начинаем загрузку комментариев...\n";
        $comments = fetchDataInParts('https://jsonplaceholder.typicode.com/comments', 50);
        echo "Комментарии загружены (" . count($comments) . " шт.)\n";
    } catch (Exception $e) {
        die("Ошибка при загрузке комментариев: " . $e->getMessage());
    }

    $comment_count = 0;
    echo "Начинаем вставку комментариев в БД...\n";
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO comments (id, post_id, name, email, body) VALUES (?, ?, ?, ?, ?)");

    foreach ($comments as $comment) {
        $stmt->execute([$comment['id'], $comment['postId'], $comment['name'], $comment['email'], $comment['body']]);
        $comment_count++;

        if ($comment_count % 100 === 0) {
            echo "Обработано комментариев: $comment_count\r";
            $pdo->commit();
            $pdo->beginTransaction();
        }
    }
    $pdo->commit();
    echo "\nКомментарии добавлены в БД ($comment_count шт.)\n";

    echo "Успешно загружено $post_count записей и $comment_count комментариев\n";
} catch (PDOException $e) {
    if (isset($pdo)) {
        $pdo->rollBack();
    }
    die("Ошибка БД: " . $e->getMessage());
} catch (Exception $e) {
    die("Ошибка: " . $e->getMessage());
}
