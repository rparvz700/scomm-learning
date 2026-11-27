# Phase 6: integrations (what is built, what is needed)

All three are **off by default** and additive: nothing changes for users until you set the switches in `.env`.

## 6a. Single sign-on (OpenID Connect, Keycloak-ready)

Built: `config/sso.php`, `App\Services\Sso\OidcClient` (authorization code flow with PKCE, user data from the userinfo endpoint), `SsoController`
(`/sso/redirect`, `/sso/callback`), a "Sign in with ..." button on the login page. The e-mail/password form stays, so a broken provider never
locks anyone out; an unreachable provider sends people back to the login page with a message. State is checked, the flow is single use, accounts
are matched by e-mail (the IdP must say it is verified), blocked accounts are refused, the IdP's subject id is stored in `users.external_ref`.

To switch on, in Keycloak create a confidential client (standard flow, redirect URI `https://<portal>/sso/callback`), then set:

```
SSO_ENABLED=true
SSO_ISSUER=https://<keycloak>/realms/<realm>
SSO_CLIENT_ID=...
SSO_CLIENT_SECRET=...
SSO_AUTO_CREATE=false        # true = create a learner on first sign-in, only for e-mail domains in lms.registration_domains
```

**Needed from you:** the issuer URL, a client id/secret, confirmation that e-mail is verified in the realm, and a decision on auto-creating accounts and on
retiring the password form later. Single logout (back-channel) is not built.

## 6b. HR database sync (read only)

Built: `config/hr.php`, `App\Services\HrSync`, `php artisan hr:sync [--dry-run]` (scheduled nightly 02:30 when enabled), a `hr` connection in
`config/database.php`. It copies company, department, designation, manager, joining date and employee id into the portal tables, matches people by
HR employee id, then employee id, then e-mail, blocks leavers (never admins, never user 1), creates accounts only if `HR_CREATE_MISSING=true`, and
prints what is not matched. A dry run rolls everything back, so the report is exact.

```
HR_SYNC_ENABLED=true
HR_DB_HOST=... HR_DB_DATABASE=... HR_DB_USERNAME=<select-only user> HR_DB_PASSWORD=...
HR_TABLE=employees            # a table or view
HR_COL_*=...                  # the HR column names (see config/hr.php)
HR_LEAVER_VALUES=left,resigned,terminated,inactive
```

**Needed from you:** read access to the HR database (a SELECT-only user), the table/view and its real column names, the status values that mean
"left", and how HR company names map to the codes `scomm` / `stl` (`hr.company_map`). Run `hr:sync --dry-run` first and read the report.

## 6c. Other Laravel application's modules

Built: the **module contract** (`App\Contracts\LearningModule`), `App\Modules\ModuleRegistry` and the built-in `CoursesModule`. A module registers itself
(`app(ModuleRegistry::class)->register(new SurveysModule)`), adds its header navigation, declares the learning item types it writes, and talks to the
rest of the portal only through the Core: `learning_items`, `learning_assignments`, `learning_records`, notifications and the
`LearningActivityCompleted` event (a test shows a new module appearing in the header).

Not built: porting surveys, session attendance or online courses from the other application. That needs its code, schema and a data migration plan,
one module at a time (each gets a dry-run import like `course:import --dry-run`).

**Needed from you:** access to the other application's repository and a database copy, and which module comes first.
