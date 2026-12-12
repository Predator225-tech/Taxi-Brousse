<?php
    declare(strict_types=1);
    namespace App\Model;

    use flight\ActiveRecord;

    /**
     * @property int $id
     * @property string $full_name
     * @property string $email
     * @property string $password_hash
     * @property string $role
     * @property int $is_active
     */
    class User extends ActiveRecord{
        public function __construct($databaseConnection){
            parent::__construct($databaseConnection, 'users');
        }

    }