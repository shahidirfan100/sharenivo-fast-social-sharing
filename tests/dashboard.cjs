const assert = require('node:assert/strict');
const { chromium } = require('playwright');

async function verifyDashboard() {
	const browser = await chromium.launch();
	try {
		const page = await browser.newPage({ viewport: { width: 1280, height: 950 } });
		const pageErrors = [];
		page.on('pageerror', error => pageErrors.push(error.message));
		await page.goto('http://127.0.0.1:8080/wp-login.php');
		await page.locator('#user_login').fill('admin');
		await page.locator('#user_pass').fill('local-ci-only');
		await page.locator('#wp-submit').click();
		await page.waitForURL('**/wp-admin/**');
		await page.goto('http://127.0.0.1:8080/wp-admin/options-general.php?page=sharenivo');

		const overview = page.getByRole('tab', { name: 'Overview' });
		const networks = page.getByRole('tab', { name: 'Networks' });
		await overview.waitFor();
		assert.equal(await overview.getAttribute('aria-selected'), 'true');
		for (const [number, name] of [[1, 'Overview'], [2, 'Networks'], [3, 'Locations'], [4, 'Design'], [6, 'Follow']]) {
			await page.getByRole('tab', { name, exact: true }).click();
			await page.evaluate(() => window.scrollTo(0, 0));
			await page.screenshot({ path: 'screenshot-' + number + '.png', fullPage: true, animations: 'disabled' });
		}

		const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
		await mobile.goto('http://127.0.0.1:8080/?p=' + process.env.SHARENIVO_SCREENSHOT_POST);
		const inline = mobile.locator('[data-sharenivo-location="inline"]');
		const sticky = mobile.locator('[data-sharenivo-location="sticky"].sharenivo-sticky--full');
		await inline.waitFor({ state: 'visible' });
		await sticky.waitFor({ state: 'visible' });
		await inline.scrollIntoViewIfNeeded();
		assert.ok(await mobile.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1));
		await mobile.screenshot({ path: 'screenshot-5.png', animations: 'disabled' });
		await mobile.close();

		await overview.click();
		await overview.press('ArrowRight');
		assert.equal(await networks.getAttribute('aria-selected'), 'true');

		const order = page.locator('#sharenivo-network-order');
		const before = (await order.inputValue()).split(',');
		assert.ok(before.length >= 2);
		const moveDown = page.locator('#sharenivo-order-list li').first().getByRole('button', { name: 'Move down' });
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
