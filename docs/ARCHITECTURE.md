# Technical Design Document (RFC): Placement Job Portal

| Field          | Value                                                        |
| -------------- | ------------------------------------------------------------ |
| Task ID        | PK-FS-W1-02                                                  |
| Status         | Draft, open for review                                       |
| Author         | bushra-aziz                                                  |
| Reviewers      | Senior Engineering Mentor, Product Manager                   |
| Stack          | Laravel 12, Vue 3 (Composition API), Inertia.js 2, Tailwind CSS 3, MySQL 8.4 |
| Related        | `README.md` (setup), PR #1 (project bootstrap)               |

---

## 1. Summary

The Placement Job Portal lets **Candidates** discover opportunities and track their applications, lets **Employers** publish opportunities and run a hiring pipeline, and lets **Admins** moderate the platform.

This RFC fixes four things before any tables or endpoints are built:

1. The scope: 12 business modules, split into **Mandatory (M)** and **Stretch (S)** work.
2. A normalized (3NF) MySQL schema with explicit keys, constraints and indexes.
3. The request flow and layer boundaries (Controller → FormRequest → Policy → Service → Model).
4. A 6-week delivery plan with risks and a synthetic-data plan.

### Goals

- A candidate can apply to an opportunity **only once**. The database enforces this, not only the UI.
- Every application status change is recorded in an **immutable** history.
- Each role can do only what the RBAC matrix (§5) allows.
- Search and filtering stay fast with 50k+ opportunities, because they use planned composite indexes.

### Non-goals (for this 6-week internship)

- Payments, paid job boosts and invoicing
- Real-time chat between employer and candidate
- AI resume parsing or ranking (listed as a future idea only)
- Multi-tenant white-labelling

---

## 2. Personas

| Persona       | Description                                                                 |
| ------------- | --------------------------------------------------------------------------- |
| **Candidate** | A student or graduate looking for jobs and internships. Builds a profile, uploads a CV, applies, tracks status. |
| **Employer**  | A recruiter or hiring manager who owns a company profile. Posts opportunities and moves applicants through the pipeline. |
| **Admin**     | A Placement.pk staff member. Verifies companies, moderates listings, manages users and the skills catalogue, reads audit logs. |
| Guest         | Not signed in. Can browse and search published opportunities only.          |

---

## 3. Requirement analysis: 12 modules

**M** = Mandatory (must ship by Week 6). **S** = Stretch (ship only if Mandatory work is done and tested).

| #  | Module                            | Priority | Owner persona(s)          |
| -- | --------------------------------- | -------- | ------------------------- |
| 1  | Authentication & Accounts         | M        | All                       |
| 2  | Roles & Access Control (RBAC)     | M        | All                       |
| 3  | Candidate Profile                 | M        | Candidate                 |
| 4  | Resume / CV Management            | M        | Candidate                 |
| 5  | Skills Catalogue                  | M        | Admin, Candidate, Employer|
| 6  | Company Profiles                  | M        | Employer, Admin           |
| 7  | Opportunity Management            | M        | Employer                  |
| 8  | Opportunity Search & Filtering    | M        | Guest, Candidate          |
| 9  | Applications                      | M        | Candidate, Employer       |
| 10 | Application Pipeline & Status History | M    | Employer, Candidate       |
| 11 | Notifications                     | M (in-app) / S (email digest) | All  |
| 12 | Admin Console & Activity Logs     | M (core) / S (analytics) | Admin         |

### User stories

#### 1. Authentication & Accounts
- **[M]** As a *Guest*, I can register as a Candidate or an Employer, so that I get the correct dashboard.
- **[M]** As a *User*, I can log in, log out, reset my password and verify my email.
- **[M]** As a *User*, I can update my name, email and password, or delete my account.
- **[S]** As a *User*, I can sign in with Google.

#### 2. Roles & Access Control
- **[M]** As the *System*, I assign exactly one role (`candidate`, `employer`, `admin`) to every user at registration. Admins are created only by seeder or by another Admin.
- **[M]** As an *Admin*, I can suspend a user, which blocks their login and hides their content.
- **[S]** As an *Employer*, I can invite teammates to manage my company's opportunities.

#### 3. Candidate Profile
- **[M]** As a *Candidate*, I can create my profile: headline, summary, city, years of experience, education level.
- **[M]** As a *Candidate*, I can make my profile private or visible to employers.
- **[S]** As a *Candidate*, I can see a profile-completeness score.

