const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const origin = 'http://127.0.0.1:8080';
const pluginPath = '/plugins/sharenivo-fast-social-sharing/';
const adminPath = '/wp-admin/options-general.php?page=sharenivo';
const viewports = [
	{ width: 320, height: 700 },
	{ width: 390, height: 844 },
	{ width: 768, height: 1024 },
	{ width: 1440, height: 900 }
];
const safeUrl = (url) => {
	const parsed = new URL(url);
	return parsed.origin + parsed.pathname;
};

async function observe(page, label, privateFrontend = false) {
	const failures = [];
	const assets = new Map();
	const pending = new Map();
	const events = [];
	const cdp = await page.context().newCDPSession(page);
	await cdp.send('Network.enable');
	await cdp.send('Network.setCacheDisabled', { cacheDisabled: true });
	await cdp.send('Log.enable');
	await cdp.send('Runtime.enable');
	const fail = (kind, detail) => failures.push(label + ' ' + kind + ': ' + detail);

	cdp.on('Network.requestWillBeSent', ({ requestId, request }) => {
		if (!/^https?:/.test(request.url)) return;
		pending.set(requestId, safeUrl(request.url));
		if (privateFrontend && new URL(request.url).origin !== origin) fail('off-site request', safeUrl(request.url));
	});
	cdp.on('Network.responseReceived', ({ requestId, response }) => {
		const url = safeUrl(response.url);
		events.push({ kind: 'http', status: response.status, url });
		if (response.status >= 400) fail('HTTP ' + response.status, url);
		if (url.includes(pluginPath)) assets.set(requestId, { url, status: response.status, bytes: null });
	});
	cdp.on('Network.loadingFinished', ({ requestId, encodedDataLength }) => {
		if (assets.has(requestId)) assets.get(requestId).bytes = encodedDataLength;
		pending.delete(requestId);
	});
	cdp.on('Network.loadingFailed', ({ requestId, errorText, canceled }) => {
		// Only an explicitly browser-canceled navigation can be harmless, and never a plugin asset.
		const url = pending.get(requestId) || 'unknown URL';
		if (!canceled || url.includes(pluginPath)) fail('network failure ' + errorText, url);
		pending.delete(requestId);
	});
	cdp.on('Log.entryAdded', ({ entry }) => {
		if (entry.level === 'error') fail('DevTools ' + entry.source, (entry.url ? safeUrl(entry.url) : '') + ' ' + entry.text.split('?')[0].slice(0, 160));
		if (entry.level === 'warning') events.push({ kind: 'warning', source: entry.source, message: entry.text.split('?')[0].slice(0, 160) });
	});
	cdp.on('Runtime.exceptionThrown', ({ exceptionDetails }) => fail('uncaught exception', exceptionDetails.text));
	page.on('pageerror', error => fail('pageerror', error.message.split('?')[0].slice(0, 160)));
	page.on('console', message => {
		if (message.type() === 'error') fail('console.error', message.text().split('?')[0].slice(0, 160));
		if (message.type() === 'warning') events.push({ kind: 'warning', message: message.text().split('?')[0].slice(0, 160) });
	});
	page.on('requestfailed', request => {
		const url = safeUrl(request.url());
		if (request.failure()?.errorText !== 'net::ERR_ABORTED' || !request.isNavigationRequest() || url.includes(pluginPath)) {
			fail('requestfailed', url + ' ' + request.failure()?.errorText);
		}
	});
	if (privateFrontend) {
		// Fail and block any external request from the disposable test post; never contact social providers.
		await page.route('**/*', async route => {
			const url = new URL(route.request().url());
			if (/^https?:$/.test(url.protocol) && url.origin !== origin) {
				fail('blocked external request', safeUrl(url.href));
				await route.abort();
			} else {
				await route.continue();
			}
		});
	}

	return {
		assets,
		finish() {
			console.log(JSON.stringify({ label, assets: [...assets.values()], events, failures: [...new Set(failures)] }));
			assert.deepEqual([...new Set(failures)], [], label + ' Chrome DevTools errors');
		}
	};
}

async function login(context, account, password, destination) {
	const page = await context.newPage();
	await page.goto(origin + '/wp-login.php?redirect_to=' + encodeURIComponent(origin + destination));
	await page.locator('#user_login').fill(account);
	await page.locator('#user_pass').fill(password);
	await Promise.all([page.waitForURL(url => url.pathname !== '/wp-login.php'), page.locator('#wp-submit').click()]);
	await page.waitForLoadState('networkidle');
	return page;
}

