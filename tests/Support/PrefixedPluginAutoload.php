<?php
/** Test-only Composer ClassLoader returning prefixed vendor PSR-4 mappings for PHPUnit. */

declare(strict_types=1);

namespace RAN\BoosterGitHubExample\Tests\Support;

use Composer\Autoload\ClassLoader;

$ran_booster_github_example_loader = new ClassLoader( __DIR__ );
$ran_booster_github_example_loader->addPsr4(
	'RAN\\BoosterGitHubExample\\Vendor\\BoosterGitHubProvider\\V1\\',
	__DIR__ . '/ran/booster-github-provider/src/'
);
$ran_booster_github_example_loader->addPsr4(
	'RAN\\BoosterGitHubExample\\Vendor\\UpdaterSupport\\V1\\',
	__DIR__ . '/ran/updater-support/src/'
);
$ran_booster_github_example_loader->register( true );

return $ran_booster_github_example_loader;
