# Інформаційна система магазину автозапчастин

Вебзастосунок для обліку автозапчастин, брендів, категорій, клієнтів і замовлень. Реалізований у Docker-контейнерах (PHP 8.3 + MySQL 8.4) із розмежуванням ролей, транзакціями, аналітичними звітами та базовим захистом від SQL-ін'єкцій, XSS і CSRF.

## Технології

* **Backend:** PHP 8.3 (PDO, prepared statements, `password_hash` / `password_verify`)
* **База даних:** MySQL 8.4 (`utf8mb4`)
* **Контейнеризація:** Docker та Docker Compose
* **Інше:** Bash-скрипт резервного копіювання (`scripts/backup.sh`), ізоляція секретів у `.env`

## Структура проєкту

```text
├── db/init/               # SQL-скрипти ініціалізації (схема, дані, права, індекси та акаунти)
├── public/                # Публічні PHP-сторінки (CRUD, auth, reports.php)
├── src/                   # Спільні модулі (db.php, auth.php, helpers.php, header.php, footer.php)
├── scripts/backup.sh      # Створення та перевірка резервних копій (.sql.gz)
├── backups/               # Локальні бекапи (ігноруються Git)
├── docs/screenshots/      # Скриншоти інтерфейсу та перевірок безпеки
├── docker-compose.yml
└── .env.example
```

## Швидкий запуск

1. Створи файл оточення з шаблону:
   ```bash
   cp .env.example .env
   ```
2. Запусти контейнери (під час першого старту MySQL автоматично виконає всі скрипти з `db/init/`):
   ```bash
   docker compose up -d
   ```
3. Відкрий застосунок у браузері: **`http://localhost:8080/index.php`**

## Тестові облікові записи

Пароль для всіх акаунтів: **`password`**

| Роль | Email | Доступ |
| :--- | :--- | :--- |
| Адміністратор (`admin`) | `admin@autoparts.local` | Повний CRUD, усі розділи, звіти |
| Менеджер (`manager`) | `manager@autoparts.local` | Звіти, клієнти, категорії, бренди, редагування замовлень |
| Клієнт (`user`) | `client@autoparts.local` | Перегляд каталогу та замовлень (без прав на зміну) |

## Реалізована безпека

* **Підготовлені запити (PDO):** захист від SQL-ін'єкцій (перевірено на `' OR '1'='1`).
* **Екранування виводу (`h()`):** захист від XSS.
* **CSRF-токени** у формах зміни даних та **PRG-патерн** після POST-запитів.
* **Розмежування ролей** на сервері (`403` при спробі доступу до заборонених сторінок/дій).
* **Мінімальні привілеї БД:** користувач `app_user` має лише `SELECT, INSERT, UPDATE, DELETE` на `autoparts_db.*` (спроба `DROP TABLE` завершується `ERROR 1142`).
* **Секрети поза репозиторієм:** `.env` та `backups/` додано до `.gitignore`.

## Резервне копіювання

```bash
bash scripts/backup.sh
```

Скрипт створює стиснутий дамп у `backups/autoparts_db_YYYY-MM-DD_HHMMSS.sql.gz` і перевіряє його цілісність.

## Скриншоти

* `docs/screenshots/admin_home.png` — головна сторінка адміністратора
* `docs/screenshots/manager_reports.png` — аналітичні звіти
* `docs/screenshots/security_sqli.png` — захист від SQL-ін'єкції
* `docs/screenshots/security_drop_1142.png` — блокування `DROP TABLE` для `app_user`
* `docs/screenshots/tx_rollback.png` — відкат транзакції при нестачі товару
* `docs/screenshots/backup_ok.png` — створення бекапу