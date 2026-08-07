# Directory Update Log

## 2026-08-07

* **Creation (draft)**: [New command](core/new-command.md), [Node orchestration](core/node-orchestration.md) — PocketFlow plan-then-execute for `new`; skeleton `scrapyard-io/scrapyard-io:^0.7.0`.
* **Code**: `NewApplicationCommand` + `Workflows/NewApplication/*`; require `projectsaturnstudios/pocketflow-php` ^0.2 (path repo while unpublished); PHPUnit coverage for creator + flow.
* **Update**: Index links Core section.

## 2026-08-06

* **Scaffold**: Fresh orchestration rebuild checkout; preserved published installer lives elsewhere / on Packagist.
* **Creation**: Minimal OKF v0.2 — [Installer package](orientation/installer.md), [Console entrypoint](orientation/console-entrypoint.md).
* **Code**: `bin/scrapyard-io` boots Symfony Console Application (`0.7.0-dev`) so `php bin/scrapyard-io` shows the default command list. No commands registered yet.
* **Note**: Concepts marked `status: draft` pending human verification.
* **Verified (stable)**: Angel verified [Installer package](orientation/installer.md) and [Console entrypoint](orientation/console-entrypoint.md).
* **Update**: [Console entrypoint](orientation/console-entrypoint.md) — document manual `$app->add` / `addCommand` registration (no Framework auto-discovery). Status returned to `draft` pending re-verify.
* **Verified (stable)**: Angel re-verified [Console entrypoint](orientation/console-entrypoint.md) after registration docs.
* **Creation**: [Command lifecycle](conventions/command-lifecycle.md) — Symfony Console hooks (`configure` at construct; `initialize` → `interact` → `execute` at run). Status `draft`.
