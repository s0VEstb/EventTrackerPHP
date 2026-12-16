# Отчёт по проекту: EventTracker (Event Management System)

## 1. Цель проекта и предметная область

**EventTracker** — функциональное веб-приложение на PHP 8 и MySQL/MariaDB для публикации университетских и технических мероприятий, поиска по каталогу, онлайн-записи участников и администрирования событий.

Проект демонстрирует полный цикл клиент-серверного взаимодействия: от семантической HTML5-вёрстки и адаптивного CSS3-интерфейса (минималистичный стиль Apple HIG, чёрный на белом) до транзакционной работы с реляционной базой данных через `PDO`.

---

## 2. Архитектура приложения и роли компонентов

Приложение построено по модульному процедурному принципу с разделением ответственности:

```text
Браузер (HTML5 + CSS3)
   │  HTTP GET / POST
   ▼
Веб-сервер + index.php (Единая точка входа и роутинг ?page=...)
   ├──▶ src/auth.php                  (сессии, вход, регистрация, проверка ролей)
   ├──▶ src/events_service.php        (CRUD событий, поиск, фильтры, валидация)
   ├──▶ src/registrations_service.php (запись/отмена в транзакции, списки)
   ├──▶ src/i18n.php                  (локализация RU / KY / TR)
   ├──▶ src/helpers.php               (XSS-экранирование e(), flash, upload, render_view)
   │
   ├──▶ config/database.php ──▶ MySQL / MariaDB (PDO, prepared statements)
   └──▶ views/layouts/* + views/pages/* + views/admin/* ──▶ HTML-ответ браузеру
```

### Роли веб-компонентов
- **Браузер:** формирует `GET`-запросы по ссылкам/фильтрам и `POST`-запросы из форм, передаёт cookie `PHPSESSID` и `eventtracker_lang`, отображает итоговую HTML-страницу со стилями `css/style.css`.
- **Веб-сервер:** отдаёт статику (`css/style.css`, `assets/posters/*.svg`, `uploads/events/*`) и направляет запросы к `index.php`.
- **Интерпретатор PHP:** маршрутизирует запрос, проверяет права (`require_auth()`, `require_admin()`), валидирует данные на стороне сервера, вызывает сервисные функции и рендерит HTML-шаблон с экранированием через `e()`.
- **СУБД (MySQL / MariaDB):** обеспечивает хранение и целостность данных (внешние ключи `ON DELETE CASCADE`, уникальный индекс `uq_user_event`, блокировки `FOR UPDATE`).

---

## 3. Структура базы данных (`database/schema.sql`)

База данных `event_management` (`utf8mb4`, `utf8mb4_unicode_ci`) состоит из **3 связанных таблиц**:

1. **`users`** — учётные записи пользователей:
   - `id` (`INT PK AUTO_INCREMENT`), `full_name` (`VARCHAR(120)`), `email` (`VARCHAR(150) UNIQUE`), `password_hash` (`VARCHAR(255)`), `role` (`ENUM('user', 'admin')`), `created_at`.
2. **`events`** — мероприятия:
   - `id` (`INT PK AUTO_INCREMENT`), `title`, `category`, `event_date` (`DATETIME`), `location`, `organizer_name`, `capacity` (`INT`), `description` (`TEXT`), `image_path` (`VARCHAR(255) NULL`), `created_by` (`FK -> users.id ON DELETE CASCADE`), `created_at`.
3. **`registrations`** — записи пользователей на события (связь many-to-many):
   - `id` (`INT PK AUTO_INCREMENT`), `user_id` (`FK -> users.id ON DELETE CASCADE`), `event_id` (`FK -> events.id ON DELETE CASCADE`), `registered_at`.
   - Уникальный ключ `uq_user_event (user_id, event_id)` на уровне БД исключает повторную запись одного пользователя на одно и то же событие.

В `database/schema.sql` включены тестовые данные: 1 администратор, 2 обычных пользователя, 8 мероприятий (включая прошедшее событие `#1` и заполненное `#4` с `2 / 2` участниками) и 7 регистраций.

---

## 4. Обработка HTTP-запросов (`GET` vs `POST`)

Все обращения идут через единый роутер `index.php?page=...`:

| Тип запроса | Назначение в приложении | Примеры маршрутов |
| :--- | :--- | :--- |
| **`HTTP GET`** | Безопасное чтение страниц, навигация, поиск, фильтрация и сортировка. Параметры видны в URL. | `home`, `events` (`q`, `category`, `sort`), `event_details&id={id}`, `my_events`, `admin` (`q`, `category`, `status`, `availability`, `sort`), `admin_registrations&id={id}` (`q`, `sort`) |
| **`HTTP POST`** | Операции, изменяющие состояние БД или сессии. После обработки выполняется **PRG (Post/Redirect/Get)** с flash-уведомлением. | `login`, `register`, `logout`, `register_event`, `cancel_registration`, `admin_event_create`, `admin_event_edit`, `admin_event_delete` |

---

## 5. Безопасность и серверная валидация

- **Защита от SQL-инъекций:** все запросы с параметрами выполняются через `PDO` prepared statements с `PDO::ATTR_EMULATE_PREPARES => false`.
- **Защита от XSS:** весь динамический вывод в шаблонах проходит через `e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`).
- **Аутентификация и контроль доступа:** пароли хешируются `password_hash(..., PASSWORD_DEFAULT)` и проверяются через `password_verify()`, при входе/выходе вызывается `session_regenerate_id(true)`. Защищённые маршруты проверяют роль через `require_auth()` и `require_admin()`.
- **Серверная валидация форм:** проверка длины строк, формата email, совпадения паролей, корректности даты/времени, ограничения `capacity` от `20` до `100 000` (значения `0` и `< 20` отклоняются сервером даже при обходе HTML-атрибута `min`).
- **Целостность записи и файлов:** `register_for_event()` выполняется в транзакции с `SELECT ... FOR UPDATE` и проверкой `event_date >= time()` (нельзя записаться или отменить запись на прошедшее событие). Загружаемые изображения проверяются на размер (<= 2 МБ), `is_uploaded_file()` и реальный MIME-тип (`image/jpeg`, `image/png`, `image/webp`) через `finfo`.

---

## 6. Тестирование и скриншоты

Сценарии проверки описаны в [test_cases.md](test_cases.md) (9 обязательных тест-кейсов `TC-01` — `TC-09`).  
Актуальные скриншоты работающего приложения сохранены в каталоге `docs/screenshots/`:

- [01-home.png](screenshots/01-home.png) — Главная страница (предстоящие события)
- [02-events.png](screenshots/02-events.png) — Каталог мероприятий с фильтрами и статусами
- [03-event-details.png](screenshots/03-event-details.png) — Страница деталей мероприятия
- [04-login.png](screenshots/04-login.png) — Форма входа
- [05-my-events.png](screenshots/05-my-events.png) — Личный кабинет «Мои записи»
- [06-admin-dashboard.png](screenshots/06-admin-dashboard.png) — Админ-панель с фильтрами и статистикой
- [07-admin-registrations.png](screenshots/07-admin-registrations.png) — Список участников с поиском
- [08-admin-event-form-validation.png](screenshots/08-admin-event-form-validation.png) — Серверная валидация формы (`capacity = 0` отклонено)
- [09-mobile-home.png](screenshots/09-mobile-home.png) — Мобильная адаптация (`390×844` с нижним tabbar)
