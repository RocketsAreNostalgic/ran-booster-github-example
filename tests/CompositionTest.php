<?php

declare(strict_types=1);

namespace RAN\BoosterGitHubExample\Tests;

use PHPUnit\Framework\TestCase;
use RAN\BoosterGitHubExample\Plugin;
use RAN\BoosterGitHubProvider\V1\GitHubProvider;
use RAN\RepositoryProvider\AuthenticatedWebhookDeliveryEvidenceReader;
use RAN\RepositoryProvider\CredentialValidator;
use RAN\RepositoryProvider\CredentialedPublicRepositoryBrowser;
use RAN\RepositoryProvider\ProviderCredentialPolicySupplier;
use RAN\RepositoryProvider\ProviderCredentialStore;
use RAN\RepositoryProvider\ProviderRegistrationContext;
use RAN\RepositoryProvider\ProviderRegistry;
use RAN\RepositoryProvider\RepositoryPathInspector;
use RAN\RepositoryProvider\RepositoryProvider;
use RAN\RepositoryProvider\RepositoryReleaseAcquirer;
use RAN\RepositoryProvider\RepositoryReleaseCandidateListing;
use RAN\RepositoryProvider\RepositoryReleaseInspector;
use RAN\RepositoryProvider\RepositoryReleaseMetadata;
use RAN\RepositoryProvider\RepositoryReleaseNativeTargets;
use RAN\RepositoryProvider\RepositoryWebhookLifecycle;
use RAN\RepositoryProvider\RepositoryWebhookSettingsLink;
use RAN\RepositoryProvider\UnknownProvider;
use RAN\RepositoryProvider\WebhookNormalizer;

final class CompositionTest extends TestCase {
	private int $bundled_calls = 0;

	public function test_claim_builds_the_real_aggregate_only_at_seal_in_place_of_bundled_github(): void {
		$allowed     = new \ArrayObject( array( 'allowed' => true ) );
		$disclosures = 0;
		$limit_reads = 0;
		$credentials = $this->createMock( ProviderCredentialStore::class );
		$credentials->expects( self::never() )->method( 'credential_material' );
		$credentials->expects( self::never() )->method( 'credential_profiles' );
		$registry = $this->registry(
			static function () use ( &$disclosures, $credentials ): ProviderCredentialStore {
				++$disclosures;
				return $credentials;
			},
			new ProviderRegistrationContext(
				static function () use ( &$limit_reads ): int {
					++$limit_reads;
					return 1048576;
				},
				static fn (): bool => true === $allowed['allowed']
			)
		);
		Plugin::declare( $registry );
		self::assertSame( 0, $disclosures );
		self::assertSame( array( 'ran-booster-github-example' ), $registry->github_claimants() );
		$registry->seal();
		$provider = $registry->get( 'gh' );
		self::assertInstanceOf( GitHubProvider::class, $provider );
		self::assertSame( 'ran-booster-github-example', $registry->github_supplier() );
		self::assertSame( 0, $this->bundled_calls );
		self::assertSame( 1, $disclosures );
		self::assertSame( 0, $limit_reads );
		$facets = array(
			RepositoryProvider::class,
			RepositoryPathInspector::class,
			CredentialValidator::class,
			CredentialedPublicRepositoryBrowser::class,
			WebhookNormalizer::class,
			ProviderCredentialPolicySupplier::class,
			RepositoryWebhookSettingsLink::class,
			RepositoryWebhookLifecycle::class,
			RepositoryReleaseMetadata::class,
			RepositoryReleaseCandidateListing::class,
			RepositoryReleaseInspector::class,
			RepositoryReleaseAcquirer::class,
			RepositoryReleaseNativeTargets::class,
		);
		$actual = array_values( class_implements( $provider ) );
		self::assertSame( array(), array_diff( $facets, $actual ) );
		self::assertSame( 'gh', $provider->get_metadata()->code->value );
		$allowed['allowed'] = false;
		$this->expectException( \RuntimeException::class );
		$this->expectExceptionMessage( 'operation is unavailable' );
		$provider->resolve_repository( new \RAN\RepositoryProvider\RepositoryLookupRequest( 'synthetic/example', 'retained-synthetic' ) );
	}

	public function test_a_conflicting_claim_leaves_github_unavailable_without_building_either_provider(): void {
		$disclosures = 0;
		$registry    = $this->registry(
			function () use ( &$disclosures ): ProviderCredentialStore {
				++$disclosures;
				return $this->createStub( ProviderCredentialStore::class );
			}
		);
		Plugin::declare( $registry );
		Plugin::declare( $registry );
		$registry->seal();
		self::assertSame( ProviderRegistry::GITHUB_SUPERSEDE_CONFLICT, $registry->github_supplier() );
		self::assertSame( 0, $this->bundled_calls );
		self::assertSame( 0, $disclosures );
		$this->expectException( UnknownProvider::class );
		$registry->get( 'gh' );
	}

	/** @param callable(): ProviderCredentialStore $credentials */
	private function registry( callable $credentials, ?ProviderRegistrationContext $context = null ): ProviderRegistry {
		$evidence = $this->createStub( AuthenticatedWebhookDeliveryEvidenceReader::class );
		return new ProviderRegistry(
			credential_store_factory: $credentials,
			delivery_evidence_reader_factory: static fn (): AuthenticatedWebhookDeliveryEvidenceReader => $evidence,
			registration_context: $context,
			// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Core's bundled factory keeps the Provider API 15 signature; a claim must replace it, so it only counts calls.
			bundled_github_factory: function ( ProviderCredentialStore $credentials, AuthenticatedWebhookDeliveryEvidenceReader $evidence, ProviderRegistrationContext $context ): RepositoryProvider {
				++$this->bundled_calls;
				throw new \LogicException( 'The bundled GitHub module must not run while the Example claims gh.' );
			}
		);
	}
}
