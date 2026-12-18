# CampusConnect

A college website with two parts:

- **Lost & Found**: students report lost or found items, browse approved reports and claim what is theirs. An administrator reviews every report and claim.
- **Bio-data**: students fill in a form, style it with a live preview, save as many versions as they like and download each one as a PDF.

Built with PHP 8, MySQL 8, Bootstrap 5 and plain JavaScript. Everything it needs is in this folder, so it works offline.

## Set up on XAMPP

1. Put this folder in `C:\xampp\htdocs\campusconnect` (a copy or a directory junction).
2. In `C:\xampp\php\php.ini`, make sure the line `extension=gd` has no `;` in front of it. Photo uploads need it.
3. Create the database. From this folder, in Command Prompt:

   ```
   mysql -u root -p < sql\schema.sql
   ```

   PowerShell does not support `<`. There, use `cmd /c "mysql -u root -p < sql\schema.sql"`.
4. Copy `config\db.local.example.php` to `config\db.local.php` and enter your MySQL username and password. Git ignores this file.
5. Start Apache in the XAMPP control panel and open <http://localhost/campusconnect/>.

If you use a separate MySQL server on port 3306, leave XAMPP's own MySQL stopped. The two cannot share the port.

### Add accounts

Demo accounts and sample records, for a presentation on your own computer:

```
C:\xampp\php\php.exe tools\seed-demo.php
```

| Account | Email | Password |
|---|---|---|
| Student | `asha@campusconnect.test` | `Campus@123` |
| Student | `ravi@campusconnect.test` | `Campus@123` |
| Admin | `admin@campusconnect.test` | `Campus@123` |

A real administrator:

```
C:\xampp\php\php.exe tools\create-admin.php you@college.edu "Your Name"
```

There is no way to become an administrator through the website.

## Where things are

| Path | Contents |
|---|---|
| `*.php` | One file per page or action |
| `admin/` | Pages for administrators |
| `includes/` | Shared code: session, security checks, uploads, validation, page layout |
| `includes/biodata-render.php` | Draws the bio-data for the preview, the saved view and the PDF |
| `config/db.php` | Database connection |
| `sql/schema.sql` | All five tables |
| `tools/` | Command-line scripts, blocked from the web |
| `uploads/` | Photos, saved under random names |
| `assets/` | CSS, JavaScript, fonts, Bootstrap |
| `DESIGN.md` | Colours, type and rules of the visual design |
| `lib/dompdf/` | PDF library |

## How it behaves

- New reports are Pending until an administrator approves them. If a student edits a report, it goes back to Pending.
- A student can claim a Found item once, and not one they reported.
- Approving a claim closes the item and rejects the other pending claims on it.
- Bio-data is private. Only the student who made it can open it; administrators cannot.
- Photos must be JPEG, PNG or WebP, up to 2 MB. They are saved again as new JPEG files, which removes hidden data such as GPS location.

## Known limits

- The PDF fonts cover Latin letters only. Text in Kannada, Hindi and other scripts will not print correctly.
- There is no password reset, email verification or limit on login attempts. Add these before using the site beyond a lab or demonstration.

## If something goes wrong

- **"Database is not configured"**: step 4 is missing.
- **"Database connection failed"**: check the username, password and port in `config\db.local.php`, and that MySQL is running.
- **A page says something went wrong**: the details are in PHP's error log. XAMPP expects the folder `C:\xampp\php\logs` to exist, so create it if it is missing.

## Credits

[Bootstrap](https://getbootstrap.com) (MIT), [Dompdf](https://github.com/dompdf/dompdf) (LGPL 2.1), [Dela Gothic One](https://fonts.google.com/specimen/Dela+Gothic+One) and [Public Sans](https://public-sans.digital.gov) (SIL Open Font License), [DejaVu fonts](https://dejavu-fonts.github.io).
