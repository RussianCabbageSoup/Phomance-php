# Phomance

REST API фотогалереи на Yii2. Пользователи регистрируются и входят по email и паролю, получают токен (Bearer или cookie `auth_token`), просматривают посты с фотографиями и категориями.

- Прод: <http://k-belchenko.xn--80ahdri7a.site>
- Документация API: [API.md](API.md)
- Репозиторий: <https://github.com/RussianCabbageSoup/Phomance-php>

## Возможности

| Метод | Описание | Авторизация |
|---|---|---|
| `GET /` | health-check | нет |
| `GET /api/health` | health-check | нет |
| `POST /api/register` | регистрация, роль `USER` по умолчанию | нет |
| `POST /api/login` | вход, выдача токена и cookie `auth_token` | нет |
| `POST /api/logout` | выход, удаление токена и cookie | да |
| `GET /api/posts` | список постов с автором и категориями | нет |
| `GET /api/posts/{id}` | один пост | нет |
| `POST /api/posts` | создание поста с фото (multipart/form-data) | `CREATOR` / `ADMIN` |
| `PATCH /api/posts/{id}` | редактирование поста (поля/фото/категории) | автор / `ADMIN` |
| `DELETE /api/posts/{id}` | удаление поста | автор / `ADMIN` |
| `GET /api/categories` | список категорий | нет |
| `GET /api/categories/{id}` | одна категория | нет |
| `POST /api/categories` | создание категории | `ADMIN` |
| `PATCH /api/categories/{id}` | переименование категории | `ADMIN` |
| `DELETE /api/categories/{id}` | удаление категории | `ADMIN` |
| `POST /api/requests` | заявка на роль `CREATOR` | да |
| `GET /api/requests` | список заявок | `ADMIN` |
| `PATCH /api/requests/{id}` | модерация заявки | `ADMIN` |
| `GET /api/users` | список пользователей с ролями | `ADMIN` |
| `PATCH /api/users/me` | изменение своего профиля (нужен текущий пароль) | да |
| `DELETE /api/users/{id}` | удаление пользователя и его постов | `ADMIN` |

Полное описание запросов, ответов и ошибок — в [API.md](API.md).

## Аутентификация

Поддерживаются два способа, для защищённых методов достаточно любого:

- `Authorization: Bearer {token}` — токен из ответа `POST /api/login`;
- cookie `auth_token` — ставится при логине, живёт 30 дней, `HttpOnly`, `SameSite=Lax`.

Сейчас cookie выставляется с `Secure=false`, потому что поддомен работает по HTTP. После настройки HTTPS флаг нужно включить.

## Требования

- PHP >= 7.4;
- Composer;
- MySQL;
- расширения PHP: `pdo_mysql`, `mbstring`, `json`, `openssl`.

Основные зависимости: `yiisoft/yii2 ~2.0.45`, `yiisoft/yii2-bootstrap5`, `yiisoft/yii2-symfonymailer`, `yiisoft/yii2-imagine`.

## Установка

```bash
git clone https://github.com/RussianCabbageSoup/Phomance-php.git
cd Phomance-php
composer install
```

Для продакшена:

```bash
composer install --no-dev --optimize-autoloader
```

### База данных

Параметры подключения задаются в `config/db.php`:

```php
return [
    'class' => 'yii\db\Connection',
    'dsn' => 'mysql:host=localhost;dbname=belchenko_phomance',
    'username' => '...',
    'password' => '...',
    'charset' => 'utf8',
];
```

Схема БД описана в [doc/db.pdf](doc/db.pdf). Миграций и SQL-дампа в репозитории нет — база разворачивается вручную.

### Cookie validation

В `config/web.php` должен быть задан `cookieValidationKey`:

```php
'request' => [
    'cookieValidationKey' => '<случайная строка>',
],
```

## Запуск

Корень веб-сервера — каталог `web/`.

Локально:

```bash
php yii serve
```

Приложение будет доступно по адресу <http://localhost:8080>.

Для Apache/Nginx направьте `DocumentRoot`/`root` на `web/`. Точка входа — `web/index.php`.

## Структура проекта

```
config/          конфигурация приложения и БД
models/          ActiveRecord-модели (User, Post, Category, AuthToken и др.)
modules/api/     REST API: контроллеры, CookieAuth, JSON-обработчик ошибок
web/             точка входа и публичные файлы (docroot)
doc/             ТЗ и схема БД
tests/           тесты Codeception
runtime/         кэш, логи, сгенерированные файлы
vendor/          зависимости Composer
```

Маршруты описаны в `config/web.php` (`urlManager`, строгий разбор URL).

## Документация

- [API.md](API.md) — методы API, авторизация, ошибки, примеры;
- [doc/tz_photogallery.docx](doc/tz_photogallery.docx) — техническое задание;
- [doc/db.pdf](doc/db.pdf) — схема базы данных.

## Тесты

```bash
vendor/bin/codecept run
```

По умолчанию доступны suite `unit` и `functional`; `acceptance` требует дополнительной настройки.
