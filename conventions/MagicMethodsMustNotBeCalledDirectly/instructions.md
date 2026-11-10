---
applyTo: "**/*.php"
---

# Magic methods MUST NOT be called directly

## Directive

- MUST use the language construct implemented by a magic method instead of calling that magic method directly.
- The convention applies to the enumerated engine magic methods: `__construct`, `__destruct`, `__call`, `__callStatic`, `__get`, `__set`, `__isset`, `__unset`, `__sleep`, `__wakeup`, `__serialize`, `__unserialize`, `__toString`, `__invoke`, `__set_state`, `__clone`, and `__debugInfo`.
- A call to `parent::` for any enumerated magic method is compliant; this preserves the language-level parent-constructor and parent-dispatch forms.
- First-class method callables such as `$object->__toString(...)` are calls and are noncompliant.
- String and array callable references such as `'Class::__toString'` and `[$object, '__toString']` are references rather than calls and are outside this convention's detection boundary.
- User-declared `__`-prefixed methods outside the enumerated list, such as `__render()`, remain callable.
- There are no attribute exemptions. Suppression behavior follows the analyzer configuration documented by the consumer; for PHPCS, a MUST run disables annotations with `<arg name="ignore-annotations"/>`.

## Rationale

Magic methods are the engine's dispatch surface. Calling them directly bypasses the language construct they implement, couples callers to the implementation, and turns refactors (removing `__get` in favor of real properties or replacing `__toString` with an explicit formatter) into breaking changes for every direct caller. Direct calls also sidestep native level-1 handling of unknown magic methods and properties.

## Examples

### PHP

```php
// Noncompliant: call the language hook directly.
$string = $object->__toString();
$object->__invoke($argument);

// Compliant: use the construct implemented by the hook.
$string = (string) $object;
$object($argument);

// Compliant: parent dispatch is the language-level form.
parent::__construct();

// Compliant: this is a callable reference, not a call.
$callback = [$object, '__toString'];
```

Spaze's `disallowedMethodCalls` can approximate this convention in a consumer's PHPStan configuration, but it does not provide the settled method list, `parent::` exemption, shared message, non-ignorable PHPStan behavior, or PHPCS coverage. It is a consumer-side stopgap rather than the canonical implementation.
