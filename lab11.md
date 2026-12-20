
<?php
declare(strict_types=1);

require_once __DIR__ . '/Task.php';

interface TaskStorageInterface
{
    /**
     * Повертає список усіх наявних завдань.
     *
     * @return Task[]
     */
    public function findAll(): array;

    /**
     * Знаходить завдання за його ідентифікатором.
     */
    public function findById(int $id): ?Task;

    /**
     * Додає нове завдання до сховища.
     *
     * @throws ValidationException якщо назва або дедлайн не проходять валідацію
     */
    public function add(string $title, ?string $deadline = null): Task;

    /**
     * Позначає завдання як виконане.
     *
     * @throws TaskNotFoundException якщо завдання з таким id не існує
     */
    public function complete(int $id): bool;

    /**
     * Видаляє завдання зі сховища.
     *
     * @throws TaskNotFoundException якщо завдання з таким id не існує
     */
    public function delete(int $id): bool;

    /**
     * Повертає кількість виконаних завдань.
     */
    public function countCompleted(): int;

    /**
     * Повертає кількість прострочених завдань.
     */
    public function countOverdue(): int;
}
```

### `TimestampableTrait.php`


<?php
declare(strict_types=1);

trait TimestampableTrait
{
    private string $createdAt;
    private ?string $updatedAt = null;

    /**
     * Ініціалізує початкові значення дат створення та оновлення.
     */
    public function initTimestamps(?string $createdAt = null, ?string $updatedAt = null): void
    {
        $this->createdAt = $createdAt ?? date('Y-m-d H:i:s');
        $this->updatedAt = $updatedAt;
    }

    /**
     * Оновлює мітку часу останньої модифікації на поточний момент.
     */
    public function touch(): void
    {
        $this->updatedAt = date('Y-m-d H:i:s');
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }
}
```

<?php
declare(strict_types=1);

/**
 * Базовий клас для всіх доменних помилок у системі управління завданнями.
 */
class TaskManagerException extends RuntimeException {}

/**
 * Виняток, що виникає при зверненні до завдання за неіснуючим ID.
 */
class TaskNotFoundException extends TaskManagerException
{
    public function __construct(int $taskId)
    {
        parent::__construct("Завдання з ідентифікатором #{$taskId} не знайдено.", 404);
    }
}

/**
 * Виняток валідації вхідних даних (може містити перелік із кількох помилок).
 */
class ValidationException extends TaskManagerException
{
    /** @var string[] */
    private array $errors;

    public function __construct(array $errors)
    {
        $this->errors = $errors;
        parent::__construct('Помилка валідації даних форми: ' . implode(', ', $errors), 422);
    }

