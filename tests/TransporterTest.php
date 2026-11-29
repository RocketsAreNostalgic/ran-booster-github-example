<?php

declare(strict_types=1);

namespace RAN\BoosterGitHubExample\Tests;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RAN\BoosterGitHubExample\Plugin;
use RAN\BoosterGitHubProvider\V1\GitHubProvider;
use RAN\BoosterGitHubProvider\V1\ReleaseDeployments\WorkflowAssistance\WorkflowAssistanceState;
use RAN\ManagedRepository;
use RAN\Package;
use RAN\PackageSource;
use RAN\Portability\BlueprintCredential;
use RAN\Portability\BlueprintCredentialAction;
use RAN\Portability\BlueprintPlanItem;
use RAN\Portability\BlueprintRepositoryVerifier;
use RAN\Portability\ManagedPackageBlueprintExporter;
use RAN\Portability\PackageBlueprint;
use RAN\Portability\TargetPackageAction;
use RAN\Portability\TargetPackageReason;
use RAN\RepositoryProvider\AuthenticatedWebhookDeliveryEvidenceReader;
use RAN\RepositoryProvider\ProviderCredentialStore;
use RAN\RepositoryProvider\ProviderRegistrationContext;
use RAN\RepositoryProvider\ProviderSecretPolicyCatalog;
use RAN\Secrets\SecretsFile;
use RAN\Storage\PluginRepository;
use RAN\Storage\ThemeRepository;
use RAN\RepositoryProvider\ProviderRegistry;
use RAN\RepositoryProvider\RepositoryProvider;
use RAN\Tests\Secrets\SecretsFileTestFactory;

