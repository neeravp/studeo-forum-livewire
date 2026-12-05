import { expect, test } from '@playwright/test';

async function visitAndAssertClean(page, url) {
    const errors = [];
    const failedAssets = [];

    const onConsole = (message) => {
        if (message.type() === 'error') {
            errors.push(`console.error: ${message.text()}`);
        }
    };
    const onPageError = (error) => {
        errors.push(`pageerror: ${error.message}`);
    };
    const onResponse = (response) => {
        const type = response.request().resourceType();
        if (['stylesheet', 'script', 'font', 'image'].includes(type) && response.status() >= 400) {
            failedAssets.push(`${type} ${response.status()} ${response.url()}`);
        }
    };
    const onRequestFailed = (request) => {
        const type = request.resourceType();
        if (['stylesheet', 'script', 'font', 'image'].includes(type)) {
            failedAssets.push(`${type} FAILED ${request.url()}`);
        }
    };

    page.on('console', onConsole);
    page.on('pageerror', onPageError);
    page.on('response', onResponse);
    page.on('requestfailed', onRequestFailed);

    await page.addInitScript(() => {
        window.__forumCspViolations = 0;
        document.addEventListener('securitypolicyviolation', () => {
            window.__forumCspViolations += 1;
        });
    });

    const response = await page.goto(url);
    expect(response?.status()).toBe(200);

    const cspCount = await page.evaluate(() => window.__forumCspViolations ?? 0);
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);

    page.off('console', onConsole);
    page.off('pageerror', onPageError);
    page.off('response', onResponse);
    page.off('requestfailed', onRequestFailed);

    expect(cspCount).toBe(0);
    expect(failedAssets).toEqual([]);
    expect(overflow).toBe(false);
    expect(errors).toEqual([]);
}

test('Step 10.5 renders compact thread cards, --forum-nav-top sticky offset, and SVG icon action controls on thread.show', async ({ page, context, browserName }) => {
    await page.setViewportSize({ width: 1280, height: 800 });

    // 1. Discovery pages: compact thread cards with upvote chip, Solved/Open badges, inline icon counters, and --forum-nav-top support.
    await visitAndAssertClean(page, '/forum');

    expect(await page.locator('.sm\\:w-28.sm\\:shrink-0.sm\\:flex-col').count()).toBe(0);
    await expect(page.locator('[data-forum-thread-votes]').first()).toBeVisible();
    await expect(page.locator('[data-forum-thread-status="solved"]').first()).toBeVisible();
    await expect(page.locator('[data-forum-thread-status="open"]').first()).toBeVisible();
    await expect(page.locator('[data-forum-thread-answers]').first()).toBeVisible();
    await expect(page.locator('[data-forum-thread-views-count]').first()).toBeVisible();

    await page.addStyleTag({ content: ':root { --forum-nav-top: 64px; }' });
    const navTop = await page.locator('[data-forum-nav]').evaluate((el) => getComputedStyle(el).top);
    expect(navTop).toBe('64px');

    // 2. ThreadShow as authenticated actor (user-alan) -> interactive SVG icon actions + single thread share trigger + copy state swap.
    await page.goto('/_harness/login/user-alan');
    await visitAndAssertClean(page, '/forum/threads/how-to-configure-dual-db-testing');

    await expect(page.locator('[data-forum-question-actions]')).toBeVisible();
    await expect(page.locator('[data-forum-share-trigger="thread"]')).toHaveCount(1);

    const firstAnswerId = await page.locator('[data-forum-answer]').first().getAttribute('data-forum-answer');
    const firstCommentId = await page.locator('[data-forum-comment]').first().getAttribute('data-forum-comment');
    expect(firstAnswerId).toBeTruthy();
    expect(firstCommentId).toBeTruthy();

    for (const selector of [
        '[data-forum-vote-like="question"]',
        '[data-forum-vote-dislike="question"]',
        '[data-forum-bookmark-toggle="question"]',
        '[data-forum-question-actions] [data-forum-copy]',
        '[data-forum-share-trigger="thread"]',
        '[data-forum-flag-trigger="question"]',
        `[data-forum-vote-like="answer-${firstAnswerId}"]`,
        `[data-forum-vote-dislike="answer-${firstAnswerId}"]`,
        `[data-forum-bookmark-toggle="answer-${firstAnswerId}"]`,
        `[data-forum-answer-permalink="${firstAnswerId}"]`,
        `[data-forum-answer-actions="answer-${firstAnswerId}"] [data-forum-copy]`,
        `[data-forum-share-trigger="answer-${firstAnswerId}"]`,
        `[data-forum-flag-trigger="answer-${firstAnswerId}"]`,
        `[data-forum-comment-like="${firstCommentId}"]`,
        `[data-forum-comment-bookmark="${firstCommentId}"]`,
        `[data-forum-comment-permalink="${firstCommentId}"]`,
        `[data-forum-comment="${firstCommentId}"] [data-forum-copy]`,
        `[data-forum-share-trigger="comment-${firstCommentId}"]`,
        `[data-forum-flag-trigger="comment-${firstCommentId}"]`,
    ]) {
        const el = page.locator(selector);
        await expect(el).toBeVisible();
        await expect(el).toHaveAttribute('aria-label', /.+/);
        await expect(el).toHaveAttribute('data-forum-tooltip', /.+/);
        expect(await el.locator('svg').count()).toBeGreaterThanOrEqual(1);
    }

    if (browserName === 'chromium') {
        await context.grantPermissions(['clipboard-write', 'clipboard-read']);
    }

    const questionCopy = page.locator('[data-forum-question-actions] [data-forum-copy]');
    await questionCopy.click();

    if (browserName === 'chromium') {
        await expect(questionCopy).toHaveAttribute('data-forum-copied', 'true');
        await expect(questionCopy).toHaveAttribute('data-forum-copy-state', 'copied');
    } else {
        await expect(questionCopy).toHaveAttribute('data-forum-copy-state', /^(copied|selected)$/);
    }

    // 3. Mobile viewport responsive check (375px).
    await page.setViewportSize({ width: 375, height: 812 });
    await visitAndAssertClean(page, '/forum');
    await visitAndAssertClean(page, '/forum/threads/how-to-configure-dual-db-testing');
    await expect(page.locator('[data-forum-question-actions]')).toBeVisible();

    await page.goto('/_harness/logout');
});
