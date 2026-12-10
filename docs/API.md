# Placement Job Portal: REST API v1 Contract

| Field | Value |
| - | - |
| Task | PK-FS-W2-03 |
| Base URL | `{{base_url}}` = `http://127.0.0.1:8000/api/v1` |
| Auth | Laravel Sanctum personal access tokens (`Authorization: Bearer {{token}}`) |
| Format | JSON only. Send `Accept: application/json` (errors are JSON even without it) |
| Postman | `docs/postman/ocms-v1.postman_collection.json` + `docs/postman/ocms-v1.postman_environment.json` |
| Evidence | `docs/postman/newman-run.txt` (28/28 requests, 28/28 assertions passed) and `php artisan test` (82 passed) |

## 1. Conventions

### 1.1 Versioning and naming

- Every route lives under `/api/v1`. A breaking change will ship as `/api/v2`; v1 keeps working.
- Resources are plural nouns (`/opportunities`, `/applications`). The HTTP verb carries the action.
- The only verb-style sub-resource is `POST /opportunities/{id}/apply`. Applying is a domain action that creates an `application`.
- `PUT` replaces the editable fields, so the full payload is required. Partial `PATCH` is not offered in v1.

### 1.2 Response envelopes

All success bodies come from Laravel `JsonResource` classes in `app/Http/Resources/V1`. Raw Eloquent models are never returned.

Single resource:

```json
{ "data": { "id": 41, "title": "API Intern" } }
```

Paginated collection (`?page=`, `?per_page=` between 1 and 50, default 15):

```json
{
  "data": [ { "id": 29, "title": "QA Engineer" } ],
  "links": { "first": "...?page=1", "last": "...?page=8", "prev": null, "next": "...?page=2" },
  "meta": { "current_page": 1, "last_page": 8, "per_page": 5, "total": 38, "from": 1, "to": 5, "path": "..." }
}
```

Error (every 4xx). `errors` is present only on 422:

```json
{ "message": "Human readable reason", "errors": { "field": ["Rule message"] } }
```

### 1.3 Status codes

| Code | When | Body |
| - | - | - |
| 200 | Read or update succeeded | `{ data }` |
| 201 | Resource created (opportunity, application, first-time profile) | `{ data }` |
| 204 | Delete or logout succeeded | empty |
| 401 | Missing, invalid, expired or revoked token; wrong login credentials | `{ message }` |
| 403 | Authenticated but not allowed: wrong role, token lacks the ability, not the owner, opportunity not open, suspended | `{ "message": "This action is unauthorized." }` |
| 404 | Unknown id, or an unpublished opportunity you do not own (existence is not leaked) | `{ "message": "Resource not found." }` |
| 405 | Wrong HTTP verb | `{ message }` |
| 409 | Duplicate application by the same candidate | `{ "message": "You have already applied to this opportunity." }` |
| 422 | Validation failed | `{ message, errors }` |
| 429 | Rate limit hit (login 6/min, apply 10/min, authenticated API 60/min) | `{ message }` + `Retry-After` header |

The 404 handler hides internal class names. Laravel's default `No query results for model [App\Models\Opportunity]` never reaches clients.

### 1.4 Authentication and scoped tokens

1. `POST /auth/login` returns a Sanctum token that **expires after 7 days** (`SANCTUM_TOKEN_EXPIRATION`, in minutes).
2. Each token carries **abilities** based on the user's role, and every route checks both the role and the ability:

| Role | Token abilities |
| - | - |
| candidate | `profile:read`, `profile:write`, `applications:read`, `applications:write` |
| employer | `opportunities:write`, `applications:read` |
| admin | `*` |

3. Ownership is checked per record by Laravel Policies (`OpportunityPolicy`, `ApplicationPolicy`), so a valid employer token still gets 403 on another company's opportunity.
4. `POST /auth/logout` revokes only the current token. Other devices stay signed in.

### 1.5 Field filtering

