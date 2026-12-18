---
paths:
  - 'packages/synapse/tests/**'
---

# Synapse Tests

## Sandbox base_path() in tests that write files or walk the project root
base_path() in synapse tests is the shared Testbench skeleton (vendor/orchestra/testbench-core/laravel); under `pest --parallel` other test files create and delete files/dirs there at the same time, causing intermittent failures. A test that writes files there (.env.testing, resources/, synapps/…) or walks the whole root (e.g. synapps:upgrade-audit) must use a private base path: in beforeEach save base_path(), create sys_get_temp_dir().'/synapse-<name>-'.bin2hex(random_bytes(6)), app()->setBasePath() to it; in afterEach restore the original and deleteDirectory the sandbox. Reference: tests/Feature/Commands/SynAppsPatchNavBadgeTest.php, SynAppsPatchResourcesEnvTestingTest.php, SynAppsUpgradeAuditTest.php.
