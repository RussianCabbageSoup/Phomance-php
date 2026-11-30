<?php

namespace app\modules\api\controllers;

use yii\rest\Controller;

class HealthController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        unset($behaviors['contentNegotiator']); // всегда JSON, независимо от Accept
        return $behaviors;
    }

    public function actionIndex(): array
    {
        return ['message' => 'OK'];
    }
}
