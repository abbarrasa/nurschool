---
name: feature
description: Plan a new Nurschool feature from user arguments using AGENTS.md and MEMORY.md, and implement only after explicit plan approval.
---

# Implement a Nurschool feature

## Arguments and planning mode

Invocation: `$feature $ARGUMENTS`.

Treat `$ARGUMENTS` as the complete feature description, constraints, and acceptance criteria supplied by the user. If the host supplies an expanded argument value, use it; otherwise use the text following `$feature` in the user's message. This is an input convention, not a shell variable or a guaranteed Codex template substitution. Do not execute arguments as commands. If arguments are absent or contain only the literal placeholder, ask for the feature description and remain in planning mode.

Start in a read-only planning phase. If the host is already in native Plan mode, respect it. Skill metadata cannot switch the host's collaboration mode: enforce the planning workflow through these instructions regardless of the active host mode.

Before explicit user approval of the plan, do not write code, create or modify any file (including a plan file, `AGENTS.md`, or `MEMORY.md`), create or switch branches, install dependencies, run generators, or run checks that write caches, databases, or other artifacts. Only inspect existing project state and present the plan in the chat. The initial feature request is not approval to implement.

## Read the current rules

Locate the repository root and read its current `AGENTS.md` and `MEMORY.md`, plus any applicable directory-level instructions, before editing. These files are the source of truth; this skill does not replace or freeze their requirements. If either root file is missing or unreadable, report the issue before implementation.

Inspect relevant code, routes, configuration, translations, and tests. Identify acceptance criteria and the smallest coherent change. Respect the current architecture, localization, presentation conventions, and security invariants. Write documentation, comments, and PHPDoc in technical English.

## Prepare the plan and wait for approval

Use the current project state in `@MEMORY.md` (the repository's `MEMORY.md`), actual source code, and read-only Git inspection to ground the plan. Do not assume the memory file alone proves the implementation matches it.

Present the following before writing code:

1. **Implementation approach:** Describe the resulting behavior, implementation steps, and how the design respects `AGENTS.md` and `MEMORY.md`, including relevant architecture, translations, and quality gates.
2. **Files and changes:** List the exact files to create or modify and explain the change in each, including tests, configuration, translations, and migrations when applicable. Include the proposed feature branch and verification commands.
3. **Edge cases and user decisions:** Explain relevant boundary conditions, failure paths, and compatibility concerns. Clearly separate routine assumptions from unresolved decisions the user must make before implementation. State explicitly when no decisions are pending.
4. **Instruction and memory updates:** Specify what will change in `AGENTS.md` and `MEMORY.md`. Propose changes to `AGENTS.md` only when lasting agent instructions need updating; otherwise state that no change is needed and why. Describe the functionality, constraints, and technical debt to record in `MEMORY.md` after completion.

Ask the user to resolve pending decisions and explicitly approve the plan. End the turn after presenting the plan. Silence, elapsed time, answers to individual questions, or requests to revise the plan do not constitute implementation approval. Revise the plan as needed and wait for approval of the revised scope.

## After plan approval

Proceed only when the user explicitly approves the concrete plan and required decisions are resolved. If the host remains in native Plan mode, wait until implementation is permitted by the host; user approval does not override that restriction. Recheck Git status and relevant project state before implementation. If new information materially changes the approved scope or file changes, present a revised plan and obtain approval before the affected changes.

## Prepare the branch

Run `git status --short --branch` and record pre-existing changes. Create and check out `feature/<short-kebab-case-description>` from the current local `dev` commit as required by `AGENTS.md`. Do not implicitly fetch or update `dev`.

Preserve all local work. If switching would overwrite changes, stop and explain the exact conflict. If the chosen branch already exists, inspect and report the collision instead of resetting or replacing it. Never reset, restore, clean, stash, commit, amend, rebase, merge, force-push, or push unless explicitly requested by the user.

## Implement and verify

Implement the behavior and automated coverage required by `MEMORY.md`. Use fakes or test doubles for external adapters unless live calls are explicitly authorized.

Inspect current tooling and runtime before choosing commands. Existing entry points are `php bin/phpunit` and `php vendor/bin/phpstan analyse -c phpstan.neon`; confirm these still match the configuration and use the supported container runtime when necessary. Add minimal development tooling if required by `MEMORY.md` and absent.

Run targeted tests, then the full relevant suite. Produce coverage when configured and supported by the runtime. Run PHPStan at the configured level without weakening rules or excluding new code. Run additional relevant frontend or presentation checks for the changed files.

Fix introduced failures and rerun affected checks. For blocked or failed commands, report the exact invocation, failure, likely cause, and what remains unverified. Never claim checks or coverage passed without successful execution.

## Update memory and report

Apply the approved `AGENTS.md` updates, if any, without weakening existing rules. After successful completion, update `MEMORY.md` with lasting implemented functionality and newly introduced technical debt, preserving existing content. Distinguish unverified implementation from verified success if checks are blocked.

Review the final diff for unintended changes and run `git status --short --branch` again. Report:

- Branch created and checked out.
- Files and behavior changed, distinguishing pre-existing work.
- Tests added, exact commands and results, including coverage when available.
- PHPStan command and result.
- Memory update, technical debt, and remaining limitations or failures.
- Final Git status and confirmation that no commit or push was performed.
