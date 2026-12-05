# Security

Please report suspected security vulnerabilities privately to the package maintainer before public disclosure.

## Security boundaries

- **Host-owned authentication & authorization**: `studeo/forum-livewire` delegates caller identity to `Studeo\Forum\Contracts\ForumActorResolver` and action/data permissions to `Studeo\Forum\Contracts\ForumAuthorizer`.
- **Fail-closed screen access**: Auth-only screens (and read screens when `forum.guest_access.allow_reading` is `false`) reject guests cleanly via configured `login_route` redirect or HTTP `401`.
- **XSS-safe SEO & JSON-LD**: `<x-forum-livewire::seo-head />` delegates JSON-LD serialization to `Studeo\Forum\Services\ForumSeoService::serializeJsonLd()` and suppresses canonical URLs, social tags, and JSON-LD whenever `$seo->isPublic` is `false`.
- **CSP compatibility**: `forum-livewire::layouts.app` and `<x-forum-livewire::seo-head />` attach `Vite::cspNonce()` to inline `<style>` and JSON-LD `<script>` tags, and `dist/forum-livewire.js` avoids inline script expressions.
- **Non-destructive installer & environment gating**: `forum-livewire:install` refuses `production` and never overwrites host files; `/forum-livewire-gallery` is registered strictly in `local` and `testing` environments.