#### 4. Resume / CV Management
- **[M]** As a *Candidate*, I can upload one CV (PDF, max 2 MB) that is stored privately, not in a public folder.
- **[M]** As an *Employer*, I can download the CV snapshot that was attached to an application to **my** opportunity, and no other CVs.
- **[S]** As a *Candidate*, I can keep several CV versions and choose one per application.

#### 5. Skills Catalogue
- **[M]** As an *Admin*, I can add, rename and merge skills, so the catalogue has no duplicates such as "JS" and "JavaScript".
- **[M]** As a *Candidate*, I can tag my profile with skills and a proficiency from 1 to 5.
- **[M]** As an *Employer*, I can tag an opportunity with required and nice-to-have skills.

#### 6. Company Profiles
- **[M]** As an *Employer*, I can create my company profile: name, industry, size, website, city, logo.
- **[M]** As an *Admin*, I can verify a company. Only verified companies can publish opportunities.
- **[S]** As a *Candidate*, I can view a public company page with all of its open opportunities.

#### 7. Opportunity Management
- **[M]** As an *Employer*, I can create an opportunity as a draft, then publish it, close it or archive it.
- **[M]** As an *Employer*, I can set type (full-time, part-time, internship, contract), work mode (on-site, remote, hybrid), city, salary range and closing date.
- **[M]** As the *System*, I automatically close opportunities after `closes_at` (scheduled job).
- **[S]** As an *Employer*, I can duplicate an old opportunity as a new draft.

#### 8. Opportunity Search & Filtering
- **[M]** As a *Guest or Candidate*, I can search published opportunities by keyword.
- **[M]** As a *Guest or Candidate*, I can filter by city, type, work mode, skill and minimum salary, with paginated results.
- **[S]** As a *Candidate*, I can save opportunities and receive "new matching jobs" alerts.
- **[S]** As a *Candidate*, I see recommended opportunities ranked by skill overlap.

#### 9. Applications
- **[M]** As a *Candidate*, I can apply to a published, open opportunity once, with an optional cover letter.
- **[M]** As a *Candidate*, I can see all my applications and their current status.
- **[M]** As a *Candidate*, I can withdraw an application until it reaches `offered`.
- **[M]** As an *Employer*, I can list the applicants for my opportunities only.

#### 10. Application Pipeline & Status History
- **[M]** As an *Employer*, I can move an application through `submitted → under_review → shortlisted → interview → offered → hired`, or to `rejected` at any stage, with an optional note.
- **[M]** As the *System*, I record every transition (from, to, who, note, when) in an append-only history.
- **[M]** As a *Candidate*, I can see the timeline of my application. Internal employer notes are hidden from me.
- **[S]** As an *Employer*, I can change the status of many applicants at once.

#### 11. Notifications
- **[M]** As a *Candidate*, I get an in-app notification when my application status changes.
- **[M]** As an *Employer*, I get an in-app notification when someone applies to my opportunity.
- **[M]** As a *User*, I can mark notifications as read.
- **[S]** As a *User*, I receive email notifications (queued) and a daily digest.

#### 12. Admin Console & Activity Logs
- **[M]** As an *Admin*, I can list and search users, companies and opportunities, and suspend or unpublish them.
- **[M]** As an *Admin*, I can read an activity log of sensitive actions: logins, status changes, deletions, verifications.
- **[S]** As an *Admin*, I can view a dashboard with KPIs: applications per week, time-to-hire, top skills.

---

## 4. Database design (ERD, 3NF)

### 4.1 Entity relationship diagram

