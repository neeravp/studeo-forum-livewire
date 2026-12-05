# Specification

Observable behaviour of `studeo/forum-livewire`.

## Screens

Screen routes are registered from `Studeo\ForumLivewire\ScreenComponents` via `Studeo\ForumLivewire\ScreenMap` and `Studeo\ForumLivewire\ScreenRoutes`, consuming `Studeo\Forum\Screens` for canonical names, paths, prefixes, and access requirements.

<!-- generated:screens -->
| Screen | Component | Status |
| --- | --- | --- |
| `index` | `IndexScreen` | provided |
| `channel` | `ChannelScreen` | provided |
| `tag` | `TagScreen` | provided |
| `search` | `SearchScreen` | provided |
| `thread.show` | `ThreadShowScreen` | provided |
| `thread.create` | `ThreadCreateScreen` | provided |
| `thread.edit` | `ThreadEditScreen` | provided |
| `bookmarks` | `BookmarksScreen` | provided |
| `leaderboard` | `LeaderboardScreen` | provided |
| `moderation` | `ModerationScreen` | provided |
| `channels.manage` | `ChannelsManageScreen` | provided |
| `tags.manage` | `TagsManageScreen` | provided |
<!-- /generated:screens -->

## Access control

`Studeo\ForumLivewire\Http\Middleware\EnsureForumScreenAccess` runs on every registered screen route together with configured `forum-livewire.middleware`:

- Authenticated actors (`ForumActorResolver::resolveActorId() !== null`) proceed to the screen (subject to action-level `ForumAuthorizer` rules).
- Guests proceed only when `Studeo\Forum\Screens::allowsGuest($key)` is `true` (which honors `forum.guest_access.allow_reading`).
- Denied guests redirect to `route(config('forum-livewire.login_route'))` when that route exists, or abort cleanly with HTTP `401`.

## Public discovery, thread detail, and leaderboard screens

- **`index`** (`GET /forum`): Displays publicly visible threads (`GetChannelThreadsQuery`) with sort (`latest`, `active`, `popular`, `unanswered`, `solved`), status filter (`unanswered`, `solved`), pagination, channel directory (`GetForumChannelsQuery`), popular tags (`GetForumTagsQuery`), and trending/popular sidebars (`GetTrendingThreadsQuery`, `GetPopularThreadsQuery`) with `ForumSeoService::forIndex()` metadata.
- **`channel`** (`GET /forum/channels/{channel}`): Resolves enabled channels or redirects retired public slugs (`301`) via `RedirectRetiredForumSlug`, returning `404` for disabled or missing targets and emitting `ForumSeoService::forChannel()` metadata (`BreadcrumbList` JSON-LD).
- **`tag`** (`GET /forum/tags/{tag}`): Resolves tags or redirects retired slugs (`301`), returning `404` when missing and emitting `ForumSeoService::forTag()` metadata.
- **`search`** (`GET /forum/search`): Handles blank and keyword searches cleanly via `SearchForumThreadsQuery`, preserves `q` across pagination, and emits `noindex, nofollow` with zero JSON-LD (`ForumSeoService::forSearch()`).
- **`thread.show`** (`GET /forum/threads/{thread}`): Resolves publicly visible Q&A threads via `GetThreadBySlugQuery` (or redirects retired public thread slugs via HTTP `301` after `EnsureForumScreenAccess`), records session-deduplicated views on initial non-Livewire `GET` requests (`ForumThreadViewRecorder`), sorts answers (`votes`, `newest`, `oldest`) while keeping `best_answer_id` pinned first, renders sanitized GFM prose (including `++underlined++` `<u>` tags and striped tables), exposes `#answer-{id}` and `#comment-{id}` deep-link anchors and share card dialogs (`ForumSharePresenter`), displays related threads (`GetRelatedThreadsQuery`), provides interactive voting, bookmarking, inline copy-link feedback, and MIT Heroicons SVG icon action buttons carrying accessible `aria-label` attributes and hover/focus tooltips across the question, answers, and comments while preserving all `data-forum-*` hooks (self-voting suppressed/rejected while self-bookmarking is permitted, guests strictly read-only), question-author Best Answer accept/unmark gated on `ForumAbility::ThreadUpdate`, inline Answer CRUD (`AnswerComposer`), flat Question/Answer Comment CRUD (`CommentSection`), content reporting (`FlagModal`), and emits fail-closed `ForumSeoService::forThread()` (`QAPage` + `BreadcrumbList` JSON-LD, OpenGraph, Twitter Card, and neutral `'Thread'` fallback title when guest reading is disabled).
- **`leaderboard`** (`GET /forum/leaderboard`): Switches between `all_time`, `month`, and `week` rankings (`GetForumLeaderboardQuery`) using non-PII `ForumAuthorData` metadata (`ForumSeoService::forLeaderboard()`), and renders an inline `"My Reputation"` tab (`GetUserReputationHistoryQuery`) strictly when authenticated (guests requesting `?tab=reputation` fail closed to `rankings`).

