<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Client for OpenAI-compatible /chat/completions endpoints that support tool calling
 * (OpenAI, OpenRouter, Groq, DeepSeek, Ollama, ...).
 */
final class OpenAiCompatibleClient implements AiClient
{
    public function chat(array $messages, array $tools): AiResponse
    {
        $url = rtrim((string) config('services.ai.base_url'), '/').'/chat/completions';

        $payload = [
            'model' => (string) config('services.ai.model'),
            'messages' => $messages,
            'temperature' => 0.1,
        ];

        if ($tools !== []) {
            $payload['tools'] = $tools;
            $payload['tool_choice'] = 'auto';
        }

        $response = Http::withToken((string) config('services.ai.api_key'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout(10)
            ->timeout((int) config('services.ai.timeout', 30))
            ->post($url, $payload);

        if ($response->failed()) {
            throw new RuntimeException('Layanan AI gagal merespons (HTTP '.$response->status().').');
        }

        $message = $response->json('choices.0.message');

        if (! is_array($message)) {
            throw new RuntimeException('Format respons layanan AI tidak dikenali.');
        }

        $toolCalls = [];

        foreach (($message['tool_calls'] ?? []) as $index => $call) {
            $arguments = json_decode((string) ($call['function']['arguments'] ?? '{}'), true);

            $toolCalls[] = new AiToolCall(
                (string) ($call['id'] ?? 'call_'.$index),
                (string) ($call['function']['name'] ?? ''),
                is_array($arguments) ? $arguments : [],
            );
        }

        return new AiResponse(
            isset($message['content']) && is_string($message['content']) ? $message['content'] : null,
            $toolCalls,
        );
    }
}
