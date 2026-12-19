<?php

namespace App\Services\Ai\Contracts;

use App\Enums\ToolKind;

interface AiTool
{
    public function name(): string;

    public function description(): string;

    /**
     * JSON Schema for the tool arguments.
     *
     * @return array<string, mixed>
     */
    public function parameters(): array;

    public function kind(): ToolKind;
}
