const assert = require('node:assert/strict');
const { chromium } = require('playwright');

// Keep query strings, cookies and form values out of CI logs.
async function observe(page, screen, errors) {
	const session = await page.context().newCDPSession(page);
	await session.send('Network.enable');
	await session.send('Network.setCacheDisabled', { cacheDisabled: true });
	session.on('Network.responseReceived', ({ response }) => {
		const path = new URL(response.url).pathname;
		if (path.includes('/plugins/sharenivo-fast-social-sharing/')) {
			console.log(screen, response.status, path);
			if (response.status >= 400) errors.push(path);
		}
	});
	page.on('requestfailed', request => {
		const path = new URL(request.url()).pathname;
		if (path.includes('/plugins/sharenivo-fast-social-sharing/')) errors.push(path);
	});
	page.on('pageerror', error => errors.push(screen + ': ' + error.name));
	page.on('console', message => {
		if (!['error', 'warning'].includes(message.type())) return;
		const source = message.location().url.split('?')[0];
		console.log(screen, message.type(), source, message.text().split('?')[0].slice(0, 100));
		if (source.includes('/plugins/sharenivo-fast-social-sharing/')) errors.push(source);
	});
}

async function verifyDashboard() {
	const browser = await chromium.launch();
	try {
		const context = await browser.newContext({ viewport: { width: 1280, height: 950 } });
		const page = await context.newPage();
		const pageErrors = [];
		const baseline = process.argv.includes('--without-plugin');
		await observe(page, baseline ? 'Core baseline' : 'Settings', pageErrors);
		await page.goto('http://127.0.0.1:8080/wp-login.php');
		await page.locator('#user_login').fill('admin');
		await page.locator('#user_pass').fill('local-ci-only');
		await page.locator('#wp-submit').click();
		await page.waitForURL('**/wp-admin/**');
		if (baseline) {
			await page.goto('http://127.0.0.1:8080/wp-admin/post-new.php?post_type=page');
			await page.frameLocator('iframe[name="editor-canvas"]').locator('body').waitFor();
			assert.equal(await page.evaluate(() => !!wp.blocks.getBlockType('sharenivo/share-buttons')), false);
			assert.deepEqual(pageErrors, []);
			return;
		}
		await page.goto('http://127.0.0.1:8080/wp-admin/options-general.php?page=sharenivo');

		const overview = page.getByRole('tab', { name: 'Overview' });
		const networks = page.getByRole('tab', { name: 'Networks' });
		await overview.waitFor();
		assert.equal(await overview.getAttribute('aria-selected'), 'true');
		for (const [number, name] of [[1, 'Overview'], [2, 'Networks'], [3, 'Locations'], [4, 'Design'], [6, 'Follow']]) {
			await page.getByRole('tab', { name, exact: true }).click();
			await page.evaluate(() => window.scrollTo(0, 0));
			// Fit the whole panel so the sticky save bar cannot cover fields in the capture.
			const dashboard = page.locator('.sharenivo-admin');
			const height = await dashboard.evaluate(element => Math.ceil(element.getBoundingClientRect().bottom) + 64);
			await page.setViewportSize({ width: 1280, height });
			await dashboard.screenshot({ path: 'screenshot-' + number + '.png', animations: 'disabled' });
			await page.setViewportSize({ width: 1280, height: 950 });
		}

		const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
		await observe(mobile, 'Public', pageErrors);
		const requests = [];
		mobile.on('request', request => requests.push(new URL(request.url())));
		await mobile.goto('http://127.0.0.1:8080/?p=' + process.env.SHARENIVO_SCREENSHOT_POST);
		const inline = mobile.locator('[data-sharenivo-location="inline"]');
		const sticky = mobile.locator('[data-sharenivo-location="sticky"].sharenivo-sticky--full');
		await inline.waitFor({ state: 'visible' });
		await sticky.waitFor({ state: 'visible' });
		await inline.scrollIntoViewIfNeeded();
		assert.ok(await mobile.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1));
		await mobile.screenshot({ path: 'screenshot-5.png', animations: 'disabled' });
		const assets = requests.filter(url => url.pathname.includes('/sharenivo-fast-social-sharing/'));
		console.log('Mobile ShareNivo requests', assets.map(url => url.pathname));
		assert.ok(assets.some(url => url.pathname.endsWith('/public.js')));
		assert.deepEqual(requests.filter(url => /^https?:$/.test(url.protocol) && url.hostname !== '127.0.0.1').map(url => url.hostname), []);
		assert.equal(await mobile.locator('meta[property="og:title"]').count(), 1);
		const more = inline.locator('.sharenivo-button--more');
		await more.press('Enter');
		const copy = inline.locator('[data-sharenivo-copy]');
		await copy.waitFor({ state: 'visible' });
		await copy.press('Escape');
		assert.equal(await more.getAttribute('aria-expanded'), 'false');
		assert.equal(await more.evaluate(button => document.activeElement === button), true);
		for (const width of [320, 782, 1280]) {
			await mobile.setViewportSize({ width, height: 844 });
			assert.ok(await mobile.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1), 'Overflow at ' + width);
		}
		await mobile.close();

		await overview.click();
		await overview.press('ArrowRight');
		assert.equal(await networks.getAttribute('aria-selected'), 'true');

		const order = page.locator('#sharenivo-network-order');
		const before = (await order.inputValue()).split(',');
		assert.ok(before.length >= 2);
		const moveDown = page.locator('#sharenivo-order-list li').first().getByRole('button', { name: 'Move down' });
		const networkName = await page.locator('#sharenivo-order-list li > span:first-child').first().innerText();
		assert.ok((await moveDown.getAttribute('aria-label')).includes(networkName));
		await moveDown.press('Enter');
		assert.deepEqual((await order.inputValue()).split(','), [before[1], before[0], ...before.slice(2)]);
		assert.equal(await page.locator('#sharenivo-order-list li').nth(1).getByRole('button', { name: 'Move down' }).evaluate(button => document.activeElement === button), true);

		const save = page.getByRole('button', { name: 'Save ShareNivo settings' });
		await page.getByRole('tab', { name: 'Design' }).click();
		const gap = page.locator('[name="sharenivo_settings[style][gap]"]');
		const previousGap = await gap.inputValue();
		await gap.fill('31');
		await overview.click();
		await save.click();
		assert.equal(await gap.evaluate(input => input === document.activeElement), true);
		await gap.fill(previousGap);

		await page.getByRole('tab', { name: 'Advanced' }).click();
		const configuration = JSON.parse(await page.locator('.sharenivo-export').inputValue());
		const importField = page.locator('[name="sharenivo_import_json"]');
		assert.equal(configuration.enabled, true);
		for (const invalid of [{}, [], { ...configuration, style: { ...configuration.style, brand_bg: [] } }]) {
			await importField.fill(JSON.stringify(invalid));
			const result = page.waitForResponse(response => response.url().endsWith('/admin-ajax.php') &&
				response.request().postData()?.includes('sharenivo_save_settings_action'));
			await save.click();
			assert.equal((await result).status(), 400);
			await page.locator('.sharenivo-savebar__message.is-error').waitFor();
		}
		await page.reload();
		assert.deepEqual(JSON.parse(await page.locator('.sharenivo-export').inputValue()), configuration);
		const form = page.locator('.sharenivo-settings-form');
		const fields = await form.evaluate(element => Object.fromEntries(new FormData(element)));
		const endpoint = await form.getAttribute('action');
		const stale = await page.request.post(endpoint, {
			form: { ...fields, sharenivo_settings_nonce: '' }, maxRedirects: 0
		});
		assert.equal(stale.status(), 403);
		const rejected = await page.request.post(endpoint, {
			form: { ...fields, sharenivo_import_json: '{}' }, maxRedirects: 0
		});
		assert.match(await rejected.text(), /No settings were changed/);
		await page.reload();
		assert.deepEqual(JSON.parse(await page.locator('.sharenivo-export').inputValue()), configuration);

		const older = { ...configuration, schema_version: 2, post_types: ['post'] };
		delete older.social_meta;
		const accepted = await page.request.post(endpoint, {
			form: { ...fields, sharenivo_import_json: JSON.stringify(older) }, maxRedirects: 0
		});
		assert.equal(accepted.status(), 302);
		await page.reload();
		const upgraded = JSON.parse(await page.locator('.sharenivo-export').inputValue());
		assert.equal(upgraded.schema_version, configuration.schema_version);
		assert.deepEqual(upgraded.network_order, configuration.network_order);

		const editor = await context.newPage();
		await observe(editor, 'Editor', pageErrors);
		for (const type of ['post', 'page']) {
			await editor.goto('http://127.0.0.1:8080/wp-admin/post-new.php?post_type=' + type, { waitUntil: 'domcontentloaded' });
			assert.equal(await editor.locator('body').evaluate((body, key) => body.classList.contains('post-type-' + key), type), true);
			const stylesheet = editor.locator('link#sharenivo-admin-css');
			if (type === 'post') {
				assert.match(await stylesheet.getAttribute('href'), /assets\/css\/metabox\.css/);
			} else {
				assert.equal(await stylesheet.count(), 0);
				await editor.waitForFunction(() => window.wp?.data?.select('core/editor')?.getCurrentPostId());
				const versions = await editor.evaluate(() => {
					const names = ['sharenivo/share-buttons', 'wssp/share-buttons', 'sharenivo/follow-links', 'sharenivo/share-quote'];
					wp.data.dispatch('core/block-editor').insertBlocks([
						wp.blocks.createBlock(names[0]),
						wp.blocks.createBlock(names[3], { text: 'Quote preview test' })
					]);
					return names.map(name => wp.blocks.getBlockType(name).apiVersion);
				});
				assert.deepEqual(versions, [3, 3, 3, 3]);
				const canvas = editor.frameLocator('iframe[name="editor-canvas"]');
				await canvas.locator('.sharenivo-block-preview .sharenivo-share').first().waitFor({ state: 'attached' });
				await canvas.locator('.sharenivo-quote-editor .sharenivo-quote').waitFor({ state: 'attached' });
			}
		}
		await editor.close();

		configuration.enabled = false;
		await importField.fill(JSON.stringify(configuration));
		const reloaded = page.waitForEvent('load');
		await save.click();
		await reloaded;
		await importField.waitFor();
		assert.equal(await importField.inputValue(), '');
		assert.equal(JSON.parse(await page.locator('.sharenivo-export').inputValue()).enabled, false);
		await overview.click();
		assert.equal(await page.locator('[name="sharenivo_settings[enabled]"][type="checkbox"]').isChecked(), false);

		const saved = page.waitForResponse(response => response.url().endsWith('/admin-ajax.php') &&
			response.request().postData()?.includes('sharenivo_save_settings_action'));
		await save.click();
		assert.equal((await (await saved).json()).success, true);
		await page.reload();
		assert.equal(JSON.parse(await page.locator('.sharenivo-export').inputValue()).enabled, false);
		const disabled = await browser.newPage();
		await observe(disabled, 'Disabled', pageErrors);
		await disabled.goto('http://127.0.0.1:8080/?p=' + process.env.SHARENIVO_SCREENSHOT_POST);
		assert.equal(await disabled.locator('script#sharenivo-public-js, .sharenivo-share').count(), 0);
		await disabled.close();

		await page.setViewportSize({ width: 390, height: 844 });
		assert.ok(await page.locator('.sharenivo-admin').evaluate(element => element.scrollWidth <= element.clientWidth + 1));
		await page.screenshot({ path: 'dashboard-mobile.png', fullPage: true });
		assert.deepEqual(pageErrors, []);
	} finally {
		await browser.close();
	}
}

verifyDashboard().catch(error => {
	console.error(error);
	process.exitCode = 1;
});
