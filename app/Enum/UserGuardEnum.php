<?php

namespace App\Enum;


enum UserGuardEnum: string
{
    case USER = 'user';
    case ADMIN = 'admin';
    case CUSTOMER = 'customer';
}
