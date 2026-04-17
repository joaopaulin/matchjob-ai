<?php

class GeminiClient
{
    private string $apiKey;
    private string $model;

    public function __construct(string $apiKey, string $model = 'gemini-1.5-flash')
    {
        $this->apiKey = $apiKey;
        $this->model  = $model;
    }

    /**
     * Envia um prompt para a API Gemini e retorna o texto gerado.
     *
     * @throws RuntimeException em caso de erro HTTP ou estrutura inesperada.
     */
    public function generate(string $prompt): string
    {
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->apiKey}";

        $payload = json_encode([
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ]
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 60,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new RuntimeException("Erro cURL: {$error}");
        }

        if ($httpCode !== 200) {
            throw new RuntimeException("Gemini API retornou HTTP {$httpCode}: {$response}");
        }

        $data = json_decode($response, true);

        if (
            !isset($data['candidates'][0]['content']['parts'][0]['text'])
        ) {
            throw new RuntimeException('Estrutura de resposta inesperada da Gemini API.');
        }

        return $data['candidates'][0]['content']['parts'][0]['text'];
    }
}
