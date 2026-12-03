const assert = require('node:assert/strict');
const { mkdtempSync, rmSync, writeFileSync } = require('node:fs');
const { tmpdir } = require('node:os');
const { join } = require('node:path');
const { test } = require('node:test');
const tagRelease = require('./tag-release.cjs');
const { name: packageName } = require('../../composer.json');

const commit = 'a'.repeat(40);
const otherCommit = 'b'.repeat(40);
const suiteRevision = 'c'.repeat(40);
const version = '1.2.0-RC.3';
const subject = 'chore(release): v' + version + ' 🎉';

for (const [scenario, blocked] of Object.entries({
  success: null,
  'preparation failure': /Prepare the release commit/,
  'test failure': /Integration test failed/,
  interruption: /SIGTERM/,
  'missing result': /ENOENT/,
  'interrupted report': /Missing successful integration evidence/,
  'different result': /Missing successful integration evidence/,
  'candidate changed': /The candidate changed/,
})) {
  test(scenario, (context) => {
    const repository = mkdtempSync(join(tmpdir(), 'spatial-release-test-'));
    context.after(() => rmSync(repository, { recursive: true, force: true }));
    let candidate = commit;
    let validations = 0;
    const tagCommands = [];

    function run(file, args, cwd) {
      if (file === 'php') {
        const [script, source, requestedCommit, requestedVersion, evidence] = args;
        assert.equal(script, 'campaigns/release.php');
        assert.equal(source, repository);
        assert.equal(requestedCommit, commit);
        assert.equal(requestedVersion, version);
        validations += 1;
        switch (scenario) {
          case 'test failure':
            throw new Error('Integration test failed');
          case 'interruption':
            throw new Error('SIGTERM');
          case 'missing result':
            return '';
          case 'candidate changed':
            candidate = otherCommit;
            break;
        }
        writeFileSync(evidence, JSON.stringify({
          campaign: 'release',
          status: scenario === 'interrupted report' ? 'interrupted' : 'success',
          stage: 'complete',
          suite_revision: suiteRevision,
          validation: { suite_revision: suiteRevision },
          candidate: { package: packageName, commit: scenario === 'different result' ? otherCommit : commit, version },
          dependencies: { [packageName]: { reference: commit } },
        }));
        return '';
      }
      assert.equal(file, 'git');
      switch (args[0]) {
        case 'clone':
          return '';
        case 'rev-parse':
          return cwd === repository ? candidate : suiteRevision;
        case 'show':
          if (args[1] === '-s') {
            return scenario === 'preparation failure' ? 'feat: candidate before preparation' : subject;
          }
          return args[1].endsWith(':README.md')
            ? 'composer require ' + packageName + ':^' + version
            : JSON.stringify({ name: packageName });
        case 'status':
          return '';
        case 'tag':
          if (args[1] !== '--list') {
            tagCommands.push(args);
          }
          return '';
        default:
          assert.fail('Unexpected Git command ' + args.join(' '));
      }
    }

    if (blocked) {
      assert.throws(() => tagRelease(repository, run), blocked);
      assert.deepEqual(tagCommands, []);
    } else {
      tagRelease(repository, run);
      assert.deepEqual(tagCommands, [['tag', '-a', version, '-m', subject, commit]]);
    }
    assert.equal(validations, scenario === 'preparation failure' ? 0 : 1);
  });
}
