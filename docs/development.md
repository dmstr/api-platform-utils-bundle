<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:37:53 UTC -->

# Development

[Documentation index](README.md) · [Package README](../README.md)

PHPUnit runs in a CLI-only container with PHP 8.4 and the extensions `sodium` and `intl`; no host PHP and no database server are needed:

```bash
docker compose run --rm php
```

The container runs `composer install` and then `vendor/bin/phpunit`. `phpunit.dist.xml` sets a memory limit of 512M, because the kernel tests need more than PHP's default of 128M; it applies to every runner, also to `vendor/bin/phpunit` on the host. The same suite runs on GitHub Actions (`.github/workflows/tests.yml`) for pushes to `main`, `master` and `feature/**` and for pull requests.

Kernel tests boot small test kernels under `tests/Kernel/` (`TestKernel`, `SecurityTestKernel` with a real firewall, and variants for the Hydra, entrypoint and OpenAPI filters). They register FrameworkBundle, API Platform and this bundle, but no DoctrineBundle: services that need `doctrine.orm.entity_manager` get a plain ORM EntityManager on an in-memory SQLite connection that is never opened. Cache and logs go to the system temp directory.

See also: [openapi-guard-test.md](openapi-guard-test.md)
