# ArthriCare – AI-Assisted Database System for Longitudinal Arthritis Monitoring and Healthcare Support

## Project Overview

ArthriCare is an AI-assisted database system designed to support the longitudinal monitoring of Osteoarthritis (OA) and Rheumatoid Arthritis (RA). The system provides patients with a centralized platform to record, organize, and review their arthritis-related health information over time.

The application integrates a relational database with AI-assisted support to help patients understand their recorded information and access relevant healthcare resources. It focuses on information management, monitoring, and patient support rather than medical diagnosis or treatment.

## Objectives

- Develop a centralized database for storing and managing arthritis-related patient information.
- Support longitudinal monitoring of Osteoarthritis (OA) and Rheumatoid Arthritis (RA).
- Maintain records of symptoms, affected joints, clinical visits, medical history, medications, and imaging studies.
- Generate monitoring summaries from stored patient information.
- Integrate AI-assisted support for interpreting recorded information and providing relevant educational recommendations.
- Help patients discover healthcare facilities through location-based Google Maps search links.

## Key Features

### 1. Patient Account Management
- Patient registration and login.
- Secure password hashing.
- Patient profile management.
- Account deletion with password verification.

### 2. Arthritis Information Management
- Selection of Osteoarthritis (OA), Rheumatoid Arthritis (RA), or both.
- Recording of diagnosis dates and diagnosis sources.
- Management of patient-reported arthritis information.

### 3. Symptom Monitoring
- Recording arthritis-related symptoms.
- Tracking symptom severity and dates.
- Maintaining longitudinal symptom records.

### 4. Affected Joint Monitoring
- Recording affected joints.
- Storing laterality and relevant notes.
- Maintaining dated joint records.

### 5. Medical and Medication History
- Recording clinical visits and patient notes.
- Maintaining medical history.
- Recording medication history and medication dates.

### 6. Imaging and Knee Alignment Records
- Storing imaging study information.
- Maintaining knee alignment measurements.
- Associating imaging records with relevant patient information.

### 7. Dashboard and Monitoring Summary
- Displaying key patient monitoring information.
- Providing dashboard KPI cards.
- Showing SQL queries associated with dashboard statistics.
- Presenting monitoring summaries.

### 8. AI-Assisted Support
- Integration with the Groq API.
- AI-assisted interpretation of patient-recorded information.
- Access to relevant educational support recommendations.
- AI assistance is not intended to provide medical diagnoses or prescribe treatments.

### 9. Healthcare Discovery
- Patient location management.
- Healthcare resource discovery through Google Maps search links.
- Location information includes address, sub-district, district, and country.

## Technology Stack

| Category | Technologies |
|---|---|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP |
| Database | MySQL / MariaDB |
| Database Management | phpMyAdmin |
| Local Server | XAMPP |
| AI Integration | Groq API |
| AI Model | openai/gpt-oss-20b |
| Healthcare Discovery | Google Maps Search Links |

## Database Design

ArthriCare uses a relational database named `arthricare_db`, consisting of 21 tables.

| No. | Table Name | Description |
|---|---|---|
| 1 | PATIENT | Stores patient account and profile information. |
| 2 | DISEASE | Stores supported disease information. |
| 3 | PATIENT_DISEASE | Associates patients with their recorded disease information. |
| 4 | JOINT | Stores joint reference information. |
| 5 | AFFECTED_JOINT | Records joints affected by arthritis. |
| 6 | SYMPTOM | Stores symptom reference information. |
| 7 | PATIENT_SYMPTOM | Records patient-reported symptoms and severity. |
| 8 | PATIENT_LOCATION | Stores patient location information. |
| 9 | MONITORING_SUMMARY | Stores longitudinal monitoring summaries. |
| 10 | CLINICAL_VISIT | Stores clinical visit records and patient notes. |
| 11 | MEDICAL_HISTORY | Maintains patient medical history. |
| 12 | MEDICATION | Stores medication reference information. |
| 13 | MEDICATION_HISTORY | Maintains patient medication records. |
| 14 | IMAGING_STUDY | Stores imaging study information. |
| 15 | KNEE_ALIGNMENT | Stores knee alignment measurements. |
| 16 | DATA_SOURCE | Stores information about data sources. |
| 17 | SOURCE_RECORD | Maintains imported or externally sourced records. |
| 18 | KNOWLEDGE_ARTICLE | Stores educational knowledge and support content. |
| 19 | AI_MODEL | Stores AI model information. |
| 20 | AI_INTERACTION | Records patient interactions with the AI support system. |
| 21 | SUPPORT_RECOMMENDATION | Stores recommendations associated with AI interactions. |

The database is designed around relational principles, using primary keys and foreign keys to maintain relationships and referential integrity.

## System Requirements

Before running the application, ensure that the following are installed:

