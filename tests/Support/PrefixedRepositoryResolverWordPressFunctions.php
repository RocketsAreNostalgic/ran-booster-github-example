<?php
/** Forward prefixed GitHubHttpClient WordPress HTTP calls to Core's synthetic repository-resolver stub. */

declare(strict_types=1);

namespace RAN\BoosterGitHubExample\Vendor\BoosterGitHubProvider\V1;

/**
 * @param array<string, mixed> $arguments
 */
function wp_remote_get( string $url, array $arguments ): mixed {
	return \RAN\BoosterGitHubProvider\V1\wp_remote_get( $url, $arguments );
}

/**
 * @param array<string, mixed> $arguments
 */
function wp_remote_request( string $url, array $arguments ): mixed {
	return \RAN\BoosterGitHubProvider\V1\wp_remote_request( $url, $arguments );
}

function is_wp_error( mixed $response ): bool {
	return \RAN\BoosterGitHubProvider\V1\is_wp_error( $response );
}

/**
 * @param array<string, mixed> $response
 */
function wp_remote_retrieve_response_code( array $response ): int {
	return \RAN\BoosterGitHubProvider\V1\wp_remote_retrieve_response_code( $response );
}

/**
 * @param array<string, mixed> $response
 */
function wp_remote_retrieve_body( array $response ): string {
	return \RAN\BoosterGitHubProvider\V1\wp_remote_retrieve_body( $response );
}

/**
 * @param array<string, mixed> $response
 */
function wp_remote_retrieve_header( array $response, string $header ): string {
	return \RAN\BoosterGitHubProvider\V1\wp_remote_retrieve_header( $response, $header );
}
