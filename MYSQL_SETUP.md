# Local PHP/MySQL DMS

1. Copy this project folder into XAMPP's `htdocs` directory and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Import `database.sql` in phpMyAdmin. It creates the `dayongdatabase` database and the app tables, including push subscriptions and scheduled alerts.
3. If your MySQL credentials differ from the XAMPP defaults, update `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` in `db.php`.
4. Open `http://localhost/<project-folder>/signup.php` to create an account. New accounts are always Members.
5. To designate the one Admin, create that account through signup, then run this once in phpMyAdmin's SQL tab, replacing the email:

   ```sql
   UPDATE users SET role = 'admin' WHERE email = 'admin@example.com' LIMIT 1;
   ```

6. Sign in at `login.php`; login redirects to the dashboard. Admins can create, edit, and delete content. Members can view content only. Server-side API checks enforce this even if a Member manually submits a write request.

Passwords are stored as PHP password hashes, not plaintext. If `dayongdatabase.users` was created before the `disabled` field was added, run this once before importing the rest of the schema:

```sql
ALTER TABLE users ADD COLUMN disabled TINYINT(1) NOT NULL DEFAULT 0;
```

The existing `dayong` database is not changed by this setup. No records are copied from it.

## Phone notifications

Announcements, death notices, and schedule changes create in-app notifications immediately. Devices can receive Web Push while the site is closed after the app is hosted on a public HTTPS address, VAPID keys are generated, and each member enables **Phone Alerts** on that device. A browser cannot force sound or bypass the phone's notification, vibration, or Do Not Disturb settings.

1. Keep the push config and private VAPID key outside `htdocs`. On the XAMPP machine, run this from PowerShell and enter a contact email when prompted:

   Run `generate_vapid_keys.bat` from the project folder. It sets the XAMPP OpenSSL configuration before starting PHP and prompts for the contact email.

   The keys are saved to `C:\xampp\private\dayong-push-config.php`. Back up this file securely; do not publish or replace it after members have subscribed.
2. Deploy the site at its final public HTTPS URL. `http://localhost` can be used to develop on that same computer, but phones cannot subscribe to a localhost address on the XAMPP computer. The phone must reach the site through HTTPS.
3. Configure Windows Task Scheduler to run once per minute:

   - **Program/script:** `C:\Windows\System32\cmd.exe`
   - **Arguments:** `/c ""C:\xampp\htdocs\Dayong Apk\run_scheduled_alerts.bat""`
   - **Start in:** `C:\xampp\htdocs\Dayong Apk`
   - Set the task to run whether or not a user is logged in, and do not start a second instance if one is already running.

   This processor sends queued Web Push and creates the scheduled event-time reminders. Keep Apache and MySQL running.
4. Have each member sign in on their phone, tap **Enable Phone Alerts**, and allow notifications. Every device must enable alerts separately. Schedules notify at their saved date and time in the app's `Asia/Manila` timezone; creating or editing a schedule also sends an immediate update.

Until the public HTTPS address and Task Scheduler job are configured, phone push cannot be delivered. The app still saves in-app notifications in MySQL.
