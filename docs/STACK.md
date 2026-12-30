# Stack

## Used

| Tool | Why |
|---|---|
| PHP 8.4 | `declare(strict_types=1)` in every file, readonly properties, and typed constants. |
| Composer 2 | PSR-4 autoloading for the `Trysac\WpCronInspector` namespace. |
| PHPUnit | Unit tests and data-provider cases in `tests/`. |
| PHP-CS-Fixer | PER Coding Style plus strict types and strict comparisons. |
| PHPStan (level max) + strict rules | Type and logic errors at the strictest level. |
| Semgrep CE + OSV-Scanner | Security rules and OSV advisories over `composer.lock`. |
| `composer audit` | Packagist security advisories for locked packages. |
| gitleaks | Secret scanning locally and in CI. |
| GitHub Actions + Dependabot | CI wrapper over the local gates and weekly dependency updates. |

## Discarded

| Tool | Why not |
|---|---|
| Psalm | PHPStan at level max with the strict rules covers the same ground; one analyser is enough. |
| PHP_CodeSniffer | PHP-CS-Fixer both checks and fixes the PER Coding Style. |
| Eris (property testing) | Not installed; the current suite uses fixed data providers and explicit property tests. |
| phpDocumentor | The documentation checks read public symbols directly with Reflection. |
| A `version` in composer.json | Packagist reads the version from the release tag. |
| Shell scripts for gates | Not portable to Windows; the gates are a PHP script in `scripts/check.php`. |
