# VS Code with Docker

Open the repository root in a trusted local VS Code window. The built-in PHP
validator checks syntax on save using the PHP 8.3 CLI in `nurschool-php`. Docker
must be running, and the VS Code user must be able to run `docker info` without
sudo. See [Docker access and system users](../README.md#docker-access-and-system-users).

Run **Tasks: Manage Automatic Tasks** and select **Allow Automatic Tasks** to
start the PHP service when opening the folder. Run **Developer: Reload Window**
to apply the choice, or run **Start PHP for validation** from **Tasks: Run Task**
to start it manually. The task runs `docker compose up -d --no-deps --no-recreate nurschool-php`.
Nginx and MariaDB are only needed for workflows that use them. If a PHP file
opens before the service starts, save it after startup to refresh its diagnostics.

The workspace settings use `bin/php-docker` as the PHP executable. A container's
`/usr/local/bin/php` is not a host executable, and `php.validate.executablePath`
does not accept a shell command such as `docker exec ...`.
The adapter maps repository paths to `/var/www/nurschool`, preserves stdin and
exit codes, runs as the host UID/GID, and disables Xdebug for editor processes.
It requires Bash, Python 3 and Docker Compose on Linux/macOS. It does not start containers.
Twiggy's external PHP reflection helpers are copied into ignored `var/editor/`
so they can be executed through the existing bind mount. JSON paths returned by
these helpers are translated back to the local workspace.

## Extensions and navigation

Install the extensions you need from the VS Code Marketplace:

- **Intelephense** provides PHP completion and Ctrl+click/F12 on class names,
  imported classes and methods. Keep Composer dependencies installed so `vendor/`
  is indexed. A namespace segment alone does not necessarily identify a file.
- **ESLint** checks application JavaScript on save using `eslint.config.js`.
  The vendored Vue distribution and generated bundle assets are excluded.
- **Twiggy** provides Twig language support and Twig-CS-Fixer diagnostics for
  saved files. Formatting on save is disabled as recommended by Twiggy. Its
  Symfony metadata comes from the Docker-backed console.
- **Twig Pathfinder** provides Ctrl+click/F12 on literal route names inside
  `path('app_home')` / `url(...)`, and on template references. Dynamic route
  expressions may not be resolvable statically.

Use **Intelephense: Index workspace** if PHP definitions are missing. For Twig,
check **Output > Twiggy Language Server**. For JavaScript, check **Output > ESLint**.
Extensions that execute project tools require a trusted workspace. ESLint uses
VS Code's extension runtime; the host does not need Node just for editor linting.

## Dependencies and checks

Install PHP development dependencies with Composer inside the container.
For command-line JavaScript checks or reinstalling packages, use Node 22.13+
(or Node 24 LTS) and pnpm. The current setup was verified with pnpm 11.

```sh
bin/php-docker /usr/bin/composer install
pnpm install --frozen-lockfile
pnpm lint
pnpm test
python3 -m unittest discover -s tests/tooling -v
bin/php-docker -l src/Kernel.php
bin/php-docker bin/console lint:twig templates
bin/php-docker vendor/bin/twig-cs-fixer lint
bin/php-docker -d sys_temp_dir=/var/www/nurschool/var vendor/bin/phpstan analyse --no-progress
bin/php-docker vendor/bin/simple-phpunit
```

The PHPStan command avoids an existing `/tmp/phpstan` cache that may belong to
another container user. The configuration retains the project's analysis level.
PHPUnit integration tests may require the dedicated database fixtures described
in the main README. The repository does not contain `bin/phpunit`.

PHP diagnostics run on save. With the relevant extensions installed and
configured, ESLint and Twiggy can also check JavaScript and Twig files in the
editor. Run the Symfony `lint:twig` command to check templates with the project's
registered Twig extensions and functions.

Shared browser MCP configuration is provided in `.vscode/mcp.json`. See
[AI browser setup](ai-browser.md) for runtime requirements and configuration for
Codex, Cursor, Claude Code and other MCP clients.

The PHP validation settings, startup task and MCP configuration are shared under
`.vscode/`. Other local editor files remain ignored. If opening the folder inside a Dev
Container instead, change the PHP executable settings to `/usr/local/bin/php` in
that environment; the host adapter is intended for the local VS Code window.

References: [VS Code PHP validation](https://code.visualstudio.com/docs/languages/php),
[Twiggy](https://github.com/moetelo/twiggy), and
[Twig Pathfinder](https://marketplace.visualstudio.com/items?itemName=Shifumi-dev.vscode-twig-open-include).
