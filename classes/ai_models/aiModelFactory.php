<?php

require_once(__DIR__ . '/BaseAIConnector.php');

/**
 * AIModelFactory - Instantiates AI connectors by model name
 */
class AIModelFactory
{
    /**
     * @param string      $model           e.g. 'gemini-3.8-flash', 'gemini-3.5-flash'
     * @param string|null $credentialsJson Google service account JSON (for Gemini models)
     * @param string|null $location        API region (for Gemini models)
     * @return BaseAIConnector
     * @throws Exception on unknown model
     */
    public static function create($model, $credentialsJson = null, $location = null): BaseAIConnector
    {
        if (strpos($model, 'gemini-') === 0) {
            require_once(__DIR__ . '/GeminiConnector.php');
            return new GeminiConnector($credentialsJson, $location, $model);
        }

        throw new Exception('[AIModelFactory] Unknown model: ' . $model);
    }
}