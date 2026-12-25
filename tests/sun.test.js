// The sun is worked out twice: in PHP for the search, and in JavaScript for the slider.
// These tests check that both give the same answer, and that the answer makes sense.
// Run: node --test tests/sun.test.js   Needs PHP 8 and Node 20, not WordPress.
const test = require('node:test');
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');

const php = JSON.parse(execFileSync('php', [path.join(__dirname, 'sun.php')], { maxBuffer: 64 * 1024 * 1024 }));
const plans = JSON.parse(fs.readFileSync(path.join(__dirname, 'plans.json'), 'utf8'));
global.window = global;
global.nnSun = { lat: 41.5, m: php.months };
require('../plugin/noonsill-homes/assets/sun.js');

const near = (a, b, msg) => assert.ok(Math.abs(a - b) < 1e-6, `${msg}: ${a} and ${b}`);

test('PHP and JavaScript draw the same sun on every floor', () => {
	assert.ok(php.cases.length > 1000);
	for (const [slug, month, hour, patches, lit] of php.cases) {
		const at = `${slug}, month ${month}, ${hour}`;
		const js = NN.patches(plans[slug], hour, month);
		assert.deepEqual(js.map(p => p[0]), patches.map(p => p[0]), at);
		js.forEach(([, poly], i) => {
			assert.equal(poly.length, patches[i][1].length, at);
			poly.forEach((q, k) => { near(q[0], patches[i][1][k][0], at); near(q[1], patches[i][1][k][1], at); });
		});
		assert.deepEqual(NN.lit(plans[slug], hour, month), lit, at);
	}
});

test('PHP and JavaScript give each room the same hours of sun', () => {
	for (const [slug, room, spans] of php.spans) {
		const js = NN.spans(plans[slug], [room], 4);
		assert.equal(js.length, spans.length, `${slug}, room ${room}`);
		js.forEach((s, i) => { near(s[0], spans[i][0], slug); near(s[1], spans[i][1], slug); });
	}
});

test('the sun is due south and at its highest at solar noon', () => {
	for (let m = 1; m <= 12; m++) {
		const [declination, noon] = php.months[m];
		const [height, bearing] = NN.sun(noon, m);
		near(height * 180 / Math.PI, 90 - 41.5 + declination, `height in month ${m}`);
		near(bearing * 180 / Math.PI, 180, `bearing in month ${m}`);
	}
});

test('the sun stands higher in June than in December', () => {
	const height = m => NN.sun(php.months[m][1], m)[0];
	assert.ok(height(6) > height(12));
});

test('an east window gets sun in the morning only, a north window gets none at noon', () => {
	const room = wall => ({ rot: 0, rooms: [['Room', 'living', 0, 0, 5, 5]], win: [[0, wall, 1, 2]] });
	assert.deepEqual(NN.lit(room('E'), 8, 4), [0]);
	assert.deepEqual(NN.lit(room('E'), 17, 4), []);
	assert.deepEqual(NN.lit(room('N'), 12.5, 4), []);
});

test('there is no sun before sunrise', () => {
	for (const slug in plans) assert.deepEqual(NN.patches(plans[slug], 5, 12), []);
});
