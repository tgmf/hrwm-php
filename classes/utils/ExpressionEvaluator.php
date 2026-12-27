<?php
/**
 * ExpressionEvaluator - safe arithmetic for {= expr} variable expressions
 *
 * Supports: + - * / %, unary minus, parentheses,
 * round(x[, n]), floor(x), ceil(x), abs(x), min(a, b, ...), max(a, b, ...)
 *
 * Variables holding a date (see DateValue) take part in + and -, with the other operand in seconds:
 * date + n / n + date / date - n -> date in the same format, date - date -> seconds.
 * Any other operator or function on a date is an error.
 *
 * Text: "string literals" and '&' join operands as text (lower precedence than arithmetic): date & " " & time.
 * Variables keep their original text in '&' (e.g. "05"), numbers are formatted like the result.
 * Text can't be used in arithmetic.
 *
 * Comparisons: == != > >= < <= (lowest precedence, one per expression or parentheses) return 1 or 0.
 * See compare() for how operands are matched.
 *
 * Identifiers are variable names as used in {var} syntax: score, quiz_1:bonus, agg.sum.x, promo:agg.sum.x.
 * Values are resolved by the caller (VariableManager) and passed in; this class never touches the DB
 * and never uses eval().
 */
/** A variable's raw text, kept until we know whether it is used as a number, a date or text */
class ExpressionText
{
    public $raw;

    public function __construct(string $raw)
    {
        $this->raw = $raw;
    }
}

class ExpressionEvaluator
{
    private const TOKEN_REGEX = '/\s*(?:(\d+(?:\.\d+)?)|([a-zA-Z_][a-zA-Z0-9_.]*(?::[a-zA-Z_][a-zA-Z0-9_.]*)?)|([=!<>]=|[-+*\/%(),&<>])|"([^"]*)")/A';

    private $tokens = [];
    private $pos = 0;
    private $values = [];
    private $dateFormat = null;

    /**
     * Variable names referenced in the expression (identifiers not followed by '(')
     *
     * @param string $expr
     * @return array Unique identifiers; empty if the expression can't be tokenized
     */
    public static function identifiers(string $expr): array
    {
        $tokens = self::tokenize($expr);
        if ($tokens === null) {
            return [];
        }

        $ids = [];
        foreach ($tokens as $i => $token) {
            $next = $tokens[$i + 1] ?? null;
            if ($token['type'] === 'ident' && !($next && $next['value'] === '(')) {
                $ids[$token['value']] = true;
            }
        }
        return array_keys($ids);
    }

    /**
     * Evaluate expression
     *
     * @param string $expr
     * @param array $values Identifier => raw value (non-numeric values count as 0)
     * @param string|null $dateFormat Bot's date format, see DateValue::parse
     * @return float|DateValue|string|null Null on syntax error, unknown function, division by zero or invalid date/text math
     */
    public static function evaluate(string $expr, array $values, ?string $dateFormat = null)
    {
        $tokens = self::tokenize($expr);
        if (empty($tokens)) {
            return null;
        }

        $evaluator = new self();
        $evaluator->tokens = $tokens;
        $evaluator->values = $values;
        $evaluator->dateFormat = $dateFormat;

        try {
            $result = $evaluator->parseExpr();
            if ($evaluator->pos !== count($tokens)) {
                return null;
            }
            if ($result instanceof ExpressionText) {
                $result = $evaluator->operand($result);
            }
            if (is_float($result) && !is_finite($result)) {
                return null;
            }
            return $result;
        } catch (RuntimeException $e) {
            return null;
        }
    }

    /**
     * Format result: integers without decimals, floats without trailing zeros, always '.' as separator
     */
    public static function format($result): string
    {
        if ($result instanceof DateValue) {
            return $result->toString();
        }
        if (is_string($result)) {
            return $result;
        }
        if (floor($result) == $result && abs($result) < 1e15) {
            return (string)(int)$result;
        }
        return rtrim(rtrim(sprintf('%.10F', $result), '0'), '.');
    }

