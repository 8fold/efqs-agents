---
applyTo: "**/*.php"
---

# Concrete classes without inheritance MUST be final

## Directive

- Concrete named classes without an `extends` clause MUST be declared `final`.
- Named classes with an `extends` clause are governed by the
  `SubclassesMustDeclareRationale` convention; this convention is silent for
  that shape.
- Abstract classes are governed by the `AbstractClassesMustDeclareRationale`
  convention.
- Classes decorated with PHP's built-in `#[\Attribute]` marker are exempt from
  the finality requirement, including imported and aliased spellings.

## Rationale

Enforces composition over inheritance by default while leaving justified
inheritance to the subclass-rationale convention and explicit extension points
to the abstract-class rationale convention.

## Examples

### PHP

```php
// non-compliant
class User {}

// Compliant
final class User {}
```
