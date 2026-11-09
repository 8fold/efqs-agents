---
applyTo: "**/*.php"
---

# Files MUST NOT group imported class names

## Directive

- Import each class name with its own use declaration.
- Do not import class names with a group use declaration.

## Rationale

A grouped import list becomes difficult to read and to edit later. Expanding, removing, or reordering one member means unpicking the group.

## Examples

### PHP

```php
// Noncompliant
use PhpParser\Node\{Expr, Expr\BinaryOp};

// Compliant
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
```