- XAMPP
- PHP 8.2 or a compatible version
- MySQL or MariaDB
- phpMyAdmin
- A modern web browser
- Internet connection for AI integration and Google Maps search links

## Installation and Setup

### Step 1: Clone or Download the Repository

Clone the repository:

```bash
git clone https://github.com/OWNER/ArthriCare-DBMS.git
```

Alternatively, download the repository as a ZIP file and extract it.

### Step 2: Configure the Project Directory

Move the extracted `arthricare` project folder into the XAMPP `htdocs` directory.

Example:

```text
C:\xampp\htdocs\arthricare
```

### Step 3: Start XAMPP

Open the XAMPP Control Panel and start:

- Apache
- MySQL

### Step 4: Create the Database

1. Open phpMyAdmin at:

   `http://localhost/phpmyadmin`

2. Create a database named:

   `arthricare_db`

3. Import the SQL schema provided in the project's `database` directory.

4. Confirm that all 21 tables have been created successfully.

**Note:** Import the schema only when setting up a new database. Do not import it over an existing database containing project data.

### Step 5: Configure the Database Connection

Check the database connection settings in the project configuration files.

Update the database host, database name, username, and password according to your local XAMPP configuration.

Do not commit private database credentials to the public repository.

### Step 6: Configure the Groq API

AI-assisted functionality requires a valid Groq API key.

1. Obtain an API key through the Groq platform.
2. Configure it locally in `config/local.php`.
3. Keep the API key private.
4. Do not upload `config/local.php` or expose the API key on GitHub.

The repository includes an example configuration file for reference.

### Step 7: Run the Application

Open the following URL in your browser:

`http://localhost/arthricare/`

Register a patient account or log in using an existing account.

## Demo Data

The project includes a local demonstration seeder named `seed.php`.

It creates three fictional demonstration patient accounts with different arthritis records for project presentation and testing.

To access the seeder locally:

`http://localhost/arthricare/seed.php`

**Important:**
- The seeder is intended for local demonstration only.
- It should not be exposed on a publicly hosted production server.
- The demonstration records are fictional and should not be treated as real medical information.

## Security Considerations

- Patient passwords are stored using password hashing.
- Password verification is used during authentication and account deletion.
- Patient-owned records are handled through database relationships.
- The account deletion process uses a database transaction.
- API credentials and private configuration files must remain outside the public repository.
- Demonstration data is fictional.

## Project Limitations

- The system focuses specifically on Osteoarthritis and Rheumatoid Arthritis.
- AI functionality provides informational support, not medical diagnosis or treatment.
- Healthcare discovery uses Google Maps search links rather than a dedicated healthcare-provider database.
- The application is developed as an academic project and is not intended to replace professional healthcare services.

## Group Members and Contributions

This project was developed as a two-member group project.

| Group Member | GitHub Username | Contributions |
|---|---|---|
| Member 1: Nazifa Tabassum Jesy | [@nazifa-1099] | [Collaborated in requirement analysis, project planning, ERD development, relational schema design, database normalization, SQL table creation, and implementation of primary and foreign key relationships. Also contributed to frontend and backend development, including patient registration, authentication, profile management, dashboard functionality, and patient health record management. Participated in implementing and integrating symptom monitoring, affected-joint tracking, medical and medication history, AI-assisted support using the Groq API, and healthcare discovery through Google Maps. Additionally, contributed to database integration, system testing, debugging, and project documentation.] |
| Member 2: Rubama Jahan | [@RJahan004] | [Collaborated in requirement analysis, project planning, ERD development, relational schema design, database normalization, SQL table creation, and implementation of primary and foreign key relationships. Also contributed to frontend and backend development, including patient registration, authentication, profile management, dashboard functionality, and patient health record management. Participated in implementing and integrating symptom monitoring, affected-joint tracking, medical and medication history, AI-assisted support using the Groq API, and healthcare discovery through Google Maps. Additionally, contributed to database integration, system testing, debugging, and project documentation.] |

Both members contributed to the development and completion of the ArthriCare project. Individual contributions can also be reviewed through the GitHub repository's commit history.

## Repository Structure

arthricare/
│
├── api/
│
├── assets/
│
├── config/
│   └── local.example.php
│
├── database/
│
├── README.md
├── .gitignore
│
├── index.html
├── login.php
├── register.php
├── dashboard.php
├── profile.php
├── records.php
├── seed.php
│
└── Other PHP application files

## Academic Project

**Project Title:** ArthriCare – AI-Assisted Database System for Longitudinal Arthritis Monitoring and Healthcare Support

**Project Area:** Database Management Systems (DBMS)

**Purpose:** Academic project developed to demonstrate relational database design, database implementation, backend development, patient information management, and AI-assisted support.


**Disclaimer:** ArthriCare is an academic software project intended for informational and educational support. It does not provide medical diagnoses, prescribe medication, or replace consultation with qualified healthcare professionals.
