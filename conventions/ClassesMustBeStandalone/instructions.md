---
applyTo: "**/*.php"
---

# Classes MUST be standalone

## Directive

- Concrete classes MUST be declared `final`.
- Concrete classes MUST NOT extend another class.
- Abstract classes are outside this convention: they cannot be declared
  `final`.
- Interfaces, traits, enums, anonymous classes, and classes carrying
  PHP's built-in `#[\Attribute]` marker are outside this convention.

## Rationale

Enforces composition over inheritance and prevents unintended class extension.
The convention combines the finality and no-inheritance requirements so a
concrete class has one explicit standalone contract.

## Examples

```php
// Noncompliant
class User {}
class Admin extends User {}

// Compliant
final class User {}

// Outside this convention
abstract class Base {}
```
