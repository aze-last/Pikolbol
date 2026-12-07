<?php

namespace App\Enums;

enum OvertimePolicy: string
{
    case Charge = 'charge';
    case Block = 'block';
}
