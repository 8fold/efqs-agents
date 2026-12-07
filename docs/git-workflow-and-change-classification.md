<!-- 
CONSUMER ADOPTION NOTE:
For optimal agent context loading and zero-indirection turn execution, 
inline the concise summary directly into root governance files (`.github/copilot-instructions.md` / `.github/CONTRIBUTING.md`).
Use this document as an extended operational reference for change classification details and git/PR workflow guardrails.
-->

# Git Workflow & Change Classification

This document governs change classification, commit discipline, human approval gates, pull request management, and environment isolation for all repository work.

---

## 1. Change Classification Categories

Every repository modification follows a strict binary classification model to ensure observable behavior changes remain explicit, isolated, and verifiable:

### Refactoring
Restructures internal implementation while strictly preserving observable behavior and explicit developer contracts.
- **Test Integrity:** Existing outcome verification must continue to pass without altering expected assertions.
- **Setup Adjustments:** Test setups and fixtures pinning incidental internal details may be updated, provided behavioral expectations and negative coverage remain intact.

### Re-engineering
Alters observable behavior, public APIs, CLI signatures, default configurations, or explicit developer contracts.
- **Verification:** Requires corresponding updates to tests, specifications, and operational procedures to reflect contract changes.

---

## 2. Commit & PR Discipline

- **Single-Classification Commits:** A single commit MUST NOT mix Refactoring and Re-engineering changes.
- **Conventional Commits Syntax:**
  - `refactor:` Internal restructuring without behavior changes (**Refactoring**).
  - `feat:`, `fix:`, `perf:` Observable capabilities or contract updates (**Re-engineering**).
  - `docs:`, `test:`, `chore:` Maintenance, verification, or documentation.
  - `BREAKING CHANGE:` footer for breaking contract changes.
- **PR Template Compliance:** When the repository has a pull request template (`.github/pull_request_template.md`), complete all required sections, and classify each meaningful change in the PR body.

---

## 3. Human Gates & Session Boundaries

1. **One Open Pull Request per Session:** Each agent session has at most one open pull request at a time. It may contain multiple commits within that pull request's scope (including review fixes). Additional work outside that scope waits until the pull request is merged and the branch is synced. This limit applies per session, not per repository.
2. **Opening a PR is Human-Gated; Updating Is Not:** Ask the user before opening a new pull request. Commits and pushes to an existing session branch require no separate approval.
3. **Merging Is User-Controlled:** Merge only when the user explicitly directs it. "Finish", "wrap up", and passing CI runs are not merge instructions.
4. **Commit and Push the Session Branch:** Keep the remote branch updated after each commit. Do not commit directly to `main` unless explicitly directed by the user.
5. **Leave Shared Environments Untouched:** Do not modify files outside the session's checkout without explicit direction. This includes shared server configs, global host settings, and shared symlinks. Report configuration mismatches rather than editing tool-generated configs directly.
6. **Follow Triage Policy:** Backlog audits and next-work recommendations follow the [Issue Triage Protocol](https://github.com/8fold/php-repo-skeleton/blob/main/docs/issue-triage.md) (canonical home: 8fold/php-repo-skeleton, synced to consuming repositories). Triage recommendations do not authorize repository or issue modifications without user confirmation.
