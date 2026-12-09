---
applyTo: "**/*.php"
---

# Loops MUST iterate named expressions

## Directive

- The expression consumed by a loop header MUST be a named variable or class constant.
- Report a direct anonymous array literal in a `foreach` iterable expression, or in an applicable `for`/`while` header condition or initializer expression.
- Do not inspect loop bodies, array literals nested inside named literals, or `do...while` loops.
- Name the collection before the loop so the data has an addressable home and the loop header states what it consumes.

## Rationale

An anonymous array literal in a loop header hides the collection's identity and makes the data harder to inspect, reuse, and review. Naming the expression makes the input visible at the point where control flow consumes it.

## Examples

```php
// Noncompliant
foreach ([1, 2, 3] as $value) {
    yield $value;
}

// Compliant
$values = [1, 2, 3];
foreach ($values as $value) {
    yield $value;
}
```

PHPStan diagnostics use the non-ignorable identifier `efqs.loopsMustIterateNamedExpressions`. PHPCS reports an error; consumers should not suppress this MUST convention.
