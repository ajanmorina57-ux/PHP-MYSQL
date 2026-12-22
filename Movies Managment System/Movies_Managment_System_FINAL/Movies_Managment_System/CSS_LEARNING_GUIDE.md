# CSS learning guide: building the Screenroom look

## Current dark cinema theme

The current [stylesheet](cinema.css) uses `--bg`, `--surface`, `--ink`, and `--accent` to share colors across pages. CSS Grid sets up the homepage hero, movie catalogue, booking forms, and admin workspace. Flexbox aligns smaller groups such as navigation links and table actions. At narrow widths, the sidebar moves above the admin content. Wide tables can scroll on intermediate widths. At 540 pixels and below, each row stacks into labeled fields with its action buttons underneath.

The shared PHP templates live in [views/](views/). Use the head and header templates to set up a public page, or the workspace templates for an account page. The forms still send their original POST fields to their original handlers.

### When a page looks completely unstyled

1. Open the browser's **Network** tab, disable caching while DevTools is open, and reload the affected URL.
2. Select the `cinema.css` request. Check the full request URL, response status, and `Content-Type`. A successful fresh request returns HTTP 200 and `text/css`. A cached revalidation can return HTTP 304. A response containing HTML points to a routing issue even if its status is 200.
3. Use **Elements → Computed** to check that the styles took effect. In MMS, the body background is charcoal, the main navigation links have no underline, and the skip link moves into view on keyboard focus.
4. If the CSS loads but one element still looks wrong, compare its actual HTML class with the selector and check which rules the browser applied.

The frame's `aspect-ratio` controls how much space a poster takes. The image's `object-fit` controls what happens inside that space. Use `cover` for uniform catalogue cards and `contain` when the entire poster should stay visible. The [bug report](BUG_FIX_REPORT.md#frontend-stylesheet-regression) explains the URL issue that prevented both rules from applying.

## Earlier Bootstrap styling

The examples below explain the earlier visual pass. They remain useful for comparing CSS techniques across versions.

This guide explains the visual changes in this project using plain CSS and the Bootstrap structure already in the PHP pages. The stylesheet is [`cinema.css`](cinema.css). It does not need a CSS framework beyond the Bootstrap file the project already loads.

## 1. Start with a small color system

Before, Bootstrap defaults and one-off styles were mixed together. For example, the old page used a dark Bootstrap navigation bar, a pale Bootstrap album background, and inline poster dimensions. Colors and spacing were hard to adjust together.

The new stylesheet defines a few named colors once:

```css
:root {
  --cinema-ink: #171513;
  --cinema-paper: #f3efe7;
  --cinema-red: #9e342c;
  --cinema-gold: #c28b4f;
  --cinema-line: #ded8ce;
}
```

Then a component can use a name instead of repeating a color value:

```css
body {
  background: var(--cinema-paper);
  color: var(--cinema-ink);
}

.btn-primary {
  background: var(--cinema-red);
  border-color: var(--cinema-red);
}
```

**Why it helps:** If you want to change the red accent later, edit one variable. The same colors remain consistent across forms, cards, and navigation.

## 2. Scope styles to a page type

The pages have body classes such as `customer-page`, `movie-detail-page`, `auth-page`, and `admin-page`. These let one stylesheet give each page the right layout without accidentally styling every page the same way.

```html
<body class="customer-page">
```

```css
body.customer-page > section {
  background: var(--cinema-ink);
  color: #fffdf8;
}

body.auth-page {
  display: grid;
  place-items: center;
  min-height: 100vh;
}
```

**Why it helps:** A homepage hero can be dark while the admin workspace stays light. You can read the selector as “for the section directly inside a body marked customer-page.”

## 3. Make movie posters consistent

The old page gave every poster a fixed `height="350"` HTML attribute. Different poster shapes could stretch or crop unpredictably. The stylesheet now controls the image shape:

```css
body.customer-page .card > img {
  width: 100%;
  height: 360px;
  object-fit: cover;
  background: #d7d0c6;
}
```

`width: 100%` fills the card width. `height` gives every card a common poster area. `object-fit: cover` fills that area while preserving the original image proportions; it crops extra edges instead of stretching faces.

For a movie detail poster, the whole image should remain visible, so it uses `object-fit: contain` instead.

## 4. Use flexible sizes and spacing

The hero heading uses `clamp()`:

```css
font-size: clamp(2.8rem, 7vw, 5.6rem);
```

This means the text can grow with the viewport (`7vw`) but never gets smaller than `2.8rem` or larger than `5.6rem`. `clamp()` helps a heading fit both a phone and a desktop without needing many separate rules.

The same idea is used for padding:

```css
padding: clamp(4rem, 9vw, 8rem) 1rem;
```

## 5. Add a mobile breakpoint

The admin tables keep their columns and allow horizontal scrolling on a narrow phone. The sidebar can collapse, and the page padding gets smaller:

```css
@media (max-width: 767.98px) {
  body.admin-page #sidebarMenu { min-height: auto; }
  body.admin-page main { padding-inline: 1rem !important; }
  body.admin-page .table-responsive { overflow-x: auto; }
}
```

`@media` applies these rules only when the screen is narrow. Bootstrap's `.table-responsive` wrapper makes a wide table scroll instead of forcing the entire page wider than the phone.

To reproduce this yourself, first make the desktop layout work, then add a breakpoint for the specific part that becomes cramped. Avoid shrinking table text until it is unreadable.

## 6. Make keyboard focus visible

People who navigate by keyboard need to see which link or field is selected. The stylesheet draws a clear outline when the browser reports keyboard focus:

```css
a:focus-visible,
button:focus-visible,
input:focus-visible,
select:focus-visible {
  outline: 3px solid var(--cinema-gold);
  outline-offset: 3px;
}
```

An outline is different from a border: it does not change the element's size or push nearby content around.

## 7. Respect reduced-motion settings

The site uses only small hover transitions. The `prefers-reduced-motion` query turns off smooth scrolling and nearly removes transitions for visitors who ask their device to reduce motion:

```css
@media (prefers-reduced-motion: reduce) {
  html { scroll-behavior: auto; }
  *, *::before, *::after { transition-duration: .01ms !important; }
}
```

This is a simple way to respect a system accessibility setting without adding JavaScript.

## How to practice

1. Change one variable in `:root` and refresh the page.
2. Change the card poster height and compare the consistency of the row.
3. Use your browser's responsive mode to inspect the `767.98px` breakpoint.
4. Tab through links and form fields to see the focus outline.
5. Turn on reduced motion in the operating system or browser and reload.

The CSS source was checked and served by Apache. A browser screenshot review at desktop and mobile sizes remains unverified because the available browser automation could not launch Chromium in this environment.
