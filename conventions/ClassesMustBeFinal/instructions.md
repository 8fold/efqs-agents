---
applyTo: "**/*.php"
---

# Classes MUST be final

## Directive

- Classes MUST be declared `final`.
- Classes decorated with PHP's built-in `#[\Attribute]` marker are exempt from
  the finality requirement, including imported and aliased spellings.

## Rationale

Enforces composition over inheritance and prevents unintended class extension.

## Examples

### PHP

```php
// non-compliant
class User {}

// Compliant
final class User {}
```
