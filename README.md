# Md. Imtiaz — portfolio

A single-page portfolio for Md. Imtiaz, a full-stack Laravel / Vue developer. It is built with Vue 3 and Vite, with hand-written CSS and no UI framework, template, or page builder. The visual direction is a premium white-and-blue editorial system: Instrument Serif display type, Manrope body copy, cobalt accents, and a portrait-led hero.

The two case studies are real projects:

- **Lumen Store** — Laravel 12 API + Vue 3 storefront with OTP authentication, cart, wishlist, checkout, and demo payment.
- **PhD Research Tracker** — Laravel 12 API + Vue 3 client with role-scoped visibility between supervisors and researchers.

## Run locally

```bash
npm install
npm run dev
```

Vite prints a local URL, normally `http://localhost:5173`.

Production build:

```bash
npm run build
npm run preview
```

## Structure

```text
src/
  App.vue                  page composition and reveal observer
  data/content.js          all editable copy, projects, stack, notes, profile
  style.css                design tokens, layout, components, responsive rules
  components/
    SiteHeader.vue         fixed navigation + mobile menu
    HeroSection.vue        opening statement, portrait and hero stats
    MarqueeStrip.vue        moving technology strip
    WorkSection.vue        selected work and case-study triggers
    ProjectVisual.vue      CSS/HTML product mockups
    StackSection.vue       stack rows and code card
    NotesSection.vue       expandable field notes
    AboutSection.vue       bio, profile card, timeline
    ContactSection.vue     direct links and mailto enquiry form
    SiteFooter.vue         footer and Dhaka clock
    CaseStudyModal.vue     accessible case-study dialog
public/
  imtiaz-portrait.png      source portrait
  imtiaz-portrait.webp     optimised portrait used by the page
  imtiaz-portrait.jpg      social preview image
  work/                    project screenshots used by the visuals
  favicon.svg
```

## Where to edit content

Most copy lives in `src/data/content.js`:

- `profile` — name, initials, photo path, role, location, email, GitHub, LinkedIn, availability.
- `stats` — the three numbers at the bottom of the hero.
- `projects` — case-study cards, metrics, stack, links, and narrative.
- `stackGroups` — the Backend / Frontend / Quality rows.
- `notes` — the expandable field notes.
- `principles` and `timeline` — the About section.
- `codeSample` — the PHP snippet in the stack section.

Design tokens (colour, type, spacing, easing) are at the top of `src/style.css` under `:root`.

Project screenshots are in `public/work/`. Replace them with new screenshots at the same paths to refresh the mockups.

## What is still placeholder

The following are intelligent placeholders and should be replaced with real details before publishing:

- LinkedIn: `https://www.linkedin.com/in/mdimtiaz`.
- Some timeline entries and metrics are illustrative.
- The contact form opens the visitor's email client. It does not post to a backend.
- No CV file is linked yet.

## Information needed from the owner

To make this a final, personal portfolio, send:

1. **Identity** — full name, preferred display name, initials, professional title, city/country, timezone.
2. **Contact** — real email, phone (optional), GitHub URL, LinkedIn URL, X/Twitter or blog (optional).
3. **Positioning** — one-line pitch, 2–3 sentence bio, availability status (full-time / freelance / open to contract), and the roles you want.
4. **Photo or brand** — a headshot or preferred initials/logo. The current build uses `public/imtiaz-portrait.webp`.
5. **CV** — a PDF to link from the header and hero.
6. **Experience** — companies, roles, dates, one measurable outcome per role.
7. **Education** — degree, institution, year, thesis or notable coursework (optional).
8. **Projects** — for each project: name, one-line summary, problem, what you built, stack, your role, live URL, repository URL, and 1–3 metrics.
9. **Testimonials** — 1–2 short quotes with name, role, and company (optional).
10. **Domain** — where it will be deployed, so canonical URLs and `og:image` can be absolute.

Anything not supplied stays as the current placeholder and is clearly listed above.

## Deploy

The output is a static bundle in `dist/`. It works on Netlify, Vercel, Cloudflare Pages, GitHub Pages, or any static host.

For GitHub Pages, set the Vite `base` option to the repository path, then deploy `dist/`.

## Accessibility and behaviour

- Skip link and visible focus styles.
- Keyboard-operable menu and case-study dialog (`Escape` closes both).
- `aria-expanded`, `aria-controls`, `aria-modal`, and labelled dialog.
- `prefers-reduced-motion` disables the reveal and marquee animation.
- Images use `loading="lazy"` and `decoding="async"`.
- The layout is checked at 320, 390, 768, and 1440 px; no horizontal scroll.
