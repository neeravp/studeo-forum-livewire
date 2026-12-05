<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Studeo\Forum\Data\ForumAnswerData;
use Studeo\Forum\Data\ForumCommentData;
use Studeo\Forum\Data\ForumPostData;
use Studeo\Forum\Data\ForumThreadDetailData;
use Studeo\Forum\Models\ForumTag;
use Studeo\Forum\Models\ForumThread;
use Studeo\Forum\Screens;
use Studeo\Forum\Services\ForumSeoService;
use Studeo\ForumLivewire\ScreenMap;

/**
 * Projects Q&A thread detail DTOs into plain scalar arrays safe for Livewire and Blade templates.
 */
final class ForumThreadPresenter
{
    public const array ANSWER_SORTS = ['votes', 'newest', 'oldest'];

    public function __construct(
        private readonly ForumDiscoveryPresenter $discovery,
        private readonly ForumSeoService $seo,
        private readonly ScreenMap $screens,
        private readonly ForumThreadAbilities $abilities,
    ) {}

    public static function normalizeAnswerSort(?string $sort): string
    {
        $candidate = is_string($sort) ? strtolower(trim($sort)) : 'votes';

        return in_array($candidate, self::ANSWER_SORTS, true) ? $candidate : 'votes';
    }

    /**
     * @return array<string, mixed>
     */
    public function presentThread(ForumThreadDetailData $detail, ForumThread $thread, string $answerSort, ?string $viewerId = null): array
    {
        $thread->loadMissing('tags');
        $questionAuthorId = $detail->question->author_id;

        return [
            'thread' => $this->presentThreadHeader($detail, $thread, $questionAuthorId, $viewerId),
            'question' => $this->presentQuestion($detail->question, $thread, $viewerId),
            'answers' => $this->presentAnswers($detail->answers, $thread, $questionAuthorId, $viewerId),
            'answerSort' => self::normalizeAnswerSort($answerSort),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentThreadHeader(ForumThreadDetailData $detail, ForumThread $thread, string $questionAuthorId, ?string $viewerId): array
    {
        $perms = $this->abilities->forThread($detail->id, $questionAuthorId, $detail->is_locked, $viewerId);

        return [
            'id' => $detail->id,
            'channelId' => $detail->channel_id,
            'channelName' => $detail->channel_name,
            'channelUrl' => Screens::pathFor('channel', ['channel' => $detail->channel_slug]),
            'title' => $detail->title,
            'slug' => $detail->slug,
            'url' => Screens::pathFor('thread.show', ['thread' => $detail->slug]),
            'tags' => $this->presentTags($thread),
            'isPinned' => $detail->is_pinned,
            'isLocked' => $detail->is_locked,
            'isEnabled' => $thread->is_enabled,
            'isSolved' => $detail->best_answer_id !== null,
            'bestAnswerId' => $detail->best_answer_id,
            'answersCount' => $detail->answers_count,
            'viewsCount' => $detail->views_count,
            'createdAtHuman' => $this->discovery->formatHumanDate($detail->created_at),
            'createdAtIso' => $this->discovery->formatIsoDate($detail->created_at),
            'editUrl' => $perms['canEdit'] ? $this->editUrl($detail->slug) : null,
            'shareUrl' => $this->seo->threadShareUrl($thread),
            ...$perms,
        ];
    }

    /**
     * @return list<array{id: int, name: string, slug: string, url: string}>
     */
    private function presentTags(ForumThread $thread): array
    {
        return array_values($thread->tags->map(static fn (ForumTag $tag): array => [
            'id' => $tag->id,
            'name' => $tag->name,
            'slug' => $tag->slug,
            'url' => Screens::pathFor('tag', ['tag' => $tag->slug]),
        ])->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function presentQuestion(ForumPostData $post, ForumThread $thread, ?string $viewerId): array
    {
        $postId = (int) ($post->id ?? 0);

        return [
            'id' => $post->id,
            'domId' => 'question',
            'bodyHtml' => $post->body_html,
            'score' => $post->likes_count - $post->dislikes_count,
            'likesCount' => $post->likes_count,
            'dislikesCount' => $post->dislikes_count,
            'bookmarksCount' => $post->bookmarks_count,
            'commentsCount' => $post->comments_count,
            'viewerVote' => $post->viewer_vote?->value,
            'viewerBookmarked' => $post->viewer_bookmarked,
            'createdAtHuman' => $this->discovery->formatHumanDate($post->created_at),
            'createdAtIso' => $this->discovery->formatIsoDate($post->created_at),
            'author' => $this->discovery->presentAuthor($post->author),
            'shareUrl' => $this->seo->threadShareUrl($thread),
            'comments' => $this->presentComments($post->comments, $thread, $viewerId),
            ...$this->abilities->forQuestion($postId, $post->author_id, $thread->is_locked, $viewerId),
        ];
    }

    /**
     * @param  array<int, ForumAnswerData>  $answers
     * @return list<array<string, mixed>>
     */
    private function presentAnswers(array $answers, ForumThread $thread, string $questionAuthorId, ?string $viewerId): array
    {
        return array_values(array_map(
            fn (ForumAnswerData $answer): array => $this->presentAnswer($answer, $thread, $questionAuthorId, $viewerId),
            $answers,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function presentAnswer(ForumAnswerData $answer, ForumThread $thread, string $questionAuthorId, ?string $viewerId): array
    {
        $answerId = (int) ($answer->id ?? 0);

        return [
            'id' => $answer->id,
            'domId' => "answer-{$answer->id}",
            'isBestAnswer' => $answer->is_best_answer,
            'body' => $answer->body,
            'bodyHtml' => $answer->body_html,
            'score' => $answer->likes_count - $answer->dislikes_count,
            'likesCount' => $answer->likes_count,
            'dislikesCount' => $answer->dislikes_count,
            'bookmarksCount' => $answer->bookmarks_count,
            'commentsCount' => $answer->comments_count,
            'viewerVote' => $answer->viewer_vote?->value,
            'viewerBookmarked' => $answer->viewer_bookmarked,
            'createdAtHuman' => $this->discovery->formatHumanDate($answer->created_at),
            'createdAtIso' => $this->discovery->formatIsoDate($answer->created_at),
            'author' => $this->discovery->presentAuthor($answer->author),
            'shareUrl' => $this->seo->threadShareUrl($thread, answerId: $answer->id),
            'comments' => $this->presentComments($answer->comments, $thread, $viewerId),
            ...$this->abilities->forAnswer($answerId, $answer->author_id, $thread->id, $questionAuthorId, $thread->is_locked, $viewerId),
        ];
    }

    /**
     * @param  array<int, ForumCommentData>  $comments
     * @return list<array<string, mixed>>
     */
    private function presentComments(array $comments, ForumThread $thread, ?string $viewerId): array
    {
        return array_values(array_map(
            fn (ForumCommentData $comment): array => $this->presentComment($comment, $thread, $viewerId),
            $comments,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function presentComment(ForumCommentData $comment, ForumThread $thread, ?string $viewerId): array
    {
        $commentId = (int) ($comment->id ?? 0);

        return [
            'id' => $comment->id,
            'domId' => "comment-{$comment->id}",
            'body' => $comment->body,
            'bodyHtml' => $comment->body_html,
            'score' => $comment->likes_count - $comment->dislikes_count,
            'likesCount' => $comment->likes_count,
            'dislikesCount' => $comment->dislikes_count,
            'bookmarksCount' => $comment->bookmarks_count,
            'viewerVote' => $comment->viewer_vote?->value,
            'viewerBookmarked' => $comment->viewer_bookmarked,
            'createdAtHuman' => $this->discovery->formatHumanDate($comment->created_at),
            'createdAtIso' => $this->discovery->formatIsoDate($comment->created_at),
            'author' => $this->discovery->presentAuthor($comment->author),
            'shareUrl' => $this->seo->threadShareUrl($thread, commentId: $comment->id),
            ...$this->abilities->forComment($commentId, $comment->author_id, $thread->is_locked, $viewerId),
        ];
    }

    private function editUrl(string $slug): ?string
    {
        return $this->screens->provides('thread.edit') ? Screens::pathFor('thread.edit', ['thread' => $slug]) : null;
    }
}
