# ADR-0008: E-commerce store as Phase 7, after deployment (Phase 6)

- Status: Proposed (2026-11-22, by Hany Hassan / Muse)
- Deciders: Hany Hassan (owner)
- Context: `docs/ROADMAP.md` Phases 0–5 ✅, Phase 6 ⬜ (VPS deployment,
  not started). The owner asked for an e-commerce store inside
  `tiqnia-website` plus a security review (2026-11-22).

## Decision

1. The store is **Phase 7**, built only after the Phase 6 deployment
   gate passes and the owner approves it. No store code goes live
   before the site itself is live with valid SSL and 0 redirect loops.
2. **Phase 7a (v1): catalogue + cart + order request**, cash on
   delivery / WhatsApp confirmation, guest checkout by phone.
   No customer accounts, no online card payment in v1.
   The store is fully managed from the Filament admin panel inside
   this project: products, prices, stock and orders. No direct
   link to any other project in v1.
   Stock is added/updated manually in the panel, plus one-click
   Excel import (with a review report before saving) and Excel
   export of the current stock.
3. **Phase 7b: online payment** via an external gateway hosted
   page/redirect, decided and contracted separately. The site never
   stores card numbers, CVV, or gateway secrets.
4. **Phase 7c (future, optional): quantities-only sync** with
   TechZone-POS — quantities only, not invoices, not customer data.
   Only after 7a is stable and only by a separate owner decision.
5. Store data lives in the same Laravel + SQLite stack (ADR-0001,
   ADR-0002). No new database engine, no new framework, no GitHub
   Actions (ADR-0006 still applies).
6. Prices are always re-computed server-side from the products
   table. Stock is decremented inside a DB transaction at order
   confirmation. Every new store model gets a default-deny Policy
   + Pest tests.

## Consequences

- Positive: fastest safe launch; v1 reuses the proven contact-form
  anti-spam pattern (Phase 4); payment risk stays with the gateway;
  Excel import/export lets the owner reuse the inventory file he
  already has, without any live coupling between systems.
- Negative: v1 cannot take online payments; stock is maintained
  manually in Filament + Excel until 7c.
- Risks: SQLite concurrency on the last item (mitigated by
  transactions + re-check at confirmation); customer PII extends
  the PDPL scope (privacy page must be updated before launch).

## Alternatives considered

- Online payment in v1: rejected — needs a gateway decision,
  contract and testing that would block the whole store.
- Separate shop system (e.g. WooCommerce/Shopify): rejected —
  the owner wants one site, one admin (Filament), one deployment.
- Customer accounts in v1: rejected — guest checkout by phone
  is enough for Tahta/Sohag COD orders; accounts can be added later.
