<?php

declare(strict_types=1);

if ( ! function_exists( 'plugin_basename' ) ) {
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Core attributes a GitHub claim through this WordPress API; this checkout stands in for the installed Example directory.
	function plugin_basename( string $file ): string {
		$root     = str_replace( '\\', '/', dirname( __DIR__, 2 ) ) . '/';
		$prefixed = $root . '.phpunit.cache/prefixed-plugin/';
		$file     = str_replace( '\\', '/', $file );
		if ( str_starts_with( $file, $prefixed ) ) {
			return 'ran-booster-github-example/' . substr( $file, strlen( $prefixed ) );
		}
		// Like WordPress, a file outside the plugin directories keeps its path, trimmed of slashes.
		return str_starts_with( $file, $root ) ? 'ran-booster-github-example/' . substr( $file, strlen( $root ) ) : trim( $file, '/' );
	}
}
