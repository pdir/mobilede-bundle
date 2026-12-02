// Vehicle list: filters, sorting, URL hash, shuffle (vehicle-list.js + Twig templates)
// Expected values: see tests/Frontend/fixtures/vehicles.php

import { test, expect, visibleAliases } from './test.mjs';

const ALL = ['bmw-320d', 'bmw-x1', 'vw-id3', 'vw-polo', 'audi-a6-phev', 'skoda-octavia'];

for (const layout of ['list', 'list-redesign']) {
    test.describe(`${layout}`, () => {
        test('shows all vehicles in the original order', async ({ page }) => {
            await page.goto(`/${layout}.html`);
            expect(await visibleAliases(page)).toEqual(ALL);
        });

        test('filters by make', async ({ page }) => {
            await page.goto(`/${layout}.html`);
            await page.getByRole('button', { name: 'Erweiterte Suche' }).click();
            await page.getByLabel('Marke').selectOption('BMW');

            expect(await visibleAliases(page)).toEqual(['bmw-320d', 'bmw-x1']);
            await expect(page.locator('[data-vehicle-count]')).toHaveText('2 von 6 Fahrzeugen');
            expect(new URL(page.url()).hash).toBe('#make=BMW');
        });
    });
}

test.describe('filters', () => {
    test.beforeEach(async ({ page }) => {
        await page.goto('/list-open.html');
    });

    test('are collapsed by default and can be opened', async ({ page }) => {
        await page.goto('/list.html');
        const toggle = page.getByRole('button', { name: 'Erweiterte Suche' });

        await expect(toggle).toHaveAttribute('aria-expanded', 'false');
        await expect(page.getByLabel('Marke')).toBeHidden();

        await toggle.click();

        await expect(toggle).toHaveAttribute('aria-expanded', 'true');
        await expect(page.getByLabel('Marke')).toBeVisible();
    });

    test('filters by several colors (OR)', async ({ page }) => {
        await page.locator('input[data-vehicle-filter="color"][value="WHITE"]').check();
        await page.locator('input[data-vehicle-filter="color"][value="BLUE"]').check();

        expect(await visibleAliases(page)).toEqual(['bmw-x1', 'vw-id3', 'skoda-octavia']);
        // The checkboxes are sorted by label (Blau, Schwarz, Weiß)
        expect(new URL(page.url()).hash).toBe('#color=BLUE%2CWHITE');
    });

    test('combines make and color (AND) and disables options without results', async ({ page }) => {
        await page.getByLabel('Marke').selectOption('VW');

        await expect(page.locator('input[data-vehicle-filter="color"][value="WHITE"]')).toBeDisabled();
        await expect(page.locator('input[data-vehicle-filter="color"][value="BLUE"]')).toBeEnabled();
        await expect(page.getByLabel('Marke').locator('option[value="Audi"]')).toBeEnabled();

        await page.locator('input[data-vehicle-filter="color"][value="BLACK"]').check();

        expect(await visibleAliases(page)).toEqual(['vw-polo']);
    });

    test('filters by price range', async ({ page }) => {
        const range = page.locator('[data-vehicle-range="price"]');

        await range.locator('[data-vehicle-range-min]').fill('20000');

        expect(await visibleAliases(page)).toEqual(['bmw-320d', 'vw-id3', 'audi-a6-phev', 'skoda-octavia']);
        await expect(range.locator('[data-vehicle-range-output]')).toContainText('20.000');
        expect(new URL(page.url()).hash).toBe('#price=20000-45000');
    });

    test('keeps the minimum of a range below the maximum', async ({ page }) => {
        const range = page.locator('[data-vehicle-range="mileage"]');

        await range.locator('[data-vehicle-range-max]').fill('50000');
        await range.locator('[data-vehicle-range-min]').fill('100000');

        await expect(range.locator('[data-vehicle-range-min]')).toHaveValue('50000');
        expect(await visibleAliases(page)).toEqual([]);
    });

    test('shows the no result message', async ({ page }) => {
        const empty = page.getByText('Es konnten keine passenden Fahrzeuge gefunden werden.');

        await expect(empty).toBeHidden();

        await page.getByLabel('Marke').selectOption('Audi');
        await page.locator('[data-vehicle-range="price"] [data-vehicle-range-max]').fill('20000');

        await expect(empty).toBeVisible();
        await expect(page.locator('[data-vehicle-count]')).toHaveText('0 von 6 Fahrzeugen');
    });

    test('resets all filters and the sorting', async ({ page }) => {
        await page.getByLabel('Marke').selectOption('BMW');
        await page.getByLabel('Sortierung').selectOption('price-asc');
        await page.getByRole('button', { name: 'Zurücksetzen' }).click();

        expect(await visibleAliases(page)).toEqual(ALL);
        await expect(page.getByLabel('Marke')).toHaveValue('');
        expect(new URL(page.url()).hash).toBe('');
    });
});

