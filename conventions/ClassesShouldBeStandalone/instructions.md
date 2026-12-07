---
applyTo: "**/*.php"
---

# Classes SHOULD be standalone

## Directive

- Named, concrete classes SHOULD be declared `final`.
- A named, concrete, non-final class is compliant when it carries the
  `SubclassRationale` attribute at class level.
- Abstract classes are outside this convention unconditionally; a concrete
  class is never an extension point — extension points are declared with
  the `abstract` keyword.
- Interfaces, traits, enums, anonymous classes, and classes carrying PHP's
  built-in `#[\Attribute]` marker are outside this convention.
- This SHOULD convention has documented opt-outs through analyzer suppression.
- When the analyzer configuration already requires a rationale attribute on
  extending classes, this advisory stays silent on them: the advisory never
  repeats a demand a stronger convention makes.

## Rationale

Final-by-default prevents unintended inheritance. When a concrete class
intentionally remains extensible, an existing rationale attribute makes that
decision visible at the declaration site without introducing another marker.

## Examples

```php
use Eightfold\EfqsContracts\SubclassRationale;

// Noncompliant
class User {}

// Compliant
final class FinalUser {}

#[SubclassRationale('Adds role-based behavior to User')]
class AdminUser extends User {}

// Outside this convention
abstract class Base {}
#[\Attribute(\Attribute::TARGET_CLASS)]
class Marker {}
```

`SubclassRationale` is provided by `8fold/php-efqs-contracts`. The convention
does not prescribe the rationale string's format.
