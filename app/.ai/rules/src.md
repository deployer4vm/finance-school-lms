---
paths:
  - 'packages/**/src/**'
---

# Src

## Check ACL with $user->can(), not Gate::allows()
synapps-auth overrides User::can() (packages/synapps-auth/src/Models/User.php) with its own permission resolver and does not register Gate abilities, so Gate::allows()/Gate::forUser()->allows() returns false for every module ACL like 'auth.users'. Check permissions with `$user instanceof Authorizable && $user->can($acl)` — the same thing @canAccess does; for a plain Laravel user can() still delegates to the Gate.
