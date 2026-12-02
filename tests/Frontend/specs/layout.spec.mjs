// Layout and accessibility of all page types (all browsers and viewports of the config)

import AxeBuilder from '@axe-core/playwright';
import { test, expect } from './test.mjs';

const PAGES = ['list-open.html', 'list-redesign.html', 'list-only-filter.html', 'reader-bmw-320d.html', 'reader-bmw-320d-redesign.html', 'reader-audi-a6-phev.html'];

for (const path of PAGES) {
    test(`${path} has no horizontal scrolling`, async ({ page }) => {
        await page.goto(`/${path}`);

        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);

        expect(overflow).toBeLessThanOrEqual(0);
    });

    test(`${path} has no WCAG 2.1 A/AA violations`, async ({ page }, testInfo) => {
        test.skip(testInfo.project.name !== 'chromium', 'axe-core results do not depend on the browser');

        await page.goto(`/${path}`);

        const results = await new AxeBuilder({ page })
            .include('main')
            .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
            .analyze();

        expect(results.violations.map((violation) => `${violation.id}: ${violation.nodes.map((node) => node.target.join(' ')).join(', ')}`)).toEqual([]);
    });
}
