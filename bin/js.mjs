import requirejs from 'requirejs';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));

requirejs.optimize({
	baseUrl: root,
	mainConfigFile: `${root}assets/js/main.js`,
	optimize: 'uglify',
	preserveLicenseComments: true,
	useStrict: true,
	wrap: true,
	name: 'bower_components/almond/almond',
	include: 'assets/js/main',
	out: `${root}assets/js/main.min.js`,
}, (log) => {
	console.log(log);
}, (error) => {
	console.error(error);
	process.exit(1);
});