## Compact thread cards and host-embedded shell

- **Compact thread cards**: Discovery listings (`index`, `channel`, `tag`, `search`) render each thread card with a compact left upvote chip (`data-forum-thread-votes`), prominent `Solved`/`Open` status badge (`data-forum-thread-status`), and inline SVG icon counters for answers (`data-forum-thread-answers`) and views (`data-forum-thread-views-count`).
- **Host-embedded shell and view hooks**: `Studeo\ForumLivewire\Support\ForumShellOptions` resolves `sticky_nav`, `show_nav`, `show_brand`, `show_page_header`, `hero_view`, `discovery_sidebar_view`, and `thread_sidebar_view` into `ForumNavigation::build()['shell']`. CSS custom properties `--forum-nav-top` (sticky offset) and `--forum-shell-min-height` allow host applications with sticky site headers to embed Forum screens without colliding sticky navigation bars, alongside optional Blade slots (`hero`, `before`, `after`) and config-driven host Blade views (`view()->exists()` fail-safe).

## Interactive Q&A screens

- **`thread.create`** (`GET /forum/threads/create`): Authenticated screen listing enabled channels (`GetForumChannelsQuery`) and tag suggestions (`GetForumTagsQuery`), a Stack Overflow-style Markdown composer (`Write`/`Preview` via `ForumMarkdownRenderer`, `++underlined++` toolbar action, GFM tables with alternating row styling, and `studeo/images` uploads via `UploadForumImageAction`), validation via `Studeo\Forum\Rules\ThreadRules`, and redirects via `Studeo\Forum\Screens::then('thread.create', 'store')` (falling back cleanly to `index` if the created submission enters pending moderation). Emits `noindex, nofollow`.
- **`thread.edit`** (`GET /forum/threads/{thread}/edit`): Authenticated screen resolving public, pending-moderation, or disabled `ForumThread` records without `publiclyVisible()` filtering, enforcing `ForumAbility::ThreadUpdate` (`404` when missing, `403` when denied), supporting updates (`UpdateForumThreadAction`) and two-step deletion (`DeleteForumThreadAction`) with canonical `Screens::then` redirects, locked-thread notices, and `noindex, nofollow` metadata.
- **`bookmarks`** (`GET /forum/bookmarks`): Authenticated paginated bookmark list (`GetUserBookmarksQuery`) across question posts, answers, and comments with `#answer-{id}` and `#comment-{id}` deep links, unbookmark toggling (`ToggleForumReactionAction`), and `noindex, nofollow` metadata.

## Moderation and taxonomy management screens

