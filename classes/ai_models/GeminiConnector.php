<?php

/**
 * GeminiConnector - Class for integrating with Google's Gemini AI API
 * Handles authentication, request formatting, and response parsing
 */
class GeminiConnector
{
    // Google Cloud project configuration
    private $projectId;
    private $location;
    private $model;
    private $credentials; // Store credentials array directly
    
    /**
     * Constructor - Initialize Gemini API connection parameters
     * 
     * @param string|null $credentialsJson JSON string of Google service account credentials from DB
     * @param string|null $location API endpoint region from DB (e.g., 'us-central1', 'europe-west1')
     */
    public function __construct($credentialsJson = null, $location = null)
    {
        // Handle credentials
        if ($credentialsJson !== null && !empty(trim($credentialsJson))) {
            // Credentials provided from database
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
        
        // Use location from DB if provided, otherwise use default
        $this->location = ($location !== null && !empty(trim($location))) ? $location : 'europe-west1';
        
        // Model version
        $this->model = 'gemini-2.5-pro';
        
        // Verify that all required PHP extensions are available
        if (!function_exists('curl_init')) {
            throw new Exception('cURL extension is not installed.');
        }
        if (!function_exists('openssl_sign')) {
            throw new Exception('OpenSSL extension is not installed.');
        }
    }
    
    /**
     * Get OAuth 2.0 access token from Google using JWT authentication
     * This implements the Google Service Account authentication flow
     * 
     * @return string Access token for API requests
     * @throws Exception If authentication fails
     */
    private function getAccessToken()
    {
        if (!$this->credentials || !isset($this->credentials['private_key'], $this->credentials['client_email'], $this->credentials['token_uri'])) {
            throw new Exception('Invalid credentials format.');
        }
        
        // Step 1: Create JWT header (specifies RS256 algorithm)
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $header_encoded = rtrim(strtr(base64_encode(json_encode($header)), '+/', '-_'), '=');
        
        // Step 2: Create JWT payload with claims
        $iat = time();                    // Token issued at (current time)
        $exp = $iat + 3600;              // Token expires in 1 hour
        $claim_set = [
            'iss' => $this->credentials['client_email'],                    // Issuer (service account email)
            'scope' => 'https://www.googleapis.com/auth/cloud-platform',   // Required scope for Gemini API
            'aud' => $this->credentials['token_uri'],                       // Audience (Google's token endpoint)
            'exp' => $exp,                                                  // Expiration time
            'iat' => $iat                                                   // Issued at time
        ];
        $claim_set_encoded = rtrim(strtr(base64_encode(json_encode($claim_set)), '+/', '-_'), '=');
        
        // Step 3: Sign the JWT token using the private key
        $signature = '';
        if (!openssl_sign("$header_encoded.$claim_set_encoded", $signature, $this->credentials['private_key'], 'sha256')) {
            throw new Exception('Failed to sign JWT token.');
        }
        $signature_encoded = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
        
        // Step 4: Combine all parts to create the final JWT
        $jwt = "$header_encoded.$claim_set_encoded.$signature_encoded";
        
        // Step 5: Exchange JWT for access token via Google's OAuth 2.0 endpoint
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->credentials['token_uri']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',   // OAuth 2.0 JWT grant type
            'assertion' => $jwt                                               // The signed JWT token
        ]));
        
        // SSL configuration for Windows compatibility
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);  // Disable SSL verification for now
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);  // Disable hostname verification
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);           // 30 second timeout
        
        $response_json = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        $curl_info = curl_getinfo($ch);
        curl_close($ch);
        
        
        // Check for cURL errors first
        if ($curl_error) {
            throw new Exception("cURL error during token request: {$curl_error}");
        }
        
        // Check for HTTP errors
        if ($http_code != 200) {
            throw new Exception("Failed to get access token (HTTP {$http_code}): {$response_json}");
        }
        
        // Extract access token from response
        $response = json_decode($response_json, true);
        return $response['access_token'] ?? null;
    }
    
    /**
     * Send prompt to Gemini and get response
     * 
     * @param string $prompt User prompt
     * @param string $systemPrompt System instructions
     * @param float $temperature Response randomness (0.0 - 2.0)
     * @return array ['success' => bool, 'response' => string, 'error' => string|null]
     */
    public function generateContent($prompt, $systemPrompt = '', $temperature = 0.2)
    {
        try {
            // Validate input parameters
            if (empty($prompt) && empty($systemPrompt)) {
                throw new Exception('Both prompt and system prompt cannot be empty.');
            }
            
            // Step 1: Authenticate and get access token
            $accessToken = $this->getAccessToken();
            if (!$accessToken) {
                throw new Exception('Failed to obtain access token.');
            }
            
            // Step 2: Construct the Gemini API endpoint URL
            $apiUrl = "https://{$this->location}-aiplatform.googleapis.com/v1/projects/{$this->projectId}/locations/{$this->location}/publishers/google/models/{$this->model}:generateContent";
            
            // Step 3: Sanitize prompts for JSON encoding
            $cleanPrompt = $this->sanitizeTextForJson($prompt);
            $cleanSystemPrompt = $this->sanitizeTextForJson($systemPrompt);
            
            // Step 4: Build conversation content array for the API request
            $contents = [];
            
            // Add system prompt if provided (sets AI behavior/context)
            if (!empty($cleanSystemPrompt)) {
                $contents[] = [
                    'role' => 'user',
                    'parts' => [['text' => $cleanSystemPrompt]]
                ];
                // Model acknowledges system instructions
                $contents[] = [
                    'role' => 'model',
                    'parts' => [['text' => 'Понятно. Я буду следовать этим инструкциям.']]
                ];
            }
            
            // Add the actual user prompt if it's not empty
            if (!empty($cleanPrompt)) {
                $contents[] = [
                    'role' => 'user',
                    'parts' => [['text' => $cleanPrompt]]
                ];
            }
            
            // Ensure we have at least one content entry
            if (empty($contents)) {
                throw new Exception('No content to send to API.');
            }
            
            // Step 5: Prepare the API request payload
            $data = [
                'contents' => $contents,                    // Conversation history (sanitized prompts)
                'generationConfig' => [
                    'temperature' => $temperature          // Controls response randomness (0.0 = deterministic, 2.0 = very random)
                ]
            ];
            
            // Encode request payload
            $payloadJson = json_encode($data, JSON_UNESCAPED_UNICODE);
            $jsonError = json_last_error();
            
            if ($jsonError !== JSON_ERROR_NONE) {
                // Try fallback encoding without unicode preservation
                $payloadJson = json_encode($data);
                
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new Exception("JSON encoding failed: " . json_last_error_msg());
                }
            }
            
            // Step 6: Set up HTTP headers for the API request
            $headers = [
                'Authorization: Bearer ' . $accessToken,   // OAuth 2.0 authentication
                'Content-Type: application/json'           // JSON request body
            ];
            
            // Step 7: Execute the API request using cURL
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);     // Return response as string
            curl_setopt($ch, CURLOPT_POST, true);               // Use POST method
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payloadJson);  // Send cleaned JSON payload
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 20);       // 20 sec connection timeout
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);              // 60 sec total timeout
            // SSL configuration for Windows compatibility
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);    // Disable SSL verification for now
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);    // Disable hostname verification
            
            // Execute the request and get response
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            // Step 8: Handle request errors
            if ($curlError) {
                throw new Exception("cURL error: {$curlError}");
            }
            
            if ($httpCode !== 200) {
                throw new Exception("API request failed with HTTP {$httpCode}: {$response}");
            }
            
            // Step 9: Parse the response from Gemini API
            // The API can return either streaming or single JSON response
            $responseText = '';
            
            // First try to parse as single JSON response
            $fullResponse = json_decode($response, true);
            
            if (json_last_error() === JSON_ERROR_NONE && isset($fullResponse['candidates'][0]['content']['parts'][0]['text'])) {
                // Single JSON response format
                $responseText = $fullResponse['candidates'][0]['content']['parts'][0]['text'];
            } else {
                // Try streaming format (multiple JSON objects separated by newlines)
                $jsonLines = explode("\n", trim($response));
                
                foreach ($jsonLines as $lineIndex => $line) {
                    $line = trim($line);
                    if (empty($line)) {
                        continue;  // Skip empty lines
                    }
                    
                    $dataPart = json_decode($line, true);
                    
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        continue;
                    }
                    
                    // Extract text content from each streaming chunk
                    if (isset($dataPart['candidates'][0]['content']['parts'][0]['text'])) {
                        $textContent = $dataPart['candidates'][0]['content']['parts'][0]['text'];
                        $responseText .= $textContent;
                    }
                }
            }
            
            // Clean up response text by removing markdown code blocks if present
            if (!empty($responseText)) {
                // Remove markdown code blocks (```json ... ``` or ``` ... ```)
                $responseText = preg_replace('/^\s*```(?:json)?\s*\n?/', '', $responseText);
                $responseText = preg_replace('/\n?\s*```\s*$/', '', $responseText);
                $responseText = trim($responseText);
            }
            
            // Step 10: Validate that we received content
            
            if (empty($responseText)) {
                throw new Exception('Empty response from Gemini API.');
            }
            
            // Step 11: Return success response with the AI-generated content
            return [
                'success' => true,
                'response' => $responseText,
                'error' => null
            ];
            
        } catch (Exception $e) {
            // Log any errors that occurred during the process
            log_to_file("[GeminiConnector] Error: " . $e->getMessage());
            
            // Return error response with details
            return [
                'success' => false,
                'response' => null,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Sanitize text content to ensure proper UTF-8 encoding for JSON
     * Fixes malformed UTF-8 characters that cause JSON encoding to fail
     * 
     * @param string $text The text to sanitize
     * @return string Sanitized text
     */
    private function sanitizeTextForJson($text)
    {
        if (empty($text)) {
            return $text;
        }
        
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
        
        return $text ?: ''; // Return empty string if conversion failed
    }
}