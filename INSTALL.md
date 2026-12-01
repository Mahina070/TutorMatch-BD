# TutorMatch BD: connect the UI to the database (API step)

## 1. Copy the files
Copy everything in this package into `C:\Projects\tutormatch-bd`, keeping the folders.
Say **yes** to merge folders and replace files. These existing files are replaced:

- `routes/web.php` (now also contains the API routes)
- `resources/views/app.blade.php`
- `public/js/app.js`
- `public/css/style.css`

No new migration is needed. Your database stays as it is.

## 2. Run
    php artisan optimize:clear
    php artisan serve

Open http://127.0.0.1:8000 and press **Ctrl + F5** (hard refresh) so the browser loads the new app.js.
You should see the 6 verified sample tutors, now coming from MySQL.

## 3. Try the whole flow (use TWO browser windows)
The public site and the admin panel share one login session, so open the admin panel in a
private / incognito window, or a second browser.

1. Window A: Register as a **Tutor** (fill in the profile). Dashboard shows "Not submitted".
2. Window A: click **Submit for verification**. Badge becomes "Under review".
3. Window B: http://127.0.0.1:8000/admin/login (admin@tutormatch.bd / Admin@12345) -> **Verification** -> Review -> **Approve**.
4. Window A: go to the dashboard again. Badge is "Verified" and a notice appears. The tutor is now listed on the home page.
5. Window B (or a third): Register as a **Student**, search, press **Send request** on that tutor.
6. Window A: dashboard -> **My applications** -> **Accept**. Window B student: **Applications** tab shows the phone number and **Rate tutor**.
7. Admin -> **Reviews** -> **Publish**. The review now shows on the tutor's profile.

Sample accounts (password `password`): rafiq@example.com (tutor), parent.mirpur@example.com (student).
