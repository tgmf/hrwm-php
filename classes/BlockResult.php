<?php
/**
 * BLOCK RESULT - outcome of one BlockExecutor::enter() (one chain of hops)
 *
 * Callers decide what to record from `status` plus `last_send`.
 */

class BlockResult
{
    /** The chain ended without waiting (no next_state, dead-end router/trigger, module block, missing block). */
    const COMPLETED         = 'completed';
    /** The chain stopped on a waiting block or on a schedule UI. */
    const WAITING           = 'waiting';
    /** The state check found a mismatch: someone else moved the user. */
    const STOPPED_EXTERNALLY = 'stopped_externally';
    /** The time budget ran out. */
    const BUDGET_EXCEEDED   = 'budget_exceeded';
    /** The user is banned; nothing was moved or sent. */
    const BANNED            = 'banned';
    /** A delivery failed permanently (blocked / deactivated / chat not found). */
    const FAILED            = 'failed';

    /** @var string One of the constants above */
    public $status = self::COMPLETED;
    /** @var string|null The last state key written by moveTo() in this chain */
    public $final_state_key = null;
    /** @var int[] Every message id the chain sent or edited, in order */
    public $message_ids = [];
    /** @var SendResult|null The last delivery attempt, null if nothing was sent */
    public $last_send = null;
    /** @var int Number of moveTo() calls */
    public $hops = 0;
    /** @var array vars at the end of the chain */
    public $vars = [];
}
