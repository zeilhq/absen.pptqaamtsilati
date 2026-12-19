<?php

namespace App\Services\Ai;

final class AiResponse
{
    /**
     * @param  array<int, AiToolCall>  $toolCalls
     */
    public function __construct(
        public ?string $content,
        public array $toolCalls = [],
    ) {}
}
