---
applyTo: "**/*.php"
---

# Loops MUST be declared on one line

## Directive

- A `foreach`, `for`, or `while` loop header MUST fit on one source line from its opening parenthesis through its closing parenthesis.
- Do not wrap a loop header around a multiline call, array literal, parenthesized expression, or any other expression.
- Do not inspect `do...while` tails; the `while` condition belongs to the closing line by construction.
- Name or shorten expressions before the loop so the control-flow keyword, header, and bindings remain visible during a scan.

## Rationale

The loop header is the scan line: a reader needs the iteration expression and bindings together to understand the control flow. A wrapped header delays that information behind an arbitrary amount of expression construction and makes the loop harder to review.

## Examples

```php
// Noncompliant
foreach (
    getValues(
        $source,
    ) as $value
) {
    yield $value;
}

// Compliant
$values = getValues($source);
foreach ($values as $value) {
    yield $value;
}
```

PHPStan diagnostics use the non-ignorable identifier `efqs.loopsMustBeDeclaredOnOneLine`. PHPCS reports an error; consumers should not suppress this MUST convention. This convention composes with `LoopsMustIterateNamedExpressions`: both diagnostics may report the same wrapped header when it contains an anonymous expression.
