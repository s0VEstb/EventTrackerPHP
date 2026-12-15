# Техническое задание: Event Management System (PHP + MySQL)

> **Инструкция для AI-агента:**
> Пользователь укажет свой номер роли (**Участник 1**, **Участник 2** или **Участник 3**).
> 1. Реализуй **только** файлы и задачи, закреплённые за твоим номером.
> 2. **Не изменяй** названия таблиц, колонок, маршрутов, HTML-атрибутов `name`, сигнатур PHP-функций и переменных в `views/` — это общий контракт команды.
> 3. Соблюдай требования безопасности: только PDO + `prepared statements`, экранирование вывода через `e()` (`htmlspecialchars`), хеширование паролей (`password_hash`/`password_verify`), серверная валидация и проверка прав доступа.

---

## 1. Стек и общие требования

* **Стек:** PHP 8.x, MySQL / MariaDB (PDO), HTML5 (семантические теги `header`, `nav`, `main`, `section`, `footer`), CSS3 (внешний файл, адаптив под ПК и мобильные).
* **Среда запуска:** XAMPP / Laragon / встроенный PHP-сервер (`php -S localhost:8000`).
* **Роутинг:** Единая точка входа `index.php` через GET-параметр `?page=...` (работает без настройки `.htaccess`).
* **Обязательный минимум по ТЗ:** минимум 5 функциональных страниц, 2+ формы с серверной валидацией, 3 связанные таблицы БД, CRUD, поиск и фильтрация, авторизация по ролям (`user` / `admin`), защита от XSS и SQLi, Git, `README.md`, 9 тест-кейсов.

---

## 2. Архитектура и распределение файлов (Zero-Conflict Map)

Чтобы избежать конфликтов при мерже в Git, каждый участник работает строго в своей зоне ответственности:

```text
event_management/
├── index.php                       # [Участник 3] Единая точка входа + Router
├── README.md                       # [Участник 3] Инструкция запуска и описание архитектуры
├── config/
│   └── database.php                # [Участник 3] Подключение к MySQL через PDO
├── database/
│   └── schema.sql                  # [Участник 2] DDL таблиц + тестовые данные (seed)
├── src/                            # [Участник 3] Backend Core / Factory-функции
│   ├── helpers.php                 # e(), redirect(), flash-сообщения, загрузка картинок
│   ├── auth.php                    # Сессии, логин, регистрация, проверки ролей
│   ├── events_service.php          # CRUD и поиск по таблице events
│   └── registrations_service.php   # Запись на события и просмотр записей
├── views/
│   ├── layouts/
│   │   ├── header.php              # [Участник 1] Шапка, навигация, вывод flash-сообщений
│   │   └── footer.php              # [Участник 1] Подвал
│   ├── pages/                      # [Участник 1] Вёрстка публичных и пользовательских страниц
│   │   ├── home.php                # Главная + ближайшие события
│   │   ├── events.php              # Каталог + форма поиска и фильтрации
│   │   ├── event_details.php       # Детали события + кнопка записи
│   │   ├── login.php               # Форма входа
│   │   ├── register.php            # Форма регистрации
│   │   └── my_events.php           # Личный кабинет (мои записи + отмена)
│   └── admin/                      # [Участник 2] Вёрстка и UI админ-панели
│       ├── dashboard.php           # Таблица всех событий + счётчик участников + Delete
│       ├── event_form.php          # Универсальная форма создания / редактирования события
│       └── registrations.php       # Список записавшихся на конкретное событие
├── css/
│   └── style.css                   # [Участник 1] Общие стили (ПК + мобильные) + стили админки
├── uploads/
│   └── events/                     # Папка для загружаемых постеров (добавить .gitkeep)
└── docs/
    └── test_cases.md               # [Участник 2] 9 тест-кейсов и результаты проверки
```

---

## 3. Контракт Базы Данных (`database/schema.sql`)

Имя БД: `event_management`. Кодировка: `utf8mb4`.