    /**
     * Повертає масив текстових повідомлень про помилки.
     *
     * @return string[]
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
```

### Оновлені фрагменти `Task.php`

```php
require_once __DIR__ . '/TimestampableTrait.php';

class Task
{
    use TimestampableTrait;

    public function __construct(
        public readonly int $id,
        private string $title,
        private bool $isCompleted = false,
        private ?string $deadline = null,
        ?string $createdAt = null,
        ?string $updatedAt = null,
    ) {
        $this->initTimestamps($createdAt, $updatedAt);
    }

    public function complete(): void
    {
        $this->isCompleted = true;
        $this->touch();
    }

    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'isCompleted' => $this->isCompleted,
            'deadline'    => $this->deadline,
            'createdAt'   => $this->getCreatedAt(),
            'updatedAt'   => $this->getUpdatedAt(),
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id:          (int) $data['id'],
            title:       (string) $data['title'],
            isCompleted: (bool) ($data['isCompleted'] ?? false),
            deadline:    $data['deadline'] ?? null,
            createdAt:   $data['createdAt'] ?? null,
            updatedAt:   $data['updatedAt'] ?? null,
        );
    }
}
```


class TaskRepository implements TaskStorageInterface
{
    public function add(string $title, ?string $deadline = null): Task
    {
        $errors = [];
        $cleanTitle = trim($title);

        if ($cleanTitle === '') {
            $errors[] = 'Назва завдання є обов\'язковою для заповнення.';
        } elseif (mb_strlen($cleanTitle) < 3) {
            $errors[] = 'Назва завдання повинна містити щонайменше 3 символи.';
        }

        if ($deadline !== null && $deadline !== '') {
            $timestamp = strtotime($deadline);
            if ($timestamp === false) {
                $errors[] = 'Вказано некоректну дату дедлайну.';
            }
        } else {
            $deadline = null;
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $task = new Task(
            id:          $this->generateNextId(),
            title:       $cleanTitle,
            isCompleted: false,
            deadline:    $deadline,
        );

        $this->tasks[] = $task;
        $this->save();

        return $task;
    }

    public function complete(int $id): bool
    {
        $task = $this->findById($id);
        if ($task === null) {
            throw new TaskNotFoundException($id);
        }

        $task->complete();
        $this->save();
        return true;
    }

    public function delete(int $id): bool
    {
        foreach ($this->tasks as $key => $task) {
            if ($task->getId() === $id) {
                unset($this->tasks[$key]);
                $this->tasks = array_values($this->tasks);
                $this->save();
                return true;
            }
        }

        throw new TaskNotFoundException($id);
    }
}
```


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add') {
            $title    = $_POST['title'] ?? '';
            $deadline = trim($_POST['deadline'] ?? '') ?: null;

            $repo->add($title, $deadline);
            $_SESSION['feedback'] = 'Завдання успішно додано!';
            header('Location: index.php');
            exit;
        }

        if ($action === 'complete') {
            $id = (int) ($_POST['id'] ?? 0);
            $repo->complete($id);
            $_SESSION['feedback'] = 'Статус завдання оновлено!';
            header('Location: index.php');
            exit;
        }

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $repo->delete($id);
            $_SESSION['feedback'] = 'Завдання видалено!';
            header('Location: index.php');
            exit;
        }
    } catch (ValidationException $e) {
        $formErrors = $e->getErrors();
    } catch (TaskNotFoundException $e) {
        $formErrors = [$e->getMessage()];
    } catch (TaskManagerException $e) {
        $formErrors = ['Помилка програми: ' . $e->getMessage()];
    } catch (Throwable $e) {
        $formErrors = ['Критичний збій обробки запиту. Зверніться до техпідтримки.'];
    } finally {
        // Виконується незалежно від наявності чи відсутності винятку
    }
}
```

---



Фрагмент файлу `tasks.json` після створення завдань та позначення завдання №2 як виконаного:

```json
[
    {
        "id": 2,
        "title": "Лабораторна 9",
        "isCompleted": true,
        "deadline": "2026-12-05",
        "createdAt": "2026-12-20 23:35:43",
        "updatedAt": "2026-12-20 23:37:14"
    },
    {
        "id": 4,
        "title": "виконати лабораторну 11",
        "isCompleted": false,
        "deadline": "2026-12-21",
        "createdAt": "2026-12-20 23:35:43",
        "updatedAt": null
    }
]
```

У кожному об'єкті збережено нові поля аудиту часу з `TimestampableTrait`: `createdAt` заповнюється при створенні завдання, а `updatedAt` спочатку має значення `null` і оновлюється методом `touch()` під час виконання завдання (`complete()`).


Контрольні запитання:

1. Інтерфейс (interface) описує лише чистий контракт: набір сигнатур публічних методів без реалізації та без збереження властивостей, причому один клас може реалізовувати одразу кілька інтерфейсів (implements). Абстрактний клас (abstract class) може містити як абстрактні, так і вже реалізовані методи, а також властивості з різними модифікаторами доступу, але PHP дозволяє наслідувати лише один клас (extends). Для TaskStorageInterface обрано саме інтерфейс, оскільки різні сховища (JSON-файл, MySQL, сесія) не мають спільної внутрішньої реалізації, їх об'єднує лише однаковий набір методів для роботи із завданнями.

2. Коли index.php працює через контракт TaskStorageInterface, а не прив'язується напряму до реалізації з JSON, основний код викликає лише стандартні методи (findAll, add, complete, delete) і не залежить від способу збереження даних. Для переходу на MySQL через PDO достатньо створити новий клас, який реалізує TaskStorageInterface, і замінити один рядок створення об'єкта $repo в index.php, а решта коду сторінки та класу Task залишиться без змін.

3. У PHP немає множинного наслідування класів, тому клас може мати лише одного батька. Якщо аудит дат (createdAt, updatedAt, touch) потрібен не тільки для Task, а й для інших незалежних сутностей (наприклад, користувачів чи коментарів), винести його в спільний базовий клас незручно. Трейт TimestampableTrait вирішує це горизонтально: дозволяє підключити готовий набір властивостей і методів через use TimestampableTrait у будь-які класи незалежно від їхньої ієрархії наслідування.

4. PHP перевіряє блоки catch зверху вниз і виконує перший, чий тип збігається з винятком або є його батьківським класом. Оскільки ValidationException наслідує TaskManagerException, а той реалізує Throwable, розміщення TaskManagerException або Throwable вище призвело б до того, що вони перехоплювали б усі дочірні винятки раніше, і блок ValidationException із getErrors() ніколи б не спрацював. Тому в catch завжди йдуть від більш конкретних класів винятків до загальних.

5. Блок finally виконується гарантовано після try і catch незалежно від того, чи виник виняток, чи був він перехоплений, чи виконався return. У ньому зазвичай звільняють системні ресурси, які не можна залишати відкритими у разі помилки: закривають файли (fclose), знімають блокування файлів (flock), закривають мережеві з'єднання або записують логи аудиту.