```mermaid
erDiagram
    users ||--o| candidate_profiles : "has (candidate)"
    users ||--o{ companies : "owns (employer)"
    companies ||--o{ opportunities : publishes
    users ||--o{ opportunities : "posted_by"
    opportunities ||--o{ opportunity_skill : requires
    skills ||--o{ opportunity_skill : "used in"
    candidate_profiles ||--o{ candidate_skill : has
    skills ||--o{ candidate_skill : "used in"
    candidate_profiles ||--o{ applications : submits
    opportunities ||--o{ applications : receives
    applications ||--o{ application_status_histories : "status trail"
    users ||--o{ application_status_histories : "changed_by"
    users ||--o{ notifications : receives
    users ||--o{ activity_logs : performs

    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        enum role "candidate|employer|admin"
        timestamp email_verified_at
        timestamp suspended_at
    }
    candidate_profiles {
        bigint id PK
        bigint user_id FK,UK
        varchar headline
        text summary
        varchar city
        tinyint experience_years
        enum education_level
        varchar resume_path
        boolean is_public
    }
    companies {
        bigint id PK
        bigint owner_id FK
        varchar name
        varchar slug UK
        varchar industry
        enum size
        varchar website
        varchar city
        timestamp verified_at
    }
    opportunities {
        bigint id PK
        bigint company_id FK
        bigint posted_by FK
        varchar title
        varchar slug UK
        text description
        enum type
        enum work_mode
        varchar city
        int salary_min
        int salary_max
        char currency
        enum status "draft|published|closed|archived"
        timestamp published_at
        timestamp closes_at
    }
    skills {
        bigint id PK
        varchar name UK
        varchar slug UK
    }
    opportunity_skill {
        bigint opportunity_id PK,FK
        bigint skill_id PK,FK
        boolean is_required
    }
    candidate_skill {
        bigint candidate_profile_id PK,FK
        bigint skill_id PK,FK
        tinyint proficiency "1-5"
    }
    applications {
        bigint id PK
        bigint opportunity_id FK
        bigint candidate_id FK
        text cover_letter
        varchar resume_path "snapshot"
        enum status
        timestamp withdrawn_at
    }
    application_status_histories {
        bigint id PK
        bigint application_id FK
        enum from_status "nullable"
        enum to_status
        bigint changed_by FK
        text note
        boolean is_internal
        timestamp created_at
    }
    notifications {
        uuid id PK
        varchar type
        varchar notifiable_type
        bigint notifiable_id
        json data
        timestamp read_at
    }
    activity_logs {
        bigint id PK
        bigint user_id FK "nullable"
        varchar action
        varchar subject_type
        bigint subject_id
        json properties
        varchar ip_address
        timestamp created_at
    }
```

### 4.2 Table definitions

All tables use `InnoDB` and `utf8mb4_unicode_ci`. All have `created_at` and `updated_at` unless noted. The `users` table also keeps Breeze's existing columns (`remember_token` and others).

| Table | Key columns & constraints | Foreign keys (on delete) | Indexes |
| ----- | ------------------------- | ------------------------ | ------- |
| `users` | `email` **UNIQUE**; `role` ENUM NOT NULL default `candidate`; `suspended_at` NULL | – | `UNIQUE(email)`, `INDEX(role)` |
| `candidate_profiles` | `user_id` **UNIQUE** (1:1 with user); `is_public` default `true` | `user_id → users` (CASCADE) | `UNIQUE(user_id)`, `INDEX(city, experience_years)` |
| `companies` | `slug` **UNIQUE**; `verified_at` NULL until an Admin verifies; soft deletes | `owner_id → users` (RESTRICT) | `UNIQUE(slug)`, `INDEX(owner_id)`, `INDEX(verified_at)` |
| `opportunities` | `slug` **UNIQUE**; `CHECK (salary_max IS NULL OR salary_max >= salary_min)`; soft deletes | `company_id → companies` (CASCADE); `posted_by → users` (RESTRICT) | see §4.4 |
| `skills` | `name` **UNIQUE**, `slug` **UNIQUE** | – | `UNIQUE(name)`, `UNIQUE(slug)` |
| `opportunity_skill` | **PK(opportunity_id, skill_id)**; `is_required` default `true` | both CASCADE | `INDEX(skill_id, opportunity_id)` for reverse lookups |
| `candidate_skill` | **PK(candidate_profile_id, skill_id)**; `CHECK (proficiency BETWEEN 1 AND 5)` | both CASCADE | `INDEX(skill_id, proficiency)` |
| `applications` | **UNIQUE(opportunity_id, candidate_id)**; `status` ENUM default `submitted` | `opportunity_id → opportunities` (CASCADE); `candidate_id → candidate_profiles` (CASCADE) | `UNIQUE(opportunity_id, candidate_id)`, `INDEX(opportunity_id, status, created_at)`, `INDEX(candidate_id, created_at)` |
| `application_status_histories` | **Append-only**: `created_at` only, no `updated_at`; never updated or deleted by app code | `application_id → applications` (CASCADE); `changed_by → users` (RESTRICT) | `INDEX(application_id, created_at)` |
| `notifications` | Laravel default table (UUID PK, polymorphic `notifiable`) | – | `INDEX(notifiable_type, notifiable_id, read_at)` |
| `activity_logs` | Append-only; `created_at` only | `user_id → users` (SET NULL) | `INDEX(subject_type, subject_id)`, `INDEX(user_id, created_at)`, `INDEX(action, created_at)` |

