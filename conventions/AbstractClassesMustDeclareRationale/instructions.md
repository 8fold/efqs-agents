---
applyTo: "**/*.php"
---

# Abstract classes MUST declare rationale

## Directive

- Classes declared `abstract` MUST be decorated with the `AbstractRationale` attribute.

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

The `AbstractRationale` attribute is planned for `8fold/php-efqs-contracts` and does not exist yet; building it is this convention's Attribute layer.
