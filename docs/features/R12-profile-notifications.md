# Feature R12 — Profile & Notifications (Backend & Viva Documentation)

**Requirement ID:** `R12`  
**Requirement:** Students can manage profile and notifications (update contact details, view lost/found history, set notification preferences; email alerts on matches and claim updates)  
**Actor:** Student (`users.role = 'student'`)

---

## 1. MVC Architecture & File Inventory

| Layer | File | Responsibility |
| :--- | :--- | :--- |
| **Migration** | `database/migrations/2026_12_10_000002_create_notification_preferences_table.php` | Creates `notification_preferences` (1:1 with `users`) |
| **Model** | `app/Models/NotificationPreference.php` | Stores `email_on_match` & `email_on_claim_update`; `forUser()` helper |
| **Notifications** | `app/Notifications/LostItemMatchedNotification.php` & `ClaimStatusUpdatedNotification.php` | Mail notifications gated by `NotificationPreference` |
| **Form Requests** | `app/Http/Requests/Profile/UpdateProfileRequest.php` & `UpdateNotificationPreferencesRequest.php` | Validates contact details & boolean toggles |
| **Controller** | `app/Http/Controllers/ProfileController.php` | `show()`, `update()`, `history()`, `notifications()`, `updateNotifications()` |
| **Routes** | `routes/modules/r12_profile_notifications.php` | Auto-loaded by `routes/web.php` |
| **Views & CSS** | `resources/views/profile/{show,history,notifications}.blade.php`, `partials/navbar.blade.php`, `public/css/modules/profile.css` | Tabbed student profile, history, and notification UI |
| **Tests & Seeder** | `tests/Feature/R12ProfileNotificationTest.php`, `database/factories/NotificationPreferenceFactory.php`, `database/seeders/R12ProfileSeeder.php` | Feature tests & demo data |

---

## 2. Database Schema (`notification_preferences`)

- **`user_id`** (`BIGINT UNSIGNED`, `UNIQUE`, FK &rarr; `users.id`, `ON DELETE CASCADE`): Enforces the `1 : 1` relationship from the class diagram.
- **`email_on_match`** (`BOOLEAN`, default `true`): Controls match alert emails.
- **`email_on_claim_update`** (`BOOLEAN`, default `true`): Controls claim decision emails.

---

## 3. Backend Code Walkthrough (Viva Reference)

### 3.1 Conflict-Free Design
- `app/Models/User.php` was **not edited**; instead, `NotificationPreference::forUser($userId)` uses `firstOrCreate(['user_id' => $userId], ['email_on_match' => true, 'email_on_claim_update' => true])`.
- `ProfileController::history()` checks `Schema::hasTable(...)` before querying `lost_reports` (R1), `found_items` (R6), and `claim_requests` (R17), so R12 never crashes even if deployed standalone.

### 3.2 Email Alert Gating (`LostItemMatchedNotification` & `ClaimStatusUpdatedNotification`)
- Both classes implement Laravel's `Notification` interface and inspect `NotificationPreference::forUser($notifiable->id)` inside `via($notifiable)`:
  - If the preference flag is `true`, `via()` returns `['mail']`.
  - If `false`, `via()` returns `[]`, suppressing the email cleanly without changing caller code.

### 3.3 `ProfileController` Actions
- **`show()` & `update()`:** Displays and updates `name`, `student_id`, `department`, and `phone` (university `email` is read-only).
- **`history()`:** Aggregates the student's latest 20 Lost Reports, Found Items registered, and Claim Requests in one tabbed page.
- **`notifications()` & `updateNotifications()`:** Uses `$request->boolean('email_on_match')` and `$request->boolean('email_on_claim_update')` so unchecked HTML checkboxes cleanly persist as `false`.

---

## 4. Likely Viva Questions & Answers

1. **Q: How does Laravel handle unchecked checkboxes in `updateNotifications()`?**  
   **A:** Unchecked HTML checkboxes are omitted from the HTTP request payload. Using `$request->boolean('email_on_match')` returns `false` when omitted and `true` when `'1'` is submitted.
2. **Q: How do you enforce the 1-to-1 relationship between `User` and `NotificationPreference`?**  
   **A:** At the database level via `->unique()` on `notification_preferences.user_id`, and at the application level via `NotificationPreference::forUser($userId)` (`firstOrCreate`).
3. **Q: How are email alerts suppressed when a student opts out?**  
   **A:** Inside `LostItemMatchedNotification::via()` and `ClaimStatusUpdatedNotification::via()`, we check the student's `NotificationPreference` row and return `['mail']` only when enabled, or `[]` when disabled.
