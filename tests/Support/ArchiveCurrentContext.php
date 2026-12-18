<?php

declare(strict_types=1);

namespace RAN\BoosterGitHubExample\Tests\Support;

/** Passive declaration only; this fixture never authorizes or runs a provider operation. */
final class ArchiveCurrentContext {
	public function operation_allowed(): bool {
		return true;
	}

	public function maximum_artifact_bytes(): int {
		return 1048576;
	}
}
