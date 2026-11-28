# Plan: migrate to Spatie TypeScript Transformer v3

## Goal and release boundary

Replace the Spatie 2.x engine without changing the existing applications'
generated TypeScript contracts or requiring their converter wrappers to change.
This is a plan, not a claim that compatibility has been proven. Do not release
the new engine until the application gates below pass.

Develop the port as a new major version of **this** package, with
`spatie/typescript-transformer:^3.3.1` and PHP `^8.2`. Continue maintaining the
2.x line for consumers that cannot yet migrate. Spatie v2 and v3 cannot normally
coexist in one Composer dependency graph; do not broaden the constraint to
`^2.5 || ^3` without separately implementing and testing both engines.
Applications using `^2.0` remain on this package's 2.x line and must explicitly
opt into the new major. Unrestricted dev constraints need particular care.

The baseline for this analysis is this repository at
[`dfc9a219`](https://github.com/rotdrop/php-to-typescript/tree/dfc9a219c7e4e5ee623c932f73d782279d348e64)
and Spatie [`3.3.1`](https://github.com/spatie/typescript-transformer/tree/3.3.1).
Upstream describes v3 as a ground-up rewrite and has
[no upgrade guide](https://github.com/spatie/typescript-transformer/blob/3.3.1/CHANGELOG.md#300---2026-03-13).
Pin both versions, PHP, Composer, Node and the app/toolkit/build-system revisions
when capturing baselines; update this analysis if the selected v3 version changes.

## Observed consumer inventory

The table records default-branch snapshots inspected for the plan, not proof of
successful generation. Each app has `dev-scripts/php-to-typescript.php` and a
`vendor-bin/php-to-typescript/composer.json`; wrappers load application and
scoped/wrapped dependencies in addition to the converter. Preserve their order,
bootstrap and custom exclusions when testing. The build may instead use a
shared vendor-bin installation, depending on its configuration.

| App | Branch and inspected commit | Converter configuration and migration concern |
| --- | --- | --- |
| [bav](https://github.com/rotdrop/nextcloud-app-bav) | `master`, `40e18f8` | `^2.0.2`; enum, DTO and default collectors; excludes `lib/Cache`. |
| [cafevdb](https://github.com/Camerata-Academica-Freibug-e-V/cafevdb) | `nextcloud35`, `0e779e4` | `^2.0`; wrapped Doctrine/Carbon/UUID, database collector and entity-manager factory; metadata-only bootstrap asserts no DB connection. Its Composer patch for descendant imports must be evaluated against the new version before removal or adaptation. |
| [cafevdbmembers](https://github.com/Camerata-Academica-Freibug-e-V/cafevdb-members) | `stable35`, `3e362d3` | `^2.0`; wrapped toolkit and Doctrine, database collector, custom forwarder folder and entity-manager factory. |
| [dokuwiki](https://github.com/rotdrop/nextcloud-app-dokuwiki) | `master`, `e657179` | `^2.0.2`; enum, DTO and default collectors; scoped app bootstrap. |
| [files_archive](https://github.com/rotdrop/nextcloud-app-files-archive) | `main`, `0eb8041` | `*@dev`; enum, DTO and default collectors, scoped sources and exclusions. Its manifest points at a VCS URL ending in `php-to-typescript-`; verify the intended repository and existing lock/install behavior before changing it. |
| [mail_roundcube](https://github.com/rotdrop/nextcloud-roundcube) | `master`, `75e513f` | `^2.0.2`; enum, DTO and default collectors, scoped sources and exclusions. |
| [pdf_downloader](https://github.com/rotdrop/nextcloud-app-pdf-downloader) | `main`, `de08d44` | `^2.0.2`; enum, DTO and default collectors, scoped sources and exclusions. |
| [redaxo](https://github.com/rotdrop/nextcloud-app-redaxo) | `main`, `e5ac508` | `*@dev`; enum, DTO and default collectors. Its VCS URL also ends in `php-to-typescript-`; verify it before migration. |

All eight wrappers pass `Spatie\TypeScriptTransformer\Collectors\EnumCollector::class`,
which v3 removes. This is a class-name string in these wrappers, so translate the
known value at the package boundary **before** trying to instantiate it.
Do not assume this also supports callers that instantiate or subclass removed
Spatie classes. Inventory those and custom collectors in each app, toolkit and
shared build system; document and explicitly gate any unsupported extension API.
Do not silently ignore unknown collector strings.

The shared [build-system makefile](https://github.com/rotdrop/nextcloud-app-build-system/blob/3112c0ca996da4d12da6dc557e303fd81ef84b8c/makefile/ts-types-files.mk)
generates both outputs, runs Prettier/ESLint, expects `php-modules/ROOT.ts`, and
uses generated constants for SCSS. Its
[shared Composer environment](https://github.com/rotdrop/nextcloud-app-build-system/blob/3112c0ca996da4d12da6dc557e303fd81ef84b8c/vendor-bin/php-to-typescript/composer.json)
currently requires this package's `^2.0`. Check both shared and per-app modes;
do not assume the makefile or README's older migration instructions describe
every application invocation.

## Implementation sequence

Package work in progress: compatibility fixtures cover representative v2
output; source-file selection, named-class discovery and constant literal
rendering have been separated from Spatie's v2 actions. The active engine and
Composer requirement are still v2; these steps alone do not provide a v3 adapter
or establish application parity.

1. **Freeze observable behavior.** With this package 2.0.5 and each app's
   actual resolved dependencies, save the exact invocation, dependency lock
   state, tool versions, source revisions, generated file tree, raw outputs,
   formatted outputs and exit status in isolated baseline artifacts. Run the
   existing package tests first. The inspected app trees do not contain
   `php-types.d.ts` or `ROOT.ts`; generate baselines rather than assuming
   committed generated files exist. Never commit credentials or production
   data. Record failures and environment requirements rather than treating an
   unrun app as passing.
2. **Capture compatibility contracts in tests.** Preserve the namespace and
   named constructor arguments of `PhpToTypeScript`, default and explicit
   collector lists and their ordering, all CLI flags/defaults, repeated source
   and exclude paths, exit codes, output locations and the metadata callback.
   Include wrapper tests using the *unchanged* eight configurations. Determine
   what downstream code actually imports or subclasses in this package and
   Spatie; cover the used public surface, and identify any unavoidable break
   before adoption. Keep PHP 8.2 coverage and the existing CI PHP matrix.
3. **Build a v3 adapter.** Replace inheritance from v2-only config, actions,
   collectors, structures, reflectors and transformers with v3
   `TypeScriptTransformerConfigFactory`, `PhpClassNode`, transformers/providers,
   TypeScript nodes and visitors. V3 transformers return one `Transformed` or
   `Untransformable`, and the first successful transformer wins. Design
   selection and ordering deliberately: an entity currently emits both a type
   and constants, so a custom provider/aggregation or equivalent is needed,
   not merely a one-for-one transformer substitution. Map known legacy collector
   class strings, including Spatie's removed enum collector, to the equivalent
   policies; preserve custom collector semantics where used, or block and
   document an explicit migration. Preserve discovery and exclusion behavior,
   including scoped/unscoped DTO and Doctrine detection, and fail clearly for
   unsupported configurations.
4. **Port the semantic overrides.** Test parity for:
   - DTO property/method visibility, inheritance, docblocks versus native
     types, nullable/optional and hidden attributes; missing/mixed/resource and
     unresolved self/static types become `unknown` as in v2.
   - `TemplateParameters`, inline replacements and existing literal type and
     property-name attributes, including PHP namespace separator conversion.
     V3 uses PHPStan parsing instead of phpDocumentor and removed v2 inline
     support; implement and test the old behavior rather than assuming parity.
     Check upstream and local attributes' constructor signatures and runtime
     usage, including direct `getType()` callers.
   - Backed enum values, escaping and local `TypeScript` attribute's per-enum
     `nativeEnums` option; constant-only classes and entity constants in both
     `--constants` modes, including nested values and runtime exports.
   - Entity private/protected properties, underscore/static exclusions,
     renames, literal extra properties and entity nullability; conditional
     Carbon, DateTime and UUID replacements, including scoped variants.
   - Alias/reference resolution, duplicate names, exclusions, unknown or
     unsupported types, and deterministic output. Avoid silently widening
     types, dropping declarations or hiding generation errors.
5. **Preserve output and metadata.** V3's `GlobalNamespaceWriter` and
   `ModuleWriter` are candidates, not drop-in replacements: the latter defaults
   to `index.ts` per namespace, whereas this package emits namespace-named
   files plus `ROOT.ts`. Prototype a compatibility writer or retain the
   existing module conversion until equivalent; ensure both `php-types.d.ts`
   and `php-modules/` are produced in one invocation. Test root, ancestor,
   sibling and descendant imports, namespace-prefix stripping, type versus
   value imports, `.ts` paths, constants and SCSS extraction. Keep the
   `GenerateEntityMetadata` flow, forwarder path, entity map and factory
   lifecycle; test with fixtures and both real database-using apps, without
   introducing a database connection where the old flow does not need one.
6. **Run differential and integration gates.** Compare complete file trees and
   declarations/modules for v2 and v3 under the same app inputs and formatting.
   Default acceptance is no observable change: compare exported names, paths,
   type/optional/nullability semantics, values and imports, not just successful
   generation or a TypeScript compile. Review every diff; whitespace-only
   differences may be accepted after formatting. No semantic change is allowed
   without an explicit consumer migration and approval. Run each app's actual
   generation, TypeScript type-check/build, lint and SCSS generation where
   applicable, plus representative runtime import/value checks. Run twice for
   determinism and from a clean setup; test package unit/integration suites and
   Composer resolution on PHP 8.2 and the supported CI matrix. Include
   unsupported/missing dependencies, invalid options and failure paths.
7. **Adopt incrementally.** Publish a release candidate only after package
   fixture gates pass. Use per-app branches or temporary Composer path/VCS
   overrides pinned to that candidate, retaining their current baseline for
   rollback. Run all eight app gates and both relevant build-system modes before
   a stable release. Update constraints, locks where tracked, patches and
   documentation in separate consumer/build-system changes; do not remove the
   cafevdb patch until its fix and Composer patch applicability are verified.
   Release the new major only when the evidence is recorded for every app.
   Keep 2.x available and roll an app back by restoring its previous constraint
   and resolved dependencies if a regression appears.

## Exit criteria and open risks

- Every app has a recorded, reproducible baseline and passing candidate result;
  database metadata has been checked in both database-enabled applications.
- The generated public contract is unchanged or each deviation has explicit
  consumer approval and a documented migration. No failing, skipped or
  environment-blocked app is counted as passing.
- Actual usage of removed Spatie APIs and custom collector subclasses has been
  audited. Class-string mapping alone is not a general v2 API emulation; if
  compatibility cannot be implemented, keep affected consumers on 2.x until
  coordinated changes are ready.
- No migration has yet been run in the apps. PHP/Composer resolution, generated
  output parity, custom attributes, platform-specific dependencies and real
  Nextcloud bootstrap remain to be verified, not assumed.
