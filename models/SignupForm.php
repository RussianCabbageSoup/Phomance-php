<?php

namespace app\models;

use Yii;
use yii\base\Model;

class SignupForm extends Model
{
    public $username;
    public $email;
    public $password;

    public function rules()
    {
        return [
            [['username', 'email', 'password'], 'required'],
            ['username', 'trim'],
            ['username', 'string', 'max' => 255],
            ['username', 'unique', 'targetClass' => User::class],
            ['email', 'trim'],
            ['email', 'email'],
            ['email', 'unique', 'targetClass' => User::class],
            ['password', 'string', 'min' => 6],
        ];
    }

    public function signup()
    {
        if (!$this->validate()) {
            return null;
        }

        $user = new User();
        $user->username = $this->username;
        $user->email = $this->email;
        $user->password = Yii::$app->security->generatePasswordHash($this->password);
        $user->isConfirmedEmail = 0;

        if (!$user->save()) {
            $this->addErrors($user->getErrors());
            return null;
        }

        return $user;
    }
}
