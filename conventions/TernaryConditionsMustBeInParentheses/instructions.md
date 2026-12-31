---
applyTo: "**/*.php"
---

# Ternary conditions MUST be in parentheses

## Directive

- MUST enclose every ternary condition in parentheses, immediately before `?`.
- This applies to the full ternary (`? :`) and the shorthand ternary (`?:`), including single-variable conditions.
- This applies in every expression context, whether or not the result is assigned.
- Parentheses around the entire ternary do not satisfy this requirement.
- Parentheses around the entire ternary are not required.
- Nested ternaries are not a compliant way to satisfy this convention; extract the inner decision before applying the outer ternary (see [TernaryOperatorsMustNotBeNested](../TernaryOperatorsMustNotBeNested/instructions.md)).
- Null coalescing (`??`) is not a ternary and is not affected.
- Logical grouping inside the parenthesized condition remains governed by [LogicalOperandsMustBeInParentheses](../LogicalOperandsMustBeInParentheses/instructions.md).

## Rationale

A uniform boundary makes the condition immediately visible without deciding whether individual condition shapes deserve an exception.

## Examples

### PHP

```php
// Noncompliant
$result = $isAdult ? 'adult' : 'minor';
$result = $age >= 18 ? 'adult' : 'minor';
$displayName = $name ?: 'anonymous';
return $isAdult ? 'adult' : 'minor';
$result = ($isAdult ? 'adult' : 'minor');

// Compliant
$result = ($isAdult) ? 'adult' : 'minor';
$result = ($age >= 18) ? 'adult' : 'minor';
$displayName = ($name) ?: 'anonymous';
return ($isAdult) ? 'adult' : 'minor';
$result = $name ?? 'anonymous';

$access = ($hasAccess) ? 'full' : 'partial';
$label = ($isReady) ? $access : 'none';
```
