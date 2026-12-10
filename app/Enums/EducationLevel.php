<?php

namespace App\Enums;

enum EducationLevel: string
{
    case Matric = 'matric';
    case Intermediate = 'intermediate';
    case Bachelors = 'bachelors';
    case Masters = 'masters';
    case Doctorate = 'doctorate';
}
