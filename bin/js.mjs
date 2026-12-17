import requirejs from 'requirejs';
import { copyFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));

copyFileSync(`${root}node_modules/tinyscrollbar/lib/jquery.tinyscrollbar.min.js`, `${root}assets/js/jquery.tinyscrollbar.min.js`);

requirejs.optimize({
	baseUrl: root,
	mainConfigFile: `${root}assets/js/main.js`,
	optimize: 'uglify',
	preserveLicenseComments: true,
	useStrict: true,
	wrap: true,
	name: 'node_modules/almond/almond',
	include: 'assets/js/main',
	out: `${root}assets/js/main.min.js`,
}, (log) => {
	console.log(log);
}, (error) => {
	console.error(error);
	process.exit(1);
});
