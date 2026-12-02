// Shared test fixture: serves the (fictitious) mobile.de images locally and fails
// on JavaScript errors and on dialogs (e.g. alert() of an XSS payload).

import { test as base, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

const placeholder = readFileSync(fileURLToPath(new URL('../../../public/img/fahrzeugmanager_platzhalter.jpg', import.meta.url)));

export const test = base.extend({
    page: async ({ page }, use) => {
        const errors = [];

        page.on('pageerror', (error) => errors.push(error.message));
        page.on('dialog', async (dialog) => {
            errors.push(`Unexpected dialog: ${dialog.message()}`);
            await dialog.dismiss();
        });

        await page.route('https://img.example.test/**', (route) => route.fulfill({ body: placeholder, contentType: 'image/jpeg' }));

        await use(page);

        expect(errors, 'JavaScript errors or dialogs').toEqual([]);
    },
});

export { expect };

/** Aliases of the visible vehicle cards in display order. */
export async function visibleAliases(page) {
    return page.locator('[data-vehicle-item]:visible a.vehicle-card__link').evaluateAll((links) => [
        ...new Set(links.map((link) => link.getAttribute('href').replace(/^\/reader-(.+)\.html$/, '$1'))),
    ]);
}
