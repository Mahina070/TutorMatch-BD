# TutorMatch BD: database + admin package

## 1. Copy the files
Copy everything in this package into `C:\Projects\tutormatch-bd`, keeping the folders.
Windows will ask to merge folders and replace files. Say **yes**. Files that get replaced:
`app/Models/User.php`, `routes/web.php`, `database/seeders/DatabaseSeeder.php`.

## 2. Create the tables and sample data
In the project folder (MySQL must be running in XAMPP):

    php artisan migrate
    php artisan db:seed

To wipe everything and start over any time (development only!):

    php artisan migrate:fresh --seed

## 3. Try it
    php artisan serve

- Public site:  http://127.0.0.1:8000
- Admin panel:  http://127.0.0.1:8000/admin/login
  - Email: admin@tutormatch.bd
  - Password: Admin@12345   (change it: add ADMIN_EMAIL and ADMIN_PASSWORD to .env, then run `php artisan migrate:fresh --seed`)

Sample tutor / parent accounts all use the password `password` (e.g. rafiq@example.com).
