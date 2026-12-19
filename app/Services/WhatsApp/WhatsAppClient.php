<?php

namespace App\Services\WhatsApp;

interface WhatsAppClient
{
    /**
     * Send a text message and return the provider message id.
     */
    public function send(string $to, string $message): string;
}
