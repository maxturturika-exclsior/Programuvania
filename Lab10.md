 Клас `Task` (`Task.php`)

<?php
declare(strict_types=1);

class Task
{
    public function __construct(
        public readonly int $id,
        private string      $title,
        private bool        $isCompleted = false,
        private ?string     $deadline    = null,
    ) {
        if (empty(trim($title))) {
            throw new InvalidArgumentException('Назва завдання не може бути порожньою.');
        }
    }

    public function getId(): int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function isCompleted(): bool { return $this->isCompleted; }
    public function getDeadline(): ?string { return $this->deadline; }

    public function isOverdue(): bool
    {
        if ($this->isCompleted || $this->deadline === null) {
            return false;
        }
        return strtotime($this->deadline) < time();
    }

    public function complete(): void { $this->isCompleted = true; }

    public function getStatusLabel(): string
    {
        if ($this->isCompleted) return 'Виконано';
        if ($this->isOverdue()) return 'Прострочено';
        return 'В процесі';
    }

    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'isCompleted' => $this->isCompleted,
            'deadline'    => $this->deadline,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id:          (int) $data['id'],
            title:       (string) $data['title'],
            isCompleted: (bool) ($data['isCompleted'] ?? false),
            deadline:    $data['deadline'] ?? null,
        );
    }
}


 Пояснення методів класу `Task`
- `__construct()` — ініціалізує властивості об'єкта завдання (`$id`, `$title`, `$isCompleted`, `$deadline`). Перевіряє, щоб назва завдання не була порожньою, інакше викидає виняток `InvalidArgumentException`.
- `getId()` — повертає унікальний числовий ідентифікатор завдання.
- `getTitle()` — повертає текст назви завдання із приватної властивості `$title`.
- `isCompleted()` — повертає булеве значення (`true`/`false`), яке показує, чи позначено завдання як виконане.
- `getDeadline()` — повертає дату дедлайну у вигляді рядка або `null`, якщо дедлайн не задано.
- `isOverdue()` — перевіряє, чи прострочене завдання: якщо воно ще не виконане і має дедлайн, порівнює час дедлайну з поточним часом.
- `complete()` — змінює стан завдання на виконане, встановлюючи `$isCompleted = true`.
- `getStatusLabel()` — повертає зрозумілу текстову мітку поточного стану завдання: `'Виконано'`, `'Прострочено'` або `'В процесі'`.
- `toArray()` — перетворює об'єкт `Task` на звичайний асоціативний масив, щоб його можна було зберегти у JSON-файл.
- `fromArray()` — статичний метод, який відновлює та повертає новий об'єкт `Task` з асоціативного масиву, прочитаного із JSON.



Клас `TaskRepository` (`TaskRepository.php`)

php
<?php
declare(strict_types=1);

require_once __DIR__ . '/Task.php';

class TaskRepository
{
    /** @var Task[] */
    private array $tasks = [];

    public function __construct(private string $storageFile)
    {
        $this->load();
    }

    public function findAll(): array { return $this->tasks; }

    public function findById(int $id): ?Task
    {
        foreach ($this->tasks as $task) {
            if ($task->getId() === $id) return $task;
        }
        return null;
    }

    public function add(string $title, ?string $deadline = null): Task
    {
        $task = new Task($this->generateNextId(), $title, false, $deadline);
        $this->tasks[] = $task;
        $this->save();
        return $task;
    }

    public function complete(int $id): bool
    {
        $task = $this->findById($id);
        if (!$task) return false;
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
        return false;
    }

    public function countCompleted(): int
    {
        return count(array_filter($this->tasks, fn(Task $t) => $t->isCompleted()));
    }

    public function countOverdue(): int
    {
        return count(array_filter($this->tasks, fn(Task $t) => $t->isOverdue()));
    }

    private function generateNextId(): int
    {
        if (empty($this->tasks)) return 1;
        return max(array_map(fn(Task $t) => $t->getId(), $this->tasks)) + 1;
    }

