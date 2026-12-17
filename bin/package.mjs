import { cpSync, mkdirSync, readdirSync, rmSync } from 'node:fs';
import { basename, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));
const destination = join(root, 'custom-sidebars-by-proteusthemes');
const files = readdirSync(root).filter((name) => !name.startsWith('.') && name.endsWith('.php'));

rmSync(destination, { recursive: true, force: true });
mkdirSync(destination);

for (const name of [
	...files,
	'readme.txt',
	'LICENSE',
	'assets/js/main.min.js',
	'assets/css/main.min.css',
	'assets/css/img',
	'bower_components/tinyscrollbar/lib/jquery.tinyscrollbar.min.js',
	'inc',
	'languages',
]) {
	cpSync(join(root, name), join(destination, name), {
		recursive: true,
		filter: (source) => !basename(source).startsWith('.'),
	});
}

console.log('Packaged plugin in custom-sidebars-by-proteusthemes/');
