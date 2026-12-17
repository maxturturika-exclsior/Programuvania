<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/Task.php';
require_once __DIR__ . '/TaskRepository.php';

if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$repo = new TaskRepository(__DIR__ . '/tasks.json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title    = trim($_POST['title'] ?? '');
        $deadline = trim($_POST['deadline'] ?? '') ?: null;
        if (!empty($title)) {
            $repo->add($title, $deadline);
        }
    }

    if ($action === 'complete') {
        $repo->complete((int) ($_POST['id'] ?? 0));
    }

    if ($action === 'delete') {
        $repo->delete((int) ($_POST['id'] ?? 0));
    }

    header('Location: index.php');
    exit;
}

$tasks = $repo->findAll();

function getCurrentGreeting(): string
{
    $currentTime = date('H:i');
    if ($currentTime >= '06:00' && $currentTime <= '11:59') {
        return 'Доброго ранку';
    } elseif ($currentTime >= '12:00' && $currentTime <= '17:59') {
        return 'Добрий день';
    } else {
        return 'Добрий вечір';
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Список завдань</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 720px;
            margin: 24px auto;
            padding: 0 16px;
        }
        .stats {
            margin: 12px 0 18px;
            padding: 10px 14px;
            background: #f4f6f8;
            border-radius: 6px;
            font-weight: bold;
        }
        .add-form {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .add-form input[type="text"] {
            flex: 1;
            min-width: 220px;
            padding: 8px;
        }
        .add-form input[type="date"],
        .add-form button {
            padding: 8px 12px;
        }
        .task-list {
            list-style: none;
            padding: 0;
        }
        .task-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin-bottom: 8px;
        }
        .task-done .task-title {
            color: green;
            text-decoration: line-through;
        }
        .task-overdue .task-title {
            color: #c62828;
            font-weight: bold;
        }
        .task-pending .task-title {
            color: #333;
        }
        .task-meta {
            font-size: 0.9em;
            color: #555;
        }
        .task-actions {
            display: flex;
            gap: 6px;
        }
        .inline-form {
            display: inline;
        }
        .btn-complete {
            background: #2e7d32;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-delete {
            background: #c62828;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <header>
        <div style="margin-bottom: 10px;">
            Привіт, <?= htmlspecialchars($_SESSION['user_name'] ?? 'Адміністратор') ?>!
            <a href="logout.php">[Вийти]</a>
        </div>

        <h1><?= getCurrentGreeting() ?></h1>

        <div class="stats">
            Всього: <?= count($tasks) ?> |
            Виконано: <?= $repo->countCompleted() ?> |
            Прострочено: <?= $repo->countOverdue() ?>
        </div>
    </header>

    <main>
        <form action="index.php" method="POST" class="add-form">
            <input type="hidden" name="action" value="add">
            <input type="text" name="title" placeholder="Назва нового завдання" required>
            <input type="date" name="deadline">
            <button type="submit">Додати</button>
        </form>

        <?php if (empty($tasks)): ?>
            <p>Список завдань порожній.</p>
        <?php else: ?>
            <ul class="task-list">
                <?php foreach ($tasks as $task): ?>
                    <?php
                        $itemClass = $task->isCompleted()
                            ? 'task-done'
                            : ($task->isOverdue() ? 'task-overdue' : 'task-pending');
                    ?>
                    <li class="task-item <?= $itemClass ?>">
                        <div>
                            <div class="task-title"><?= htmlspecialchars($task->getTitle()) ?></div>
                            <div class="task-meta">
                                Статус: <?= htmlspecialchars($task->getStatusLabel()) ?>
                                <?php if ($task->getDeadline() !== null): ?>
                                    | Дедлайн: <?= htmlspecialchars($task->getDeadline()) ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="task-actions">
                            <?php if (!$task->isCompleted()): ?>
                                <form action="index.php" method="POST" class="inline-form">
                                    <input type="hidden" name="action" value="complete">
                                    <input type="hidden" name="id" value="<?= $task->getId() ?>">
                                    <button type="submit" class="btn-complete" title="Виконати">✓</button>
                                </form>
                            <?php endif; ?>

                            <form action="index.php" method="POST" class="inline-form">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $task->getId() ?>">
                                <button type="submit" class="btn-delete" title="Видалити">✕</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>
</body>
</html>
