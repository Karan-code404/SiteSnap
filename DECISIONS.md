# Architectural Decisions & Scope (`DECISIONS.md`)

This document records the core engineering choices, edge-case handling, and intentional scope boundaries for **SiteSnap**.

---

## Key Architectural Choices

### 1. Two-Step Gemini Pipeline (Search Grounding -> Strict JSON Reconciliation)
Combining live Google Search Grounding (`tools: [{"google_search": {}}]`) with strict `responseMimeType: application/json` in a single Gemini call can degrade tool reliability or produce inconsistent JSON. SiteSnap splits analysis into two explicit steps in `App\Services\GeminiService`:
- **Step A (Web Search Grounding)**: Runs Gemini with `google_search` enabled to discover public business listings, duplicate business matches in the same city, and external citations.
- **Step B (Fact Reconciliation & Conflict Detection)**: Feeds all gathered sources—owner notes, extracted PDFs/price lists, scraped web text, owner manual fallback text, and Step A search results—into a strict `application/json` call governed by the Golden Rule prompt.
- **PHP-Level Grounding Guardrails**: When generating or regenerating website sections (`generateWebsiteSections` and `regenerateSection`), PHP normalization cross-checks `contact` fields and `services` items against `businesses.verified_data` so even an unexpected model output cannot introduce unverified phone numbers, emails, addresses, hours, or prices.

### 2. Hybrid MySQL Schema (`businesses` JSON + Normalized Child Tables)
- **`businesses`**: Stores top-level workflow state (`status`: `draft`, `needs_clarification`, `ready`, `published`), `slug`, `is_published`, and flexible JSON columns (`raw_inputs`, `verified_data`, `conflicts`) that naturally accommodate varying source payloads and conflict structures without rigid schema migrations for every field.
- **`business_assets` & `website_sections`**: Normalized child tables with `cascadeOnDelete` foreign keys allow independent file extraction storage (`extracted_text`), ordered rendering (`sort_order` 1–5), single-section manual editing, and single-section AI regeneration without rewriting the entire business blob.

### 3. Laravel Blade + Custom CSS (No Build Step Required)
Using server-rendered Blade templates paired with a single clean stylesheet (`public/css/app.css`) eliminates frontend bundler friction in local setup, keeps the UI predictable and crisp (Left-Sidebar Sky Blue & White editorial theme), and lets `/businesses/{business}/editor` and `/site/{slug}` share the exact same `resources/views/site/partials/template.blade.php` partial.

---

## Edge Cases Handled

1. **Multiple Businesses Sharing the Same Name**
   Step A explicitly checks for distinct businesses with the same name in the submitted city. When detected, `possible_matches` is populated and Step 3 (`verify.blade.php`) renders radio cards so the owner selects the right business before website generation.
2. **Conflicting Facts Across Sources**
   When two sources disagree (for example, one phone number in an uploaded PDF and another from web search or notes), the field is held as `null` in `verified_facts` and surfaced in `conflicts` with labeled source badges (`From PDF`, `From Notes`, `From Web Search`) plus an *"Other / Enter manually"* override.
3. **Blocked Social Sites (Instagram, Facebook, Bot Walls)**
   `LinkScraperService` uses a 10-second timeout, checks failed HTTP statuses (`403`, `429`, etc.), login-wall phrases (`"Log in to Instagram"`, `"Log in or sign up"`, etc.), and empty JS shells without throwing unhandled exceptions. Blocked URLs show an inline manual-paste fallback form (`POST /businesses/{business}/manual-fallback`) whose saved text is preserved across re-extractions and passed to Step B.
4. **Missing Information & Graceful Omission**
   Important missing details are asked once in Step 3 (*"Leave blank if you don't want this shown — we never invent facts"*). Any field left `null`, empty, or without uploaded photos/services is cleanly omitted from `template.blade.php` on both the preview and `/site/{slug}`.
5. **Scanned / Corrupted PDFs & API Errors**
   `FileExtractionService` catches parser errors and flags PDFs with no selectable text instead of crashing. `GeminiService` catches missing API keys, HTTP `401`/`403`/`429`, timeouts, and malformed JSON, flashing clear user-facing errors.

---

## What Was Cut (48-Hour Scope)

- User authentication / multi-tenant accounts and role permissions
- OCR for scanned image-only PDFs and image-based price lists (currently flagged cleanly)
- Custom domain CNAME mapping and SSL provisioning
- Multiple website themes / color pickers
- Background queue workers (`jobs`) for asynchronous link scraping and AI calls

---

## What's Next

- **Async Queue Pipeline**: Move scraping, PDF extraction, and Gemini calls onto Laravel Queue jobs with progress polling.
- **Vision OCR**: Send scanned PDFs and image menus to Gemini multimodal endpoints to extract structured price tables.
- **Drag-and-Drop Section Ordering**: Interactive `sort_order` reordering and section visibility toggles in the editor.
- **Custom Domains & SEO**: Per-site OpenGraph/meta description tags, sitemaps, and custom domain routing.
