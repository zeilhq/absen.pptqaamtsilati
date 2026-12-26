<?php

namespace App\Services\Ai;

final class AiToolCall
{
    /**
     * @param  array<string, mixed>  $arguments
     * @param  array<string, mixed>|null  $extraContent
     */
    public function __construct(
        public string $id,
        public string $name,
        public array $arguments,
        public ?array $extraContent = null,
    ) {}
}