### 4.3 Normalization notes (why this is 3NF)

- **1NF:** No repeating groups or comma-separated lists. Skills live in the `skills` table and are linked through the pivot tables `opportunity_skill` and `candidate_skill`. They are not stored as a text column.
- **2NF:** Both pivot tables use a composite PK, and their extra columns (`is_required`, `proficiency`) depend on the **whole** key, not on part of it.
- **3NF:** No transitive dependencies. Company name, city and logo are stored once in `companies`, not copied into `opportunities`. A candidate's details are reached through `candidate_profiles`, not repeated on `applications`.
- **Deliberate snapshots (not denormalization):**
  - `applications.resume_path` stores the CV *as submitted*. If the candidate uploads a new CV later, the employer must still see the version they applied with. This is a historical fact, not duplicated data.
  - `applications.status` is the current state, and `application_status_histories` is the full trail. Status is kept on `applications` so that list and filter queries don't need a "latest row per group" subquery. The Service layer updates both in **one transaction**, so they cannot drift apart.

### 4.4 Indexing strategy

The indexes are designed around the queries the app will actually run most often.

| Query (where it runs) | Example `WHERE` / `ORDER BY` | Index |
| --------------------- | ---------------------------- | ----- |
| Public job listing (home page) | `status='published' ORDER BY published_at DESC` | `INDEX(status, published_at)` |
| Filtered search | `status='published' AND city=? AND type=? AND work_mode=?` | `INDEX(status, city, type, work_mode)`. Equality columns come first, ordered from most to least selective in practice. |
| Keyword search | `MATCH(title, description) AGAINST(? IN BOOLEAN MODE)` | `FULLTEXT(title, description)` |
| Filter by skill | `JOIN opportunity_skill ON … WHERE skill_id IN (…)` | `INDEX(skill_id, opportunity_id)` on the pivot |
| Salary filter | `status='published' AND salary_max >= ?` | `INDEX(status, salary_max)` |
| Employer dashboard | `company_id=? AND status=?` | `INDEX(company_id, status)` |
| Auto-close job | `status='published' AND closes_at < NOW()` | `INDEX(status, closes_at)` |
| Applicants for a job | `opportunity_id=? AND status=? ORDER BY created_at` | `INDEX(opportunity_id, status, created_at)` |
| "My applications" | `candidate_id=? ORDER BY created_at DESC` | `INDEX(candidate_id, created_at)` |
| Candidate search (employer, stretch) | `candidate_skill.skill_id=? AND proficiency>=?` | `INDEX(skill_id, proficiency)` |

Rules we follow:

- Every foreign key column has an index (InnoDB requires it, and joins need it).
- We do not add an index without a query that needs it. Each index slows down writes.
- We check new list queries with `EXPLAIN` during code review and make sure they don't show `type=ALL` on large tables.

### 4.5 Integrity rules enforced in the database

| Rule | How it is enforced |
| ---- | ------------------ |
| A candidate cannot apply twice to the same opportunity, even with two simultaneous requests | `UNIQUE(opportunity_id, candidate_id)`. The Service catches the duplicate-key error (SQLSTATE 23000) and returns a friendly validation message. |
| One profile per candidate | `UNIQUE(candidate_profiles.user_id)` |
| No duplicate skills | `UNIQUE(skills.name)`, `UNIQUE(skills.slug)` |
| Salary range is valid | `CHECK (salary_max >= salary_min)` plus FormRequest validation |
| History cannot be lost by deleting a user who changed a status | `changed_by` FK uses RESTRICT. Users are soft-suspended, not hard-deleted, while they have history. |

### 4.6 Application status state machine

```mermaid
stateDiagram-v2
    [*] --> submitted
    submitted --> under_review
    under_review --> shortlisted
    shortlisted --> interview
    interview --> offered
    offered --> hired
    submitted --> rejected
    under_review --> rejected
    shortlisted --> rejected
    interview --> rejected
    offered --> rejected
    submitted --> withdrawn
    under_review --> withdrawn
    shortlisted --> withdrawn
    interview --> withdrawn
    hired --> [*]
    rejected --> [*]
    withdrawn --> [*]
```

