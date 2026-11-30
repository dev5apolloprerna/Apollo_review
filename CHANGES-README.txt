APOLLO REVIEW — FIX: "Choose a valid option." + DELETE CUSTOMER / BUSINESS PROFILE
====================================================================================

HOW TO INSTALL (cPanel)
-----------------------
1. Back up the site files and the database.
2. Upload the zip to the project root (the folder that contains "app", "routes", "artisan")
   and extract it there. Allow it to overwrite the existing files.
3. Run in cPanel Terminal (or SSH), from the project root:
       php artisan migrate --force
       php artisan optimize:clear
4. If LiteSpeed Cache / Cloudflare is on, purge its cache once (cPanel -> LiteSpeed Web Cache Manager -> Flush All).
5. Test: open a QR link, rate it, answer the questions, press "Submit Review" / "Submit Feedback".

PART 1 — "Choose a valid option." ON THE QR REVIEW PAGE
-------------------------------------------------------
Cause: the server compared each answer to the question's options with an exact, case- and
space-sensitive match. The answer was rejected when it did not match exactly, for example:
  - options with stray spaces, non-breaking or invisible characters (common with AI-generated
    or copy-pasted options; Laravel trims the incoming answer but not the stored option);
  - a stale copy of the page (browser / LiteSpeed cache) with old options after the
    questionnaire was changed;
  - "Other" picked without typing anything.
Each retry sent the same answer, so the error came back every time and the customer was stuck.

Changes:
  app/Services/PublicReviewService.php
    - Options are matched ignoring case, extra or non-breaking spaces and invisible characters,
      and the owner's exact option is saved.
    - An unrecognised answer is saved as "Other" with the text the customer sent, instead of
      blocking them. It is also written to storage/logs/laravel.log as
      "QR review: answer did not match any option".
    - "Other" without text is accepted.
    - Submitting the same feedback twice (double tap, or a retry after a slow network) no
      longer gives an error.
    - Only a missing required answer can still stop the customer, and the message now names
      the question.
  app/Http/Controllers/Public/PublicQrController.php
    - The QR page is sent with no-cache headers, so browsers and LiteSpeed don't serve an old copy.
    - Deleted profiles: their old printed QR codes show a "not collecting feedback" page.
  resources/views/qr/show.blade.php
    - If the server rejects an answer, the page opens that question with the message, instead
      of showing an error under the final buttons.
    - Duplicate option texts no longer break the buttons (options are keyed by position).

PART 2 — DELETE A BUSINESS PROFILE / DELETE A CUSTOMER
------------------------------------------------------
Business owner panel -> Business profiles -> "Delete" (type the business name to confirm).
Admin -> Customers -> open a customer:
   - "Delete" next to each business profile (reason required)
   - "Delete this customer" at the bottom of the page (reason + type the business name)

What a delete does:
  - Business profile: it is hidden everywhere (soft delete) and its QR campaigns are archived,
    so they stop collecting feedback. Its QR link name is freed for reuse. Feedback history,
    invoices and payments are kept.
  - Customer: all of its profiles are deleted as above, the users can no longer log in, their
    email is released so they can register again, and API keys are revoked. The account status
    becomes "deleted" and it no longer appears in the customer list (choose "Deleted" in the
    status filter to see it). Orders, invoices, payments and reseller commissions are kept,
    because GST records must be retained.
  - Every delete is recorded in the Audit log.

Files:
  database/migrations/2026_11_30_000001_add_deleted_at_to_business_profiles_table.php  (NEW)
  app/Services/BusinessDeletionService.php                                            (NEW)
  app/Models/BusinessProfile.php           (soft delete)
  app/Models/ReviewCampaign.php            (still shows a deleted profile's name in history)
  app/Http/Controllers/Customer/BusinessProfileController.php   (destroy)
  app/Http/Controllers/Admin/CustomerController.php             (destroy, destroyProfile; list hides deleted)
  routes/customer.php, routes/admin.php
  resources/views/customer/profiles/index.blade.php
  resources/views/admin/customers/show.blade.php
  tests/Feature/DeleteAndAnswerToleranceTest.php                (NEW, run: php artisan test)
