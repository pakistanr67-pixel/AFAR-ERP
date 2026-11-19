<?php

namespace App\Models;

use App\Core\Database;
use PDO;

abstract class BaseModel
{
    protected function db(): PDO
    {
        return Database::connection();
    }
}
