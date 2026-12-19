<?php

namespace App\Services\Ai;

final class ActionProposal
{
    /**
     * @param  array<string, mixed>  $arguments  normalized arguments to execute later
     * @param  array{before?: array<string, mixed>, after?: array<string, mixed>}  $preview  old vs new values shown on the confirmation card
     */
    public function __construct(
        public string $summary,
        public array $arguments,
        public array $preview = [],
    ) {}
}
