<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Requests;

enum MarkdownContent: string
{
    case Main = 'main';
    case Full = 'full';
}
