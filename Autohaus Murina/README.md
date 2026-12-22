# Autohaus Murina

Autohaus Murina is a school project for managing a car dealership. Visitors can
browse and filter the vehicle catalogue. Customers can save favorites and ask
about a vehicle. Administrators manage vehicles, photos, reference data, customer
accounts and inquiries.

## Technologies and installation

The application uses plain PHP 8.2, PDO, MySQL or MariaDB, HTML, CSS and vanilla
JavaScript with Fetch. It runs under Apache in XAMPP and uses phpMyAdmin for
database administration. PHP needs the PDO MySQL, mbstring, GD (JPEG and PNG)
and cURL extensions.

1. Place the project inside the Apache document root and start Apache and MySQL
   in XAMPP.
2. On a new installation, import
   [database/autohaus_murina_v3.sql](database/autohaus_murina_v3.sql) with
   phpMyAdmin. If `autohaus_murina_v3` already contains the project tables, use
   that database directly. Parts 1–3 require no schema migration.
3. The settings in [config/database.php](config/database.php) default to this
   local XAMPP installation. For different settings, configure
   `MURINA_DB_SOCKET`, `MURINA_DB_USER` and `MURINA_DB_PASSWORD` in the
   Apache/PHP environment. The default local root account is for development.
4. Give the Apache user write permission to `storage/photos/`. For this
   Linux XAMPP installation, the Apache user is `daemon`:

   ```sh
   setfacl -m u:daemon:rwx storage/photos
   ```

