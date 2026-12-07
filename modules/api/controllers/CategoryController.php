<?php

namespace app\modules\api\controllers;

use app\models\Category;
use app\modules\api\exceptions\ApiException;
use yii\rest\Controller;

class CategoryController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        unset($behaviors['contentNegotiator']); // всегда JSON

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

    protected function serializeCategory(Category $category): array
    {
        return [
            'id' => (int) $category->id,
            'name' => $category->name,
        ];
    }
}