<?php
session_start();
if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$errors = [];
$title = '';
$description = '';
$priority = 'Low';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? 'Low';

    if (empty($title)) {
        $errors[] = "Назва завдання обов'язкова!";
    }

    if (empty($description)) {
        $errors[] = "Опис завдання обов'язковий!";
    }


    if (!in_array($priority, ['Low', 'Medium', 'High'])) {
        $priority = 'Low';
    }

    if (!isset($_FILES['avatar']) ||
        $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {

        $errors[] = "Не вдалося завантажити файл!";

    } else {

        $file = $_FILES['avatar'];

        $allowedExtensions = ['jpg', 'jpeg', 'png'];

        $ext = strtolower(pathinfo(
            $file['name'],
            PATHINFO_EXTENSION
        ));

        if (!in_array($ext, $allowedExtensions)) {
            $errors[] = "Дозволено тільки JPG та PNG!";
        }

        if ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = "Файл завеликий! Максимум 2 МБ.";
        }

        $mime = mime_content_type($file['tmp_name']);

        if (!in_array($mime, ['image/jpeg', 'image/png'])) {
            $errors[] = "Файл не є допустимим зображенням!";
        }
    }

    if (empty($errors)) {

      
        $fileName = uniqid() . '.' . $ext;

       
        if (move_uploaded_file(
            $file['tmp_name'],
            'uploads/' . $fileName
        )) {
            echo "Дані успішно перевірені!";
            echo "<br>Файл успішно завантажено!";
        } else {
            $errors[] = "Помилка збереження файлу!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Створити завдання</title>
</head>
<body>

    <?php if (!empty($errors)): ?>
        <div style="color: red;">
            <?php foreach ($errors as $error): ?>
                <p><?= htmlspecialchars($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="create.php" method="POST"
          enctype="multipart/form-data">

        <label for="title">Назва завдання:</label>
        <input type="text" name="title" id="title"
               value="<?= htmlspecialchars($title) ?>">

        <br><br>

        <label for="description">Опис завдання:</label>
        <textarea name="description" id="description"><?= htmlspecialchars($description) ?></textarea>

        <br><br>

        <label for="priority">Пріоритет:</label>
        <select name="priority" id="priority">
            <option value="Low" <?= $priority === 'Low' ? 'selected' : '' ?>>Low</option>
            <option value="Medium" <?= $priority === 'Medium' ? 'selected' : '' ?>>Medium</option>
            <option value="High" <?= $priority === 'High' ? 'selected' : '' ?>>High</option>
        </select>

        <br><br>

        <label for="avatar">Зображення:</label>
        <input type="file" name="avatar" id="avatar"
               accept="image/png, image/jpeg" required>

        <br><br>

        <button type="submit">Зберегти</button>

    </form>

    <br>
    <a href="index.php">Повернутись до списку</a>

</body>
</html>
