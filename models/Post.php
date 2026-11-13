<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "post".
 *
 * @property int $id
 * @property int $userId
 * @property string|null $path
 * @property string $title
 * @property string|null $description
 * @property string $createdAt
 *
 * @property PostCategory[] $postCategories
 * @property User $user
 */
class Post extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'post';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['path', 'description'], 'default', 'value' => null],
            [['userId', 'title'], 'required'],
            [['userId'], 'integer'],
            [['description'], 'string'],
            [['createdAt'], 'safe'],
            [['path', 'title'], 'string', 'max' => 255],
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
            'path' => 'Path',
            'title' => 'Title',
            'description' => 'Description',
            'createdAt' => 'Created At',
        ];
    }

    /**
     * Gets query for [[PostCategories]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPostCategories()
    {
        return $this->hasMany(PostCategory::class, ['postId' => 'id']);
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

}
