<?php

declare(strict_types=1);

namespace RAN\BoosterGitHubExample\Tests;

use RAN\BoosterGitHubExample\Plugin;

$ran_booster_github_example_root = $argv[1] ?? '';
if ( ! is_file( dirname( $ran_booster_github_example_root ) . '/RAN-EXAMPLE-DISPOSABLE' ) || 'ran-booster-github-example' !== basename( $ran_booster_github_example_root ) || is_link( $ran_booster_github_example_root ) ) {
	throw new \RuntimeException( 'Refuse any unmarked or unresolved fixture root.' );
}
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Exact WordPress uninstall invocation boundary under test.
define( 'WP_UNINSTALL_PLUGIN', 'wrong-invocation' === ( $argv[2] ?? '' ) ? 'unrelated/unrelated.php' : basename( $ran_booster_github_example_root ) . '/' . basename( $ran_booster_github_example_root ) . '.php' );
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Exact resolved disposable plugin root under test.
define( 'WP_PLUGIN_DIR', 'wrong-root' === ( $argv[2] ?? '' ) ? dirname( $ran_booster_github_example_root ) . '/unrelated' : dirname( $ran_booster_github_example_root ) );
require $ran_booster_github_example_root . '/src/Plugin.php';
// Preload a byte-identical or modified provider class from a second physical copy to verify qualification enforcement.
if ( in_array( $argv[2] ?? '', array( 'preloaded', 'modified-copy' ), true ) ) {
	require dirname( $ran_booster_github_example_root ) . '/qualified-copy.php';
}
$ran_booster_github_example_result = Plugin::uninstall();
if ( in_array( $argv[2] ?? '', array( 'modified-copy', 'wrong-invocation', 'wrong-root' ), true ) ) {
	if ( $ran_booster_github_example_result ) {
		throw new \RuntimeException( 'Unproven ownership must refuse.' );
	}
	exit( 0 );
}
if ( ! $ran_booster_github_example_result ) {
	throw new \RuntimeException( 'Owned example uninstall verification failed.' );
}
if ( class_exists( 'RAN\\BoosterGitHubExample\\Vendor\\BoosterGitHubProvider\\V1\\GitHubProvider', false )
	|| class_exists( 'RAN\\BoosterGitHubProvider\\V1\\GitHubProvider', false )
	|| class_exists( 'RAN\\RepositoryProvider\\ProviderRegistry', false ) ) {
	throw new \RuntimeException( 'Standalone uninstall loaded a provider factory or Core.' );
}