```sql
CREATE DATABASE IF NOT EXISTS event_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE event_management;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    category VARCHAR(80) NOT NULL,
    event_date DATETIME NOT NULL,
    location VARCHAR(255) NOT NULL,
    organizer_name VARCHAR(150) NOT NULL,
    capacity INT NOT NULL DEFAULT 50,
    description TEXT NOT NULL,
    image_path VARCHAR(255) DEFAULT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_events_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    event_id INT NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_event (user_id, event_id),
    CONSTRAINT fk_reg_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reg_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);
```

---

## 4. Карта маршрутов (Router Contract)

Все ссылки в HTML строятся строго по этой схеме:

| URL | Метод | Доступ | View / Действие |
| :--- | :--- | :--- | :--- |
| `index.php?page=home` | GET | Все | `views/pages/home.php` |
| `index.php?page=events` | GET | Все | `views/pages/events.php` (параметры `q`, `category`, `sort`) |
| `index.php?page=event_details&id={id}` | GET | Все | `views/pages/event_details.php` |
| `index.php?page=login` | GET / POST | Гости | `views/pages/login.php` / обработка входа |
| `index.php?page=register` | GET / POST | Гости | `views/pages/register.php` / обработка регистрации |
| `index.php?page=logout` | POST | Авториз. | Завершение сессии и редирект на `home` |
| `index.php?page=my_events` | GET | Авториз. | `views/pages/my_events.php` |
| `index.php?page=register_event` | POST | Авториз. | Запись на событие (`event_id`) |
| `index.php?page=cancel_registration` | POST | Авториз. | Отмена записи (`event_id`) |
| `index.php?page=admin` | GET | Admin | `views/admin/dashboard.php` |
| `index.php?page=admin_event_create` | GET / POST | Admin | `views/admin/event_form.php` / создание события |
| `index.php?page=admin_event_edit&id={id}` | GET / POST | Admin | `views/admin/event_form.php` / обновление события |
| `index.php?page=admin_event_delete` | POST | Admin | Удаление события (`event_id`) |
| `index.php?page=admin_registrations&id={id}` | GET | Admin | `views/admin/registrations.php` |

---

## 5. Контракт Backend-функций (Factory / Services)

**Участник 3** реализует эти функции с точными сигнатурами. **Участник 2** и роутер вызывают их напрямую.

### `src/helpers.php`
* `e(?string $value): string` — безопасный вывод (`htmlspecialchars`).
* `redirect(string $page, array $params = []): never` — редирект на `index.php?page=...`.
* `set_flash(string $type, string $message): void` — сохраняет уведомление (`'success'` | `'error'`) в `$_SESSION['flash']`.
* `get_flash(): ?array` — возвращает `['type' => ..., 'message' => ...]` и очищает его.
* `upload_event_image(array $file): array` — валидирует MIME/размер (до 2 МБ, jpg/png/webp), сохраняет в `uploads/events/`, возвращает `['path' => ?string, 'error' => ?string]`.
* `render_view(string $viewPath, array $data = []): void` — извлекает `$data`, подключает `header.php`, указанный view и `footer.php`.

### `src/auth.php`
* `current_user(): ?array` — возвращает массив `['id', 'full_name', 'email', 'role']` или `null`.
* `is_logged_in(): bool`
* `is_admin(): bool`
* `require_auth(): void` — если не авторизован, ставит flash-ошибку и редиректит на `login`.
* `require_admin(): void` — если не админ, ставит flash-ошибку и редиректит на `home`.
* `register_user(PDO $pdo, string $fullName, string $email, string $password): array` — возвращает `['ok' => bool, 'errors' => array]`.
* `login_user(PDO $pdo, string $email, string $password): array` — возвращает `['ok' => bool, 'error' => ?string]`.
* `logout_user(): void`