/** Real destination provider and Core portability; remote HTTP is synthetic. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState( false )]
final class TransporterTest extends TestCase {

	public function test_destination_uses_real_wrapper_for_both_package_types_and_explicit_credentials(): void {
		$core = getenv( 'RAN_BOOSTER_CORE_PATH' );
		self::assertIsString( $core );
		require_once $core . '/tests/Storage/StorageTestEnvironment.php';
		$root = sys_get_temp_dir() . '/ran-example-transporter-' . bin2hex( random_bytes( 8 ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Create only this test's random encrypted sidecar fixture directory.
		mkdir( $root, 0700 );
		$path = $root . '/synthetic-secrets.json';
		try {
			$policies = new ProviderSecretPolicyCatalog();
			$secrets  = SecretsFileTestFactory::create( $path, array(), $policies );
			$registry = $this->registry( $policies, $secrets );
			Plugin::declare( $registry );
			$registry->seal();
			self::assertInstanceOf( GitHubProvider::class, $registry->get( 'gh' ) );
			self::assertSame( 'ran-booster-github-example', $registry->github_supplier() );
			require_once $core . '/tests/RepositoryProvider/Support/RepositoryResolverWordPressFunctions.php';
			$token = 'ghp_' . str_repeat( 'a', 40 );
			$secrets->save_credential(
				'gh',
				'saved-profile',
				array(
					'label'         => 'Synthetic target',
					'kind'          => 'classic',
					'configuration' => array(),
				),
				$token
			);
			$plugins = $this->createStub( PluginRepository::class );
			$themes  = $this->createStub( ThemeRepository::class );
			$plugins->method( 'all_deployment_plugins' )->willReturn( array( $this->managed_package( 'example/example.php' ) ) );
			$themes->method( 'all_deployment_themes' )->willReturn( array( $this->managed_package( 'example-theme' ) ) );
			$private_state = array();
			foreach ( array( new WorkflowAssistanceState(), new WorkflowAssistanceState( Plugin::WORKFLOW_NAMESPACE ) ) as $state ) {
				$private_state[ $state->setup_option() ] = 'workflow-record-canary';
				$private_state[ '_transient_' . $state->preview_prefix() . str_repeat( 'a', 32 ) ] = 'workflow-preview-canary';
			}
			$private_state['ran_booster_gh_wf_github_example_preview_keys'] = 'workflow-index-canary';
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Populate Core's existing isolated option fixture to detect private-state export or mutation.
			$GLOBALS['ran_booster_storage_test_options'] = $private_state;
			$exporter                                    = new ManagedPackageBlueprintExporter( $plugins, $themes, $secrets );
			$plain                                       = $exporter->export();
			$blueprint                                   = $exporter->export( array( 'gh' => array( 'saved-profile' ) ) );
			self::assertSame( array(), $plain->credentials );
			self::assertCount( 1, $blueprint->credentials );
			self::assertSame( array( 'plugin', 'theme' ), array_column( $blueprint->packages, 'type' ) );
			self::assertSame( $blueprint->canonical_json(), PackageBlueprint::from_json( $blueprint->canonical_json() )->canonical_json() );
			foreach ( array_merge( array_keys( $private_state ), array_values( $private_state ), array( 'saved-profile', 'native_mutation' ) ) as $excluded ) {
				self::assertStringNotContainsString( $excluded, $blueprint->canonical_json() );
			}
			$verifier = new BlueprintRepositoryVerifier( $registry, $secrets );
			foreach ( $blueprint->packages as $package ) {
				$item = new BlueprintPlanItem( $package, TargetPackageAction::INSTALL, TargetPackageReason::NONE );
				foreach ( array( BlueprintCredentialAction::IMPORT, BlueprintCredentialAction::TARGET ) as $action ) {
					\RAN\BoosterGitHubProvider\V1\repository_resolver_http_queue( array( $this->repository_response() ) );
					$result = $verifier->verify( $item, $blueprint->credentials[0], $action, BlueprintCredentialAction::TARGET === $action ? 'saved-profile' : null );
					self::assertSame( TargetPackageAction::INSTALL, $result->action, $result->reason->value );
					self::assertSame( TargetPackageReason::NONE, $result->reason );
					$requests = \RAN\BoosterGitHubProvider\V1\repository_resolver_http_requests();
					self::assertCount( 1, $requests );
					self::assertSame( 'https://api.github.com/repos/synthetic/repository', $requests[0]['url'] );
					self::assertSame( 'Bearer ' . $token, $requests[0]['arguments']['headers']['Authorization'] );
					self::assertSame( array( 'saved-profile' ), array_keys( $secrets->credential_profiles( 'gh' ) ) );
				}
					$incompatible = new BlueprintCredential( 'gh', 'Mismatched synthetic profile', 'fine-grained', array( 'owner' => 'synthetic' ), $token, $blueprint->credentials[0]->packages );
				\RAN\BoosterGitHubProvider\V1\repository_resolver_http_queue( array() );
				self::assertSame( TargetPackageReason::CREDENTIAL_REQUIRED, $verifier->verify( $item, $incompatible, BlueprintCredentialAction::IMPORT )->reason );
				self::assertSame( array(), \RAN\BoosterGitHubProvider\V1\repository_resolver_http_requests() );
			}
			self::assertSame( $private_state, $GLOBALS['ran_booster_storage_test_options'] );
			// A conflicting claim leaves GitHub unavailable rather than falling back to the bundled module.
			$conflicted = $this->registry( new ProviderSecretPolicyCatalog(), $secrets );
			Plugin::declare( $conflicted );
			Plugin::declare( $conflicted );
			$conflicted->seal();
			self::assertSame( ProviderRegistry::GITHUB_SUPERSEDE_CONFLICT, $conflicted->github_supplier() );
			$verifier = new BlueprintRepositoryVerifier( $conflicted, $secrets );
			$item     = new BlueprintPlanItem( $blueprint->packages[0], TargetPackageAction::INSTALL, TargetPackageReason::NONE );
			\RAN\BoosterGitHubProvider\V1\repository_resolver_http_queue( array() );
			self::assertSame( TargetPackageReason::PROVIDER_UNAVAILABLE, $verifier->verify( $item, $blueprint->credentials[0], BlueprintCredentialAction::IMPORT )->reason );
			self::assertSame( array(), \RAN\BoosterGitHubProvider\V1\repository_resolver_http_requests() );
		} finally {
			foreach ( array( $path, $path . '.lock' ) as $file ) {
				if ( is_file( $file ) ) {
					// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Remove only exact random synthetic fixture files owned by this test.
					unlink( $file );
				}
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Remove only this test's empty random directory.
			rmdir( $root );
		}
	}

	/** A real Core registry that owns `gh`; its bundled module must never run while the Example claims it. */
	private function registry( ProviderSecretPolicyCatalog $policies, SecretsFile $secrets ): ProviderRegistry {
		$evidence = $this->createStub( AuthenticatedWebhookDeliveryEvidenceReader::class );
		return new ProviderRegistry(
			secret_policies: $policies,
			credential_store_factory: $secrets->credentials_for( ... ),
			delivery_evidence_reader_factory: static fn (): AuthenticatedWebhookDeliveryEvidenceReader => $evidence,
			// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Core's bundled factory keeps the Provider API 15 signature and must never run here.
			bundled_github_factory: static fn ( ProviderCredentialStore $credentials, AuthenticatedWebhookDeliveryEvidenceReader $evidence, ProviderRegistrationContext $context ): RepositoryProvider => throw new \LogicException( 'The bundled GitHub module must not run while the Example claims gh.' )
		);
	}

	private function managed_package( string $identifier ): Package {
		$package = $this->createStub( Package::class );
		$package->method( 'get_identifier' )->willReturn( $identifier );
		$package->method( 'get_display_name' )->willReturn( 'Synthetic package' );
		$package->method( 'get_provider_code' )->willReturn( 'gh' );
		$package->method( 'get_provider_repository_id' )->willReturn( '123' );
		$package->method( 'get_repository' )->willReturn( new ManagedRepository( 'gh', 'synthetic/repository', '123', 'main', true, 'saved-profile' ) );
		$package->method( 'get_branch' )->willReturn( 'main' );
		$package->method( 'get_subdirectory' )->willReturn( null );
		$package->method( 'get_credential_id' )->willReturn( 'saved-profile' );
		$package->method( 'get_source' )->willReturn( PackageSource::BRANCH );
		return $package;
	}

	/** @return array{response:array{code:int},body:string} */
	private function repository_response(): array {
		return array(
			'response' => array( 'code' => 200 ),
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Controlled synthetic HTTP response exercises the real library without a remote request.
			'body'     => json_encode(
				array(
					'id'             => 123,
					'full_name'      => 'synthetic/repository',
					'name'           => 'repository',
					'private'        => true,
					'default_branch' => 'main',
				),
				JSON_THROW_ON_ERROR
			),
		);
	}
}
