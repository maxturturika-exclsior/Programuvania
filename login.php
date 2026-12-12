<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вхід у систему</title>
</head>
<body>
    <h1>Вхід</h1>

    <form action="login.php" method="POST">
        <label for="username">Логін:</label>
        <input type="text" name="username" id="username" required>

        <br><br>

        <label for="password">Пароль:</label>
        <input type="password" name="password" id="password" required>

        <br><br>

        <button type="submit">Увійти</button>
    </form>

    <br>
    <a href="index.php">Повернутись до списку</a>
</body>
</html>
