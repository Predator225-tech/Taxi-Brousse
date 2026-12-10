<?php
    declare(strict_types=1);
    namespace App\Model;

    use flight\ActiveRecord;

    class User extends ActiveRecord{
        public function __construct($databaseConnection){
            parent::__construct($databaseConnection, 'users');
        }

    }