### `src/events_service.php`
* `get_events(PDO $pdo, array $filters = []): array` — принимает `['q' => '', 'category' => '', 'sort' => 'date_asc'|'date_desc'|'title_asc', 'limit' => ?int]`. Возвращает массив событий с полем `registered_count`.
* `get_event_by_id(PDO $pdo, int $id): ?array` — возвращает событие с `registered_count` или `null`.
* `get_event_categories(PDO $pdo): array` — список уникальных категорий для фильтра.
* `validate_event_data(array $input): array` — возвращает массив ошибок `['field' => 'message']` (пустой, если всё валидно).
* `create_event(PDO $pdo, array $data, int $adminId): int` — создаёт запись, возвращает `id`.
* `update_event(PDO $pdo, int $id, array $data): bool` — обновляет запись (сохраняет старый `image_path`, если новый не передан).
* `delete_event(PDO $pdo, int $id): bool` — удаляет событие по `id`.

### `src/registrations_service.php`
* `register_for_event(PDO $pdo, int $userId, int $eventId): array` — проверяет существование события, дубликат и лимит `capacity`. Возвращает `['ok' => bool, 'message' => string]`.
* `cancel_registration(PDO $pdo, int $userId, int $eventId): bool`
* `is_user_registered(PDO $pdo, int $userId, int $eventId): bool`
* `get_user_registrations(PDO $pdo, int $userId): array` — список событий, на которые записан пользователь.
* `get_event_registrations(PDO $pdo, int $eventId): array` — список пользователей (`full_name`, `email`, `registered_at`), записавшихся на событие.

---

## 6. Контракт переменных и форм для Views (Frontend ↔ Backend)

Все шаблоны получают данные из контроллера. Названия полей `name="..."` в формах фиксированы:

* **Общие переменные (доступны везде):** `$pageTitle` (string), `$currentUser` (?array), `$flash` (?array).
* **`views/pages/home.php`:** `$upcomingEvents` (array событий).
* **`views/pages/events.php`:** `$events` (array), `$categories` (array), `$filters` (`['q', 'category', 'sort']`).
  * Форма поиска (`method="GET"`, `action="index.php"`): `<input type="hidden" name="page" value="events">`, `name="q"`, `name="category"`, `name="sort"`.
* **`views/pages/event_details.php`:** `$event` (array), `$isRegistered` (bool).
  * Форма записи (`POST` на `index.php?page=register_event`): скрытое поле `name="event_id"`.
* **`views/pages/login.php`:** `$errors` (array), `$old` (`['email']`).
  * Поля формы (`POST` на `index.php?page=login`): `name="email"`, `name="password"`.
* **`views/pages/register.php`:** `$errors` (array), `$old` (`['full_name', 'email']`).
  * Поля формы (`POST` на `index.php?page=register`): `name="full_name"`, `name="email"`, `name="password"`, `name="password_confirm"`.
* **`views/pages/my_events.php`:** `$myEvents` (array).
  * Форма отмены (`POST` на `index.php?page=cancel_registration`): `name="event_id"`.
* **`views/admin/dashboard.php`:** `$events` (array).
  * Форма удаления (`POST` на `index.php?page=admin_event_delete`, с `onsubmit="return confirm('Удалить событие?')"`): `name="event_id"`.
* **`views/admin/event_form.php`:** `$mode` (`'create'` | `'edit'`), `$event` (array текущих/старых значений), `$errors` (array).
  * Форма (`POST`, `enctype="multipart/form-data"`): `name="title"`, `name="category"`, `name="event_date"` (`datetime-local`), `name="location"`, `name="organizer_name"`, `name="capacity"` (`number`), `name="description"`, `name="image"` (`file`).
* **`views/admin/registrations.php`:** `$event` (array), `$registrations` (array).

---

## 7. Задачи по номерам участников

### Участник 1 — Frontend (HTML5, CSS3, Public Views)
**Твоя ветка:** `feat/frontend`  
**Твои файлы:** `css/style.css`, `views/layouts/header.php`, `views/layouts/footer.php`, `views/pages/*.php`.

