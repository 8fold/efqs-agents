---
applyTo: "**/*.php"
---

# CompositeOperandsMustBeInParentheses

## Directive

- When an expression combines `&&` and `||`, parenthesize the nested logical expression to make the intended grouping explicit.
- A chain of the same logical operator does not require additional parentheses.
- A comparison used as a logical operand does not require its own parentheses.

## Rationale

Explicit grouping makes the intended order of mixed logical operations clear without adding parentheses that do not clarify logical grouping.

## Examples

### PHP

```php
// Noncompliant
if ($isReady && $hasAccess || $isAdmin) {
}

// Compliant
if (($isReady && $hasAccess) || $isAdmin) {
}

if ($isReady && $hasAccess && $isVerified) {
}

if ($age >= 18 && $hasAccess) {
}
```
