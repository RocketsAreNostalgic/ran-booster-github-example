# Changelog

## [0.4.0](https://github.com/RocketsAreNostalgic/ran-booster-github-example/compare/v0.3.0...v0.4.0) (2026-12-14)


### ⚠ BREAKING CHANGES

* **build:** Requires PHP 8.3+ and prefixes bundled provider and updater-support namespaces under RAN\BoosterGitHubExample\Vendor\*.
* **deps:** requires ran/booster-github-provider v1.0.0-beta.32 or later (without WorkflowAssistanceState or workflow-namespace argument) and removes Plugin::WORKFLOW_NAMESPACE.

### Features

* **compat:** adopt Provider API 16 and beta.55 runtime pins ([8cbf1f2](https://github.com/RocketsAreNostalgic/ran-booster-github-example/commit/8cbf1f271b359cdef59a3b09f2bfe5bb2aad3972))
* **compat:** finalize beta.55 host contract and runtime pins ([4b09e6a](https://github.com/RocketsAreNostalgic/ran-booster-github-example/commit/4b09e6a6d1f22e6e1ff4d183f371ea20a261726b)), closes [#25](https://github.com/RocketsAreNostalgic/ran-booster-github-example/issues/25)


### Bug Fixes

* **build:** raise PHP 8.3 floor and prefix bundled provider ([853b5c7](https://github.com/RocketsAreNostalgic/ran-booster-github-example/commit/853b5c71183d0901e09b1a20de87a423371cefb2))
* **deps:** adopt beta.53 host contract and provider beta.33 ([#22](https://github.com/RocketsAreNostalgic/ran-booster-github-example/issues/22)) ([f978f6d](https://github.com/RocketsAreNostalgic/ran-booster-github-example/commit/f978f6dc0f34432b33fa78e345d516879de0c41a))

## [0.3.0](https://github.com/RocketsAreNostalgic/ran-booster-github-example/compare/v0.2.3...v0.3.0) (2026-11-29)


### ⚠ BREAKING CHANGES

* **deps:** the Example requires a Booster Core with ProviderRegistry::supersede_github() (v1.0.0-beta.51 or later). On earlier Core it reports itself unavailable and does not supply GitHub.

### Bug Fixes

* **deps:** adopt Core beta.51 GitHub supersession ([#20](https://github.com/RocketsAreNostalgic/ran-booster-github-example/issues/20)) ([13f3446](https://github.com/RocketsAreNostalgic/ran-booster-github-example/commit/13f34462e00110a4c162ad272afff05a7cf5939f))

## [0.2.3](https://github.com/RocketsAreNostalgic/ran-booster-github-example/compare/v0.2.2...v0.2.3) (2026-11-18)


### Bug Fixes

* **deps:** adopt current provider and release updater ([#18](https://github.com/RocketsAreNostalgic/ran-booster-github-example/issues/18)) ([9bf6ffd](https://github.com/RocketsAreNostalgic/ran-booster-github-example/commit/9bf6ffd9724889da0a8b1365e4c4f149ed5fe6f9))

## [0.2.2](https://github.com/RocketsAreNostalgic/ran-booster-github-example/compare/v0.2.1...v0.2.2) (2026-10-30)


### Bug Fixes

* **ci:** restore published Core qualification ([#14](https://github.com/RocketsAreNostalgic/ran-booster-github-example/issues/14)) ([5803900](https://github.com/RocketsAreNostalgic/ran-booster-github-example/commit/5803900c16a7c2d21b2841e8105f4f9a7c2a3881))
* **deps:** adopt release updater beta.14 ([#13](https://github.com/RocketsAreNostalgic/ran-booster-github-example/issues/13)) ([8bd209c](https://github.com/RocketsAreNostalgic/ran-booster-github-example/commit/8bd209ca0fa59cb39e05c5217a40a957227049bc))
* prove unreleased Provider candidates in the Example plugin ([#11](https://github.com/RocketsAreNostalgic/ran-booster-github-example/issues/11)) ([08ad620](https://github.com/RocketsAreNostalgic/ran-booster-github-example/commit/08ad62099363cbed41a033e078c8cbabc28837d8))

## [0.2.1](https://github.com/RocketsAreNostalgic/ran-booster-github-example/compare/v0.2.0...v0.2.1) (2026-10-26)


### Bug Fixes

* **deps:** qualify the Example with Core beta.39 updater bytes ([#9](https://github.com/RocketsAreNostalgic/ran-booster-github-example/issues/9)) ([9ff1564](https://github.com/RocketsAreNostalgic/ran-booster-github-example/commit/9ff1564fb14405e452365169ba7e945b6e0ce867))

## [0.2.0](https://github.com/RocketsAreNostalgic/ran-booster-github-example/compare/v0.1.0...v0.2.0) (2026-10-26)


### Features

* normalize Example quality and dependency-driven releases ([#6](https://github.com/RocketsAreNostalgic/ran-booster-github-example/issues/6)) ([bfb114c](https://github.com/RocketsAreNostalgic/ran-booster-github-example/commit/bfb114c7157ef1bb1a632c409e896b04af02b5e3))
