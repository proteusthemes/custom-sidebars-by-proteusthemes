# Development

## Setup

Build tooling requires Node.js 26, npm, PHP, and WP-CLI 2.12 with the bundled i18n commands. WP-CLI 3 rewrites `PO-Revision-Date` in every PO file on each build, so the release workflow pins 2.12.0. Install WP-CLI using the [official instructions](https://make.wordpress.org/cli/handbook/guides/installing/). No WordPress installation or database is needed for the build commands.

Run `bash bin/install-deps.sh` to check WP-CLI and run `npm ci`, which is what the release workflow does.

## Build

Run `npm run build` to rebuild the minified assets, regenerate translations and `readme.md`, create the plugin directory, and check its required files. The output is `custom-sidebars-by-proteusthemes/`, the folder to install on a test site and the one `bin/deploy-plugin.sh` publishes. Building does not deploy or contact wordpress.org.

Individual commands:

- `npm run css`: minify `assets/css/src/` into `assets/css/main.min.css` with clean-css.
- `npm run js`: bundle `assets/js/main.js` and `assets/js/src/` with the RequireJS optimizer and Almond into `assets/js/main.min.js`, and copy the minified Tinyscrollbar from `node_modules/` to `assets/js/jquery.tinyscrollbar.min.js`.
- `npm run i18n`: extract PHP strings into the tracked POT, update existing PO translations, and compile MO files with WP-CLI. POT timestamps are blank to avoid changes from running the build again. Keep human-edited PO files tracked; compiled MO files are ignored and included in the package when present.
- `npm run readme`: regenerate `readme.md` from `readme.txt`. Edit `readme.txt`, not the Markdown.
- `npm run package`: replace the output directory using root PHP files, `readme.txt`, `LICENSE`, the minified CSS and JavaScript, `assets/css/img/`, `inc/`, and `languages/`. Hidden files and development tooling are excluded. Run the full build before preparing a release.
- `npm run test:package`: check the packaged plugin's required files.
- `npm run lint`: check build-script syntax.

`assets/js/main.min.js`, `assets/js/jquery.tinyscrollbar.min.js`, and `assets/css/main.min.css` are committed, and the plugin loads only them. On a clean checkout the build leaves them unchanged, so commit the rebuilt files together with any source change.

The POT is tracked. The release workflow regenerates it during the build, and the package check requires it, so commit it together with any change to a translatable string. Translation extraction uses the explicit `custom-sidebars-by-proteusthemes` slug, so new PHP translation calls must include that text domain. Extraction is limited to root PHP files and `inc/`.

## Tests

The PHPUnit tests in `tests/` run against the WordPress test library. They need PHP 8.4 or later, Composer, and a MySQL or MariaDB server. The `Tests` workflow (`.github/workflows/tests.yml`) runs them on every pull request and on every push to `master`, on the latest WordPress.

```bash
composer install
bin/install-wp-tests.sh wordpress_test root '' localhost latest
vendor/bin/phpunit
```

`bin/install-wp-tests.sh` takes a database name, user, password, host, and WordPress version. It downloads WordPress and its test library into the system's temporary directory and creates the database; run it once, then rerun only `vendor/bin/phpunit`. The tests erase that database on every run, so give it a name nothing else uses. The script is the one `wp scaffold plugin-tests` generates, unchanged.

The build-tool tests in `test/` cover packaging, translation extraction, and the readme conversion. Run them with `npm test`; they need WP-CLI but no database. The release workflow runs them.

## Release

Pushing a `v` tag publishes the plugin to wordpress.org. The release workflow (`.github/workflows/release.yml`) runs `npm run build`, `npm test`, and `npm run lint`, checks that the tag matches the plugin version, and runs `bin/deploy-plugin.sh`, which commits the package to the plugin's SVN repository as `trunk` and `tags/<version>`. Don't run the deployment script by hand.

1. In a pull request, set the new version in the `Version` header and `PT_CS_VERSION` in `custom-sidebars-by-proteusthemes.php` and in `Stable tag` in `readme.txt`, add a changelog entry to `readme.txt`, and run `npm run build` to regenerate `readme.md`, the POT, and the minified assets. The workflow runs on pull requests too, up to the package check, tests, and lint.
2. Test the package from `npm run build` on a WordPress site.
3. After the merge, tag master and push the tag:

   ```bash
   git tag -a v1.2.3 -m "Release v1.2.3"
   git push origin v1.2.3
   ```

4. Watch the workflow run, then confirm that the [plugin page](https://wordpress.org/plugins/custom-sidebars-by-proteusthemes/) shows the new version. It can take a few minutes.

The workflow signs in to SVN as `proteusthemes` with the `SVN_PASSWORD` repository secret. wordpress.org rejects the account password there; it needs the separate SVN password generated in the wordpress.org profile. To replace the secret, pipe the new password to `gh secret set SVN_PASSWORD`.
