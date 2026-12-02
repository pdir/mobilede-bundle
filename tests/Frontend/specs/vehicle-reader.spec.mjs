// Vehicle detail page: gallery, back link, CO₂ label, schema.org, security (vehicle-reader.js + Twig templates)

import { test, expect } from './test.mjs';

for (const suffix of ['', '-redesign']) {
    test.describe(`reader${suffix}`, () => {
        test('browses the gallery with the buttons', async ({ page }) => {
            await page.goto(`/reader-bmw-320d${suffix}.html`);
            const gallery = page.locator('[data-vehicle-gallery]');
            const status = gallery.locator('[data-vehicle-gallery-status]');

            await expect(status).toHaveText('1 / 3');

            await gallery.getByRole('button', { name: 'Nächstes Bild' }).click();
            await expect(status).toHaveText('2 / 3');

            await gallery.getByRole('button', { name: 'Vorheriges Bild' }).click();
            await expect(status).toHaveText('1 / 3');

            // Wraps around to the last image
            await gallery.getByRole('button', { name: 'Vorheriges Bild' }).click();
            await expect(status).toHaveText('3 / 3');
        });

        test('browses the gallery with the keyboard', async ({ page }) => {
            await page.goto(`/reader-bmw-320d${suffix}.html`);
            const gallery = page.locator('[data-vehicle-gallery]');
            const slides = gallery.locator('[data-vehicle-gallery-track] > *');

            await gallery.locator('[data-vehicle-gallery-track]').focus();
            await page.keyboard.press('ArrowRight');

            await expect(gallery.locator('[data-vehicle-gallery-status]')).toHaveText('2 / 3');
            await expect(slides.nth(1)).toHaveAttribute('aria-hidden', 'false');
            await expect(slides.nth(0)).toHaveAttribute('aria-hidden', 'true');
        });

        test('shows a single image without controls', async ({ page }) => {
            await page.goto(`/reader-bmw-x1${suffix}.html`);

            await expect(page.locator('[data-vehicle-gallery] img')).toHaveCount(1);
            await expect(page.getByRole('button', { name: 'Nächstes Bild' })).toHaveCount(0);
        });

        test('shows a placeholder without images', async ({ page }) => {
            await page.goto(`/reader-vw-id3${suffix}.html`);

            await expect(page.locator('.vehicle-image--placeholder img')).toBeVisible();
            await expect(page.locator('[data-vehicle-gallery]')).toHaveCount(0);
        });

        test('shows the CO₂ class with discharged battery of a plug-in hybrid', async ({ page }) => {
            await page.goto(`/reader-audi-a6-phev${suffix}.html`);

            await expect(page.locator('.vehicle-data__row--co2-class-discharged')).toBeVisible();
            await expect(page.locator('.vehicle-co2-label--discharged')).toBeVisible();
        });

        test('outputs imported HTML as text and sanitizes the description', async ({ page }) => {
            await page.goto(`/reader-bmw-320d${suffix}.html`);

            await expect(page.getByRole('heading', { level: 1 })).toContainText('<img src=x onerror=alert(1)>');
            await expect(page.locator('[onerror]')).toHaveCount(0);
            await expect(page.locator('.rte script')).toHaveCount(0);
            // Images of imported descriptions are removed (third-party servers, no alternative text)
            await expect(page.locator('.rte img')).toHaveCount(0);
            await expect(page.locator('.rte')).toContainText('Top Zustand');
        });
    });
}

test.describe('back link', () => {
    test('is hidden if the visitor did not come from this website', async ({ page }) => {
        await page.goto('/reader-bmw-320d.html');

        await expect(page.locator('[data-vehicle-back]')).toBeHidden();
    });

    test('returns to the filtered list', async ({ page }) => {
        await page.goto('/list-open.html');
        await page.getByLabel('Marke').selectOption('BMW');
        await page.locator('a.vehicle-card__link[href="/reader-bmw-x1.html"]').first().click();

        const back = page.locator('[data-vehicle-back] a');

        await expect(back).toBeVisible();
        await back.click();

        await expect(page).toHaveURL(/\/list-open\.html#make=BMW$/);
        await expect(page.getByLabel('Marke')).toHaveValue('BMW');
    });
});

test('adds schema.org data without HTML', async ({ page }) => {
    await page.goto('/reader-bmw-320d.html');

    const json = await page.locator('script[type="application/ld+json"]').textContent();
    const [car] = JSON.parse(json);

    expect(car['@type']).toBe('Car');
    expect(car.name).not.toContain('<');
    expect(car.offers.price).toBe(28900);
    expect(car.brand.name).toBe('BMW');
});