| Resource | Exposed | Never exposed |
| - | - | - |
| `UserResource` | id, name, email, role, email_verified | password, remember_token, suspended_at, timestamps |
| `CompanyResource` | id, name, slug, industry, city, website, is_verified | owner_id, verified_at, deleted_at |
| `OpportunityResource` | id, title, slug, description, type, work_mode, city, salary{min,max,currency}, status, dates, company, skills | company_id, posted_by, deleted_at |
| `CandidateProfileResource` | id, headline, summary, city, experience_years, education_level, is_public, has_resume, skills, user | resume_path (private storage path), user_id |
| `ApplicationResource` | id, status, cover_letter, applied_at, withdrawn_at, opportunity, candidate, history | resume_path snapshot, internal employer notes (only for the owning employer) |

## 2. Endpoints

| # | Method | Path | Auth | Role / ability | Success |
| - | - | - | - | - | - |
| 1 | POST | `/auth/login` | none | any | 200 |
| 2 | POST | `/auth/logout` | Bearer | any | 204 |
| 3 | GET | `/auth/me` | Bearer | any | 200 |
| 4 | GET | `/opportunities` | none | public | 200 |
| 5 | GET | `/opportunities/{id}` | optional | public if published | 200 |
| 6 | POST | `/opportunities` | Bearer | employer, `opportunities:write` | 201 |
| 7 | PUT | `/opportunities/{id}` | Bearer | employer owner, `opportunities:write` | 200 |
| 8 | DELETE | `/opportunities/{id}` | Bearer | employer owner, `opportunities:write` | 204 |
| 9 | GET | `/candidate/profile` | Bearer | candidate, `profile:read` | 200 |
| 10 | PUT | `/candidate/profile` | Bearer | candidate, `profile:write` | 201 / 200 |
| 11 | POST | `/opportunities/{id}/apply` | Bearer | candidate, `applications:write` | 201 |
| 12 | GET | `/applications` | Bearer | candidate or employer, `applications:read` | 200 |

### 2.1 POST /auth/login

Request:

```json
{ "email": "employer@example.com", "password": "password", "device_name": "postman" }
```

200 response (real output, token redacted):

```json
{
  "data": {
    "token": "12|Xx...redacted...Yy",
    "token_type": "Bearer",
    "expires_at": "2026-12-17T13:03:33+00:00",
    "abilities": ["opportunities:write", "applications:read"],
    "user": { "id": 2, "name": "Demo Employer", "email": "employer@example.com", "role": "employer", "email_verified": true }
  }
}
```

Errors:
- **401** `{ "message": "Invalid credentials." }`. The same message is returned for an unknown email and a wrong password, so attackers cannot enumerate users.
- **403** if the account is suspended.
- **422** if `email`, `password` or `device_name` is missing or invalid.
- **429** after 6 attempts per minute.

### 2.2 POST /auth/logout

Revokes the token in the `Authorization` header. Returns **204**. Calling `/auth/me` with the same token afterwards returns **401**.

### 2.3 GET /auth/me

**200** `{ "data": UserResource }`. Returns **401** without a valid token.

### 2.4 GET /opportunities

Public, paginated list of **active** opportunities: published and not past `closes_at`.

| Query | Type | Example |
| - | - | - |
| `q` | string, matches title or description | `q=laravel` |
| `city` | string | `city=Lahore` |
| `type` | `full_time`, `part_time`, `internship`, `contract` | `type=internship` |
| `work_mode` | `onsite`, `remote`, `hybrid` | `work_mode=remote` |
| `skill_id` | integer, existing skill | `skill_id=2` |
| `min_salary` | integer, matches `salary_max >= value` | `min_salary=80000` |
| `per_page`, `page` | integers | `per_page=5&page=2` |

**200** paginated envelope (§1.2). Each item looks like this (real output, shortened):

```json
{
  "id": 29,
  "title": "QA Engineer",
  "slug": "qa-engineer-iiacrxh7",
  "description": "Occaecati numquam qui quia quo neque...",
  "type": "contract",
  "work_mode": "remote",
  "city": "Lahore",
  "salary": { "min": 60000, "max": 90000, "currency": "PKR" },
  "status": "published",
  "published_at": "2026-12-08T12:59:56+00:00",
  "closes_at": "2026-12-21T12:59:56+00:00",
  "company": { "id": 4, "name": "Bins, Koelpin and Reichert", "slug": "bins-koelpin-and-reichert-axioq", "industry": "Telecom", "city": "Lahore", "website": "https://bins-koelpin-and-reichert.example.com", "is_verified": true },
  "skills": [ { "id": 7, "name": "Tailwind CSS", "is_required": true } ],
  "created_at": "2026-12-10T12:59:56+00:00",
  "updated_at": "2026-12-10T12:59:56+00:00"
}
```

