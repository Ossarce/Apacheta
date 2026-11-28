# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Climbers in Latin America, starting with Chile, with the goal of growing to other Spanish-speaking countries. They range from beginners to advanced. The main job is planning a day at the rock and then using the information there. Before the trip: where to climb, how to get there (bus, car, bike), which zones and lines a sector has, and at what grades. At the rock: finding lines by their number and grade.

Secondary audiences with their own tasks:
- **Verified members** add and fix sectors, zones and lines.
- **Blog authors** write articles.
- **Moderators** handle reports, revert changes and restore items from the trash.
- **Administrators** manage users, roles, grade catalogs, blog tags and comments.

## Product Purpose

Apacheta documents climbing sectors so that each trip to the rock goes better and the climbing community grows stronger. Climbers are meant to be contributors, not just readers: they add sectors, share beta and write about what they've learned. Success means a growing, accurate and trustworthy catalogue of local sectors, kept up to date by the climbers who visit them.

## Positioning

- **Maintained by its community:** any climber with a verified email can add or correct sectors, zones and lines. Every change is public in the history, and moderators can revert it.
- **Free, in Spanish, local:** it focuses on sectors that big international apps cover badly or not at all.
- **Made by climbers for climbers:** a group of friends who care as much about how it looks as about how useful it is at the rock.
- **More than a topo:** a blog and comments where climbers share beta, experience and advice.

## Operating Context

- **Before the trip:** at home or on the way, browsing the map, filtering sectors by type, access and region, and opening the route in Google Maps.
- **At the rock:** usually on a phone, outdoors, in daylight, sometimes with poor or no signal, matching line numbers and grades to the rock.
- **Grades:** each climber can choose a preferred system (V-scale, Fontainebleau, YDS, Francés), and grades are shown converted to it.
- **Contributing:** forms with a map picker; region is filled in by reverse geocoding.

## Capabilities and Constraints

- **Built:**
  - cluster map and filterable sector list;
  - sector → zone → line (boulder or sport route) hierarchy with unified grades;
  - favorites and comments;
  - community editing with an audit log and revert;
  - reports and moderation with a trash bin;
  - blog with tags and authors who have their own permission;
  - permission-based admin panel;
  - light and dark themes.
- **Stack:** Laravel 12 + Blade monolith, SCSS + vanilla JS with Vite, PostgreSQL 17. Images go to Cloudflare R2; deploy is to a self-managed Ubuntu server via GitHub Actions.
- **Terminology:** the interface says "sectores", never "spots". Routes, models and tables keep `spot`.
- **Planned, undecided:** offline use, likely by downloading sectors for use without signal. The approach is not decided yet.
- **Not built:** following other climbers; climbing logbooks. The tables exist but aren't used.

## Brand Commitments

- **Name:** "Apacheta" (formerly Summit Horns): an Andean cairn, where each traveller adds a stone to mark the way. That is the product: each climber adds a sector, a line or a correction.
- **Voice:** talk like a climber, not like an app: sectores, beta, abridor, línea, proyecto. All copy is in Spanish. See `docs/GUIA_ESTILOS.md` §3.1.
- **Safety disclaimer:** climbing is risky. The information is supplied by the community and is for reference only, and the copy must say so where it matters.

## Evidence on Hand

- **Real copy:** in the home page and Nosotros (`resources/views/public/home.blade.php`, `us.blade.php`), including why the project exists.
- **Brand assets:** logos `public/images/base/logo.svg` and `logo-dark.svg`; site photos in `public/images/base/` and R2.
- **No proof material exists:** no testimonials, user counts, press or partnerships. Do not invent any.

## Product Principles

1. **Useful at the rock first.** If a choice helps planning but hurts use on a phone outdoors, the rock wins.
2. **Contributors, not readers.** Make adding and fixing information easy, and make every change visible and reversible.
3. **Trust through transparency.** Show who changed what. Never present community data as verified fact, and keep the safety disclaimer.
4. **Local and in Spanish.** Serve local sectors and local climbers before chasing global coverage.
5. **Ready to go offline.** Don't make choices that would block sectors working without signal later.

## Accessibility & Inclusion

- Meet WCAG 2.1 AA: text contrast ≥ 4.5:1, already checked in `docs/GUIA_ESTILOS.md`.
- Full keyboard access with visible focus, and respect for `prefers-reduced-motion`.
- Mobile-first: screens are checked at 375, 768, 820, 1280 and 1440px.
- Must stay readable outdoors in bright light.