    private function load(): void
    {
        if (!file_exists($this->storageFile)) {
            $this->tasks = [];
            return;
        }
        $data = json_decode((string) file_get_contents($this->storageFile), true) ?? [];
        $this->tasks = array_map(fn(array $item) => Task::fromArray($item), $data);
    }

    private function save(): void
    {
        $data = array_map(fn(Task $t) => $t->toArray(), $this->tasks);
        file_put_contents(
            $this->storageFile,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }
}
```

### Пояснення методів класу `TaskRepository`
- `__construct()` — приймає шлях до JSON-файлу сховища та одразу викликає `load()`, щоб завантажити збережені завдання в пам'ять.
- `findAll()` — повертає масив усіх наявних об'єктів `Task` у репозиторії.
- `findById()` — шукає завдання за його `id` і повертає знайдений об'єкт `Task` або `null`, якщо такого запису немає.
- `add()` — створює нове завдання з автоматично згенерованим `id`, додає його до списку, зберігає оновлений список у файл і повертає створений об'єкт.
- `complete()` — знаходить завдання за `id`, позначає його як виконане через `$task->complete()` і зберігає зміни у файл; повертає `false`, якщо завдання не знайдено.
- `delete()` — видаляє завдання за `id` із масиву, переіндексовує масив через `array_values()` і зберігає результат у файл.
- `countCompleted()` — підраховує та повертає кількість виконаних завдань у колекції.
- `countOverdue()` — підраховує та повертає кількість прострочених завдань у колекції.
- `generateNextId()` — обчислює наступний унікальний ідентифікатор: повертає `1` для порожнього списку або найбільший існуючий `id + 1`.
- `load()` — читає JSON-файл сховища (якщо він існує), декодує дані та перетворює кожен запис на об'єкт `Task` через `Task::fromArray()`.
- `save()` — конвертує всі об'єкти `Task` у масиви через `toArray()`, кодує їх у відформатований JSON і записує у файл сховища.


Контрольні питання: 

1. Клас — це шаблон (креслення), який об’єднує в собі дані (властивості) та методи для роботи з ними, тоді як масив — це просто набір значень без жорстких правил. 
Представляти завдання об’єктом Task зручніше, бо він гарантує сувору типізацію, наявність усіх потрібних полів, підказки в IDE та тримає логіку роботи із завданням в одному місці, захищаючи код від одруківок у ключах масиву.

2. private-властивість — це поле, доступне лише всередині самого класу (принцип інкапсуляції). 
Властивість $title зроблено приватною, щоб зовнішній код не міг безконтрольно зіпсувати її значення (наприклад, записати порожній рядок), а змінював його лише через методи з перевіркою. 
Прочитати її значення ззовні можна через публічний метод-геттер, наприклад getTitle().

3. Рядок public readonly int $id у конструкторі використовує синтаксис Constructor Property Promotion: 
він одночасно оголошує публічну властивість типу int і присвоює їй передане значення. 
Модифікатор readonly дозволяє записати значення лише один раз під час створення об’єкта — це ідеально для $id, який ніколи не має змінюватися, тоді як $isCompleted не може бути readonly, бо статус завдання змінюється в процесі роботи.

4. Статичний метод Task::fromArray($data) виконує роль фабрики: він приймає асоціативний масив (наприклад, прочитаний із JSON) і повертає створений на його основі об’єкт Task. 
Він оголошений як static, щоб його можна було викликати напряму через назву класу ще до створення самого об’єкта, адже звичайний метод вимагав би вже готового екземпляра Task.

5. При виклику $repo->add('Нове завдання') репозиторій генерує новий унікальний ID, створює екземпляр Task і додає його до свого масиву завдань.
Після цього внутрішній метод збереження перетворює об’єкти Task у звичайні масиви (наприклад, через toArray()), конвертує їх у текстовий JSON-формат за допомогою json_encode() і перезаписує файл tasks.json функцією file_put_contents().
