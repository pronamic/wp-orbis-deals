# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Price column for deals in the Recent Posts Table block of the Orbis Mailings plugin.
- Abilities for the Orbis MCP Server: `orbis-deals/search`, `orbis-deals/get`, `orbis-deals/create` and `orbis-deals/update`.
- Every change made through an ability is logged as a comment on the deal, with the AI provider and model. The `ai` input is required.
- Deals support revisions.
- PHPStan (level max) and Rector.
- The `pronamic/wp-money` library is a dependency of this plugin, instead of relying on the copy of Orbis.

### Changed

- Requires PHP 8.3 and WordPress 7.1.
- Follows the SolveBeam WordPress Plugin Boilerplate conventions: strict types, final classes, first-class callable hooks and fully qualified function calls.
- Only the known statuses (`pending`, `won` and `lost`) can be saved.
- The deal details no longer show empty cards for organizations and persons.
- The `composer.lock` and `package-lock.json` files are no longer in the repository.

### Fixed

- Saving deal details no longer uses the `FILTER_SANITIZE_STRING` filter, which is deprecated since PHP 8.1.
- PHP warnings for the empty deal lines in the deal details meta box.
- Unknown recurrences of deal lines are shown instead of causing a PHP warning.
- The organization of a deal without an organization no longer links to the deal itself.

### Removed

- `load_plugin_textdomain()`, translations are loaded just in time by WordPress.
- The `Orbis_Deals_Plugin` and `Orbis_Deals_RestController` classes, the `$orbis_deals_plugin` global and the global hook callback functions.
- The global `orbis_deal_*` template functions, use the `Deal` class and the `Status` enum instead.

## [1.0.0]

### Added

- Initial release.

[unreleased]: https://github.com/pronamic/wp-orbis-deals/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/pronamic/wp-orbis-deals/releases/tag/v1.0.0
