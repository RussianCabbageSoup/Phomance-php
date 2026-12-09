# API

*Все маршруты под `/api`, кроме `GET /`.*
*Ответы — JSON (`Content-Type: application/json; charset=UTF-8`); заголовок `Accept` игнорируется.*
*Базовый адрес в примерах — `{host}`. Прод: `http://k-belchenko.xn--80ahdri7a.site`.*

# Содержание

- [Общие ошибки](#общие-ошибки)
- [Авторизация](#авторизация)
- [Health](#health)
  - [`GET /`](#get-)
  - [`GET /api/health`](#get-apihealth)
- [Авторизация](#авторизация-1)
  - [`POST /api/register`](#post-apiregister)
  - [`POST /api/login`](#post-apilogin)
  - [`POST /api/logout`](#post-apilogout)
- [Посты](#посты)
  - [`GET /api/posts`](#get-apiposts)
  - [`GET /api/posts/{id}`](#get-apipostsid)
  - [`POST /api/posts`](#post-apiposts)
  - [`PATCH /api/posts/{id}`](#patch-apipostsid)
  - [`DELETE /api/posts/{id}`](#delete-apipostsid)
- [Категории](#категории)
  - [`GET /api/categories`](#get-apicategories)
  - [`GET /api/categories/{id}`](#get-apicategoriesid)
  - [`POST /api/categories`](#post-apicategories)
  - [`PATCH /api/categories/{id}`](#patch-apicategoriesid)
  - [`DELETE /api/categories/{id}`](#delete-apicategoriesid)
- [Заявки](#заявки)
  - [`POST /api/requests`](#post-apirequests)
  - [`GET /api/requests`](#get-apirequests)
  - [`PATCH /api/requests/{id}`](#patch-apirequestsid)
- [Пользователи](#пользователи)
  - [`GET /api/users`](#get-apiusers)
  - [`PATCH /api/users/me`](#patch-apiusersme)
  - [`DELETE /api/users/{id}`](#delete-apiusersid)

---

# Общие ошибки

*Формат ответа — `{"error":{"code":...,"message":"...","errors":...}}`. Поле `errors` содержит ошибки по полям, если они есть; иначе `[]`.*

```json
{
  "error": {
    "code": <Код ошибки>,
    "message": <Основное Сообщение>,
    "errors": [<Массив конкретных ошибок>]
  }
}
```

| Код | Условие | Тело ответа |
|---|---|---|
| `400` | Некорректный JSON в теле запроса | `message`: `Bad Request`, `errors`: `[]` |
| `404` | Маршрут не найден | `message`: `GET /api/... is not found`, `errors`: `{"route":["..."]}` |
| `500` | Внутренняя ошибка | `message`: `Internal server error`, `errors`: `[]` |

---

# Авторизация

*Для защищённых методов достаточно одного из двух способов.*

**Bearer-токен**

```
Authorization: Bearer {token}
```

*`{token}` — поле `token` из ответа `POST /api/login`.*

**Cookie**

*`POST /api/login` дополнительно ставит cookie `auth_token`.*

| Атрибут | Значение |
|---|---|
| `Max-Age` | `2592000` (30 дней) |
| `Expires` | совпадает с `expiresAt` токена |
| `Path` | `/` |
| `HttpOnly` | да |
| `SameSite` | `Lax` |
| `Secure` | нет — поддомен работает по HTTP, включить после настройки HTTPS |

*Cookie подписывается Yii: подставить в неё сырой токен из JSON вручную нельзя — только получить при логине.*

*CSRF-валидация сейчас отключена (`enableCsrfValidation = false`).*

*`POST /api/logout` удаляет токен из БД и стирает cookie.*

---

# Health

## `GET /`

*Проверка доступности приложения. Поддерживается также `HEAD /` (без тела).*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| — | — | — |

**Пример ответа**
```json
{ "message": "OK" }
```

---

## `GET /api/health`

*То же, что `GET /`.*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| — | — | — |

**Пример ответа**
```json
{ "message": "OK" }
```

---

# Авторизация

## `POST /api/register`

*Создаёт пользователя и назначает роль `USER`. Подтверждение email не требуется. Метод публичный.*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| — | — | `username` — до 255 символов, уникальный<br>`email` — валидный email, уникальный<br>`password` — минимум 6 символов |

*`Content-Type: application/json`; поддерживается также `application/x-www-form-urlencoded`.*

**Пример запроса**
```json
{
  "email": "user@example.com",
  "username": "user",
  "password": "paSSword123"
}
```

**Пример ответа** — `201 Created`
```json
{
  "message": "Успешная регистрация",
  "user": {
    "id": 7,
    "username": "user",
    "email": "user@example.com"
  }
}
```

**Ошибки**

| Код | Условие |
|---|---|
| `400` | некорректный JSON в теле |
| `422` | пустые `username` / `email` / `password`; невалидный email; пароль короче 6 символов; занятые `username` / `email` |
| `500` | не настроена роль `USER` или ошибка записи в БД |

---

## `POST /api/login`

*Проверяет email и пароль, возвращает `201`, токен в теле и cookie `auth_token`. Метод публичный.*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| — | — | `email`<br>`password` |

**Пример запроса**
```json
{
  "email": "user@example.com",
  "password": "paSSword123"
}
```

**Пример ответа** — `201 Created`
```json
{
  "token": "grtSuc2iNjmbETnUU17FjrmyEpvE0HlYUVves9TmKouJZcOM",
  "expiresAt": "2027-01-06 10:15:00",
  "user": {
    "id": 7,
    "username": "user",
    "email": "user@example.com"
  }
}
```

*+ заголовок `Set-Cookie: auth_token=...; Max-Age=2592000; path=/; HttpOnly; SameSite=Lax`.*

*`expiresAt` — UTC, формат `Y-m-d H:i:s`; срок жизни токена — 30 дней.*

**Ошибки**

| Код | Условие |
|---|---|
| `400` | некорректный JSON в теле |
| `401` | неверный email или пароль; пустые `email` / `password` |
| `500` | не удалось сохранить токен |

---

## `POST /api/logout`

*Удаляет текущий токен из БД и стирает cookie. Требует авторизации.*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| — | — | — |

*Учётные данные — `Authorization: Bearer {token}` или cookie `auth_token`.*

**Пример ответа** — `204 No Content`, тело отсутствует

*+ заголовок `Set-Cookie: auth_token=deleted; expires=Thu, 01 Jan 1970 00:00:01 GMT; Max-Age=0; path=/; HttpOnly; SameSite=Lax`.*

**Ошибки**

| Код | Условие |
|---|---|
| `401` | нет cookie и заголовка `Authorization`; токен невалиден или просрочен |

---

# Посты

## `GET /api/posts`

*Публичный список всех постов с автором и категориями. Новые сверху (`createdAt DESC, id DESC`). Пагинации нет.*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| — | — | — |

**Пример ответа**
```json
[
  {
    "id": 42,
    "title": "Закат над морем",
    "description": "Вечерний снимок с пляжа",
    "user_id": 7,
    "user": { "id": 7, "username": "belchenko" },
    "photo": "/uploads/posts/42.jpg",
    "created_at": "2026-11-13T10:15:00+00:00",
    "categories": [
      { "id": 1, "name": "Природа" },
      { "id": 3, "name": "Море" }
    ]
  },
  {
    "id": 41,
    "title": "Утренний город",
    "description": "Улица до начала рабочего дня",
    "user_id": 7,
    "user": { "id": 7, "username": "belchenko" },
    "photo": "/uploads/posts/41.jpg",
    "created_at": "2026-11-12T08:30:00+00:00",
    "categories": [
      { "id": 2, "name": "Город" }
    ]
  }
]
```

*`photo` — путь к файлу в файловом хранилище. `created_at` — ISO 8601 (UTC).*

**Ошибки**

| Код | Условие |
|---|---|
| `500` | ошибка БД |

---

## `GET /api/posts/{id}`

*Один пост. Формат объекта совпадает с элементом списка. Публичный.*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| `id` — целое число | — | — |

**Пример ответа**
```json
{
  "id": 42,
  "title": "Закат над морем",
  "description": "Вечерний снимок с пляжа",
  "user_id": 7,
  "user": { "id": 7, "username": "belchenko" },
  "photo": "/uploads/posts/42.jpg",
  "created_at": "2026-11-13T10:15:00+00:00",
  "categories": [
    { "id": 1, "name": "Природа" },
    { "id": 3, "name": "Море" }
  ]
}
```

**Ошибки**

| Код | Условие |
|---|---|
| `404` | пост не найден — `Post not found` |
| `404` | `{id}` не число — route-style `GET /api/posts/abc is not found` |
| `500` | ошибка БД |

---

## `POST /api/posts`

*Создаёт пост с фотографией. Только `CREATOR` или `ADMIN`.*

*Запрос отправляется как `multipart/form-data` (не JSON). Автор берётся из токена, `created_at` выставляется сервером.*

**Параметры запроса**

| Params | Query | Body (multipart/form-data) |
|---|---|---|
| — | — | `title` — строка, обязательная, до 255 символов |
| — | — | `description` — строка, обязательная |
| — | — | `photo` — файл изображения, обязательный: `jpg`/`jpeg`/`png`/`webp`, до 10 МБ |
| — | — | `category_ids[]` — id категорий, обязательны (минимум одна существующая категория). Можно передать повторяющимся полем `category_ids[]`, строкой `1,2` или JSON-массивом `[1,2]` |

*`user_id` из тела игнорируется.*

**Пример запроса**

*Запрос отправляется как `multipart/form-data`, `photo` передаётся файлом.*

```json
{
  "title": "Закат над морем",
  "description": "Вечерний снимок с пляжа",
  "category_ids": [1, 3],
  "photo": "sunset.jpg"
}
```

**Пример ответа** — `201 Created`

```json
{
  "message": "Post created",
  "post": {
    "id": 43,
    "title": "Закат над морем",
    "description": "Вечерний снимок с пляжа",
    "user_id": 7,
    "user": { "id": 7, "username": "belchenko" },
    "photo": "/uploads/posts/post_20261208_130601_bFSFBbbYWP.jpg",
    "created_at": "2026-12-08T13:06:01+00:00",
    "categories": [
      { "id": 1, "name": "TOWN" },
      { "id": 3, "name": "DAWN" }
    ]
  }
}
```

*`photo` — публичный путь к сохранённому файлу. Формат объекта `post` совпадает с `GET /api/posts/{id}`.*

**Ошибки**

| Код | Условие |
|---|---|
| `401` | нет cookie и заголовка `Authorization`; токен невалиден или просрочен |
| `403` | у пользователя нет роли `CREATOR` или `ADMIN` — `Forbidden` |
| `422` | ошибка валидации — `Validation error`, ошибки в `errors.title` / `errors.description` / `errors.photo` / `errors.category_ids` |
| `422` | `photo` отсутствует, не изображение допустимого типа или больше 10 МБ |
| `422` | `category_ids` отсутствует или содержит несуществующие id |
| `500` | каталог загрузки не настроен, не удалось сохранить файл или ошибка БД |

---

## `PATCH /api/posts/{id}`

*Редактирует пост. Доступен автору поста или `ADMIN`.*

*Запрос отправляется как `multipart/form-data` (из-за возможной замены фото) или как JSON, если фото не меняется. Нужно передать хотя бы одно изменяемое поле.*

**Параметры запроса**

| Params | Query | Body (multipart/form-data) |
|---|---|---|
| `id` — целое число | — | `title` — строка, опционально, до 255 символов |
| — | — | `description` — строка, опционально |
| — | — | `category_ids[]` — id категорий, опционально (минимум одна существующая). При передаче категории поста заменяются целиком |
| — | — | `photo` — файл изображения, опционально: `jpg`/`jpeg`/`png`/`webp`, до 10 МБ |

*Если переданное значение совпадает с текущим, оно не считается изменением. При замене фото старый файл удаляется из `web/uploads/posts`.*

**Пример запроса**

*Поля в виде JSON — для наглядности; фактически запрос отправляется как `multipart/form-data`, `photo` передаётся файлом.*

```json
{
  "title": "Новый заголовок",
  "description": "Новое описание",
  "category_ids": [1, 2],
  "photo": "new-photo.jpg"
}
```

**Пример ответа** — `200 OK`

```json
{
  "message": "Post updated",
  "updated_rows": ["title", "description", "category_ids", "photo"],
  "post": {
    "id": 43,
    "title": "Новый заголовок",
    "description": "Новое описание",
    "user_id": 7,
    "user": { "id": 7, "username": "belchenko" },
    "photo": "/uploads/posts/post_20261209_130601_abcdEFGHij.jpg",
    "created_at": "2026-12-08T13:06:01+00:00",
    "categories": [
      { "id": 1, "name": "TOWN" },
      { "id": 2, "name": "NATURE" }
    ]
  }
}
```

*`updated_rows` — массив реально изменённых полей: `title`, `description`, `category_ids`, `photo`. Формат объекта `post` совпадает с `GET /api/posts/{id}`.*

**Ошибки**

| Код | Условие |
|---|---|
| `401` | нет cookie и заголовка `Authorization`; токен невалиден или просрочен |
| `403` | пользователь не автор поста и не `ADMIN` — `Forbidden`, ошибка в `errors.post` |
| `404` | пост не найден — `Post not found` |
| `404` | `{id}` не число — route-style `PATCH /api/posts/abc is not found` |
| `422` | не передано ни одного изменяемого поля или значения совпадают с текущими — `errors.post` |
| `422` | ошибка валидации — ошибки в `errors.title` / `errors.description` / `errors.photo` / `errors.category_ids` |
| `422` | `photo` не изображение допустимого типа или больше 10 МБ |
| `422` | `category_ids` передан, но пустой или содержит несуществующие id |
| `500` | каталог загрузки не настроен, не удалось сохранить файл или ошибка БД |

---

## `DELETE /api/posts/{id}`

*Удаляет пост. Доступен автору поста или `ADMIN`.*

*Связи `post_category` удаляются каскадом (`ON DELETE CASCADE`). Файл фотографии удаляется из `web/uploads/posts`, если путь поста начинается с `/uploads/posts/`.*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| `id` — целое число | — | — |

**Пример ответа** — `200 OK`

```json
{
  "message": "Post deleted",
  "deleted_post": {
    "id": 43,
    "title": "Закат над морем",
    "description": "Вечерний снимок с пляжа",
    "user_id": 7,
    "user": { "id": 7, "username": "belchenko" },
    "photo": "/uploads/posts/post_20261208_130601_bFSFBbbYWP.jpg",
    "created_at": "2026-12-08T13:06:01+00:00",
    "categories": [
      { "id": 1, "name": "TOWN" },
      { "id": 3, "name": "DAWN" }
    ]
  }
}
```

*`deleted_post` — снимок удалённого поста в формате `GET /api/posts/{id}`.*

**Ошибки**

| Код | Условие |
|---|---|
| `401` | нет cookie и заголовка `Authorization`; токен невалиден или просрочен |
| `403` | пользователь не автор поста и не `ADMIN` — `Forbidden`, ошибка в `errors.post` |
| `404` | пост не найден — `Post not found` |
| `404` | `{id}` не число — route-style `DELETE /api/posts/abc is not found` |
| `500` | ошибка БД — `Unable to delete post` |

---

# Категории

## `GET /api/categories`

*Публичный справочник категорий, отсортирован по `name` (при равенстве — по `id`).*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| — | — | — |

**Пример ответа**
```json
[
  { "id": 3, "name": "DAWN" },
  { "id": 5, "name": "NATURE" },
  { "id": 2, "name": "NIGHT" },
  { "id": 4, "name": "PEOPLE" },
  { "id": 1, "name": "TOWN" }
]
```

**Ошибки**

| Код | Условие |
|---|---|
| `500` | ошибка БД |

---

## `GET /api/categories/{id}`

*Одна категория. Публичный.*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| `id` — целое число | — | — |

**Пример ответа**
```json
{ "id": 3, "name": "DAWN" }
```

**Ошибки**

| Код | Условие |
|---|---|
| `404` | категория не найдена — `Category not found` |
| `404` | `{id}` не число — route-style `GET /api/categories/abc is not found` |
| `500` | ошибка БД |

---

## `POST /api/categories`

*Создаёт категорию. Только `ADMIN`.*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| — | — | `name` — строка, обязательная, до 255 символов, уникальная |

**Пример запроса**
```json
{ "name": "ARCHITECTURE" }
```

**Пример ответа** — `201 Created`
```json
{
  "message": "Category created",
  "category": { "id": 6, "name": "ARCHITECTURE" }
}
```

**Ошибки**

| Код | Условие |
|---|---|
| `401` | нет cookie и заголовка `Authorization`; токен невалиден или просрочен |
| `403` | у пользователя нет роли `ADMIN` — `Forbidden` |
| `422` | `name` отсутствует, пустое, длиннее 255 символов или уже занято — `Validation error`, ошибки в `errors.name` |
| `500` | ошибка БД |

---

## `PATCH /api/categories/{id}`

*Переименовывает категорию. Только `ADMIN`.*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| `id` — целое число | — | `name` — строка, обязательная, до 255 символов, уникальная |

**Пример запроса**
```json
{ "name": "URBAN" }
```

**Пример ответа** — `200 OK`
```json
{
  "message": "Category updated",
  "category": { "id": 1, "name": "URBAN" }
}
```

**Ошибки**

| Код | Условие |
|---|---|
| `401` | нет cookie и заголовка `Authorization`; токен невалиден или просрочен |
| `403` | у пользователя нет роли `ADMIN` — `Forbidden` |
| `404` | категория не найдена — `Category not found` |
| `404` | `{id}` не число — route-style `PATCH /api/categories/abc is not found` |
| `422` | `name` отсутствует, пустое, длиннее 255 символов или уже занято — `Validation error`, ошибки в `errors.name` |
| `500` | ошибка БД |

---

## `DELETE /api/categories/{id}`

*Удаляет категорию. Только `ADMIN`.*

*Связи `post_category` удаляются каскадом (`ON DELETE CASCADE`), сами посты остаются — они просто перестают быть привязанными к этой категории.*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| `id` — целое число | — | — |

**Пример ответа** — `200 OK`
```json
{ "message": "Category deleted" }
```

**Ошибки**

| Код | Условие |
|---|---|
| `401` | нет cookie и заголовка `Authorization`; токен невалиден или просрочен |
| `403` | у пользователя нет роли `ADMIN` — `Forbidden` |
| `404` | категория не найдена — `Category not found` |
| `404` | `{id}` не число — route-style `DELETE /api/categories/abc is not found` |
| `500` | ошибка БД |

---

# Заявки

*Заявка на роль `CREATOR`. Статусы: `AWAITING` (на рассмотрении), `APPROVED` (одобрена), `REJECTED` (отклонена).*

## `POST /api/requests`

*Подаёт заявку от имени текущего пользователя. Требует авторизации; тело запроса пустое. Новая заявка получает статус `AWAITING`. Повторная подача после отказа (`REJECTED`) разрешена.*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| — | — | — |

*`userId` берётся из токена и в теле не передаётся.*

**Пример ответа** — `201 Created`
```json
{
  "message": "Request created",
  "request": {
    "id": 2,
    "user_id": 3,
    "status": "AWAITING",
    "created_at": "2026-12-08T11:17:19+00:00"
  }
}
```

*`created_at` — ISO 8601 (UTC).*

**Ошибки**

| Код | Условие |
|---|---|
| `401` | нет cookie и заголовка `Authorization`; токен невалиден или просрочен |
| `409` | у пользователя уже есть роль `CREATOR` или `ADMIN` — `Role CREATOR is already assigned` |
| `409` | уже есть заявка в статусе `AWAITING` — `Request is already awaiting review` |
| `500` | ошибка записи в БД |

---

## `GET /api/requests`

*Список заявок с данными пользователя. Только `ADMIN`. Новые сверху (`createdAt DESC, id DESC`). Пагинации нет.*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| — | `status` — необязательный: `AWAITING`, `APPROVED` или `REJECTED` (регистр не важен) | — |

**Пример ответа**
```json
[
  {
    "id": 2,
    "user_id": 3,
    "user": {
      "id": 3,
      "username": "oc_probe_iwr_1796627346",
      "email": "oc_probe_iwr_1796627346@example.com"
    },
    "status": "AWAITING",
    "created_at": "2026-12-08T11:17:19+00:00"
  },
  {
    "id": 1,
    "user_id": 6,
    "user": {
      "id": 6,
      "username": "test3",
      "email": "test3@mail.ru"
    },
    "status": "AWAITING",
    "created_at": "2026-12-08T11:16:58+00:00"
  }
]
```

*Без параметра `status` возвращаются заявки во всех статусах. `created_at` — ISO 8601 (UTC).*

**Ошибки**

| Код | Условие |
|---|---|
| `401` | нет cookie и заголовка `Authorization`; токен невалиден или просрочен |
| `403` | у пользователя нет роли `ADMIN` — `Forbidden`, в `errors.role` требуется роль |
| `422` | `status` не из списка — `Status must be one of: AWAITING, APPROVED, REJECTED` |
| `500` | ошибка БД |

---

## `PATCH /api/requests/{id}`

*Модерация заявки. Только `ADMIN`. Переводит заявку из `AWAITING` в `APPROVED` или `REJECTED`. При одобрении пользователю выдаётся роль `CREATOR` (если её ещё нет).*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| `id` — целое число | — | `status` — `APPROVED` или `REJECTED` (регистр не важен) |

**Пример запроса**
```json
{ "status": "APPROVED" }
```

**Пример ответа** — `200 OK`
```json
{
  "message": "Request approved",
  "request": {
    "id": 1,
    "user_id": 6,
    "user": {
      "id": 6,
      "username": "test3",
      "email": "test3@mail.ru"
    },
    "status": "APPROVED",
    "created_at": "2026-12-08T11:16:58+00:00"
  }
}
```

*Для отказа: `{ "status": "REJECTED" }` и `"message": "Request rejected"`. Роль при этом не выдаётся, заявка остаётся в истории — пользователь может подать новую.*

**Ошибки**

| Код | Условие |
|---|---|
| `401` | нет cookie и заголовка `Authorization`; токен невалиден или просрочен |
| `403` | у пользователя нет роли `ADMIN` — `Forbidden` |
| `404` | заявка не найдена — `Request not found` |
| `404` | `{id}` не число — route-style `PATCH /api/requests/abc is not found` |
| `409` | заявка уже обработана (статус не `AWAITING`) — `Request has already been processed` |
| `422` | `status` отсутствует или не `APPROVED`/`REJECTED` — `Status must be one of: APPROVED, REJECTED` |
| `500` | не настроена роль `CREATOR` или ошибка записи в БД |

---

# Пользователи

## `GET /api/users`

*Список всех пользователей с ролями. Только `ADMIN`.*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| — | — | — |

**Пример ответа** — `200 OK`
```json
[
  {
    "id": 7,
    "username": "belchenko",
    "email": "belchenko@example.com",
    "roles": ["ADMIN", "USER"],
    "created_at": "2026-12-01T09:00:00+00:00"
  },
  {
    "id": 8,
    "username": "photographer",
    "email": "photo@example.com",
    "roles": ["CREATOR"],
    "created_at": "2026-12-05T14:30:00+00:00"
  }
]
```

*`roles` — отсортированный список имён ролей из `user_role`. Пароль и токены не возвращаются.*

**Ошибки**

| Код | Условие |
|---|---|
| `401` | нет cookie и заголовка `Authorization`; токен невалиден или просрочен |
| `403` | у пользователя нет роли `ADMIN` — `Forbidden`, в `errors.role` требуется роль |
| `500` | ошибка БД |

---

## `PATCH /api/users/me`

*Обновляет профиль текущего пользователя. Доступен любому авторизованному пользователю. Роли через этот метод не меняются.*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| — | — | `current_password` — строка, обязательная (текущий пароль) |
| — | — | `username` — строка, опционально, до 255 символов, уникальная |
| — | — | `email` — строка, опционально, валидный email, уникальный |
| — | — | `new_password` — строка, опционально, минимум 6 символов |

*Нужно передать хотя бы одно из полей: `username`, `email`, `new_password`. Если переданное значение совпадает с текущим, оно не считается изменением.*

**Пример запроса**
```json
{
  "current_password": "paSSword123",
  "username": "new_name",
  "email": "new@example.com",
  "new_password": "newPaSSword123"
}
```

**Пример ответа** — `200 OK`
```json
{
  "message": "Profile updated",
  "updated_rows": ["username", "email", "password"],
  "user": {
    "id": 7,
    "username": "new_name",
    "email": "new@example.com",
    "roles": ["ADMIN", "USER"],
    "created_at": "2026-12-01T09:00:00+00:00"
  }
}
```

*`updated_rows` — массив реально изменённых полей: `username`, `email`, `password`.*

**Ошибки**

| Код | Условие |
|---|---|
| `401` | нет cookie и заголовка `Authorization`; токен невалиден или просрочен |
| `422` | `current_password` отсутствует или неверный — ошибка в `errors.current_password` |
| `422` | не передано ни одного изменяемого поля или значения совпадают с текущими — `errors.user` |
| `422` | `username`/`email`/`new_password` не проходят валидацию или `username`/`email` уже заняты |
| `500` | ошибка БД |

---

## `DELETE /api/users/{id}`

*Удаляет пользователя вместе с его постами. Только `ADMIN`.*

*Нельзя удалить собственный аккаунт и другого администратора. Посты, связи `post_category`, заявки, роли и токены удаляются каскадом на уровне БД (`ON DELETE CASCADE` для `post.userId`). Файлы фотографий удаляются из `web/uploads/posts`.*

**Параметры запроса**

| Params | Query | Body |
|---|---|---|
| `id` — целое число | — | — |

**Пример ответа** — `200 OK`
```json
{
  "message": "User deleted",
  "deleted_user": {
    "id": 8,
    "username": "photographer",
    "email": "photo@example.com",
    "roles": ["CREATOR"],
    "created_at": "2026-12-05T14:30:00+00:00"
  },
  "deleted_posts": 3
}
```

*`deleted_posts` — количество постов, удалённых каскадом вместе с пользователем.*

**Ошибки**

| Код | Условие |
|---|---|
| `401` | нет cookie и заголовка `Authorization`; токен невалиден или просрочен |
| `403` | у пользователя нет роли `ADMIN` — `Forbidden` |
| `403` | попытка удалить себя — `Forbidden`, ошибка в `errors.user` |
| `403` | попытка удалить другого `ADMIN` — `Forbidden`, ошибка в `errors.user` |
| `404` | пользователь не найден — `User not found` |
| `404` | `{id}` не число — route-style `DELETE /api/users/abc is not found` |
| `500` | ошибка БД, в том числе если у пользователя есть посты, а каскад в БД не настроен |
