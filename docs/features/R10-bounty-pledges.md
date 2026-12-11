# Feature R10 — Bounty Pledges (Backend & Viva Documentation)

**Requirement ID:** `R10`  
**Requirement:** Students can pledge rewards for lost items (pledge only, no payment gateway)  
**Actor:** Student (`users.role = 'student'`)  
**Status Lifecycle:** `active` &rarr; `fulfilled` | `withdrawn`

---

## 1. MVC Architecture & File Inventory

| Layer | File | Responsibility |
| :--- | :--- | :--- |
| **Migration** | `database/migrations/2026_12_10_000001_create_bounty_pledges_table.php` | Creates `bounty_pledges` table |
| **Model** | `app/Models/BountyPledge.php` | Relationships, scopes, `withdraw()`, amount & badge helpers |
| **Policy** | `app/Policies/BountyPledgePolicy.php` | Ownership enforcement (`user_id === bountyPledge->user_id`) |
| **Form Requests** | `app/Http/Requests/BountyPledge/StoreBountyPledgeRequest.php` & `UpdateBountyPledgeRequest.php` | Validates reward amount, message, and report ownership |
| **Controller** | `app/Http/Controllers/BountyPledgeController.php` | Bounty Board CRUD + `withdraw()` |
| **Routes** | `routes/modules/r10_bounty_pledges.php` | Auto-loaded by `routes/web.php` |
| **Views & CSS** | `resources/views/bounties/{index,create,edit,show}.blade.php`, `partials/`, `public/css/modules/bounties.css` | Isolated Bounty Board UI |
| **Tests & Seeder** | `tests/Feature/R10BountyPledgeTest.php`, `database/factories/BountyPledgeFactory.php`, `database/seeders/R10BountyPledgeSeeder.php` | Feature tests & demo data |

---

## 2. Database Schema (`bounty_pledges`)

- **`user_id`** (`BIGINT UNSIGNED`, FK &rarr; `users.id`, `ON DELETE CASCADE`): Student offering the reward.
- **`lost_report_id`** (`BIGINT UNSIGNED`, indexed): Links to `lost_reports.id` (R1). Left as an indexed column rather than a hard FK so R10 can migrate in any order without dependency errors.
- **`amount`** (`DECIMAL(10, 2)`): Pledged reward amount.
- **`currency`** (`VARCHAR(10)`, default `'BDT'`).
- **`message`** (`TEXT`, nullable): Optional note to the finder.
- **`status`** (`ENUM('active', 'fulfilled', 'withdrawn')`, default `'active'`).
- **`pledged_at`** (`TIMESTAMP`, default `CURRENT_TIMESTAMP`).

---

## 3. Backend Code Walkthrough (Viva Reference)

### 3.1 `app/Models/BountyPledge.php`
- **Relationships:** `user()` (`belongsTo(User::class)`) and `lostReport()` (`belongsTo(LostReport::class)`).
- **`withdraw()`:** Matches `+ withdraw()` in the class diagram by setting `status = 'withdrawn'`.
- **`scopeFilter($query, $filters)`:** Searches `message` or the linked `LostReport` (`item_name`, `location`) via `orWhereHas('lostReport', ...)`, plus `status` and `mine` filters.

### 3.2 `app/Http/Requests/BountyPledge/StoreBountyPledgeRequest.php`
- Validates `lost_report_id` with a scoped `Rule::exists('lost_reports', 'id')->where(fn ($q) => $q->where('user_id', $this->user()->id))` so a student **cannot** pledge a bounty on someone else's lost report.
- Enforces `amount` (`numeric|min:50|max:100000`).

### 3.3 `app/Http/Controllers/BountyPledgeController.php`
- **`index()`:** Computes summary counts (`total`, `active`, `fulfilled`, `withdrawn`, and total active BDT pool) in a single grouped SQL query (`SELECT status, COUNT(*) as total, COALESCE(SUM(amount), 0) as sum_amount ... GROUP BY status`).
- **`store()`:** Creates an `active` pledge with `pledged_at = now()` and clearly states it is pledge-only (no payment gateway, per SRS Section 1.2).
- **`withdraw()`:** Authorizes `update` via `BountyPledgePolicy` and calls `$bounty->withdraw()`.

---

## 4. Likely Viva Questions & Answers

1. **Q: Why is there no payment gateway integration in R10?**  
   **A:** Per SRS Section 1.2 (Scope), financial payment gateways are explicitly out of scope — FoundIT bounties are **pledges only**, settled in person after verified handover.
2. **Q: How do you prevent a student from pledging a bounty on another student's lost report?**  
   **A:** `StoreBountyPledgeRequest` scopes `Rule::exists('lost_reports', 'id')` with `->where('user_id', $this->user()->id)`, and `BountyPledge::availableLostReportsForUser()` only lists the logged-in student's own open reports.
