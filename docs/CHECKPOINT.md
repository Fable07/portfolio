# Checkpoint

`Last updated: 2026-12-20 (end of session) · Current phase: 3-in-1 live (PRs #11–#25); next = SEO plan (docs/SEO-PLAN.md) + owner filling content`

## ▶ Resume here (2026-12-21)
- **Start here:** read `docs/SEO-PLAN.md` (written 2026-12-20 from the owner's questions: why a sitemap, GitHub vs Google, how students/clients find the site). Recap it briefly, then ask the owner which items in §6 to do first:
  - **B** PR 6 dynamic sitemap: DB-built, public fields + published projects. Today's `frontend/public/sitemap.xml` is static, 10 Developer pages, no project pages.
  - **C** longer project write-ups (Problem / Method / Results).
  - **D** services JSON-LD (Person + ProfessionalService, areaServed).
- **Owner to-dos (from SEO-PLAN §5/§6 A, E):**
  - Fill Location + Availability: empty live, shared Basics, one save updates all fields.
  - Write each field's About with services + area; fill Roles/Skills for Network/Security/IoT; hide fields not ready (switch on admin Profile).
  - Try the hide/show switch in the live admin (not yet done).
  - Later: Google Business Profile, LinkedIn/freelancer profiles linking to the site, papers on Zenodo/ResearchGate, optional custom domain.
- **State at end of 2026-12-20:** everything merged and verified live through PR #25 (shared basics). `dev` = `main` + docs-only commits (CHECKPOINT, SEO-PLAN) → they ride along with the next PR. Pull Shark 13. Still open: cron-job.org keep-alive History 200; submit sitemap in Search Console (after B); optional backend hardening (PUT profile/resume take the field from the query only).

## Previous resume block (2026-12-20)
- **3-in-1 design APPROVED 2026-12-20: `docs/DESIGN-3IN1.md` (decisions in §8: timeline per field + copy button, hobbies shared, messages tagged by field, accent colour per field, switcher icons+names, launch all 3 fields together).** Row check done (profile 0 rows, resume 1 → unique indexes safe; Developer must count as live with NO saved profile).
- **PR 1 LIVE: PR #11 merged (3804206), Render auto-migrated, verified 2026-12-20:** `?field=network` MISS 1.15 s → HIT 0.12 s; no field = developer (1 project, field developer); `?field=marketing` 422; `hobbies?field=random1` 200 not cached; resume row is `developer`; site 200. Contents: migration `2026_12_20_000001_add_field_to_content` (field on projects/certifications/timeline/profile/resume, nullable on messages; unique on profile/resume), `App\Enums\Field`, `HasField` trait (scope + fillable + enum cast), `?field=` filter on projects/certifications/timeline (missing = developer, unknown = 422), field on writes (can move items), reorder guard (ids must belong to the field), contact form accepts `field`, CachePublicResponse keys on the field and caches only valid field names. Tests 75 pass (+10 FieldTest). After merge: Render auto-migrates; curl `/api/projects?field=network` twice → X-Cache MISS then HIT.
- **PR 2 LIVE: PR #13 merged (39d1efe), verified 2026-12-20:** `/api/fields` → `["developer"]` (HIT 0.12 s); `profile?field=network` `{}` MISS→HIT; resume Developer row `/resume.pdf`, `resume?field=security` empty; unknown field 422; site 200. Contents: Profile/Resume use HasField; `GET/PUT /api/profile?field=` and `/api/resume?field=` (updateOrCreate per field; resume Developer row = the one the create_resume_table migration inserted); `GET /api/fields` (cached) = developer + fields with a saved profile, in menu order; `MediaReferences` (shared list of media models, used by HasMedia + media:prune) → a file is deleted only when no row uses it. Tests 80 pass (+5 FieldProfileTest). No migration. After merge: curl `/api/fields` → `["developer"]`, `/api/profile?field=network` → `{}`.
- **PR 3 LIVE: PR #15 merged (428a7f7), verified 2026-12-20 with headless Chrome (`chrome --headless=new --dump-dom`, console via `--enable-logging=stderr`; the Claude-in-Chrome extension isn't connected):** all Developer pages render as before (/, about, skills, certifications, resume, journey, hobbies, contact, projects, projects/5, terminal); /network, /network/projects, /iot/resume → 404 page with the URL kept; canonical keeps the prefix; zero console errors. Contents: `src/config/fields.js` (FIELDS with icons, `withField` leaves developer out of API URLs → same cache entries), `useField()`, `stores/perFieldStore.js` (one Pinia store per field: `useProjectsStore('network')`, no arg = developer; hobbies `perField:false`; admin onChange marks that field's public store stale), `stores/fields.js` (GET /api/fields; error → treat all live), routes moved to `router/routes.js` with parent `/:field(network|security|iot)?`, `router/fieldGuard.js` (not-live field → not-found keeping the URL; developer never waits), public views + command palette field-aware, ProjectDetailView redirects to the project's own field. Admin + terminal still Developer (PR 4). Tests 63 pass (+14: fields, stores, router), lint/format/build OK.
- **PR 4 LIVE: PR #17 merged (521b364), incl. shared timeline; verified 2026-12-20:** `timeline?field=marketing` 200 (new code ignores field), `projects?field=marketing` 422; AdminLayout chunk has the shared-page note; headless Chrome: all Developer pages + /admin/login render, /network + /security/journey → 404, zero console messages. Live data: no field profile saved yet (`/api/fields` = [developer]; Developer profile still defaults; timeline empty). **Owner still to click through the admin selector** (needs login). Contents: admin field selector (`components/admin/FieldPicker.vue`, `stores/adminField.js` in localStorage `admin.field`; amber dot = not public yet) in sidebar + mobile header; admin `<RouterView :key=field>`; switching asks first if a full-page editor has unsaved changes (`confirmDiscardChanges()` registry in useUnsavedChanges; FieldPicker snaps back if refused). Projects/Certifications/Timeline/Dashboard/Resume/Profile scoped to the selected field; editors have a Field picker (changing it moves the item; store refreshes the target field). Profile for a non-public field: banner "Start from: 💻 My Developer profile / Blank"; saving publishes the field (fields store reloaded). **Bug caught:** a profile copied from Developer carries `field:"developer"` and Laravel's JSON body beats `?field=` → would have overwritten the Developer profile; profileApi/resumeApi now strip `field` from the body (test). Backend hardening (query-only field on PUT profile/resume) = possible follow-up. Contact form sends its field; Inbox shows a field badge. Tests 68 pass (+5), lint/format/build OK. Admin UI NOT yet seen in a browser (needs login) — owner to click through.
- **Owner decision change (2026-12-20): Timeline is SHARED** (like hobbies + inbox/contact). Per field = profile (skills/tools/about), projects, certifications, resume. Journey = shared timeline + current field's projects/certs. Done on dev in the same PR 4: backend Timeline drops HasField (index ignores ?field=, writes ignore field; column stays unused), frontend timeline stores `perField:false`, no Field picker in the timeline editor, admin shows "shared" note. Tests: backend 81, frontend 68.
- **PR 5 LIVE: PR #19 merged (93b8767), verified 2026-12-20:** owner published Network (saved "Blank": name only, no roles/skills/about) and IoT (copy of Developer: still developer roles + 33 skills); `/api/fields` = [developer, network, iot]; Developer profile intact in its own row (id 2). Headless Chrome: switcher on every page (Developer/Network/IoT), /network blue, /iot/projects "Projects · IoT", /security 404, zero console messages. Network/IoT have no projects/certs/resume yet. Contents: `components/layout/FieldSwitcher.vue` (rail fixed to the right on desktop, 2-column list in the mobile drawer; only public fields; hidden while only Developer is public; switch keeps the page type, project page → projects, 404 → home, query dropped — `switchTargetPage()` in config/fields.js), content gets `nav:pr-[92px]` when the rail shows, sidebar shows "🌐 Network" under the brand, `<html data-field>` + per-field accent vars in main.css (dark: #7cb8ff/#ff8f8f/#ffc46b; light: #3a86e0/#e65050/#c27a0e, contrast-checked like the teal), titles "Projects · Network · …", descriptions "Networking portfolio of … — Projects.". Visually checked with a local read-only proxy (scratchpad mockapi.mjs: live API + all fields public) + headless Chrome screenshots (desktop OK; mobile drawer not screenshotted — needs a tap). Tests 69 pass, lint/format/build OK.
- **PR 7 LIVE: PR #21 merged (0525199), verified 2026-12-20:** live serves `useCopyToField-*.js` (shared chunk with the menu). All 4 fields public now (`/api/fields` = developer, network, security, iot); Network + Security profiles are blank (no roles/skills/about), IoT = copy of Developer; no projects/certs/resume in Network/Security/IoT yet. Headless Chrome: /, /network, /security, /iot, /security/projects render with field titles, zero console messages. Contents: ⧉ "Copy to field…" on admin project + certification cards (`components/admin/CopyToFieldMenu.vue`, `composables/useCopyToField.js`): creates a copy in the chosen field via that field's admin store, as a DRAFT (is_published false, not featured), same media files (deep-copied JSON, shared keys; MediaReferences keeps files while any row uses them). Frontend only, no API change. Tests 71 pass (+2). Admin menu not seen in a browser (needs login).
- **Shared profile basics — LIVE (PR #25, 2026-12-20):** verified: all 4 profiles show the same name/handle/email and 7 social links; roles/about/skills untouched (only Developer has them so far); admin chunk has the badges. owner decision 2026-12-20: Basics (name, handle, email, location, availability badge, photo) + Social links are shared by all fields; Roles, About, Skills & tools stay per field. Backend: `Profile::SHARED`; PUT profile copies the shared columns to every profile row (one by one, so HasMedia deletes a replaced photo once no row uses it); data migration `2026_12_20_000003_share_profile_basics` copies Developer's shared values into the other rows (data only, down no-op). Frontend: profile store `pickShared`/`applyShared` (saving one field updates the others in memory); admin Profile shows "Shared · all fields" / "{Field} only" badges; an unsaved field starts with Developer's shared values; "Blank" keeps them. Tests: backend 84 (+1, avatar test rewritten to skill icons), frontend 74 (+1).
- **Hide/show a field — LIVE (PR #23, 2026-12-20):** verified: migration ran (network profile returns is_published:true), /api/fields = all four, `PUT /api/fields/developer` without auth = 401, admin chunks carry the new card + picker tooltip, /network /security/projects /iot render. Owner still to try the switch in the live admin. additive migration `2026_12_20_000002_add_is_published_to_profile` (boolean default true → current fields stay public; Render auto-migrates); `PUT /api/fields/{field}` {is_published} (admin; 404 if no saved profile; 422 for hiding Developer); `/api/fields` lists only published; GET profile of a hidden field = {} for visitors, full for admin; saving the profile form never changes visibility. Admin Profile page (non-Developer, saved): "Network is public / hidden" card with a ToggleSwitch, applies instantly. Tests: backend 83 (+2), frontend 73 (+2).
- **Next: PR 6** (sitemap entries for Network/IoT once their content is real). Optional: backend hardening — PUT profile/resume take the field from the query only.

## Previous resume block (2026-12-12)
- **(done 2026-12-20) FIRST THING next session (owner request):** write the 3-in-1 design as `docs/DESIGN-3IN1.md` (schema/`field` column + migrations, API `?field=` + cache key, router prefix + field switcher, admin field selector, shared vs per-field sections, PR breakdown). Present a short summary + the open questions for owner approval. No code until approved. Also ask whether the cron-job.org keep-alive shows 200 in History.
- **PR #7 merged (5b41d3c) with review pending (YOLO), deployed, verified.** Warm `/auth/me` (bad token) 1.35 s → **~0.41 s** (15 samples 0.39–0.50 s); first hit per PHP worker ~1.3 s (new DB connection). `/up` ~0.11 s, cached `/api/projects` ~0.11 s, bad login 422 0.56 s. `dev` synced with main (0529f19).
- Outage 2026-12-11/12 cause: Supabase free project auto-paused after 7 days idle; owner restored it. **Owner approved a keep-alive ping**: cron-job.org, daily GET `https://portfolio-api-podn.onrender.com/api/visitors/count` (uncached, read-only DB query; `/up` does not touch the DB), timeout max, failure email on. Owner setting it up — confirm it runs (History shows 200).
- YOLO: earned via PR #7 if GitHub shows it (github.com/Fable07?tab=achievements).
- **Direct Cloudinary uploads — LIVE via PR #9 (merge c3b8b63), issue #8 closed manually** (PR body kept the `#N` placeholder, so no auto-close). Owner verified a >24 MB video upload on the live admin. Flow: `POST /api/media/sign` {collection,name,size} → ticket (signed params incl. `allowed_formats`, image `c_limit` cap; secret never sent) → browser XHR posts the file to `api.cloudinary.com` → `POST /api/media/register` {collection,kind,public_id,name} → API reads the asset via Cloudinary Admin API, checks folder/format/size (deletes + 422 on violation), returns the media item. Local driver: sign returns `{direct:false}` → old `POST /api/media` path. Limits: images/PDF 10 MB, video 100 MB (config defaults; Render must NOT set MEDIA_MAX_* lower). CSP connect-src += api.cloudinary.com. Tests: backend 65 (+11 DirectUploadTest), frontend 49 (+3 mediaApi.spec). Verified against real Cloudinary from local (sign→upload→register→delete OK; wrong format rejected by Cloudinary).
- **Next:** 3-in-1 portfolio (Developer / Network / Security / IoT) — Opus writes the design (PLAN.md §10 open points) for owner approval, then ~6–8 small PRs. Still open for owner: confirm cron-job.org keep-alive runs (History 200); submit sitemap in Search Console; fix GitHub billing lock → Render back to checksPass.
- Pull Shark: 13 merged PRs (#1, #3, #5, #7, #9, #11, #13, #15, #17, #19, #21, #23, #25).
- Editor reformat in ProjectController.php discarded (owner OK). Owner's editor reformats PHP on save (`fn ($q)` → `fn($q)`, against Pint) — watch for it.

## Previous resume block (2026-12-11)
- **🔴 Live API is DOWN (found 2026-12-11).** `/up` and `/api/auth/me` on Render return 503 after ~420 s, or nothing within 60 s. Vercel frontend still serves (200). Not caused by PR #7 (unmerged). **First job next session:** owner checks the Render dashboard (service status Suspended/Failed/Live, Events = last deploy, Logs = last 20–30 lines) and Supabase (paused after inactivity? → Restore project). Then fix, re-test `/up`, `/api/projects`, login.
- **Update 2026-12-12:** owner added a collaborator and requested their review on PR #7 → YOLO is set up: merge #7 while that review is still pending (don't let them approve first). Still hold the merge until the API is back up. API re-probed 2026-12-12: still no response in 90 s; Vercel 200.
- **GitHub state (2026-12-11):** issue #6 "Admin panel and login are slow" open; PR #7 `dev`→`main` "perf(api): cut database round trips…" open (body OK, `Closes #6`, mergeable_state "unstable" = CI blocked by Actions billing lock). **No reviewer requested**: owner has no accepted collaborator yet, so the Reviewers list is empty (an author can't request their own review). YOLO needs another real GitHub account as an accepted collaborator (Settings → Collaborators → Add people → they accept at github.com/Fable07/portfolio/invitations); otherwise merge #7 without it and try YOLO on a later PR. Hold the merge until the API is back up (a merge triggers a Render deploy).
- After the merge: sync dev (`git pull origin main` + push) and re-measure the live API (pre-fix numbers in "Next steps" below; the 2026-12-11 baseline attempt failed because the API is down).

## Previous resume block (2026-09-30)
- **Site LIVE**: frontend on Vercel (production = `main`), API https://portfolio-api-podn.onrender.com. `FRONTEND_URLS` on Render set to the Vercel origin + localhost.
- Release flow (owner decision 2026-09-30): work on `dev` → `git push origin dev` → GitHub PR `dev` → `main` (Create a merge commit, owner merges manually) → sync: `git pull origin main` on dev + `git push origin dev`. Do not use `git push origin dev:main` any more (main gets merge commits that dev lacks until synced).
- Render auto-deploy switched to **On Commit** (dashboard + render.yaml, 7416a4c) because GitHub Actions is billing-locked. Revert to `checksPass` in both places once Actions runs again.
- vercel.json `ignoreCommand` removed (418dcd7): it made Vercel skip Redeploys, so env-var changes never built.
- Slowness diagnosed: Render = Singapore, Supabase = Sydney (ap-southeast-2) → data calls ~1.3–1.9 s warm vs /up ~0.4 s. Fix: public GET responses cached (CachePublicResponse, flushed on admin writes by FlushPublicCache, TTL `PUBLIC_CACHE_TTL`=600 s for edits made outside the API, e.g. local dev on the shared DB).
- Caching live (d784c27): cached calls ~0.46 s vs ~1.5 s. Automated smoke test passed (routes, static files, CORS, headers, auth 401/422, APP_DEBUG off). Resume PDF iframe CSP fixed (ff510c2). UptimeRobot skipped by owner (accepts cold starts).
- Live site: https://jscaragay-portfolio.vercel.app
- Media features + auto-migrate LIVE (3b4af02): video avatar plays on hover, hobby galleries (`hobbies.media`, migrated by Render on deploy), certificate/project PDFs with Cloudinary page-1 previews, f_auto/q_auto delivery, video limit 20 MB. `RUN_MIGRATIONS=true` on Render; Cloudinary PDF delivery enabled.
- Media cleanup LIVE via PR #1 (merge 8a160b0): Cloudinary deletes now purge the CDN (`invalidate`) and surface failures in logs; `php artisan media:prune` (dry run; `--force` deletes files unreferenced for 24 h+). Cloudinary folders already per collection: `portfolio/{profile,certifications,resume,projects,hobbies}`.
- Local backend uploads to Cloudinary now (MEDIA_DRIVER=cloudinary, folder portfolio, ping OK). Shared cache version (c9526fe): local admin saves reach the live API within ~30 s.
- Admin account recreated by owner 2026-09-30 (users table had 0 rows); upload / remove / cancel tests passed.
- SEO LIVE via PR #3 (closes issue #2): robots.txt, sitemap.xml, static Open Graph tags in index.html, per-route canonical/og:url, noindex on admin + 404. Owner still to submit the sitemap in Google Search Console.
- JSON-LD structured data (WebSite + Person) LIVE via PR #5 (closes #4).
- **Owner goal (2026-09-30): earn GitHub achievements through small, real PRs.** Owner does all GitHub actions (issues, PRs, merges) — no `gh` auth on this machine (owner declined: default token covers all repos). Claude codes, commits + pushes `dev`, then hands over paste-ready issue/PR text with `Closes #N`. Progress: Quickdraw ✅, Pair Extraordinaire ✅, Pull Shark: 3 merged PRs (#1, #3, #5) — badge pending GitHub's delay, silver at 16. **YOLO not yet**: needs a PR merged while a requested review is still pending → owner adds a collaborator (Settings → Collaborators), requests their review on the PR, merges without it. PR #5 had no review request.
- **Admin speed fix — pushed to `dev` (9109c56), PR NOT yet opened/merged.** Root cause measured: pdo_pgsql server-side prepares = 3 round trips per query (prepare/execute/deallocate) → ~0.93 s vs ~0.31 s emulated; Sanctum wrote `last_used_at` on every admin request. Fix: `PDO::ATTR_EMULATE_PREPARES` (env `DB_EMULATE_PREPARES`, default true) + `App\Database\PostgresConnection` (binds booleans as 'true'/'false'; Laravel's 1/0 fails when inlined) + `App\Models\PersonalAccessToken` (last_used_at at most every 5 min). 54 tests pass (3 new, AdminLatencyTest). `DB_PERSISTENT=true` was already on in Render.
- **Next steps (resume 2026-10-01):**
  1. Owner opens issue #6 "Admin panel and login are slow" + PR dev→main "perf(api): cut database round trips on every admin request" (`Closes #6`), requests the collaborator's review (YOLO), merges. Claude then syncs dev and **re-measures the live API** (`/auth/me` with bad token was ~1.35 s, `/up` ~0.41 s, cached `/profile` ~0.2 s) to confirm the gain.
  2. **Direct browser → Cloudinary signed uploads** (backend only signs + registers). Owner decision: images max **10 MB** (Cloudinary free cap; 50 MB impossible on free), videos max **100 MB** (Cloudinary free cap). Current path (browser → Render → Cloudinary) is limited by php.ini 24M/32M, nginx 32M and a 60 s timeout, so large videos must bypass Render.
  3. **3-in-1 portfolio** (Developer / Network / Security / IoT) — see PLAN.md §10. Write the design first, then a series of PRs.
  4. Owner: submit sitemap in Google Search Console; try avatar/hobby gallery/certificate PDF + send one contact message on the live site.
  5. Fix GitHub billing lock → CI runs again → switch Render back to checksPass.
  - Dropped by owner: Resend/Brevo contact email alert. Deferred: admin two-factor login.
- The sections below are the detailed history; this block is the current truth.

## Where we are

- **Phase 1 complete locally**: monorepo merged with both git histories (36 commits), root CI workflows added (path-filtered), docker-compose moved to root, Laravel Vite scaffolding removed from backend, S2/S4/S6 security fixes applied, render.yaml Blueprint added.
- **QA green**: frontend 45/45 tests pass, lint/format clean, build OK; backend 34 tests pass / 160 assertions.
- **Owner decisions accepted** (2026-09-28): keep both git histories ✅; ONE shared Supabase DB for dev+prod ✅; Cloudinary for media ✅; free `*.vercel.app` domain ✅; Render free plan ✅; auto-deploy from GitHub main ✅.
- **Pushed to GitHub** — `dev` and `main` both at 24eba35 on github.com/Fable07/portfolio.

## QA status (Phase 1 complete)

| Check | Before | After | Detail |
|---|---|---|---|
| Frontend vitest | PASS (45) | PASS (45) | Unchanged |
| Frontend lint + format | PASS | PASS | Clean |
| Frontend build | PASS | PASS | CSP fixed (added `data:` to img-src) |
| Backend phpunit | PASS (28/139) | PASS (34/160) | +6 tests (trustProxies, visitor validation) |
| API routes | 37 | 37 | —  |
| Monorepo structure | N/A | ✅ | Root `.github/workflows`, docker-compose at root |

**Security fixes applied**: S2 (trustProxies), S4 (CSP + headers in vercel.json), S6 (visitor_id validation). S3 is accepted risk (shared DB). Render env values quoted, Vercel ignoreCommand uses `VERCEL_GIT_PREVIOUS_SHA`.

## Owner action items (unchecked = not yet done)

- [x] Pushed to GitHub (dev + main at 24eba35, 2026-09-28)
- [x] Supabase RLS enabled on all tables (S1) — verified live
- [ ] Create Cloudinary account (free tier), set credentials in Render secrets
- [ ] Connect Render Blueprint: New → Blueprint → select `Fable07/portfolio` → reads `render.yaml`
- [ ] Connect Vercel: Add New → Project → import `Fable07/portfolio` → Root Directory: `frontend`
- [ ] Set env vars on Render: `APP_KEY`, `APP_URL`, database credentials, `FRONTEND_URLS` (after Vercel exists), Cloudinary keys
- [ ] Set env vars on Vercel: `VITE_API_URL=https://<render-name>.onrender.com/api` (production)
- [ ] Decide repo visibility (public or private) — optional, current GitHub setting is kept
- [ ] Create first admin user: `php artisan admin:create <email> --name="Your Name"` (can run locally; shares prod DB)

## Next step (Phases 4–5 — deploy)

**See `docs/DEPLOYMENT.md`** for the click-by-click runbook:
1. **Supabase**: connection string under Project Settings → Database → Connection string (session pooler port 5432)
2. **Cloudinary**: sign up, get cloud name + API key/secret
3. **Render**: Blueprint setup (env vars + secrets via dashboard)
4. **Vercel**: import repo, set build env vars, deploy
5. **Wire CORS**: set `FRONTEND_URLS` on Render to match Vercel origin (exact, no trailing slash)
6. **First admin user**: `admin:create` command
7. **Smoke test**: site loads, icons show, API responds, contact form works, image upload → Cloudinary

Free tier notes: Render sleeps after 15 min idle (~30–60 s cold start); Vercel builds only if `frontend/` changed; Render deploys only if `backend/` changed and CI passes.

## Open security items

- [x] **S2 (High)** — trustProxies config ✅ applied
- [x] **S4 (Medium)** — Security headers + CSP ✅ in vercel.json
- [x] **S6 (Low)** — visitor_id validation ✅ added
- [x] **S1 (High)** — Supabase RLS enabled on all public tables (2026-09-28), owner = postgres; live API re-verified. Re-run the RLS SQL in docs/DEPLOYMENT.md §1 after any migration that adds a table.
- [x] **S3 (Medium)** — Dev+prod shared DB: ✅ accepted risk (documented in PLAN.md)
- [ ] **S5 (Medium)** — Media persistence: Render free tier → use `MEDIA_DRIVER=cloudinary` once keys set
- [ ] **S7 (Low)** — `APP_DEBUG=false` in render.yaml ✅; verify it (ENV check post-deploy)
- [ ] **S8 (Low)** — `FRONTEND_URLS` must be set to exact Vercel origin post-deploy

## How to resume

Tell Claude: **"Winky dinky"** (resume phrase, defined in CLAUDE.md) The root `CLAUDE.md` auto-loads this instruction at session start.

## Session log

- **2026-12-12** — PR #9 merged; live video upload >24 MB verified by owner. Direct browser → Cloudinary uploads built on dev (sign/register endpoints, 10 MB images / 100 MB videos), real-Cloudinary check passed.

- **2026-12-12** — Collaborator added + reviewer requested on PR #7 (YOLO ready). Outage root cause: **Supabase free project paused after 7 days of inactivity** → API hung on DB calls. Owner restored it; API back without a redeploy (/up 200 0.12 s, /api/projects 200 1.28 s, login bad creds 422, auth/me bad token 401 0.69 s). PR #7 merged + deployed; /auth/me 1.35 s → 0.41 s. Consider a weekly DB-touching ping to stop future pauses.

- **2026-12-11** — Owner opened issue #6 + PR #7 (admin speed fix); not merged, no reviewer (no collaborator yet). Found the live Render API down (503 / timeouts); Vercel OK. Diagnosis pending owner's Render/Supabase dashboard check.

- **2026-09-28** — Phase 0 complete: reviewed both `frontend/` and `backend/` folders; confirmed Supabase Postgres + in-memory SQLite tests; security scan identified S1–S8; baseline QA all green; wrote `docs/PLAN.md` and root `CLAUDE.md`.
- **2026-09-28** — Phase 1 complete: monorepo merge done (both histories preserved, 36 commits), root CI workflows added, docker-compose moved to root, Laravel scaffolding removed, security S2/S4/S6 applied, render.yaml Blueprint added, QA all green, Phase 1 documentation and unified deployment runbook created. Ready for push to GitHub and Phases 4–5 deployment.
- **2026-09-28** — Phase 4 in progress: Cloudinary account + Render Blueprint created by owner. First Render build failed (composer missing in runtime stage, exit 127). Fixed in f34bd18 along with 3 latent boot bugs (libpq, busybox mkdir, missing resources/views). Owner to push and redeploy.
- **2026-09-28** — Render LIVE at https://portfolio-api-podn.onrender.com (manual deploy). /up, /api/projects, /api/visitors/count OK against Supabase. Auto-deploy blocked: GitHub Actions not running ("account is locked due to a billing issue") so checksPass never fires — owner to fix billing or switch render.yaml to autoDeployTrigger: commit. Next: APP_URL on Render, Vercel import (root=frontend, VITE_API_URL=https://portfolio-api-podn.onrender.com/api), then FRONTEND_URLS.
- **2026-09-28** — S1 closed: owner enabled RLS on all public tables; live API re-tested (projects, hobbies, resume, visitors, login 422 on bad creds) — all OK.
- **2026-09-29** — Frontend deployed to Vercel (old Vercel project deleted; env `VITE_API_URL` fixed after build skipped by ignoreCommand). CORS wired. Render auto-deploy → On Commit. Added public-response caching (+5 tests, 39 pass / 188 assertions).
- **2026-09-30** — PR #5 (JSON-LD) merged. Admin slowness diagnosed (3 round trips per query) and fixed on dev (9109c56, PR pending). Owner decisions: uploads 10 MB images / 100 MB videos via direct Cloudinary upload; 3-in-1 portfolio with fully separate content per field and path-prefix URLs.
- **2026-09-30** — SEO PR #3 merged; GitHub achievements workflow agreed (owner handles GitHub).
- **2026-09-30** — Media features + auto-migrate live; local uploads switched to Cloudinary; shared cache version; media:prune; first PR (#1) merged; releases now go through PRs.
