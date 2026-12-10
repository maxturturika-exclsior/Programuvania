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
            __DIR__ . '/uploads/' . $fileName
)) {
            echo "Дані успішно перевірені!";
            echo "<br>Файл успішно завантажено!";
        } else {
            $errors[] = "Помилка збереження файлу!";
        }
    }
}
?>


Контрольні запитання:

1. Це атрибут форми, який дозволяє передавати файли разом з іншими даними. Без нього браузер не зможе правильно передати файл на сервер.

2. Масив $_FILES містить п'ять основних ключів:
- name — назва файлу.
- type — тип файлу.
- tmp_name — тимчасове розташування файлу на сервері.
- error — код помилки завантаження.
- size — розмір файлу в байтах.
tmp_name використовується для доступу до тимчасового файлу перед його збереженням у потрібну директорію.


3. Файли спочатку зберігаються в tmp_name для безпеки та перевірки. Після цього їх потрібно вручну перемістити в папку проєкту за допомогою move_uploaded_file(). Це стандартний механізм роботи PHP.


4. Функція move_uploaded_file() переміщує завантажений користувачем файл із тимчасової папки до потрібної директорії. Вона також перевіряє, чи файл дійсно був завантажений через HTTP POST. Звичайна функція copy() такої перевірки не виконує.


5. Зловмисники можуть завантажити шкідливі файли, виконувані скрипти або файли великого розміру, які можуть займати пам'ять сервера. Це може призвести до витоку даних, порушення роботи сайту або його пошкодження.
