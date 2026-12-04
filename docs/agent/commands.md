# Console commands

Read before changing the shared Symfony Console command base or scheduled-command lifecycle.

- `Base\Command\Command` extends Symfony Console directly. Its protected `execute()` signature must remain compatible with the installed Symfony version, including the `int` return type required by current releases.
- Symfony Console 8 requires `configure(): void` in Base and every consumer override. Keep the parent call when adding options and test a command definition with the installed Console version. PHP lint alone does not load the parent class.
- Keep `symfony/console` as a direct Composer dependency of this package; do not rely on a consuming application to install a class that the base command extends.
- Successful execution returns `0`. An action exception or PHP Error records a terminal failure and returns 1. Consumers can override beginRun and finishRun to record atomic command outcomes. A skipped concurrent attempt must leave the active owner’s row untouched; subclasses implement `executeAction()` rather than overriding `execute()`.
- Validate signature changes with `php -l`, then install this package in the consuming MVC repository and run its focused command or cron entrypoint before deployment.
