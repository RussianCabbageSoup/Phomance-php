<?php

namespace app\modules\api\controllers;

use app\models\Request;
use app\models\Role;
use app\models\UserRole;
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

    public function actionUpdate($id)
    {
        $this->requireAnyRole(Role::ADMIN);

        $request = Request::find()
            ->where(['id' => (int) $id])
            ->with('user')
            ->one();

        if ($request === null) {
            throw new ApiException(404, 'Request not found');
        }

        $body = Yii::$app->request->getBodyParams();
        $status = '';

        if (is_array($body) && isset($body['status']) && is_string($body['status'])) {
            $status = strtoupper(trim($body['status']));
        }

        if (!in_array($status, [Request::STATUS_APPROVED, Request::STATUS_REJECTED], true)) {
            throw new ApiException(422, 'Validation error', [
                'status' => ['Status must be one of: ' . Request::STATUS_APPROVED . ', ' . Request::STATUS_REJECTED],
            ]);
        }

        if (!$request->isAwaiting()) {
            throw new ApiException(409, 'Request has already been processed');
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $updated = Request::updateAll(
                ['status' => $status],
                ['id' => (int) $request->id, 'status' => Request::STATUS_AWAITING]
            );

            if ($updated === 0) {
                throw new ApiException(409, 'Request has already been processed');
            }

            if ($status === Request::STATUS_APPROVED) {
                $role = Role::findOne(['name' => Role::CREATOR]);

                if ($role === null) {
                    throw new ApiException(500, 'Role "CREATOR" is not configured');
                }

                $alreadyAssigned = UserRole::find()
                    ->where(['userId' => (int) $request->userId, 'roleId' => (int) $role->id])
                    ->exists();

                if (!$alreadyAssigned) {
                    $userRole = new UserRole();
                    $userRole->userId = (int) $request->userId;
                    $userRole->roleId = (int) $role->id;

                    if (!$userRole->save()) {
                        throw new ApiException(500, 'Unable to assign role CREATOR', $userRole->getErrors());
                    }
                }
            }

            $transaction->commit();
        } catch (\Throwable $e) {
            if ($transaction->getIsActive()) {
                $transaction->rollBack();
            }
            throw $e;
        }

        $request->refresh();

        return [
            'message' => $status === Request::STATUS_APPROVED ? 'Request approved' : 'Request rejected',
            'request' => $this->serializeRequest($request),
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