5. Open [Autohaus Murina on localhost](http://localhost/PHP-MYSQL/PHP-MYSQL/Autohaus%20Murina/).
   Asset and navigation URLs adapt to the Apache project subdirectory.
   Apache needs `mod_rewrite` and `AllowOverride All` for the supplied
   `.htaccess`.

### Set up an administrator

1. Register a separate account using the normal registration form.
2. In phpMyAdmin, select `autohaus_murina_v3` and find that account in `users`
   by its unique email address. Set its `role` to `admin` and leave
   `is_active` set to `1`. Keep the existing `password_hash`.
3. Log in using that account to open the administration dashboard. Do this
   again on a fresh install because the project ships without a permanent
   administrator or shared password.

## Where to start reading the code

| Folder | Responsibility |
| --- | --- |
| `public/` | Catalogue, details, authentication, customer account, favorites, inbox and photo delivery |
| `admin/` | Dashboard, management forms and tables, photo tools, import jobs and dealership inbox |
| `config/` | Database connection and prepared statement helper |
| `includes/` | Shared authorization, validation, reusable layouts, and photo and messaging logic |
| `assets/` | Local styles, fonts, placeholder and JavaScript for page interactions |
| `storage/photos/` | Runtime photo files. Back this up with the database to move a working installation. |

Every protected request starts with [includes/bootstrap.php](includes/bootstrap.php),
which opens the session. The page checks the required role, validates form data,
uses PDO to read or change records, then renders HTML or returns JSON to Fetch.
The header and footer choose between the public layout and the administration
shell. JavaScript handles interactions such as the mobile sidebar, photo gallery
and inbox updates.

## Database and CRUD

| Table or view | What it stores |
| --- | --- |
| `users` | Customer and administrator accounts, password hashes, and active status |
| `brands`, `car_models`, `vehicle_categories` | Manufacturers, their models, and body styles |
| `vehicles` | Inventory and demonstration listings, including price, mileage and availability |
| `vehicle_catalog` | Read-only view joining vehicles with their manufacturer, model and category names |
| `vehicle_images` | Photograph path, order, original file hash and source information |
| `image_import_jobs` | Search terms, attempts and results for demonstration photographs |
| `favorites` | One saved entry per customer and vehicle |
| `inquiries`, `messages` | Conversation subject, vehicle and status, followed by its individual messages |

A manufacturer has many car models. A model belongs to one manufacturer. Each
vehicle uses IDs for its manufacturer, model and body style. The admin vehicle
form narrows the model dropdown after a manufacturer is selected. PHP checks the
same combination on submission, and the database enforces it through a foreign
key. A model's default category can differ from the category on a specific
vehicle.

CRUD means **create, read, update and delete**. In the vehicle module,
administrators add a vehicle, view it in the list or on its detail page, edit
its specifications and availability, or confirm deletion. The admin area also
manages manufacturers, models and categories. User creation takes place through
registration. Administrators can view, edit, activate, deactivate and delete
accounts. Foreign keys block deletion of reference data in use and remove
dependent photo and favorite records when a vehicle is deleted. A conversation
can remain after its vehicle is deleted, with a corresponding notice.

## Authentication and security

- Registration always creates a customer account. PHP hashes passwords with
  `password_hash()` and checks them with `password_verify()`. The database
  enforces unique email addresses.
- Login regenerates the session ID. Protected pages check the current database
  role and active status using the account ID in the session.
- Values are passed to PDO prepared statements. Catalogue sort options map to
  fixed SQL expressions. User-provided text is escaped when rendered in HTML.
- State-changing forms use POST and a CSRF token stored in the session. Deletion
  has a confirmation step. A transaction protects the last active administrator
  during concurrent account changes, and admins cannot delete or deactivate
  their own account.
- Uploaded JPEGs and PNGs are checked for size and validity, then re-encoded as
  JPEGs with random filenames. Apache blocks direct access to private folders.
  `public/photo.php` serves images by database ID.
- Favorites and customer conversations are scoped to the signed-in customer.
  PHP takes message sender IDs and roles from the authenticated account.

## Catalogue and vehicle photos

The homepage has keyword search, body-style shortcuts and featured vehicles.
The main catalogue adds sorting, pagination and filters for manufacturer,
model, category, price range, maximum mileage, production year, fuel,
transmission and inventory type. Public prices use German-style number
formatting. The photos on vehicle detail pages come from the database, and
demonstration listings are clearly marked. The generated showroom hero is
illustrative and separate from vehicle inventory. The included fonts are
self-hosted, with their licences in `assets/fonts/`.

Open **Administration → Vehicles → Photographs** to manage files. Each request
accepts up to five JPEG or PNG files, each up to 6 MiB and 25 megapixels, with
a maximum of 30 photos for a vehicle. PHP's `post_max_size` must accommodate
the whole batch. The first photo is primary. Use **Make primary**, **Move
earlier** and **Move later** to change the order. The catalogue displays a
placeholder when a vehicle has no photo.

### Demonstration imports

In **Image imports**, run one job or choose **Process pending jobs**. The batch
handles jobs in sequence and pauses on a temporary source restriction. The
table shows attempts, results and errors. A failed job can be retried, and a
stalled processing job becomes eligible after ten minutes.

The importer checks reviewed Wikimedia Commons file pages and searches for
matches by year, manufacturer, model and trim. It accepts supported Creative
Commons licences where the source and author can be verified. It stores source
and licence details and a SHA-256 hash of the original bytes. It checks for
duplicates before saving the local copy. The gallery credits the author and
links to the source and licence. Imported photos appear only on demonstration
vehicles. Set `MURINA_IMPORT_CONTACT` in Apache/PHP to the maintainer contact
for the Wikimedia user agent.

All eight demonstration vehicles have licensed photos. The BMW X5 xDrive30d,
Mercedes-Benz V 220 d and Porsche 718 Boxster were imported from reviewed
Commons file pages. Their catalogue cards mark them as representative, and
the detail pages explain the pictured colour, year or unverified trim.

The GitHub checkout includes the SQL seed and import jobs. The local photo
files and live database records stay on the XAMPP installation. On a fresh
checkout, select **Process pending jobs** after setting up the database,
administrator and photo directory to fetch the demonstration photos.

## Favorites and messaging

Customers can save or remove vehicles from the catalogue or a vehicle's detail
page. `favorites` uses the customer and vehicle IDs together to avoid duplicate
entries. The buttons use Fetch, with a standard form submission as a fallback.

**Contact dealership** starts an inquiry for a vehicle. Customers continue the
conversation in **Inbox**, and admins reply through **Customer messages**.
The vehicle context and status appear above the conversation. Incoming and
outgoing messages have separate layouts, and either participant can close or
reopen the conversation.

The open conversation checks for messages about every five seconds and marks
incoming messages as read. With JavaScript disabled, refresh the page and use
**Mark messages as read**. Admins share the same dealership inbox, so a message
read by one administrator is read for the dealership. Conversation history
comes from `messages`. The legacy `inquiries.message` and
`inquiries.admin_reply` columns are preserved.

## Final test results

The final regression ran against the existing Apache/XAMPP subdirectory and
the live MySQL database.

| Area | Verified |
| --- | --- |
| Accounts and roles | Registration, duplicate-email rejection, valid and invalid login, logout, session ID regeneration, role permissions, activation, deactivation and deletion |
| Administration | Vehicle and reference-data CRUD, availability changes, model filtering by manufacturer, live dashboard figures, own-account protection and concurrent last-administrator protection |
| Catalogue and photos | Combined filters, sorting, pagination, empty states, multi-file upload, invalid type and size rejection, primary selection, ordering, gallery switching, deletion, and import outcomes and deduplication |
| Customer features | Favorites, duplicate saves, account isolation, customer inquiries, admin replies, unread counts, close and reopen, unauthorized conversation rejection, and live refresh |
| Responsive and technical | 92 Chromium page checks across 23 routes at 1440, 768, 390 and 320 px. The checked pages showed no horizontal page overflow, failed assets or browser errors. PHP and JavaScript syntax checks passed, and the final run added no PHP log entries. |

Temporary records and uploaded test files were removed. The eight
demonstration listings and their licensed photographs remain.

## Known limitations

- The application is intended for a local school demonstration. The localhost
  setup uses development database credentials and HTTP.
- Imported photo coverage depends on the source's availability and on verifiable
  matches and licences.
- Messages are stored and delivered in the application. This setup has no email
  notification or password reset service.
