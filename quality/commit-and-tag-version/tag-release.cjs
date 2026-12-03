const { execFileSync } = require('node:child_process');
const { mkdirSync, mkdtempSync, readFileSync, rmSync } = require('node:fs');
const { tmpdir } = require('node:os');
const { join, resolve } = require('node:path');
const { readVersion } = require('./readme-version-updater.cjs');
const config = require('./.versionrc.json');

const integrationRepository = 'https://github.com/longitude-one/spatial-integration-tests.git';

function runCommand(file, args, cwd, stdio = 'pipe') {
  return execFileSync(file, args, { cwd, encoding: 'utf8', stdio });
}

function tagRelease(repository, run = runCommand) {
  function git(...args) {
    return run('git', args, repository).trim();
  }

  const commit = git('rev-parse', 'HEAD');
  const version = readVersion(git('show', commit + ':README.md'));
  const subject = config.releaseCommitMessageFormat.replace('{{currentTag}}', version);
  if (git('show', '-s', '--format=%s', commit) !== subject || git('status', '--porcelain')) {
    throw new Error('Prepare the release commit and clean the working tree before validation.');
  }
  const tag = config.tagPrefix + version;
  if (git('tag', '--list', tag)) {
    throw new Error('The release tag already exists: ' + tag);
  }
  const packageName = JSON.parse(git('show', commit + ':composer.json')).name;
  const evidenceRoot = join(repository, 'build', 'release');
  mkdirSync(evidenceRoot, { recursive: true });
  const evidence = join(mkdtempSync(join(evidenceRoot, version + '-')), 'report.json');
  const suite = mkdtempSync(join(tmpdir(), 'spatial-release-suite-'));
  console.log('Integration evidence: ' + evidence);
  try {
    run('git', ['clone', '--quiet', '--depth=1', '--branch', 'main', integrationRepository, suite], repository, 'inherit');
    const suiteRevision = run('git', ['rev-parse', 'HEAD'], suite).trim();
    run('php', ['campaigns/release.php', repository, commit, version, evidence], suite, 'inherit');
    const report = JSON.parse(readFileSync(evidence, 'utf8'));
    if (report.campaign !== 'release' || report.status !== 'success'
      || report.stage !== 'complete' || report.suite_revision !== suiteRevision
      || report.validation?.suite_revision !== suiteRevision
      || report.candidate?.package !== packageName || report.candidate?.commit !== commit
      || report.candidate?.version !== version || report.dependencies?.[packageName]?.reference !== commit) {
      throw new Error('Missing successful integration evidence for this candidate.');
    }
    if (git('rev-parse', 'HEAD') !== commit || git('status', '--porcelain')) {
      throw new Error('The candidate changed during validation. Run validation again.');
    }

    // Give Git the validated object explicitly, even if HEAD moves after the check.
    git('tag', '-a', tag, '-m', subject, commit);
    console.log('Created release tag ' + tag + ' at ' + commit + '.');
  } finally {
    rmSync(suite, { recursive: true, force: true });
  }
}

module.exports = tagRelease;

if (require.main === module) {
  try {
    tagRelease(resolve(__dirname, '../..'));
  } catch (error) {
    console.error('Release blocked: ' + error.message);
    process.exitCode = 1;
  }
}
