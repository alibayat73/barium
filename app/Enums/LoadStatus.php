<?php

namespace App\Enums;

enum LoadStatus: string
{
    case Pending = 'pending';
    case Shipped = 'shipped';
}
