---
applyTo: "**/*.php"
---

# Loops SHOULD NOT be nested

## Directive

- Loops SHOULD NOT be nested at depth two or greater.
- Treat `foreach`, `for`, `while`, and `do...while` as loops.
- A loop inside a closure or arrow-function scope is not nested with a loop outside that callable.
- Prefer a named operation, a precomputed combination, or `yield from` when flattening a nested operation.
- A small, deliberate nest MAY be retained when it is clearer than the extracted form; suppress the analyzer diagnostic with the native PHPStan or PHPCS mechanism and leave the reason visible in the review.

## Rationale

Each nested loop multiplies the control-flow state a reader must track. The data-provider pattern is a common failure mode: several nested `foreach` statements make the reader simulate a cartesian product instead of reading a named operation. This is a SHOULD rather than a MUST because small fixed grids and pairwise comparisons can be the clearest expression; the diagnostic is a prompt to verify that choice, not a demand to remove every nest.

## Examples

### PHP

```php
// Noncompliant
foreach ($modes as $mode) {
    foreach ($cases as $case => $value) {
        yield "$mode: $case" => [$mode, $value];
    }
}

// Compliant
foreach ($modes as $mode) {
    yield from self::casesFor($mode, $cases);
}
```

PHPStan diagnostics use the ignorable identifier `efqs.loopsShouldNotBeNested`, so a justified exception can use `@phpstan-ignore efqs.loopsShouldNotBeNested`. PHPCS reports a warning and honors its native `phpcs:ignore` and warning-configuration mechanisms.
