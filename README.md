# EventTracker — Event Management System (PHP + MySQL)

Учебное веб-приложение для публикации мероприятий, поиска по каталогу, регистрации участников и администрирования событий.

---

## 1. Стек технологий

- **Backend:** PHP 8.x (процедурный подход, строгая типизация, сессии, `PDO`)
- **База данных:** MySQL / MariaDB (`utf8mb4`, 3 связанные таблицы: `users`, `events`, `registrations`)
- **Frontend:** семантический HTML5 (`header`, `nav`, `main`, `section`, `footer`) + CSS3 (`css/style.css`, без сторонних фреймворков)

---

## 2. Структура проекта (Zero-Conflict Map)

```text
EventTrackerPHP/
├── index.php                       # [Участник 3] Единая точка входа и роутер (?page=...)
├── README.md                       # [Участник 3] Документация и инструкция запуска
├── config/
│   └── database.php                # [Участник 3] Подключение к MySQL через PDO
├── database/
│   └── schema.sql                  # [Участник 2] DDL таблиц и тестовые данные (seed)
├── src/                            # [Участник 3] Бизнес-логика и сервисы
│   ├── helpers.php                 # e(), redirect(), flash, загрузка постеров, render_view()
│   ├── auth.php                    # Сессии, регистрация, вход, выход, проверки ролей
│   ├── events_service.php          # CRUD и фильтрация мероприятий
│   └── registrations_service.php   # Транзакционная запись на события и списки участников
├── views/
│   ├── layouts/                    # [Участник 1] header.php, footer.php
│   ├── pages/                      # [Участник 1] home, events, event_details, login, register, my_events
│   └── admin/                      # [Участник 2] dashboard, event_form, registrations
├── css/
│   └── style.css                   # [Участник 1] Общие стили
├── uploads/
│   └── events/                     # Каталог для загруженных постеров (.gitkeep в Git)
├── design/                         # Эталонный макет дизайна и спецификация
└── docs/
    └── test_cases.md               # [Участник 2] Тест-кейсы и результаты проверки
```

---

## 3. Локальный запуск (XAMPP / Laragon / PHP CLI)

### Шаг 1. Импорт базы данных
1. Запустите MySQL / MariaDB (в XAMPP или Laragon).
2. Откройте phpMyAdmin (или консоль `mysql`) и импортируйте файл `database/schema.sql`.
   Будет создана база `event_management` с таблицами `users`, `events`, `registrations` и тестовыми записями.

### Шаг 2. Настройка подключения к БД
По умолчанию [config/database.php](config/database.php) использует стандартные параметры XAMPP/Laragon:
- `DB_HOST`: `127.0.0.1`
- `DB_PORT`: `3306`
- `DB_NAME`: `event_management`
- `DB_USER`: `root`
- `DB_PASS`: `""` (пустой пароль)

При необходимости их можно переопределить через переменные окружения (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).

### Шаг 3. Запуск веб-сервера
- **Встроенный сервер PHP (из корня проекта):**
  ```bash
  php -S localhost:8000
  ```
  Откройте в браузере: `http://localhost:8000/index.php?page=home`.
- **XAMPP:** скопируйте проект в `htdocs/event_management/` и откройте `http://localhost/event_management/index.php?page=home`.
- **Laragon:** поместите проект в `www/event_management/` и откройте `http://event_management.test/index.php?page=home` (или через `localhost`).

---

## 4. Архитектура и веб-технологии (для защиты проекта)

