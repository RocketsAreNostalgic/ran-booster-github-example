<?php
/** Verify that the real consumer loads its prefixed candidate package, not Core's copy. */

declare(strict_types=1);

namespace RAN\BoosterGitHubExample\Tests;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use RuntimeException;
use ZipArchive;
use RAN\BoosterGitHubExample\Plugin;

$ran_booster_github_example_assembly = getenv( 'RAN_PROVIDER_CONSUMER_ASSEMBLY' );
if ( ! is_string( $ran_booster_github_example_assembly ) || ! is_file( $ran_booster_github_example_assembly . '/receipt.json' ) ) {
	throw new RuntimeException( 'An explicit prepared candidate assembly is required.' );
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read only the local candidate assembly receipt supplied to this standalone consumer probe.
$ran_booster_github_example_receipt = json_decode( (string) file_get_contents( $ran_booster_github_example_assembly . '/receipt.json' ), true, 8, JSON_THROW_ON_ERROR );
if ( true !== ( $ran_booster_github_example_receipt['candidate'] ?? null ) || false !== ( $ran_booster_github_example_receipt['published'] ?? null ) ) {
	throw new RuntimeException( 'Candidate evidence must remain separate from publication.' );
}
$ran_booster_github_example_archive = $ran_booster_github_example_receipt['example']['archive'] ?? null;
if ( ! is_string( $ran_booster_github_example_archive ) || ! is_file( $ran_booster_github_example_archive ) ) {
	throw new RuntimeException( 'Candidate Example archive is unavailable.' );
}
$ran_booster_github_example_stage = sys_get_temp_dir() . '/ran-example-candidate-probe-' . bin2hex( random_bytes( 8 ) );
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Create a random disposable extraction directory for the built candidate archive probe.
if ( ! mkdir( $ran_booster_github_example_stage, 0700 ) ) {
	throw new RuntimeException( 'Unable to create disposable candidate probe directory.' );
}
try {
	$ran_booster_github_example_zip = new ZipArchive();
	if ( true !== $ran_booster_github_example_zip->open( $ran_booster_github_example_archive ) ) {
		throw new RuntimeException( 'Unable to open candidate Example archive.' );
	}
	$ran_booster_github_example_extracted = $ran_booster_github_example_zip->extractTo( $ran_booster_github_example_stage );
	$ran_booster_github_example_zip->close();
	if ( ! $ran_booster_github_example_extracted ) {
		throw new RuntimeException( 'Unable to extract candidate Example archive.' );
	}
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standalone composition uses the host autoloader without booting WordPress or a database.
	define( 'ABSPATH', __DIR__ . '/' );
	require $ran_booster_github_example_receipt['host']['source_root'] . '/autoload.php';
	$ran_booster_github_example_plugin_root = realpath( $ran_booster_github_example_stage . '/ran-booster-github-example' );
	if ( ! is_string( $ran_booster_github_example_plugin_root ) ) {
		throw new RuntimeException( 'Extracted candidate Example root is unavailable.' );
	}
	require $ran_booster_github_example_plugin_root . '/src/Plugin.php';
	Plugin::load_dependencies();
	$ran_booster_github_example_prefixed_class = null;
	foreach ( get_declared_classes() as $ran_booster_github_example_declared ) {
		if ( 0 === strcmp( 'RAN\\BoosterGitHubExample\\Vendor\\BoosterGitHubProvider\\V1\\GitHubProvider', $ran_booster_github_example_declared ) ) {
			$ran_booster_github_example_prefixed_class = $ran_booster_github_example_declared;
			break;
		}
	}
	if ( null === $ran_booster_github_example_prefixed_class ) {
		throw new RuntimeException( 'The Example did not load its prefixed candidate provider class.' );
	}
	if ( class_exists( 'RAN\\BoosterGitHubProvider\\V1\\GitHubProvider', false ) ) {
		throw new RuntimeException( 'The Example unexpectedly loaded Core unprefixed GitHubProvider namespace.' );
	}
	$ran_booster_github_example_actual   = ( new ReflectionClass( $ran_booster_github_example_prefixed_class ) )->getFileName();
	$ran_booster_github_example_expected = $ran_booster_github_example_plugin_root . '/vendor/rocketsarenostalgic/booster-github/src/GitHubProvider.php';
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read local candidate source bytes to verify exact build-time namespace prefixing.
	$ran_booster_github_example_source = file_get_contents( $ran_booster_github_example_receipt['provider']['source_root'] . '/src/GitHubProvider.php' );
	if ( ! is_string( $ran_booster_github_example_source ) ) {
		throw new RuntimeException( 'Candidate Provider source bytes are unreadable.' );
	}
	$ran_booster_github_example_transformed = str_replace(
		array( 'RAN\\BoosterGitHubProvider\\V1', 'RAN\\UpdaterSupport\\V1' ),
		array( 'RAN\\BoosterGitHubExample\\Vendor\\BoosterGitHubProvider\\V1', 'RAN\\BoosterGitHubExample\\Vendor\\UpdaterSupport\\V1' ),
		$ran_booster_github_example_source
	);
	if ( $ran_booster_github_example_expected !== $ran_booster_github_example_actual || hash_file( 'sha256', $ran_booster_github_example_expected ) !== hash( 'sha256', $ran_booster_github_example_transformed ) ) {
		throw new RuntimeException( 'The Example did not load its actual prefixed candidate package bytes.' );
	}
} finally {
	$ran_booster_github_example_cleanup = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $ran_booster_github_example_stage, \FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ( $ran_booster_github_example_cleanup as $ran_booster_github_example_item ) {
		if ( ! $ran_booster_github_example_item instanceof \SplFileInfo ) {
			continue;
		}
		if ( $ran_booster_github_example_item->isDir() ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Remove only directories created inside this probe's random temporary extraction root.
			rmdir( $ran_booster_github_example_item->getPathname() );
		} else {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Remove only files extracted into this probe's random temporary extraction root.
			unlink( $ran_booster_github_example_item->getPathname() );
		}
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Remove this probe's empty random temporary extraction root.
	rmdir( $ran_booster_github_example_stage );
}
echo "Actual Example prefixed candidate package identity and dependency guards passed.\n";
