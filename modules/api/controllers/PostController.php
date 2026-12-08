<?php

namespace app\modules\api\controllers;

use app\models\Category;
use app\models\Post;
use app\models\PostCategory;
use app\models\Role;
use app\modules\api\components\CookieAuth;
use app\modules\api\components\RoleGuardTrait;
use app\modules\api\exceptions\ApiException;
use Yii;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\HttpBearerAuth;
use yii\rest\Controller;
use yii\web\UploadedFile;

class PostController extends Controller
{
    use RoleGuardTrait;
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        unset($behaviors['contentNegotiator']);

        $behaviors['authenticator'] = [
            'class' => CompositeAuth::class,
            'authMethods' => [HttpBearerAuth::class, CookieAuth::class],
            'except' => ['index', 'view'],
        ];

        return $behaviors;
    }

    public function actionIndex()
    {
        $posts = Post::find()
            ->with(['user', 'postCategories.category'])
            ->orderBy(['createdAt' => SORT_DESC, 'id' => SORT_DESC])
            ->all();

        return array_map(fn(Post $post) => $this->serializePost($post), $posts);
    }


    public function actionView($id)
    {
        $post = Post::find()
            ->where(['id' => (int) $id])
            ->with(['user', 'postCategories.category'])
            ->one();

        if ($post === null) {
            throw new ApiException(404, 'Post not found');
        }

        return $this->serializePost($post);
    }

    protected function serializePost(Post $post): array
    {
        $categories = [];
        foreach ($post->postCategories as $postCategory) {
            if ($postCategory->category !== null) {
                $categories[] = [
                    'id' => (int) $postCategory->category->id,
                    'name' => $postCategory->category->name,
                ];
            }
        }

        return [
            'id' => (int) $post->id,
            'title' => $post->title,
            'description' => $post->description,
            'user_id' => (int) $post->userId,
            'user' => $post->user === null ? null : [
                'id' => (int) $post->user->id,
                'username' => $post->user->username,
            ],
            'photo' => $post->path,
            'created_at' => $this->toIso8601($post->createdAt),
            'categories' => $categories,
        ];
    }

    public function actionCreate()
    {
        $user = $this->requireAnyRole(Role::CREATOR, Role::ADMIN);

        $title = $this->readString('title');
        $description = $this->readString('description');
        $categoryIds = $this->readCategoryIds();
        $photo = UploadedFile::getInstanceByName('photo');

        $errors = [];
        if ($title === null || $title === '') {
            $errors['title'] = ['Title cannot be blank.'];
        } elseif (mb_strlen($title) > 255) {
            $errors['title'] = ['Title should contain at most 255 characters.'];
        }

        if ($description === null || $description === '') {
            $errors['description'] = ['Description cannot be blank.'];
        }

        if ($photo === null) {
            $errors['photo'] = ['Photo is required.'];
        } else {
            $photoError = $this->validatePhoto($photo);
            if ($photoError !== null) {
                $errors['photo'] = [$photoError];
            }
        }

        if (empty($categoryIds)) {
            $errors['category_ids'] = ['At least one category is required.'];
        } else {
            $existingIds = array_map('intval', Category::find()
                ->select('id')
                ->where(['id' => $categoryIds])
                ->column());
            $missing = array_values(array_diff($categoryIds, $existingIds));
            if (!empty($missing)) {
                $errors['category_ids'] = ['Unknown category id(s): ' . implode(', ', $missing) . '.'];
            }
        }

        if (!empty($errors)) {
            throw new ApiException(422, 'Validation error', $errors);
        }

        $uploadDir = Yii::getAlias('@webroot/uploads/posts');
        if (!is_dir($uploadDir)) {
            throw new ApiException(500, 'Upload directory is not configured');
        }

        $extension = strtolower((string) $photo->extension);
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        $fileName = $this->makeFileName($extension !== '' ? $extension : 'jpg');
        $filePath = $uploadDir . DIRECTORY_SEPARATOR . $fileName;
        $publicPath = '/uploads/posts/' . $fileName;

        if (!$photo->saveAs($filePath, false)) {
            throw new ApiException(500, 'Unable to save uploaded photo');
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $post = new Post();
            $post->userId = (int) $user->id;
            $post->title = $title;
            $post->description = $description;
            $post->path = $publicPath;
            $post->createdAt = date('Y-m-d H:i:s');

            if (!$post->save()) {
                throw new ApiException(422, 'Validation error', $post->getErrors());
            }

            foreach ($categoryIds as $categoryId) {
                $link = new PostCategory();
                $link->postId = (int) $post->id;
                $link->categoryId = (int) $categoryId;
                if (!$link->save()) {
                    throw new ApiException(500, 'Unable to attach category', $link->getErrors());
                }
            }

            $transaction->commit();
        } catch (\Throwable $e) {
            if ($transaction->getIsActive()) {
                $transaction->rollBack();
            }
            if (is_file($filePath)) {
                @unlink($filePath);
            }
            throw $e;
        }

        $post = Post::find()
            ->where(['id' => (int) $post->id])
            ->with(['user', 'postCategories.category'])
            ->one();

        Yii::$app->response->setStatusCode(201);

        return [
            'message' => 'Post created',
            'post' => $this->serializePost($post),
        ];
    }

    public function actionDelete($id)
    {
        $user = $this->currentUser();

        $post = Post::find()
            ->where(['id' => (int) $id])
            ->with(['user', 'postCategories.category'])
            ->one();

        if ($post === null) {
            throw new ApiException(404, 'Post not found');
        }

        if (!$user->hasRole(Role::ADMIN) && (int) $post->userId !== (int) $user->id) {
            throw new ApiException(403, 'Forbidden', [
                'post' => ['You can delete only your own posts.'],
            ]);
        }

        $deletedPost = $this->serializePost($post);
        $filePath = $this->resolvePhotoFilePath($post->path);

        if (!$post->delete()) {
            throw new ApiException(500, 'Unable to delete post', $post->getErrors());
        }

        if ($filePath !== null && is_file($filePath)) {
            @unlink($filePath);
        }

        return [
            'message' => 'Post deleted',
            'deleted_post' => $deletedPost,
        ];
    }

    protected function resolvePhotoFilePath(?string $publicPath): ?string
    {
        if (!is_string($publicPath) || $publicPath === '') {
            return null;
        }

        $normalized = '/' . ltrim(str_replace('\\', '/', $publicPath), '/');
        if (strpos($normalized, '/uploads/posts/') !== 0) {
            return null;
        }

        $fileName = basename($normalized);
        if ($fileName === '' || $fileName === '.' || $fileName === '..') {
            return null;
        }

        return Yii::getAlias('@webroot/uploads/posts') . DIRECTORY_SEPARATOR . $fileName;
    }

    protected function toIso8601(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $timestamp = strtotime($value);

        return $timestamp === false ? $value : date(DATE_ATOM, $timestamp);
    }

    protected function readString(string $name): ?string
    {
        $value = Yii::$app->request->post($name, null);
        return is_string($value) ? trim($value) : null;
    }

    protected function readCategoryIds(): array
    {
        $raw = Yii::$app->request->post('category_ids', null);

        $items = [];
        if (is_array($raw)) {
            $items = $raw;
        } elseif (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return [];
            }
            $decoded = json_decode($trimmed, true);
            $items = is_array($decoded) ? $decoded : array_map('trim', explode(',', $trimmed));
        } else {
            return [];
        }

        $ids = [];
        foreach ($items as $item) {
            if (is_int($item) || (is_string($item) && preg_match('/^\d+$/', $item))) {
                $id = (int) $item;
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
        }

        $ids = array_values(array_unique($ids));
        sort($ids);
        return $ids;
    }

    protected function validatePhoto(UploadedFile $photo): ?string
    {
        if ($photo->error !== UPLOAD_ERR_OK) {
            return 'Photo upload failed.';
        }

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        $extension = strtolower((string) $photo->extension);
        if ($extension === '' || !in_array($extension, $allowedExtensions, true)) {
            return 'Photo must be a jpg, png, or webp image.';
        }

        if ((int) $photo->size > 10 * 1024 * 1024) {
            return 'Photo size must not exceed 10 MB.';
        }

        if (function_exists('finfo_open') && is_string($photo->tempName) && is_file($photo->tempName)) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_file($finfo, $photo->tempName);
                finfo_close($finfo);
                if (is_string($mime) && $mime !== '' && !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    return 'Photo must be a jpg, png, or webp image.';
                }
            }
        }

        return null;
    }

    protected function makeFileName(string $extension): string
    {
        $safe = preg_replace('/[^a-z0-9]/', '', strtolower($extension)) ?: 'jpg';
        return 'post_' . date('Ymd_His') . '_' . Yii::$app->security->generateRandomString(10) . '.' . $safe;
    }
}
