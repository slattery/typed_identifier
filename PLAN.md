# PLAN: Drupal 11 / PHP 8.4 upgrade for `typed_identifier`

> Generated 2026-12-24 from the scans in the workspace's `INPROGRESS/scans/typed_identifier/` (phpstan level 2 + deprecations, phpcs Drupal/DrupalPractice/PHPCompatibility, rector dry-run, PHP 8.4 lint, Composer resolution and a Kernel install/uninstall smoke test on Drupal 11.5.1; 10.6.24 results are kept for reference only). **Target: Drupal `^11.5` only, released as `v3.0.0`.** This file is a plan only. No code was changed. Overall programme: `INPROGRESS/D11 UPGRADE TRACKER.md`.

## 1. Summary

- **What it does:** Provides a field type for storing typed identifier pairs with pluggable validation and formatting.
- **Size:** ~5372 lines of PHP (excluding tests) → **L**
- **Risk:** High
- **Execution wave:** Wave 4 (large / sensitive)

## 2. Current state

| Item | Value |
|---|---|
| `core_version_requirement` | `^10.4 || ^11` |
| info.yml `version:` | `(none)` (becomes `v3.0.0`) |
| Latest git tag | `v0.8` |
| composer.json `require` | `{}` |
| info.yml dependencies | `drupal:field`, `drupal:text` |
| Composer resolve on D11.5 | resolves |
| Composer resolve on D10.6 (reference only) | resolves |
| Install smoke `typed_identifier` D11.5 / D10.6 (reference) | **pass** / pass |
| Uncommitted in working tree | none (ignoring `.DS_Store`) |

## 3. Target

- `core_version_requirement: ^11.5`
- PHP 8.3 and 8.4: no deprecations under `php -l` / PHPCompatibility `testVersion 8.3-`
- phpstan level 2 with deprecation rules: **0 errors** (other than justified ignores)
- phpcs `Drupal,DrupalPractice`: **0 errors**; remaining warnings listed and justified
- info.yml `version: v3.0.0`; released as tag `v3.0.0`
- Installs and uninstalls cleanly on D11.5; existing tests pass
- Drupal 10 is **out of scope**: no `DeprecationHelper` BC wrappers; call the D11 APIs directly
- Hooks may stay procedural; converting to `#[Hook]` classes is optional and not required for 3.0.0

## 4. Blockers

- None found. All dependencies resolve on D11.5, and the module installs on it.

## 5. Required changes

### 5.1 `info.yml` and `composer.json`

- [ ] `core_version_requirement: ^11.5`
- [ ] `version: v3.0.0` (set by hand; replaces the tagbump step)
- [ ] composer.json `require`: `"drupal/core": "^11.5" (currently `^10.4 || ^11`)`; `"php": ">=8.3"`; `composer.json has an empty `require` today`
- [ ] composer.json currently has an empty `require`, so add the entries above (the type stays `drupal-custom-module`).

### 5.2 Deprecations (Drupal core / contrib)

phpstan reports:

```
src/IdentifierTypePluginManager.php:31:Plugin manager Drupal\typed_identifier\IdentifierTypePluginManager passes Drupal\typed_identifier\Annotation\IdentifierType as the plugin definition attribute name to DefaultPluginManager::__construct(), but it is not an attribute class implementing Drupal\Component\Plugin\Attribute\AttributeInterface. Not supporting attribute discovery is deprecated in drupa
tests/src/Unit/Service/IdentifierTypeParserTest.php:38:Call to deprecated method addMethods() of class PHPUnit\Framework\MockObject\MockBuilder:
typed_identifier.views.inc:12:Call to deprecated function views_field_default_views_data():
```

### 5.3 PHP 8.4

No PHP 8.4 deprecations found by `php -l` (8.4.29), phpstan or PHPCompatibility.

### 5.4 Repo-specific fixes (manual)

- [ ] Plugin manager `IdentifierTypePluginManager` passes only an annotation class (src/IdentifierTypePluginManager.php:31): **deprecated in drupal:11.2.0, removed 12.0**. Add `Drupal\typed_identifier\Attribute\IdentifierType`, convert plugins to attributes, and pass the attribute class to `parent::__construct()` (keep the annotation class as the fallback argument only if third-party plugins may still use it).
- [ ] Rector `FunctionToServiceRector` in typed_identifier.views.inc (deprecated views helper → `views.field_data_provider` service, 11.2+); rector now emits the direct service call, accept it.
- [ ] Constraint validator: rector adds Symfony 7 typed signature `validate(mixed $value, Constraint $constraint): void` (TypedIdentifierValidationValidator.php); type `$constraint` as the concrete constraint so `emptyValue` etc. resolve (6 phpstan errors).
- [ ] Unit tests are stale: `IdentifierTypeParser::__construct()` requires `IdentifierTypePluginManager`, but tests pass a `stdClass` mock (20 errors on both cores). Mock the concrete class (`createMock(IdentifierTypePluginManager::class)`). This also removes the deprecated PHPUnit `MockBuilder::addMethods()` call (tests/src/Unit/Service/IdentifierTypeParserTest.php:38).
- [ ] `FieldItemInterface::$urn` (3 entity formatters ~line 220-265): type the item as `TypedIdentifierItem`.
- [ ] `QueryPluginBase::addWhereExpression()` (src/Plugin/views/argument/TypedIdentifierEntityMatch.php:235-258): narrow to `Sql`.
- [ ] phpcs: 181 errors, 238 warnings (198 are .md line length; 24 GlobalDrupal in classes).

