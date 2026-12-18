#!/usr/bin/env python3
"""Inspect a built ZIP and run synthetic standalone uninstall in marked roots."""
import hashlib
import json
import os
from pathlib import Path
import shutil
import subprocess
import tempfile
import zipfile

ROOT = Path(__file__).resolve().parent.parent
archive = ROOT / 'dist/ran-booster-github-example.zip'
with zipfile.ZipFile(archive) as bundle:
    names = bundle.namelist()
    assert names == sorted(names) and len(names) == len(set(names))
    assert all(n.startswith('ran-booster-github-example/') and '..' not in n.split('/') for n in names)
    assert not any('/tests/' in n or '/.git/' in n or '/node_modules/' in n for n in names)
    assert all(i.date_time == (1980, 1, 1, 0, 0, 0) for i in bundle.infolist())
    installed = json.loads(bundle.read('ran-booster-github-example/vendor/composer/installed.json'))
    assert {p['name'] for p in installed['packages']} == {'ran/booster-github-provider', 'ran/wp-release-updater', 'ran/updater-support'}
    assert installed['dev'] is False
    catalog = 'languages/ran-booster-github-provider.pot'
    catalog_name = 'ran-booster-github-example/vendor/ran/booster-github-provider/' + catalog
    qualification = json.loads(bundle.read('ran-booster-github-example/qualified-provider.json'))
    expected_catalog_hash = qualification['packages']['ran/booster-github-provider']['files'][catalog]
    assert catalog_name in names
    assert hashlib.sha256(bundle.read(catalog_name)).hexdigest() == expected_catalog_hash
    assert b'X-Domain: ran-booster-github-provider' in bundle.read(catalog_name)
    provider_php = bundle.read('ran-booster-github-example/vendor/ran/booster-github-provider/src/GitHubProvider.php').decode('utf-8')
    assert 'namespace RAN\\BoosterGitHubExample\\Vendor\\BoosterGitHubProvider\\V1;' in provider_php
    assert 'RAN\\BoosterGitHubProvider\\V1' not in provider_php
    support_php = bundle.read('ran-booster-github-example/vendor/ran/updater-support/src/RepositoryRelativePath.php').decode('utf-8')
    assert 'namespace RAN\\BoosterGitHubExample\\Vendor\\UpdaterSupport\\V1;' in support_php
    assert 'RAN\\UpdaterSupport\\V1' not in support_php
    updater_php = bundle.read('ran-booster-github-example/vendor/ran/wp-release-updater/src/Runtime/RequestBroker.php').decode('utf-8')
    assert 'namespace RAN\\WPReleaseUpdater\\V1\\Runtime;' in updater_php
    assert 'RAN\\BoosterGitHubExample\\Vendor\\' not in updater_php
    updater_metadata = json.loads(bundle.read('ran-booster-github-example/vendor/ran/wp-release-updater/runtime-copy.json'))
    assert updater_metadata['runtime_protocol'] == 13 and updater_metadata['package_version'] == '1.0.0-beta.33'
    for autoload_name in ('autoload_psr4.php', 'autoload_static.php'):
        autoload_php = bundle.read('ran-booster-github-example/vendor/composer/' + autoload_name).decode('utf-8')
        assert 'RAN\\\\BoosterGitHubExample\\\\Vendor\\\\BoosterGitHubProvider\\\\V1\\\\' in autoload_php
        assert 'RAN\\\\BoosterGitHubExample\\\\Vendor\\\\UpdaterSupport\\\\V1\\\\' in autoload_php
        assert 'RAN\\\\BoosterGitHubProvider\\\\V1\\\\' not in autoload_php
        assert 'RAN\\\\UpdaterSupport\\\\V1\\\\' not in autoload_php
        assert 'RAN\\\\BoosterGitHubExample\\\\Vendor\\\\WPReleaseUpdater\\\\' not in autoload_php
    for scenario in ['missing-core', 'old-host', 'old-registry', 'missing-dependencies']:
        with tempfile.TemporaryDirectory(prefix='ran-example-passive-test-') as directory:
            root = Path(directory)
            bundle.extractall(root)
            plugin = root / 'ran-booster-github-example'
            if scenario == 'missing-dependencies':
                (plugin / 'qualified-provider.json').unlink()
            subprocess.run([os.environ.get('PHP_BINARY', 'php'), str(ROOT / 'tests/archive-passive.php'), str(plugin), scenario], check=True)
    for package in ['ran/booster-github-provider', 'ran/wp-release-updater', 'ran/updater-support']:
        with tempfile.TemporaryDirectory(prefix='ran-example-corrupt-test-') as directory:
            root = Path(directory)
            bundle.extractall(root)
            plugin = root / 'ran-booster-github-example'
            with (plugin / 'vendor' / package / 'composer.json').open('a') as metadata:
                metadata.write('\n')
            subprocess.run([os.environ.get('PHP_BINARY', 'php'), str(ROOT / 'tests/archive-corrupt.php'), str(plugin)], check=True)
    for mode in ['fresh', 'preloaded', 'modified-copy', 'wrong-invocation', 'wrong-root']:
        with tempfile.TemporaryDirectory(prefix='ran-example-archive-test-') as directory:
            root = Path(directory)
            (root / 'RAN-EXAMPLE-DISPOSABLE').write_text('Synthetic archive fixture only; no WordPress installation.\n')
            bundle.extractall(root)
            plugin = root / 'ran-booster-github-example'
            shutil.copyfile(plugin / 'vendor/ran/booster-github-provider/src/GitHubRepositoryIdentity.php', root / 'qualified-copy.php')
            if mode == 'modified-copy':
                with (root / 'qualified-copy.php').open('a') as state_copy:
                    state_copy.write('\n// Deliberately unqualified historical/corrupt runtime bytes.\n')
            subprocess.run([os.environ.get('PHP_BINARY', 'php'), str(ROOT / 'tests/archive-uninstall.php'), str(plugin.resolve()), mode], check=True)
print('Archive paths/runtime graph/normalized metadata; passive missing Core/old host/old registry/missing dependencies; corrupt bytes in all three packages refused before loading; standalone uninstall ownership verification and refusal: passed.')
print('sha256 ' + hashlib.sha256(archive.read_bytes()).hexdigest())
