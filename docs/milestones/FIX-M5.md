# Fix after M5

CI ran the M5 bundle: tests passed on MySQL 8.4 (225 tests), static analysis found seven things.

| Finding | Cause | Fix |
|---|---|---|
| `till:import does not have option reason` | One shared trait read both `--user` and `--reason`, but the import command only has `--user` | Split into `NeedsOperator` (`--user`) and `NeedsReason` (`--reason`). Each command uses the traits for the options it declares |
| Unnecessary `?->` in `ReviewTill` | The collection's `first()` is typed as never null, but a payment can have no attempts | List the receipt codes with `pluck()->filter()->implode()` instead, which is safe for zero attempts |
| `!== null` always true in `DarajaHookController` | `$valid` already implies the callback was parsed | Dropped the redundant check |
| `cell()` has an untyped `$cols` | Two `@param` tags on one docblock line: only the first is read | One tag per line |
| Three findings in `EventAttemptFinder` | Static analysis took `ProviderEvent::$headers` for a string, ignoring the json cast | `@property array<string, mixed>|null $headers` on the model |

Apply with `scripts/apply-bundle.sh ~/Downloads/payhub-lite-fix-m5.zip`.
