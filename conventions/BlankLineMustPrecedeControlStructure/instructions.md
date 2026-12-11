---
applyTo: "**/*.php"
---

# Blank lines MUST precede control structures

## Directive

- An `if`, `foreach`, `for`, `while`, `do...while`, `switch`, or `try` preceded by another statement in the same block MUST have a blank line immediately above it.
- The first statement in a block is exempt.
- `else`, `elseif`, `catch`, `finally`, and the `while` continuation of `do...while` are attached continuations and are exempt.
- A comment block attached to a control structure is part of that structure; the blank line goes above the comment.
- `match` expressions are out of scope.

## Rationale

Separating sequential control-flow decisions makes the block structure visible during review. Requiring the blank line immediately before the structure, including before an attached comment, preserves that separation without imposing spacing inside a compound statement.

## Examples

```php
// Noncompliant
$value = getValue();
if ($value !== null) {
    useValue($value);
}

// Compliant
$value = getValue();

if ($value !== null) {
    useValue($value);
}
```

PHPStan diagnostics use the non-ignorable identifier `efqs.blankLineMustPrecedeControlStructure`. PHPCS reports an error; consumers should disable annotations when enforcing this MUST convention.