- The allowed transitions are defined in **one place**: an `ApplicationStatus` PHP enum with a `canTransitionTo()` method. Both the web and API layers use it.
- `withdrawn` can only be set by the Candidate. Every other transition can only be made by the Employer who owns the opportunity, or by an Admin.
- `hired`, `rejected` and `withdrawn` are terminal states.

---

## 5. RBAC permission matrix

✅ = allowed. **Own** = only on records the user owns. ❌ = denied (HTTP 403).

| Resource / Action                     | Guest | Candidate | Employer | Admin |
| ------------------------------------- | :---: | :-------: | :------: | :---: |
| View published opportunities          | ✅ | ✅ | ✅ | ✅ |
| View draft / closed opportunities     | ❌ | ❌ | Own | ✅ |
| Create / edit opportunity             | ❌ | ❌ | Own company (must be verified to publish) | ✅ |
| Delete (archive) opportunity          | ❌ | ❌ | Own | ✅ |
| Create / edit candidate profile       | ❌ | Own | ❌ | ✅ |
| View candidate profile                | ❌ | Own | Only applicants to own opportunities, or public profiles (S) | ✅ |
| Upload / replace CV                   | ❌ | Own | ❌ | ❌ |
| Download CV                           | ❌ | Own | Snapshot on applications to own opportunities | ✅ |
| Apply to opportunity                  | ❌ | ✅ (once, if published and open) | ❌ | ❌ |
| Withdraw application                  | ❌ | Own (before `offered`) | ❌ | ❌ |
| View applications                     | ❌ | Own | For own opportunities | ✅ |
| Change application status             | ❌ | ❌ | For own opportunities | ✅ |
| See internal pipeline notes           | ❌ | ❌ | For own opportunities | ✅ |
| Create / edit company                 | ❌ | ❌ | Own | ✅ |
| Verify company                        | ❌ | ❌ | ❌ | ✅ |
| Manage skills catalogue               | ❌ | ❌ | ❌ | ✅ |
| Suspend user                          | ❌ | ❌ | ❌ | ✅ |
| Read activity logs                    | ❌ | ❌ | ❌ | ✅ |

**How it is enforced:**

1. **Route middleware** (`auth`, `verified`, `role:employer`) stops the wrong persona early.
2. **Laravel Policies** (`OpportunityPolicy`, `ApplicationPolicy`, `CandidateProfilePolicy`, `CompanyPolicy`) check ownership on every action that reads or writes a record. Controllers call `$this->authorize()` or use `can:` middleware.
3. `Gate::before` grants Admins access. Admins are still logged in `activity_logs`.
4. **Query scoping**: employer list queries always start from the employer's own company, e.g. `$company->opportunities()`, never `Opportunity::all()`. This prevents IDOR leaks even if a policy check is forgotten.
5. Each matrix row gets a Pest/PHPUnit feature test, including the ❌ cases, which must return 403 or 404.

---

## 6. System architecture

### 6.1 Overview

One Laravel monolith serves two kinds of clients:

- **Inertia web app** (main UI): the server routes requests and Vue 3 pages render the data. Inertia passes the data directly, so the web app does not need a separate JSON API.
- **Versioned REST API `/api/v1`** (Week 5): Sanctum token auth for future mobile or partner clients. It uses the **same Services and Policies**, so business rules are never written twice.

```mermaid
flowchart LR
    subgraph Client
      V[Vue 3 page<br/>Inertia]
      M[Mobile / partner<br/>client]
    end
    subgraph Laravel
      RW[routes/web.php]
      RA[routes/api.php<br/>/api/v1]
      MW[Middleware<br/>auth · verified · role · throttle]
      C[Controller<br/>thin]
      FR[FormRequest<br/>validation]
      P[Policy<br/>authorization]
      S[Service / Action<br/>business rules + DB transaction]
      E[Domain Event<br/>e.g. ApplicationStatusChanged]
      Q[Queued Job / Listener<br/>notifications · activity log]
      MD[(Eloquent Models<br/>MySQL)]
      IR[Inertia::render]
      AR[API Resource<br/>JSON]
    end
    V -- XHR / Inertia visit --> RW
    M -- Bearer token --> RA
    RW --> MW
    RA --> MW
    MW --> C
    C --> FR
    FR --> P
    P --> S
    S --> MD
    S --> E
    E --> Q
    Q --> MD
    C --> IR --> V
    C --> AR --> M
```

