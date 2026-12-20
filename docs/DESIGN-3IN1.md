# Design: 3-in-1 portfolio (Developer / Network / Security / IoT)

`Status: APPROVED by owner 2026-12-20 (answers in §8) · Written 2026-12-20 (Opus) · Source: PLAN.md §10`

One site, four professional **fields**. The page structure stays the same and only the data changes. Decisions already made (2026-09-30): **content is fully separate per field** (an item that fits two fields is entered twice) and **URLs use a path prefix** (Developer stays at `/…`; the others are `/network/…`, `/security/…`, `/iot/…`).

Guiding rule: **every PR deploys safely on its own.** A request without a field means `developer`, so the live site behaves exactly as it does today until the switcher is turned on.

---

## 1. Fields

| key | label | URL prefix |
|---|---|---|
| `developer` | Developer | *(none)* `/`, `/projects`, … |
| `network` | Network | `/network`, `/network/projects`, … |
| `security` | Security | `/security/…` |
| `iot` | IoT | `/iot/…` |

- The list is defined once on each side: backend `App\Enums\Field` (backed enum, also used for validation), and frontend `src/config/fields.js` (key, label, short label, prefix, tagline). A test on each side checks that the keys match.
- It is stored as a plain `string(16)` column, not a Postgres enum, so adding a fifth field later needs no migration.
- **Developer is always live** (its profile has never been saved; the site runs on the defaults in `config/profile.js`). **Every other field goes live once its profile has been saved.** Until then its URLs return the 404 page and the switcher hides it. This lets the owner build Network content in private on the shared DB.

## 2. Schema (additive only: shared DB, auto-migrate on Render)

One migration, `2027_01_xx_000001_add_field_to_content.php`:

| table | change |
|---|---|
| `projects` | `field string(16) NOT NULL DEFAULT 'developer'` + index `(field, order)` |
| `certifications` | same |
| `timeline` | same; **unused since 2026-12-20** (timeline became shared) |
| `profile` | `field … DEFAULT 'developer'` + **unique** index on `field` |
| `resume` | `field … DEFAULT 'developer'` + **unique** index on `field` |
| `messages` | `field string(16) NULL` (which field page the message came from; old rows stay NULL) |
| `hobbies`, `visitors` | unchanged, shared |

- On Postgres 11+, `ADD COLUMN … DEFAULT` changes only metadata: it is instant and every existing row becomes `developer`.
- **No new tables, so no RLS re-run.** RLS is per table and already on.
- **Pre-check before merge (read-only):** `select count(*) from profile` and the same for `resume` must each be ≤ 1, otherwise the unique index fails and blocks the Render deploy. I'll run it as a read-only query; it writes nothing.
- `down()` drops the indexes and columns (never run against the shared DB).

## 3. API

**Reads:** `GET /api/{projects,certifications,timeline,profile,resume}?field=network`
- If `field` is missing, it means `developer`, so today's frontend keeps working unchanged.
- An unknown field gets a **422**.
- Model scope: `HasField` trait → `scopeForField($q, Field $f)`; controllers call `->forField($this->field($request))`.
- `GET /api/projects/{id}` stays unscoped (ids are unique) and now returns `field`, so the frontend can redirect `/projects/12` to `/network/projects/12` when it needs to.
- New `GET /api/fields` returns the live fields, e.g. `["developer","network"]`, taken from the saved profiles. It is cached like the other public reads and lets the switcher draw without four profile calls.

**Public cache (`CachePublicResponse`)**: today it **skips every request that has a query string**, so `?field=` would never be cached. Change:
- Allow exactly one query parameter, `field`. Any other parameter (e.g. `?drafts=1`) still bypasses the cache.
- Key: `public-response:{version}:{path}:{field}`, where the field is normalised (missing → `developer`), so `/api/projects` and `/api/projects?field=developer` share one entry.
- Only valid field names are cached at all. Routes that ignore `field` (hobbies…) answer 200 to any value, so a 422 alone wouldn't stop random values from filling the cache.
- Invalidation is unchanged: any admin write bumps the global version, which flushes all fields. That's fine at this traffic level.

**Writes (admin):**
- `POST` requires nothing new: `field` is optional and defaults to `developer`, validated with `Rule::enum(Field::class)`.
- `PUT /{id}` may change `field`, which moves an item to another field.
- `PUT /profile?field=x` and `PUT /resume?field=x` call `updateOrCreate(['field' => x], …)`.
- `PUT /{resource}/reorder` gets `field` and rejects ids that don't belong to that field (422), so one field's ordering can't touch another's.

## 4. Frontend (public)

**Router:** wrap the public children in an optional prefix:
```
{ path: '/:field(network|security|iot)?', component: PublicLayout, children: [ …unchanged… ] }
```
- Route names stay the same. Vue Router reuses the current params when you navigate by name, so every existing `{ name: 'projects' }` link keeps the active field without any edits. Developer URLs are byte-for-byte unchanged.
- `/terminal` and `/admin/*` stay outside the prefix.
- A guard sends a not-yet-live field (`/iot` before its profile exists) to the 404 page.
- `ProjectDetailView`: if `project.field` doesn't match the URL, it does a `replace` to the correct prefix.

