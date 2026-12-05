import { expect, test } from '@playwright/test';

function trackErrors(page) {
    const errors = [];
    page.on('console', (message) => {
        if (message.type() === 'error') {
            errors.push(`console.error: ${message.text()}`);
        }
    });
    page.on('pageerror', (error) => {
        errors.push(`pageerror: ${error.message}`);
    });
    return errors;
}

async function assertZeroOverflow(page) {
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
    expect(overflow).toBe(false);
}

test('Slice 4 moderation, suspensions, channels.manage, tags.manage, and inline thread controls', async ({ page, request, browser, browserName }) => {
    const errors = trackErrors(page);
    await page.setViewportSize({ width: 1280, height: 800 });

    // Guest guards on all three Slice 4 screens.
    for (const authPath of ['/forum/moderation', '/forum/manage/channels', '/forum/manage/tags']) {
        const res = await request.get(authPath, { maxRedirects: 0 });
        expect(res.status()).toBe(401);
    }

    // Authenticated member with zero mod/manage abilities gets 403 and hidden nav links.
    await page.goto('/_harness/login/user-katherine');
    await page.goto('/_harness/allow-only/none');
    for (const authPath of ['/forum/moderation', '/forum/manage/channels', '/forum/manage/tags']) {
        const res = await page.request.get(authPath, { maxRedirects: 0 });
        expect(res.status()).toBe(403);
    }
    await page.goto('/forum');
    await expect(page.locator('[data-forum-nav-link="moderation"]')).toHaveCount(0);
    await expect(page.locator('[data-forum-nav-link="channels.manage"]')).toHaveCount(0);
    await expect(page.locator('[data-forum-nav-link="tags.manage"]')).toHaveCount(0);

    // UserSuspend-only actor enters moderation with strict noindex, sees ZERO leaked queue items, and suspends/unsuspends user-donald.
    await page.goto('/_harness/allow-only/forum.user.suspend');
    await page.goto('/forum/moderation');
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'noindex, nofollow');
    await expect(page.locator('[data-forum-moderation-table]')).toHaveCount(0);
    await expect(page.locator('body')).not.toContainText('Pending Moderation Thread');

    const suspendReason = `[${browserName}] Slice4 temporary suspension`;
    await page.locator('input[name="suspendUserId"]').fill('user-donald');
    await page.locator('input[name="suspendReason"]').fill(suspendReason);
    await page.locator('input[name="suspendedUntil"]').fill('2030-01-15');
    await page.locator('[data-forum-suspend-submit]').click();
    await expect(page.locator('[data-forum-suspensions-table]')).toContainText(suspendReason);
    await expect(page.locator('[data-forum-suspension-row="user-donald"]')).toHaveClass(/odd:bg-\(--forum-surface\)/);
    await expect(page.locator('[data-forum-suspension-row="user-donald"]')).toHaveClass(/even:bg-\(--forum-surface-subtle\)\/60/);

    await page.locator('[data-forum-unsuspend-user="user-donald"]').click();
    await expect(page.locator('[data-forum-suspension-row="user-donald"]')).toHaveCount(0);

    // Restore full moderator/admin abilities -> nav links become visible.
    await page.goto('/_harness/allow-all');
    await page.goto('/forum');
    await expect(page.locator('[data-forum-nav-link="moderation"]')).toBeVisible();
    await expect(page.locator('[data-forum-nav-link="channels.manage"]')).toBeVisible();
    await expect(page.locator('[data-forum-nav-link="tags.manage"]')).toBeVisible();

    // Manage channels: verify disabled seeded channel is visible, striped table rows, CRUD + pin + enable, then cleanup.
    await page.locator('[data-forum-nav-link="channels.manage"]').click();
    await expect(page).toHaveURL(/\/forum\/manage\/channels$/);
    await assertZeroOverflow(page);
    await expect(page.locator('[data-forum-channels-table]')).toContainText('Hidden Channel');

    const channelName = `[${browserName}] Slice4 Channel`;
    const channelSlug = `${browserName}-slice4-channel`;
    await page.locator('input[name="name"]').fill(channelName);
    await page.locator('input[name="slug"]').fill(channelSlug);
    await page.locator('input[name="description"]').fill('Temporary browser-scoped channel');
    await page.locator('input[name="order"]').fill('9');
    await page.locator('[data-forum-channel-submit]').click();

    const channelRow = page.locator('[data-forum-channel-row]', { hasText: channelName });
    await expect(channelRow).toBeVisible();
    await expect(channelRow).toHaveClass(/odd:bg-\(--forum-surface\)/);
    await expect(channelRow).toHaveClass(/even:bg-\(--forum-surface-subtle\)\/60/);
    const channelId = await channelRow.getAttribute('data-forum-channel-row');

    await page.locator(`[data-forum-channel-edit="${channelId}"]`).click();
    await expect(page.locator('[data-forum-channel-cancel]')).toBeVisible();
    const updatedChannelName = `${channelName} Updated`;
    await page.locator('input[name="name"]').fill(updatedChannelName);
    await page.locator('[data-forum-channel-submit]').click();
    await expect(page.locator(`[data-forum-channel-row="${channelId}"]`)).toContainText(updatedChannelName);

    await page.locator(`[data-forum-channel-pin="${channelId}"]`).click();
    await expect(page.locator(`[data-forum-channel-row="${channelId}"]`)).toContainText('Pinned');

    await page.locator(`[data-forum-channel-enable="${channelId}"]`).click();
    await expect(page.locator(`[data-forum-channel-row="${channelId}"]`)).toContainText('Disabled');

    await page.locator(`[data-forum-channel-delete="${channelId}"]`).click();
    await page.locator(`[data-forum-confirm-channel-delete="${channelId}"]`).click();
    await expect(page.locator(`[data-forum-channel-row="${channelId}"]`)).toHaveCount(0);

    // Manage tags: striped table, create/edit/delete cleanup.
    await page.locator('[data-forum-nav-link="tags.manage"]').click();
    await expect(page).toHaveURL(/\/forum\/manage\/tags$/);
    await assertZeroOverflow(page);

    const tagName = `[${browserName}] Slice4Tag`;
    const tagSlug = `${browserName}-slice4-tag`;
    await page.locator('input[name="name"]').fill(tagName);
    await page.locator('input[name="slug"]').fill(tagSlug);
    await page.locator('[data-forum-tag-submit]').click();

    const tagRow = page.locator('[data-forum-tag-row]', { hasText: tagName });
    await expect(tagRow).toBeVisible();
    await expect(tagRow).toHaveClass(/odd:bg-\(--forum-surface\)/);
    await expect(tagRow).toHaveClass(/even:bg-\(--forum-surface-subtle\)\/60/);
    const tagId = await tagRow.getAttribute('data-forum-tag-row');

    await page.locator(`[data-forum-tag-edit="${tagId}"]`).click();
    await expect(page.locator('[data-forum-tag-cancel]')).toBeVisible();
    const updatedTagName = `${tagName}2`;
    await page.locator('input[name="name"]').fill(updatedTagName);
    await page.locator('[data-forum-tag-submit]').click();
    await expect(page.locator(`[data-forum-tag-row="${tagId}"]`)).toContainText(updatedTagName);

    await page.locator(`[data-forum-tag-delete="${tagId}"]`).click();
    await page.locator(`[data-forum-confirm-tag-delete="${tagId}"]`).click();
    await expect(page.locator(`[data-forum-tag-row="${tagId}"]`)).toHaveCount(0);

    // Create isolated browser-scoped thread to exercise inline Pin/Lock/Enable and Moderation queue approval.
    await page.goto('/forum/threads/create');
    const modThreadTitle = `[${browserName}] Slice4 Mod Thread`;
    await page.locator('select[name="channelId"]').selectOption({ label: 'Laravel' });
    await page.locator('input[name="title"]').fill(modThreadTitle);
    await page.locator('[data-forum-composer="thread-create-composer"] [data-composer-textarea]').fill('Moderation verification thread body.');
    await page.locator('[data-forum-submit-thread]').click();
    await expect(page).toHaveURL(/\/forum\/threads\/(?!create$)[^/]+$/);
    const modThreadUrl = page.url();

    // Pin -> Lock (keeps Unlock visible while locking replies) -> Unlock -> Disable (redirects to /edit) -> Re-enable.
    await page.locator('[data-forum-toggle-pin]').click();
    await expect(page.locator('[data-forum-toggle-pin]')).toContainText('Unpin');

    await page.locator('[data-forum-toggle-lock]').click();
    await expect(page.locator('[data-forum-toggle-lock]')).toContainText('Unlock');
    await expect(page.locator('[data-forum-answer-composer]')).toHaveCount(0);

    await page.locator('[data-forum-toggle-lock]').click();
    await expect(page.locator('[data-forum-toggle-lock]')).toContainText('Lock');
    await expect(page.locator('[data-forum-answer-composer="create"]')).toBeVisible();

    await page.locator('[data-forum-toggle-enable]').click();
    await expect(page).toHaveURL(/\/edit$/);
    await page.locator('[data-forum-toggle-enable]').click();
    await expect(page.locator('[data-forum-toggle-enable]')).toContainText('Disable');

    // Second user flags the dedicated thread so it enters the moderation queue with flag reason breakdown.
    const donaldContext = await browser.newContext();
    const donaldPage = await donaldContext.newPage();
    const donaldErrors = trackErrors(donaldPage);
    await donaldPage.goto('/_harness/login/user-donald');
    await donaldPage.goto(modThreadUrl);
    await donaldPage.locator('[data-forum-flag-trigger="question"]').click();
    await donaldPage.locator('textarea[name="notes"]').fill(`[${browserName}] Slice4 flag check`);
    await donaldPage.locator('[data-forum-submit-flag]').click();
    await expect(donaldPage.locator('[data-forum-flag-dialog]')).toHaveCount(0);
    await donaldContext.close();
    expect(donaldErrors).toEqual([]);

    // Katherine visits Moderation, sees striped table row & flag notes, approves it, checks mobile responsive layout, and deletes thread.
    await page.goto('/forum/moderation');
    const modRow = page.locator('[data-forum-moderation-row]', { hasText: modThreadTitle });
    await expect(modRow).toBeVisible();
    await expect(modRow).toContainText(`[${browserName}] Slice4 flag check`);
    await expect(modRow).toHaveClass(/odd:bg-\(--forum-surface\)/);
    await expect(modRow).toHaveClass(/even:bg-\(--forum-surface-subtle\)\/60/);
    await modRow.locator('[data-forum-moderate-action="active"]').click();
    await expect(modRow).toHaveCount(0);

    await page.setViewportSize({ width: 375, height: 812 });
    for (const mobilePath of ['/forum/moderation', '/forum/manage/channels', '/forum/manage/tags']) {
        await page.goto(mobilePath);
        await assertZeroOverflow(page);
    }

    await page.goto(modThreadUrl);
    await page.locator('[data-forum-delete-thread-trigger]').click();
    await page.locator('[data-forum-confirm-delete-thread]').click();
    await expect(page).toHaveURL(/\/forum$/);
    await page.goto('/_harness/logout');

    expect(errors).toEqual([]);
});
