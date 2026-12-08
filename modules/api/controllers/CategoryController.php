<?php

namespace app\modules\api\controllers;

use app\models\Category;
use app\models\Role;
use app\modules\api\components\CookieAuth;
use app\modules\api\components\RoleGuardTrait;
use app\modules\api\exceptions\ApiException;
use Yii;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\HttpBearerAuth;
use yii\rest\Controller;

class CategoryController extends Controller
{
    use RoleGuardTrait;

    public function behaviors()
    {
        $behaviors = parent::behaviors();
        unset($behaviors['contentNegotiator']); // всегда JSON

        $behaviors['authenticator'] = [
            'class' => CompositeAuth::class,
            'authMethods' => [HttpBearerAuth::class, CookieAuth::class],
            'except' => ['index', 'view'],
        ];

        return $behaviors;
    }

    public function actionIndex()
    {
        $categories = Category::find()
            ->orderBy(['name' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        return array_map(fn (Category $category) => $this->serializeCategory($category), $categories);
    }

    public function actionView($id)
    {
        $category = Category::findOne((int) $id);

        if ($category === null) {
            throw new ApiException(404, 'Category not found');
        }

        return $this->serializeCategory($category);
    }

    public function actionCreate()
    {
        $this->requireAnyRole(Role::ADMIN);

        $category = new Category();
        $category->name = $this->readName();

        if (!$category->save()) {
            throw new ApiException(422, 'Validation error', $category->getErrors());
        }

        Yii::$app->response->setStatusCode(201);

        return [
            'message' => 'Category created',
            'category' => $this->serializeCategory($category),
        ];
    }

    public function actionUpdate($id)
    {
        $this->requireAnyRole(Role::ADMIN);

        $category = Category::findOne((int) $id);

        if ($category === null) {
            throw new ApiException(404, 'Category not found');
        }

        $category->name = $this->readName();

        if (!$category->save()) {
            throw new ApiException(422, 'Validation error', $category->getErrors());
        }

        return [
            'message' => 'Category updated',
            'category' => $this->serializeCategory($category),
        ];
    }

    public function actionDelete($id)
    {
        $this->requireAnyRole(Role::ADMIN);

        $category = Category::findOne((int) $id);

        if ($category === null) {
            throw new ApiException(404, 'Category not found');
        }

        if (!$category->delete()) {
            throw new ApiException(500, 'Unable to delete category', $category->getErrors());
        }

        return ['message' => 'Category deleted'];
    }

    /**
     * Берёт `name` из тела запроса, обрезая пробелы.
     * Возвращает null, если поле отсутствует или не является строкой.
     */
    protected function readName(): ?string
    {
        $body = Yii::$app->request->getBodyParams();

        if (is_array($body) && isset($body['name']) && is_string($body['name'])) {
            return trim($body['name']);
        }

        return null;
    }

    protected function serializeCategory(Category $category): array
    {
        return [
            'id' => (int) $category->id,
            'name' => $category->name,
        ];
    }
}
