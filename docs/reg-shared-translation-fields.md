# Shared fields on REG translations

Scope: existing public REG nodes in the Translation Workspace, when Drupal's
moderated/default-translation-only shared-field policy applies and a non-original
language is being edited.

The form hides non-translatable, non-computed field_reg_* widgets. An entity
builder runs after field extraction and restores hidden/absent shared values
from the original loaded revision. Native validation, access control,
moderation and revision handling remain enabled. No field configuration,
existing content or stored revisions are migrated. Translatable fields,
including the existing translatable outage schedule field, are not modified
by this change.

Test on staging (or an approved test notice) with a restricted translator:
add RW to Planned Power Outage – Kigali Nord Feeder, save as draft/review,
edit existing RW, and verify EN values, status, schedule and source metadata
are unchanged. Review publication separately. Test About pages, news and
tenders, original-language edits and direct access permissions. A separate
operational-policy review may be needed for translatable schedule properties.

If core still rejects a translation, identify the remaining field with
diagnostic logging; do not disable validation. The specific field causing the
outage notice error has not yet been verified from production logs.
