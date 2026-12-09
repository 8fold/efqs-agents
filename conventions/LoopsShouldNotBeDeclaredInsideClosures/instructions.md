---
applyTo: "**/*.php"
---

# Loops SHOULD NOT be declared inside closures

## Directive

- Literal `foreach`, `for`, `while`, and `do...while` statements SHOULD NOT be declared inside a closure body.
- Treat the loop statement itself as the diagnostic target; a loop inside a closure is not made compliant by being reached from an outer loop.
- Arrow functions have expression bodies and cannot contain statement loops directly. Array, SPL, and other callable-based iteration that mirrors a loop is not a literal loop statement and stays out of scope.
- A generator closure containing `yield` is an intrinsic exception: its literal loops are needed to produce the generator and are not reported.
- A deliberate early-exit loop with multiple bail conditions and accumulated state MAY be retained when extraction makes the operation less clear. Suppress the SHOULD diagnostic with the native analyzer mechanism and state which extraction or pipeline alternative was declined and why.
- This convention scrutinizes the literal loop inside the callable body. The callable boundary remains intrinsic here; the separate `LoopsShouldNotBeNested` convention's closure carve-out continues to mean that the loops are not nested for that convention.

## Rationale

A closure can hide a literal loop behind a callback boundary without changing the loop's control-flow cost. The callback may read like a pipeline while still requiring the reader to track mutable iteration state. Prefer an array or SPL operation, a named operation, or an extracted method when the operation is not a generator or a deliberate early-exit search.

## Examples

### PHP

```php
// Noncompliant
$normalize = static function (array $items): array {
    $out = [];
    foreach ($items as $item) {
        $out[] = $item->normalize();
    }
    return $out;
};

// Compliant
$normalize = static fn (array $items): array => array_map(
    static fn ($item) => $item->normalize(),
    $items,
);

// Compliant generator exception
$values = static function (array $items): iterable {
    foreach ($items as $item) {
        yield $item;
    }
};
```

PHPStan diagnostics use the ignorable identifier `efqs.loopsShouldNotBeDeclaredInsideClosures`, so a justified early-exit exception can use that identifier. PHPCS reports a warning and honors its native `phpcs:ignore` and warning-configuration mechanisms.
