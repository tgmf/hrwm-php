<?php
/**
 * SEND RESULT - normalized outcome of one delivery attempt through TelegramDispatcher
 *
 * Built from the raw Telegram response (array) or null when the HTTP call itself failed.
 * Classification when !ok: exactly one of isPermanent(), isTransient(), isRejected().
 */

class SendResult
{
    const RATE_LIMIT_DEADLINE = 'rate_limit_deadline';
    const CURL_FAILED         = 'curl_failed';

    /** @var bool Telegram returned ok: true */
    public $ok = false;
    /** @var int|null result.message_id when ok */
    public $message_id = null;
    /** @var int|null Telegram error_code; null on network or local failure */
    public $error_code = null;
    /** @var string Telegram description, or a local reason (CURL_FAILED, RATE_LIMIT_DEADLINE) */
    public $description = '';
    /** @var int|null parameters.retry_after on a 429 */
    public $retry_after = null;
    /** @var array|null Raw Telegram response, null if the call failed or never happened */
    public $raw = null;

    /**
     * @param array|null $response Decoded Telegram response, or null on a cURL failure
     */
    public static function fromResponse($response)
    {
        $r = new self();

        if (!is_array($response)) {
            $r->description = self::CURL_FAILED;
            return $r;
        }

        $r->raw         = $response;
        $r->ok          = !empty($response['ok']);
        $r->message_id  = isset($response['result']['message_id']) ? (int)$response['result']['message_id'] : null;
        $r->error_code  = isset($response['error_code']) ? (int)$response['error_code'] : null;
        $r->description = (string)($response['description'] ?? '');
        $r->retry_after = isset($response['parameters']['retry_after']) ? (int)$response['parameters']['retry_after'] : null;

        return $r;
    }

    /** No rate slot could be claimed before the deadline; nothing was sent. */
    public static function rateLimited()
    {
        $r = new self();
        $r->description = self::RATE_LIMIT_DEADLINE;
        return $r;
    }

    public function isRateLimited()
    {
        return !$this->ok && $this->description === self::RATE_LIMIT_DEADLINE;
    }

    /** The user can never receive messages from this bot. */
    public function isPermanent()
    {
        if ($this->ok) {
            return false;
        }
        if ($this->error_code === 403) {
            return true;
        }
        return $this->error_code === 400
            && (strpos($this->description, 'chat not found') !== false
                || strpos($this->description, 'user is deactivated') !== false);
    }

    /**
     * The user blocked the bot or deleted their account. Narrower than isPermanent(): somebody who never
     * started the bot (known only from a group) is unreachable too, but did not leave.
     */
    public function isBlockedByUser()
    {
        return $this->isPermanent()
            && (strpos($this->description, 'bot was blocked by the user') !== false
                || strpos($this->description, 'user is deactivated') !== false);
    }

    /** Might succeed later: network failure, 429, 5xx, or no rate slot. */
    public function isTransient()
    {
        if ($this->ok || $this->isPermanent()) {
            return false;
        }
        return $this->raw === null
            || $this->error_code === 429
            || ($this->error_code !== null && $this->error_code >= 500);
    }

    /** Telegram refused this particular message (bad HTML, edit target gone, too long). */
    public function isRejected()
    {
        return !$this->ok && !$this->isPermanent() && !$this->isTransient();
    }
}
