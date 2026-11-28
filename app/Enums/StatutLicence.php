<?php

namespace App\Enums;

enum StatutLicence: string
{
    case Active = 'active';
    case Suspendus = 'suspendu';
    case Expire = 'expire';
}
