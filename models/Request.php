<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "request".
 *
 * @property int $id
 * @property int $userId
 * @property string $createdAt
 * @property string $status
 *
 * @property User $user
 */
class Request extends \yii\db\ActiveRecord
{
    public const STATUS_AWAITING = 'AWAITING';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_REJECTED = 'REJECTED';

    public const STATUSES = [
        self::STATUS_AWAITING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
    ];

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'request';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['status'], 'default', 'value' => self::STATUS_AWAITING],
            [['userId'], 'required'],
            [['userId'], 'integer'],
            [['createdAt'], 'safe'],
            [['status'], 'string'],
            [['status'], 'in', 'range' => self::STATUSES],
            [['userId'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['userId' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'userId' => 'User ID',
            'createdAt' => 'Created At',
            'status' => 'Status',
        ];
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'userId']);
    }

    public function isAwaiting(): bool
    {
        return $this->status === self::STATUS_AWAITING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }
}
