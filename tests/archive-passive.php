<?php

declare(strict_types=1);

namespace RAN\BoosterGitHubExample\Tests;

use RAN\BoosterGitHubExample\Plugin;
use RAN\BoosterGitHubExample\Tests\Support\ArchiveCurrentContext;
use RAN\BoosterGitHubExample\Tests\Support\ArchiveCurrentRegistry;
use RAN\BoosterGitHubExample\Tests\Support\ArchiveOldContext;

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Exact synthetic WordPress bootstrap boundary; no installed site is used.
define( 'ABSPATH', '/synthetic-only/' );
$GLOBALS['ran_booster_github_example_hooks'] = array();
require __DIR__ . '/Support/ArchiveWordPress.php';
if ( 'missing-core' !== ( $argv[2] ?? '' ) ) {
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- The passive probe exercises the real expected host API version.
	define( 'RAN_BOOSTER_PROVIDER_API_VERSION', 17 );
	require __DIR__ . '/Support/ArchiveOldContext.php';
	require __DIR__ . '/Support/ArchiveCurrentContext.php';
	require __DIR__ . '/Support/ArchiveCurrentRegistry.php';
	// An old registry has the current context but lacks the beta.51 GitHub claim.
	class_alias( 'old-host' === ( $argv[2] ?? '' ) ? ArchiveOldContext::class : ArchiveCurrentContext::class, 'RAN\RepositoryProvider\ProviderRegistrationContext' );
	class_alias( 'old-registry' === ( $argv[2] ?? '' ) ? ArchiveOldContext::class : ArchiveCurrentRegistry::class, 'RAN\RepositoryProvider\ProviderRegistry' );
}
$ran_booster_github_example_root = $argv[1] ?? '';
require $ran_booster_github_example_root . '/ran-booster-github-example.php';
if ( array( 'ran_booster_register_providers', 'admin_notices' ) !== $GLOBALS['ran_booster_github_example_hooks'] ) {
	throw new \RuntimeException( 'Unexpected plugin hooks.' );
}
if ( class_exists( 'RAN\\BoosterGitHubExample\\Vendor\\BoosterGitHubProvider\\V1\\GitHubProvider', false )
	|| class_exists( 'RAN\\BoosterGitHubProvider\\V1\\GitHubProvider', false ) ) {
	throw new \RuntimeException( 'Passive entry executed the provider.' );
}
ob_start();
Plugin::availability_notice();
$ran_booster_github_example_notice   = ob_get_clean();
$ran_booster_github_example_expected = 'missing-dependencies' === ( $argv[2] ?? '' ) ? 'dependencies are missing' : 'requires compatible Booster';
if ( ! is_string( $ran_booster_github_example_notice ) || ! str_contains( $ran_booster_github_example_notice, $ran_booster_github_example_expected ) ) {
	throw new \RuntimeException( 'Missing host/dependency did not give a bounded unavailable notice.' );
}
