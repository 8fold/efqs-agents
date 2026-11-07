---
applyTo: "**/*.php"
---

# TernaryOperatorsMustNotBeInConditionals

## Directive

- MUST keep ternary operators out of the condition expression of `if`, `elseif`, `while`, `do…while`, and `for`.
- This includes full ternaries (`? :`) and shorthand ternaries (`?:`).
- A ternary nested inside a ternary condition within an if-family condition is noncompliant; standalone nesting is governed separately (see #93).
- `switch` and `match` subjects are not boolean conditions and are excluded.
- Assign the ternary result to a named variable before testing it.
- Null coalescing (`??`) is not a ternary and is unaffected.

## Rationale

A ternary inside a conditional forces the reader to hold two branchings — the
ternary's and the conditional's — in one expression. Extracting the result
names the intermediate value and flattens the read.

## Examples

### PHP

```php
// Noncompliant
if ($rank !== null && (($direction > 0) ? $rank <= $precedence : $rank < $precedence)) {
}

// Compliant
$withinPrecedence = ($direction > 0) ? $rank <= $precedence : $rank < $precedence;
if ($rank !== null && $withinPrecedence) {
}

$label = $isReady ? 'ready' : 'waiting';
if ($label === 'ready') {
}

switch ($status ? 'ready' : 'waiting') {
}

$subject = $status ? 'ready' : 'waiting';
match ($subject) {
    'ready' => true,
    default => false,
};
```