### 6.2 Layer responsibilities

| Layer | Location | Responsibility | Must **not** |
| ----- | -------- | -------------- | ------------ |
| Routes | `routes/web.php`, `routes/api.php` | Map URLs to controllers and attach middleware | Hold any logic |
| Middleware | `app/Http/Middleware` | Auth, role gate, rate limiting, sharing Inertia props | Query business data |
| Controller | `app/Http/Controllers/{Web,Api/V1}` | Call FormRequest, then Policy, then Service, then return a response | Contain business rules or raw queries |
| FormRequest | `app/Http/Requests` | Validate input shape and types | Check ownership (that belongs to Policies) |
| Policy | `app/Policies` | Decide whether *this user* may do *this action* on *this record* | Change data |
| Service / Action | `app/Services`, `app/Actions` | Business rules, DB transactions, dispatching events | Know about HTTP or Inertia |
| Model | `app/Models` | Relationships, casts, query scopes (`published()`, `forCompany()`) | Orchestrate workflows |
| Event / Listener / Job | `app/Events`, `app/Listeners`, `app/Jobs` | Side effects: notifications, activity logs, scheduled auto-close | Block the HTTP response |
| API Resource | `app/Http/Resources` | Stable JSON contract for `/api/v1` | Leak hidden fields (password, internal notes) |
| Vue pages | `resources/js/Pages/{Candidate,Employer,Admin,Public}` | UI. Receive typed props from Inertia. | Make authorization decisions (the UI only hides buttons; the server enforces) |

### 6.3 Example flow: employer changes an application status

1. `PATCH /employer/applications/{application}/status` → `auth`, `verified`, `role:employer` middleware.
2. `UpdateApplicationStatusRequest` checks that `to_status` is a valid enum value and that `note` is at most 1000 characters.
3. `ApplicationPolicy@updateStatus` checks that the user owns the opportunity's company.
4. `ChangeApplicationStatus` service runs inside `DB::transaction()`:
   - It locks the row (`lockForUpdate`) and checks `canTransitionTo()`.
   - It updates `applications.status` and inserts an `application_status_histories` row.
   - It dispatches `ApplicationStatusChanged` **after commit**.
5. A queued listener sends the in-app notification to the candidate and writes to `activity_logs`.
6. The controller redirects back. Inertia re-renders the pipeline page with a flash message.

### 6.4 Cross-cutting concerns

- **Queues:** use the `database` driver locally and run `php artisan queue:work` in production. Notifications and logs never slow down the HTTP response.
- **Scheduler:** `opportunities:close-expired` runs every hour.
- **File storage:** CVs are stored on the `local` (private) disk and downloaded through a policy-checked controller with a signed, short-lived URL. Company logos go on the `public` disk.
- **Validation of uploads:** CVs must be `mimes:pdf` and `max:2048`. File names are randomized, and the user-supplied file name is never trusted.
- **Rate limiting:** login is limited to 5 attempts per minute, applications to 10 per minute per user, and the API to 60 per minute per token.
- **Front-end performance:** Inertia pages are loaded with `import.meta.glob` (lazy loading), so each page is a separate Vite chunk. Lists are paginated server-side at 15–20 items per page.
- **Code quality:** Laravel Pint (PSR-12), ESLint and Prettier for Vue, and GitHub Actions CI (install, build, Pint, tests) on every PR into `develop`.

---

## 7. Six-week implementation plan

