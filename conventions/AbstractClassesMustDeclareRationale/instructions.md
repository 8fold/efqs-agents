---
applyTo: "**/*.php"
---

# Abstract classes MUST declare rationale

## Directive

- Classes declared `abstract` MUST be decorated with the `AbstractRationale` attribute.
- Classes decorated with PHP's built-in `#[\Attribute]` marker are exempt from
  the rationale requirement, including imported and aliased spellings.

## Rationale

Abstract classes exist to be extended. Requiring a declared rationale forces the extension contract to be stated up front, so subclasses are designed against documented intent rather than convenience — and so `abstract` remains a deliberate exception to final-by-default.

## Examples

### PHP

```php
// Noncompliant
abstract class User {}

// Compliant

use Eightfold\EfqsContracts\AbstractRationale;

#[AbstractRationale('Required by framework')]
abstract class User {}
```

`AbstractRationale` is provided by `8fold/php-efqs-contracts` and accepts one string rationale. Consumers may layer their own string-backed enum or structure over that value; this convention does not prescribe one.
