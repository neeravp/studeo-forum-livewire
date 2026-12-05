import zlib from 'node:zlib';

import { expect, test } from '@playwright/test';

function createPngBuffer(width = 24, height = 24) {
    const signature = Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]);

    function crc32(buf) {
        let crc = 0xffffffff;
        for (const byte of buf) {
            crc ^= byte;
            for (let i = 0; i < 8; i++) {
                crc = (crc & 1) !== 0 ? (crc >>> 1) ^ 0xedb88320 : crc >>> 1;
            }
        }
        return (crc ^ 0xffffffff) >>> 0;
    }

    function chunk(type, data) {
        const len = Buffer.alloc(4);
        len.writeUInt32BE(data.length, 0);
        const typeBuf = Buffer.from(type, 'ascii');
        const crcBuf = Buffer.alloc(4);
        crcBuf.writeUInt32BE(crc32(Buffer.concat([typeBuf, data])), 0);
        return Buffer.concat([len, typeBuf, data, crcBuf]);
    }

    const ihdr = Buffer.alloc(13);
    ihdr.writeUInt32BE(width, 0);
    ihdr.writeUInt32BE(height, 4);
    ihdr[8] = 8;
    ihdr[9] = 2;

    const row = Buffer.alloc(1 + width * 3);
    for (let x = 0; x < width; x++) {
        row[1 + x * 3] = 124;
        row[1 + x * 3 + 1] = 58;
        row[1 + x * 3 + 2] = 237;
    }
    const raw = Buffer.concat(Array.from({ length: height }, () => row));
    const idat = zlib.deflateSync(raw);

    return Buffer.concat([signature, chunk('IHDR', ihdr), chunk('IDAT', idat), chunk('IEND', Buffer.alloc(0))]);
}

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

