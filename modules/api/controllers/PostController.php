<?php

namespace app\modules\api\controllers;

use app\models\Post;
use app\modules\api\exceptions\ApiException;

use yii\rest\Controller;

class PostController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        unset($behaviors['contentNegotiator']); // всегда JSON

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

    protected function toIso8601(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $timestamp = strtotime($value);

        return $timestamp === false ? $value : date(DATE_ATOM, $timestamp);
    }
}
