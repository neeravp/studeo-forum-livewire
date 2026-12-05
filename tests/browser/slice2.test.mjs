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

test('thread.show renders Q&A detail, prose, QAPage JSON-LD, session-deduped views, sorting, deep links, and share dialog', async ({ page, request, context, browser, browserName }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await assertZeroOverflowAndErrors(page, '/forum');

    await page.locator('[data-forum-thread-card][data-thread-slug="how-to-configure-dual-db-testing"] a', { hasText: 'How to configure dual DB testing' }).first().click();
    await expect(page).toHaveURL(/\/forum\/threads\/how-to-configure-dual-db-testing$/);

    await expect(page.locator('h1')).toContainText('How to configure dual DB testing');
    await expect(page.locator('[data-forum-question] .studeo-forum-prose u')).toContainText('isolated databases');
    await expect(page.locator('[data-forum-question] .studeo-forum-prose table tbody tr')).toHaveCount(2);
    expect(await page.evaluate(() => Boolean(window.__xss))).toBe(false);
    await expect(page.locator('body')).not.toContainText('@example.com');

    // View count incremented on initial GET for this session, then stays stable on reload.
    const viewsText = await page.locator('[data-forum-thread-views]').textContent();
    const viewsAfterInitialGet = Number.parseInt(viewsText ?? '0', 10);
    expect(viewsAfterInitialGet).toBeGreaterThanOrEqual(341);

    await page.reload();
    await expect(page.locator('[data-forum-thread-views]')).toContainText(`${viewsAfterInitialGet} views`);

    // QAPage + BreadcrumbList JSON-LD and clean canonical URL.
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'index, follow');
    await expect(page.locator('link[rel="canonical"]')).toHaveAttribute('href', /\/forum\/threads\/how-to-configure-dual-db-testing$/);

    const jsonLdRaw = await page.locator('script[type="application/ld+json"]').first().textContent();
    const jsonLd = JSON.parse(jsonLdRaw ?? '{}');
    const graph = Array.isArray(jsonLd['@graph']) ? jsonLd['@graph'] : [jsonLd];
    expect(graph.some((node) => node['@type'] === 'QAPage' && node.mainEntity?.acceptedAnswer)).toBe(true);
    expect(graph.some((node) => node['@type'] === 'BreadcrumbList')).toBe(true);

    // Accepted answer stays pinned first; default votes order puts 15-vote answer ahead of 2-vote answer.
    const answerIdsByVotes = await page.locator('[data-forum-answer]').evaluateAll((els) => els.map((el) => ({
        id: el.getAttribute('data-forum-answer'),
        best: el.getAttribute('data-best-answer') === 'true',
        text: el.textContent ?? '',
    })));
    expect(answerIdsByVotes).toHaveLength(3);
    expect(answerIdsByVotes[0].best).toBe(true);
    expect(answerIdsByVotes[1].text).toContain('Run both suites sequentially');
    expect(answerIdsByVotes[2].text).toContain('Ensure test database names');

    // Switch to oldest -> 2-vote older answer moves ahead of 15-vote newer answer while accepted remains first; views stay constant.
    await page.locator('[data-forum-answer-sort="oldest"]').click();
    await expect(page).toHaveURL(/answer_sort=oldest/);
    await expect(page.locator('[data-forum-answer]').nth(0)).toHaveAttribute('data-best-answer', 'true');
    await expect(page.locator('[data-forum-answer]').nth(1)).toContainText('Ensure test database names');
    await expect(page.locator('[data-forum-answer]').nth(2)).toContainText('Run both suites sequentially');
    await expect(page.locator('[data-forum-thread-views]')).toContainText(`${viewsAfterInitialGet} views`);
    await expect(page.locator('link[rel="canonical"]')).toHaveAttribute('href', /\/forum\/threads\/how-to-configure-dual-db-testing$/);

    // Distinct browser session increments the counter exactly once.
    const freshContext = await browser.newContext();
    const freshPage = await freshContext.newPage();
    await freshPage.goto('/forum/threads/how-to-configure-dual-db-testing');
    await expect(freshPage.locator('[data-forum-thread-views]')).toContainText(`${viewsAfterInitialGet + 1} views`);
    await freshContext.close();

    // Share dialog for Question, Answer deep link, and Comment deep link.
    const firstAnswerId = answerIdsByVotes[0].id;
    await page.locator(`[data-forum-share-trigger="answer-${firstAnswerId}"]`).click();
    await expect(page.locator('[data-forum-share-dialog]')).toBeVisible();
    await expect(page.locator('[data-forum-share-url-input]')).toHaveValue(new RegExp(`#answer-${firstAnswerId}$`));

    if (browserName === 'chromium') {
        await context.grantPermissions(['clipboard-write', 'clipboard-read']);
    }

    await page.locator('[data-forum-copy-share-url]').click();

    if (browserName === 'chromium') {
        await expect(page.locator('[data-forum-copy-share-url]')).toHaveAttribute('data-forum-copied', 'true');
        await expect(page.locator('[data-forum-copy-share-url]')).toHaveAttribute('data-forum-copy-state', 'copied');
    } else {
        await expect(page.locator('[data-forum-copy-share-url]')).toHaveAttribute('data-forum-copy-state', /^(copied|selected)$/);
    }
    await expect(page.locator('[data-forum-share-url-input]')).toHaveValue(new RegExp(`#answer-${firstAnswerId}$`));
    await page.locator('[data-forum-share-close]').click();
    await expect(page.locator('[data-forum-share-dialog]')).toHaveCount(0);

    const commentId = await page.locator('[data-forum-comment]').first().getAttribute('data-forum-comment');
    await page.locator(`[data-forum-share-trigger="comment-${commentId}"]`).click();
    await expect(page.locator('[data-forum-share-url-input]')).toHaveValue(new RegExp(`#comment-${commentId}$`));
    await page.locator('[data-forum-share-close]').click();

    // Authenticated viewer state in a fresh context highlights active reactions on deep-link load.
    const authContext = await browser.newContext();
    const authPage = await authContext.newPage();
    await authPage.goto('/_harness/login/user-ada');
    await assertZeroOverflowAndErrors(authPage, `/forum/threads/how-to-configure-dual-db-testing#answer-${firstAnswerId}`);
    await expect(authPage.locator('[data-forum-question]')).toHaveAttribute('data-viewer-vote', 'like');
    await expect(authPage.locator('[data-forum-question]')).toHaveAttribute('data-viewer-bookmarked', 'true');
    await expect(authPage.locator(`[data-forum-answer="${firstAnswerId}"]`)).toHaveAttribute('data-viewer-vote', 'like');

    // Related thread navigation works live.
    await authPage.locator('[data-forum-related-threads] a').first().click();
    await expect(authPage).toHaveURL(/\/forum\/threads\//);
    await authContext.close();

    // Retired thread redirect (301) and non-public/missing 404s.
    const redirectResponse = await request.get('/forum/threads/old-dual-db-testing', { maxRedirects: 0 });
    expect(redirectResponse.status()).toBe(301);
    expect(redirectResponse.headers().location).toContain('/forum/threads/how-to-configure-dual-db-testing');

    for (const missingPath of ['/forum/threads/old-disabled-thread', '/forum/threads/disabled-hidden-thread', '/forum/threads/pending-moderation-thread']) {
        const res = await request.get(missingPath, { maxRedirects: 0 });
        expect(res.status()).toBe(404);
    }

    // Mobile responsive check with zero horizontal overflow.
    await page.setViewportSize({ width: 375, height: 812 });
    await assertZeroOverflowAndErrors(page, '/forum/threads/how-to-configure-dual-db-testing');
});
