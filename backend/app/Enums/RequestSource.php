<?php

namespace App\Enums;

enum RequestSource: string
{
    case Internal = 'internal';
    case Assistant = 'assistant';

    public function label(): string
    {
        return match ($this) {
            self::Internal => 'Interno',
            self::Assistant => 'Asistente',
        };
    }
}