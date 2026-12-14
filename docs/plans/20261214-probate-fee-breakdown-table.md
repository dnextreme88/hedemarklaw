# Probate calculator — "How the fees are calculated" bracket table and a two-panel layout

## Context

The `/pricing/probate/` calculator showed three totals only: the statutory attorney fee, the
executor fee and the total. The totals showed only after the visitor typed a value. The client
wanted the layout of copenbarger.com/probate-calculator:

- A centered input, with the label above it.
- Two panels below the input: "Total fees" on the left and "How The Fees Are Calculated" on
  the right. The right panel shows each Probate Code §10810 bracket with its rate, the part of
  the estate in that bracket, and the fee for that part.
- The two panels always show. With no value, every figure is $0.

The totals already matched that site, so the fee logic did not change.

## What changed

Theme code only (git). The Elementor page data does not change, so no script runs.

- `assets/ux.js` (`initCalculator()`):
  - `fee( v )` became `split( v )`. It returns the estate amount in each of the 5 brackets.
    `update()` adds up the fee from these amounts, so the table and the attorney fee use one
    calculation.
  - At init, the script wraps `#hp-calc-results` in a new `.hp-calc__grid`. It adds a
    "Total fees" `h3` to the results and removes their `hidden` attribute.
  - The script builds a `.hp-calc__how` panel next to the results. The panel holds a
    `<table class="hp-calc__table">` with a caption, a header row
    (Calculation | Value amount | Fee) and one row per bracket. The row labels come from the
    `brackets` array.
  - `update()` no longer hides the results for an empty or bad value. It shows $0 instead.
- `assets/child.css`:
  - `.hp-calc` has no `max-width`. It fills the content width.
  - `.hp-calc__inputrow` is a centered column. The input field is at most 400px wide.
  - `.hp-calc__grid`: two equal columns from 900px wide, one column below that.
  - The "Total fees" panel uses `--hp-mist`. The table panel uses `--hp-fog`. The total row
    is a white box, as on the reference site.
  - The table has small uppercase column headings, right-aligned figures with `tabular-nums`,
    a bold rate and a bold fee column. Below 480px wide the font is 13px.

`child.css` and `ux.js` are versioned by file time (`functions.php`), so no version change is
necessary.

## Verification

- With no value, and with `abc`: both panels show, and every figure is $0.
- $500,000: 100,000/4,000 · 100,000/3,000 · 300,000/6,000 · 0/0 · 0/0. The attorney fee is
  $13,000.
- $12,500,000: 100,000/4,000 · 100,000/3,000 · 800,000/16,000 · 9,000,000/90,000 ·
  2,500,000/12,500. The attorney fee is $125,500.
- $30,000,000: the last row is $15,000,000/$75,000. The total is $376,000, and the
  "above $25,000,000" note shows.
- At 1440px wide the panels are side by side. At 375px wide they stack, and the page is
  375px wide (no horizontal scroll).
