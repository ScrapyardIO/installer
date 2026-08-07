---
type: Convention
title: Command lifecycle
description: Symfony Console Command hooks — configure at construct time; initialize → interact → execute when the user runs a command.
resource: vendor/symfony/console/Command/Command.php
tags: [convention, cli, symfony-console, command]
generated: { by: cursor, at: "2026-08-06T19:56:00Z" }
verified: { by: "human:Angel Gonzalez (projectsaturnstudios)", at: "2026-08-06T19:57:00Z" }
status: stable
sources:
  - id: symfony-command
    resource: vendor/symfony/console/Command/Command.php
    title: Command constructor, configure, run, execute
  - id: console-entrypoint
    resource: .okf/orientation/console-entrypoint.md
    title: How commands are registered on the Application
---

# Mental model

- **`configure()`** — definition time (when the command object is constructed).
- **`execute()`** — main work when the user runs the command.
- Optional run-time hooks: **`initialize()`**, **`interact()`**.

This package registers commands manually; see [Console entrypoint](../orientation/console-entrypoint.md).[^console-entrypoint]

# Definition time (`new SomeCommand`)

Symfony’s `Command` constructor ends with `$this->configure()`.[^symfony-command]

Use `configure()` to declare CLI shape (`addArgument`, `addOption`). Name / description / help may already come from `#[AsCommand]` (applied in the constructor *before* `configure()`).

`configure()` is **not** part of the per-invocation path — it runs at construction / registration time.

# Run time (user invokes the command)

`Application` calls `Command::run()`, which:[^symfony-command]

1. Binds input to the command definition
2. **`initialize($input, $output)`** — optional setup from already-bound input
3. **`interact($input, $output)`** — only when interactive; last place to prompt for missing required arguments (**before** validate)
4. Validates input
5. **`execute($input, $output): int`** — main entrypoint for command logic  
   Return `Command::SUCCESS` (0), `FAILURE` (1), or `INVALID` (2)

# Other hooks

| Hook | When |
|------|------|
| `setCode(callable)` / invokable `__invoke` | Alternative to overriding `execute()` |
| `complete()` | Shell completion suggestions (not normal execution) |
| `SignalableCommandInterface` | Ctrl+C / OS signals, if implemented |

# Installer practice

For most installer commands: **`configure()` for CLI shape, `execute()` for behavior**. Prefer Laravel Prompts (or similar) inside `execute()` unless you specifically want Symfony’s `interact()` for missing required args.

# Related

- [Console entrypoint](../orientation/console-entrypoint.md)

[^symfony-command]: Command constructor, configure, run, execute
[^console-entrypoint]: How commands are registered on the Application
