---
applyTo: "**/*.md"
---
# Canonical Information Placement

Every rule, instruction, policy, or piece of metadata has exactly one canonical home. Apply these rules when creating, updating, or reorganizing governance, agent-instruction, skill, or process content. For code refactoring or feature architecture placement, use software design guidelines instead.

## Rules

1. **Place by Scope and Audience:** applies to every session and every file → the repository's Copilot instructions; applies only to specific file types or paths → a path-scoped instruction in `.github/instructions/`; an interactive step-by-step protocol with gates → a skill in `.agents/skills/`; long-form rationale or deep reference → `docs/`; usage or configuration for one package → that package's README.
2. **Deduplicate Before Adding:** Search the existing instructions and Copilot instructions first; if the fact exists in more than one file, relocate it to its canonical home and replace the duplicates with lean pointers.
3. **Encapsulation Test:** Simulate maintaining the fact — if changing it would force edits across multiple files, the placement is wrong; elevate or relocate until one file owns it.
4. **Procedural Test:** Skills hold only ordered steps, gates, and decision points; content with no sequence belongs in an instruction (directives) or a doc (rationale), never a skill.
5. **Progressive Disclosure:** Keep top-level instructions lean; detailed rationale and matrices live in `docs/`, connected by pointer comments or links.
6. **Single Assistant Convergence:** The repository converges on GitHub Copilot; do not add configuration files for other assistants.