| Week | Deliverables | Exit criteria |
| ---- | ------------ | ------------- |
| **1** | Stack bootstrap (done, PR #1). This RFC and ERD. CI workflow, Pint, ESLint. | RFC approved. CI is green on `develop`. |
| **2** | Modules 1, 2, 3, 5, 6: roles on `users`, role middleware, candidate profile CRUD, skills catalogue (admin), company profile and verification. Migrations and factories for these tables. | Feature tests for profile and company policies pass. Seeders run on a fresh DB. |
| **3** | Modules 7 and 8: opportunity CRUD with draft/publish/close/archive, skill tagging, public listing with search, filters and pagination. All §4.4 indexes. Scheduled auto-close. | `EXPLAIN` shows no full table scans on the 50k-row seed. Search responds in under 300 ms locally. |
| **4** | Modules 4, 9 and 10: CV upload and private download, apply flow with the unique constraint, status state machine, history timeline for both personas. | Duplicate-apply test (including two concurrent requests) passes. Illegal transitions return 422. |
| **5** | Modules 11 and 12, plus the API: queued in-app notifications, admin console (users, companies, moderation), activity logs, `/api/v1` read endpoints with Sanctum and API Resources. | Every row of the RBAC matrix has a passing 403/allow test. API contract documented. |
| **6** | Hardening: N+1 query audit, accessibility pass, error pages, README and demo script, buffer for Stretch items (email digest, saved jobs, KPI dashboard). | Full test suite green. `npm run build` passes. Demo recorded with seeded data. |

### 7.1 Risks and mitigations

| # | Risk | Likelihood | Impact | Mitigation |
| - | ---- | ---------- | ------ | ---------- |
| R1 | Duplicate applications from double-clicks or parallel requests | High | Medium | Unique constraint in the DB, duplicate-key error caught, submit button disabled while the request runs |
| R2 | IDOR: an employer reads another company's applicants or CVs | Medium | **High** | Policies on every route, queries scoped through relationships, negative tests for every matrix row |
| R3 | Slow search as data grows | Medium | Medium | Composite and FULLTEXT indexes (§4.4), pagination, `EXPLAIN` in review, 50k-row synthetic seed for testing |
| R4 | Status table and history table out of sync | Low | High | A single Service writes both in one transaction with a row lock |
| R5 | Scope creep from Stretch items | High | Medium | Mandatory first. Stretch work starts only after the Week 5 exit criteria are met. |
| R6 | Real personal data leaking into the repo, seeds or screenshots | Low | **High** | Synthetic-data policy (§8), `.gitignore` hardening, PR checklist item |
| R7 | Malicious file upload (fake PDF, path traversal) | Medium | High | MIME and size validation, randomized names, private disk, downloads only through a policy-checked controller |
| R8 | Windows/macOS environment differences slowing the team down | Medium | Low | README version matrix, CI as the single source of truth, Herd/Laragon documented |
| R9 | Notification failures blocking user actions | Low | Medium | Queued listeners with retries. A failed job never rolls back the status change. |

---

## 8. Synthetic dataset plan

**Policy:** only fake data is used, always. Data is generated with Faker (`en_US` plus Pakistani city names) on reserved domains (`example.com`, `example.test`). No real names, phone numbers, CVs or employer data are used. Seeded passwords are always `password` and exist only locally.

| Seeder | Volume (local demo) | Volume (performance test) | Notes |
| ------ | ------------------- | ------------------------- | ----- |
| `RoleUserSeeder` | 1 admin, 5 employers, 50 candidates | 1 admin, 500 employers, 20,000 candidates | Fixed logins: `admin@example.com`, `employer@example.com`, `demo@example.com` |
| `SkillSeeder` | 60 skills | 300 skills | Fixed, realistic list (Laravel, Vue, SQL, Figma…) |
| `CompanySeeder` | 5 companies (4 verified) | 500 companies | |
| `OpportunitySeeder` | 40 opportunities, mixed statuses | 50,000 opportunities | 3–6 skills each. Cities: Karachi, Lahore, Islamabad, Remote. |
| `CandidateProfileSeeder` | 50 profiles | 20,000 profiles | 3–8 skills each. CV path points to one bundled dummy PDF. |
| `ApplicationSeeder` | 150 applications | 200,000 applications | Never more than one per (opportunity, candidate). Status history is generated by replaying valid transitions. |

- `php artisan migrate:fresh --seed` gives the demo dataset.
- `php artisan db:seed --class=PerformanceSeeder` gives the large dataset. It inserts in chunks of 1,000 rows and is used only for index and `EXPLAIN` checks.

---

## 9. Open questions for reviewers

1. Should a company support several employer users (`company_user` pivot) in the MVP, or is one owner per company enough until Stretch?
2. Is MySQL FULLTEXT search acceptable for Week 3, or should we plan Laravel Scout + Meilisearch?
3. Should candidates see the *reason* for a rejection, or only the status?
4. Data retention: how long do we keep withdrawn or rejected applications and CV snapshots?
