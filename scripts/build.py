#!/usr/bin/env python3
"""Assemble a deterministic plugin ZIP from Composer's installed runtime graph."""
from __future__ import annotations

import hashlib
import json
import os
import re
from pathlib import Path
import shutil
import subprocess
import tempfile
import zipfile

ROOT = Path(__file__).resolve().parent.parent
SLUG = 'ran-booster-github-example'
RUNTIME = {'rocketsarenostalgic/booster-github', 'ran/updater-support', 'ran/wp-release-updater'}
PREFIX_MAP = (
    ('RAN\\BoosterGitHubProvider\\V1', 'RAN\\BoosterGitHubExample\\Vendor\\BoosterGitHubProvider\\V1'),
    ('RAN\\UpdaterSupport\\V1', 'RAN\\BoosterGitHubExample\\Vendor\\UpdaterSupport\\V1'),
)
PREFIXED_PACKAGES = {
    'rocketsarenostalgic/booster-github': ('RAN\\BoosterGitHubProvider\\V1\\', 'RAN\\BoosterGitHubExample\\Vendor\\BoosterGitHubProvider\\V1\\'),
    'ran/updater-support': ('RAN\\UpdaterSupport\\V1\\', 'RAN\\BoosterGitHubExample\\Vendor\\UpdaterSupport\\V1\\'),
}


def prefix_stage_dependencies(stage: Path, command: list[str], env: dict[str, str]) -> None:
    for package_name, (old_psr4, new_psr4) in PREFIXED_PACKAGES.items():
        source_dir = stage / 'vendor' / package_name / 'src'
        old_ns = old_psr4.rstrip('\\')
        new_ns = new_psr4.rstrip('\\')
        for php_file in sorted(source_dir.rglob('*.php')):
            if php_file.is_symlink() or not php_file.is_file():
                raise RuntimeError(f'Unexpected symlinked or non-regular prefixed source: {php_file}')
            original = php_file.read_text(encoding='utf-8')
            rewritten = original
            for source_prefix, target_prefix in PREFIX_MAP:
                rewritten = rewritten.replace(source_prefix, target_prefix)
            if old_ns in rewritten or new_ns not in rewritten:
                raise RuntimeError(f'Failed to prefix bundled namespace cleanly: {php_file}')
            php_file.write_text(rewritten, encoding='utf-8')
    installed_path = stage / 'vendor/composer/installed.json'
    installed = json.loads(installed_path.read_text(encoding='utf-8'))
    for package in installed['packages']:
        mapping = PREFIXED_PACKAGES.get(package['name'])
        if mapping is None:
            continue
        old_psr4, new_psr4 = mapping
        psr4 = package.get('autoload', {}).get('psr-4')
        if not isinstance(psr4, dict) or old_psr4 not in psr4:
            raise RuntimeError(f'Unexpected PSR-4 autoload metadata for {package["name"]}')
        target_dir = psr4.pop(old_psr4)
        psr4[new_psr4] = target_dir
    installed_path.write_text(json.dumps(installed, indent=4) + '\n', encoding='utf-8')
    subprocess.run(command + ['dump-autoload', '--working-dir=' + str(stage), '--no-dev', '--no-scripts', '--no-plugins', '--no-interaction', '--quiet'], env=env, check=True)
    for autoload_name in ('autoload_psr4.php', 'autoload_static.php'):
        autoload_text = (stage / 'vendor/composer' / autoload_name).read_text(encoding='utf-8')
        for old_psr4, new_psr4 in PREFIXED_PACKAGES.values():
            old_php = old_psr4.replace('\\', '\\\\')
            new_php = new_psr4.replace('\\', '\\\\')
            if old_php in autoload_text or new_php not in autoload_text:
                raise RuntimeError(f'Prefixed Composer autoloader verification failed for {autoload_name}')
    qualified_path = stage / 'qualified-provider.json'
    qualified = json.loads(qualified_path.read_text(encoding='utf-8'))
    for package_name in PREFIXED_PACKAGES:
        package_root = stage / 'vendor' / package_name
        files = qualified['packages'][package_name]['files']
        for relative in list(files):
            target = package_root / relative
            if target.is_symlink() or not target.is_file():
                raise RuntimeError(f'Missing prefixed qualified file: {package_name}/{relative}')
            files[relative] = hashlib.sha256(target.read_bytes()).hexdigest()
    serialized = json.dumps(qualified, indent=4) + '\n'
    if len(serialized.encode('utf-8')) > 65536:
        raise RuntimeError('Prefixed qualification manifest exceeds its byte bound')
    qualified_path.write_text(serialized, encoding='utf-8')


