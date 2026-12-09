<?php

namespace app\modules\api\controllers;

use app\models\Post;
use app\models\Role;
use app\models\User;
use app\modules\api\components\CookieAuth;
use app\modules\api\components\RoleGuardTrait;
use app\modules\api\exceptions\ApiException;
use app\utils\Helpers;
use Yii;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\HttpBearerAuth;
use yii\rest\Controller;

class UserController extends Controller
{
    use RoleGuardTrait;

    public function behaviors()
    {
        $behaviors = parent::behaviors();
        unset($behaviors['contentNegotiator']); // всегда JSON

        $behaviors['authenticator'] = [
            'class' => CompositeAuth::class,
            'authMethods' => [HttpBearerAuth::class, CookieAuth::class],
        ];

        return $behaviors;
    }

    public function actionIndex()
    {
        $this->requireAnyRole(Role::ADMIN);

        $users = User::find()
            ->orderBy(['id' => SORT_ASC])
            ->all();

        return array_map(fn (User $user) => $this->serializeUser($user), $users);
    }

    public function actionUpdate()
    {
        $user = $this->currentUser();
        $body = Yii::$app->request->getBodyParams();
        if (!is_array($body)) {
            $body = [];
        }

        $errors = [];

        $currentPassword = $this->readBodyString($body, 'current_password');
        if ($currentPassword === null || $currentPassword === '') {
            $errors['current_password'] = ['Current password is required.'];
        } elseif (!$user->validatePassword($currentPassword)) {
            $errors['current_password'] = ['Current password is incorrect.'];
        }

        $updatedRows = [];

        if (array_key_exists('username', $body)) {
            $username = $this->readBodyString($body, 'username');
            if ($username === null || $username === '') {
                $errors['username'] = ['Username cannot be blank.'];
            } elseif (mb_strlen($username) > 255) {
                $errors['username'] = ['Username should contain at most 255 characters.'];
            } elseif ($username !== (string) $user->username) {
                $user->username = $username;
                $updatedRows[] = 'username';
            }
        }

        if (array_key_exists('email', $body)) {
            $email = $this->readBodyString($body, 'email');
            if ($email === null || $email === '') {
                $errors['email'] = ['Email cannot be blank.'];
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = ['Email is not a valid email address.'];
            } elseif (mb_strlen($email) > 255) {
                $errors['email'] = ['Email should contain at most 255 characters.'];
            } elseif (mb_strtolower($email) !== mb_strtolower((string) $user->email)) {
                $user->email = $email;
                $updatedRows[] = 'email';
            }
        }

        if (array_key_exists('new_password', $body)) {
            $newPassword = $this->readBodyString($body, 'new_password');
            if ($newPassword === null || $newPassword === '') {
                $errors['new_password'] = ['New password cannot be blank.'];
            } elseif (strlen($newPassword) < 6) {
                $errors['new_password'] = ['New password should contain at least 6 characters.'];
            } elseif (!$user->validatePassword($newPassword)) {
                $user->password = Yii::$app->security->generatePasswordHash($newPassword);
                $updatedRows[] = 'password';
            }
        }

        $hasUpdates = array_key_exists('username', $body)
            || array_key_exists('email', $body)
            || array_key_exists('new_password', $body);
        if (empty($errors) && (!$hasUpdates || empty($updatedRows))) {
            $errors['user'] = ['At least one field must be changed: username, email, new_password.'];
        }

        if (!empty($errors)) {
            throw new ApiException(422, 'Validation error', $errors);
        }

        if (!$user->save()) {
            throw new ApiException(422, 'Validation error', $user->getErrors());
        }

        $user->refreshRoles();

        return [
            'message' => 'Profile updated',
            'updated_rows' => $updatedRows,
            'user' => $this->serializeUser($user),
        ];
    }

    public function actionDelete($id)
    {
        $current = $this->requireAnyRole(Role::ADMIN);

        $user = User::findOne((int) $id);

        if ($user === null) {
            throw new ApiException(404, 'User not found');
        }

        if ((int) $user->id === (int) $current->id) {
            throw new ApiException(403, 'Forbidden', [
                'user' => ['You cannot delete your own account.'],
            ]);
        }

        if ($user->hasRole(Role::ADMIN)) {
            throw new ApiException(403, 'Forbidden', [
                'user' => ['You cannot delete another administrator.'],
            ]);
        }

        $deletedUser = $this->serializeUser($user);

        $photoPaths = Post::find()
            ->select('path')
            ->where(['userId' => (int) $user->id])
            ->column();
        $deletedPosts = count($photoPaths);

        // Посты и связи удаляются каскадом на уровне БД (ON DELETE CASCADE).
        if (!$user->delete()) {
            throw new ApiException(500, 'Unable to delete user', $user->getErrors());
        }

        foreach ($photoPaths as $path) {
            $filePath = Helpers::resolvePublicFilePath(is_string($path) ? $path : null);
            if ($filePath !== null && is_file($filePath)) {
                @unlink($filePath);
            }
        }

        return [
            'message' => 'User deleted',
            'deleted_user' => $deletedUser,
            'deleted_posts' => $deletedPosts,
        ];
    }

    protected function serializeUser(User $user): array
    {
        return [
            'id' => (int) $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'roles' => $user->getRoleNames(),
            'created_at' => $this->toIso8601($user->createdAt),
        ];
    }

    protected function readBodyString(array $body, string $name): ?string
    {
        if (!array_key_exists($name, $body) || !is_string($body[$name])) {
            return null;
        }

        return trim($body[$name]);
    }

    protected function toIso8601(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $timestamp = strtotime($value);

        return $timestamp === false ? $value : date(DATE_ATOM, $timestamp);
    }
}
