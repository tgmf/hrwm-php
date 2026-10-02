<?php
// file: classes/GoogleSheetsClient.php

/**
 * GoogleSheetsClient - Google Sheets API access through a service account
 *
 * Auth is the Service Account JWT flow; tokens are cached in google_token_cache.
 * Credentials are the service account JSON string stored in scenario settings (google_credentials).
 */
class GoogleSheetsClient
{
    private $objData;

    public function __construct($objData)
    {
        $this->objData = $objData;
    }

    /**
     * Extract Spreadsheet ID from URL or return as-is if already an ID
     *
     * @param string $input - Can be full URL or just the ID
     * @return string - The spreadsheet ID
     */
    public function extractSpreadsheetId($input)
    {
        if (empty($input)) {
            return '';
        }

        // If it's already just an ID (no slashes), return as-is
        if (strpos($input, '/') === false) {
            return trim($input);
        }

        // Pattern: /d/{SPREADSHEET_ID}/edit or /spreadsheets/d/{SPREADSHEET_ID}
        if (preg_match('/\/d\/([a-zA-Z0-9-_]+)/', $input, $matches)) {
            return $matches[1];
        }

        // If pattern doesn't match, return original (might be malformed)
        return trim($input);
    }

    /**
     * Obtain a Google OAuth 2.0 access token via Service Account JWT flow.
     *
     * Returns a cached token (keyed by a hash of the credentials JSON, in
     * google_token_cache) if one hasn't expired yet. Otherwise builds and
     * signs a JWT, exchanges it for a short-lived access token scoped to
     * Google Sheets API, and caches the result.
     *
     * @param string $credentials_json Service account credentials JSON string
     * @return string Access token
     * @throws Exception If credentials are invalid, signing fails, or token exchange fails
     */
    public function getAccessToken($credentials_json)
    {
        $credentials_hash = hash('sha256', $credentials_json);

        $cached = $this->objData->Query(
            'SELECT access_token FROM google_token_cache WHERE credentials_hash = ? AND expires_at > NOW()',
            [$credentials_hash],
            false
        );
        if ($cached && !empty($cached['access_token'])) {
            return $cached['access_token'];
        }

        $credentials = json_decode($credentials_json, true);

        if (!$credentials || !isset($credentials['private_key'], $credentials['client_email'], $credentials['token_uri'])) {
            throw new Exception('Invalid Google credentials format');
        }

        $header_encoded = rtrim(strtr(base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])), '+/', '-_'), '=');

        $iat = time();
        $claim_set_encoded = rtrim(strtr(base64_encode(json_encode([
            'iss'   => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/spreadsheets',
            'aud'   => $credentials['token_uri'],
            'exp'   => $iat + 3600,
            'iat'   => $iat,
        ])), '+/', '-_'), '=');

        $signature = '';
        if (!openssl_sign("$header_encoded.$claim_set_encoded", $signature, $credentials['private_key'], 'sha256')) {
            throw new Exception('Failed to sign JWT token');
        }
        $signature_encoded = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
        $jwt = "$header_encoded.$claim_set_encoded.$signature_encoded";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $credentials['token_uri']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt,
        ]));
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response_json = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code != 200) {
            throw new Exception("Failed to get access token (HTTP {$http_code}): {$response_json}");
        }

        $response = json_decode($response_json, true);
        if (empty($response['access_token'])) {
            throw new Exception('No access token in response');
        }

        $ttl_seconds = max(60, ($response['expires_in'] ?? 3600) - 300);
        $this->objData->Query(
            'INSERT INTO google_token_cache (credentials_hash, access_token, expires_at)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))
             ON DUPLICATE KEY UPDATE access_token = VALUES(access_token), expires_at = VALUES(expires_at)',
            [$credentials_hash, $response['access_token'], $ttl_seconds]
        );

        return $response['access_token'];
    }

    /**
     * Append a single row to a Google Sheets spreadsheet.
     *
     * Calls the Sheets API values.append endpoint with INSERT_ROWS to add the row after existing data.
     *
     * @param string $credentials_json Service account credentials JSON string
     * @param string $spreadsheet_id Spreadsheet ID (not URL)
     * @param string $sheet_id Sheet name or ID; defaults to 'Sheet1' if empty
     * @param array $row Flat ordered array of values
     * @return true
     * @throws Exception On cURL error or non-200 API response
     */
    public function appendRow($credentials_json, $spreadsheet_id, $sheet_id, $row)
    {
        $access_token = $this->getAccessToken($credentials_json);

        $sheet_name   = !empty($sheet_id) ? $sheet_id : 'Sheet1';
        $range        = rawurlencode("'{$sheet_name}'!A2");
        $api_url      = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/{$range}:append?valueInputOption=RAW&insertDataOption=INSERT_ROWS";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['values' => [$row]]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $access_token,
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);

        $response  = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($curl_error) {
            throw new Exception("cURL error: {$curl_error}");
        }
        if ($http_code !== 200) {
            throw new Exception("Google Sheets API error (HTTP {$http_code}): {$response}");
        }

        return true;
    }

    /**
     * Read all rows of a sheet as plain strings (values as displayed in the sheet).
     *
     * @param string $credentials_json Service account credentials JSON string
     * @param string $spreadsheet_id Spreadsheet ID (not URL)
     * @param string $sheet_id Sheet name; defaults to 'Sheet1' if empty
     * @return array[] Rows (arrays of strings); trailing empty cells are omitted by the API
     * @throws Exception On cURL error or non-200 API response (code = HTTP status)
     */
    public function readRows($credentials_json, $spreadsheet_id, $sheet_id)
    {
        $access_token = $this->getAccessToken($credentials_json);

        $sheet_name = !empty($sheet_id) ? $sheet_id : 'Sheet1';
        $range      = rawurlencode("'" . str_replace("'", "''", $sheet_name) . "'");
        $api_url    = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/{$range}";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $access_token]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);

        $response   = curl_exec($ch);
        $http_code  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($curl_error) {
            throw new Exception("cURL error: {$curl_error}");
        }
        if ($http_code !== 200) {
            throw new Exception("Google Sheets API error (HTTP {$http_code}): {$response}", $http_code);
        }

        $data = json_decode($response, true);
        return is_array($data['values'] ?? null) ? $data['values'] : [];
    }
}
