---
applyTo: "**/*.php"
---

# Concrete classes without inheritance MUST be final

## Directive

- Concrete named classes without an `extends` clause MUST be declared `final`.
- Concrete named classes with an `extends` clause are outside this convention's scope.
- Abstract classes are outside this convention's scope.
- Classes decorated with PHP's built-in `#[\Attribute]` marker are exempt from
  the finality requirement, including imported and aliased spellings.

## Rationale

Enforces finality by default for concrete classes that do not explicitly inherit from another class.

## Examples

### PHP

```php
// non-compliant
class User {}

// Compliant
final class User {}

// outside this convention's scope
class Child extends Base {}
```
