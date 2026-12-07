# Homepage UI Audit — SIRESTEDUH

## Design Language
- **Audited surface:** Public homepage (`resources/views/home.blade.php`)
- **Design sources:** Tailwind CSS 4, Alpine.js, Blade templates
- **Documented decisions:** None documented
- **Governing owners and consumers:** layouts/app.blade.php (public layout), components/chatbot.blade.php
- **Explicit exceptions:** None documented

## Findings

| # | Problem | Evidence | Proposed change | Scope | Confidence |
| --- | --- | --- | --- | --- | --- |
| 1 | Emoji icons as primary visual elements | Sections use emoji (🏕️, 👥, ⭐, 📍, 📱, 📍, 🕒) instead of intentional icon system | Replace emojis with SVG icons from consistent icon library or custom icon set | Home.blade.php lines 87-107, 256-320 | High |
| 2 | Generic card-based layout pattern | Multiple sections use identical card styling: rounded-2xl, border-gray-200/80, shadow-sm, same padding | Differentiate card hierarchy: primary vs secondary content with distinct visual treatment | All card sections (features, stats, testimonials, FAQ, contact) | Medium |
| 3 | Numbered markers (01, 02, 03) in "Cara Pesan" | Lines 235, 241, 247 use large numbered markers that are common AI-generated trait | Replace with more intentional step indicators or timeline design | Lines 234-252 | Medium |

## Improve First

**Finding #1: Emoji icons as primary visual elements**

Emoji icons (🏕️, 👥, ⭐, 📱, etc.) are used throughout the homepage as primary visual elements. This creates a templated, generic appearance that doesn't match a professional tourism website. 

**Why this is highest leverage:**
- Affects multiple sections (features, stats, testimonials, contact)
- Emoji icons don't convey professionalism for a tourism business
- Replacing with intentional SVG icons would immediately elevate the visual quality
- Icons should be consistent in style, weight, and size

**Recommendation:** Replace all emoji icons with a cohesive SVG icon system (e.g., Heroicons, Feather Icons, or custom icons) that matches the brand's aesthetic direction.
