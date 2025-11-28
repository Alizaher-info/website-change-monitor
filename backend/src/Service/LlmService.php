<?php

namespace App\Service;

use App\Exception\LlmApiException;
use OpenAI;
use OpenAI\Client;
use Psr\Log\LoggerInterface;
class LlmService
{
    private Client $client;

    public function __construct(
        private string $openAiApiKey,
        private LoggerInterface $logger
    ) {
        $this->client = OpenAI::client($this->openAiApiKey);
    }

    public function compareTexts(string $oldText, string $newText): string
    {
        $maxRetries = 3;
        $attempt = 0;

        while ($attempt < $maxRetries) {
            try {
                $this->logger->info('LLM comparison attempt', [
                    'attempt' => $attempt + 1,
                    'old_text_length' => strlen($oldText),
                    'new_text_length' => strlen($newText)
                ]);

                $response = $this->client->chat()->create([
                    'model' => 'gpt-4o-mini',
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'Du bist ein Assistent, der Änderungen zwischen zwei Textversionen einer Website analysiert. Beschreibe die wichtigsten Änderungen präzise und in deutscher Sprache.'
                        ],
                        [
                            'role' => 'user',
                            'content' => "Vergleiche diese beiden Texte und beschreibe die Änderungen:\n\nALTE VERSION:\n{$oldText}\n\nNEUE VERSION:\n{$newText}\n\nBeschreibe die wichtigsten Änderungen:"
                        ]
                    ],
                    'max_tokens' => 500,
                    'temperature' => 0.3,
                ]);

                $description = $response->choices[0]->message->content ?? '';

                if (empty($description)) {
                    throw LlmApiException::invalidResponse('Empty response from LLM');
                }

                $this->logger->info('LLM comparison successful', [
                    'description_length' => strlen($description)
                ]);

                return $description;

            } catch (\OpenAI\Exceptions\ErrorException $e) {
                $attempt++;
                $this->logger->warning('LLM API error', [
                    'attempt' => $attempt,
                    'error' => $e->getMessage()
                ]);

                if ($attempt >= $maxRetries) {
                    throw LlmApiException::apiError($e->getCode(), $e->getMessage());
                }

                // Exponential backoff
                sleep(pow(2, $attempt));
            } catch (\TypeError $e) {
                // OpenAI library TypeError (ungültiger API Key oder ungültige Response)
                $this->logger->error('OpenAI TypeError - probably invalid API key', ['error' => $e->getMessage()]);
                throw LlmApiException::invalidResponse('Invalid API key or malformed API response');
            } catch (\Exception $e) {
                $this->logger->error('Unexpected LLM error', ['error' => $e->getMessage()]);
                throw LlmApiException::invalidResponse($e->getMessage());
            }
        }

        throw LlmApiException::timeout();
    }

    public function generateSimpleDiff(string $oldText, string $newText): string
    {
        // Fallback wenn LLM nicht verfügbar ist
        $oldLength = strlen($oldText);
        $newLength = strlen($newText);
        $diff = $newLength - $oldLength;

        if ($diff > 0) {
            return "Der Text wurde um {$diff} Zeichen erweitert.";
        } elseif ($diff < 0) {
            return "Der Text wurde um " . abs($diff) . " Zeichen gekürzt.";
        } else {
            return "Die Textlänge ist gleich geblieben, aber der Inhalt könnte sich geändert haben.";
        }
    }
}
