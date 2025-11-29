Local testing guide for authentication and survey endpoints

Prerequisites:
- XAMPP (Apache + MySQL) running on localhost
- `setup.php` run once to create database and tables (visit in browser)

Quick steps:
1. Open in browser and run the DB setup:

   http://localhost/nemsulytics/setup.php

   If you already ran setup earlier, ensure `users` has a `password_hash` column. If not, run the SQL in `sql/alter_add_password.sql` via phpMyAdmin.

2. Register a new user (curl example):

```bash
curl -X POST http://localhost/nemsulytics/register.php \
  -H "Content-Type: application/json" \
  -d '{"email":"testuser@nemsu.edu.ph","password":"Secret123!","first_name":"Test","last_name":"User","position":"assistant-professor1","department":"college-of-education"}'
```

Expected: JSON { success: true, user_id: ... }

3. Login (curl example):

```bash
curl -i -X POST http://localhost/nemsulytics/login.php \
  -H "Content-Type: application/json" \
  -d '{"email":"testuser@nemsu.edu.ph","password":"Secret123!"}'
```

The response includes a session cookie. Use your browser for regular login, or use `curl -c cookies.txt` to save cookies for subsequent calls.

4. Submit the ICT short survey (from `INDEX.html`) — the front-end will POST to `save_survey.php`. To test via curl:

```bash
curl -X POST http://localhost/nemsulytics/save_survey.php \
  -H "Content-Type: application/json" \
  -d '{"email":"testuser@nemsu.edu.ph","questionnaire_type":"ICT Short Survey","responses":{"platforms":["Google Classroom"],"devices":["Laptop"]}}'
```

5. Submit a position competency assessment (simulate what `QUESTIONNAIRE.js` sends):

```bash
curl -X POST http://localhost/nemsulytics/save_assessment.php \
  -H "Content-Type: application/json" \
  -d '{"email":"testuser@nemsu.edu.ph","position":"Assistant Professor 1","questionnaire_type":"Assistant Professor 1","ratings":{"Remains positive and focused on achieving outcomes despite setbacks.":3,"Sets and achieves challenging goals and monitors quality regularly.":2}}'
```

Notes:
- `save_assessment.php` will create competency records automatically if a competency name is sent instead of a numeric ID.
- Check `phpmyadmin` to verify inserted rows: `survey_responses`, `assessment_sessions`, `assessments`, and `competencies`.

If you want, I can also add a tiny test HTML that posts example payloads from the browser. Tell me if you'd like that.
