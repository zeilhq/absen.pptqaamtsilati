<?php

namespace App\Services\Ai;

final class ActionResult
{
    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function __construct(
        public string $message,
        public array $before = [],
        public array $after = [],
    ) {}
}
