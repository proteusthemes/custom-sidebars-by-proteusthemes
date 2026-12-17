import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import test from 'node:test';
import { readmeToMarkdown } from '../bin/readme.mjs';

test('converts the plugin readme while preserving metadata, prose, and inline code', async () => {
  const source = await readFile(new URL('../readme.txt', import.meta.url), 'utf8');
  const markdown = readmeToMarkdown(source);

  assert.ok(markdown.startsWith('# Custom Sidebars by ProteusThemes #\n'));
  for (const field of source.split('\n').slice(1, 7)) {
    const separator = field.indexOf(':');
    assert.ok(markdown.includes(`**${field.slice(0, separator)}:**${field.slice(separator + 1)}  \n`));
  }
  for (const heading of source.matchAll(/^== (.+) ==$/gm)) {
    assert.ok(markdown.includes(`## ${heading[1]} ##\n`));
  }
  for (const heading of source.matchAll(/^= (.+) =$/gm)) {
    assert.ok(markdown.includes(`### ${heading[1]} ###\n`));
  }
  assert.ok(markdown.includes('\nAllows you to create custom sidebars. Replace sidebars for specific posts and pages.\n'));
  assert.ok(markdown.includes('2. Upload the `custom-sidebars-by-proteusthemes` folder to your `/wp-content/plugins/` directory,\n'));
  assert.ok(markdown.includes('**From inside your WordPress installation, in the plugin section.**\n'));
  assert.ok(markdown.includes('1. Search for *Custom Sidebars by ProteusThemes* plugin.\n'));
  assert.ok(markdown.includes('[GitHub](https://github.com/proteusthemes/custom-sidebars-by-proteusthemes)'));
  assert.ok(markdown.includes('* Initial plugin version.\n'));
  assert.ok(!markdown.includes('```'));
  assert.ok(!markdown.includes('!['));
});

test('limits metadata and screenshot conversion to their sections', () => {
  assert.equal(readmeToMarkdown([
    '=== Example ===',
    'License: GPLv3 or later',
    '',
    'Note: keep this prose',
    '== Screenshots ==',
    '2. Settings',
    '== Installation ==',
    '1. Activate the plugin',
  ].join('\r\n')), [
    '# Example #',
    '**License:** GPLv3 or later  ',
    '',
    'Note: keep this prose',
    '## Screenshots ##',
    '### 2. Settings ###',
    '![Settings](https://ps.w.org/custom-sidebars-by-proteusthemes/assets/screenshot-2.png)',
    '',
    '## Installation ##',
    '1. Activate the plugin',
    '',
  ].join('\n'));
});

test('preserves code contents that resemble readme markup', () => {
  const code = ['== Screenshots ==', '1. Leave this alone', 'License: unchanged', '`inline`'].join('\n');
  assert.equal(readmeToMarkdown(`\`\n${code}\n\`\n`), `\`\`\`php\n${code}\n\`\`\`\n`);
});

test('rejects an unclosed code block', () => {
  assert.throws(() => readmeToMarkdown('`\nadd_filter();\n'), /Unclosed standalone-backtick code block/);
});
