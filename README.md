# Dormitory Management System - Group 6 (INS3064 Final Project)

Pure PHP 8 + MySQL/MariaDB + HTML/CSS/JS. No framework. MVC structure taken from Session 11 (Lesson 9).

| Member | Student ID | Module | Tables |
|---|---|---|---|
| Pham Hoang Long (Leader) | 23070638 | M1 Accounts & students | roles, users, faculties, students, student_documents |
| Vân | 24070557 | M2 Buildings & rooms | buildings, room_types, rooms, beds, maintenance_requests |
| Việt | 24070651 | M3 Registration & contracts | registration_periods, priority_criteria, room_applications, contracts, check_records |
| My | 23070626 | M4 Billing & violations | meter_readings, invoices, payments, violation_types, violation_records |

## 1. Run it on XAMPP

1. Copy the folder to `htdocs`, e.g. `D:\xampp2\htdocs\dormitory_nhom6\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. phpMyAdmin → **Import** → `database/database.sql` → **Go**. It creates the database `dormitory_nhom6` (20 tables + sample data).
   Warning: the file starts with `DROP DATABASE`, so importing again deletes all data you typed.
4. Open `http://localhost/dormitory_nhom6/` (it forwards to `/public/`).
5. Log in:

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `admin123` |
| Student | `23070601` or `23070602` | `student123` |

If your MySQL has a password or another port, change `config/config.php`.

## 2. Folder structure

```
dormitory_nhom6/
├── app/
│   ├── Controllers/   AuthController, HomeController, StudentController ...
│   ├── Models/        User, Faculty, Student ...
│   └── Views/         layouts/main.php, auth/, home/, students/, errors/
├── core/              Database (Singleton), Model (abstract base), Controller, Router, Auth, helpers
├── config/            config.php (DB settings, BASE_URL)
├── database/          database.sql, erd.png
├── public/            index.php (front controller), .htaccess, assets/css, assets/js
└── index.php          forwards to public/
```

## 3. How one request flows (MVC)

```
Browser  POST /students/create
  → public/index.php                 (front controller, starts the session, autoload)
  → Router::dispatch()               ("POST /students/create" → "StudentController@create")
  → StudentController::create()      (checks role + CSRF, reads the form)
  → Student::validate() / create()   (Model: PHP validation, INSERT with PDO prepared statement)
  → Database::getInstance()          (Singleton: one shared PDO connection)
  → redirect /students → index() → view('students/index', [...])  (View prints HTML with e())
```

## 4. How to add CRUD for YOUR table (copy the `students` sample)

Example: Vân builds `buildings` (PK `building_id`).

1. **Model** `app/Models/Building.php`
   ```php
   class Building extends Model
   {
       protected string $table = 'buildings';
       protected string $primaryKey = 'building_id';   // only if your PK is not "id"
       protected array $fillable = ['building_code', 'building_name', 'address', 'description', 'status'];

       public function validate(array $data, ?int $id = null): array
       {
           $errors = [];
           // your rules: required, length, ENUM values, UNIQUE with $this->existsValue(...)
           return $errors;
       }
   }
   ```
   You get `all()`, `find()`, `create()`, `update()`, `delete()` from `core/Model.php`.
2. **Controller** `app/Controllers/BuildingController.php`: copy `StudentController.php`, replace `Student` with `Building`, change `formData()` to your columns.
3. **Views** `app/Views/buildings/index.php` and `form.php`: copy the student views, change the columns.
   Always print with `e(...)`. Keep `csrf_field()` in every form. Delete must stay a POST form.
4. **Routes** in `public/index.php` (6 lines, same pattern as students).
5. **Menu link** in `app/Views/layouts/main.php`.
6. **JS validation**: put `data-validate novalidate` on the form and use `required`, `maxlength`, `min`, `max`, `pattern`, `type="email"` on the inputs, plus `<small class="error"></small>` under each input. `public/assets/js/validation.js` does the rest. PHP must check the same rules again in `validate()`.

Rules for the team:
- Work on your own branch `feature/<name>`, only touch your own files (plus your routes and menu link).
- Never rename a table or column without telling the Leader.
- All code comments, README and commit messages in English.

## 5. Database design notes

- 20 tables (5 per member), 3NF, 24 foreign keys. ERD: `database/erd.png`
- Module 2 keeps Vân's PK names (`building_id`, `room_id`, `bed_id`, ...). Every other table uses `id`.
- `ON DELETE RESTRICT` for business data that must keep history (contracts, invoices, payments, violations, rooms).
  `ON DELETE CASCADE` only for child rows that mean nothing without the parent (documents of a student; check records of a contract).
- Values that are NOT stored because they can be calculated: violation points of a student (SUM of `violation_types.points`), electricity/water used (`current_reading - previous_reading`).
- Value stored on purpose as a snapshot: `contracts.monthly_fee` (a later price change must not change old contracts).
- `invoices.total_amount` = `contracts.monthly_fee` + ROUND((electricity used × `ELECTRICITY_PRICE` + water used × `WATER_PRICE`) / N), where N = number of `active`/`under_review` contracts in the same room that month (utilities are split equally). Prices are in `config/config.php`. A missing meter reading or N = 0 → no invoice. One invoice per contract per month. The total is stored because an invoice must not change after it is issued.
- Allocation: an approved `room_applications` row + a free bed → a new `contracts` row (the contract is the allocation result).
- Removed on 15/12 to keep 5 tables per member: emergency_contacts, notifications, visitor_logs, floors, maintenance_categories, semesters, application_priorities, bed_allocations, fee_types, invoice_items.
- `rooms.gender_type` and `contracts.status = 'under_review'` were added for the dorm rules (gender-based allocation, violation threshold → contract review).
