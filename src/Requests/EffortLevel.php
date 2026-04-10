<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Requests;

enum EffortLevel: string
{
    case Min = 'min';
    case Standard = 'standard';
    case Max = 'max';
}
