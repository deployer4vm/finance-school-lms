---
paths:
  - 'packages/synapps-auth/src/Traits/**'
---

# Traits

## User relations for attribution must include trashed users
Users are soft-deleted since v3, so a plain belongsTo to the user model returns null for deleted users and crashes "created by"-style views in every module. Attribution relations (HasCreator/HasUpdater and any new ones) must apply withTrashed(), guarded by class_uses_recursive(SoftDeletes) since the configured user model may not use it.
