<?php

namespace app\commands;

use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Проверка подключения к базе данных.
 *
 * Запуск: php yii db
 */
class DbController extends Controller
{
    /**
     * Открывает соединение из config/db.php и печатает параметры сервера.
     * @return int Exit code
     */
    public function actionIndex()
    {
        $db = $this->module->get('db');

        try {
            $db->open();
        } catch (\Throwable $e) {
            $this->stderr("FAIL: " . $e->getMessage() . "\n");
            $this->stderr("DSN: {$db->dsn}\n");
            return ExitCode::UNAVAILABLE;
        }

        $this->stdout("CONNECT OK\n");
        $this->stdout("DSN      : {$db->dsn}\n");
        $this->stdout("user     : {$db->username}\n");
        $this->stdout("server   : " . $db->getServerVersion() . "\n");
        $this->stdout("database : " . $db->createCommand('SELECT DATABASE()')->queryScalar() . "\n");
        $this->stdout("tables   : " . $db->createCommand(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()'
        )->queryScalar() . "\n");

        return ExitCode::OK;
    }
}
