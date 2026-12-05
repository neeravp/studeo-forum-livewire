# Design

Architectural principles for `studeo/forum-livewire`.

## Boundary with core and host

- **Headless core preservation**: All domain logic, authorization checks (`Studeo\Forum\Contracts\ForumAuthorizer`), Markdown sanitization, slug redirects, and SEO metadata construction (`Studeo\Forum\Services\ForumSeoService`) remain in `studeo/forum`.
- **Scalar actor identity**: Routes resolve callers strictly through `Studeo\Forum\Contracts\ForumActorResolver` without importing host `User` or `App\*` models.
- **Canonical screen parity**: Paths, route names, prefixes, and guest/auth access rules are read directly from `Studeo\Forum\Screens` via `Studeo\ForumLivewire\ScreenMap` and `Studeo\ForumLivewire\ScreenRoutes`.
- **Single layout extension point**: Every Livewire screen extends `Studeo\ForumLivewire\Livewire\Screen` carrying `Studeo\ForumLivewire\Livewire\ConfiguredLayout`, allowing hosts to override `forum-livewire.layout` in one place.
- **Zero DTOs in Livewire state**: Livewire public component state holds only scalars and arrays (`no-dto-in-livewire-state`), projecting core `*Data` objects only at render time.
- **Non-destructive installation**: `forum-livewire:install` never overwrites existing host application files; `Studeo\ForumLivewire\Install\HostAssets` inspects host Vite, CSS, JS, and `package.json` read-only and prints missing snippets.
- **Fail-closed SEO head**: `<x-forum-livewire::seo-head />` renders canonical URLs and XSS-safe JSON-LD (`ForumSeoService::serializeJsonLd()`) only for public metadata (`$seo->isPublic === true`).
- **CSP-safe interactive scripts**: Client enhancements in `resources/js/forum-livewire.ts` avoid inline Alpine evaluation, handling clipboard copy, Markdown toolbar snippet insertion, drag-and-drop image upload bridging, and two-step destructive confirmations declaratively via data attributes.
- **Edit resolution for non-public threads**: `thread.edit` intentionally loads target threads without public visibility scoping while enforcing `Studeo\Forum\Enums\ForumAbility::ThreadUpdate` and emitting `noindex, nofollow` metadata so authors and authorized editors can remediate pending or disabled submissions safely.
- **Ability-scoped moderation and taxonomy administration**: Moderation queue queries resolve only the subset of `post`, `answer`, and `comment` types permitted by the current actor's `PostModerate`, `AnswerModerate`, and `CommentModerate` grants (passing `[]` when holding only `UserSuspend`), active suspensions are strictly gated by `UserSuspend`, and all moderation, channel, and tag tables enforce alternating row striping and strict `noindex, nofollow` metadata.
