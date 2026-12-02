# ArthriCare

**AI-Assisted Database System for Longitudinal Arthritis Monitoring and Healthcare Support**

*Your Arthritis Journey, Monitored and Supported*

## Project overview

ArthriCare is a patient-focused academic prototype designed to help patients organise and review longitudinal health information related to **osteoarthritis (OA)** and **rheumatoid arthritis (RA)**. It combines a PHP web application with a relational MySQL/MariaDB database. Its AI component provides general educational information and is not a diagnostic or treatment system.

## Main features

- Patient registration and email/password login.
- Patient profile and recording of OA and/or RA diagnosis information supplied by the patient.
- Longitudinal records for symptoms, affected joints, clinical visits, medical history, medication history, imaging studies, knee-alignment measurements, and patient location.
- Dashboard KPI cards, including an option to display the SQL query used for selected metrics.
- Monitoring-summary records for organising information over a period of time.
- Optional Groq-powered educational Q&A. The patient may choose to include recent monitoring summaries as context. AI output is informational only; it does not diagnose, prescribe, or replace a qualified healthcare professional.
- Healthcare discovery through Google Maps search links for Bangladesh. Provider information and availability must be checked directly with the provider.
- Patient account deletion with password confirmation.
- A local-only seeder for three fictional demonstration patients.

## Technology

- HTML5, CSS, and JavaScript
- PHP (the project was developed/tested for PHP 8.2)
- MySQL / MariaDB (the supplied schema dump was generated with MariaDB 10.4.32)
- phpMyAdmin and XAMPP for local development
- PHP extensions used by the application: `mysqli`, `curl`, and `mbstring`
- Groq API for optional AI-powered educational support
- Google Maps search links for healthcare discovery (not Google Places API)

## Database design

The database is named `arthricare_db` and contains 21 relations:

1. `patient`
2. `disease`
3. `patient_disease`
4. `joint`
5. `affected_joint`
6. `symptom`
7. `patient_symptom`
8. `patient_location`
9. `monitoring_summary`
10. `clinical_visit`
11. `medical_history`
12. `medication`
13. `medication_history`
14. `imaging_study`
15. `knee_alignment`
16. `data_source`
17. `source_record`
18. `knowledge_article`
19. `ai_model`
20. `ai_interaction`
21. `support_recommendation`

The ERD and relational-schema diagrams are included in the project root as `ERD.drawio.png` and `RS.drawio.png`. The supplied schema file is `database/arthricare_db.sql`. It contains table definitions and constraints, not patient records. The separate `knowledge_articles_seed.sql` file inserts six initial knowledge articles and is designed to avoid inserting the same question twice.

## Project files

```text
arthricare/
├── api/                         # Shared API/bootstrap and service endpoints
├── assets/                      # CSS, JavaScript, and logo
├── config/
│   └── local.example.php        # Safe local configuration template
├── database/
│   └── arthricare_db.sql        # Database schema (no patient records)
├── ERD.drawio.png               # Entity-relationship diagram
├── RS.drawio.png                # Relational schema diagram
├── Project_Phase_01_G4.pdf      # Project documentation
├── Project_Phase_02_G4.pdf      # Project documentation
├── knowledge_articles_seed.sql  # Initial knowledge-article data
├── seed.php                     # Local demonstration-data seeder
├── index.html                   # Frontend entry page
└── *.php                        # PHP application pages/endpoints
```

## Local installation (XAMPP on Windows)

1. Install/start XAMPP and start **Apache** and **MySQL**.
2. Copy the project folder into `C:\xampp\htdocs\arthricare`. The `index.html` file should be at `C:\xampp\htdocs\arthricare\index.html` (avoid an accidental nested `arthricare\arthricare` folder).
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Create a database named `arthricare_db` using `utf8mb4` / `utf8mb4_unicode_ci` if available.
5. Select `arthricare_db` and import `database/arthricare_db.sql`.
6. After the schema import, select the same database and import `knowledge_articles_seed.sql` to add the six initial knowledge articles.
7. Check `db_connect.php`. Its included default is the usual local XAMPP-style `localhost` / `root` / empty password connection. Change it to match your own local MySQL configuration if necessary. Do not use an empty root password or these development defaults on a public/production server.
8. Open `http://localhost/arthricare/` in your browser.

### Optional Groq configuration

The AI support feature requires a Groq API key. It is optional; the rest of the application can be explored without configuring AI.

1. Copy `config/local.example.php` to `config/local.php`.
2. Open `config/local.php` on your own computer and enter your own Groq API key in `groq_api_key`.
3. Keep `config/local.php` private. It is excluded by `.gitignore` and must not be uploaded to GitHub, included in a ZIP, or shared in screenshots.

Do not put API keys in source code, README files, commit messages, or public repositories. If a key has been exposed, revoke/rotate it through its provider.

## Demonstration data

For a local classroom demonstration, open `http://localhost/arthricare/seed.php` and click **Create three demo patients**. The seeder is restricted to local connections and creates fictional sample records in the existing schema. It does not create new tables. Existing matching demo accounts and records are preserved on subsequent runs; the first demo patient's display name is Faria Rahman.

Use fictional data only. Back up the database before testing account deletion. Do not leave `seed.php` accessible on a publicly hosted deployment; remove it after the demonstration.

## Important limitations and responsible use

- ArthriCare is an academic prototype, not a medical device or clinical decision-support system.
- Patient-entered information may be incomplete or unverified.
- The AI feature provides general educational information only. It must not be used to diagnose a condition, recommend or change medication, or replace professional care.
- Google Maps results open outside ArthriCare. Provider details, services, and appointment availability are not verified by the application.
- The project is intended for local demonstration and academic evaluation. A production deployment would require additional security, privacy, testing, and operational review.

## Group members and contributions

Complete this table with the actual names, GitHub usernames, and work performed by each member. Keep the descriptions accurate and make commits from each contributor's own GitHub account.

| Group member | GitHub username | Contribution |
|---|---|---|
| Member 1: *Add name* | `@username1` | *Describe actual contribution* |
| Member 2: *Add name* | `@username2` | *Describe actual contribution* |

## Documentation

- `Project_Phase_01_G4.pdf`
- `Project_Phase_02_G4.pdf`
- `ERD.drawio.png`
- `RS.drawio.png`
- `IMPLEMENTATION_UPDATES_README.txt`

---

**Academic project:** ArthriCare — AI-Assisted Database System for Longitudinal Arthritis Monitoring and Healthcare Support.
