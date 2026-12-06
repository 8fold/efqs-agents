---
applyTo: "**/*.php"
---

# Subclasses MUST declare rationale

## Directive

- Named classes declared with an `extends` clause MUST be decorated with the `InheritanceRationale` attribute.
- Anonymous classes are exempt because they have no declaration name to which the attribute can attach.
- The attribute target is the class declaration; this convention does not add a clause-level target or duplicate the `ClassesShouldBeStandalone` preference.

## Rationale

Inheritance creates a coupling to a parent implementation and contract. Requiring a declared rationale makes the reason for choosing inheritance over composition visible at the declaration site.

## Examples

### PHP

```php
// Noncompliant
class AdminUser extends User {}

// Compliant

use Eightfold\EfqsContracts\InheritanceRationale;

#[InheritanceRationale('AdminUser adds role-based permissions to User')]
class AdminUser extends User {}
```

`InheritanceRationale` is provided by `8fold/php-efqs-contracts` and accepts one string rationale. Consumers may layer their own string-backed enum or structure over that value; this convention does not prescribe one.
