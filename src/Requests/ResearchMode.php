<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Requests;

enum ResearchMode: string
{
    case Fast = 'fast';
    case Balanced = 'balanced';
}
