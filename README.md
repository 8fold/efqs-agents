# 8fold Quality Suite for Agentic Development

Rules and development philosophy governing human–AI collaboration on 8fold software projects.

> **Note for AI agents:** This document provides high-level orientation and context for human developers. For operational execution rules, read [`AGENTS.md`](./AGENTS.md). If you arrived here via `AGENTS.md`, review this README first to establish overall project context.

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

This package centers around development philosophy and agent instructions. It establishes guidelines for predictable, autonomous collaboration without enforcing runtime code changes.

For full rules and instructions governing AI assistant behavior, see [`AGENTS.md`](./AGENTS.md).

---
