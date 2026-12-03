// Pagination of the legacy vehicle list (jQuery/Isotope, vehicle_module.min.js)
// Fixture: tests/Frontend/fixtures/legacy/list.html (2 vehicles per page)

import { test, expect } from './test.mjs';

/** Aliases of the vehicles that are visible after the Isotope transitions, in display order. */
function shownAliases(page) {
    return expect.poll(() =>
        page.locator('.md-ads .item').evaluateAll((items) =>
            items
                .filter((item) => getComputedStyle(item).display !== 'none' && getComputedStyle(item).opacity === '1')
                .sort((a, b) => a.offsetTop - b.offsetTop || a.offsetLeft - b.offsetLeft)
                .map((item) => item.querySelector('a').getAttribute('href').replace(/^\/reader-(.+)\.html$/, '$1')),
        ),
    );
}

const pagination = (page) => page.getByRole('navigation', { name: 'Seitennavigation' });

test.describe('legacy pagination', () => {
    test('shows the first page', async ({ page }) => {
        await page.goto('/legacy/list.html');

        await shownAliases(page).toEqual(['bmw-320d', 'bmw-x1']);
        await expect(pagination(page).getByRole('button', { name: /^Seite \d$/ })).toHaveCount(3);
        await expect(pagination(page).getByRole('button', { name: 'Seite 1' })).toHaveAttribute('aria-current', 'page');
        await expect(pagination(page).getByRole('button', { name: 'Vorherige Seite' })).toBeDisabled();
    });

    test('changes the page and stores it in the URL hash', async ({ page }) => {
        await page.goto('/legacy/list.html');

        await pagination(page).getByRole('button', { name: 'Nächste Seite' }).click();

        await shownAliases(page).toEqual(['vw-id3', 'vw-polo']);
        expect(new URL(page.url()).hash).toBe('#page=2');

        await pagination(page).getByRole('button', { name: 'Seite 3' }).click();

        await shownAliases(page).toEqual(['audi-a6-phev', 'skoda-octavia']);
        await expect(pagination(page).getByRole('button', { name: 'Nächste Seite' })).toBeDisabled();
    });

    test('restores the page from the URL hash', async ({ page }) => {
        await page.goto('/legacy/list.html#page=3');

        await shownAliases(page).toEqual(['audi-a6-phev', 'skoda-octavia']);
    });

    test('paginates the sorted vehicles and starts on the first page after a change', async ({ page }) => {
        await page.goto('/legacy/list.html#page=2');
        await shownAliases(page).toEqual(['vw-id3', 'vw-polo']);

        await page.getByLabel('Sortierung').selectOption('price');

        await shownAliases(page).toEqual(['vw-polo', 'bmw-x1']);
        await expect(pagination(page).getByRole('button', { name: 'Seite 1' })).toHaveAttribute('aria-current', 'page');

        await pagination(page).getByRole('button', { name: 'Seite 2' }).click();
        await shownAliases(page).toEqual(['skoda-octavia', 'bmw-320d']);
        expect(new URL(page.url()).hash).toBe('#sort=price&page=2');
    });

    test('hides the pagination if the filtered vehicles fit on one page', async ({ page }) => {
        await page.goto('/legacy/list.html#page=3');

        await page.getByLabel('Marke').selectOption('.BMW');

        await shownAliases(page).toEqual(['bmw-320d', 'bmw-x1']);
        await expect(pagination(page)).toBeHidden();
    });

    test('keeps the filter options of vehicles on other pages', async ({ page }) => {
        await page.goto('/legacy/list.html');

        // combineFilters() shows the options of the matching vehicles after 500 ms
        await page.getByLabel('Sortierung').selectOption('title');
        await page.waitForTimeout(700);

        await expect(page.getByLabel('Marke').locator('option[value=".VW"]')).not.toHaveCSS('display', 'none');
    });
});
