<?php
require_once(__DIR__ . '/BaseAIConnector.php');

/**
 * GeminiConnector
 *
 * Connector for Google's Gemini models via Vertex AI.
 * Covers all gemini-* variants (e.g. gemini-3.8-flash, gemini-3.5-flash) — the model
 * is passed as a constructor argument so no code changes are needed to switch models.
 *
 * Authentication: Google Service Account JWT → OAuth 2.0 access token.
 * Credentials are loaded from the DB (preferred) or from credentials.json in the project root.
 *
 * Method map:
 *   complete()             — public, orchestrates the full request lifecycle
 *   countTokens()          — public, pre-flight token estimate (silent on failure)
 *   buildContents()        — private, sanitize + assemble the Gemini contents array
 *   buildPayload()         — private, encode contents + config to JSON
 *   buildApiUrl()          — private, construct the Vertex AI endpoint URL for a given action
 *   callGenerateContent()  — private, HTTP call to :generateContent with retry
 *   getAccessToken()       — private, JWT auth flow → access token
 *   parseResponse()        — private, extract text from single or streaming response
 *   sanitizeText()         — private, ensure valid UTF-8 safe for JSON encoding
 */
class GeminiConnector extends BaseAIConnector
{
    // Google Cloud project configuration
    private $projectId;
    private $location;
    private $model;
    private $credentials;

    /**
     * @param string|null $credentialsJson  Service account credentials JSON string from DB.
     * @param string|null $location         Vertex AI region from DB (e.g. 'global', 'europe-west3'). Defaults to 'global'.
     * @param string      $model            Gemini model identifier. Defaults to 'gemini-3.5-flash'.
     * @throws Exception If credentials are missing, malformed, or required PHP extensions are absent
     */
    public function __construct($credentialsJson = null, $location = null, $model = 'gemini-3.5-flash')
    {
        $this->model = $model;
        $this->location = ($location !== null && !empty(trim($location))) ? $location : 'global';

        if ($credentialsJson !== null && !empty(trim($credentialsJson))) {
            $this->credentials = json_decode($credentialsJson, true);
            if (!$this->credentials || !isset($this->credentials['project_id'])) {
                throw new Exception('Google credentials JSON missing project_id field');
            }
            $this->projectId = $this->credentials['project_id'];
        } else {
            // Fallback to credentials file in project root
            $credentialsFile = 'credentials.json';

            // Get project ID from file
            if (file_exists($credentialsFile)) {
                $this->credentials = json_decode(file_get_contents($credentialsFile), true);
                if ($this->credentials && isset($this->credentials['project_id'])) {
                    $this->projectId = $this->credentials['project_id'];
                } else {
                    // Ultimate fallback to hardcoded project ID
                    $this->projectId = 'eastern-map-475114-d3';
                }
            } else {
                throw new Exception('No Google credentials provided and credentials.json file not found');
            }
        }

        // Verify that all required PHP extensions are available
        if (!function_exists('curl_init')) {
            throw new Exception('cURL extension is not installed.');
        }
        if (!function_exists('openssl_sign')) {
            throw new Exception('OpenSSL extension is not installed.');
        }
    }

    // -------------------------------------------------------------------------
    // Public interface (BaseAIConnector contract)
    // -------------------------------------------------------------------------

