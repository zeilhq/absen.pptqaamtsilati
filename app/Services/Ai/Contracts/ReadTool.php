<?php

namespace App\Services\Ai\Contracts;

interface ReadTool extends AiTool
{
    /**
     * Execute a read-only query against the database.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function run(array $args): array;
}
