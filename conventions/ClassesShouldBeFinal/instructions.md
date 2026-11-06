---
applyTo: "**/*.php"
---

# Classes SHOULD be final

## Directive

- Classes SHOULD be declared `final` unless explicitly declared `abstract`.

## Rationale

Ensures composition over inheritance and prevents unintended class extension.

## Examples

### PHP

```php
// Noncompliant
class User {}

// Compliant
final class User {}

abstract class User {}
```
