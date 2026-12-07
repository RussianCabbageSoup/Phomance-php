<?php

namespace app\modules\api\controllers;

use app\models\Role;
use app\models\SignupForm;
use app\models\UserRole;
use app\modules\api\exceptions\ApiException;
use Yii;
use yii\rest\Controller;

class AuthController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        unset($behaviors['contentNegotiator']); // всегда JSON, независимо от Accept
        return $behaviors;
    }

    public function actionRegister()
    {
        $form = new SignupForm();
        $form->load(Yii::$app->request->post(), '');

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $user = $form->signup();
            if ($user === null) {
                throw new ApiException(422, 'Validation error', $form->getErrors());
            }

            $role = Role::findOne(['name' => Role::USER]);
            if ($role === null) {
                throw new ApiException(500, 'Default role "USER" is not configured');
            }

            $userRole = new UserRole();
            $userRole->userId = $user->id;
            $userRole->roleId = $role->id;
            if (!$userRole->save()) {
                throw new ApiException(500, 'Unable to assign default role', $userRole->getErrors());
            }

            $transaction->commit();
        } catch (\Throwable $e) {
            if ($transaction->getIsActive()) {
                $transaction->rollBack();
            }
            throw $e;
        }

        Yii::$app->response->setStatusCode(201);
        return [
            'message' => 'Успешная регистрация',
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'email'=> $user->email,
            ]
        ];
    }
}
