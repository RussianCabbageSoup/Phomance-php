<?php

namespace app\modules\api\components;

use yii\filters\auth\AuthMethod;

class CookieAuth extends AuthMethod
{
    public $cookieName = 'auth_token';

    public function authenticate($user, $request, $response)
    {
        $token = $request->cookies->getValue($this->cookieName);

        if (is_string($token) && $token !== '') {
            return $user->loginByAccessToken($token, static::class);
        }

        return null;
    }
}
