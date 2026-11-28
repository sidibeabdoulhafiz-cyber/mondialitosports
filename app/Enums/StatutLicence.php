<?php

namespace App\Enums;

enum StatutLicence: string
{
    case Active = 'active';
    case Suspendus = 'suspendus';
    case Expire = 'expire';
}
