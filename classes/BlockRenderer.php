<?php
/**
 * BLOCK RENDERER - block + vars -> ['text' => string, 'keyboard' => array|null, 'media_id' => int|null].
 * No side effects. A block without text and without media is never sent (Telegram would reject it).
 *
 * Variable replacement in the message text and in keyboard button texts. Needs the full
 * block row (block_tags are required for tag resolution inside VariableManager).
 */

class BlockRenderer
{
    private $objVariableManager;
    private $objSubscribers;
    private $objHistory;

    public function __construct($objVariableManager, $objSubscribers, $objHistory)
    {
        $this->objVariableManager = $objVariableManager;
        $this->objSubscribers     = $objSubscribers;
        $this->objHistory         = $objHistory;
    }

    /**
     * A target (next block key) may hold variables and expressions: "{next}", "{= step + 1}".
     * Plain keys are returned as they are.
     *
     * @param array $block The block the target belongs to (needed for tag resolution)
     * @return string|null The resolved key, null when the target was empty or resolved to nothing
     */
    public function resolveTarget($target, array $block, ExecutionContext $ctx)
    {
        if (!is_string($target) || strpos($target, '{') === false) {
            return $target;
        }

        // Also called outside the executor loop (button click, schedule pins): the target belongs to this block
        if (isset($block['state_key'])) {
            $ctx->vars['current_state'] = $block['state_key'];
        }

        $resolved = trim((string)$this->objVariableManager->replaceVarsInText(
            array_merge($block, ['message_text' => $target]),
            $ctx->chat_id,
            $ctx->vars,
            $this->objSubscribers,
            $this->objHistory
        ));

        return $resolved === '' ? null : $resolved;
    }

    /**
     * @param array       $block Row from FSM_states::getCurrentStep()[0]
     * @param string|null $error Validation error to show above the block text (botIndex only,
     *                           after a failed validation): the block is shown again so the
     *                           user sees the question and what was wrong with the answer
     */
    public function render(array $block, ExecutionContext $ctx, $error = null)
    {

        $text = $this->objVariableManager->replaceVarsInText(
            $block,
            $ctx->chat_id,
            $ctx->vars,
            $this->objSubscribers,
            $this->objHistory
        );
        $text = (string)$text;

        if ($error !== null && $error !== '') {
            // the block text is already HTML, the error text is not
            $text = '❗ ' . htmlspecialchars($error) . "\n\nПопробуйте еще раз.\n\n" . $text;
        }
        $keyboard_out = null;

        if (!empty($block['keyboard_json'])) {
            $keyboard = json_decode($block['keyboard_json'], true);
            if (is_array($keyboard)) {
                if (!empty($keyboard['inline_keyboard'])) {
                    foreach ($keyboard['inline_keyboard'] as &$row) {
                        foreach ($row as &$btn) {
                            unset($btn['points'], $btn['target']); // internal, resolved on click
                            if (isset($btn['text']) && strpos($btn['text'], '{') !== false) {
                                $btn['text'] = $this->objVariableManager->replaceVarsInText(
                                    array_merge($block, ['message_text' => $btn['text']]),
                                    $ctx->chat_id,
                                    $ctx->vars,
                                    $this->objSubscribers,
                                    $this->objHistory
                                );
                            }
                        }
                    }
                    unset($row, $btn);
                }
                $keyboard_out = $keyboard;
            }
        }

        return [
            // message_text after variable replacement; '' if empty
            'text'     => $text,
            // ['inline_keyboard' => [...]] with button texts replaced and `points` removed
            'keyboard' => $keyboard_out,
            'media_id' => !empty($block['media_id']) ? (int)$block['media_id'] : null,
        ];
    }
}
