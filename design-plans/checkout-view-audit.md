# Checkout View UI Audit — SIRESTEDUH

## Design Language
- **Audited surface:** Public checkout view (`resources/views/public/checkout.blade.php`)
- **Design sources:** Tailwind CSS 4, Alpine.js (legacy), Vanilla JS (current)
- **Documented decisions:** None documented
- **Governing owners and consumers:** layouts/app.blade.php, PageController
- **Explicit exceptions:** None documented

## Context
Checkout view telah mengalami multiple iterations:
1. Original: Alpine.js-based dengan complex state management
2. Rewrite: Vanilla JS dengan simplified flow
3. Recent additions: Family booking (KTP & Surat Nikah), ticket booking

## Findings

| # | Problem | Evidence | Proposed change | Scope | Confidence |
| --- | --- | --- | --- | --- | --- |
| 1 | Inconsistent state management - mixed Alpine.js remnants with Vanilla JS | Line 10: `x-data` attribute still present but unused; JS uses vanilla state object | Remove all Alpine.js directives and `x-data` attribute; rely entirely on Vanilla JS state management | checkout.blade.php lines 10-15, all `x-show`, `x-text`, `@click` directives | High |
| 2 | Hidden section logic not properly documented | Sections 2 & 3 use `hidden` class toggled by JS, but no visual indicator of progression | Add step indicator/progress bar showing current step (1→2→3) | checkout.blade.php, add progress indicator component | Medium |
| 3 | Family booking validation client-side only | KTP/marriage fields validated in JS but no visual feedback until submit | Add inline validation messages when fields are empty/invalid | checkout.blade.php family-booking-section, add error message spans | Medium |

## Improve First

**Finding #1: Inconsistent state management**

The checkout view has remnants of Alpine.js (`x-data`, `x-show`, `x-text`, `@click`) but the JavaScript logic uses vanilla JS with a `state` object. This creates confusion and potential bugs:

**Current issues:**
- `x-data="checkoutPage(...)"` on line 10 but `checkoutPage()` function doesn't exist
- `x-show` directives that won't work without Alpine.js
- Mixed paradigms make maintenance harder

**Why this is highest leverage:**
- Removes dead code (Alpine.js remnants)
- Clarifies the actual implementation (Vanilla JS)
- Prevents confusion for future developers
- Reduces bundle size (no need to load Alpine.js for this page)

**Recommended action:**
1. Remove all Alpine.js directives from checkout.blade.php
2. Replace with vanilla JS equivalents (classList, textContent, addEventListener)
3. Remove `x-data` attribute
4. Test all interactive elements work correctly

---

## Next Steps

Choose which findings to turn into implementation plans:
- [ ] Finding #1: Remove Alpine.js remnants
- [ ] Finding #2: Add step indicator
- [ ] Finding #3: Add inline validation

Or proceed with all findings.
