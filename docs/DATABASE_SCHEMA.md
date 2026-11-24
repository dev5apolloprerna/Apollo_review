# Database Schema

Six migrations in `database/migrations` (MySQL 8; tests run on SQLite). Money columns are signed/unsigned BIGINT **paise**.

| Migration | Tables |
|---|---|
| 000001 identity | settings, roles, permissions, permission_role, admins, business_accounts, users, password_reset_tokens (+ reseller_/admin_ variants), sessions, audit_logs, cache, jobs, failed_jobs, notifications |
| 000002 business & questionnaire | industries, question_templates, business_profiles, business_products_services, review_campaigns, campaign_product_service, questionnaire_versions, questions, feedback_sessions, feedback_answers, review_drafts, review_events |
| 000003 subscription & AI | tax_categories, subscription_plans, subscriptions, subscription_extensions, complimentary_entitlements, payment_mandates, ai_model_rates, ai_prompt_versions, ai_usage_reservations, ai_usage_logs, ai_allowance_packages |
| 000004 reseller | reseller_pricing_profiles, resellers, reseller_users, reseller_customer_assignments, reseller_customer_transfer_logs, reseller_referral_events, reseller_plan_prices, reseller_commission_rules, reseller_payout_profiles, reseller_payout_requests, reseller_commission_transactions, reseller_wallet_transactions, reseller_marketing_materials |
| 000005 commerce & finance | company_tax_profiles, billing_profiles (polymorphic), coupons, orders, order_items, coupon_usages, payments, payment_webhooks, invoice_sequences, invoices, invoice_items, refunds, credit_notes, credit_note_items, receipt_vouchers, gateway_settlements, gateway_settlement_items, expense_categories, expenses, report_exports |
| 000006 physical, CMS & support | physical_products, approved_print_designs, physical_orders, shipments, blog_categories, blogs, pages, policy_pages, policy_versions, policy_acceptances, faqs, testimonials, contact_enquiries, notification_templates, notification_logs, support_tickets, support_ticket_messages |

## Integrity constraints that enforce business rules

- `review_campaigns.public_id` UNIQUE, never updated (model guard) → QR never reassigned.
- `invoices.order_id` UNIQUE → one tax invoice per order; `invoices.number` UNIQUE; `invoice_sequences(series, financial_year)` UNIQUE + row lock.
- `payments.gateway_payment_id` UNIQUE; `payment_webhooks.event_id` UNIQUE → webhook idempotency.
- `reseller_commission_transactions.dedupe_key` UNIQUE (`earn:{order_item}`, `rev:{refund}:{earning}`) → no duplicate commission.
- `reseller_wallet_transactions.idempotency_key` UNIQUE; balance = latest `balance_after` under reseller row lock.
- `ai_usage_reservations.idempotency_key` UNIQUE → duplicate AI requests rejected.
- `credit_notes.refund_id` UNIQUE, `receipt_vouchers.payment_id` UNIQUE, `coupon_usages.order_id` UNIQUE.
- `notification_logs.dedupe_key` UNIQUE → no duplicate notifications.
- `expenses(vendor, invoice_number)` UNIQUE → no duplicate expense recording.

Indexes are declared on status/expiry/date columns used by the scheduler and reports.
