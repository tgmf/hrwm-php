<?php

/**
 * BaseAIConnector
 *
 * Abstract base class for all AI provider connectors.
 *
 * Subclasses must implement:
 *   - complete()     — send a prompt and return the model's response
 *   - countTokens()  — estimate token count without generating a response
 *
 * Shared infrastructure provided here:
 *   - curlPost()     — single reusable HTTP POST with consistent options
 *   - withRetry()    — exponential backoff on rate-limit errors (429)
 *
 * Adding a new provider:
 *   1. Create MyProviderConnector extends BaseAIConnector
 *   2. Implement complete() and countTokens()
 *   3. Register it in AIModelFactory::create()
 *   ActionHandler needs no changes.
 */
abstract class BaseAIConnector
{
    /**
     * Send a completion request to the AI model.
     *
     * Always returns a result array — never throws.
     * On failure, 'success' is false and 'error' contains the message.
     *
     * @param  string $prompt       The user/content prompt
     * @param  string $systemPrompt Instructions that set model behaviour (role, output format, etc.)
     * @param  float  $temperature  Randomness: 0.0 = deterministic, 2.0 = very random. Default 0.2 for structured output.
     * @return array  ['success' => bool, 'response' => string|null, 'error' => string|null]
     */
    abstract public function complete($prompt, $systemPrompt = '', $temperature = 0.2): array;

    /**
     * Count tokens for the given prompts without triggering a real generation request.
     *
     * Intended for logging and pre-flight budget checks only.
     * Fails silently — logs the error and returns null rather than surfacing it.
     * Do not use the return value for any critical control flow.
     *
     * @param  string   $prompt
     * @param  string   $systemPrompt
     * @return int|null Token count, or null if the request failed or is unsupported
     */
    abstract public function countTokens($prompt, $systemPrompt = ''): ?int;

    /**
     * Execute a single HTTP POST request and return the raw result.
     *
     * Does not throw. Callers should check $result['error'] and $result['httpCode'].
     *
     * @param  string   $url
     * @param  string   $body            Raw request body — JSON string or form-encoded string
     * @param  string[] $headers         HTTP headers, e.g. ['Authorization: Bearer ...', 'Content-Type: application/json']
     *                                   Pass empty array [] for form-encoded requests (e.g. OAuth token exchange)
     * @param  int      $connectTimeout  Seconds to wait for connection (default 20)
     * @param  int      $timeout         Seconds to wait for full response (default 60)
     * @return array    ['body' => string, 'httpCode' => int, 'error' => string]
     *                  'error' is an empty string on success
     */
    protected function curlPost(string $url, string $body, array $headers, int $connectTimeout = 20, int $timeout = 60): array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $connectTimeout);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        $responseBody = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        return [
            'body'     => $responseBody ?: '',
            'httpCode' => $httpCode,
            'error'    => $curlError
        ];
    }

    /**
     * Retry a callable on rate-limit errors using exponential backoff with jitter.
     *
     * Jitter prevents thundering-herd when multiple bot users hit the API simultaneously.
     *
     * @param  callable      $callable    The operation to retry. Should throw on failure.
     * @param  int           $maxAttempts Total attempts before giving up (default 3)
     * @param  callable|null $onRetry     Optional hook invoked with the attempt number right
     *                                    before each backoff sleep, e.g. to switch region.
     * @return mixed    Return value of $callable on success
     * @throws Exception             Re-throws the last exception after all attempts are exhausted,
     *                               or immediately for non-429 errors
     */
    protected function withRetry(callable $callable, int $maxAttempts = 3, ?callable $onRetry = null)
    {
        $attempt = 0;

        while (true) {
            try {
                return $callable();
            } catch (Exception $e) {
                $attempt++;
                $is429 = strpos($e->getMessage(), '429') !== false
                    || strpos($e->getMessage(), 'RESOURCE_EXHAUSTED') !== false;

                if (!$is429 || $attempt >= $maxAttempts) {
                    throw $e;
                }

                if ($onRetry !== null) {
                    $onRetry($attempt);
                }

                $waitMs = (int)(pow(2, $attempt - 1) * 12000) + rand(0, 1000);
                log_to_file('[BaseAIConnector] 429 on attempt ' . $attempt . ', retrying in ' . $waitMs . 'ms');
                usleep($waitMs * 1000);
            }
        }
    }
}