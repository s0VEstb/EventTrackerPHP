# Design Specification & Agent Handoff: EventTracker (PHP + MySQL)

> **Назначение документа:** Единый дизайн-контракт для **Участника 1** (Frontend), **Участника 2** (Admin UI + БД) и **Участника 3** (Backend & Интеграция).  
> **Первичный контракт логики, роутов, таблиц и `name`-атрибутов:** [event_management_system.md](../event_management_system.md).  
> **Готовые файлы макета:**
> - `design/style-reference.css` — эталонная таблица стилей (готова к переносу в `css/style.css`).
> - `design/mockup.html` — интерактивный HTML5-прототип всех 9 экранов, 3 ролей и состояний.

---

## 1. Визуальная концепция и Apple HIG Alignment

**Тезис дизайна:** Максимально чистый монохромный интерфейс «чёрным по белому» для университетской афиши, где главную иерархию задают типографика, воздух, табличные даты и чёткие 1px-разделители, а навигация остаётся лёгкой и предсказуемой на любом экране.

**Фирменный элемент (Signature):**
- Монохромные капсульные кнопки (`.btn--prominent` — `#111111` с белым текстом на светлой теме),
- Табличные числовые даты и счётчики (`.t-num` / `.date-box`),
- Тонкая `2px` шкала заполненности мест (`.capacity-bar`) на карточках событий,
- Полупрозрачный слой Liquid Glass (`.glass`) **строго** на плавающей навигации (`.site-header` и мобильный `.tabbar`).

### Применённые правила Apple HIG (и предложения скилла)
| Решение | Источник / Статус | Что применено в CSS/HTML |
| :--- | :--- | :--- |
| Контраст не ниже `4.5:1` для всего текста в светлой и тёмной темах | `accessibility.md › Vision` + правило скилла (`>= 4.5:1` для всех размеров) | Все текстовые пары проверены скриптом (минимум `5.52:1` в светлой и `5.74:1` в тёмной теме) |
| Размер области нажатия `>= 44×44 px` и отступы между контролами | `accessibility.md › Mobility`, `buttons.md › Best practices` | Все `.btn`, `.field`, `.select-field`, `.nav-link`, `.tab` имеют `min-height: 44px; min-width: 44px`; на мобильных `.btn--sm` также расширяется до `44px` |
| Статус передаётся не только цветом | `accessibility.md › Vision`, `color.md › Inclusive color` | Flash-баннеры, `.form-errors`, `.status-pill` и бейджи всегда содержат иконку и/или явный текст |
| Системный стек шрифтов, без загрузки внешних шрифтов, минимум `16px` на полях и тексте | `typography.md › Ensuring legibility`, `typography.md › Using system fonts` | `--font` использует системные шрифты (`-apple-system`, `SF Pro Display/Text`, `Segoe UI`, `Roboto`), базовый размер `1rem` (`16px`), без тонких начертаний |
| Максимум 1–2 акцентных кнопки на экран; различие стилем, а не размером | `buttons.md › Style`, `buttons.md › Role` | Одна `.btn--prominent` на блок/форму, второстепенные действия через `.btn--tinted` или `.btn--outline`, опасные действия через `.btn--destructive-ghost` |
| Liquid Glass только для слоя навигации, не для контента | `materials.md › Liquid Glass` | `.glass` (`backdrop-filter: blur(20px)`) применяется только к `.site-header` и `.tabbar`; карточки `.event-card` и `.card` используют непрозрачный `--bg-cell` |
| Адаптация по ширине (`tabbar` на узких экранах, верхняя навигация на широких) | `layout.md › Adaptability`, `dark-mode.md › Best practices` | Брейкпоинт `768px` *(предложение скилла)*; автоподдержка `@media (prefers-color-scheme: dark)` без переключателя темы в интерфейсе |
| Короткие плавные переходы с поддержкой `prefers-reduced-motion` | `motion.md › Best practices` | `fadeUp` (`0.3s`), `fadeSlideDown` (`0.3s`), нажатие `.btn:active { transform: scale(0.975); }` *(кривая и длительность — предложение скилла)* |
| Шкала отступов (`4..48px`), радиусы (`10/14/20/999px`) и монохромная палитра | *Предложение скилла* | Заданы через CSS-переменные в `:root` |

---

## 2. Токены и проверенный контраст (WCAG)

Все значения проверены через `scripts/contrast.mjs` (`parseColor`, `composite`, `contrastRatio`) в обеих темах. **0 провалов (все >= 4.5:1).**

