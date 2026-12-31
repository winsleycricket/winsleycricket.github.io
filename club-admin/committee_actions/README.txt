COMMITTEE ACTION REGISTER - LOCAL PHP/SQLITE APP
================================================
Designed for an individual trusted Windows computer, offline. Requires
PHP 8.1+ (8.4 recommended) with PDO SQLite enabled. No MySQL required.

FEATURES
- Secure administrator sign-in (single admin, created during setup)
- Create actions with unique reference, date raised, title, details,
  responsible person, optional deadline, status
- Status: Open, In progress, On hold, Closed
- Add dated progress notes with author; notes are retained in history
- Close and reopen actions; record date closed
- Dashboard counts for active, overdue and completed actions
- Search, filters, editing and CSV export of action summary
- All data stored in private/committee.sqlite

FIRST-TIME SETUP (Windows Command Prompt)
1. Extract this ZIP to e.g. C:\Users\bph00\CommitteeActions
2. Open Command Prompt in the extracted committee_actions folder
3. Check SQLite: C:\Users\bph00\php\php.exe -r "print_r(PDO::getAvailableDrivers());"
   It must include sqlite. If your PHP is elsewhere, adjust the path.
4. Run: C:\Users\bph00\php\php.exe setup.php
5. Enter admin username and password of at least 12 characters.
   NOTE: password entry is visible during this one-off setup.
6. Run: C:\Users\bph00\php\php.exe -S 127.0.0.1:8001 -t public
7. Open http://127.0.0.1:8001 in your browser and sign in.
8. Ctrl+C in Command Prompt stops the local PHP server.

Always keep the 'private' directory OUTSIDE the web document root.
Do not bind the PHP built-in development server to public interfaces.
Do not upload the app to a public internet server as-is.

BACKUPS: Stop the PHP server, then copy private/committee.sqlite regularly
into secure, preferably encrypted, offline backup storage. Keep the copy
private as it may contain committee or other personal information.

CSV: Exports an action summary. Progress history is retained in SQLite
and displayed on each individual action, but NOT included in CSV export.

NOTE: Editing an action changes its current fields. Progress notes retain a
separate historical timeline, but edits to the main action fields are not
audit-logged. For meeting-grade records, add a progress update explaining
significant changes before editing the main action.
