---
applyTo: "**/*.php"
---

# Subclasses MUST declare rationale

## Directive

- Named, concrete classes declared with an `extends` clause MUST be decorated with the `SubclassRationale` attribute.
- Abstract classes are outside this convention; their rationale as extension points is a separate concern.
- Anonymous classes are exempt because they have no declaration name to which the attribute can attach.
- The attribute target is the class declaration; the engine has no clause-level attribute target. This convention governs only the presence of the rationale attribute on extending classes; whether a class should extend at all is a separate concern.

## Rationale

Inheritance creates a coupling to a parent implementation and contract. Requiring a declared rationale makes the reason for choosing inheritance over composition visible at the declaration site.

## Examples

### PHP

```php
// Noncompliant
class AdminUser extends User {}

// Compliant

use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('AdminUser adds role-based permissions to User')]
class AdminUser extends User {}
```

`SubclassRationale` is provided by `8fold/php-efqs-contracts` and accepts one string rationale. Consumers may layer their own string-backed enum or structure over that value; this convention does not prescribe one.
