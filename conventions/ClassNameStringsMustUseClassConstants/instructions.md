---
applyTo: "**/*.php"
---

# Class-name strings MUST use class constants

## Directive

- Express a string literal that names an existing class as an imported `::class` constant.
- Detection is resolved-only: the class must exist in the analyzer's reflection model.
- Dynamic or conditionally available class names are exempt when the analyzer cannot resolve them; use the analyzer's suppression comment when a resolved diagnostic is intentional.
- Docblocks are exempt.

## Rationale

Class-name strings are invisible to rename refactors and do not provide the same static verification as a class constant. An imported `::class` constant keeps the dependency visible and lets the analyzer verify the class.

## Examples

### PHP

```php
// Noncompliant
private const string RULE = 'Eightfold\EfqsRules\PHPStanRuleMust';

// Compliant
use Eightfold\EfqsRules\PHPStanRuleMust;

private const string RULE = PHPStanRuleMust::class;
```
