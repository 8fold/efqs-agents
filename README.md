# 8fold Quality Suite for Agentic Development

Rules and development philosophy governing human–AI collaboration on 8fold software projects.

---

## Purpose

This package provides language-agnostic development principles and operational guidelines for AI coding assistants (such as GitHub Copilot, Claude Code, Cursor, Codex CLI, and Gemini CLI) working alongside humans on 8fold projects. While the philosophy applies regardless of programming language or specific framework, release 1.0 focuses primarily on GitHub Copilot integration within PHP environments.

## Installation

Install the package as a development dependency:

```bash
composer require --dev 8fold/efqs-agents
```

Or import files individually and incorporate them into your projects.

## Structure and usage

This package centers around development philosophy and agent instructions. It establishes guidelines for predictable, autonomous collaboration without enforcing runtime code changes. Canonical terms live in the [glossary](docs/glossary.md).

## Syncing into a consuming repository

The package ships `vendor/bin/efqs`, which pull-syncs canonical content into a consuming repository — agents are the primary consumer of this content, so the text must be present in the consumer rather than linked:

```bash
vendor/bin/efqs sync-docs           # docs/ into docs/8fold/
vendor/bin/efqs sync-instructions   # conventions/ and instructions/ into .github/instructions/ as 8fold-<Name>.instructions.md
vendor/bin/efqs sync-docs --check   # CI freshness check; exit 1 on drift
vendor/bin/efqs sync-docs --force   # overwrite locally modified synced files
vendor/bin/efqs sync-instructions --prune   # remove synced instructions your config no longer includes
```

Each synced file carries a first-line header recording the package version and a sha256 of its payload. A file you have not modified since its last sync accepts updates cleanly; a locally modified file is skipped with a warning unless `--force` is given. Files without the header are never touched.

### Choosing what to sync

The two surfaces have different defaults, because their content behaves differently: synced docs sit in `docs/8fold/` until someone reads them, while synced instructions steer the agent on every matching file. Docs are default-include-all; instructions are **strict opt-in** — nothing syncs until its slug is listed:

```json
"extra": {
    "efqs-agents": {
        "docs": { "exclude": ["git-workflow-and-change-classification.md"] },
        "instructions": {
            "include": ["ClassesShouldBeStandalone", "graphify"],
            "exclude": ["ConcreteClassesMustBeFinal"]
        }
    }
}
```

Docs are keyed by filename. Instructions are keyed by **slug** — the convention directory name (`ClassesShouldBeStandalone`) or the operational file's basename (`graphify`) — stable across upstream file renames. Filename-form entries (`8fold-<Slug>.instructions.md`) warn and match nothing.

Instructions behavior:

| Config state | Synced | Warnings |
| :--- | :--- | :--- |
| No `instructions` key, or no `include` | Nothing | The strict opt-in guidance |
| `include` only | Listed slugs only | Unlisted upstream slugs |
| `include` + `exclude` | Listed slugs | None for excluded slugs — `exclude` is the acknowledgement list for upstream slugs you have decided not to take |

On the instructions surface the config is the complete source of truth: a synced file whose slug leaves the include list is reported as `prunable`, counts as drift under `--check`, and is removed under `--prune`. This closes the silent-stranding failure of earlier versions, where an excluded-but-previously-synced instruction stayed on disk invisibly.

Docs behavior is unchanged: a doc syncs when it is not excluded and — when `include` is present — included. Exclusion is policy there: excluded docs are skipped even under `--force`, and an already-synced excluded doc is left in place rather than swept as stale.

The binary also cross-checks the instructions include list against the analyzers: a convention registered in `phpstan.neon` (`Eightfold\EfqsRules\<Slug>\PHPStanRule`) or `phpcs.xml` (`EfqsPHPCS.<Category>.<Slug>`) without its instruction included warns, as does a synced convention instruction with no registered analyzer — the triple registration becomes an adoption audit. Warnings never fail `--check`; only real drift does.

**Migrating from pre-0.4.0:** list the slugs you want in `instructions.include`, then run `vendor/bin/efqs sync-instructions --prune` once to sweep everything else.

### Tooling posture

Synced content is layered. Core docs and conventions are tooling-agnostic: nothing in them references any consumer-side tool. Tooling-specific operational content ships as clearly named, separately excludable layers, written defensively so they self-neutralize when the tool is absent. 8fold repositories are the default consumers and take the full set; consumers not adopting a tool exclude its layer with one line in the content map above, so adopting this package never obligates anyone to adopt 8fold's toolchain.

8fold's default toolchain includes a [graphify](https://github.com/Graphify-Labs/graphify) knowledge graph, and the package ships the matching operational instructions as part of `sync-instructions`: the `graphify` slug carries graph-first navigation and a two-track refresh — AST-only refreshes ride every commit at no API cost, while token-spending semantic extraction is human-gated and on-demand, never agent-initiated. Every rule is written defensively — it self-neutralizes when `graphify-out/graph.json` is absent — and under strict opt-in a consumer takes the file only by listing the `graphify` slug, so adopting this package never obligates anyone to adopt 8fold's toolchain.

## 8fold Conventions

<!-- @conventions:eightfold -->
<!-- This table is generated from config.php; do not edit. -->

