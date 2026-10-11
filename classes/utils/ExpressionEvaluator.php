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
 * Identifiers are variable names as used in {var} syntax: score, quiz_1:bonus, agg.sum.x, promo:agg.sum.x.
 * Values are resolved by the caller (VariableManager) and passed in; this class never touches the DB
 * and never uses eval().
 */
class ExpressionEvaluator
{
    private const TOKEN_REGEX = '/\s*(?:(\d+(?:\.\d+)?)|([a-zA-Z_][a-zA-Z0-9_.]*(?::[a-zA-Z_][a-zA-Z0-9_.]*)?)|([-+*\/%(),]))/A';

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
     * @return float|DateValue|null Null on syntax error, unknown function, division by zero or invalid date math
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
            if (isset($m[1]) && $m[1] !== '') {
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

    // expr := term (('+'|'-') term)*
    // Dates (DateValue, UTC seconds): date +/- number = date in the same format, date - date = seconds
    private function parseExpr()
    {
        $left = $this->parseTerm();
        while (($op = $this->peekOp()) === '+' || $op === '-') {
            $this->pos++;
            $right = $this->parseTerm();
            $left = $this->addOrSubtract($op, $left, $right);
        }
        return $left;
    }

    private function addOrSubtract(string $op, $left, $right)
    {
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
            $right = $this->parseUnary();
            $this->requireNumbers($left, $right);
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
            $operand = $this->parseUnary();
            $this->requireNumbers($operand);
            return -$operand;
        }
        return $this->parsePrimary();
    }

    private function requireNumbers(...$operands): void
    {
        foreach ($operands as $operand) {
            if ($operand instanceof DateValue) {
                throw new RuntimeException('Operator is not applicable to dates');
            }
        }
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
            $raw = $this->values[$token['value']] ?? '';
            return DateValue::parse($raw, $this->dateFormat) ?? self::toNumber($raw);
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
        $this->requireNumbers(...$args);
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

    private static function toNumber($value): float
    {
        $value = str_replace(',', '.', trim((string)$value));
        return is_numeric($value) ? (float)$value : 0.0;
    }
}
