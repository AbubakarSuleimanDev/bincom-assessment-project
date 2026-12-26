# bincom-assessment-project

# Delta State Electoral Results Dashboard

A web application built with **plain procedural PHP (`mysqli`), MySQL, HTML5, CSS3, and Vanilla JavaScript** to query, collate, and record polling unit election results for Delta State (`state_id = 25`).

Built as part of the **Bincom Dev Center PHP/MySQL Developer Assessment**.

---

## Features

### Q1 · Polling Unit Result Sheet
- Cascading dropdowns (**LGA → Ward → Polling Unit**) to narrow down polling units efficiently.
- Displays polling unit metadata (Name, Unit Number, Ward ID, LGA).
- Renders all recorded party scores from `announced_pu_results`, grouped by submission batch (`entered_by_user` + `date_entered`) to handle duplicate/multiple submissions transparently.
- Calculates and displays total recorded votes per polling unit.

### Q2 · LGA Collation (Derived from Polling Unit Results)
- Computes party score totals per Local Government Area by summing individual polling unit results (`announced_pu_results`) joined via `polling_unit`.
- Strictly adheres to requirements: **does not** use `announced_lga_results` for the primary collation.
- Provides a separate **Audit Reference** table comparing derived PU totals against `announced_lga_results` for validation.

### Q3 · Enter New Polling Unit Results
- Cascading **LGA → Ward → Polling Unit** selection.
- Dynamic party score grid covering all 9 parties (`PDP`, `DPP`, `ACN`, `PPA`, `CDC`, `JP`, `ANPP`, `LABO`, `CPP`).
- Live grand total calculation as scores are typed.
- Server-side validation + CSRF protection + atomic database transaction (`mysqli_begin_transaction`) with rollback on failure.
- Automatically captures `date_entered` and `user_ip_address`.
- Post/Redirect/Get (PRG) pattern with flash notifications and deep-linking back to Q1 (`?view_pu=<uniqueid>`).

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| **Backend** | PHP 7.4+ / 8.x (Procedural `mysqli`, Prepared Statements) |
| **Database** | MySQL / MariaDB (`bincomphptest`) |
| **Frontend** | HTML5, CSS3 (Custom Properties, Grid/Flexbox), Vanilla JS (`fetch`) |
| **Typography** | Google Fonts (`Plus Jakarta Sans`, `JetBrains Mono`) |
| **Security** | Prepared Statements, CSRF Token, Output Escaping (`htmlspecialchars`), Transaction Rollback |

---

## Project Structure

```text
bincom-assessment-project/
├── api/
│   ├── add_pu_results.php       # POST handler: validates & inserts new PU results
│   ├── get_lga_collation.php    # Aggregates PU results per LGA + audit comparison
│   ├── get_pu_details.php       # Fetches PU metadata and recorded party scores
│   ├── get_pus.php              # Fetches polling units for LGA + Ward
│   └── get_wards.php            # Fetches distinct wards for an LGA
├── assets/
│   ├── css/
│   │   └── ledger.css           # Modern Nigerian Civic Dashboard stylesheet
│   └── js/
│       └── app.js               # Tab routing, chained selects, Q1/Q2 fetching, Q3 validation & live total
├── config/
│   └── db.php                   # mysqli connection, charset setup, shared helpers
├── includes/
│   ├── header.php               # Masthead, font imports, tab navigation
│   └── footer.php               # Footer and script includes
├── index.php                    # Tabbed dashboard shell (Q1, Q2, Q3)
└── README.md


### Develper
Abubakar Suleiman 