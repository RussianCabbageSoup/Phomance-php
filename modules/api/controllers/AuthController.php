<?php

namespace app\modules\api\controllers;

use app\models\AuthToken;
use app\models\LoginForm;
use app\models\Role;
use app\models\SignupForm;
use app\models\UserRole;
use app\modules\api\components\CookieAuth;
use app\modules\api\exceptions\ApiException;
use app\utils\Helpers;
use Yii;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\HttpBearerAuth;
use yii\rest\Controller;

class AuthController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        unset($behaviors['contentNegotiator']); // всегда JSON, независимо от Accept

        $behaviors['authenticator'] = [
            'class' => CompositeAuth::class,
            'authMethods' => [
                HttpBearerAuth::class,
                CookieAuth::class,
            ],
            'except' => ['register', 'login'],
        ];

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
                'email' => $user->email,
            ]
        ];
    }

    public function actionLogin()
    {
        $form = new LoginForm();
        $form->load(Yii::$app->request->post(), '');

        if (!$form->validate()) {
            $errors = $form->getErrors();
            // неверная пара email/пароль
            if (isset($errors['password'])) {
                throw new ApiException(401, 'Invalid email or password');
            }
            throw new ApiException(422, 'Validation error', $errors);
        }

        /** @var \app\models\User $user */
        $user = $form->getUser();

        $rawToken = Yii::$app->security->generateRandomString(48);
        $expiresTs = time() + 30 * 24 * 3600; // 30 дней
        $expiresAt = date('Y-m-d H:i:s', $expiresTs);

        $authToken = new AuthToken();
        $authToken->userId = $user->id;
        $authToken->token = Helpers::hashToken($rawToken);
        $authToken->expiresAt = $expiresAt;

        if (!$authToken->save()) {
            throw new ApiException(500, 'Unable to create auth token', $authToken->getErrors());
        }

        Yii::$app->response->cookies->add(new \yii\web\Cookie([
            'name' => 'auth_token',
            'value' => $rawToken,
            'expire' => $expiresTs,
            'path' => '/',
            'httpOnly' => true,
            'secure' => false, // включить, когда поддомен получит HTTPS
            'sameSite' => \yii\web\Cookie::SAME_SITE_LAX,
        ]));

        Yii::$app->response->setStatusCode(201);
        return [
            'token' => $rawToken,
            'expiresAt' => $expiresAt,
            'user' => [
                'id' => (int) $user->id,
                'username' => $user->username,
                'email' => $user->email,
            ],
        ];
    }

    public function actionLogout()
    {
        $token = Yii::$app->request->cookies->getValue('auth_token');

        if ($token === null) {
            $header = (string) Yii::$app->request->getHeaders()->get('Authorization', '');
            if (preg_match('/^Bearer\s+(.+)$/i', $header, $m)) {
                $token = trim($m[1]);
            }
        }

        if (is_string($token) && $token !== '') {
            AuthToken::deleteAll(['token' => Helpers::hashToken($token)]);
        }

        Yii::$app->response->cookies->remove('auth_token');
        Yii::$app->response->setStatusCode(204);
        return null;
    }
}