### 5.5 Other phpstan findings

Total **81** at level 2: 3 deprecation, 0 PHP 8.4, 0 unknown class/function or wrong arg count, 25 type-narrowing (undefined method/property on an interface, possibly undefined variable), 53 DI style (`\Drupal` in classes, `new static`), 0 other.

- [ ] Fix type-narrowing findings with `instanceof` guards or `@var` tags; don't widen signatures.
- [ ] DI-style findings (`\Drupal` calls in classes, `new static()`): inject services where cheap, otherwise accept and list in `phpstan.neon` ignoreErrors with a reason.

### 5.6 Coding standards (phpcs)

**181 errors, 238 warnings**; phpcbf can fix **150** automatically. Top sniffs:

| Count | Sniff |
|---:|---|
| 198 | `Drupal.Files.TxtFileLineLength.TooLong` |
| 36 | `Drupal.WhiteSpace.ScopeIndent.IncorrectExact` |
| 26 | `Squiz.WhiteSpace.OperatorSpacing.NoSpaceBefore` |
| 26 | `Squiz.WhiteSpace.OperatorSpacing.NoSpaceAfter` |
| 24 | `DrupalPractice.Objects.GlobalDrupal.GlobalDrupal` |
| 21 | `Drupal.Commenting.InlineComment.InvalidEndChar` |
| 15 | `PHPCompatibility.ParameterValues.NewTrimCharactersDefault.NotSet` |
| 11 | `Drupal.Files.LineLength.TooLong` |
| 10 | `Squiz.Classes.ClassFileName.NoMatch` |
| 6 | `Drupal.Functions.MultiLineFunctionDeclaration.MissingTrailingComma` |

- [ ] Run `phpcbf` first, then fix the rest by hand.
- [ ] `Drupal.InfoFiles.AutoAddedKeys.Version` (if reported) is an **accepted exception**: the `version:` key is kept on purpose (`v3.0.0` now; `tagbump.sh` uses it for later patch releases).
- [ ] `Drupal.Files.TxtFileLineLength` hits in `.md` files are low priority; wrap README/docs at 80 chars when convenient.

### 5.7 Rector (dry run)

Would change **6** file(s): `src/Plugin/Validation/Constraint/TypedIdentifierValidationValidator.php:13`, `src/Plugin/views/field/TypedIdentifierItemtype.php:2`, `src/Plugin/views/field/TypedIdentifierItemvalue.php:2`, `tests/src/Unit/Plugin/migrate/process/TypedIdentifierTest.php:4`, `tests/src/Unit/Service/IdentifierTypeParserTest.php:4`, `typed_identifier.views.inc:1`.
Rules applied: `AddSymfonyConstraintValidatorTypeDeclarationsRector`, `FunctionToServiceRector`, `PhpUnitTestAnnotationToAttributeRector`.

- [ ] Apply with the shared config (D11.5 minimum, 11.1–11.4 breaking sets on, BC wrappers off), then review every hunk.

## 6. Verification

Run from the harness root (`~/d11-harness`); the shared configs live in the workspace's `INPROGRESS/qa/`.

```bash
/workspace/INPROGRESS/qa/scan.sh typed_identifier     # re-runs lint, phpstan, phpcs, rector into INPROGRESS/scans/typed_identifier/
/opt/qa/stan/vendor/bin/phpstan analyse -c /workspace/INPROGRESS/qa/phpstan.neon --autoload-file vendor/autoload.php web/modules/custom/typed_identifier
/opt/qa/coder/vendor/bin/phpcs --standard=/workspace/INPROGRESS/qa/phpcs.xml /workspace/typed_identifier
SMOKE_MODULES=typed_identifier vendor/bin/phpunit -c phpunit.xml web/modules/smoke_harness/tests
vendor/bin/phpunit web/modules/custom/typed_identifier/tests
```

- [ ] phpstan: 0 errors; phpcs: 0 errors; `php -l` clean on 8.4
- [ ] Composer resolves `slattery/typed_identifier:dev-d11` in the D11 harness
- [ ] Smoke install/uninstall passes on D11.5
- [ ] Tests: `vendor/bin/phpunit web/modules/custom/typed_identifier/tests` (39 tests: 20 errors today)
- [ ] Manual check: Add a typed identifier field; enter DOI/ORCID values; check widget validation, each formatter, the views argument/filter/relationship, and a migrate process run.

Harness caveat: the container's SQLite is 3.40.1, below D11's 3.45 minimum, so the D11 harness has a **harness-only** patch to `SQLITE_MINIMUM_VERSION`. Do the final manual check on a real D11 site (MySQL/MariaDB).

## 7. Release

1. Do the code changes above on this `d11` branch (this PLAN.md is its first commit), including `version: v3.0.0` in info.yml.
2. From the host: `git push -u origin d11`, open a PR against `main`, review, and merge.
3. **Do not run `tagbump.sh` for this release** (it only bumps the patch number). Tag by hand on `main` after the merge: `git tag -a v3.0.0 -m "version v3.0.0: Drupal ^11.5" && git push origin v3.0.0`.
4. `tagbump.sh` resumes for later fixes (`v3.0.0` → `v3.0.1`, …). Sites still on Drupal 10 must stay on the v0.8 line.
