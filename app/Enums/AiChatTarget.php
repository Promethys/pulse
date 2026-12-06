<?php

declare(strict_types=1);

namespace App\Enums;

enum AiChatTarget: string
{
    case ChatGpt = 'chatgpt';
    case Claude = 'claude';
    case Perplexity = 'perplexity';
    case Copy = 'copy';
}