Errors: **422** for an invalid filter, for example `type=freelance`.

### 2.5 GET /opportunities/{id}

**200** `{ "data": OpportunityResource }` with `company` and `skills`.
**404** if the id is unknown, or if the opportunity is a draft, closed or archived and the caller is not its owner.

### 2.6 POST /opportunities (employer)

Request:

```json
{
  "title": "API Intern",
  "description": "Synthetic opportunity.",
  "type": "internship",
  "work_mode": "remote",
  "city": null,
  "salary_min": 40000,
  "salary_max": 60000,
  "currency": "PKR",
  "closes_at": "2027-01-10",
  "status": "published",
  "skills": [ { "id": 1, "is_required": true } ]
}
```

| Field | Rules |
| - | - |
| title | required, max 150 |
| description | required, max 10000 |
| type, work_mode | required enums (see §2.4) |
| city | required unless `work_mode` is `remote` |
| salary_min, salary_max | optional integers; `salary_max >= salary_min` |
| currency | required, 3 uppercase letters |
| closes_at | optional date after today |
| status | `draft`, `published` or `closed`. `published` requires an admin-verified company |
| skills | array of `{ id, is_required }`, max 15, existing skill ids |

`company_id`, `posted_by`, `slug` and `published_at` are set by the server and cannot be sent.

**201** `{ "data": OpportunityResource }`.

Errors:
- **401** without a token.
- **403** for a candidate token, an employer token without `opportunities:write`, or an employer with no company.
- **422** for invalid input (real output below), or for `status` when the company is not verified yet.

```json
{
  "message": "The title field is required. (and 7 more errors)",
  "errors": {
    "title": ["The title field is required."],
    "type": ["The selected type is invalid."],
    "city": ["The city field is required unless work mode is in remote."],
    "salary_max": ["The salary max field must be greater than or equal to 9."]
  }
}
```

### 2.7 PUT /opportunities/{id} (owner)

Same body and rules as §2.6. Returns **200** `{ "data": OpportunityResource }`.
**403** when the caller does not own the opportunity's company (Employer A editing Employer B's job). **404** for an unknown id. **422** for invalid input.

### 2.8 DELETE /opportunities/{id} (owner)

Archives and soft-deletes the opportunity, so existing applications keep their history. Returns **204**. **403** for a non-owner, **404** for an unknown id.

### 2.9 GET /candidate/profile

**200** `{ "data": CandidateProfileResource }` with `skills[].proficiency` and `user`.
**404** `{ "message": "Candidate profile not created yet." }` before the first `PUT`. **403** for an employer token.

### 2.10 PUT /candidate/profile

Upsert. Returns **201** when this call creates the profile and **200** when it updates it.

```json
{
  "headline": "Aspiring Full-Stack Developer",
  "summary": "Synthetic candidate summary.",
  "city": "Lahore",
  "experience_years": 1,
  "education_level": "bachelors",
  "is_public": true,
  "skills": [ { "id": 1, "proficiency": 4 }, { "id": 2, "proficiency": 3 } ]
}
```

Rules:
- `headline` is required (max 150).
- `experience_years` is required (0 to 60).
- `education_level` is one of `matric`, `intermediate`, `bachelors`, `masters`, `doctorate`.
- `is_public` is a required boolean.
- `skills[].proficiency` is between 1 and 5.

Returns **422** for invalid input.

### 2.11 POST /opportunities/{id}/apply (candidate)

Request (optional body): `{ "cover_letter": "max 5000 characters" }`.

**201** (shape from `ApplicationResource`; the nested opportunity is shortened):

```json
{
  "data": {
    "id": 125,
    "status": "submitted",
    "cover_letter": "Synthetic cover letter from Postman.",
    "applied_at": "2026-12-10T13:01:12+00:00",
    "withdrawn_at": null,
    "opportunity": { "id": 41, "title": "API Intern (Postman, updated)" },
    "history": [ { "from_status": null, "to_status": "submitted", "note": null, "changed_at": "2026-12-10T13:01:12+00:00" } ]
  }
}
```

