<?php

namespace App\Admin;

use App\Models;

/**
 * Config-driven Admin CRUD. Field types: text, textarea, html (purified), int, money (₹ → paise), decimal, bool,
 * select, date, datetime, json, lines (one per line → array), tags (comma list → array), image, file.
 * 'create_only' fields are frozen after creation (e.g. tax rates — change by adding a new effective-dated row).
 */
class Resources
{
    public static function get(string $key): array
    {
        $all = self::all();
        abort_unless(isset($all[$key]), 404);

        return $all[$key] + ['key' => $key];
    }

    public static function all(): array
    {
        $industries = fn () => Models\Industry::orderBy('name')->pluck('name', 'id')->all();
        $plans = fn () => Models\SubscriptionPlan::orderBy('sort_order')->pluck('name', 'id')->all();
        $taxCodes = fn () => Models\TaxCategory::select('code')->distinct()->pluck('code', 'code')->all();
        $itemTypes = ['subscription_new' => 'New subscription', 'subscription_renewal' => 'Renewal', 'additional_qr' => 'Additional QR', 'ai_package' => 'AI package', 'whatsapp_package' => 'WhatsApp package', 'acrylic_stand' => 'Acrylic stand', 'extension' => 'Paid extension', 'shipping' => 'Shipping'];

        return [
            'industries' => ['label' => 'Industries', 'model' => Models\Industry::class, 'permission' => 'cms.manage', 'columns' => ['name', 'slug', 'category', 'is_active'], 'order' => 'sort_order', 'fields' => [
                'name' => ['text', 'Name', 'required|max:120'], 'slug' => ['text', 'Slug', 'required|alpha_dash|max:120|unique:industries,slug,{id}'],
                'category' => ['text', 'Category', 'nullable|max:100'], 'icon' => ['text', 'Icon (emoji or name)', 'nullable|max:60'],
                'description' => ['textarea', 'Short description', 'nullable|max:1000'], 'page_content' => ['html', 'Industry page content', 'nullable'],
                'default_products' => ['lines', 'Default products (one per line)', 'nullable'], 'default_services' => ['lines', 'Default services (one per line)', 'nullable'],
                'ai_context' => ['textarea', 'Industry-specific AI context', 'nullable|max:2000'], 'is_active' => ['bool', 'Active', ''], 'sort_order' => ['int', 'Sort order', 'integer'],
            ]],
            'question_templates' => ['label' => 'Question templates', 'model' => Models\QuestionTemplate::class, 'permission' => 'cms.manage', 'deletable' => true, 'columns' => ['name', 'industry_id', 'category', 'version', 'language', 'is_default', 'is_active'], 'fields' => [
                'name' => ['text', 'Name', 'required|max:120'], 'industry_id' => ['select', 'Industry (blank = any industry)', 'nullable|exists:industries,id', $industries],
                'category' => ['text', 'Business category (optional; matches the business category, industry category or industry name)', 'nullable|max:100'],
                'services' => ['lines', 'Services / products (optional, one per line; used when the business offers at least one of them)', 'nullable|max:5000'],
                'version' => ['int', 'Version (bump on change; existing customer questionnaires are never altered)', 'required|integer|min:1'],
                'language' => ['select', 'Language', 'required', config('apollo.supported_languages')],
                'questions' => ['json', 'Questions JSON [{question,type,options,required,allow_other,show_for}]', 'required'],
                'is_default' => ['bool', 'Default template — applied automatically to new questionnaires of matching businesses (one per industry / category / services / language)', ''],
                'is_active' => ['bool', 'Active', ''],
            ]],
            'plans' => ['label' => 'Subscription plans', 'model' => Models\SubscriptionPlan::class, 'permission' => 'plans.manage', 'columns' => ['name', 'code', 'kind', 'regular_price', 'offer_price', 'duration', 'ai_allowance', 'whatsapp_messages', 'is_active'], 'order' => 'sort_order', 'fields' => [
                'code' => ['text', 'Code', 'required|alpha_dash|max:40|unique:subscription_plans,code,{id}', null, 'create_only'], 'name' => ['text', 'Name', 'required|max:120'],
                'description' => ['textarea', 'Description', 'nullable|max:1000'], 'kind' => ['select', 'Kind', 'required|in:standard,additional_qr', ['standard' => 'Standard', 'additional_qr' => 'Additional QR']],
                'regular_price' => ['money', 'Regular price (₹, GST-inclusive)', 'required'], 'offer_price' => ['money', 'Offer price (₹)', 'nullable'],
                'tax_category_code' => ['select', 'Tax category', 'required', $taxCodes], 'price_includes_gst' => ['bool', 'Price includes GST', ''],
                'duration' => ['int', 'Duration', 'required|integer|min:1'], 'duration_unit' => ['select', 'Duration unit', 'required|in:day,month,year', ['day' => 'Days', 'month' => 'Months', 'year' => 'Years']],
                'qr_allowance' => ['int', 'QR allowance', 'required|integer|min:1'], 'profile_allowance' => ['int', 'Business profile allowance', 'required|integer|min:1'],
                'ai_allowance' => ['int', 'AI generations per term', 'required|integer|min:0'], 'question_generation_allowance' => ['int', 'AI question generations', 'required|integer|min:0'],
                'regeneration_allowance' => ['int', 'Regenerations per feedback session', 'required|integer|min:0'],
                'whatsapp_messages' => ['int', 'WhatsApp messages included (added to the customer when the plan is paid; 0 = none)', 'required|integer|min:0|max:10000000'],
                'usage_reset' => ['select', 'AI usage reset', 'required|in:term,monthly', ['term' => 'Per term', 'monthly' => 'Monthly']],
                'features' => ['lines', 'Features (one per line)', 'nullable'], 'auto_renew_eligible' => ['bool', 'Auto-renew eligible', ''],
                'reseller_eligible' => ['bool', 'Reseller eligible', ''], 'is_featured' => ['bool', 'Featured', ''], 'is_active' => ['bool', 'Active', ''], 'is_public' => ['bool', 'Public', ''],
                'offer_starts_at' => ['datetime', 'Offer starts', 'nullable|date'], 'offer_ends_at' => ['datetime', 'Offer ends', 'nullable|date'],
                'offer_customer_limit' => ['int', 'Offer customer limit (blank = unlimited)', 'nullable|integer|min:1'],
                'razorpay_plan_id' => ['text', 'Razorpay plan ID (for auto-renew)', 'nullable|max:60'], 'sort_order' => ['int', 'Sort order', 'integer'],
            ]],
            'ai_packages' => ['label' => 'AI generation packages', 'model' => Models\AiAllowancePackage::class, 'permission' => 'plans.manage', 'columns' => ['name', 'generations', 'price', 'is_active'], 'fields' => [
                'name' => ['text', 'Name', 'required|max:120'], 'generations' => ['int', 'Generations', 'required|integer|min:1'], 'price' => ['money', 'Price (₹, GST-inclusive)', 'required'],
                'is_active' => ['bool', 'Active', ''], 'reseller_eligible' => ['bool', 'Reseller eligible', ''], 'sort_order' => ['int', 'Sort order', 'integer'],
            ]],
            'whatsapp_packages' => ['label' => 'WhatsApp message packages', 'model' => Models\WhatsappPackage::class, 'permission' => 'plans.manage', 'deletable' => true, 'order' => 'sort_order',
                'delete_blocked' => fn ($row) => $row->isOrdered() ? 'This package has already been ordered, so it cannot be deleted. Switch off “Active” instead.' : null,
                'columns' => ['name', 'messages', 'price', 'validity_days', 'is_active', 'reseller_eligible'], 'fields' => [
                    'name' => ['text', 'Package name', 'required|string|max:120'], 'messages' => ['int', 'Number of WhatsApp messages', 'required|integer|min:1|max:10000000'],
                    'price' => ['money', 'Price (₹, GST-inclusive)', 'required'], 'validity_days' => ['int', 'Validity (days from purchase; 0 = never expires)', 'required|integer|min:0|max:3650'],
                    'description' => ['textarea', 'Description', 'nullable|string|max:1000'], 'is_active' => ['bool', 'Active (businesses can buy it)', ''],
                    'reseller_eligible' => ['bool', 'Resellers can buy it for their customers', ''], 'sort_order' => ['int', 'Sort order', 'required|integer|min:0'],
                ]],
            'tax_categories' => ['label' => 'GST tax categories', 'model' => Models\TaxCategory::class, 'permission' => 'tax.settings', 'columns' => ['code', 'name', 'hsn_sac', 'gst_rate', 'effective_from', 'effective_to', 'is_active'], 'fields' => [
                'code' => ['text', 'Code', 'required|alpha_dash|max:40', null, 'create_only'], 'name' => ['text', 'Name', 'required|max:120'],
                'hsn_sac' => ['text', 'HSN / SAC (CA-confirmed)', 'nullable|max:12', null, 'create_only'], 'gst_rate' => ['decimal', 'GST rate %', 'required|numeric|min:0|max:28', null, 'create_only'],
                'is_inclusive' => ['bool', 'Prices are GST-inclusive', ''], 'effective_from' => ['date', 'Effective from', 'required|date', null, 'create_only'],
                'effective_to' => ['date', 'Effective to', 'nullable|date'], 'is_active' => ['bool', 'Active', ''],
            ]],
            'coupons' => ['label' => 'Coupons & offers', 'model' => Models\Coupon::class, 'permission' => 'plans.manage', 'columns' => ['code', 'type', 'value', 'times_used', 'usage_limit', 'expires_at', 'is_active'], 'fields' => [
                'code' => ['text', 'Code', 'required|alpha_dash|max:40|unique:coupons,code,{id}'], 'type' => ['select', 'Type', 'required|in:percent,fixed', ['percent' => 'Percent', 'fixed' => 'Fixed ₹']],
                'value' => ['decimal', 'Value (% or ₹)', 'required|numeric|min:0'], 'max_discount' => ['money', 'Maximum discount (₹)', 'nullable'], 'min_order' => ['money', 'Minimum order (₹)', 'nullable'],
                'applicable_item_types' => ['tags', 'Applicable item types (comma: '.implode(', ', array_keys($itemTypes)).')', 'nullable'],
                'applicable_plan_ids' => ['tags', 'Applicable plan IDs (comma)', 'nullable'], 'reseller_id' => ['select', 'Reseller-specific', 'nullable|exists:resellers,id', fn () => Models\Reseller::pluck('company_name', 'id')->all()],
                'channel' => ['select', 'Sales channel', 'nullable|in:direct,reseller', ['' => 'Any', 'direct' => 'Direct', 'reseller' => 'Reseller']],
                'starts_at' => ['datetime', 'Starts', 'nullable|date'], 'expires_at' => ['datetime', 'Expires', 'nullable|date'], 'usage_limit' => ['int', 'Total usage limit', 'nullable|integer|min:1'],
                'per_customer_limit' => ['int', 'Per-customer limit', 'required|integer|min:1'], 'new_customers_only' => ['bool', 'New customers only', ''],
                'commission_eligible' => ['bool', 'Commission eligible', ''], 'is_active' => ['bool', 'Active', ''],
            ]],
            'physical_products' => ['label' => 'Acrylic stand product', 'model' => Models\PhysicalProduct::class, 'permission' => 'orders.manage', 'columns' => ['name', 'regular_price', 'offer_price', 'shipping_charge', 'is_available'], 'fields' => [
                'name' => ['text', 'Name', 'required|max:120'], 'slug' => ['text', 'Slug', 'required|alpha_dash|unique:physical_products,slug,{id}'], 'description' => ['textarea', 'Description', 'nullable'],
                'images' => ['lines', 'Image URLs/paths (one per line)', 'nullable'], 'specifications' => ['lines', 'Specifications (one per line)', 'nullable'],
                'regular_price' => ['money', 'Regular price (₹, GST-incl.)', 'required'], 'offer_price' => ['money', 'Offer price (₹)', 'nullable'],
                'manufacturing_cost' => ['money', 'Manufacturing cost (₹)', 'required'], 'packaging_cost' => ['money', 'Packaging cost (₹)', 'required'], 'handling_cost' => ['money', 'Handling cost (₹)', 'required'],
                'tax_category_code' => ['select', 'Tax category (HSN set there)', 'required', $taxCodes], 'shipping_charge' => ['money', 'Delivery charge per order (₹)', 'required'],
                'min_quantity' => ['int', 'Min quantity', 'required|integer|min:1'], 'max_quantity' => ['int', 'Max quantity', 'required|integer|min:1'],
                'is_available' => ['bool', 'Available', ''], 'design_template' => ['text', 'Design template', 'required|max:60'], 'reseller_eligible' => ['bool', 'Reseller eligible', ''],
                'dispatch_estimate' => ['text', 'Dispatch estimate', 'nullable|max:120'],
            ]],
            'commission_rules' => ['label' => 'Commission rules', 'model' => Models\ResellerCommissionRule::class, 'permission' => 'commissions.approve', 'columns' => ['reseller_id', 'item_type', 'plan_id', 'calc_type', 'value', 'is_active', 'approved_at'], 'fields' => [
                'reseller_id' => ['select', 'Reseller (blank = global default)', 'nullable|exists:resellers,id', fn () => Models\Reseller::pluck('company_name', 'id')->all()],
                'item_type' => ['select', 'Applies to', 'required', array_intersect_key($itemTypes, array_flip(['subscription_new', 'subscription_renewal', 'additional_qr', 'ai_package', 'whatsapp_package', 'acrylic_stand']))],
                'plan_id' => ['select', 'Specific plan (optional)', 'nullable|exists:subscription_plans,id', $plans],
                'calc_type' => ['select', 'Type', 'required|in:percent,fixed', ['percent' => 'Percent of taxable value', 'fixed' => 'Fixed ₹ per unit']],
                'value' => ['decimal', 'Value', 'required|numeric|min:0|max:100000'], 'deduct_gateway_fees' => ['bool', 'Deduct gateway fees from basis', ''],
                'is_active' => ['bool', 'Active & approved (activation records your approval)', ''],
            ]],
            'pricing_profiles' => ['label' => 'Reseller pricing profiles', 'model' => Models\ResellerPricingProfile::class, 'permission' => 'resellers.manage', 'columns' => ['name', 'is_active'], 'fields' => [
                'name' => ['text', 'Name', 'required|max:120'], 'description' => ['textarea', 'Description', 'nullable'], 'is_active' => ['bool', 'Active', ''],
            ]],
            'plan_prices' => ['label' => 'Reseller wholesale prices', 'model' => Models\ResellerPlanPrice::class, 'permission' => 'resellers.manage', 'columns' => ['reseller_pricing_profile_id', 'item_type', 'item_id', 'wholesale_price', 'min_quantity', 'effective_from', 'effective_to'], 'fields' => [
                'reseller_pricing_profile_id' => ['select', 'Pricing profile', 'required|exists:reseller_pricing_profiles,id', fn () => Models\ResellerPricingProfile::pluck('name', 'id')->all()],
                'item_type' => ['select', 'Item type', 'required|in:plan,ai_package,whatsapp_package,physical_product', ['plan' => 'Subscription plan', 'ai_package' => 'AI package', 'whatsapp_package' => 'WhatsApp package', 'physical_product' => 'Physical product']],
                'item_id' => ['int', 'Item ID (plan / package / product ID)', 'required|integer'], 'wholesale_price' => ['money', 'Wholesale price (₹, GST-incl.)', 'required'],
                'max_resale_price' => ['money', 'Authorised max resale price (₹)', 'nullable'], 'min_quantity' => ['int', 'Minimum quantity (volume tier)', 'required|integer|min:1'],
                'effective_from' => ['date', 'Effective from', 'required|date'], 'effective_to' => ['date', 'Effective to', 'nullable|date'],
            ]],
            'marketing' => ['label' => 'Marketing materials', 'model' => Models\ResellerMarketingMaterial::class, 'permission' => 'cms.manage', 'deletable' => true, 'columns' => ['title', 'type', 'is_published'], 'fields' => [
                'title' => ['text', 'Title', 'required|max:160'], 'type' => ['select', 'Type', 'required', array_combine($t = ['brochure', 'presentation', 'video', 'demo_link', 'screenshot', 'creative', 'whatsapp_template', 'email_template', 'pitch', 'faq'], array_map('label', $t))],
                'description' => ['textarea', 'Description', 'nullable'], 'file_path' => ['file', 'File', 'nullable|file|max:20480'], 'url' => ['text', 'URL', 'nullable|url'],
                'template_body' => ['textarea', 'Template text (use {{referral_link}}, {{reseller_code}}; no ranking/income guarantees)', 'nullable|max:10000'],
                'industry_id' => ['select', 'Industry', 'nullable|exists:industries,id', $industries], 'is_published' => ['bool', 'Published', ''],
            ]],
            'blogs' => ['label' => 'Blog posts', 'model' => Models\Blog::class, 'permission' => 'cms.manage', 'deletable' => true, 'columns' => ['title', 'status', 'published_at'], 'fields' => [
                'title' => ['text', 'Title', 'required|max:190'], 'slug' => ['text', 'Slug', 'required|alpha_dash|max:190|unique:blogs,slug,{id}'],
                'blog_category_id' => ['select', 'Category', 'nullable|exists:blog_categories,id', fn () => Models\BlogCategory::pluck('name', 'id')->all()],
                'excerpt' => ['textarea', 'Excerpt', 'nullable|max:500'], 'content' => ['html', 'Content', 'required'], 'tags' => ['tags', 'Tags (comma)', 'nullable'],
                'featured_image' => ['image', 'Featured image', 'nullable|image|max:2048'], 'author' => ['text', 'Author', 'nullable|max:120'],
                'seo_title' => ['text', 'SEO title', 'nullable|max:190'], 'meta_description' => ['textarea', 'Meta description', 'nullable|max:300'],
                'canonical_url' => ['text', 'Canonical URL', 'nullable|url'], 'og_image' => ['image', 'Open Graph image', 'nullable|image|max:2048'],
                'status' => ['select', 'Status', 'required|in:draft,scheduled,published,unpublished,archived', ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'published' => 'Published', 'unpublished' => 'Unpublished', 'archived' => 'Archived']],
                'published_at' => ['datetime', 'Publish at', 'nullable|date|required_if:status,scheduled,published'],
            ]],
            'blog_categories' => ['label' => 'Blog categories', 'model' => Models\BlogCategory::class, 'permission' => 'cms.manage', 'deletable' => true, 'columns' => ['name', 'slug'], 'fields' => [
                'name' => ['text', 'Name', 'required|max:120'], 'slug' => ['text', 'Slug', 'required|alpha_dash|unique:blog_categories,slug,{id}'],
            ]],
            'faqs' => ['label' => 'FAQs', 'model' => Models\Faq::class, 'permission' => 'cms.manage', 'deletable' => true, 'columns' => ['question', 'audience', 'is_active'], 'order' => 'sort_order', 'fields' => [
                'question' => ['text', 'Question', 'required|max:255'], 'answer' => ['textarea', 'Answer', 'required|max:5000'],
                'audience' => ['select', 'Audience', 'required|in:general,pricing,reseller', ['general' => 'General', 'pricing' => 'Pricing', 'reseller' => 'Reseller']],
                'sort_order' => ['int', 'Sort order', 'integer'], 'is_active' => ['bool', 'Active', ''],
            ]],
            'testimonials' => ['label' => 'Testimonials (genuine only)', 'model' => Models\Testimonial::class, 'permission' => 'cms.manage', 'deletable' => true, 'columns' => ['name', 'business', 'is_verified', 'is_active'], 'fields' => [
                'name' => ['text', 'Customer name', 'required|max:120'], 'business' => ['text', 'Business', 'nullable|max:160'], 'quote' => ['textarea', 'Quote (with customer consent)', 'required|max:1000'],
                'is_verified' => ['bool', 'I confirm this is a genuine testimonial given with consent', ''], 'is_active' => ['bool', 'Active', ''],
            ]],
            'policy_pages' => ['label' => 'Policy pages (create)', 'model' => Models\PolicyPage::class, 'permission' => 'cms.manage', 'columns' => ['title', 'slug', 'is_published'], 'fields' => [
                'title' => ['text', 'Title', 'required|max:190'], 'slug' => ['text', 'Slug', 'required|alpha_dash|unique:policy_pages,slug,{id}'], 'is_published' => ['bool', 'Published', ''], 'show_in_footer' => ['bool', 'Show in footer', ''],
            ]],
            'notification_templates' => ['label' => 'Notification templates', 'model' => Models\NotificationTemplate::class, 'permission' => 'cms.manage', 'columns' => ['key', 'audience', 'subject', 'is_active'], 'fields' => [
                'key' => ['text', 'Key', 'required|alpha_dash|max:60|unique:notification_templates,key,{id}', null, 'create_only'],
                'audience' => ['select', 'Audience', 'required|in:customer,reseller,admin', ['customer' => 'Customer', 'reseller' => 'Reseller', 'admin' => 'Admin']],
                'subject' => ['text', 'Subject ({{variables}} allowed)', 'required|max:190'], 'body' => ['textarea', 'Body ({{variables}} allowed; blank line = new paragraph)', 'required|max:10000'],
                'channels' => ['tags', 'Channels (mail, database)', 'required'], 'is_active' => ['bool', 'Active', ''],
            ]],
            'expense_categories' => ['label' => 'Expense categories', 'model' => Models\ExpenseCategory::class, 'permission' => 'finance.manage', 'columns' => ['name', 'code', 'is_fixed'], 'fields' => [
                'name' => ['text', 'Name', 'required|max:120'], 'code' => ['text', 'Code', 'required|alpha_dash|unique:expense_categories,code,{id}'], 'is_fixed' => ['bool', 'Fixed operating cost', ''],
            ]],
            'expenses' => ['label' => 'Expenses', 'model' => Models\Expense::class, 'permission' => 'finance.manage', 'columns' => ['expense_date', 'vendor', 'expense_category_id', 'taxable_amount', 'total_amount', 'itc_status'], 'order' => 'expense_date', 'fields' => [
                'expense_date' => ['date', 'Date', 'required|date'], 'vendor' => ['text', 'Vendor', 'required|max:160'], 'vendor_gstin' => ['text', 'Vendor GSTIN', 'nullable|size:15'],
                'expense_category_id' => ['select', 'Category', 'required|exists:expense_categories,id', fn () => Models\ExpenseCategory::pluck('name', 'id')->all()],
                'invoice_number' => ['text', 'Vendor invoice number', 'nullable|max:60'], 'description' => ['text', 'Description', 'nullable|max:255'],
                'taxable_amount' => ['money', 'Taxable value (₹)', 'required'], 'gst_rate' => ['decimal', 'GST rate %', 'required|numeric|min:0|max:28'],
                'cgst_amount' => ['money', 'CGST (₹)', 'nullable'], 'sgst_amount' => ['money', 'SGST/UTGST (₹)', 'nullable'], 'igst_amount' => ['money', 'IGST (₹)', 'nullable'],
                'total_amount' => ['money', 'Total (₹)', 'required'], 'payment_status' => ['select', 'Payment status', 'required', ['paid' => 'Paid', 'unpaid' => 'Unpaid']],
                'payment_method' => ['text', 'Payment method', 'nullable|max:30'], 'attachment_path' => ['file', 'Attachment', 'nullable|file|max:10240'],
                'itc_eligible' => ['bool', 'ITC eligible (CA to confirm)', ''], 'itc_status' => ['select', 'ITC status', 'required', ['not_claimed' => 'Not claimed', 'claimed' => 'Claimed', 'ineligible' => 'Ineligible']],
                'notes' => ['textarea', 'Notes', 'nullable'],
            ]],
        ];
    }
}
