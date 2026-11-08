<?php
$errors = [];
$title = '';
$description = '';
$priority = 'Low';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = htmlspecialchars(trim($_POST['title'] ?? ''));
    $description = htmlspecialchars(trim($_POST['description'] ?? ''));
    $priority = $_POST['priority'] ?? 'Low';

    if (empty($title)) {
        $errors[] = "Назва завдання обов'язкова!";
    }

    if (empty($description)) {
        $errors[] = "Опис завдання обов'язковий!";
    }

    if (empty($errors)) {
        echo "Дані успішно перевірені!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Створити завдання</title>
</head>
<body>

    <?php if (!empty($errors)): ?>
        <div style="color: red;">
            <?php foreach ($errors as $error): ?>
                <p><?= $error ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="create.php" method="POST">
        <label for="title">Назва завдання:</label>
        <input type="text" name="title" id="title" value="<?= $title ?>">

        <br><br>

        <label for="description">Опис завдання:</label>
        <textarea name="description" id="description"><?= $description ?></textarea>

        <br><br>

        <label for="priority">Пріоритет:</label>
        <select name="priority" id="priority">
            <option value="Low" <?= $priority === 'Low' ? 'selected' : '' ?>>Low</option>
            <option value="Medium" <?= $priority === 'Medium' ? 'selected' : '' ?>>Medium</option>
            <option value="High" <?= $priority === 'High' ? 'selected' : '' ?>>High</option>
        </select>

        <br><br>

        <button type="submit">Зберегти</button>
    </form>

    <br>
    <a href="index.php">Повернутись до списку</a>

</body>
</html>
