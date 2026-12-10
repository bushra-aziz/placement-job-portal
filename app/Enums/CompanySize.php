<?php

namespace App\Enums;

enum CompanySize: string
{
    case Micro = '1-10';
    case Small = '11-50';
    case Medium = '51-200';
    case Large = '201-1000';
    case Enterprise = '1000+';
}
