<?php

namespace App\Services\Telegram;

interface TelegramClient
{
    /**
     * Send an HTML message and return the Telegram message id.
     */
    public function send(string $chatId, string $html): string;
}
