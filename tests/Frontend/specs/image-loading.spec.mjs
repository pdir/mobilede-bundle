// Lazy loading of the vehicle images (setting "Images without lazy loading")

import { test, expect } from './test.mjs';

const image = (page, alias) => page.locator(`[data-vehicle-item]:has(a[href="/reader-${alias}.html"]) .vehicle-card__image img`);

test.describe('image loading', () => {
    test('lazy loads all images by default', async ({ page }) => {
        await page.goto('/list.html');

        await expect(image(page, 'bmw-320d')).toHaveAttribute('loading', 'lazy');
        await expect(image(page, 'bmw-320d')).not.toHaveAttribute('fetchpriority', /.*/);
    });

    test('loads the first images immediately', async ({ page }) => {
        await page.goto('/list-eager.html');

        // First image: immediately and with high priority (Largest Contentful Paint)
        await expect(image(page, 'bmw-320d')).not.toHaveAttribute('loading', /.*/);
        await expect(image(page, 'bmw-320d')).toHaveAttribute('fetchpriority', 'high');

        await expect(image(page, 'bmw-x1')).not.toHaveAttribute('loading', /.*/);
        await expect(image(page, 'bmw-x1')).not.toHaveAttribute('fetchpriority', /.*/);

        // From the third vehicle on (placeholder of vw-id3), the images are lazy loaded
        await expect(image(page, 'vw-id3')).toHaveAttribute('loading', 'lazy');
        await expect(image(page, 'vw-polo')).toHaveAttribute('loading', 'lazy');
    });

    test('loads the first image of the detail page immediately', async ({ page }) => {
        await page.goto('/reader-bmw-320d.html');
        const images = page.locator('[data-vehicle-gallery] img');

        await expect(images.first()).not.toHaveAttribute('loading', /.*/);
        await expect(images.first()).toHaveAttribute('fetchpriority', 'high');
        await expect(images.nth(1)).toHaveAttribute('loading', 'lazy');
    });
});
