---
applyTo: "**/*.php"
---

# Classes MUST declare rationale

## Directive

- Classes declared `abstract` MUST be decorated with the `AbstractRationale` attribute.

## Rationale

Ensures composition over inheritance and prevents unintended class extension.

## Examples

### PHP

```php
// non-compliant
abstract class User {}

// Compliant

use Eightfold\Efqs\Contracts\AbstractRationale;

#[AbstractRationale(‘Required by framework’)]
abstract class User {}
```