    private static function tokenize(string $expr): ?array
    {
        $tokens = [];
        $offset = 0;
        $length = strlen($expr);

        while ($offset < $length) {
            if (trim(substr($expr, $offset)) === '') {
                break;
            }
            if (!preg_match(self::TOKEN_REGEX, $expr, $m, 0, $offset)) {
                return null;
            }
            if (isset($m[4])) {
                $tokens[] = ['type' => 'str', 'value' => $m[4]];
            } elseif (isset($m[1]) && $m[1] !== '') {
                $tokens[] = ['type' => 'num', 'value' => $m[1]];
            } elseif (isset($m[2]) && $m[2] !== '') {
                $tokens[] = ['type' => 'ident', 'value' => $m[2]];
            } else {
                $tokens[] = ['type' => 'op', 'value' => $m[3]];
            }
            $offset += strlen($m[0]);
        }

        return $tokens;
    }

    // expr := concat (('=='|'!='|'>'|'>='|'<'|'<=') concat)?   -- the result is 1 or 0
    private function parseExpr()
    {
        $left = $this->parseConcat();
        $op = $this->peekOp();
        if (!in_array($op, ['==', '!=', '>', '>=', '<', '<='], true)) {
            return $left;
        }
        $this->pos++;
        $order = $this->compare($left, $this->parseConcat());
        switch ($op) {
            case '==': $matched = $order === 0; break;
            case '!=': $matched = $order !== 0; break;
            case '>':  $matched = $order > 0; break;
            case '>=': $matched = $order >= 0; break;
            case '<':  $matched = $order < 0; break;
            default:   $matched = $order <= 0;
        }
        return $matched ? 1.0 : 0.0;
    }

    /**
     * Two dates compare by moment, two numbers as numbers. A number and a non-numeric variable compare
     * as numbers too (the variable counts as 0, as in arithmetic). Everything else, including
     * a number or a date against a "literal", compares as text: 0 == "abc" is false.
     *
     * @return int -1, 0 or 1
     */
    private function compare($left, $right): int
    {
        $hasText = is_string($left) || is_string($right);
        // Numbers go through format(), so 0.1 + 0.2 == 0.3
        $left = $this->toText($left);
        $right = $this->toText($right);

        $leftDate = DateValue::parse($left, $this->dateFormat);
        $rightDate = DateValue::parse($right, $this->dateFormat);
        if ($leftDate && $rightDate) {
            return $leftDate->timestamp <=> $rightDate->timestamp;
        }

        $leftIsNum = self::isNumber($left);
        $rightIsNum = self::isNumber($right);
        $asNumbers = ($leftIsNum && $rightIsNum)
            || (($leftIsNum || $rightIsNum) && !$hasText && !$leftDate && !$rightDate);

        return $asNumbers
            ? self::toNumber($left) <=> self::toNumber($right)
            : strcmp($left, $right) <=> 0;
    }

    // concat := sum ('&' sum)*   -- '&' joins operands as text, the result is a string
    private function parseConcat()
    {
        $left = $this->parseSum();
        if ($this->peekOp() !== '&') {
            return $left;
        }
        $text = $this->toText($left);
        while ($this->peekOp() === '&') {
            $this->pos++;
            $text .= $this->toText($this->parseSum());
        }
        return $text;
    }

    // sum := term (('+'|'-') term)*
    // Dates (DateValue, UTC seconds): date +/- number = date in the same format, date - date = seconds
    private function parseSum()
    {
        $left = $this->parseTerm();
        while (($op = $this->peekOp()) === '+' || $op === '-') {
            $this->pos++;
            $right = $this->parseTerm();
            $left = $this->addOrSubtract($op, $left, $right);
        }
        return $left;
    }

    private function toText($value): string
    {
        if ($value instanceof ExpressionText) {
            return $value->raw;
        }
        return is_string($value) ? $value : self::format($value);
    }

    // Number or date out of an operand; variable text counts as a number (0 if not numeric), string literals can't
    private function operand($value)
    {
        if ($value instanceof ExpressionText) {
            return DateValue::parse($value->raw, $this->dateFormat) ?? self::toNumber($value->raw);
        }
        if (is_string($value)) {
            throw new RuntimeException('Text in arithmetic');
        }
        return $value;
    }

