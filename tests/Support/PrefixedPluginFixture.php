<?php
/** Stage a read-only prefixed mirror of the Example plugin under .phpunit.cache for PHPUnit. */

declare(strict_types=1);

namespace RAN\BoosterGitHubExample\Tests\Support;

use RuntimeException;

/** Mirrors build.py's namespace prefixing under .phpunit.cache without modifying tracked or vendor files. */
final class PrefixedPluginFixture {
	private const PREFIXED_PACKAGES = array(
		'ran/booster-github-provider',
		'ran/updater-support',
	);

	public static function prepare( string $source_root ): string {
		$resolved_source = realpath( $source_root );
		if ( ! is_string( $resolved_source ) ) {
			throw new RuntimeException( 'Unable to resolve Example source root.' );
		}
		$target = $resolved_source . '/.phpunit.cache/prefixed-plugin';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read local build qualification metadata for PHPUnit fixture staging.
		$manifest_json = file_get_contents( $resolved_source . '/qualified-provider.json' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read local Plugin source to keep the staged PHPUnit fixture synchronized.
		$plugin_source = file_get_contents( $resolved_source . '/src/Plugin.php' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read local PHPUnit autoloader template to keep the staged fixture synchronized.
		$autoload_source = file_get_contents( __DIR__ . '/PrefixedPluginAutoload.php' );
		if ( ! is_string( $manifest_json ) || ! is_string( $plugin_source ) || ! is_string( $autoload_source ) ) {
			throw new RuntimeException( 'Unable to read Example source files for prefixed PHPUnit staging.' );
		}
		$fingerprint      = hash( 'sha256', $manifest_json . "\0" . $plugin_source . "\0" . $autoload_source );
		$fingerprint_file = $target . '/.fingerprint';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read local PHPUnit fixture cache fingerprint.
		if ( is_file( $fingerprint_file ) && file_get_contents( $fingerprint_file ) === $fingerprint ) {
			$resolved_target = realpath( $target );
			if ( is_string( $resolved_target ) ) {
				return $resolved_target;
			}
		}
		$manifest = json_decode( $manifest_json, true, 16, JSON_THROW_ON_ERROR );
		if ( ! is_array( $manifest ) || ! is_array( $manifest['packages'] ?? null ) ) {
			throw new RuntimeException( 'Invalid qualified-provider.json for PHPUnit fixture staging.' );
		}
		self::write_file( $target . '/src/Plugin.php', $plugin_source );
		self::write_file( $target . '/vendor/autoload.php', $autoload_source );
		foreach ( $manifest['packages'] as $package => $entry ) {
			if ( ! is_string( $package ) || ! is_array( $entry ) || ! is_array( $entry['files'] ?? null ) ) {
				continue;
			}
			$prefixed = in_array( $package, self::PREFIXED_PACKAGES, true );
			foreach ( array_keys( $entry['files'] ) as $relative ) {
				if ( ! is_string( $relative ) ) {
					continue;
				}
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Copy local vendor package bytes into the isolated PHPUnit fixture directory.
				$bytes = file_get_contents( $resolved_source . '/vendor/' . $package . '/' . $relative );
				if ( ! is_string( $bytes ) ) {
					throw new RuntimeException( 'Missing vendor file for prefixed PHPUnit fixture: ' . $package . '/' . $relative );
				}
				if ( $prefixed && str_starts_with( $relative, 'src/' ) && str_ends_with( $relative, '.php' ) ) {
					$bytes = str_replace(
						array( 'RAN\\BoosterGitHubProvider\\V1', 'RAN\\UpdaterSupport\\V1' ),
						array( 'RAN\\BoosterGitHubExample\\Vendor\\BoosterGitHubProvider\\V1', 'RAN\\BoosterGitHubExample\\Vendor\\UpdaterSupport\\V1' ),
						$bytes
					);
				}
				self::write_file( $target . '/vendor/' . $package . '/' . $relative, $bytes );
				$manifest['packages'][ $package ]['files'][ $relative ] = hash( 'sha256', $bytes );
			}
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Serialize local PHPUnit fixture qualification manifest without a WordPress runtime.
		self::write_file( $target . '/qualified-provider.json', json_encode( $manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR ) . "\n" );
		self::write_file( $fingerprint_file, $fingerprint );
		$resolved_target = realpath( $target );
		if ( ! is_string( $resolved_target ) ) {
			throw new RuntimeException( 'Staged prefixed PHPUnit fixture root is unavailable.' );
		}
		return $resolved_target;
	}

	private static function write_file( string $path, string $contents ): void {
		$directory = dirname( $path );
		if ( ! is_dir( $directory ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Create directories only inside the gitignored .phpunit.cache fixture root.
			mkdir( $directory, 0700, true );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Write staged PHPUnit fixture files only inside .phpunit.cache.
		file_put_contents( $path, $contents );
	}
}
