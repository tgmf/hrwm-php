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
    private $credentialsFile;
    
    /**
     * Constructor - Initialize Gemini API connection parameters
     * 
     * @param string $credentialsFile Path to Google service account credentials JSON file
     */
    public function __construct($credentialsFile = 'credentials.json')
    {
        // Google Cloud Project settings
        $this->projectId = 'eastern-map-475114-d3';        // Your GCP project ID
        $this->location = 'us-central1';                   // API endpoint region
        $this->model = 'gemini-2.5-pro';                  // Gemini model version
        $this->credentialsFile = $credentialsFile;
        
        // Verify that all required components are available
        $this->validateEnvironment();
    }
    
    /**
     * Validate that all required PHP extensions and files are available
     * Throws exceptions if any prerequisites are missing
     */
    private function validateEnvironment()
    {
        // Check if Google service account credentials file exists
        if (!file_exists($this->credentialsFile)) {
            throw new Exception("Credentials file '{$this->credentialsFile}' not found.");
        }
        // Verify cURL is available for HTTP requests
        if (!function_exists('curl_init')) {
            throw new Exception('cURL extension is not installed.');
        }
        // Verify OpenSSL is available for JWT token signing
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
        // Load and validate service account credentials
        $credentials = json_decode(file_get_contents($this->credentialsFile), true);
        
        if (!$credentials || !isset($credentials['private_key'], $credentials['client_email'], $credentials['token_uri'])) {
            throw new Exception('Invalid credentials file format.');
        }
        
        // Step 1: Create JWT header (specifies RS256 algorithm)
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $header_encoded = rtrim(strtr(base64_encode(json_encode($header)), '+/', '-_'), '=');
        
        // Step 2: Create JWT payload with claims
        $iat = time();                    // Token issued at (current time)
        $exp = $iat + 3600;              // Token expires in 1 hour
        $claim_set = [
            'iss' => $credentials['client_email'],                          // Issuer (service account email)
            'scope' => 'https://www.googleapis.com/auth/cloud-platform',   // Required scope for Gemini API
            'aud' => $credentials['token_uri'],                             // Audience (Google's token endpoint)
            'exp' => $exp,                                                  // Expiration time
            'iat' => $iat                                                   // Issued at time
        ];
        $claim_set_encoded = rtrim(strtr(base64_encode(json_encode($claim_set)), '+/', '-_'), '=');
        
        // Step 3: Sign the JWT token using the private key
        $signature = '';
        if (!openssl_sign("$header_encoded.$claim_set_encoded", $signature, $credentials['private_key'], 'sha256')) {
            throw new Exception('Failed to sign JWT token.');
        }
        $signature_encoded = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
        
        // Step 4: Combine all parts to create the final JWT
        $jwt = "$header_encoded.$claim_set_encoded.$signature_encoded";
        
        // Step 5: Exchange JWT for access token via Google's OAuth 2.0 endpoint
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $credentials['token_uri']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',   // OAuth 2.0 JWT grant type
            'assertion' => $jwt                                               // The signed JWT token
        ]));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);  // Verify SSL certificates
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);           // 30 second timeout
        
        $response_json = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);
        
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
            // Step 1: Authenticate and get access token
            $accessToken = $this->getAccessToken();
            if (!$accessToken) {
                throw new Exception('Failed to obtain access token.');
            }
            
            // Step 2: Construct the Gemini API endpoint URL
            $apiUrl = "https://{$this->location}-aiplatform.googleapis.com/v1/projects/{$this->projectId}/locations/{$this->location}/publishers/google/models/{$this->model}:streamGenerateContent";
            
            // Step 3: Build conversation content array for the API request
            $contents = [];
            
            // Add system prompt if provided (sets AI behavior/context)
            if (!empty($systemPrompt)) {
                $contents[] = [
                    'role' => 'user',
                    'parts' => [['text' => $systemPrompt]]
                ];
                // Model acknowledges system instructions
                $contents[] = [
                    'role' => 'model',
                    'parts' => [['text' => 'Understood. I will follow these instructions.']]
                ];
            }
            
            // Add the actual user prompt
            $contents[] = [
                'role' => 'user',
                'parts' => [['text' => $prompt]]
            ];
            
            // Step 4: Prepare the API request payload
            $data = [
                'contents' => $contents,                    // Conversation history
                'generationConfig' => [
                    'temperature' => $temperature          // Controls response randomness (0.0 = deterministic, 2.0 = very random)
                ]
            ];
            
            // Step 5: Set up HTTP headers for the API request
            $headers = [
                'Authorization: Bearer ' . $accessToken,   // OAuth 2.0 authentication
                'Content-Type: application/json'           // JSON request body
            ];
            
            // Step 6: Execute the API request using cURL
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);     // Return response as string
            curl_setopt($ch, CURLOPT_POST, true);               // Use POST method
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));  // Send JSON payload
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 20);       // 20 sec connection timeout
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);              // 60 sec total timeout
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);     // Verify SSL certificates
            
            // Execute the request and get response
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            // Step 7: Handle request errors
            if ($curlError) {
                throw new Exception("cURL error: {$curlError}");
            }
            
            if ($httpCode !== 200) {
                throw new Exception("API request failed with HTTP {$httpCode}: {$response}");
            }
            
            // Step 8: Parse the streaming response from Gemini API
            // Gemini returns a streaming response with multiple JSON objects separated by newlines
            $responseText = '';
            $jsonLines = explode("\n", trim($response));
            
            foreach ($jsonLines as $line) {
                $line = trim($line);
                if (empty($line)) continue;  // Skip empty lines
                
                $dataPart = json_decode($line, true);
                
                // Extract text content from each streaming chunk
                if (json_last_error() === JSON_ERROR_NONE && 
                    isset($dataPart['candidates'][0]['content']['parts'][0]['text'])) {
                    $responseText .= $dataPart['candidates'][0]['content']['parts'][0]['text'];
                }
            }
            
            // Step 9: Validate that we received content
            if (empty($responseText)) {
                throw new Exception('Empty response from Gemini API.');
            }
            
            // Step 10: Return success response with the AI-generated content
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
}