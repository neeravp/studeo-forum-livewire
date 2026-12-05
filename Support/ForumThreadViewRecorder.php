<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Illuminate\Http\Request;
use Studeo\Forum\Actions\RecordForumThreadViewAction;
use Studeo\Forum\Models\ForumThread;

/**
 * Records thread views at most once per session on initial non-Livewire GET requests.
 */
final class ForumThreadViewRecorder
{
    public const string SESSION_KEY = 'forum.viewed_threads';

    public function __construct(
        private readonly RecordForumThreadViewAction $recordView,
    ) {}

    public function recordOnce(Request $request, ForumThread $thread): bool
    {
        if ($this->shouldSkip($request)) {
            return false;
        }

        $viewed = $this->viewedThreadIds($request);

        if (in_array($thread->id, $viewed, true)) {
            return false;
        }

        ($this->recordView)($thread);
        $viewed[] = $thread->id;
        $request->session()->put(self::SESSION_KEY, $viewed);

        return true;
    }

    private function shouldSkip(Request $request): bool
    {
        return ! $request->isMethod('GET') || $request->hasHeader('X-Livewire') || ! $request->hasSession();
    }

    /**
     * @return list<int>
     */
    private function viewedThreadIds(Request $request): array
    {
        $raw = $request->session()->get(self::SESSION_KEY, []);

        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_map('intval', array_filter($raw, is_numeric(...))));
    }
}
