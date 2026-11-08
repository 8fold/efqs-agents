---
applyTo: "**/*.php"
---

# TernaryOperatorsMustNotBeInSwitchOrMatch

## Directive

- MUST keep ternary operators out of the subject expression of `switch` and `match`.
- This includes full ternaries (`? :`) and shorthand ternaries (`?:`).
- A ternary nested anywhere inside a `switch` or `match` subject is noncompliant.
- Assign the ternary result to a named variable before switching or matching on it.
- Ternaries outside `switch` and `match` subjects are unaffected.
- Null coalescing (`??`) is not a ternary and is unaffected.

## Rationale

A ternary inside a switch or match subject forces the reader to hold two branchings — the ternary's and the selection's — in one expression. Extracting the result names the intermediate value and flattens the read.

## Examples

### PHP

```php
// Noncompliant
switch (($flag) ? 'ready' : 'waiting') {
}

$result = match (($status) ?: 'unknown') {
    'ready' => true,
    default => false,
};

// Compliant
$state = ($flag) ? 'ready' : 'waiting';
switch ($state) {
}

$subject = ($status) ?: 'unknown';
match ($subject) {
    'ready' => true,
    default => false,
};
```