async function admin(browser) {
	const context = await browser.newContext({ viewport: viewports[3] });
	await context.tracing.start({ screenshots: true, snapshots: true });
	const page = await login(context, 'admin', 'local-ci-only', adminPath);
	const errors = await observe(page, 'admin');
	try {
		await page.goto(origin + adminPath, { waitUntil: 'networkidle' });
		const root = page.locator('.sharenivo-admin');
		await root.waitFor();
		for (const viewport of viewports) {
			await page.setViewportSize(viewport);
			for (const name of ['Overview', 'Networks', 'Locations', 'Design', 'Follow', 'Advanced']) {
				const tab = page.getByRole('tab', { name, exact: true });
				await tab.click();
				assert.equal(await tab.getAttribute('aria-selected'), 'true');
				const panelId = await tab.getAttribute('aria-controls');
				assert.ok(await page.locator('#' + panelId).isVisible(), 'Hidden panel ' + name);
				assert.ok(await root.evaluate(node => node.scrollWidth <= node.clientWidth + 1), name + ' horizontal overflow at ' + viewport.width);
				const save = page.getByRole('button', { name: 'Save ShareNivo settings' });
				await save.scrollIntoViewIfNeeded();
				const box = await save.boundingBox();
				assert.ok(box && box.x >= -1 && box.x + box.width <= viewport.width + 1, 'Save control clipped at ' + viewport.width);
			}
			const overview = page.getByRole('tab', { name: 'Overview', exact: true });
			await overview.click();
			await overview.press('ArrowRight');
			assert.equal(await page.getByRole('tab', { name: 'Networks', exact: true }).getAttribute('aria-selected'), 'true');
			await page.screenshot({ path: 'admin-' + viewport.width + '.png', animations: 'disabled' });
		}
		await page.waitForLoadState('networkidle');
		errors.finish();
		await context.tracing.stop();
	} catch (error) {
		await page.screenshot({ path: 'admin-failure.png', fullPage: true }).catch(() => {});
		await context.tracing.stop({ path: 'admin-failure.zip' });
		throw error;
	} finally {
		await context.close();
	}
}

async function frontend(browser, label, path, active) {
	for (const viewport of viewports) {
		const context = await browser.newContext({ viewport, reducedMotion: 'reduce' });
		await context.tracing.start({ screenshots: true, snapshots: true });
		const page = await context.newPage();
		const screen = label + '-' + viewport.width;
		const errors = await observe(page, screen, true);
		try {
			const response = await page.goto(origin + path, { waitUntil: 'networkidle' });
			assert.equal(response.status(), 200);
			assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1), screen + ' page overflow');
			if (active) {
				const group = page.locator('[data-sharenivo-location="inline"]');
				await group.waitFor({ state: 'visible' });
				assert.equal(await group.count(), 1, 'Duplicate inline groups');
				const buttons = group.locator('a, button');
				assert.ok(await buttons.count() >= 2, 'Missing sharing buttons');
				const unnamed = await buttons.evaluateAll(nodes => nodes.filter(node => !(node.getAttribute('aria-label') || node.textContent.trim() || node.getAttribute('title'))).length);
				assert.equal(unnamed, 0, 'Unnamed share controls');
				assert.ok(await group.evaluate(node => node.scrollWidth <= node.clientWidth + 1), 'Share buttons overflow');
				const assetRows = [...errors.assets.values()];
				assert.equal(assetRows.length, 2, 'Expected one stylesheet and one script');
				for (const name of ['public.css', 'public.js']) {
					assert.ok(assetRows.some(row => row.url.endsWith('/' + name) && row.status === 200 && row.bytes > 0), 'Missing successful transfer: ' + name);
				}
				const transferred = assetRows.reduce((sum, row) => sum + row.bytes, 0);
				assert.ok(transferred <= 48 * 1024, 'Plugin frontend transfer exceeded 48 KiB: ' + transferred);
			} else {
				assert.equal(await page.locator('.sharenivo-share').count(), 0, 'Unexpected share controls');
				assert.deepEqual([...errors.assets.values()], [], screen + ': unexpected plugin assets');
			}
			await page.screenshot({ path: screen + '.png', animations: 'disabled' });
			errors.finish();
			await context.tracing.stop();
		} catch (error) {
			await page.screenshot({ path: screen + '-failure.png', fullPage: true }).catch(() => {});
			await context.tracing.stop({ path: screen + '-failure.zip' });
			throw error;
		} finally {
			await context.close();
		}
	}
}

async function verify() {
	const browser = await chromium.launch();
	try {
		await admin(browser);
		const context = await browser.newContext();
		try {
			// Expected 403 is exercised by API request, not hidden from browser error monitoring.
			await login(context, 'reviewer', 'local-review-only', '/wp-admin/profile.php');
			const denied = await context.request.get(origin + adminPath, { maxRedirects: 0 });
			assert.equal(denied.status(), 403, 'Subscriber can access protected settings');
		} finally {
			await context.close();
		}
		await frontend(browser, 'automatic-post', '/?p=' + process.env.QA_POST, true);
		await frontend(browser, 'manual-page', '/?page_id=' + process.env.QA_MANUAL, true);
		await frontend(browser, 'manual-block', '/?page_id=' + process.env.QA_BLOCK, true);
		await frontend(browser, 'excluded-page', '/?page_id=' + process.env.QA_PLAIN, false);
		await frontend(browser, 'inactive-home', '/', false);
	} finally {
		await browser.close();
	}
}

verify().catch(error => {
	console.error(error);
	process.exitCode = 1;
});
