// Back end: module info box of the vehicle list (vehicle_backend.js)
//
// The fixture simulates the Contao 5.7 list view and the Turbo frame update; the real
// Turbo behavior is tested against a Contao installation (stage 2).

import { test, expect } from './test.mjs';

test.describe('module info', () => {
    test.skip(({ isMobile }) => isMobile, 'The back end is tested on desktop only');

    test('is moved below the pagination', async ({ page }) => {
        await page.goto('/backend/list.html');
        const info = page.locator('#pdirVehicleInfo');

        await expect(info).toBeVisible();
        await expect(info).toHaveCount(1);
        // Contao 5.7 wraps the pagination in a form (POST navigation)
        expect(await info.evaluate((element) => element.previousElementSibling?.matches('form:has(> .tl_pagination)'))).toBe(true);
    });

    test('turns the pagination into a footer above the info box', async ({ page }) => {
        await page.goto('/backend/list.html');
        const pagination = page.locator('.tl_pagination-lp');

        // Contao styles it as the rounded bottom of the panel
        await expect(pagination).toHaveCSS('border-bottom-left-radius', '0px');
        await expect(pagination).toHaveCSS('border-bottom-width', '1px');
    });

    test('stays visible after a Turbo frame update (filter, sorting, pagination)', async ({ page }) => {
        await page.goto('/backend/list.html');

        for (let i = 0; i < 2; ++i) {
            await page.evaluate(() => window.simulateFrameUpdate('list'));

            await expect(page.locator('#pdirVehicleInfo')).toBeVisible();
            await expect(page.locator('#pdirVehicleInfo')).toHaveCount(1);
        }
    });

    test('is not moved into the form in select mode', async ({ page }) => {
        await page.goto('/backend/list.html?mode=select');
        const info = page.locator('#pdirVehicleInfo');

        await expect(info).toBeVisible();
        expect(await info.evaluate((element) => element.closest('#tl_select') === null && element.previousElementSibling?.id === 'tl_select')).toBe(true);
    });

    test('is shown for an empty list', async ({ page }) => {
        await page.goto('/backend/list.html?mode=empty');

        await expect(page.locator('#pdirVehicleInfo')).toBeVisible();
    });

    test('is not moved twice by repeated events', async ({ page }) => {
        await page.goto('/backend/list.html');
        await page.evaluate(() => {
            document.dispatchEvent(new Event('turbo:load'));
            document.dispatchEvent(new Event('turbo:render'));
        });

        await expect(page.locator('#pdirVehicleInfo')).toHaveCount(1);
        expect(await page.locator('#pdirVehicleInfo').evaluate((element) => element.previousElementSibling?.matches('form:has(> .tl_pagination)'))).toBe(true);
    });
});
