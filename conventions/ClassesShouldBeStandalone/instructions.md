---
applyTo: "**/*.php"
---

# Classes SHOULD be standalone

## Directive

- Named, concrete classes SHOULD be declared `final`.
- A named, concrete, non-final class is compliant when it carries either the
  `AbstractRationale` or `SubclassRationale` attribute at class level.
- Abstract classes are outside this convention unconditionally.
- Interfaces, traits, enums, anonymous classes, and classes carrying PHP's
  built-in `#[\Attribute]` marker are outside this convention.
- This SHOULD convention has documented opt-outs through analyzer suppression.

## Rationale

Final-by-default prevents unintended inheritance. When a concrete class
intentionally remains extensible, an existing rationale attribute makes that
decision visible at the declaration site without introducing another marker.

## Examples

```php
use Eightfold\EfqsContracts\AbstractRationale;
use Eightfold\EfqsContracts\SubclassRationale;

// Noncompliant
class User {}

// Compliant
final class FinalUser {}

#[AbstractRationale('Required by the framework')]
class FrameworkExtensionPoint {}

#[SubclassRationale('Adds role-based behavior to User')]
class AdminUser extends User {}

// Outside this convention
abstract class Base {}
#[\Attribute(\Attribute::TARGET_CLASS)]
class Marker {}
```

`AbstractRationale` and `SubclassRationale` are provided by
`8fold/php-efqs-contracts`. The convention accepts either existing attribute
as its compliance path and does not prescribe the rationale string's format.