    private function addOrSubtract(string $op, $left, $right)
    {
        $left = $this->operand($left);
        $right = $this->operand($right);
        $leftIsDate = $left instanceof DateValue;
        $rightIsDate = $right instanceof DateValue;

        if (!$leftIsDate && !$rightIsDate) {
            return $op === '+' ? $left + $right : $left - $right;
        }
        if ($leftIsDate && $rightIsDate) {
            if ($op === '+') {
                throw new RuntimeException('Cannot add two dates');
            }
            return (float)($left->timestamp - $right->timestamp);
        }
        if ($leftIsDate) {
            $seconds = $op === '+' ? $right : -$right;
            return new DateValue($left->timestamp + (int)round($seconds), $left->format);
        }
        if ($op === '-') {
            throw new RuntimeException('Cannot subtract a date from a number');
        }
        return new DateValue($right->timestamp + (int)round($left), $right->format);
    }

    // term := unary (('*'|'/'|'%') unary)*
    private function parseTerm()
    {
        $left = $this->parseUnary();
        while (($op = $this->peekOp()) === '*' || $op === '/' || $op === '%') {
            $this->pos++;
            $left = $this->number($left);
            $right = $this->number($this->parseUnary());
            if ($op === '*') {
                $left = $left * $right;
            } else {
                if ($right == 0) {
                    throw new RuntimeException('Division by zero');
                }
                $left = $op === '/' ? $left / $right : fmod($left, $right);
            }
        }
        return $left;
    }

    // unary := '-' unary | primary
    private function parseUnary()
    {
        if ($this->peekOp() === '-') {
            $this->pos++;
            return -$this->number($this->parseUnary());
        }
        return $this->parsePrimary();
    }

    private function number($value): float
    {
        $value = $this->operand($value);
        if ($value instanceof DateValue) {
            throw new RuntimeException('Operator is not applicable to dates');
        }
        return $value;
    }

    // primary := number | ident | func '(' args ')' | '(' expr ')'
    private function parsePrimary()
    {
        $token = $this->tokens[$this->pos] ?? null;
        if ($token === null) {
            throw new RuntimeException('Unexpected end of expression');
        }
        $this->pos++;

        if ($token['type'] === 'num') {
            return (float)$token['value'];
        }

        if ($token['type'] === 'ident') {
            if ($this->peekOp() === '(') {
                $this->pos++;
                return $this->callFunction($token['value'], $this->parseArgs());
            }
            return new ExpressionText((string)($this->values[$token['value']] ?? ''));
        }

        if ($token['type'] === 'str') {
            return $token['value'];
        }

        if ($token['value'] === '(') {
            $result = $this->parseExpr();
            $this->expect(')');
            return $result;
        }

        throw new RuntimeException('Unexpected token: ' . $token['value']);
    }

    private function parseArgs(): array
    {
        $args = [];
        if ($this->peekOp() === ')') {
            $this->pos++;
            return $args;
        }
        do {
            $args[] = $this->parseExpr();
            $op = $this->peekOp();
            $this->pos++;
        } while ($op === ',');

        if ($op !== ')') {
            throw new RuntimeException('Expected )');
        }
        return $args;
    }

    private function callFunction(string $name, array $args): float
    {
        $count = count($args);
        $args = array_map([$this, 'number'], $args);
        switch (strtolower($name)) {
            case 'round':
                if ($count < 1 || $count > 2) break;
                return round($args[0], (int)($args[1] ?? 0));
            case 'floor':
                if ($count !== 1) break;
                return floor($args[0]);
            case 'ceil':
                if ($count !== 1) break;
                return ceil($args[0]);
            case 'abs':
                if ($count !== 1) break;
                return abs($args[0]);
            case 'min':
                if ($count < 1) break;
                return min($args);
            case 'max':
                if ($count < 1) break;
                return max($args);
        }
        throw new RuntimeException("Unknown function or wrong arguments: {$name}/{$count}");
    }

    private function peekOp(): ?string
    {
        $token = $this->tokens[$this->pos] ?? null;
        return ($token && $token['type'] === 'op') ? $token['value'] : null;
    }

    private function expect(string $op): void
    {
        if ($this->peekOp() !== $op) {
            throw new RuntimeException("Expected {$op}");
        }
        $this->pos++;
    }

    private static function isNumber($value): bool
    {
        return is_numeric(str_replace(',', '.', trim((string)$value)));
    }

    private static function toNumber($value): float
    {
        return self::isNumber($value) ? (float)str_replace(',', '.', trim((string)$value)) : 0.0;
    }
}
