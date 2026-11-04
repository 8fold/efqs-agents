---
applyTo: "**/*.php"
---

# Classes MUST be final

## Directive

- Classes MUST be declared `final` unless explicitly declared `abstract`.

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
