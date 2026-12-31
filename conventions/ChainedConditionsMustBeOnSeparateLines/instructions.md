---
applyTo: "**/*.php"
---

# Chained Conditions Must Be On Separate Lines

## Directive

An `if` or `elseif` condition with three or more top-level operands, joined by two or more `&&`, `||`, `and`, or `or` operators, MUST place each operand on its own line. The operator leads each continuation line:

```php
if (
    $start !== false
    and $stop !== false
    and $stop !== null
) {
}
```

Two-operand chains remain on one line. A parenthesized subgroup counts as one operand and is not recursively split in this version. Loops are excluded because `LoopsMustBeDeclaredOnOneLine` governs loop headers. Ternaries are out of scope: a ternary condition long enough to want splitting is the signal to write an `if` statement.

## Rationale

One operand per line makes long conditions scannable while keeping the operator attached to the continuation it introduces. The two-operand exception preserves the compliant examples of `LogicalOperandsMustBeInParentheses`. The rule is token-level and is enforced independently by PHPStan and PHPCS; PSR-12 formats a multiline condition but does not require this split.

## Attribute exemptions

This is a MUST convention and has no attribute exemption.

## Examples

### Compliant

```php
if ($age >= 18 && $hasAccess) {
}

if (
    $start !== false
    and $stop !== false
    and $stop !== null
) {
}

if (($ready && $authorized) || $admin) {
}
```

### Noncompliant

```php
if ($start !== false and $stop !== false and $stop !== null) {
}
```

```php
if (
    $start !== false
    and $stop !== false and $stop !== null
) {
}
```
