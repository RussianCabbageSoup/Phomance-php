# Postman collection

Коллекция всех методов Phomance API и окружение для Postman.

## Импорт

1. Откройте Postman → **Import**.
2. Импортируйте:
   - `postman/Phomance.postman_collection.json`
   - `postman/Phomance.local.postman_environment.json`
3. Выберите окружение **Phomance Local** в правом верхнем углу.
4. Заполните `adminEmail` и `adminPassword` в окружении, если хотите выполнять admin-методы.

Пароли и токены в репозиторий не добавляются. Значения `adminPassword` и `token` пустые.

## Переменные

| Переменная | Назначение |
|---|---|
| `baseUrl` | Базовый URL API. По умолчанию прод. |
| `token` | Bearer-токен. Заполняется запросами `Login user` / `Login admin`. |
| `userId` | id текущего пользователя после login/register. |
| `postId` | id для `Get post`. По умолчанию `7` (текущий тестовый пост). |
| `createdPostId` | id поста, созданного через `Create post`. Используется в update/delete. |
| `categoryId` | id существующей категории для создания поста. По умолчанию `1`. |
| `createdCategoryId` | id категории, созданной через `Create category`. Используется в update/delete. |
| `requestId` | id заявки, созданной через `Create request`. |
| `targetUserId` | id пользователя для `Delete user`. По умолчанию пусто. |
| `userEmail` / `userUsername` / `userPassword` | Данные обычного пользователя. |
| `newPassword` | Новый пароль для `Change my password` (генерируется автоматически). |
| `adminEmail` / `adminPassword` | Данные администратора. |

## Базовый сценарий

1. `Register user` → `Login user`.
2. `Create post` → `Get post` / `Update post (JSON)` / `Update post (replace photo)` / `Delete post`.
3. `Create category` → `Update category` / `Delete category`.
4. `Create request` → `Login admin` → `Approve request` или `Reject request`.
5. `Login admin` → `Get users` → `Delete user` (укажите `targetUserId`).

## Фото для multipart

В запросах `Create post` и `Update post (replace photo)` используется файл:

```
postman/fixtures/test.png
```

Если после импорта Postman не нашёл файл, откройте запрос → **Body** → **form-data** → поле `photo` → выберите `postman/fixtures/test.png` вручную.

## Безопасность

- `Delete post` использует `createdPostId`, а не произвольный `postId`.
- `Delete category` использует `createdCategoryId`.
- `Delete user` использует `targetUserId`.
- Пока эти переменные пусты, destructive-запросы не удалят существующие данные.
