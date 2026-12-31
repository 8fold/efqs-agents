---
applyTo: "**/*.php"
---

# Logical operands MUST be in parentheses

## Directive

- When an expression combines logical conjunction (`&&` or `and`) and disjunction (`||` or `or`), parenthesize the nested logical expression to make the intended grouping explicit.
- A chain of the same logical operator does not require additional parentheses.
- A comparison used as a logical operand does not require its own parentheses.
- When `instanceof` is used as a logical operand, enclose the complete `instanceof` expression in parentheses.

## Rationale

Explicit grouping makes the intended order of mixed logical operations clear and distinguishes a complete `instanceof` operand from the logical expression that contains it.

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

// Noncompliant
if ($subject instanceof \stdClass && $hasAccess) {
}

// Compliant
if (($subject instanceof \stdClass) && $hasAccess) {
}

// Noncompliant
if ($isReady and $hasAccess or $isAdmin) {
}

// Compliant
if (($isReady and $hasAccess) or $isAdmin) {
}
```
