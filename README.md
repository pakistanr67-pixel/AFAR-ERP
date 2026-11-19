# COM-ERP (College of Medicine ERP)

Web-based ERP for annual faculty activity submission, approval workflow, and report generation.

## Included Features

- Role-based access control with 6 roles: Faculty, HOD, Admin, Dean, HR, SuperAdmin
- 7 AFAR Appendix modules: Appendix A–G (teaching evaluation, professional development, research, university & community services, self-evaluation, confidential peer review)
- Multi-level approval workflow: Faculty -> HOD -> Admin
- Annual report with department breakdown
- Export options:
   - PDF export via Dompdf
   - Native Excel XLSX export via PhpSpreadsheet
- In-app + email notification flow (email is logged to storage/email.log in this starter)
- File attachment upload support (max 5MB)
- Academic year management
- XAMPP-friendly plain PHP + MySQL architecture

## Folder Structure

- public: web root front controller
- app/Controllers: request handlers
- app/Models: data access
- app/Services: business logic and exporters
- app/Views: basic UI templates
- database: schema and seed SQL
- storage/uploads: uploaded files

## Local Setup on Windows XAMPP

1. Place or copy this folder as:
   C:/xampp/htdocs/com-erp

2. Create environment file:
   - Copy .env.example to .env
   - Update DB credentials if needed

3. Start Apache and MySQL from XAMPP Control Panel.

4. Install PHP dependencies (required for PDF/XLSX export):
   - Open terminal in project root
   - Run: composer install

5. Create and seed database:
   - Open phpMyAdmin
   - Import database/schema.sql
   - Import database/seed.sql

6. Open in browser:
   http://localhost/com-erp/public

## URL Base Path

- App links and redirects are generated from APP_URL in .env.
- If you host in a different subfolder, update APP_URL accordingly.

## Smoke Tests

- End-to-end workflow and exports:
   - powershell -ExecutionPolicy Bypass -File .\scripts\smoke_test.ps1
- Run all smoke tests with summary:
   - powershell -ExecutionPolicy Bypass -File .\\scripts\\run_all_smoke_tests.ps1

## Demo Users

All demo users use password: password

- faculty@com-erp.local (Faculty)
- hod@com-erp.local (HOD)
- admin@com-erp.local (Admin)
- dean@com-erp.local (Dean)
- hr@com-erp.local (HR)
- superadmin@com-erp.local (SuperAdmin)

## Notes

- If PDF or Excel export shows missing dependency, run composer install in project root.
- This starter is framework-free by design for easy learning and local deployment.
