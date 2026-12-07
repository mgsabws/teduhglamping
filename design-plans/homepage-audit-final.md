# Homepage Final Audit — SIRESTEDUH

## Design Language
- **Audited surface:** Public homepage (`resources/views/home.blade.php`)
- **Design sources:** Tailwind CSS 4, Vanilla JS, Blade templates
- **Documented decisions:** None documented
- **Governing owners and consumers:** layouts/app.blade.php, PageController
- **Explicit exceptions:** None documented

## Findings

| # | Problem | Evidence | Proposed change | Scope | Confidence |
| --- | --- | --- | --- | --- | --- |
| 1 | Images may not load (storage path issue) | Gallery uses `asset('storage/' . $image->path)` but images are in `seed/images/` folder | Verify image paths exist and are accessible via HTTP | home.blade.php gallery section | High |
| 2 | Google Maps embed URL is placeholder | Location section has dummy Google Maps URL | Use real Google Maps embed URL for actual location | home.blade.php location section | High |
| 3 | Contact info is placeholder | Email `info@teduh.com` and phone `0812-3456-7890` are fake | Use real contact information or remove | home.blade.php contact section | High |
| 4 | ALL-CAPS eyebrows (generic AI trait) | 9 sections use ALL-CAPS labels like "KENAPA PILIH KAMI?" | Remove ALL-CAPS eyebrows, let headings speak | home.blade.php all sections | Medium |
| 5 | Missing footer | No footer with copyright, links | Add footer component | home.blade.php | Medium |

## Improve First

**Finding #1: Images may not load**

Gallery section tries to load images from `storage/` but the seed images are in `seed/images/` folder. Need to verify:
1. Storage link is created (`php artisan storage:link`)
2. Image paths are correct
3. Images are accessible via HTTP

**Action:** Test image loading and fix paths if needed.
