# Development

## Setup

Build tooling needs Node.js and npm. The build is checked on Node.js 20, 24, and 26.

```bash
npm install --legacy-peer-deps
npx bower install
```

`bin/install-deps.sh` does the same with Bower and grunt-cli installed globally, which is what the release workflow uses.

## Build

- `npx grunt build` writes `assets/js/main.min.js` from `assets/js/src/` and `assets/css/main.min.css` from `assets/css/src/`. Both files are committed, and the plugin loads only them. On a clean checkout the build leaves them unchanged, so commit the rebuilt files together with any source change.
- `npx grunt readme` regenerates `readme.md` from `readme.txt`. Edit `readme.txt`, not the Markdown.
- `npx grunt plugin_i18n` regenerates `languages/custom-sidebars-by-proteusthemes.pot` from the PHP files. Commit the POT together with any change to a translatable string. It needs `php` on the PATH: without it the task prints a `spawn php ENOENT` error but still exits 0 and leaves the POT as it was.
- `npx grunt copy:build` copies the files that ship into `custom-sidebars-by-proteusthemes/`, the folder to install on a test site. From inside that folder, `../bin/test-critical-files.sh` checks that the required files are there.

## Tests

The PHPUnit tests in `tests/` run against the WordPress test library. They need PHP 8.4 or later, Composer, and a MySQL or MariaDB server. The `Tests` workflow (`.github/workflows/tests.yml`) runs them on every pull request and on every push to `master`, on the latest WordPress.

```bash
composer install
bin/install-wp-tests.sh wordpress_test root '' localhost latest
vendor/bin/phpunit
```

`bin/install-wp-tests.sh` takes a database name, user, password, host, and WordPress version. It downloads WordPress and its test library into the system's temporary directory and creates the database; run it once, then rerun only `vendor/bin/phpunit`. The tests erase that database on every run, so give it a name nothing else uses. The script is the one `wp scaffold plugin-tests` generates, without its colored output and self-update check.

## Release

Pushing a `v` tag publishes the plugin to wordpress.org. The release workflow (`.github/workflows/release.yml`) packages the committed files, checks that the tag matches the plugin version, and runs `bin/deploy-plugin.sh`, which commits the package to the plugin's SVN repository as `trunk` and `tags/<version>`. It does not rebuild the minified assets.

1. In a pull request, set the new version in the `Version` header and `PT_CS_VERSION` in `custom-sidebars-by-proteusthemes.php` and in `Stable tag` in `readme.txt`, add a changelog entry to `readme.txt`, and regenerate `readme.md`. The workflow runs on pull requests too, up to the package check.
2. Test the package from `npx grunt copy:build` on a WordPress site.
3. After the merge, tag master and push the tag:

   ```bash
   git tag -a v1.2.3 -m "Release v1.2.3"
   git push origin v1.2.3
   ```

4. Watch the workflow run, then confirm that the [plugin page](https://wordpress.org/plugins/custom-sidebars-by-proteusthemes/) shows the new version. It can take a few minutes.

The workflow signs in to SVN as `proteusthemes` with the `SVN_PASSWORD` repository secret. wordpress.org rejects the account password there; it needs the separate SVN password generated in the wordpress.org profile. To replace the secret, pipe the new password to `gh secret set SVN_PASSWORD`.
