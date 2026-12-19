<?php

namespace App\Services\Ai\Contracts;

use App\Models\User;
use App\Services\Ai\ActionProposal;
use App\Services\Ai\ActionResult;

interface WriteTool extends AiTool
{
    /**
     * Validate arguments and describe the change. MUST NOT modify domain data.
     *
     * @param  array<string, mixed>  $args
     */
    public function propose(array $args): ActionProposal;

    /**
     * Execute the change after explicit Admin confirmation.
     *
     * @param  array<string, mixed>  $args
     */
    public function execute(array $args, User $admin): ActionResult;
}
