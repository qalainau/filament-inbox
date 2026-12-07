# Changelog

All notable changes to `filament-inbox` will be documented in this file.

## v1.1.1 - 2026-12-07

### Security

- Locked record properties and re-checked ownership on the `ViewMessage` page to prevent starring or trashing other users' messages by tampering with Livewire properties in the browser
- Restricted received and sent message thread views to messages the current user sent or received, hiding other replies in the same thread
- Scoped message recipient records to the current tenant so Inbox, Starred, Trash, the navigation badge, the stats widget, and the message view no longer show messages from other tenants
- Updated the multi-tenant recipient picker to list no users instead of every user when the tenant model has no `members()` or `users()` relationship and none is configured

### Changed

- Requires `filament/filament` `^5.12` (earlier 5.x releases have known security advisories)
- `FilamentInboxPlugin::registerTenantScopes()` and `registerTenantObserver()` are now public

### Fixed

- Ambiguous `id` column error when resolving tenant members through a many-to-many relationship

### Added

- Feature test suite (inbox, threads, security, tenancy) running in CI

## v1.0.0 - 2026-04-24

### Added

- Inbox, Sent, Starred, and Trash pages
- Message threading with Reply and Reply All
- Message forwarding with original message header
- Read receipts with per-recipient tracking
- Star/unstar messages
- Rich text editor with file attachments
- Bulk actions (mark as read, move to trash)
- Search and filter (by sender, unread, starred)
- Database notifications via Filament
- Inbox stats widget (unread, total, starred)
- Dark mode support
- Multi-tenancy support (Filament native)
- Configurable user model
- Laravel event system (MessageSent, MessageRead, MessageStarred, MessageTrashed, MessageRestored, MessageForwarded)
- Test factories for Message and MessageRecipient
- Translations: English, Japanese, Spanish, French, Portuguese (Brazil), Chinese (Simplified), Korean, German