Errors:
- **409** `{ "message": "You have already applied to this opportunity." }`: see §3.
- **403** if the caller is not a candidate, has no profile yet, or the opportunity is not active (draft, closed or expired).
- **404** for an unknown id.
- **422** if the cover letter is too long.
- **429** after 10 applies per minute.

### 2.12 GET /applications

Scoped by persona:
- A **candidate** sees only their own applications. Internal employer notes are removed from `history`.
- An **employer** sees only applications to their own company's opportunities, with full history and the candidate profile.

Query: `status` (one of `submitted`, `under_review`, `shortlisted`, `interview`, `offered`, `hired`, `rejected`, `withdrawn`), `per_page`, `page`.
Returns **200** with the paginated envelope. **401** without a token, **422** for an invalid `status`.

## 3. Duplicate applications (409)

1. `ApplicationService::apply()` first checks whether this candidate already applied, and returns **409** quickly.
2. Two parallel requests can both pass that check. The real guard is the database constraint `UNIQUE(opportunity_id, candidate_id)`. The losing insert raises `UniqueConstraintViolationException`, which the service turns into the same **409** response. The client never sees a 500, and the table never gets a second row.
3. The application row and its first `application_status_histories` row are written in one transaction.

## 4. Postman

### 4.1 Files and variables

- `docs/postman/ocms-v1.postman_collection.json`: 28 requests in 6 folders. Every request has a `pm.test` assertion script.
- `docs/postman/ocms-v1.postman_environment.json`: environment variables.

| Variable | Purpose |
| - | - |
| `base_url` | `http://127.0.0.1:8000/api/v1` |
| `token` | Bearer token used by every authenticated request. The login requests set it automatically |
| `employer_token`, `employer2_token`, `candidate_token` | Per-persona tokens saved by the login scripts |
| `employer_email`, `employer2_email`, `candidate_email`, `password` | Synthetic seeded logins (`password` is marked secret) |
| `opportunity_id`, `application_id` | Captured from 201 responses and reused by later requests |
| `closes_at` | Set by a pre-request script to today + 1 month |

### 4.2 How to run

1. `php artisan migrate:fresh --seed`, then `php artisan serve`.
2. In Postman, import both JSON files and select the **Placement Job Portal - local** environment.
3. Choose **Run collection**, keeping the default order.

From the command line:

```
npx newman run docs/postman/ocms-v1.postman_collection.json -e docs/postman/ocms-v1.postman_environment.json
```

### 4.3 What the collection proves

| Folder | Checks |
| - | - |
| 1. Auth | 401 wrong password, 422 validation, 200 login (token saved, no password in user), 200 me |
| 2. Opportunities | 201 create (no `company_id` / `posted_by` / `owner_id` leaked), 422 error contract, 200 update, 401 without token |
| 3. Public catalogue | 200 paginated with `data` / `links` / `meta` and the filter applied, 200 show, 404 without model names, 422 bad filter |
| 4. Candidate | 200 profile (no `resume_path`), 200 update, 422 invalid, 403 candidate creating a job, **201 apply**, **409 duplicate apply**, 200 my applications |
| 5. Cross-tenant | Second employer gets **403** on PUT and DELETE of the first employer's opportunity, and the applications list excludes other companies |
| 6. Cleanup | 204 delete, 204 logout, 401 with the revoked token |

### 4.4 Verification results

Newman against a running server on MySQL 8.4.8 after `migrate:fresh --seed` (full log in `docs/postman/newman-run.txt`):

```
requests       28 executed   0 failed
test-scripts   28 executed   0 failed
assertions     28 executed   0 failed
```

PHPUnit (`php artisan test`, in-memory SQLite) passed with 82 tests and 289 assertions. API suites:

- `Api/V1/AuthApiTest`: token shape and abilities, 401, 422, 403 suspended, logout revocation, JSON 401
- `Api/V1/OpportunityApiTest`: pagination meta, filters, 404 without model leak, 201, 422, unverified publish, Employer A gets 403 on B, 200/204, wrong persona, missing ability, 401
- `Api/V1/CandidateAndApplicationApiTest`: profile 404/201/200, 422, wrong persona, apply 201 then 409, 403 for a draft or no profile, 404, persona-scoped lists that hide internal notes from candidates
