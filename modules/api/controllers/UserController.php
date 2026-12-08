<?php

namespace app\modules\api\controllers;

use app\models\Post;
use app\models\Role;
use app\models\User;
use app\modules\api\components\CookieAuth;
use app\modules\api\components\RoleGuardTrait;
use app\modules\api\exceptions\ApiException;
use app\utils\Helpers;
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

    protected function toIso8601(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $timestamp = strtotime($value);

        return $timestamp === false ? $value : date(DATE_ATOM, $timestamp);
    }
}