### Взаимодействие компонентов
1. **Браузер (Client):** отправляет HTTP-запросы (`GET` при переходе по ссылкам и поиске, `POST` при отправке форм), хранит идентификатор сессии в cookie `PHPSESSID` (`HttpOnly`, `SameSite=Lax`) и отрисовывает полученный HTML + CSS.
2. **Веб-сервер (Apache / встроенный сервер PHP):** принимает входящий HTTP-запрос, отдаёт статику (`css/style.css`, загруженные изображения в `uploads/events/`) напрямую и передаёт запросы к `index.php` интерпретатору PHP.
3. **Интерпретатор PHP (`index.php` + `src/*.php`):** определяет маршрут по `?page=...`, проверяет авторизацию (`require_auth()`, `require_admin()`), валидирует входные данные на сервере, вызывает сервисы работы с БД, собирает шаблон через `render_view()` и экранирует вывод через `e()`.
4. **База данных (MySQL / MariaDB через PDO):** хранит пользователей, события и записи. Все запросы с пользовательскими данными выполняются через `prepared statements` (`EMULATE_PREPARES => false`), а запись на событие защищена транзакцией и блокировкой строки `FOR UPDATE`, исключающей превышение `capacity`.

### Разница между HTTP GET и HTTP POST в проекте
- **`GET`** используется для безопасного получения данных и навигации без изменения состояния БД. Параметры передаются в URL, страницу можно обновить или добавить в закладки:
  - `index.php?page=events&q=PHP&category=Разработка&sort=date_asc` — поиск и фильтрация каталога;
  - `index.php?page=event_details&id=1` — просмотр карточки события.
- **`POST`** используется для действий, изменяющих состояние сервера, сессии или базы данных. Данные передаются в теле HTTP-запроса, после обработки применяется паттерн **PRG (Post / Redirect / Get)** с одноразовым flash-сообщением:
  - `POST index.php?page=login`, `register`, `logout` — аутентификация и управление сессией;
  - `POST index.php?page=register_event`, `cancel_registration` — запись и отмена участия;
  - `POST index.php?page=admin_event_create`, `admin_event_edit`, `admin_event_delete` — создание, обновление и удаление событий администратором.

---

## 5. Карта маршрутов

| Маршрут | Метод | Доступ | Описание |
| :--- | :--- | :--- | :--- |
| `index.php?page=home` | GET | Все | Главная страница и ближайшие 6 событий |
| `index.php?page=events` | GET | Все | Каталог с поиском (`q`), фильтром (`category`) и сортировкой (`sort`) |
| `index.php?page=event_details&id={id}` | GET | Все | Подробная информация о событии и кнопка записи |
| `index.php?page=login` | GET / POST | Гости | Вход в аккаунт |
| `index.php?page=register` | GET / POST | Гости | Регистрация нового пользователя |
| `index.php?page=logout` | POST | Авториз. | Завершение сессии и редирект на главную |
| `index.php?page=my_events` | GET | Авториз. | Личный кабинет со списком записей пользователя |
| `index.php?page=register_event` | POST | Авториз. | Запись текущего пользователя на событие |
| `index.php?page=cancel_registration` | POST | Авториз. | Отмена записи текущего пользователя |
| `index.php?page=admin` | GET | Admin | Панель управления событиями |
| `index.php?page=admin_event_create` | GET / POST | Admin | Создание нового события |
| `index.php?page=admin_event_edit&id={id}` | GET / POST | Admin | Редактирование события |
| `index.php?page=admin_event_delete` | POST | Admin | Удаление события |
| `index.php?page=admin_registrations&id={id}` | GET | Admin | Список записавшихся участников |

---

## 6. Меры безопасности

- **SQL-инъекции:** только `PDO` с `prepared statements` и отключённой эмуляцией (`PDO::ATTR_EMULATE_PREPARES => false`).
- **XSS:** экранирование всего пользовательского и динамического вывода через `e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`).
- **Пароли:** хеширование `password_hash(..., PASSWORD_DEFAULT)` и проверка `password_verify(...)`.
- **Сессии и доступ:** регенерация `session_regenerate_id(true)` при входе/выходе, `require_auth()` и `require_admin()` на защищённых маршрутах.
- **Загрузка файлов:** проверка `is_uploaded_file`, размера до 2 МБ и реального MIME-типа через `finfo` (`image/jpeg`, `image/png`, `image/webp`) с генерацией случайного имени файла.

---

## 7. Порядок работы в Git

1. `feat/backend-core` (Участник 3) — мержится в `main` первым.
2. `feat/db-admin` (Участник 2) — мержится вторым.
3. `feat/frontend` (Участник 1) — мержится третьим.
