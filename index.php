<?php
require 'config.php';

$results = [];
$searchTerm = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search'])) {
    $searchTerm = trim($_POST['search']);

    if (strlen($searchTerm) >= 3) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
                DB_USER,
                DB_PASSWORD
            );
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $stmt = $pdo->prepare("
                SELECT p.title, c.body 
                FROM comments c
                JOIN posts p ON c.post_id = p.id
                WHERE c.body LIKE :search
            ");
            $stmt->execute([':search' => "%$searchTerm%"]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Ошибка базы данных: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Поиск по комментариям</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }

        .search-form {
            margin-bottom: 20px;
        }

        .search-input {
            padding: 8px;
            width: 300px;
        }

        .search-button {
            padding: 8px 15px;
            background-color: #4CAF50;
            color: white;
            border: none;
            cursor: pointer;
        }

        .search-button:hover {
            background-color: #45a049;
        }

        .results {
            margin-top: 20px;
        }

        .result-item {
            margin-bottom: 20px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        .post-title {
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
        }

        .comment-body {
            color: #666;
        }

        .highlight {
            background-color: yellow;
            font-weight: bold;
        }

        .error {
            color: red;
        }
    </style>
</head>

<body>
    <h1>Поиск по комментариям</h1>

    <form class="search-form" method="POST">
        <input
            type="text"
            name="search"
            class="search-input"
            placeholder="Введите минимум 3 символа..."
            value="<?= htmlspecialchars($searchTerm) ?>"
            required
            minlength="3">
        <button type="submit" class="search-button">Найти</button>
    </form>

    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
        <?php if (strlen($searchTerm) < 3): ?>
            <p class="error">Пожалуйста, введите минимум 3 символа для поиска.</p>
        <?php elseif (empty($results)): ?>
            <p>Ничего не найдено.</p>
        <?php else: ?>
            <div class="results">
                <h2>Результаты поиска (<?= count($results) ?>):</h2>

                <?php foreach ($results as $result): ?>
                    <div class="result-item">
                        <div class="post-title"><?= htmlspecialchars($result['title']) ?></div>
                        <div class="comment-body">
                            <?= preg_replace(
                                "/(" . preg_quote($searchTerm, '/') . ")/i",
                                '<span class="highlight">$1</span>',
                                htmlspecialchars($result['body'])
                            )
                            ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</body>

</html>