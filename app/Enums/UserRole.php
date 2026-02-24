<?php

namespace App\Enums;

enum UserRole: string
{
    case Sender = 'sender';
    case Driver = 'driver';
    case Platform = 'platform';
    case Tax = 'tax';
}
