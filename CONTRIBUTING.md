## Contributing

Contributions Welcome! You can contribute in the following ways:

- Open an issue to suggest a new feature
- Open an issue to report a bug
- Fork and create a PRs

## PRs

Make sure your code changes pass the following:

- All tests pass: `vendor/bin/phpunit`
- PHPStan analysis pass: `vendor/bin/phpstan analyse`
- Code style: `vendor/bin/pint --test`

## Development environment

You can use docker to quick start with the development.

1. Clone the repository
2. Copy `.env.dev` as `.env`, or setup your own env file
3. Run `docker compose up -d`
4. Then run the following commands:

``` bash
$ docker compose exec app composer install
$ docker compose exec app php artisan key:generate
$ docker compose exec app php artisan storage:link
$ docker compose exec app php artisan migrate
```

5. Check out the starter data for recipe knowledge and the integration tests.
``` bash
$ git clone --depth 1 --branch v5 https://github.com/bar-assistant/data.git resources/data
```

Example Xdebug vscode launch config:
```json
{
    "name": "Listen for Xdebug",
    "type": "php",
    "request": "launch",
    "port": 9003,
    "hostname": "localhost",
    "pathMappings": {
        "/var/www/cocktails/": "${workspaceFolder}"
    }
}
```

## Starter knowledge and upgrades

The server reads recipes and the optional text associated with them from the same [v5 data checkout](https://github.com/bar-assistant/data/tree/v5). The build argument `BAR_ASSISTANT_DATA` accepts a Git URL with a ref. Use a revision that contains both `data/` and `knowledge/`. The Docker build fetches these files once. The running server reads them locally.

New bars that import starter content receive the associated knowledge during import. After migrating an existing installation, run `php artisan knowledge:sync` to populate the new fields and refresh the search index. Use `--bar=42` to limit the operation to bar 42. Adding missing glassware and utensils requires an explicit bar ID and `--gear`. Use `--no-index` to omit search indexing. Run the command again after changing the data revision. The command respects manual edits to translations, preparation and difficulty.

Academy is enabled by default. A bar owner or administrator can change `academy_enabled` through the existing bar form. The API returns the setting under `settings`. The setting controls visibility in Salt Rim. Recipe access and edits continue to use the existing bar policies. The local API reference is available at `/reference`. The Scalar documentation remains at `/docs`.

Framework translations are adapted from [Laravel Lang](https://github.com/Laravel-Lang/lang/tree/f6a5db2d59cc10d49feb718e845132605d2be33e) and its [locale library](https://github.com/Laravel-Lang/library/tree/1181b800218b37985e338792c71405d5c741f4a6). See [the language license](lang/laravel-lang.txt) and [the library license](lang/laravel-library.txt).
