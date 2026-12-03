// Pagination of the vehicle list (vehicle-list.js, list-paged.html: 2 vehicles per page)
// Expected values: see tests/Frontend/fixtures/vehicles.php

import { test, expect, visibleAliases } from './test.mjs';

const pagination = (page) => page.getByRole('navigation', { name: 'Seitennavigation' });

test.describe('pagination', () => {
    test('shows the first page', async ({ page }) => {
        await page.goto('/list-paged.html');
        const nav = pagination(page);

        expect(await visibleAliases(page)).toEqual(['bmw-320d', 'bmw-x1']);
        await expect(nav.getByRole('button', { name: /^Seite \d$/ })).toHaveCount(3);
        await expect(nav.getByRole('button', { name: 'Seite 1' })).toHaveAttribute('aria-current', 'page');
        await expect(nav.getByRole('button', { name: 'Vorherige Seite' })).toBeDisabled();
        // The count refers to all matching vehicles, not to the page
        await expect(page.locator('[data-vehicle-count]')).toHaveText('6 von 6 Fahrzeugen');
    });

    test('changes the page and stores it in the URL hash', async ({ page }) => {
        await page.goto('/list-paged.html');
        const nav = pagination(page);

        await nav.getByRole('button', { name: 'Nächste Seite' }).click();

        expect(await visibleAliases(page)).toEqual(['vw-id3', 'vw-polo']);
        expect(new URL(page.url()).hash).toBe('#page=2');

        await nav.getByRole('button', { name: 'Seite 3' }).click();

        expect(await visibleAliases(page)).toEqual(['audi-a6-phev', 'skoda-octavia']);
        await expect(nav.getByRole('button', { name: 'Nächste Seite' })).toBeDisabled();
    });

    test('restores the page from the URL hash without opening the filters', async ({ page }) => {
        await page.goto('/list-paged.html#page=3');

        expect(await visibleAliases(page)).toEqual(['audi-a6-phev', 'skoda-octavia']);
        await expect(page.getByRole('button', { name: 'Erweiterte Suche' })).toHaveAttribute('aria-expanded', 'false');
    });

    test('limits an invalid page number', async ({ page }) => {
        await page.goto('/list-paged.html#page=99');
        expect(await visibleAliases(page)).toEqual(['audi-a6-phev', 'skoda-octavia']);

        await page.goto('/list-paged.html#page=abc');
        expect(await visibleAliases(page)).toEqual(['bmw-320d', 'bmw-x1']);
    });

    test('paginates the sorted vehicles', async ({ page }) => {
        await page.goto('/list-paged.html#sort=price-asc&page=2');

        expect(await visibleAliases(page)).toEqual(['skoda-octavia', 'bmw-320d']);
    });

    test('starts on the first page after changing a filter or the sorting', async ({ page }) => {
        await page.goto('/list-paged.html#page=2');
        await page.getByRole('button', { name: 'Erweiterte Suche' }).click();
        await page.getByLabel('Sortierung').selectOption('price-asc');

        expect(await visibleAliases(page)).toEqual(['vw-polo', 'bmw-x1']);
        expect(new URL(page.url()).hash).toBe('#sort=price-asc');

        // Two BMW fit on one page, so the pagination is hidden
        await page.getByLabel('Marke').selectOption('BMW');

        expect(await visibleAliases(page)).toEqual(['bmw-x1', 'bmw-320d']);
        await expect(pagination(page)).toBeHidden();
    });

    test('keeps the keyboard focus in the pagination', async ({ page }) => {
        await page.goto('/list-paged.html');
        const nav = pagination(page);

        await nav.getByRole('button', { name: 'Nächste Seite' }).focus();
        await page.keyboard.press('Enter');

        await expect(nav.getByRole('button', { name: 'Seite 2' })).toBeFocused();
    });

    test('works without visible filters', async ({ page }) => {
        await page.goto('/list-paged-hidden-filters.html');

        expect(await visibleAliases(page)).toEqual(['bmw-320d', 'bmw-x1', 'vw-id3', 'vw-polo']);

        await pagination(page).getByRole('button', { name: 'Seite 2' }).click();

        expect(await visibleAliases(page)).toEqual(['audi-a6-phev', 'skoda-octavia']);
    });
});
