<?php

namespace app\models;

use app\utils\Helpers;
use Override;
use Yii;

/**
 * This is the model class for table "user".
 *
 * @property int $id
 * @property string $username
 * @property string $email
 * @property string $password
 * @property int $isConfirmedEmail
 * @property string $createdAt
 *
 * @property AuthToken[] $authTokens
 * @property Post[] $posts
 * @property Request[] $requests
 * @property UserRole[] $userRoles
 */
class User extends \yii\db\ActiveRecord implements \yii\web\IdentityInterface
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'user';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['isConfirmedEmail'], 'default', 'value' => 0],
            [['username', 'email', 'password'], 'required'],
            [['isConfirmedEmail'], 'integer'],
            [['createdAt'], 'safe'],
            [['username', 'email', 'password'], 'string', 'max' => 255],
            [['username'], 'unique'],
            [['email'], 'unique'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'username' => 'Username',
            'email' => 'Email',
            'password' => 'Password',
            'isConfirmedEmail' => 'Is Confirmed Email',
            'createdAt' => 'Created At',
        ];
    }

    /**
     * Gets query for [[AuthTokens]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAuthTokens()
    {
        return $this->hasMany(AuthToken::class, ['userId' => 'id']);
    }

    /**
     * Gets query for [[Posts]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPosts()
    {
        return $this->hasMany(Post::class, ['userId' => 'id']);
    }

    /**
     * Gets query for [[Requests]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRequests()
    {
        return $this->hasMany(Request::class, ['userId' => 'id']);
    }

    /**
     * Gets query for [[UserRoles]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUserRoles()
    {
        return $this->hasMany(UserRole::class, ['userId' => 'id']);
    }

    //  My edits

    public static function findIdentity($id)
    {
        return static::findOne($id);
    }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        $token = (string) $token;
        if ($token === '') return null;

        $authToken = AuthToken::find()
            ->where(['token' => Helpers::hashToken($token)])
            ->andWhere(['>', 'expiresAt', date('Y-m-d H:i:s')])
            ->one();

        return $authToken ? $authToken->user : null;
    }

    public function getId()
    {
        return (string) $this->id;
    }

    public function getAuthKey()
    {
        return hash_hmac('sha256', (string) $this->id, $this->password);
    }

    public function validateAuthKey($authKey)
    {
        return is_string($authKey)
            && $authKey !== ''
            && hash_equals($this->getAuthKey(), $authKey);
    }

    public static function findByEmail($email)
    {
        return static::findOne(['email' => $email]);
    }

    public function validatePassword($password)
    {
        return Yii::$app->security->validatePassword($password, $this->password);
    }

    private ?array $roleNamesCache = null;

    public function getRoleNames(): array
    {
        if ($this->roleNamesCache !== null) {
            return $this->roleNamesCache;
        }

        if ($this->isNewRecord || $this->id === null) {
            return $this->roleNamesCache = [];
        }

        return $this->roleNamesCache = Role::find()
            ->select('name')
            ->innerJoinWith('userRoles')
            ->where(['user_role.userId' => $this->id])
            ->distinct()
            ->orderBy(['name' => SORT_ASC])
            ->column();
    }

    public function refreshRoles(): void
    {
        $this->roleNamesCache = null;
    }

    public function hasRole(string $role): bool
    {
        if ($this->roleNamesCache !== null) {
            return in_array($role, $this->roleNamesCache, true);
        }

        return in_array($role, $this->getRoleNames(), true);
    }
}
