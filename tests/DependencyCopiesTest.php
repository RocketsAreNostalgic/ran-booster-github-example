<?php

declare(strict_types=1);

namespace RAN\BoosterGitHubExample\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RAN\BoosterGitHubExample\Plugin;
use RAN\BoosterGitHubExample\Tests\Support\PrefixedPluginFixture;
use RAN\RepositoryProvider\AuthenticatedWebhookDeliveryEvidenceReader;
use RAN\RepositoryProvider\ProviderCredentialStore;
use RAN\RepositoryProvider\ProviderRegistrationContext;
use RAN\RepositoryProvider\RepositoryProvider;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState( false )]
final class DependencyCopiesTest extends TestCase {
	private const PREFIXED_PROVIDER_CLASS = 'RAN\\BoosterGitHubExample\\Vendor\\BoosterGitHubProvider\\V1\\GitHubProvider';
	private const PREFIXED_IDENTITY_CLASS = 'RAN\\BoosterGitHubExample\\Vendor\\BoosterGitHubProvider\\V1\\GitHubRepositoryIdentity';

	public function test_example_first_loads_the_exact_qualified_library_bytes(): void {
		$prefixed_root = PrefixedPluginFixture::prepare( dirname( __DIR__ ) );
		self::assertFalse( class_exists( self::PREFIXED_IDENTITY_CLASS, false ) );
		Plugin::load_dependencies();
		$provider = $this->aggregate();
		$core     = getenv( 'RAN_BOOSTER_CORE_PATH' );
		self::assertIsString( $core );
		require $core . '/autoload.php';
		self::assertSame( 'gh', $provider->get_metadata()->code->value );
		self::assertSame( realpath( $prefixed_root . '/vendor/ran/booster-github-provider/src/GitHubProvider.php' ), ( new \ReflectionClass( $provider ) )->getFileName() );
		$identity_class = self::find_declared_class( self::PREFIXED_IDENTITY_CLASS );
		self::assertNotNull( $identity_class );
		$reflection = new \ReflectionClass( $identity_class );
		self::assertSame( realpath( $prefixed_root . '/vendor/ran/booster-github-provider/src/GitHubRepositoryIdentity.php' ), $reflection->getFileName() );
	}

	public function test_core_bootstrap_first_does_not_collide_with_the_prefixed_example_copy(): void {
		$prefixed_root = PrefixedPluginFixture::prepare( dirname( __DIR__ ) );
		$core          = getenv( 'RAN_BOOSTER_CORE_PATH' );
		self::assertIsString( $core );
		$source = realpath( $core . '/vendor/ran/booster-github-provider/src/GitHubProvider.php' );
		self::assertIsString( $source );
		require $source;
		self::assertTrue( class_exists( 'RAN\\BoosterGitHubProvider\\V1\\GitHubProvider', false ) );
		Plugin::load_dependencies();
		$provider = $this->aggregate();
		self::assertSame( self::PREFIXED_PROVIDER_CLASS, $provider::class );
		self::assertSame(
			realpath( $prefixed_root . '/vendor/ran/booster-github-provider/src/GitHubProvider.php' ),
			( new \ReflectionClass( $provider ) )->getFileName()
		);
	}

	public function test_core_native_updater_copy_coexists_with_the_qualified_example(): void {
		$core = getenv( 'RAN_BOOSTER_CORE_PATH' );
		self::assertIsString( $core );
		$relative = '/vendor/ran/wp-release-updater/src/WordPress/NativePackageUpdater.php';
		$source   = realpath( $core . $relative );
		self::assertIsString( $source );
		self::assertSame( hash_file( 'sha256', dirname( __DIR__ ) . $relative ), hash_file( 'sha256', $source ) );
		require $source;
		Plugin::load_dependencies();
		$symbol = 'RAN\\WPReleaseUpdater\\V1\\WordPress\\NativePackageUpdater';
		if ( ! class_exists( $symbol, false ) ) {
			throw new \RuntimeException( 'The Core native updater copy was not loaded.' );
		}
		self::assertSame( self::PREFIXED_PROVIDER_CLASS, $this->aggregate()::class );
	}

	private function aggregate(): RepositoryProvider {
		$credentials = $this->createMock( ProviderCredentialStore::class );
		$credentials->expects( self::never() )->method( 'credential_material' );
		$credentials->expects( self::never() )->method( 'credential_profiles' );
		$provider = Plugin::create(
			$credentials,
			$this->createMock( AuthenticatedWebhookDeliveryEvidenceReader::class ),
			new ProviderRegistrationContext( static fn (): int => 1048576, static fn (): bool => true )
		);
		self::assertSame( self::PREFIXED_PROVIDER_CLASS, $provider::class );
		return $provider;
	}

	public function test_identical_already_loaded_helper_from_another_copy_is_reused(): void {
		$prefixed_root = PrefixedPluginFixture::prepare( dirname( __DIR__ ) );
		$source        = $prefixed_root . '/vendor/ran/booster-github-provider/src/GitHubRepositoryIdentity.php';
		$copy          = tempnam( sys_get_temp_dir(), 'ran-qualified-copy-' );
		self::assertIsString( $copy );
		copy( $source, $copy );
		try {
			require $copy;
			Plugin::load_dependencies();
			$identity_class = self::find_declared_class( self::PREFIXED_IDENTITY_CLASS );
			self::assertNotNull( $identity_class );
			$reflection = new \ReflectionClass( $identity_class );
			self::assertSame( $copy, $reflection->getFileName() );
			self::assertSame( hash_file( 'sha256', $source ), hash_file( 'sha256', $copy ) );
		} finally {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Delete only the random synthetic dependency copy created by this test.
			unlink( $copy );
		}
	}

	/** @return array<string,array{string}> */
	public static function unqualified_prefixes(): array {
		return array(
			'provider' => array( 'RAN\\BoosterGitHubExample\\Vendor\\BoosterGitHubProvider\\V1' ),
			'updater'  => array( 'RAN\\WPReleaseUpdater\\V1' ),
			'support'  => array( 'RAN\\BoosterGitHubExample\\Vendor\\UpdaterSupport\\V1' ),
		);
	}

	#[DataProvider( 'unqualified_prefixes' )]
	public function test_unqualified_symbols_in_each_dependency_namespace_refuse_before_provider_loading( string $prefix ): void {
		$fixture = tempnam( sys_get_temp_dir(), 'ran-unknown-copy-' );
		self::assertIsString( $fixture );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Synthetic local PHP fixture contains only a deliberately unqualified inert symbol.
		file_put_contents( $fixture, '<?php namespace ' . $prefix . '; final class UnqualifiedExampleCopy {}' );
		try {
			require $fixture;
			try {
				Plugin::load_dependencies();
				self::fail( 'An unqualified runtime symbol must refuse.' );
			} catch ( \RuntimeException $error ) {
				self::assertStringContainsString( 'incompatible', $error->getMessage() );
			}
			self::assertFalse( class_exists( self::PREFIXED_IDENTITY_CLASS, false ) );
		} finally {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Delete only the random synthetic dependency fixture created by this test.
			unlink( $fixture );
		}
	}

	/** @return class-string|null */
	private static function find_declared_class( string $expected ): ?string {
		foreach ( get_declared_classes() as $declared ) {
			if ( $expected === $declared ) {
				return $declared;
			}
		}
		return null;
	}
}