- **`moderation`** (`GET /forum/moderation`): Authenticated screen requiring at least one of `PostModerate`, `AnswerModerate`, `CommentModerate`, or `UserSuspend` (`403` when none held), strictly scoping `GetPendingModerationQueueQuery` types to granted `*Moderate` abilities (passing `[]` when holding only `UserSuspend`), displaying non-PII author info, sanitized previews, flag counts/reasons/notes, striped table rows, per-type moderation actions (`ModerateForumContentAction`), and `UserSuspend`-gated active user suspensions (`GetActiveSuspensionsQuery`, `SuspendForumUserAction`, `UnsuspendForumUserAction`) validated against `SuspensionRules`. Emits `noindex, nofollow`.
- **`channels.manage`** (`GET /forum/manage/channels`): Authenticated screen requiring at least one of `ChannelCreate`, `ChannelUpdate`, `ChannelDelete`, `ChannelPin`, or `ChannelEnable` (`403` when none held), listing enabled and disabled channels (`GetForumChannelsQuery(includeDisabled: true)`) in a striped table with `ChannelRules` validation (`SaveForumChannelAction`), pinning (`PinForumChannelAction`), enable/disable toggling (`ToggleForumChannelEnabledAction`), and deletion (`DeleteForumChannelAction`). Emits `noindex, nofollow`.
- **`tags.manage`** (`GET /forum/manage/tags`): Authenticated screen requiring at least one of `TagCreate`, `TagUpdate`, or `TagDelete` (`403` when none held), listing paginated tags with visible thread counts (`GetForumTagsQuery`) in a striped table with `TagRules` validation (`SaveForumTagAction`) and deletion (`DeleteForumTagAction`). Emits `noindex, nofollow`.
- **Inline thread controls (`thread.show` and `thread.edit`)**: Independently gated Pin/Unpin (`PinForumThreadAction` / `ForumAbility::ThreadPin`), Lock/Unlock (`LockForumThreadAction` / `ForumAbility::ThreadLock`), and Enable/Disable (`ToggleForumThreadEnabledAction` / `ForumAbility::ThreadEnable`) controls, keeping unlock accessible while locked and redirecting away from `thread.show` cleanly when disabling a thread.

## SEO head and layout

`forum-livewire::layouts.app` delegates head rendering to `<x-forum-livewire::seo-head />` (`Studeo\ForumLivewire\Support\SeoHeadViewData`) and includes `@vite(['resources/css/app.css', 'resources/js/app.js'])`, `#nprogress` bar styling via `--forum-accent`, `@persist('toasts') <x-studeo::toast-region />`, `@livewireStyles`, and `@livewireScripts`.

- When `SeoMetaData::$isPublic` is `true`, `<x-forum-livewire::seo-head />` renders `<title>`, meta description, `<meta name="robots">`, `<link rel="canonical">`, Open Graph tags, Twitter Card tags, and `<script type="application/ld+json">` from `ForumSeoService::serializeJsonLd()` (attaching `Vite::cspNonce()` when present).
- When `SeoMetaData` is `null` or `$isPublic` is `false`, `<x-forum-livewire::seo-head />` emits `noindex, nofollow` and omits canonical links, social metadata, and JSON-LD.

## Installer and gallery

- `forum-livewire:install` refuses `production` with a failing exit code, never overwrites existing host files, optionally publishes `forum-livewire-config`, inspects host assets via `Studeo\ForumLivewire\Install\HostAssets`, and reports CSS, JS, Tailwind CSS 4, Alpine, CSP, and core binding guidance.
- `/forum-livewire-gallery` (`forum-livewire-gallery.index`) is registered strictly in `local` and `testing` environments (returning `404` in `production`), emits `noindex, nofollow`, and renders all canonical screens from `Studeo\Forum\Screens`.

## Configuration

`Studeo\ForumLivewire\ForumLivewireServiceProvider` merges `config/forum-livewire.php` and registers the `forum-livewire-config` publish tag.

<!-- generated:config-keys -->
| Config Key | Type | Default |
| --- | --- | --- |
| `layout` | `string` | `'forum-livewire::layouts.app'` |
| `middleware` | `array` | `['web']` |
| `login_route` | `string` | `'login'` |
| `sticky_nav` | `bool` | `true` |
| `show_nav` | `bool` | `true` |
| `show_brand` | `bool` | `true` |
| `show_page_header` | `bool` | `true` |
| `hero_view` | `null` | `null` |
| `discovery_sidebar_view` | `null` | `null` |
| `thread_sidebar_view` | `null` | `null` |
<!-- /generated:config-keys -->