def build(root: Path = ROOT, candidate_provider_sha: str | None = None) -> Path:
    if (root / 'candidate-proof.json').exists() and candidate_provider_sha is None:
        raise RuntimeError('Candidate assemblies cannot produce release artifacts')
    if candidate_provider_sha is not None and re.fullmatch(r'[a-f0-9]{40}', candidate_provider_sha) is None:
        raise RuntimeError('Candidate Provider requires an exact Git SHA')
    lock = json.loads((root / 'composer.lock').read_text())
    if {p['name'] for p in lock['packages']} != RUNTIME:
        raise RuntimeError('Unexpected production package graph')
    php = os.environ.get('PHP_BINARY', 'php')
    composer = os.environ.get('COMPOSER_BINARY', 'composer')
    qualification = [php, str(ROOT / 'scripts/qualify-dependencies.php'), '--check']
    if candidate_provider_sha is not None:
        qualification += ['--candidate-provider=' + candidate_provider_sha, '--candidate-root=' + str(root)]
    subprocess.run(qualification, check=True)
    for source in [root / 'src', root / 'vendor']:
        if any(path.is_symlink() for path in source.rglob('*')):
            raise RuntimeError('Symlinked source or dependency trees are not distributable')
    header = (root / (SLUG + '.php')).read_text()
    version = re.search(r'^ \* Version: ([0-9]+\.[0-9]+\.[0-9]+)$', header, re.MULTILINE)
    if version is None:
        raise RuntimeError('A single WordPress plugin version is required')
    with tempfile.TemporaryDirectory(prefix='ran-example-build-') as directory:
        stage = Path(directory) / SLUG
        stage.mkdir()
        for name in ['composer.json', 'composer.lock', 'ran-booster-github-example.php', 'uninstall.php', 'qualified-provider.json', 'README.md', 'LICENSE']:
            source = root / name
            if not source.is_file() or source.is_symlink():
                raise RuntimeError(f'Unowned build source: {name}')
            shutil.copyfile(source, stage / name)
        shutil.copytree(root / 'src', stage / 'src')
        shutil.copytree(root / 'languages', stage / 'languages')
        shutil.copytree(root / 'vendor', stage / 'vendor')
        if candidate_provider_sha is not None:
            shutil.copyfile(root / 'candidate-proof.json', stage / 'candidate-proof.json')
        env = os.environ.copy()
        env['COMPOSER_HOME'] = str(Path(directory) / 'composer-home')
        env['COMPOSER_DISABLE_NETWORK'] = '1'
        env['COMPOSER_ROOT_VERSION'] = version.group(1)
        command = [composer] if not composer.endswith('.phar') else [php, composer]
        subprocess.run(command + ['install', '--working-dir=' + str(stage), '--no-dev', '--no-scripts', '--no-plugins', '--no-interaction', '--prefer-dist', '--quiet'], env=env, check=True)
        installed = json.loads((stage / 'vendor/composer/installed.json').read_text())
        if {p['name'] for p in installed['packages']} != RUNTIME or installed['dev']:
            raise RuntimeError('The archive would include development packages')
        for name in RUNTIME:
            package = stage / 'vendor' / name
            keep = {'src', 'composer.json', 'LICENSE', 'LICENSE.md', 'LICENSE.txt'}
            if name == 'rocketsarenostalgic/booster-github':
                keep.add('languages')
            if name == 'ran/wp-release-updater':
                keep.update({'bootstrap.php', 'runtime.php', 'runtime-copy.json'})
            for child in package.iterdir():
                if child.name not in keep:
                    shutil.rmtree(child) if child.is_dir() else child.unlink()
        bin_dir = stage / 'vendor/bin'
        if bin_dir.exists():
            shutil.rmtree(bin_dir)
        prefix_stage_dependencies(stage, command, env)
        suffix = '' if candidate_provider_sha is None else '-candidate-' + candidate_provider_sha
        output = root / 'dist' / (SLUG + suffix + '.zip')
        output.parent.mkdir(exist_ok=True)
        with zipfile.ZipFile(output, 'w', compression=zipfile.ZIP_DEFLATED, compresslevel=9) as archive:
            for path in sorted(stage.rglob('*')):
                if path.is_symlink():
                    raise RuntimeError('Symlinks are forbidden in plugin archives')
                if not path.is_file():
                    continue
                relative = path.relative_to(stage)
                if any(part in {'.git', 'tests', 'node_modules', '.env'} for part in relative.parts):
                    raise RuntimeError(f'Unexpected distributable path: {relative}')
                info = zipfile.ZipInfo(SLUG + '/' + relative.as_posix(), (1980, 1, 1, 0, 0, 0))
                info.create_system = 3
                info.external_attr = 0o100644 << 16
                info.compress_type = zipfile.ZIP_DEFLATED
                archive.writestr(info, path.read_bytes(), compresslevel=9)
        digest = hashlib.sha256(output.read_bytes()).hexdigest()
        (output.with_suffix('.zip.sha256')).write_text(digest + '  ' + output.name + '\n')
        print(str(output) + '\nsha256 ' + digest)
        return output


if __name__ == '__main__':
    build()