    /**
     * Send a completion request to Gemini.
     *
     * Orchestrates: build contents → build payload → auth → HTTP call (with retry) → parse response.
     * Never throws — all exceptions are caught, logged, and returned as a failure array.
     *
     * @param   string $prompt          The user/content prompt
     * @param   string $systemPrompt    Behaviour instructions for the model
     * @param   float  $temperature     0.2 is recommended for structured JSON output
     * @return array ['success' => bool, 'response' => string|null, 'error' => string|null]
     */
    public function complete($prompt, $systemPrompt = '', $temperature = 0.2): array
    {
        try {
            $contents = $this->buildContents($prompt, $systemPrompt);
            $payload = $this->buildPayload($contents, $temperature);
            $accessToken = $this->getAccessToken();
            $body = $this->callGenerateContent($payload, $accessToken);
            $responseText = $this->parseResponse($body);

            return ['success' => true, 'response' => $responseText, 'error' => null];

        } catch (Exception $e) {
            log_to_file('[GeminiConnector] complete error: ' . $e->getMessage());
            return ['success' => false, 'response' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * Estimate token count for the given prompts without triggering generation.
     *
     * Uses the same contents structure as complete() so the count is accurate.
     * Intended for logging only — fails silently and returns null on any error.
     *
     * @param  string   $prompt
     * @param  string   $systemPrompt
     * @return int|null Token count, or null on failure
     */
    public function countTokens($prompt, $systemPrompt = ''): ?int
    {
        try {
            $contents = $this->buildContents($prompt, $systemPrompt);
            if (empty($contents)) {
                return null;
            }

            $payloadJson = json_encode(['contents' => $contents], JSON_UNESCAPED_UNICODE);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return null;
            }

            $accessToken = $this->getAccessToken();

            $result = $this->curlPost(
                $this->buildApiUrl('countTokens'),
                $payloadJson,
                ['Authorization: Bearer ' . $accessToken, 'Content-Type: application/json'],
                10,
                20
            );

            if ($result['httpCode'] !== 200 || !$result['body']) {
                return null;
            }

            $data = json_decode($result['body'], true);
            return isset($data['totalTokens']) ? (int)$data['totalTokens'] : null;

        } catch (Exception $e) {
            log_to_file('[GeminiConnector] countTokens failed silently: ' . $e->getMessage());
            return null;
        }
    }

    // -------------------------------------------------------------------------
    // Private — request building
    // -------------------------------------------------------------------------

    /**
     * Sanitize both prompts and assemble the Gemini contents array.
     *
     * Gemini doesn't have a dedicated system role, so the system prompt is injected
     * as the first user turn followed by a model acknowledgement. This is the
     * standard workaround for Vertex AI's generateContent endpoint.
     *
     * @param  string $prompt
     * @param  string $systemPrompt
     * @return array  Ready-to-encode contents array; may be empty if both inputs are blank
     */
    private function buildContents($prompt, $systemPrompt): array
    {

        if (empty($prompt) && empty($systemPrompt)) {
            throw new Exception('Both prompt and system prompt cannot be empty.');
        }
        $contents = [];
        $cleanSystemPrompt = $this->sanitizeText($systemPrompt);
        $cleanPrompt = $this->sanitizeText($prompt);

        if (!empty($cleanSystemPrompt)) {
            $contents[] = ['role' => 'user', 'parts' => [['text' => $cleanSystemPrompt]]];
            $contents[] = ['role' => 'model', 'parts' => [['text' => 'Понятно. Я буду следовать этим инструкциям.']]];
        }
        if (!empty($cleanPrompt)) {
            $contents[] = ['role' => 'user', 'parts' => [['text' => $cleanPrompt]]];
        }

        return $contents;
    }

    /**
     * Encode contents and generation config into a JSON payload string.
     *
     * Tries JSON_UNESCAPED_UNICODE first (preserves Cyrillic readably),
     * falls back to default encoding if that fails.
     *
     * @param  array $contents    Output of buildContents()
     * @param  float $temperature
     * @return string             JSON-encoded payload
     * @throws Exception          If contents are empty or JSON encoding fails entirely
     */
    private function buildPayload(array $contents, $temperature): string
    {
        if (empty($contents)) {
            throw new Exception('No content to send to API.');
        }

        $data = [
            'contents' => $contents,
            'generationConfig' => ['temperature' => $temperature]
        ];

        $json = json_encode($data, JSON_UNESCAPED_UNICODE);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $json = json_encode($data);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('JSON encoding failed: ' . json_last_error_msg());
            }
        }

        return $json;
    }

    /**
     * Build a Vertex AI endpoint URL for the given API action.
     *
     * @param  string $action  e.g. 'generateContent', 'countTokens'
     * @return string
     */
    private function buildApiUrl(string $action): string
    {
        // The global endpoint has no region prefix in the hostname
        $host = $this->location === 'global' ? 'aiplatform.googleapis.com' : "{$this->location}-aiplatform.googleapis.com";
        return "https://{$host}/v1/projects/{$this->projectId}/locations/{$this->location}/publishers/google/models/{$this->model}:{$action}";
    }

    // -------------------------------------------------------------------------
    // Private — API calls
    // -------------------------------------------------------------------------

    /**
     * POST to the Gemini :generateContent endpoint with automatic retry on 429.
     *
     * Retry logic is handled by BaseAIConnector::withRetry().
     * Throws on cURL error, non-200 response, or exhausted retries.
     *
     * @param  string $payloadJson  Output of buildPayload()
     * @param  string $accessToken  OAuth 2.0 token from getAccessToken()
     * @return string               Raw response body
     * @throws Exception
     */
    private function callGenerateContent(string $payloadJson, string $accessToken): string
    {
        $headers = ['Authorization: Bearer ' . $accessToken, 'Content-Type: application/json'];

        return $this->withRetry(
            function () use ($payloadJson, $headers) {
                $r = $this->curlPost($this->buildApiUrl('generateContent'), $payloadJson, $headers);
                if ($r['error']) {
                    throw new Exception('cURL error: ' . $r['error']);
                }
                if ($r['httpCode'] !== 200) {
                    throw new Exception('API request failed with HTTP ' . $r['httpCode'] . ': ' . $r['body']);
                }
                return $r['body'];
            },
            3,
            function (int $attempt) {
                // Fall back to global: it routes across regions, while other single regions may not serve the model
                if ($attempt >= 2 && $this->location !== 'global') {
                    $fallback = 'global';
                    log_to_file('[GeminiConnector] Switching region from ' . $this->location . ' to ' . $fallback . ' after repeated 429s.');
                    $this->location = $fallback;
                }
            }
        );
    }

