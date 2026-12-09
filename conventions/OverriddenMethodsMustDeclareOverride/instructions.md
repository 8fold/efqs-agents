---
applyTo: "**/*.php"
---

# Overridden methods MUST declare Override

## Directive

- Non-constructor methods that override a concrete parent-class method MUST declare the native `Override` attribute.
- Interface implementations and implementations of abstract parent methods are contract satisfaction, not overrides, and are not required to declare `Override`.

## Rationale

An explicit override marker makes inheritance changes visible during review and lets static analysis distinguish intentional replacement of parent behavior from an independently named method.

## Examples

### PHP

```php
use Override;

class ParentClass
{
    public function save(): void {}
}

// Noncompliant
class ChildClass extends ParentClass
{
    public function save(): void {}
}

// Compliant
class MarkedChildClass extends ParentClass
{
    #[Override]
    public function save(): void {}
}
```

Traits do not override: a trait has no parent and no inheritance relationship of its own. The override relationship exists only in the class that uses the trait, so lifecycle-named trait methods such as `setUp()` and `tearDown()` take no `#[Override]`; the attribute belongs on the using class's own method. A trait that exists for reuse should expose an unannotated helper, with the class providing the annotated wrapper. Trait-use aliases are also not overrides, even when PHP propagates an attribute to the alias. Implementations of interface or abstract methods are exempt because they satisfy a declared contract rather than replace a concrete parent implementation. Constructors are exempt because the native attribute is not legal on constructors.

This scope is a deliberate narrowing of PHP's native `#[\Override]` semantics: the RFC (passed 22–1, explicitly modeled on Java's `@Override`) also licenses the attribute on interface and trait implementations. 8fold follows the C#/Swift/TypeScript reading instead, where interface and protocol conformance is contract satisfaction, distinct from overriding.
