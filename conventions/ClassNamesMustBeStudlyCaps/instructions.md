---
applyTo: "**/*.php"
---

# Class names MUST be StudlyCaps

## Directive

- Class names MUST be written in [StudlyCaps](../../../docs/glossary.md) at declaration and at every reference, including `use` imports, type declarations, `new`, `instanceof`, `extends`, `implements`, `catch`, static access, and the `::class` constant.
- Language-provided classes are not exempt: reference them in StudlyCaps even when the declared name is not StudlyCaps (for example, `StdClass`, not `stdClass`). The engine resolves class names case-insensitively, so the normalised casing is safe.
- A single trailing underscore is tolerated for reserved-word collisions (for example, PHP-Parser's `Class_`).
- Interface, trait, and enum names follow the same directive.

## Rationale

Class-casing consistency: every class reference reads as a class. Technically accurate for `stdClass` is its declared name; the convention deliberately overrides the engine's declared casing for language-provided classes, normalising to `StdClass` for consistency, which also works. One trade-off: the `::class` constant reflects the written casing (`StdClass::class` yields `"StdClass"`, while `stdClass::class` yields `"stdClass"`), so string comparisons against class names must be case-insensitive.

## Examples

### PHP

```php
// Noncompliant
$diagnostic = new stdClass();

// Compliant
$diagnostic = new StdClass();
```