**`useField()` composable:** `route.params.field || 'developer'`, plus `fieldPath(name)` for places that build raw URLs (canonical, JSON-LD, the terminal's `open` command).

**Stores: one store instance per field.** `defineCollectionStore` and the profile/resume stores become `useProjectsStore(field)`, memoised by id (`projects:network`). Components change one line (`useProjectsStore(field)`). `PublicLayout`'s `<RouterView>` gets `:key="field"`, so switching fields remounts the page with the right store. Each field's data is cached separately, so switching back is instant.

**Field switcher:** a menu on the **right** (owner's request): a segmented control on desktop and a row in the mobile menu, showing only live fields. Switching keeps you on the same page type (`/projects` → `/network/projects`); from a project detail page it goes to that field's project list. With only one live field the switcher stays hidden, so the site looks exactly like today until a second field launches.

**SEO / head:**
- Titles become `Projects · Network · Jefferson S. Caragay` (Developer pages keep today's titles).
- The description comes from route meta plus the field's tagline.
- Canonical and `og:url` already use the path, so the prefix carries through automatically.
- `sitemap.xml` stays a static file. Each field's URLs are added in the PR that launches it.
- Static OG tags and JSON-LD in `index.html` stay Developer (crawlers that don't run JS see the main site).

## 5. Admin

- **Field selector** in the admin header, next to the title, saved in `localStorage` (`admin.field`, default `developer`). It shows all four fields, including ones that aren't live yet; that's how you build them.
- Admin stores are keyed by field the same way (`admin-projects:network`). The `<RouterView>` in `AdminLayout` is keyed by field, so every list and editor reloads scoped to it. New items get the selected field. Each editor gets a "Field" dropdown, which is how you move an item between fields.
- **Profile editor, unsaved field:** it shows a banner, "Network isn't live yet. Start from: [Developer profile] [Blank]". Copying fills the form, and **Save makes the field live**. Media is reused by reference (same Cloudinary asset), so `HasMedia` must not delete a file that another field's row still references. → Deletes check that no other row references the asset first (extend `MediaItem::removed` / `media:prune` to scan all rows; prune already does).
- Each item card on the dashboard shows the counts for the selected field.
- Hobbies and Inbox ignore the selector (shared) and show a small "shared across fields" note.

## 6. Shared vs per field (proposal)

| Section | Per field | Shared |
|---|---|---|
| Profile (name, roles, about, avatar, skills, socials, availability) | ✅ whole row, copied from Developer on creation | |
| Projects, Certifications, Resume | ✅ | |
| Timeline (education/work) | | ✅ (changed 2026-12-20) |
| Journey page | shared timeline + **this field's** projects & certifications | |
| Hobbies | | ✅ |
| Contact form + Inbox | | ✅ (each message tagged with its source field, shown as a badge) |
| Visitor counter | | ✅ one total |
| Terminal (`/terminal`) | | Developer only in v1 |

## 7. PR breakdown (each one is small, tested, deployable; counts toward Pull Shark)

| # | PR | Visible change |
|---|---|---|
| 1 | **feat(api): field column + `?field=` filter**: migration, `Field` enum, `HasField` scope on projects/certifications/timeline, write validation, reorder guard, field-aware cache key. Tests: filter, default, 422, cache key per field, reorder across fields rejected. | none |
| 2 | **feat(api): profile & resume per field + `GET /api/fields`**: `updateOrCreate` by field, shared-media delete guard. Tests. | none |
| 3 | **refactor(web): field-aware stores & router prefix**: `fields.js`, `useField`, per-field stores, `/:field?` prefix, not-live → 404, project-detail redirect. Tests: router, stores. | none (only Developer is live) |
| 4 | **feat(admin): field selector**: header selector, scoped lists/editors, field dropdown, profile "start from Developer". | admin only |
| 5 | **feat(web): field switcher + per-field titles**: the menu on the right, titles/descriptions, mobile menu. | switcher appears once a 2nd field is live |
| 6 | **feat(seo): sitemap & launch**: sitemap entries for Network, Security and IoT, all at once. | new URLs indexed |
| 7 | **feat(admin): "Copy to field…"**: duplicates a project/cert/timeline item into another field. | admin only |

Order: 1 → 2 (backend, backward compatible) → 3 → 4 → **owner fills in Network content in admin** → 5 → 6. The frontend PRs never depend on an undeployed backend: Render deploys PR 1/2 before Vercel gets PR 3.

QA per PR: `phpunit` (SQLite), `npm run test`, `lint:check`, `format:check`, `build`; after deploy, curl `?field=network` and check `X-Cache` HIT on the second call.

## 8. Owner decisions (2026-12-20)

1. ~~Timeline: per field~~ → **changed 2026-12-20: timeline is shared.** Journey shows the shared timeline plus the current field's projects and certifications. (The `timeline.field` column from #11 stays, unused: additive-only DB.) "Copy to field…" (PR 7) is for projects/certifications only.
2. **Hobbies: shared.**
3. **Contact messages: tagged with the source field.** Nullable `messages.field` in PR 1; the contact form sends the current field (PR 5); the Inbox shows a badge (PR 4).
4. **Accent colour per field**: Developer green, Network blue, Security red, IoT amber, through one CSS variable (PR 5).
5. **Switcher: icons + names**: 💻 Developer · 🌐 Network · 🛡️ Security · 📡 IoT.
6. **Launch: all three together.** Network, Security and IoT stay hidden until each has a saved profile; the sitemap PR (6) adds all of them at once.
