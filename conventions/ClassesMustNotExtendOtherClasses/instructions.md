--- 
applyTo: "**/*.php"
---

# Classes MUST NOT extend other classes

Alternative: Classes MUST NOT extend other classes.

## Directive 

- Classes MUST NOT extend another class (`extends`). Use interface implementation or composition instead. 

## Rationale 

Prevents tight coupling, fragile base class hierarchies, and deep inheritance trees by enforcing composition over class inheritance. 

## Examples 

### PHP 

```php 

// Non-compliant 
class AdminUser extends User {} 

// Compliant 
class AdminUser implements UserContract {}
```