1. Сверстать `header.php` и `footer.php` с семантическими тегами (`header`, `nav`, `main`, `section`, `footer`), адаптивной навигацией (разные ссылки для гостя, `user` и `admin`) и блоком вывода `$flash`.
2. Реализовать 6 шаблонов в `views/pages/` строго по контракту переменных и `name`-атрибутов из Раздела 6 (`home`, `events`, `event_details`, `login`, `register`, `my_events`).
3. Весь динамический текст выводить через `<?= e(...) ?>`.
4. Предусмотреть состояние «Мероприятия не найдены» на `events.php` и вывод массива `$errors` в формах `login.php` и `register.php`.
5. Написать чистый адаптивный `css/style.css` (карточки событий, формы, таблицы для админки, кнопки, алерты success/error, медиа-запросы для мобильных экранов).

### Участник 2 — База данных, Админ-панель и Тестирование
**Твоя ветка:** `feat/db-admin`  
**Твои файлы:** `database/schema.sql`, `views/admin/*.php`, `docs/test_cases.md`.

1. Создать `database/schema.sql` по схеме из Раздела 3 и добавить реалистичные seed-данные:
   * 1 администратор (`admin@events.local`) и 2 обычных пользователя с валидными bcrypt-хешами паролей (указать пароли в комментарии в SQL).
   * Минимум 6–8 мероприятий разных категорий и дат.
   * Несколько тестовых записей в `registrations`.
2. Сверстать и реализовать шаблоны админ-панели в `views/admin/`:
   * `dashboard.php`: таблица всех событий (название, дата, категория, кол-во записавшихся / лимит, кнопки «Участники», «Редактировать», форма «Удалить» через `POST` с подтверждением).
   * `event_form.php`: универсальная форма создания/редактирования с предзаполнением полей из `$event`, выводом `$errors` и отображением текущего постера при редактировании.
   * `registrations.php`: таблица пользователей, записавшихся на выбранное событие.
3. Весь динамический вывод экранировать через `<?= e(...) ?>`, использовать CSS-классы из `style.css`.
4. Подготовить `docs/test_cases.md` с 9 обязательными тестовыми сценариями из ТЗ (навигация, валидация форм, запись в БД, отображение, update/delete, поиск, запрет доступа неавторизованным, спецсимволы XSS, login/logout).

### Участник 3 — Архитектура, Backend Core, Auth и Интеграция (Lead)
**Твоя ветка:** `feat/backend-core`  
**Твои файлы:** `index.php`, `config/database.php`, `src/*.php`, `README.md`.

1. Настроить `config/database.php` (PDO, `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES => false`).
2. Реализовать все функции в `src/helpers.php`, `src/auth.php`, `src/events_service.php` и `src/registrations_service.php` строго по сигнатурам из Раздела 5 (только `prepared statements`, `password_hash`/`password_verify`, валидация данных и файлов).
3. Реализовать `index.php` как единый роутер по таблице из Раздела 4:
   * Обработка всех `GET` и `POST` маршрутов (публичных, пользовательских и админских).
   * Вызов `require_auth()` / `require_admin()` на защищённых маршрутах.
   * Корректная обработка неверных `id` и ошибок БД без падения приложения (404 / flash-сообщение).
   * Передача данных в `render_view(...)` строго по контракту из Раздела 6.
4. После слияния веток провести интеграцию, проверить все маршруты и написать `README.md` (установка в XAMPP/Laragon, импорт `schema.sql`, структура проекта, роли браузера/сервера/PHP/БД и разница между `GET` и `POST`).

---

## 8. Порядок работы в Git

1. **Инициализация:** Участник 3 создаёт репозиторий с веткой `main`, пустыми папками и этим ТЗ (`PROJECT_SPEC.md`).
2. **Параллельная работа:** Каждый создаёт свою ветку от `main`:
   * Участник 1 → `git checkout -b feat/frontend`
   * Участник 2 → `git checkout -b feat/db-admin`
   * Участник 3 → `git checkout -b feat/backend-core`
3. **Слияние:** Первым в `main` мержится `feat/backend-core`, затем `feat/db-admin`, затем `feat/frontend`. Поскольку файлы не пересекаются, слияние пройдёт без конфликтов.