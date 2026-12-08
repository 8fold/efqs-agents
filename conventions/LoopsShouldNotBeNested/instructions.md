---
applyTo: "**/*.php"
---

# Loops SHOULD NOT be nested

## Directive

- Loops SHOULD NOT be nested at depth two or greater.
- Treat `foreach`, `for`, `while`, and `do...while` as loops.
- A loop inside a closure or arrow-function scope is not nested with a loop outside that callable. This carve-out exists so pipelines read as pipelines; the trade-off is that an outer loop statement whose inner loop hides inside `array_map(fn…)` stays silent — the nesting is still there, so reach for extraction before reaching for a closure.
- The commonest real structure is an inner loop that consumes outer-loop variables. Variable exposure defeats pipelines (captures make `array_map` bodies worse) but not extraction: the exposed variables simply become the named operation's parameters.
- Prefer a named operation, a precomputed combination, or `yield from` when flattening a nested operation.
- A small, deliberate nest MAY be retained when it is clearer than the extracted form; suppress the analyzer diagnostic with the native PHPStan or PHPCS mechanism and leave the reason visible in the review. The reason is adequate only when it names which remedy was declined (extraction, precomputation, `yield from`, pipeline) and why it is worse here — a reason that redescribes the visible code is not a reason.
- Data-provider grids in tests are the standing exception when the cases are the test: a fixed grid of named cases can be the clearest expression at any size, provided the suppression reason says so.

## Rationale

Each nested loop multiplies the control-flow state a reader must track. The data-provider pattern is the canonical example of a nest that asks the reader to simulate a cartesian product instead of reading a named operation — and also the pattern most likely to be clearer as a grid when the cases are the point of the test. This is a SHOULD rather than a MUST because that judgment is contextual; the diagnostic is a prompt to verify the choice, and the suppression reason is where the verification shows.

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
