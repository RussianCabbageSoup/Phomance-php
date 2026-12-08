<?php

namespace app\modules\api\controllers;

use app\models\Request;
use app\models\Role;
use app\modules\api\components\CookieAuth;
use app\modules\api\components\RoleGuardTrait;
use app\modules\api\exceptions\ApiException;
use Yii;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\HttpBearerAuth;
use yii\rest\Controller;

class RequestController extends Controller
{
    use RoleGuardTrait;

    public function behaviors()
    {
        $behaviors = parent::behaviors();
        unset($behaviors['contentNegotiator']);

        $behaviors['authenticator'] = [
            'class' => CompositeAuth::class,
            'authMethods' => [HttpBearerAuth::class, CookieAuth::class],
        ];

        return $behaviors;
    }

    public function actionIndex()
    {
        $this->requireAnyRole(Role::ADMIN);

        $status = Yii::$app->request->get('status');

        if ($status !== null) {
            $status = strtoupper((string) $status);

            if (!in_array($status, Request::STATUSES, true)) {
                throw new ApiException(422, 'Validation error', [
                    'status' => ['Status must be one of: ' . implode(', ', Request::STATUSES)],
                ]);
            }
        }

        $query = Request::find()
            ->with('user')
            ->orderBy(['createdAt' => SORT_DESC, 'id' => SORT_DESC]);

        if ($status !== null) {
            $query->andWhere(['status' => $status]);
        }

        return array_map(
            fn(Request $request) => $this->serializeRequest($request),
            $query->all()
        );
    }

    public function actionCreate()
    {
        $user = $this->currentUser();

        if ($user->hasRole(Role::CREATOR) || $user->hasRole(Role::ADMIN)) {
            throw new ApiException(409, 'Role CREATOR is already assigned');
        }

        $hasPending = Request::find()
            ->where([
                'userId' => $user->id,
                'status' => Request::STATUS_AWAITING,
            ])
            ->exists();

        if ($hasPending) {
            throw new ApiException(409, 'Request is already awaiting review');
        }

        $request = new Request();
        $request->userId = (int) $user->id;
        $request->status = Request::STATUS_AWAITING;
        $request->createdAt = date('Y-m-d H:i:s');

        if (!$request->save()) {
            throw new ApiException(500, 'Unable to create request', $request->getErrors());
        }

        Yii::$app->response->setStatusCode(201);

        return [
            'message' => 'Request created',
            'request' => [
                'id' => (int) $request->id,
                'user_id' => (int) $request->userId,
                'status' => $request->status,
                'created_at' => date(DATE_ATOM, strtotime($request->createdAt)),
            ],
        ];
    }

    protected function serializeRequest(Request $request): array
    {
        return [
            'id' => (int) $request->id,
            'user_id' => (int) $request->userId,
            'user' => $request->user === null ? null : [
                'id' => (int) $request->user->id,
                'username' => $request->user->username,
                'email' => $request->user->email,
            ],
            'status' => $request->status,
            'created_at' => $this->toIso8601($request->createdAt),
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