| Convention | Agent | Style | Static analysis |
| :--- | :--- | :--- | :--- |
| [Abstract Classes Must Declare Rationale](conventions/AbstractClassesMustDeclareRationale/instructions.md) | available | true | true |
| [Blank Line Must Follow Control Structure](conventions/BlankLineMustFollowControlStructure/instructions.md) | available | true | true |
| [Chained Conditions Must Be On Separate Lines](conventions/ChainedConditionsMustBeOnSeparateLines/instructions.md) | available | true | true |
| [Class Name Strings Must Use Class Constants](conventions/ClassNameStringsMustUseClassConstants/instructions.md) | available | true | true |
| [Concrete Classes Must Be Final](conventions/ConcreteClassesMustBeFinal/instructions.md) | available | true | true |
| [Files Must Import Class Names](conventions/FilesMustImportClassNames/instructions.md) | available | true | true |
| [Files Must Not Group Imported Class Names](conventions/FilesMustNotGroupImportedClassNames/instructions.md) | available | true | true |
| [Logical Operands Must Be In Parentheses](conventions/LogicalOperandsMustBeInParentheses/instructions.md) | available | true | true |
| [Loops Must Be Declared On One Line](conventions/LoopsMustBeDeclaredOnOneLine/instructions.md) | available | true | true |
| [Loops Must Iterate Named Expressions](conventions/LoopsMustIterateNamedExpressions/instructions.md) | available | true | true |
| [Loops Should Not Be Declared Inside Closures](conventions/LoopsShouldNotBeDeclaredInsideClosures/instructions.md) | available | true | true |
| [Loops Should Not Be Nested](conventions/LoopsShouldNotBeNested/instructions.md) | available | true | true |
| [Magic Methods Must Not Be Called Directly](conventions/MagicMethodsMustNotBeCalledDirectly/instructions.md) | available | true | true |
| [Namespace Operator Must Not Be Used](conventions/NamespaceOperatorMustNotBeUsed/instructions.md) | available | true | true |
| [Subclasses Must Declare Rationale](conventions/SubclassesMustDeclareRationale/instructions.md) | available | true | true |
| [Ternary Conditions Must Be In Parentheses](conventions/TernaryConditionsMustBeInParentheses/instructions.md) | available | true | true |
| [Ternary Operators Must Not Be In Conditionals](conventions/TernaryOperatorsMustNotBeInConditionals/instructions.md) | available | true | true |
| [Ternary Operators Must Not Be In Switch Or Match](conventions/TernaryOperatorsMustNotBeInSwitchOrMatch/instructions.md) | available | true | true |
| [Ternary Operators Must Not Be Nested](conventions/TernaryOperatorsMustNotBeNested/instructions.md) | available | true | true |

### PHPStan

<!-- @conventions:phpstan-strict -->
<!-- This table is generated from config.php; do not edit. -->

| Toggle | State |
| :--- | :--- |
| `booleansInConditions` | adopted |
| `booleansInLoopConditions` | adopted |
| `closureUsesThis` | adopted |
| `disallowedBacktick` | adopted |
| `disallowedEmpty` | adopted |
| `disallowedImplicitArrayCreation` | adopted |
| `disallowedLooseComparison` | adopted |
| `disallowedShortTernary` | adopted |
| `dynamicCallOnStaticMethod` | adopted |
| `illegalConstructorMethodCall` | adopted |
| `matchingInheritedMethodNames` | adopted |
| `noVariableVariables` | pending |
| `numericOperandsInArithmeticOperators` | adopted |
| `overwriteVariablesWithLoop` | adopted |
| `requireParentConstructorCall` | adopted |
| `strictArrayFilter` | adopted |
| `strictFunctionCalls` | adopted |
| `switchConditionsMatchingType` | adopted |
| `uselessCast` | adopted |

<!-- @conventions:phpstan-core -->
<!-- This table is generated from config.php; do not edit. -->

| Parameter | State |
| :--- | :--- |
| `checkClassCaseSensitivity` | adopted |
| `checkInternalClassCaseSensitivity` | adopted |
| `checkMissingOverridePropertyAttribute` | adopted |
| `reportNonIntStringArrayKey` | adopted |
| `treatPhpDocTypesAsCertain` | pending |

### Spaze disallowed function calls

We adopt all 5 sets of [Spaze disallowed function calls](https://github.com/spaze/phpstan-disallowed-calls).

## Other available conventions

<!-- @conventions:available -->
<!-- This table is generated from config.php; do not edit. -->

| Convention | Agent | Style | Static analysis |
| :--- | :--- | :--- | :--- |
| Callables Must Declare Valid Type | internal | unavailable | available |
| [Classes Must Be Standalone](conventions/ClassesMustBeStandalone/instructions.md) | available | available | available |
| [Classes Must Not Extend Other Classes](conventions/ClassesMustNotExtendOtherClasses/instructions.md) | available | unavailable | unavailable |
| [Classes Should Be Final](conventions/ClassesShouldBeFinal/instructions.md) | available | available | available |
| [Classes Should Be Standalone](conventions/ClassesShouldBeStandalone/instructions.md) | available | available | available |
| [Overridden Methods Must Declare Override](conventions/OverriddenMethodsMustDeclareOverride/instructions.md) | available | unavailable | available |

## Conventions under consideration

<!-- @conventions:consideration -->
<!-- This table is generated from config.php; do not edit. -->

| Convention | Agent | Style | Static analysis |
| :--- | :--- | :--- | :--- |
| Callables Must Declare Type | internal | unavailable | true |

---
