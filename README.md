# Campus Print Centre

Android Java/XML client + PHP/MySQL REST API. Two seeded roles only: `requester` and `operator`.

## Database
1. Create a MySQL database and user in AwardSpace.
2. Import `backend/schema.sql` using phpMyAdmin.
3. Edit `backend/api/config.php` with the AwardSpace MySQL host, database, username and password.
4. Upload the contents of `backend/` to your public web directory. Ensure PHP can write to `backend/storage/pdfs/` (normally permission 0750 or host-recommended permissions).
5. Use HTTPS. The `storage` directory is denied direct web access; PDFs are streamed only through the authenticated API.

## API actions
- `POST ?action=login` JSON `{ "username":"...", "password":"..." }`
- `GET ?action=me` with Bearer token
- `POST ?action=logout`
- `POST ?action=submit` multipart fields `document_title`, `page_count`, `copies`, `print_mode` (`black_white` or `colour`), and exactly one `pdf`
- `GET ?action=list` (requester sees own active jobs; operator sees all active jobs)
- `GET ?action=list&history=1` (operator cancelled history only)
- `POST ?action=edit` JSON `request_id`, `document_title`, `page_count`, `copies`, `print_mode` (owner's pending jobs only)
- `POST ?action=cancel` JSON `request_id` (owner's pending jobs only; sets `delete_at`, never deletes)
- `POST ?action=status` JSON `request_id`, `status` (operator only; pending -> in_progress -> ready)
- `GET ?action=file&request_id=ID` (operator or owning requester only; PDF streamed through API)

## Android
Open the `android/` folder in Android Studio. In `Api.java`, replace `BASE_URL` with the real public HTTPS URL, e.g. `https://your-subdomain.example/api/index.php`. Do not use localhost or an IP address. Sync Gradle and run on an emulator/device.

The Android client source is a starter implementation. Before final submission, complete the PDF viewer download/open action and pending-job edit UI, then test the APK against the deployed API. The API already enforces edit ownership, cancellation ownership, operator-only status updates, valid status transitions and protected PDF retrieval.

## Security / records
- Exactly two user rows are seeded by the SQL script.
- Passwords are stored using PHP `password_hash()`.
- API tokens are random and stored as SHA-256 hashes.
- Jobs are never hard-deleted. Cancellation sets `delete_at`; uploaded files and job details remain.
- Foreign keys use `ON DELETE RESTRICT`, not cascading deletion.
- Active lists always filter `delete_at IS NULL`.
- Use HTTPS in production; configure request size limits and backups with your hosting provider.
