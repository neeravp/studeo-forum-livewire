# API

Public surface of `studeo/forum-livewire` under namespace `Studeo\ForumLivewire\`.

<!-- generated:contents -->
- [Public classes](#public-classes)
- [Commands](#commands)
- [Views and styling extension points](#views-and-styling-extension-points)
<!-- /generated:contents -->

## Public classes

| Class | Purpose |
| --- | --- |
| `Studeo\ForumLivewire\ForumLivewireServiceProvider` | Merges config, binds `ScreenMap`, loads views/translations, registers screen routes, commands, `forum-livewire-config` publish tag, and `local`/`testing` gallery route. |
| `Studeo\ForumLivewire\ScreenComponents` | Canonical map of implemented `Studeo\Forum\Screens` keys to Livewire screen classes. |
| `Studeo\ForumLivewire\ScreenMap` | Validates provided screen keys against `Studeo\Forum\Screens::all()`. |
| `Studeo\ForumLivewire\ScreenRoutes` | Registers web routes for mapped screens with configured middleware and `EnsureForumScreenAccess`. |
| `Studeo\ForumLivewire\Livewire\Screen` | Abstract base class for Forum Livewire screens carrying `ConfiguredLayout` and `screenSeo()` layout data forwarding. |
| `Studeo\ForumLivewire\Livewire\ConfiguredLayout` | Attribute resolving `forum-livewire.layout` at render time. |
| `Studeo\ForumLivewire\Livewire\IndexScreen` | Public Forum discovery index screen with filtering, sorting, pagination, channels, tags, trending, and popular sidebars. |
| `Studeo\ForumLivewire\Livewire\ChannelScreen` | Enabled channel listing screen with filtering, sorting, pagination, and breadcrumb SEO metadata. |
| `Studeo\ForumLivewire\Livewire\TagScreen` | Tag listing screen with filtering, sorting, pagination, and breadcrumb SEO metadata. |
| `Studeo\ForumLivewire\Livewire\SearchScreen` | Public keyword search screen emitting `noindex, nofollow` with zero JSON-LD. |
| `Studeo\ForumLivewire\Livewire\ThreadShowScreen` | Interactive Q&A thread detail screen with votes/bookmarks, best answer accept/unmark, answer/comment CRUD, flagging, deep links, `QAPage` JSON-LD, and share card dialog. |
| `Studeo\ForumLivewire\Livewire\ThreadCreateScreen` | Authenticated question composer screen with channel/tag selection, Markdown preview, and `studeo/images` uploads. |
| `Studeo\ForumLivewire\Livewire\ThreadEditScreen` | Authenticated thread edit and deletion screen resolving public, pending, and disabled threads via `ForumAbility::ThreadUpdate`. |
| `Studeo\ForumLivewire\Livewire\BookmarksScreen` | Authenticated paginated user bookmarks screen with deep links and unbookmark toggles. |
| `Studeo\ForumLivewire\Livewire\LeaderboardScreen` | Period-filtered community leaderboard with authenticated inline My Reputation ledger tab. |
| `Studeo\ForumLivewire\Livewire\ModerationScreen` | Ability-scoped moderation queue and active user suspension management screen. |
| `Studeo\ForumLivewire\Livewire\ChannelsManageScreen` | Authenticated channel CRUD, pinning, enable/disable, and deletion screen including disabled channels. |
| `Studeo\ForumLivewire\Livewire\TagsManageScreen` | Authenticated paginated tag CRUD and deletion screen with thread counts. |
| `Studeo\ForumLivewire\Livewire\AnswerComposer` | Livewire Markdown composer widget for creating and inline-editing thread answers with preview and image uploads. |
| `Studeo\ForumLivewire\Livewire\CommentSection` | Flat comment list and inline CRUD/reaction controls for a root question or answer. |
| `Studeo\ForumLivewire\Livewire\FlagModal` | Accessible modal dialog for flagging posts, answers, and comments with structured reason selection. |
| `Studeo\ForumLivewire\Http\Middleware\EnsureForumScreenAccess` | Enforces guest-read and authenticated screen gates with `login_route` redirect or HTTP `401` fallback. |
| `Studeo\ForumLivewire\Http\Middleware\RedirectRetiredForumSlug` | Resolves retired public channel, tag, and thread slugs to permanent HTTP `301` canonical redirects. |
| `Studeo\ForumLivewire\Support\ForumListingQuery` | Normalizes discovery sort/status/period/tab parameters, pagination URLs, and SEO query sets. |
| `Studeo\ForumLivewire\Support\ForumNavigation` | Builds navigation URLs and exposes optional management links gated by current actor abilities. |
| `Studeo\ForumLivewire\Support\ForumDiscoveryPresenter` | Projects thread, channel, tag, and non-PII `ForumAuthorData` payloads into plain Livewire view arrays. |
| `Studeo\ForumLivewire\Support\ForumLeaderboardPresenter` | Projects leaderboard rankings and authenticated reputation ledger entries into plain view arrays. |
| `Studeo\ForumLivewire\Support\ForumThreadAbilities` | Evaluates per-actor voting, bookmarking, editing, deletion, commenting, flagging, best-answer, pin/lock/enable, and image-upload abilities. |
| `Studeo\ForumLivewire\Support\ForumManagementAbilities` | Evaluates ability-scoped moderation queue types, suspension permissions, and per-row channel/tag capabilities. |
| `Studeo\ForumLivewire\Support\ForumThreadStateHandler` | Executes inline thread pin, lock, and enable transitions and post-disable redirects. |
| `Studeo\ForumLivewire\Support\ForumModerationHandler` | Executes content moderation transitions and user suspend/unsuspend actions. |
| `Studeo\ForumLivewire\Support\ForumModerationPresenter` | Projects moderation queue items, flag details, and active suspensions into plain Livewire view arrays. |
| `Studeo\ForumLivewire\Support\ForumTaxonomyPresenter` | Projects managed channels (including disabled) and paginated tags into plain view arrays. |
| `Studeo\ForumLivewire\Support\ForumChannelAdminHandler` | Validates channel payloads via `ChannelRules` and executes save, pin, enable, and delete actions. |
| `Studeo\ForumLivewire\Support\ForumTagAdminHandler` | Validates tag payloads via `TagRules` and executes save and delete actions. |
| `Studeo\ForumLivewire\Support\ForumThreadFormSupport` | Provides channel/tag options, non-public thread edit resolution, tag merging, Markdown previews, and `Screens::then` redirect URLs. |
| `Studeo\ForumLivewire\Support\ForumComposerUploader` | Validates and stores Markdown composer image uploads through `studeo/forum` and `studeo/images`. |
| `Studeo\ForumLivewire\Support\ForumBookmarkPresenter` | Projects paginated bookmark DTOs into plain arrays with `#answer-{id}` and `#comment-{id}` deep links. |
| `Studeo\ForumLivewire\Support\ForumThreadInteractionHandler` | Executes Q&A detail loading, reaction toggles, best-answer transitions, and answer/thread deletion actions. |
| `Studeo\ForumLivewire\Support\ForumThreadPresenter` | Normalizes `answer_sort` values and projects Q&A thread detail, answer, comment, ability, and deep-link payloads into plain arrays. |
| `Studeo\ForumLivewire\Support\ForumSharePresenter` | Resolves and projects fail-closed social share card payloads for threads, answers, and comments. |
| `Studeo\ForumLivewire\Support\ForumThreadViewRecorder` | Records session-deduplicated thread views strictly on initial non-Livewire `GET` requests. |
| `Studeo\ForumLivewire\Support\SeoHeadViewData` | Read-only view model preparing fail-closed SEO tags, CSP nonce, and `ForumSeoService::serializeJsonLd()` output. |
| `Studeo\ForumLivewire\Install\HostAssets` | Read-only host asset inspector for Vite, CSS, JS, Tailwind CSS 4, and Alpine checks. |
| `Studeo\ForumLivewire\Install\HostFile` | Read-only descriptor checking required lines in a host asset file. |
| `Studeo\ForumLivewire\Console\InstallCommand` | Non-destructive `forum-livewire:install` Artisan setup guide. |
| `Studeo\ForumLivewire\Gallery\GalleryController` | Invokable controller for the `local`/`testing` `/forum-livewire-gallery` contract index. |

## Commands

<!-- generated:commands -->
| Command | Description |
| --- | --- |
| `forum-livewire:install` | Guide host application setup for the Livewire 4 frontend of studeo/forum. |
<!-- /generated:commands -->

## Views and styling extension points

- **Custom layout**: Set `config/forum-livewire.php` `'layout'` to your Blade layout component view (receives `$slot`, `$seo`, and `$title`).
- **Head SEO partial**: Custom layouts can include `<x-forum-livewire::seo-head :seo="$seo ?? null" :title="$title ?? null" />`.
- **CSS variables**: Override optional `--forum-*` CSS custom properties (`--forum-surface`, `--forum-surface-subtle`, `--forum-border`, `--forum-text`, `--forum-muted`, `--forum-accent`, `--forum-accent-foreground`, `--forum-danger`, `--forum-success`, `--forum-warning`, `--forum-radius-control`, `--forum-radius-container`, `--forum-font-mono`).
- **Translations**: Override language lines under `lang/vendor/forum-livewire/`.
