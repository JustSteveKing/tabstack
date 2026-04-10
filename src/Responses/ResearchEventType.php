<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Responses;

enum ResearchEventType: string
{
    case Phase = 'phase';
    case Progress = 'progress';
    case Complete = 'complete';
    case Error = 'error';
}