| Токен | Light Mode | Dark Mode | Где используется |
| :--- | :--- | :--- | :--- |
| `--bg` | `#ffffff` | `#000000` | Основной фон страницы |
| `--bg-2` | `#f5f5f7` | `#161618` | Фон обложек-заглушек, таблиц `th`, `.date-box`, `.empty-state` |
| `--bg-grouped` | `#f5f5f7` | `#000000` | Панель фильтров `.filter-bar` |
| `--bg-cell` | `#ffffff` | `#161618` | Карточки событий, формы, таблицы, `.info-list` |
| `--label` | `#000000` | `#f5f5f7` | Основной текст и заголовки |
| `--label-2` | `rgba(29, 29, 31, 0.72)` | `rgba(235, 235, 245, 0.72)` | Вторичный текст, метаданные, подписи |
| `--label-3` | `rgba(29, 29, 31, 0.42)` | `rgba(235, 235, 245, 0.38)` | Только декоративные элементы (не для текста) |
| `--placeholder` | `rgba(29, 29, 31, 0.68)` | `rgba(235, 235, 245, 0.68)` | Placeholder внутри `<input>` / `<textarea>` |
| `--accent-fill` / `--on-accent` | `#111111` / `#ffffff` | `#f5f5f7` / `#000000` | Основная кнопка `.btn--prominent`, марка логотипа |
| `--danger` / `--on-danger` | `#c81e1e` / `#ffffff` | `#c81e1e` / `#ffffff` | Разрушительные кнопки `.btn--destructive` |
| `--danger-text` / `--danger-bg` | `#b91c1c` / `#fef2f2` | `#ff7b72` / `rgba(255, 69, 58, 0.14)` | Flash error, `.form-errors`, `.badge--danger`, `.btn--destructive-ghost` |
| `--success-text` / `--success-bg` | `#14532d` / `#f0fdf4` | `#4ade80` / `rgba(48, 209, 88, 0.14)` | Flash success, `.status-pill--registered` |

### Проверенные пары контраста
| Пара (Foreground / Background) | Light Ratio | Dark Ratio |
| :--- | :---: | :---: |
| `--label` / `--bg` | `21.00:1` | `19.29:1` |
| `--label` / `--bg-grouped` | `19.29:1` | `19.29:1` |
| `--label` / `--bg-cell` | `21.00:1` | `16.60:1` |
| `--label-2` / `--bg` | `6.65:1` | `9.01:1` |
| `--label-2` / `--bg-grouped` | `6.37:1` | `9.01:1` |
| `--label-2` / `--bg-cell` | `6.65:1` | `8.33:1` |
| `--placeholder` / `composite(--fill-2, --bg)` | `5.52:1` | `7.51:1` |
| `--placeholder` / `composite(--fill-2, --bg-cell)` | `5.52:1` | `6.38:1` |
| `--on-accent` / `--accent-fill` | `18.88:1` | `19.29:1` |
| `--accent-text` / `--bg` | `18.88:1` | `19.29:1` |
| `--accent-text` / `--bg-cell` | `18.88:1` | `16.60:1` |
| `--accent-text` / `composite(--fill-2, --bg-cell)` | `16.90:1` | `12.99:1` |
| `--on-danger` / `--danger` | `5.74:1` | `5.74:1` |
| `--danger-text` / `--bg` | `6.47:1` | `8.33:1` |
| `--danger-text` / `--bg-cell` | `6.47:1` | `7.17:1` |
| `--danger-text` / `composite(--danger-bg, --bg)` | `5.91:1` | `7.44:1` |
| `--success-text` / `--bg` | `9.11:1` | `12.05:1` |
| `--success-text` / `--bg-cell` | `9.11:1` | `10.37:1` |
| `--success-text` / `composite(--success-bg, --bg)` | `8.70:1` | `10.11:1` |

---

## 3. Словарь CSS-классов по экранам

