# SEO plan — how people find the portfolio on Google

`Written 2026-12-20 from the owner Q&A. Status 2026-12-24: B + D built on dev (see CHECKPOINT); C already exists as the project case study; A + E are owner tasks.`

## 1. Why a sitemap (PR 6)
- `sitemap.xml` lists the site's page addresses for search engines. The SPA renders pages with JavaScript and navigates with buttons, so Google finds pages more slowly and less reliably by crawling. The sitemap gives it every address directly.
- **Today:** `frontend/public/sitemap.xml` is a fixed file with 10 Developer pages (`/`, about, skills, journey, projects, certifications, resume, hobbies, contact, terminal). It has **no Network/Security/IoT pages and no individual project pages** (`/projects/:slug`). New projects added in the admin never get into it.
- **Search Console** uses the sitemap to report which pages Google has indexed and which it skipped, and why.
- **Why it was held back:** Network/Security/IoT are still almost empty. Indexing near-empty pages can make Google rate them as low-quality, and that first impression can last. Add each field once it has real content.

## 2. GitHub is not enough
- GitHub profile and repo get indexed as GitHub pages, so a name search may show `github.com/Fable07` and not the portfolio.
- A link from the GitHub profile/repo to the portfolio helps Google **discover** and trust the site. Keep it (profile website + repo "About" link).
- It only points to the home page, not to deep pages. Google doesn't build the Vue site from the source code, so projects, About and resume aren't indexed through GitHub.
- In short: **GitHub link** gets Google to the site, the **sitemap** shows every page, and **Search Console** shows what was actually indexed.

## 3. What a sitemap does and doesn't do
- It gets pages **indexed**. It doesn't make them **rank** high.
- Realistic results by search type:

| Search | Chance |
|---|---|
| "Jefferson Caragay" / "… portfolio" | Yes (uncommon name, little competition) |
| "Jefferson Caragay projects" / exact project name | Probably, once project pages are indexed |
| Generic terms ("Vue portfolio", "network projects") | Unlikely |

## 4. Students looking for research references
Google matches the **words on the page** to the search, then ranks the matches by usefulness and trust (links from other sites).
- **A real write-up on each project page** (problem, method, tools, results, lessons) matters most.
- **Specific titles:** "Flood Water-Level Monitoring with ESP32 and LoRa", not "IoT Project 1".
- **Narrow, local or unusual topics** have much less competition.
- **Actual papers go on Google Scholar:** upload to Zenodo, ResearchGate or the school repository and link to the portfolio. Students looking for references mostly use Scholar, and Scholar doesn't index personal portfolios.
- **Links from elsewhere:** GitHub README, LinkedIn posts, school pages.
- Already in place: per-page title + description (@unhead/vue) and JSON-LD (PR #5).
- Ranking usually takes weeks to months after indexing.

## 5. Clients looking for IT services
Clients search for **service + place** ("web developer Bataan", "network installation Pampanga", "IT support near me"). Google shows, in order:
1. **Google Maps listings** (Google Business Profile),
2. **Freelancer/job platforms** (LinkedIn, OnlineJobs.ph, Upwork, Fiverr),
3. **Websites that mention the service and the place.**

To show up:
- **Fill in Location.** It's empty on the live site for all 4 fields. Admin → Profile → Basics; it's shared, so one save updates all fields.
- **Fill in the Availability badge**, e.g. "Open for freelance projects" (also empty now).
- **Each field's About describes the services in clients' words**, with the area served.
- **Google Business Profile** (free; can be a service area with no public address) → Maps results.
- **LinkedIn / OnlineJobs.ph / Upwork profiles** that link to the portfolio.
- **Testimonials** from past clients.
- Optional: **own domain** (e.g. `jscaragay.dev`, ~₱600–1,000/year) instead of `.vercel.app`.

## 6. Proposed work (owner to choose — continue 2026-12-21)
| # | Who | What |
|---|---|---|
| A | Owner | Fill Location + Availability (shared Basics); write each field's About with the services offered + area; fill Roles/Skills per field; hide fields that aren't ready |
| B | Claude | **PR 6 — dynamic sitemap**: built from the DB (every public field's pages + every published project, no drafts, no hidden fields), served at `/sitemap.xml`. It updates by itself when projects are added. Then the owner submits it in Search Console. |
| C | Claude | **Longer project write-ups** in the admin project editor (sections such as Problem / Method / Results) so project pages carry searchable content |
| D | Claude | **Structured data for services**: JSON-LD (Person + ProfessionalService/`areaServed`, `knowsAbout`) per field, alongside the sitemap |
| E | Owner | Google Business Profile; LinkedIn / freelancer profiles linking to the site; papers on Zenodo/ResearchGate → Scholar; optional custom domain |
