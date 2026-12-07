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
```

Each synced file carries a first-line header recording the package version and a sha256 of its payload. A file you have not modified since its last sync accepts updates cleanly; a locally modified file is skipped with a warning unless `--force` is given. Files without the header are never touched.

### Choosing what to sync

By default every canonical file syncs. To choose, add an `extra.efqs-agents` section to your composer.json with per-surface `include` and `exclude` lists:

```json
"extra": {
    "efqs-agents": {
        "docs": { "exclude": ["git-workflow-and-change-classification.md"] },
        "instructions": { "include": ["8fold-ClassesShouldBeStandalone.instructions.md"] }
    }
}
```

A file syncs when it is not excluded and — when `include` is present — included:

| Config state (per surface) | Synced | Warnings |
| :--- | :--- | :--- |
| No `docs`/`instructions` key | Everything | None |
| `exclude` only | Everything but the excluded | None |
| `include` only | Listed only | Unlisted upstream files |
| `include` + `exclude` | Listed, minus excluded (exclude wins) | Unlisted upstream files |
| `include: []` | Nothing | Every upstream file unlisted |

Exclusion is policy: excluded files are skipped even under `--force`, and an already-synced excluded file is left in place rather than swept as stale. The binary warns on config keys it does not recognize, on listed names no upstream file provides, and — with an `include` list — on new upstream files covered by neither list, so a static include list cannot silently miss new content. Warnings never fail `--check`; only real drift does.

### Tooling posture

Synced content is layered. Core docs and conventions are tooling-agnostic: nothing in them references any consumer-side tool. Tooling-specific operational content ships as clearly named, separately excludable layers, written defensively so they self-neutralize when the tool is absent. 8fold repositories are the default consumers and take the full set; consumers not adopting a tool exclude its layer with one line in the content map above, so adopting this package never obligates anyone to adopt 8fold's toolchain.

8fold's default toolchain includes a [graphify](https://github.com/Graphify-Labs/graphify) knowledge graph, and the package ships the matching operational instructions as part of `sync-instructions`: `8fold-graphify.instructions.md` carries graph-first navigation, a two-track refresh (AST-only rides every commit at no API cost; semantic extraction runs in explicit, batched refreshes), and the derived-content exemption below. Every rule is written defensively — it self-neutralizes when `graphify-out/graph.json` is absent — so a zero-config sync is inert for consumers without a knowledge graph, and consumers who never intend to adopt one can exclude the file via the content map above.

The two synced surfaces have different retrieval channels, and the extraction posture follows the channel. Synced instruction files auto-load into agent context on matching turns, so extraction adds no retrieval value; the 8fold default exempts them. Synced docs (`docs/8fold/`) do not auto-load — the graph is their discovery path, and extraction is incremental by content hash, a one-time cost per change. Consumers maintaining a knowledge graph can adopt the same exemption in their own agent instructions:

> Files carrying a first-line sync header (`Synced from <package> vX (sha256:…)`) under `.github/instructions/` auto-load into agent context; skip semantic extraction for them during doc-node refreshes.

The exemption keys on the header pattern and instructions path, not on package or organization names, so it serves any consumer of any sync-capable package.

## 8fold Conventions

<!-- @conventions:eightfold -->
<!-- This table is generated from analysis.php; do not edit. -->

| Convention | Agent | Style | Static analysis |
| :--- | :--- | :--- | :--- |
| [Class Name Strings Must Use Class Constants](conventions/ClassNameStringsMustUseClassConstants/instructions.md) | available | true | true |
| [Classes Should Be Standalone](conventions/ClassesShouldBeStandalone/instructions.md) | available | true | true |
| [Files Must Import Class Names](conventions/FilesMustImportClassNames/instructions.md) | available | true | true |
| [Files Must Not Group Imported Class Names](conventions/FilesMustNotGroupImportedClassNames/instructions.md) | available | true | true |
| [Logical Operands Must Be In Parentheses](conventions/LogicalOperandsMustBeInParentheses/instructions.md) | available | true | true |
| [Loops Should Not Be Nested](conventions/LoopsShouldNotBeNested/instructions.md) | available | true | true |
| [Magic Methods Must Not Be Called Directly](conventions/MagicMethodsMustNotBeCalledDirectly/instructions.md) | available | true | true |
| [Subclasses Must Declare Rationale](conventions/SubclassesMustDeclareRationale/instructions.md) | available | true | true |
| [Ternary Conditions Must Be In Parentheses](conventions/TernaryConditionsMustBeInParentheses/instructions.md) | available | true | true |
| [Ternary Operators Must Not Be In Conditionals](conventions/TernaryOperatorsMustNotBeInConditionals/instructions.md) | available | true | true |
| [Ternary Operators Must Not Be In Switch Or Match](conventions/TernaryOperatorsMustNotBeInSwitchOrMatch/instructions.md) | available | true | true |
| [Ternary Operators Must Not Be Nested](conventions/TernaryOperatorsMustNotBeNested/instructions.md) | available | true | true |

### PHPStan

<!-- @conventions:phpstan-strict -->
<!-- This table is generated from analysis.php; do not edit. -->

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
<!-- This table is generated from analysis.php; do not edit. -->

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
<!-- This table is generated from analysis.php; do not edit. -->

| Convention | Agent | Style | Static analysis |
| :--- | :--- | :--- | :--- |
| [Abstract Classes Must Declare Rationale](conventions/AbstractClassesMustDeclareRationale/instructions.md) | available | available | available |
| [Classes Must Be Final](conventions/ClassesMustBeFinal/instructions.md) | available | available | available |
| [Classes Must Be Standalone](conventions/ClassesMustBeStandalone/instructions.md) | available | available | available |
| [Classes Must Not Be Subclass](conventions/ClassesMustNotBeSubclass/instructions.md) | available | unavailable | unavailable |
| [Classes Should Be Final](conventions/ClassesShouldBeFinal/instructions.md) | available | available | available |
| [Overridden Methods Must Declare Override](conventions/OverriddenMethodsMustDeclareOverride/instructions.md) | available | unavailable | available |

## Conventions under consideration

<!-- @conventions:consideration -->
<!-- This table is generated from analysis.php; do not edit. -->

_None yet._

---
