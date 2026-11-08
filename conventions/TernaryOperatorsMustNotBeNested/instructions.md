---
applyTo: "**/*.php"
---

# Ternary operators MUST NOT be nested

## Directive

- MUST keep ternary operators out of every other ternary expression.
- This includes nesting in the condition, then branch, and else branch.
- The ban applies to full ternaries (`? :`) and shorthand ternaries (`?:`).
- Formatting does not change compliance; indentation and line wrapping are presentation concerns.
- Extract the inner result to a named variable before using it in another ternary.
- For multi-way selection, use `match (true)` with visible arms instead of a ternary ladder.
- Null coalescing (`??`) is not a ternary and is unaffected.

## Rationale

A nested ternary is a hidden chained conditional regardless of which expression
position contains the inner operator. Extracting the intermediate result names
the decision and keeps each ternary expression to one branching level.

## Examples

### PHP

```php
// Noncompliant: a ternary is nested in the condition.
$label = (($isReady) ? 'ready' : 'waiting') === 'ready'
    ? 'active'
    : 'inactive';

// Noncompliant: a ternary is nested in a branch.
$label = ($isReady)
    ? (($hasAccess) ? 'full' : 'partial')
    : 'none';

// Compliant: extract the intermediate result.
$access = ($hasAccess) ? 'full' : 'partial';
$label = ($isReady) ? $access : 'none';

// Compliant: use visible arms for multi-way selection.
$label = match (true) {
    $isReady && $hasAccess => 'full',
    $isReady => 'partial',
    default => 'none',
};
```

There are no attribute exemptions. Suppression behavior follows the analyzer
configuration documented by the consumer; this MUST convention has no
per-expression opt-out.