    /**
     * Obtain a short-lived OAuth 2.0 access token via Google Service Account JWT flow.
     *
     * Flow: build JWT header + claims → sign with RSA-256 private key
     *       → POST to token_uri → extract access_token (valid 1 hour).
     *
     * @return string Access token
     * @throws Exception If credentials are invalid, signing fails, or the token request fails
     */
    private function getAccessToken(): string
    {
        if (!$this->credentials || !isset($this->credentials['private_key'], $this->credentials['client_email'], $this->credentials['token_uri'])) {
            throw new Exception('Invalid credentials format.');
        }

        $header_encoded = rtrim(strtr(base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])), '+/', '-_'), '=');

        $iat = time();
        $claim_set_encoded = rtrim(strtr(base64_encode(json_encode([
            'iss'   => $this->credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/cloud-platform',
            'aud'   => $this->credentials['token_uri'],
            'exp'   => $iat + 3600,
            'iat'   => $iat
        ])), '+/', '-_'), '=');

        $signature = '';
        if (!openssl_sign("$header_encoded.$claim_set_encoded", $signature, $this->credentials['private_key'], 'sha256')) {
            throw new Exception('Failed to sign JWT token.');
        }
        $jwt = "$header_encoded.$claim_set_encoded." . rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

        $result = $this->curlPost(
            $this->credentials['token_uri'],
            http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt
            ]),
            [],
            10,
            30
        );

        if ($result['error']) {
            throw new Exception('cURL error during token request: ' . $result['error']);
        }
        if ($result['httpCode'] != 200) {
            throw new Exception('Failed to get access token (HTTP ' . $result['httpCode'] . '): ' . $result['body']);
        }

        $response = json_decode($result['body'], true);
        if (!isset($response['access_token'])) {
            throw new Exception('Access token missing from response.');
        }

        return $response['access_token'];
    }

    // -------------------------------------------------------------------------
    // Private — response parsing
    // -------------------------------------------------------------------------

    /**
     * Extract the generated text from a Gemini API response body.
     *
     * Handles two response formats:
     *   - Single JSON object  (standard non-streaming response)
     *   - Newline-delimited JSON chunks (streaming response)
     *
     * Also strips any markdown code fences the model may have added despite
     * being instructed not to — a known Gemini quirk with JSON output prompts.
     *
     * @param  string $body  Raw HTTP response body from callGenerateContent()
     * @return string        Extracted and cleaned text content
     * @throws Exception     If no text content could be extracted
     */
    private function parseResponse(string $body): string
    {
        $responseText = '';
        $fullResponse = json_decode($body, true);

        if (json_last_error() === JSON_ERROR_NONE && isset($fullResponse['candidates'][0]['content']['parts'][0]['text'])) {
            $responseText = $fullResponse['candidates'][0]['content']['parts'][0]['text'];
        } else {
            // Streaming: concatenate text from each newline-delimited JSON chunk
            foreach (explode("\n", trim($body)) as $line) {
                $line = trim($line);
                if (empty($line)) continue;
                $chunk = json_decode($line, true);
                if (json_last_error() !== JSON_ERROR_NONE) continue;
                if (isset($chunk['candidates'][0]['content']['parts'][0]['text'])) {
                    $responseText .= $chunk['candidates'][0]['content']['parts'][0]['text'];
                }
            }
        }

        if (!empty($responseText)) {
            $responseText = preg_replace('/^\s*```(?:json)?\s*\n?/', '', $responseText);
            $responseText = preg_replace('/\n?\s*```\s*$/', '', $responseText);
            $responseText = trim($responseText);
        }

        if (empty($responseText)) {
            throw new Exception('Empty response from Gemini API.');
        }

        return $responseText;
    }

    // -------------------------------------------------------------------------
    // Private — utilities
    // -------------------------------------------------------------------------

    /**
     * Ensure text is valid UTF-8 and safe for JSON encoding.
     *
     * Handles malformed multibyte sequences from user input (Telegram messages
     * can contain mixed encodings). Strips control characters except standard
     * whitespace (\n, \r, \t).
     *
     * @param  mixed  $text
     * @return string Cleaned text, or empty string if input is empty or unrecoverable
     */
    private function sanitizeText($text): string
    {
        if (empty($text)) return '';

        // Convert to UTF-8 if not already properly encoded
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'auto');
        }
        
        // Remove null bytes and control characters except newlines, tabs, and carriage returns
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);
        
        // Fix any remaining encoding issues by re-encoding as UTF-8
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        
        // Final cleanup - remove any invalid UTF-8 sequences
        $text = @iconv('UTF-8', 'UTF-8//IGNORE', $text);

        return $text ?: '';
    }
}