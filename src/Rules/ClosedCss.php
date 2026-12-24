<?php

namespace Rubeanie\CustomCss\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Catches brackets, quotes and comments left open, which can make browsers drop the CSS after them. */
class ClosedCss implements ValidationRule
{
    private const PAIRS = [')' => '(', ']' => '[', '}' => '{'];

    // Skips finished comments, strings, unquoted url()s and escapes, then matches what is left.
    private const TOKENS = <<<'REGEX'
        ~(?:
            /\*(?:[^*]++|\*(?!/))*+\*/
            | "(?:[^"\\\n]++|\\(?:\R|.))*+"
            | '(?:[^'\\\n]++|\\(?:\R|.))*+'
            | \burl\((?:[^"'()\\]++|\\.)*+\)
            | \\.
        )(*SKIP)(*FAIL) | /\* | ["'(){}[\]]~isx
        REGEX;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        preg_match_all(self::TOKENS, $value, $tokens, PREG_OFFSET_CAPTURE);

        $open = [];

        foreach ($tokens[0] as $token) {
            $opener = self::PAIRS[$token[0]] ?? null;

            if (in_array($token[0], self::PAIRS)) {
                $open[] = $token;
            } elseif ($opener !== null && $opener === (end($open)[0] ?? null)) {
                array_pop($open);
            } else {
                // If its opener is still waiting, the bracket opened last is the one missing its end.
                $open[] = in_array($opener, array_column($open, 0)) ? end($open) : $token;

                break;
            }
        }

        if ($open !== []) {
            [$token, $offset] = end($open);

            $fail(trans(isset(self::PAIRS[$token]) ? 'custom-css::strings.unexpected' : 'custom-css::strings.unclosed', [
                'token' => $token,
                'line' => substr_count($value, "\n", 0, $offset) + 1,
            ]));
        }
    }
}
