<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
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
            $errorDetail = $this->extractErrorMessage($response->json(), $response->body());
            Log::warning('AI provider request failed', [
                'status' => $response->status(),
                'url' => $url,
                'model' => $payload['model'],
                'error' => $errorDetail,
            ]);

            $suffix = $errorDetail !== '' ? ': '.$errorDetail : '.';
            throw new RuntimeException('Layanan AI gagal merespons (HTTP '.$response->status().', model: '.$payload['model'].')'.$suffix);
        }

        $message = $response->json('choices.0.message');

        if (! is_array($message)) {
            throw new RuntimeException('Format respons layanan AI tidak dikenali.');
        }

        $toolCalls = [];

        foreach (($message['tool_calls'] ?? []) as $index => $call) {
            $arguments = json_decode((string) ($call['function']['arguments'] ?? '{}'), true);
            $extraContent = isset($call['extra_content']) && is_array($call['extra_content'])
                ? $call['extra_content']
                : null;

            $toolCalls[] = new AiToolCall(
                (string) ($call['id'] ?? 'call_'.$index),
                (string) ($call['function']['name'] ?? ''),
                is_array($arguments) ? $arguments : [],
                $extraContent,
            );
        }

        return new AiResponse(
            isset($message['content']) && is_string($message['content']) ? $message['content'] : null,
            $toolCalls,
        );
    }

    private function extractErrorMessage(mixed $json, string $body): string
    {
        $message = null;

        if (is_array($json)) {
            $message = $json['error']['message']
                ?? $json[0]['error']['message']
                ?? $json['message']
                ?? null;
        }

        if (is_string($message) && trim($message) !== '') {
            return Str::limit(trim($message), 300);
        }

        $plain = trim(preg_replace('/\s+/', ' ', $body) ?? '');

        return $plain !== '' ? Str::limit($plain, 300) : '';
    }
}
