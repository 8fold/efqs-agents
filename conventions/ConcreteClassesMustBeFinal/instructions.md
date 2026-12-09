---
applyTo: "**/*.php"
---

# Concrete classes MUST be final

## Directive

- Concrete named classes MUST be declared `final`.
- Abstract classes are outside this convention's scope.
- Classes decorated with PHP's built-in `#[\Attribute]` marker are exempt from
  the finality requirement, including imported and aliased spellings.

## Rationale

Enforces finality for every concrete class.

## Examples

### PHP

```php
// non-compliant
class User {}

// Compliant
final class User {}
```