test.describe('independent filters', () => {
    test('do not disable options of other filters', async ({ page }) => {
        await page.goto('/list-independent.html');
        await page.getByLabel('Marke').selectOption('VW');

        await expect(page.locator('input[data-vehicle-filter="color"][value="WHITE"]')).toBeEnabled();
    });
});

test.describe('sorting', () => {
    const cases = {
        'price-asc': ['vw-polo', 'bmw-x1', 'skoda-octavia', 'bmw-320d', 'vw-id3', 'audi-a6-phev'],
        'price-desc': ['audi-a6-phev', 'vw-id3', 'bmw-320d', 'skoda-octavia', 'bmw-x1', 'vw-polo'],
        'power-desc': ['audi-a6-phev', 'vw-id3', 'bmw-320d', 'skoda-octavia', 'bmw-x1', 'vw-polo'],
        'mileage-asc': ['vw-id3', 'audi-a6-phev', 'bmw-320d', 'bmw-x1', 'skoda-octavia', 'vw-polo'],
        title: ['audi-a6-phev', 'bmw-320d', 'bmw-x1', 'skoda-octavia', 'vw-id3', 'vw-polo'],
    };

    for (const [sort, expected] of Object.entries(cases)) {
        test(`sorts by ${sort}`, async ({ page }) => {
            await page.goto('/list.html');
            await page.getByLabel('Sortierung').selectOption(sort);

            expect(await visibleAliases(page)).toEqual(expected);
        });
    }

    test('restores the original order', async ({ page }) => {
        await page.goto('/list.html');
        await page.getByLabel('Sortierung').selectOption('price-asc');
        await page.getByLabel('Sortierung').selectOption('');

        expect(await visibleAliases(page)).toEqual(ALL);
    });
});

test.describe('URL hash', () => {
    test('restores filters and sorting and opens the filters', async ({ page }) => {
        await page.goto('/list.html#make=VW&sort=price-asc');

        await expect(page.getByLabel('Marke')).toBeVisible();
        await expect(page.getByLabel('Marke')).toHaveValue('VW');
        await expect(page.getByLabel('Sortierung')).toHaveValue('price-asc');
        expect(await visibleAliases(page)).toEqual(['vw-polo', 'vw-id3']);
    });

    test('ignores invalid values', async ({ page }) => {
        await page.goto('/list-open.html#make=%3Cscript%3E&sort=drop&price=abc');

        await expect(page.getByLabel('Marke')).toHaveValue('');
        await expect(page.getByLabel('Sortierung')).toHaveValue('');
        expect(await visibleAliases(page)).toEqual(ALL);
    });

    test('follows hash changes (back/forward)', async ({ page }) => {
        await page.goto('/list-open.html');
        await page.evaluate(() => (location.hash = 'color=BLACK'));

        await expect(page.locator('input[data-vehicle-filter="color"][value="BLACK"]')).toBeChecked();
        expect(await visibleAliases(page)).toEqual(['bmw-320d', 'vw-polo', 'audi-a6-phev']);
    });
});

test.describe('special modes', () => {
    test('shuffles the vehicles on page load', async ({ page }) => {
        // Deterministic Fisher-Yates with Math.random() = 0
        await page.addInitScript(() => (Math.random = () => 0));
        await page.goto('/list-shuffle.html');

        expect(await visibleAliases(page)).toEqual(['bmw-x1', 'vw-id3', 'vw-polo', 'audi-a6-phev', 'skoda-octavia', 'bmw-320d']);
    });

    test('only shows the filter and passes it to the list page', async ({ page }) => {
        await page.goto('/list-only-filter.html');

        await expect(page.locator('[data-vehicle-items]')).toBeHidden();
        await expect(page.getByText('Es konnten keine passenden Fahrzeuge gefunden werden.')).toBeHidden();

        await page.getByLabel('Marke').selectOption('BMW');

        await expect(page.locator('[data-vehicle-filter-submit]')).toHaveAttribute('href', /\/list\.html#make=BMW$/);
        await expect(page.locator('[data-vehicle-count]')).toHaveText('2 von 6 Fahrzeugen');
    });

    test('shows the no result message for an empty list', async ({ page }) => {
        await page.goto('/list-empty.html');

        await expect(page.getByText('Es konnten keine passenden Fahrzeuge gefunden werden.')).toBeVisible();
    });
});

test.describe('security', () => {
    test('outputs imported HTML and insert tags as text', async ({ page }) => {
        await page.goto('/list.html');
        const link = page.locator('a.vehicle-card__link[href="/reader-bmw-320d.html"]').first();

        await expect(link).toContainText('<img src=x onerror=alert(1)>');
        await expect(page.locator('img[onerror]')).toHaveCount(0);
        // The insert tag is neutralized with a zero-width space
        expect(await link.textContent()).not.toContain('{{date}}');
    });
});
