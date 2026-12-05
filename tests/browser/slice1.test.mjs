import { expect, test } from '@playwright/test';

async function assertZeroOverflowAndErrors(page, url) {
    const errors = [];

    page.on('console', (message) => {
        if (message.type() === 'error') {
            errors.push(`console.error: ${message.text()}`);
        }
    });
    page.on('pageerror', (error) => {
        errors.push(`pageerror: ${error.message}`);
    });

    const response = await page.goto(url);
    expect(response?.status()).toBe(200);

    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
    expect(overflow).toBe(false);
    expect(errors).toEqual([]);
}

test('index filters, paginates, hides disabled/pending content, and stays responsive on desktop and mobile', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await assertZeroOverflowAndErrors(page, '/forum');

    await expect(page.locator('h1')).toContainText('Community Discussions');
    await expect(page.locator('[data-forum-channels]')).toContainText('Announcements');
    await expect(page.locator('[data-forum-channels]')).not.toContainText('Hidden Channel');
    await expect(page.locator('body')).not.toContainText('Disabled Hidden Thread');
    await expect(page.locator('body')).not.toContainText('Pending Moderation Thread');
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'index, follow');

    await page.locator('[data-forum-status="solved"]').click();
    await expect(page).toHaveURL(/status=solved/);
    await expect(page.locator('[data-forum-thread-card]')).toHaveCount(1);
    await expect(page.locator('[data-forum-thread-card]').first()).toContainText('How to configure dual DB testing');

    await page.locator('[data-forum-filters-reset]').click();
    await expect(page).toHaveURL(/\/forum$/);
    await expect(page.locator('[data-forum-pagination]')).toBeVisible();

    await page.locator('[data-forum-pagination] a', { hasText: '2' }).first().click();
    await expect(page).toHaveURL(/page=2/);

    await page.setViewportSize({ width: 375, height: 812 });
    await assertZeroOverflowAndErrors(page, '/forum');
});

test('channel and tag screens handle navigation, 301 retired slug redirects, and disabled 404s', async ({ page, request }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await assertZeroOverflowAndErrors(page, '/forum/channels/laravel');
    await expect(page.locator('h1')).toContainText('Laravel');
    await expect(page.locator('[data-forum-thread-card]').first()).toContainText('QuantumIndexer');

    const redirectChannel = await request.get('/forum/channels/old-laravel', { maxRedirects: 0 });
    expect(redirectChannel.status()).toBe(301);
    expect(redirectChannel.headers().location).toContain('/forum/channels/laravel');

    const disabledChannel = await request.get('/forum/channels/hidden-channel', { maxRedirects: 0 });
    expect(disabledChannel.status()).toBe(404);

    const disabledRedirect = await request.get('/forum/channels/old-hidden', { maxRedirects: 0 });
    expect(disabledRedirect.status()).toBe(404);

    await assertZeroOverflowAndErrors(page, '/forum/tags/eloquent');
    await expect(page.locator('h1')).toContainText('Eloquent');

    const redirectTag = await request.get('/forum/tags/old-eloquent', { maxRedirects: 0 });
    expect(redirectTag.status()).toBe(301);
    expect(redirectTag.headers().location).toContain('/forum/tags/eloquent');

    await page.setViewportSize({ width: 375, height: 812 });
    await assertZeroOverflowAndErrors(page, '/forum/channels/laravel');
    await assertZeroOverflowAndErrors(page, '/forum/tags/eloquent');
});

test('search screen handles blank queries, keyword matching, and strict noindex nofollow without json-ld', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await assertZeroOverflowAndErrors(page, '/forum/search');
    await expect(page.locator('[data-forum-empty]')).toBeVisible();
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'noindex, nofollow');
    await expect(page.locator('script[type="application/ld+json"]')).toHaveCount(0);

    await page.locator('[data-forum-search-form] input[name="q"]').fill('QuantumIndexer');
    await page.locator('[data-forum-search-form] input[name="q"]').press('Enter');

    await expect(page).toHaveURL(/\/forum\/search\?q=QuantumIndexer/);
    await expect(page.locator('[data-forum-thread-card]')).toHaveCount(1);
    await expect(page.locator('[data-forum-thread-card]').first()).toContainText('QuantumIndexer architecture for fast discovery');
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'noindex, nofollow');
    await expect(page.locator('script[type="application/ld+json"]')).toHaveCount(0);

    await page.setViewportSize({ width: 375, height: 812 });
    await assertZeroOverflowAndErrors(page, '/forum/search?q=QuantumIndexer');
});

test('leaderboard switches periods cleanly and gates my reputation behind authentication', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await assertZeroOverflowAndErrors(page, '/forum/leaderboard?tab=reputation');

    await expect(page.locator('[data-forum-leaderboard-tab="reputation"]')).toHaveCount(0);
    await expect(page.locator('[data-forum-reputation-entry]')).toHaveCount(0);
    await expect(page.locator('[data-forum-leaderboard-row]').first()).toContainText('Linus Torvalds');

    await page.locator('[data-forum-leaderboard-period="week"]').click();
    await expect(page).toHaveURL(/period=week/);
    await expect(page.locator('[data-forum-leaderboard-row]').first()).toContainText('Ada Lovelace');
    await expect(page.locator('body')).not.toContainText('Linus Torvalds');

    await page.goto('/_harness/login/user-ada');
    await assertZeroOverflowAndErrors(page, '/forum/leaderboard');

    await expect(page.locator('[data-forum-leaderboard-tab="reputation"]')).toBeVisible();
    await page.locator('[data-forum-leaderboard-tab="reputation"]').click();
    await expect(page).toHaveURL(/tab=reputation/);
    await expect(page.locator('[data-forum-reputation-entry]')).toHaveCount(2);
    await expect(page.locator('body')).not.toContainText('@example.com');

    await page.setViewportSize({ width: 375, height: 812 });
    await assertZeroOverflowAndErrors(page, '/forum/leaderboard?tab=reputation');
    await page.goto('/_harness/logout');
});
