# GST & Billing Rules

> Default rates/codes are **placeholders pending CA confirmation**.

- Supplier: Apollo Infotech, Gujarat (state code 24). Company profile is effective-dated; live invoices are blocked in production until marked production-ready with a valid GSTIN.
- Tax categories (effective-dated, with HSN/SAC and rate): saas, additional_qr, ai_allowance, extension, acrylic_stand, shipping, reseller_wholesale, reseller_commission. Rate/HSN/effective date are locked after creation — add a new row to change.
- **Inclusive**: taxable = round(amount × 100 / (100 + rate)); GST = amount − taxable. **Exclusive**: GST = round(taxable × rate / 100). Integer paise, round half up.
- **Intra-state**: CGST = round(GST / 2), SGST = GST − CGST (always reconciles). **Inter-state**: IGST = GST.
- **Place of supply** (never from IP): goods → ship-to state; B2B services → GSTIN state; B2C services → billing state.
- Mixed rates per line; combos split by standalone value so each component keeps its own HSN/rate; coupon discounts allocated proportionally (largest remainder); shipping taxed as the principal supply by default (configurable).
- B2B when a valid GSTIN is present (format + checksum + state match; does not prove active registration).
- **Invoices**: one per paid order; number `PREFIX/FY/000001` (≤16 chars) from an atomic per-series, per-FY sequence; supplier/recipient/payment snapshots; immutable except status, credited amount, PDF path, e-mail time and IRN fields. A4 PDFs, queued e-mail, secure downloads.
- **Credit notes** for refunds, proportional per line, numbered `CN/FY/…`; original invoice marked partially/fully credited.
- **Receipt vouchers** `RV/FY/…` for wallet advances.
- **E-invoicing**: IRN / ack / signed-QR columns and a profile flag exist; an IRP/GSP integration must be added and confirmed by the CA before enabling. A plain PDF is not treated as sufficient when e-invoicing applies.
- Complimentary grants never create orders, invoices or revenue.
- GST return support: GSTR-1-oriented B2B/B2C/B2CL, credit notes, HSN and state summaries; GSTR-3B-oriented output tax and recorded eligible ITC. Not auto-filed; not validated against current portal schemas.
