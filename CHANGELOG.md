# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- Prepare the Spatie v3 migration by isolating source discovery and constant
  literal rendering from the v2 transformation pipeline. Declare the PHP
  parser used by source discovery as a direct dependency. The converter still
  uses Spatie 2.x.

## [2.0.5] - 2026-11-28

### Fixed

- Generate correct relative imports for TypeScript types in descendant
  namespaces.

Release candidates use versions of the form `X.Y.Z-rcN`. Pushing a tag
`vX.Y.Z` or `vX.Y.Z-rcN` publishes a GitHub release (respectively prerelease)
whose notes are taken from the matching `## [X.Y.Z]` / `## [X.Y.Z-rcN]`
section below; the release workflow fails if that section is missing or if
this file was not changed since the previous tag.

## [2.0.4] - 2026-11-28

### Removed

- Remove the unused Nextcloud OCP dependency, its version patch, and its
  automatic PSR-4 registration, along with the root Composer patch-plugin
  dependency and development-stability settings. Consuming applications that
  need OCP must install and autoload it themselves and maintain any required
  patches; the former bundled OCP patch is no longer shipped.

## [2.0.3] - 2026-11-05

### Fixed

- Generate module imports for top-level TypeScript types that reference
  namespaced types.

## [2.0.2] - 2026-10-30

### Fixed

- Install OCP and the patch plugin transitively when this library is used as
  an application's development dependency, and register OCP autoloading in
  both standalone and consuming Composer environments.
- Document the consuming root project's required stability, plugin permission,
  and patch configuration.

## [2.0.1] - 2026-10-30

### Added

- Nextcloud OCP development dependency with PSR-4 autoloading and a Composer
  patch that makes `OCP\Util::getVersion()` return `35.0.0.0` without a server
  bootstrap.

### Fixed

- Allow OCP's `dev-stable33`, `dev-stable34`, and `dev-stable35` branches so
  Composer can select a PHP-compatible version, including on PHP 8.2.

## [2.0.0] - 2026-10-30

### Added

- Optional `entityManagerFactory` closure for `PhpToTypeScript` and
  `GenerateEntityMetadata`, supplying the application's entity manager.

### Changed

- **Breaking:** the CAFEVDB-specific entity manager bootstrap (`CAFEVDB_USER`,
  `.clipassword`, encryption service) has been removed. Applications using
  `DatabaseEntityCollector` with `--as-modules` must pass an
  `entityManagerFactory` closure to `PhpToTypeScript`.

## [1.0.1] - 2026-10-30

### Added

- PHPMD and PHP_CodeSniffer development tools with the CAFEVDB patches and rulesets (#6, #7).

### Fixed

- `DTOCollector` checks only the installed `AbstractDTO` variant (unscoped or
  php-scoper-wrapped) instead of autoloading several candidates, and no longer
  substitutes the app namespace (#8).

## [1.0.0] - 2026-10-30

### Added

- Extract the PHP-to-TypeScript converter from
  `rotdrop/nextcloud-app-build-system` into a standalone Composer library (#1).
- Basic converter tests and a PHP 8.2–8.5 CI workflow (#2).
- Support for php-scoper-wrapped toolkit namespaces in DTO collection (#3).
- Configurable folder for the entity-metadata forwarder (#3).
- Changelog, pull request template and tag-driven release workflows.
- `scripts/tag-release.sh` to create and push the tag for the top-most
  changelog release after confirmation.