| Файл шаблона | Основные CSS-классы |
| :--- | :--- |
| `views/layouts/header.php` | `.site-header.glass`, `.container.header-inner`, `.brand`, `.brand-mark`, `.nav-links`, `.nav-link`, `.nav-actions`, `.user-pill`, `.logout-form`, `.site-main`, `.flash.flash--success`, `.flash.flash--error` |
| `views/layouts/footer.php` | `.site-footer`, `.container.footer-inner`, `.footer-links`, `.tabbar.glass`, `.tab` |
| `views/pages/home.php` | `.page-enter`, `.hero`, `.hero-inner`, `.eyebrow`, `.t-large-title`, `.hero-subtitle`, `.hero-actions`, `.section-header`, `.event-grid`, `.event-card`, `.event-cover`, `.event-cover--placeholder`, `.event-body`, `.event-meta`, `.badge`, `.event-date`, `.event-title`, `.event-desc`, `.event-details-mini`, `.capacity-bar`, `.capacity-bar__fill`, `.event-footer` |
| `views/pages/events.php` | `.section-header`, `.filter-bar`, `.filter-grid`, `.form-group`, `.field-label`, `.field`, `.select-field`, `.filter-actions`, `.event-grid`, `.event-card`, `.empty-state`, `.empty-icon` |
| `views/pages/event_details.php` | `.back-link`, `.detail-layout`, `.detail-cover`, `.detail-prose`, `.detail-sidebar`, `.info-list`, `.info-row`, `.info-row__label`, `.info-row__value`, `.card`, `.status-pill`, `.status-pill--registered`, `.status-pill--full` |
| `views/pages/login.php` & `register.php` | `.auth-wrap`, `.auth-card`, `.form-errors`, `.form-errors__title`, `.form-grid`, `.form-group`, `.field-label`, `.field`, `.btn--block`, `.auth-switch` |
| `views/pages/my_events.php` | `.section-header`, `.ticket-list`, `.ticket-row`, `.ticket-main`, `.date-box`, `.date-box__day`, `.date-box__month`, `.ticket-info`, `.ticket-title`, `.ticket-meta`, `.ticket-actions`, `.empty-state` |
| `views/admin/dashboard.php` | `.section-header`, `.stats-row`, `.stat-card`, `.stat-card__value`, `.stat-card__label`, `.table-card`, `.table-scroll`, `.data-table`, `.cell-primary`, `.cell-sub`, `.table-actions` |
| `views/admin/event_form.php` | `.back-link`, `.form-card`, `.form-errors`, `.form-grid`, `.form-row-2`, `.form-group`, `.field`, `.textarea-field`, `.current-poster`, `.current-poster__thumb`, `.file-upload`, `.field-hint`, `.form-actions` |
| `views/admin/registrations.php` | `.back-link`, `.section-header`, `.table-card`, `.table-scroll`, `.data-table`, `.cell-primary`, `.empty-state` |

---

## 4. Инструкция для AI-агентов и участников команды

### Для Участника 1 (Frontend: `css/style.css`, `views/layouts/*.php`, `views/pages/*.php`)
1. Скопируй `design/style-reference.css` целиком в `css/style.css`.
2. **Не копируй** `.preview-bar`, инлайновый `<style>` из `design/mockup.html` и `<script>` из конца `design/mockup.html`.
3. Из `design/mockup.html` перенеси HTML-блоки по комментариям `VIEW: views/...`:
   - `header.php` — `<header class="site-header glass">...</header>` + открытие `<main class="site-main"><div class="container">` + вывод `$flash` через `.flash--success` / `.flash--error`.
   - `footer.php` — закрытие `</div></main>` + `<footer class="site-footer">...</footer>` + мобильный `<nav class="tabbar glass">...</nav>`.
   - 6 страниц `views/pages/*.php` — соответствующие блоки `data-view="views/pages/..."`.
4. Замени статические данные на PHP-переменные из Раздела 6 `event_management_system.md` и **всегда экранируй вывод через `<?= e(...) ?>`**.
5. При наличии `image_path` выводи `<img>` внутри `.event-cover` / `.detail-cover`; если `image_path` пустой (`null`/`''`), выводи блок `.event-cover.event-cover--placeholder` с категорией и датой события.
6. Подсвечивай активную страницу в `.nav-link` и `.tab` с помощью атрибута `aria-current="page"`.

### Для Участника 2 (DB & Admin UI: `views/admin/*.php`)
1. Используй готовые классы из `css/style.css` без добавления дублирующих CSS-файлов.
2. Из `design/mockup.html` возьми разметку для:
   - `views/admin/dashboard.php` (`data-view="views/admin/dashboard.php"`): сохрани форму удаления `POST` на `index.php?page=admin_event_delete` с `onsubmit="return confirm('Удалить событие?')"` и скрытым полем `name="event_id"`.
   - `views/admin/event_form.php` (`data-view="views/admin/event_form.php"`): сохрани `enctype="multipart/form-data"`, все `name="..."` (`title`, `category`, `event_date`, `location`, `organizer_name`, `capacity`, `description`, `image`), предзаполнение из `$event`, блок `$errors` (`.form-errors`) и превью `.current-poster` при `$mode === 'edit' && !empty($event['image_path'])`.
   - `views/admin/registrations.php` (`data-view="views/admin/registrations.php"`): таблица `.data-table` внутри `.table-card > .table-scroll` и состояние `.empty-state` при пустом `$registrations`.
3. Весь динамический вывод экранируй через `<?= e(...) ?>`.

### Для Участника 3 (Backend Lead: `index.php`, `src/*.php`)
1. Передавай `$pageTitle`, `$currentUser` и `$flash = get_flash()` в `render_view(...)`.
2. При невалидных формах (`login`, `register`, `admin_event_create`, `admin_event_edit`) возвращай `$errors` и `$old` / `$event` обратно в шаблон, чтобы отображался блок `.form-errors`.
3. Для `home.php`, `events.php`, `event_details.php` и `admin/dashboard.php` гарантируй наличие числового поля `registered_count` в каждом элементе события (для расчёта `registered_count / capacity` и ширины `.capacity-bar__fill`).
4. Навигация выхода (`logout`) и админское удаление (`admin_event_delete`) работают строго через `POST`, что уже отражено в `<form method="POST">` в макете.
