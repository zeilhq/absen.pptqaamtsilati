<?php

namespace App\Services\Ai;

interface AiClient
{
    /**
     * @param  array<int, array<string, mixed>>  $messages  OpenAI-style chat messages
     * @param  array<int, array<string, mixed>>  $tools  OpenAI-style tool definitions
     */
    public function chat(array $messages, array $tools): AiResponse;
}
