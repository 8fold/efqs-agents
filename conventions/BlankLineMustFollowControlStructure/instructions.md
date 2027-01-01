---
applyTo: "**/*.php"
---

# Blank lines MUST follow control structures

## Directive

- An `if`, `foreach`, `for`, `while`, `do...while`, `switch`, or `try` MUST be followed by a blank line when another statement follows in the same block.
- The complete structure includes attached `else`, `elseif`, `catch`, `finally`, and the `while` continuation of `do...while`; no blank line separates those continuations.
- A braced structure ends at its final closing brace. An unbraced statement ends at its terminating semicolon.
- No diagnostic is required when the next meaningful token closes the containing block or when no statement follows at end-of-file.
- A comment attached to the following statement belongs to that statement; the blank line goes after the completed control structure and before the comment.
- One or more blank lines satisfy the rule. `match` expressions are out of scope.

## Rationale

Separating a completed control-flow block from subsequent statements makes the block boundary visible during review. Requiring the blank line after the entire structure preserves that separation without imposing spacing immediately after its opening keyword or between attached continuations.

## Examples

```php
// Noncompliant
if ($value === null) {
    return;
}
$value = getDefaultValue();

// Compliant
if ($value === null) {
    return;
}

$value = getDefaultValue();
```

PHPStan diagnostics use the non-ignorable identifier `efqs.blankLineMustFollowControlStructure`. PHPCS reports an error; consumers should disable annotations when enforcing this MUST convention.
