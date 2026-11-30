<?php

namespace app\modules\api\exceptions;

use yii\web\HttpException;

class ApiException extends HttpException
{
    public array $errors;

    public function __construct(int $status, string $message, array $errors = [], $previous = null)
    {
        $this->errors = $errors;
        parent::__construct($status, $message, 0, $previous);
    }
}