test('Slice 3 Q&A workflows: thread create/edit/delete, Markdown composer + image upload, votes/bookmarks, best answer, answer/comment CRUD, flagging, bookmarks', async ({ page, request, browser, browserName }) => {
    const errors = trackErrors(page);
    await page.setViewportSize({ width: 1280, height: 800 });

    // Guest guards on auth-only screens and read-only thread.show.
    for (const authPath of ['/forum/threads/create', '/forum/threads/how-to-configure-dual-db-testing/edit', '/forum/bookmarks']) {
        const res = await request.get(authPath, { maxRedirects: 0 });
        expect(res.status()).toBe(401);
    }

    await page.goto('/forum');
    await expect(page.locator('[data-forum-nav]')).not.toContainText('Ask Question');
    await expect(page.locator('[data-forum-nav]')).not.toContainText('Bookmarks');

    // Login as Margaret.
    await page.goto('/_harness/login/user-margaret');
    await page.goto('/forum');
    await expect(page.locator('[data-forum-nav]')).toContainText('Ask Question');
    await expect(page.locator('[data-forum-nav]')).toContainText('Bookmarks');

    // Navigate to thread.create.
    await page.locator('[data-forum-nav] a', { hasText: 'Ask Question' }).click();
    await expect(page).toHaveURL(/\/forum\/threads\/create$/);
    await assertZeroOverflow(page);

    const threadTitle = `[${browserName}] Diagram and Q&A validation workflow`;
    await page.locator('select[name="channelId"]').selectOption({ label: 'Laravel' });
    await page.locator('input[name="title"]').fill(threadTitle);
    await page.locator('[data-forum-tag-toggle="Eloquent"]').click();

    // Composer toolbar underline (++text++) + table + real PNG upload + preview with striped table.
    const textarea = page.locator('[data-forum-composer="thread-create-composer"] [data-composer-textarea]');
    await textarea.fill('Verify ');
    await page.locator('[data-forum-composer="thread-create-composer"] [data-composer-action="underline"]').click();
    await page.locator('[data-forum-composer="thread-create-composer"] [data-composer-action="table"]').click();

    const fileInput = page.locator('[data-forum-composer="thread-create-composer"] [data-composer-file-input]');
    await fileInput.setInputFiles({
        name: 'diagram.png',
        mimeType: 'image/png',
        buffer: createPngBuffer(24, 24),
    });
    await expect(textarea).toHaveValue(/\/storage\/images\//, { timeout: 15000 });

    await page.locator('[data-forum-composer="thread-create-composer"] [data-composer-tab="preview"]').click();
    await expect(page.locator('[data-forum-composer="thread-create-composer"] [data-composer-preview] u')).toContainText('underlined text');
    await expect(page.locator('[data-forum-composer="thread-create-composer"] [data-composer-preview] table tbody tr')).toHaveCount(1);

    const previewImg = page.locator('[data-forum-composer="thread-create-composer"] [data-composer-preview] img');
    await expect(previewImg).toBeVisible();
    expect(await previewImg.evaluate((el) => el.complete && el.naturalWidth > 0)).toBe(true);

    // Publish question -> redirects to thread.show.
    await page.locator('[data-forum-submit-thread]').click();
    await expect(page).toHaveURL(/\/forum\/threads\/(?!create$)[^/]+$/);
    const createdUrl = page.url();
    await expect(page.locator('h1')).toContainText(threadTitle);
    await expect(page.locator('[data-forum-question] .studeo-forum-prose img')).toBeVisible();

    // Ada cannot vote on her own question, CAN self-bookmark.
    await expect(page.locator('[data-forum-vote-like="question"]')).toHaveCount(0);
    await page.locator('[data-forum-bookmark-toggle="question"]').click();
    await expect(page.locator('[data-forum-question]')).toHaveAttribute('data-viewer-bookmarked', 'true');

    // Ada edits her question via thread.edit.
    await page.locator('[data-forum-edit-thread]').click();
    await expect(page).toHaveURL(/\/edit$/);
    await assertZeroOverflow(page);
    const updatedTitle = `[${browserName}] Diagram and Q&A validation workflow (edited)`;
    await page.locator('input[name="title"]').fill(updatedTitle);
    await page.locator('[data-forum-submit-edit]').click();
    await expect(page).toHaveURL(createdUrl);
    await expect(page.locator('h1')).toContainText(updatedTitle);

    // Alan logs in on a second context to answer, vote, comment, and flag.
    const alanContext = await browser.newContext();
    const alanPage = await alanContext.newPage();
    const alanErrors = trackErrors(alanPage);
    await alanPage.goto('/_harness/login/user-alan');
    await alanPage.goto(createdUrl);

    await alanPage.locator('[data-forum-vote-like="question"]').click();
    await expect(alanPage.locator('[data-forum-question] [data-forum-score]')).toHaveAttribute('data-forum-score', '1');

    // Alan posts an answer.
    const answerTextarea = alanPage.locator('[data-forum-answer-composer="create"] [data-composer-textarea]');
    await answerTextarea.fill('Alan ++step-by-step++ answer.');
    await alanPage.locator('[data-forum-answer-composer="create"] [data-forum-submit-answer]').click();
    await expect(alanPage.locator('[data-forum-answer]')).toHaveCount(1);
    const answerId = await alanPage.locator('[data-forum-answer]').first().getAttribute('data-forum-answer');

    // Alan edits his answer inline.
    await alanPage.locator(`[data-forum-edit-answer="${answerId}"]`).click();
    const editAnswerTextarea = alanPage.locator('[data-forum-answer-composer="edit"] [data-composer-textarea]');
    await editAnswerTextarea.fill('Alan updated ++verified++ answer.');
    await alanPage.locator('[data-forum-answer-composer="edit"] [data-forum-submit-answer]').click();
    await expect(alanPage.locator(`[data-forum-answer="${answerId}"]`)).toContainText('Alan updated verified answer.');

    // Alan adds, edits, and flags a comment on the question.
    await alanPage.locator('[data-forum-add-comment^="post-"]').click();
    await alanPage.locator('[data-forum-comment-create-form] textarea').fill('Initial comment note');
    await alanPage.locator('[data-forum-submit-comment]').click();
    await expect(alanPage.locator('[data-forum-comment]')).toHaveCount(1);
    const commentId = await alanPage.locator('[data-forum-comment]').first().getAttribute('data-forum-comment');

    await alanPage.locator(`[data-forum-edit-comment="${commentId}"]`).click();
    await alanPage.locator(`[data-forum-comment-edit-form="${commentId}"] textarea`).fill('Edited comment note');
    await alanPage.locator('[data-forum-save-comment-edit]').click();
    await expect(alanPage.locator(`#comment-${commentId}`)).toContainText('Edited comment note');

    // Alan flags the question and sees duplicate-flag validation on second attempt.
    await alanPage.locator('[data-forum-flag-trigger="question"]').click();
    await expect(alanPage.locator('[data-forum-flag-dialog]')).toBeVisible();
    await alanPage.locator('[data-forum-submit-flag]').click();
    await expect(alanPage.locator('[data-forum-flag-dialog]')).toHaveCount(0);

    await alanPage.locator('[data-forum-flag-trigger="question"]').click();
    await alanPage.locator('[data-forum-submit-flag]').click();
    await expect(alanPage.locator('[data-forum-flag-error]')).toBeVisible();
    await alanPage.locator('[data-forum-flag-close]').click();

    await alanContext.close();
    expect(alanErrors).toEqual([]);

    // Ada reloads, accepts Grace's answer as Best Answer, bookmarks Grace's answer, and unmarks/re-accepts.
    await page.reload();
    await page.locator(`[data-forum-best-answer-accept="${answerId}"]`).click();
    await expect(page.locator(`[data-forum-answer="${answerId}"]`)).toHaveAttribute('data-best-answer', 'true');
    await expect(page.locator('[data-forum-accepted-badge]')).toBeVisible();

    await page.locator(`[data-forum-bookmark-toggle="answer-${answerId}"]`).click();
    await expect(page.locator(`[data-forum-answer="${answerId}"]`)).toHaveAttribute('data-viewer-bookmarked', 'true');

    await page.locator(`[data-forum-best-answer-unmark="${answerId}"]`).click();
    await expect(page.locator(`[data-forum-answer="${answerId}"]`)).toHaveAttribute('data-best-answer', 'false');

    // Ada checks Bookmarks screen, sees deep link to the bookmarked answer, and removes that bookmark.
    await page.goto('/forum/bookmarks');
    await assertZeroOverflow(page);
    await expect(page.locator(`[data-forum-bookmark="answer-${answerId}"]`)).toBeVisible();
    await page.locator(`[data-forum-unbookmark="answer-${answerId}"]`).click();
    await expect(page.locator(`[data-forum-bookmark="answer-${answerId}"]`)).toHaveCount(0);

    // Mobile responsive check on create + thread.show before deleting the test thread.
    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto('/forum/threads/create');
    await assertZeroOverflow(page);

    await page.goto(createdUrl);
    await assertZeroOverflow(page);
    await page.locator('[data-forum-delete-thread-trigger]').click();
    await page.locator('[data-forum-confirm-delete-thread]').click();
    await expect(page).toHaveURL(/\/forum$/);

    expect(errors).toEqual([]);
});
