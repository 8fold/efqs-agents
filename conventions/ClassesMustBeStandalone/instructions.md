---
applyTo: "**/*.php"
---

# Classes MUST be standalone

## Directive

- Concrete classes MUST be declared `final`.
- Concrete classes MUST NOT extend another class.
- Abstract classes are exempt when they comply with
  `AbstractClassesMustDeclareRationale`.
- Interfaces, traits, enums, anonymous classes, and classes decorated with
  PHP's built-in `#[\Attribute]` marker are outside this convention.

## Rationale

Enforces composition over inheritance and prevents unintended class extension.
The convention combines the finality and no-inheritance requirements so a
concrete class has one explicit standalone contract.

## Examples

```php
// non-compliant
class User {}
class Admin extends User {}

// Compliant
final class User {}
#[\AbstractRationale('Framework extension point.')]
abstract class Base {}
```
