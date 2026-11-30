Hostel Complaint Box: Project Plan
Nov 3, 2026 · @Someone
Overview
We are building a hostel complaint portal where a student reports a problem once, only that hostel's warden and caretaker see it, and everyone can watch it move from Pending to Done.
Who uses it
• Students log in with a college email, pick a common issue, add proof if it is urgent, and confirm when it is fixed.
• Caretakers and wardens see only their own hostel's complaints, accept them, update progress and mark work complete.
• Admin (a university office or the project team) creates hostels, staff accounts, the common-issue list and emergency contacts.
Three ideas the whole design rests on
1.  Hostel isolation. Every complaint stores a hostel_id, and every query is filtered by the logged-in user's hostel. This one rule is what makes "Hostel B's issue goes only to Hostel B's staff" true.
2.  One issue, many voices. Common problems are pre-written. Students who face the same problem press "Me too" and add their room number instead of filing a duplicate.
3.  No gaming the system. Urgency is only a claim until proof is accepted, and a complaint closes only when the student confirms or 3 days pass in silence.
Build in three phases
Phase
What goes in
Why this order
1. Core
Signup and login, hostel-wise complaints, common issues, "Me too", status board, staff actions, student confirmation, emergency page
Without these there is no product, and every later feature sits on top of them
2. Trust and ranking
Urgency with proof, severity ranking, 3-day auto-close job, email notifications
Ranking needs the Phase 1 data (statuses, supporters, dates) to rank anything
3. Polish
Admin panel, charts for wardens, private complaints, SOS button, mobile install
Nice to have; cut these first if time runs short
Phase 1 is the real project. If time runs short, cut from the bottom of Phase 3 upward and keep everything above it.
Roles and permissions
There are four roles, stored in one role column of the users table and checked on the server for every single action.
Action
Student
Caretaker
Warden
Admin
Create a complaint
Own hostel
No
No
No
Press "Me too"
Own hostel
No
No
No
See complaints
Own hostel, plus own
Own hostel
Own hostel
All hostels
Accept a complaint (move to In Progress)
No
Yes
Yes
Yes
Mark work complete
No
Yes
Yes
Yes
Confirm the fix
Reporter only
No
No
No
Review urgency proof
No
Suggest
Final say
Yes
Manage hostels, staff, issue list, emergency contacts
No
No
No
Yes
Three rules keep this safe:
• Staff accounts are created by the admin only. If anyone could sign up as a warden, hostel separation would mean nothing.
• The signup form cannot choose a role. Everyone who signs up is a student, and the server sets that, not the form.
• A user belongs to exactly one hostel (users.hostel_id). If one warden later covers two hostels, add a small link table at that point instead of designing for it now.
Database design
Twelve tables cover the whole project, and the complaints table is the hub that most of the others point to.
  
The highlighted complaints table is the hub: a hostel and a student point to it, and the Me too, history, proof and notification tables each hang off one complaint.
What each table stores
Table
What it stores
Main columns
hostels
One row per hostel
id, name, code
users
Everyone who can log in. Student-only fields stay empty for staff
id, email, password_hash, role, full_name, phone, hostel_id, roll_no, branch, year, room_no, is_verified, is_active
categories
Water, Canteen, Cleanliness, Room, Furniture, Electricity, Internet/LAN, Other
id, name
issue_templates
The pre-written common issues, such as "LAN not working"
id, category_id, title, is_shared, is_active
complaints
One row per reported problem
id, hostel_id, user_id, category_id, template_id, title, description, location_note, status, urgency_asked, urgency_final, created_at, resolved_at, closed_at
complaint_supporters
Every "Me too", with the room number
complaint_id, user_id, room_no, note, created_at
complaint_updates
History of status changes and staff remarks; feeds the progress timeline
complaint_id, user_id, old_status, new_status, message, created_at
complaint_proofs
Uploaded proof files (the file name on disk, not the file itself)
complaint_id, user_id, stored_name, original_name, mime_type, size_bytes, review_status, reviewed_by
notifications
In-app popups and the bell counter
user_id, complaint_id, message, is_read, created_at
emergency_contacts
Phone numbers per hostel or campus-wide
hostel_id (empty = campus-wide), label, phone, sort_order, verified_on
auth_tokens
Email-verification and password-reset links, stored as hashes
user_id, token_hash, purpose, expires_at, used_at
login_attempts
Logins, used to slow down password guessing
email, ip_address, success, attempted_at
Rules to build into the database
• A foreign key on every _id column, so a complaint can never point to a hostel that does not exist.
• A unique pair (complaint_id, user_id) on supporters, so one student can support a complaint only once.
• Unique users.email and users.roll_no.
• Statuses come from a fixed list: pending, in_progress, resolved, closed, rejected.
• An index on complaints (hostel_id, status), because almost every page asks for exactly that.
Two design choices worth knowing
• hostel_id sits on the complaint even though it could be found through the student. If a student changes hostel later, the complaint stays where it happened.
• is_shared on an issue template separates hostel-wide problems ("LAN down on 2nd floor": everyone adds Me too) from personal ones ("my fan is broken": each student files their own).
Optional later table: allotments (roll_no, hostel_id, room_no), only if the hostel office ever shares such a list. For now hostel and room are self-reported.
How each feature works
For each feature: what the student sees, what the staff see, and what the PHP code must enforce.
Common issues (the pre-written list)
• The list lives in the issue_templates table and is loaded from a seed file when you set the project up. Students see it as fixed, but the admin can edit it without touching code.
• On the complaint form the student picks a category, then one of its common issues. "Other (write your own)" is always the last choice.
• Hostel and room come from the student's profile, so they never type them. They can add a short location note such as "2nd floor corridor".
• Before saving, PHP looks for an open complaint in the same hostel with the same issue. If the issue is marked shared, the form shows that complaint and says "Same problem? Press Me too instead."
"Me too" with room numbers
• One button, plus a small box for the room number (pre-filled, editable) and an optional note.
• A student can press it once per complaint, and the database enforces that.
• Staff see "34 students affected" and the list of rooms, so the caretaker can fix everything in one visit.
• Supporters get the same notifications as the reporter.
Severity ranking
Each complaint gets a score from three parts, and staff see the list sorted by score, highest first.
Part
How it is counted (starting values)
Why
Urgency
Normal 10, High 30, Critical 60. Counted only after the proof is accepted; until then the complaint counts as Normal
Stops anyone from marking everything Critical
Time
2 points per full day since it was filed, capped at 40
Old problems rise slowly so they are never forgotten, but cannot beat a verified emergency forever
Support
1 point per Me too, capped at 30
A problem hitting many rooms matters more
Example: LAN down on a floor, 12 Me toos, 3 days old, High and verified scores 30 + 6 + 12 = 48. One broken tube light, 1 day old, Normal scores 10 + 2 + 0 = 12.
• The score is calculated when the list loads and never stored, because the time part changes every day.
• Staff can switch between "By severity" and "Newest first".
• These weights are a starting guess. Show one warden five sample complaints, ask them to rank by hand, and adjust the weights until your list matches theirs.
Urgency and proof
1.  The student picks Normal, High or Critical. Normal needs no proof.
2.  High or Critical needs at least one proof file. Without it the form refuses to submit, and PHP checks this again on the server.
3.  The complaint is saved with the urgency the student asked for but counted as Normal, with a "Proof under review" badge.
4.  The caretaker or warden opens the proof and accepts or rejects it, giving a reason if rejected. Accepting sets the final urgency, and the urgency points start counting.
5.  Abuse limits: a student can have only 2 unreviewed urgent claims at a time, and the warden can see how many of a student's past claims were rejected.
Allowed proof files: JPG, PNG and PDF, up to 5 MB each and 3 per complaint. Word files are left out because they can carry macros; ask students to save as PDF.
The status board (progress tracker)
Every student in a hostel sees a three-column board like a simple Kanban board: Pending, In Progress, Done. Each card shows the title, urgency badge, number of Me toos and age. Clicking a card opens a timeline built from the complaint_updates table.
Status in database
Set by
Where it shows
Meaning
pending
System, on submit
Pending
Waiting for staff to look at it
in_progress
Caretaker or warden clicks Accept
In Progress
Staff accepted it and work is going on
resolved
Caretaker or warden clicks Mark complete
In Progress, badge "Waiting for student"
Staff say it is fixed; the student must confirm
closed
Student confirms, or the system after 3 days
Done
Finished and shown as complete
rejected
Caretaker or warden, with a reason
Not on the board; under a Rejected filter with the reason
Not valid, or a duplicate
Confirming the fix and the 3-day rule
1.  Staff click Mark complete. The status becomes resolved and resolved_at is saved.
2.  The reporter gets a popup and an email asking "Is this fixed?" with two buttons: Yes, and Not fixed yet.
3.  Yes moves it to closed. Not fixed yet sends it back to In Progress and tells the staff. Any supporter may also press Not fixed yet.
4.  If nobody answers for 3 days (72 hours counted from resolved_at), a scheduled PHP script closes it, writes "Auto-closed after 3 days" in the history, and shows an "Auto-closed" badge so it is not mistaken for a confirmed fix.
5.  Suggested: let students reopen an auto-closed complaint for 7 more days, otherwise auto-close can hide problems that were never fixed.
The scheduled script runs every hour (cron on Linux, Task Scheduler on Windows). It must not depend on someone visiting the site.
Notifications
• In the app: a bell with an unread count, and a popup on login for anything that needs an answer, such as "Is this fixed?". The page asks PHP for new items every 30 to 60 seconds with JavaScript fetch. No WebSockets needed.
• By email (PHPMailer): only the important events: account verification, password reset, a new urgent complaint for the staff, "Is this fixed?", a reminder at 48 hours, and auto-close. More email means more spam folders and more SMTP limits.
• Who gets what: a new complaint goes to the staff of that hostel; a status change goes to the reporter and supporters; a proof decision goes to the reporter.
Emergency section
• A red Emergency button on every page opens a page that works without logging in, because someone in trouble should not be stuck at a login screen.
• It lists the hostel's warden, caretaker and hostel office, plus campus-wide ambulance, security, nearest hospital, fire and police. On phones each number is a tap-to-call link.
• Public numbers (ambulance, security, hostel office) show to everyone. Personal numbers of the warden and caretaker show only to logged-in students of that hostel, and only with the warden's permission.
• Each contact shows a "last verified on" date. A wrong number in an emergency is worse than none, so give one person the job of checking the list every semester.
• Emergencies never go through the complaint flow. The page says "Call first, then report here."
• Later (Phase 3): an SOS button that alerts the warden. SMS needs a paid gateway, so treat it as optional.
Tech stack
Plain PHP, MySQL, and hand-written HTML, CSS and a little JavaScript are enough for this project; add a library only where it saves you from a security mistake.
Layer
Use
Why
Language
PHP 8.4 or 8.5 (8.5 is the current stable branch); 8.3 as the minimum
Typed properties, enums and readonly catch mistakes early. Older branches such as 8.2 stop getting security fixes on 31 Dec 2026
Local server
XAMPP or Laragon
Apache, PHP, MySQL and phpMyAdmin in one installer. Run php -v to see which PHP version it gave you
Database
MySQL 8 or MariaDB, used only through PDO
PDO gives prepared statements, which is the main defence against SQL injection
Library manager
Composer
One tool to install, update and audit PHP libraries
Config
vlucas/phpdotenv
Keeps database passwords and SMTP keys in a .env file that never goes into Git
Email
PHPMailer 6.x over SMTP
Handles email headers safely and supports SMTP login with TLS; PHP's built-in mail() is unreliable. Use the college mail server if allowed; Gmail with an app password is fine for testing
Image handling
PHP GD extension (built in)
Re-saves uploaded images, which strips hidden code and metadata
Pages
Plain PHP files with shared header.php and footer.php
Fewest moving parts to learn; one helper function for safe output
Front end
HTML5, CSS3, vanilla JavaScript with fetch
Enough for forms, the Me too button and notification polling
CSS library
Bootstrap 5.3 and Bootstrap Icons
Ready-made forms, cards, badges, modals, toasts and a responsive grid; you only add small custom CSS
Charts (Phase 3)
Chart.js
Simple charts for the warden dashboard
Scheduler
cron (Linux) or Task Scheduler (Windows)
Runs the hourly auto-close script
Version control
Git with a private GitHub repo
Branches and pull requests; never commit .env
Hosting
The college server, or a small Ubuntu VPS with Apache or Nginx, PHP-FPM and MySQL, plus free HTTPS from Let's Encrypt
You need cron, file uploads and HTTPS, and many free PHP hosts restrict one of them
PHP extensions to switch on: pdo_mysql, mbstring, fileinfo, gd, openssl.
Hosting for now: your own laptop. Run XAMPP or Laragon on one laptop and open the site at localhost. Other students on the same Wi-Fi can reach it through the laptop's IP address. Four things change:
• HTTPS: a laptop setup has none, so make the Secure cookie flag and the Strict-Transport-Security header a setting in .env: off on the laptop, on for any real server. Never leave them off once real students use the site.
• Auto-close job: schedule it with Task Scheduler. It only runs while the laptop is awake, but it closes everything older than 72 hours each time it runs, so it catches up after the laptop was off. Before a demo, run it by hand once.
• Email: use Gmail with an app password for testing; it is enough for a demo.
• Before real use: move to a college server. A sleeping laptop means a dead complaint box, and student data should not live on a personal laptop.
Decision note: plain PHP or Laravel? Plain PHP matches what you asked for and teaches the fundamentals, but you must build login, CSRF protection, validation and the scheduler yourself, and that is where most beginner security bugs come from. Laravel ships all of these. Our suggestion: build this in plain PHP and follow the security checklist below, which teaches the same ideas Laravel hides. If the whole team is comfortable learning a framework, Laravel is the safer long-term choice.
Left out on purpose: React or other JavaScript frameworks, Node and WebSockets. Nothing in this project needs them, and each one adds a second thing to learn and secure.
Authentication design
Login rests on four built-in PHP pieces: password_hash, sessions, a role check at the top of every protected page, and email verification. Do not invent your own encryption.
Signup (students only)
• Fields: full name, college email, roll number, branch, year, hostel (dropdown), room number, phone (optional), password and confirm password.
• Checks on the server: the email must end with your college's domain (keep the allowed domain in the config file), the roll number must match your college's format, and email and roll number must not already exist.
• Password rule: at least 10 characters, no strange "must include a symbol" rules, and reject the most common passwords with a small blocklist file. Long passphrases are safer than short complex ones.
• Email verification: the account stays unverified until the student clicks a link sent to the college email. The link carries a random token that expires in 24 hours and is stored only as a hash. This is what proves the person really owns that college address.
• Honest limit: nobody can prove from a form that a student really lives in Hostel B. The hostel office has no allotment list to check against, so hostel and room are self-reported. The warden can deactivate false accounts, and staff see name, roll number and room on every complaint, which makes a stranger easy to spot. Optional in Phase 3: the caretaker approves each new account before it can post.
Login, step by step
1.  Read email and password from the POST form (with the CSRF token, see the next section).
2.  Look the user up by email with a prepared statement.
3.  Check the password with password_verify against the stored hash.
4.  Check that the account is verified and active.
5.  Call session_regenerate_id(true) so an old session ID cannot be reused.
6.  Save only user_id, role and hostel_id in the session.
7.  Send the user to the right dashboard for their role.
If anything fails, show the same message every time: "Email or password is wrong." That stops attackers from learning which emails have accounts. After 5 failed tries for the same email or IP address within 15 minutes, refuse further tries for 15 minutes, using the login_attempts table.
Storing passwords
• Use password_hash() with PASSWORD_ARGON2ID if your PHP has it, otherwise PASSWORD_DEFAULT. Check with password_verify().
• After a successful login, call password_needs_rehash() so old hashes upgrade themselves.
• Never use MD5 or SHA1 for passwords, never store the password itself, and never email a password to anyone.
Sessions
• Cookie flags: HttpOnly (JavaScript cannot read it), Secure (HTTPS only), SameSite=Lax. Also turn on strict mode and cookies-only sessions.
• Two timeouts: log out after 30 minutes without activity, and after 8 hours no matter what. Store the last-activity time in the session and check it on every request.
• Logout is a POST with a CSRF token. It clears the session data, destroys the session and expires the cookie.
Authorization: who may do what
Logging in proves who you are. It does not decide what you may touch. Two small functions at the top of every protected page do that:
• require_login() sends visitors who are not logged in to the login page.
• require_role('warden', 'caretaker') stops anyone with the wrong role.
Then add an ownership check for the specific record. Staff may act on a complaint only if its hostel_id equals the one in their session. Only the reporter may confirm a fix. The classic bug is changing ?id=5 to ?id=6 in the address bar and seeing someone else's complaint. OWASP Top 10:2025 still ranks broken access control as the top risk, so test this one hardest.
Forgot password
1.  The student enters their email. The page always answers "If this email has an account, we sent a link," whether or not it does.
2.  PHP creates a random token (random_bytes), stores only its hash with a 30-minute expiry, and emails the link.
3.  The reset page checks the token, lets the student set a new password, and marks the token used so it works once.
Staff accounts
The admin creates them (or a one-time setup script does) with a temporary password and a "must change password at first login" flag. Optional later: two-factor login with an authenticator app for wardens.
PHP security checklist
Most attacks on student web projects use the same handful of mistakes. Each row names the attack, how it would hit this app, and the PHP defence.
Threat
How it hits this app
PHP defence
SQL injection
Someone types SQL into the login form or a complaint title
Every query uses PDO prepared statements with bound values, with emulated prepares turned off. Never join user text into a query. For sorting, pick the column from a fixed allow-list
Cross-site scripting (XSS)
A student saves a <script> tag in a complaint and it runs in the warden's browser
Escape everything you print with htmlspecialchars (quotes on, UTF-8), wrapped in one helper called e(). Send a Content-Security-Policy header. Pass data to JavaScript with json_encode
CSRF
A malicious page makes the warden's browser click "Mark complete"
A random token per session in every form, checked with hash_equals on every POST. Only POST can change data, including Me too and logout. SameSite cookies
Broken access control
Changing the id in the URL to read or change another hostel's complaint
Every query includes the hostel or owner check. Deny by default. A role check at the top of every page
Session hijacking and fixation
A stolen or reused session ID
New ID at login, HttpOnly, Secure and SameSite cookies, strict mode, timeouts, HTTPS only
Weak password storage
A database leak exposes passwords
password_hash and password_verify only
Brute force and spam
Password guessing, or flooding complaints and Me too
Login throttle, plus a per-user limit on new complaints (for example 5 per hour) and signups per IP, counted in the database
Malicious file upload
A PHP script renamed proof.jpg
The upload rules below
Weak input validation
Odd values in status, urgency or id fields
Validate on the server every time: allow-lists for category, status and urgency, (int) for ids, filter_var for email, length limits with mb_strlen. Browser-side checks are only for convenience
Clickjacking and content sniffing
The site hidden inside another page
PHP sends Content-Security-Policy (with frame-ancestors 'none'), X-Content-Type-Options: nosniff, Referrer-Policy, and Strict-Transport-Security once HTTPS works
Leaky errors
A crash prints a SQL error or the database password
display_errors off, log_errors on to a file outside the web folder, a plain "Something went wrong" page, and exceptions caught. OWASP's 2025 list now names poor error handling as its own risk
Exposed secrets
.env or the database password in Git or reachable by URL
Keep .env outside the web folder and in .gitignore. Connect with a database user that can only touch this project's database, never root
Outdated code
Known bugs in old PHP or libraries
Run composer audit, commit composer.lock, apply PHP updates
Open redirect
login.php?next=https://evil.example
Redirect only to paths inside your own site (starting with a single /)
Privacy leaks
Phone and room numbers shown to the wrong people
Show personal data only to roles that need it, collect only what you use, keep personal data out of URLs and logs
File upload rules (for proof files)
1.  Check that the upload error code is OK and that the file really came through is_uploaded_file.
2.  Limit the size in PHP (5 MB) and in php.ini (upload_max_filesize and post_max_size).
3.  Find the real file type with finfo from the fileinfo extension. Never trust the browser's reported type or the file extension. Allow only JPEG, PNG and PDF.
4.  Allow-list the extension too, and make sure it agrees with the detected type.
5.  Throw away the student's file name. Save under a random name (random bytes plus the extension) and keep the original name only in the database, for display.
6.  Store files in a folder outside the web root, so no URL reaches them directly.
7.  Serve them through a PHP script that first checks the viewer is allowed to see that complaint, then sends the right Content-Type, Content-Disposition and nosniff headers.
8.  Re-save images with GD to drop hidden code and EXIF data such as location.
9.  Allow at most 3 files per complaint.
Where all this lives in the code
Put it in one file, bootstrap.php, included first on every page. It starts the session with safe settings, sends the security headers, sets error handling, opens the PDO connection, and defines the helpers e(), csrf_field(), csrf_check(), require_login() and require_role(). If every page starts with that one include, nobody can forget a protection on a new page.
Attack your own site before the demo
[ ] Log in as a Hostel B student and change the complaint id in the URL to one from Hostel A.
[ ] Log in as a student and type the address of a warden-only page.
[ ] Submit a form after deleting its hidden CSRF field.
[ ] Put <script>alert(1)</script> in a complaint title and in a room number.
[ ] Rename a .php file to .jpg and upload it as proof.
[ ] Try 10 wrong passwords in a row.
[ ] Log out, press the browser's back button, and see whether private data still shows.
[ ] Add /.env to the end of your site address.
Data flow
Every action follows the same path: the browser sends a request, one PHP script checks who you are, validates the input, writes to the database, creates notifications and redirects back.
The path of any request
1.  The browser sends a request: a form POST or a page GET.
2.  bootstrap.php starts the session, sends the security headers, and checks the CSRF token on every POST.
3.  The page calls require_login() and require_role().
4.  The script validates the input on the server: allow-lists, lengths, ids.
5.  It runs the database query with the hostel or owner filter taken from the session, never from the form or URL.
6.  On a change, it also writes a row to complaint_updates and creates notifications rows.
7.  It redirects to a normal page, so pressing refresh never submits the form twice (the Post/Redirect/Get pattern).
How a complaint moves
A complaint moves one step at a time. The only ways to Closed are the student's confirmation, or 72 hours of silence after staff mark it complete.
Step
Who
What PHP does
What changes in the database
1. Report
Student
Validates the form, looks for an open duplicate, saves proof files
New row in complaints (and complaint_proofs), a "created" row in complaint_updates, notifications for that hostel's warden and caretaker
2. Me too
Another student
Checks the hostel matches and there is no earlier Me too
New row in complaint_supporters
3. Review proof
Caretaker or warden
Shows the proof through the download script, then accepts or rejects
review_status on the proof and urgency_final on the complaint; the reporter is notified
4. Accept
Caretaker or warden
Checks the hostel matches
Status pending to in_progress, a history row, reporter and supporters notified
5. Mark complete
Caretaker or warden
Same hostel check
Status to resolved, resolved_at saved, reporter asked "Is this fixed?"
6. Confirm
Reporter
Checks this user is the reporter
Yes: status closed and closed_at saved. Not fixed yet: back to in_progress
7. Auto-close
Scheduled script, every hour
Runs from the command line only
Closes complaints resolved more than 72 hours ago, adds an "auto-closed" history row, notifies the reporter
Reads: the Board (the same screen for every role) asks for complaints where hostel_id equals the logged-in user's hostel; the staff view adds the severity ordering. The emergency page reads emergency_contacts and needs no login.
The auto-close script finds complaints that are resolved and older than 72 hours, then closes each one together with its history row and notification inside a single database transaction, so a crash cannot leave half-finished work. It is safe to run twice because it only touches resolved complaints, and it refuses to run if a browser starts it.
Screens to build
The whole site is 8 screens and one menu. Students, caretakers, wardens and the admin all log into the same app, and the role only changes which buttons and data they see. Everything that is not day-to-day complaint work (accounts, hostels, the issue list, contacts, students, reports) lives in one Settings screen with tabs.
The 8 screens
Screen
Who
What is on it
Phase
Login (login.php)
Everyone
Email and password. "Forgot password?" turns the same form into the reset request
1
Signup (signup.php)
Students
Name, college email, roll number, branch, year, hostel, room, phone, password
1
Email link (email_link.php)
Everyone
Where emailed links land: "email verified", "set a new password" or "link expired"
1
Emergency (emergency.php)
Everyone, no login
Tap-to-call list per hostel and campus-wide, each with its last verified date
1
Board (board.php)
Everyone
The home screen: Pending, In Progress and Done columns for the hostel, a category filter, sort by severity or newest, and a "Mine" toggle. Staff also get a strip of counts on top (for example "12 pending, 5 waiting for student, 2 proofs to review") that works as filters
1
New complaint (new.php)
Students
Pick a category, pick a common issue (or Other), location note, "already reported" matches shown first. Urgency choice and proof upload are added in Phase 2
1
Complaint detail (complaint.php)
Everyone
Title, status timeline, supporters with room numbers, proof files, and the action buttons for your role (next table)
1
Settings (settings.php)
Everyone
Tabs that depend on your role (the table after next)
1
What changes by role on the same screens
Role
On the Board
On Complaint detail
Student
"Mine" toggle and a New complaint button
Me too, and Confirm or Not fixed yet when the complaint is waiting for the student
Caretaker
Count strip, severity sort, an Accept button on each row
Accept, Mark complete, Reject with a reason, a remark box, the supporters' room list, and a suggestion on each proof file
Warden
Same as the caretaker
Same, plus the final accept or reject on proof
Admin
A hostel picker at the top to look at any hostel
Same as the warden
Settings: one screen, tabs by role
Tab
Who sees it
What is in it
Phase
Profile
Everyone
Change room and phone (students) and password. Staff are sent here on first login to replace the temporary password
1
Students
Warden, admin
The hostel's students with room and roll number, and a button to deactivate a false account
1
Reports
Warden, admin
Complaints per category, average time to resolve, issues that keep coming back
3
Hostels
Admin
Add and edit hostels
3
Accounts
Admin
Create caretaker and warden accounts, assign a hostel, reset passwords, deactivate accounts
3
Issue list
Admin
Categories and common issues, with the shared or personal switch
3
Emergency contacts
Admin
Numbers per hostel or campus-wide, and the verified date
3
Until the admin tabs exist, create hostels, staff accounts, issues and contacts with the seed scripts from the database step.
One menu for everyone
The top bar holds: Board, New complaint (students only), Emergency (in red), the notification bell, and Settings. That is the entire menu.
What does not need a screen of its own
• Proof review: staff accept or reject proof on the Complaint detail screen.
• Notifications: the bell dropdown, plus a popup for anything that needs an answer, such as "Is this fixed?".
• My complaints: the "Mine" toggle on the Board.
• Staff dashboard: the count strip on top of the Board.
• All complaints (admin): the hostel picker on the Board.
• Error pages: one plain page that says "Not allowed", "Not found" or "Something went wrong".
One interface for every role is simpler to build, but it means the server must check the role on every action. A hidden button is only decoration; the PHP behind it must refuse the wrong role.
Reusable pieces (build once, use everywhere)
• The top bar and the bell with its unread count.
• The "Is this fixed?" popup with Yes and Not fixed yet.
• The Me too dialog (room number and optional note).
• Status and urgency badges, including "Proof under review" and "Auto-closed".
• A complaint card, used on the Board.
• The history timeline.
• Confirm dialogs and small toast messages.
Build roadmap
Build in eleven steps, each ending with something you can test using two accounts. Steps 0 to 6 are Phase 1, steps 7 and 8 are Phase 2, and steps 9 and 10 are Phase 3.
Step
What to build
Done when
0. Setup
Install XAMPP or Laragon with PHP 8.4 or newer, Composer and Git. Create the repo, the .env file and bootstrap.php
A test page connects to the database through PDO
1. Database
Create the 12 tables from the ER diagram. Seed hostels, categories, issue templates and one test user per role
The database rejects bad data (a complaint for a hostel that does not exist)
2. Auth
Signup, email verification, login, logout, session rules, role guards, one shared Board for every role
A student cannot open warden pages, and the reverse
3. Complaints
Complaint form with common issues, hostel-filtered list, complaint detail page
A Hostel B student never sees a Hostel A complaint (test with two accounts)
4. Staff workflow
Accept, mark complete, remarks, history timeline, the three-column board
A complaint travels from Pending to resolved with every step logged
5. Me too
The button, the room number box, duplicate suggestions on the form, supporter list for staff
Two students support one complaint and a second press by the same student is refused
6. Confirmation and emergency
Student confirm or "Not fixed yet", in-app bell and popup, the public emergency page
Marking a complaint complete makes the popup appear for the reporter
7. Proof and ranking
Proof upload, review screen, urgency rules, severity score and sorting
An unproven Critical claim ranks as Normal
8. Automation and email
Notification emails (PHPMailer is already set up in step 2), the hourly auto-close script, the 7-day reopen
A test complaint resolved 73 hours ago closes by itself
9. Admin panel
Admin tabs in Settings for hostels, staff accounts, the issue list and emergency contacts (until then, use seed scripts)
The admin adds a hostel and its warden without touching the database
10. Hardening and demo
Run the attack checklist, add demo data, write a one-page user guide, deploy with HTTPS
Every item in the checklist passes
Run the attack checklist after every phase, not only at the end. Security bugs are cheapest to fix right after you write them.
Time guess: if 3 or 4 of you work evenings and weekends, plan about 3 weeks for steps 0 to 2, 3 weeks for steps 3 to 6, 3 weeks for steps 7 and 8, and 2 weeks for steps 9 and 10. That is a guess, so decide your cut line by week 6 and protect Phase 1.
Suggested folder layout
complaint-box/
  public/            the only folder the web server exposes
    login.php, signup.php, email_link.php, emergency.php
    board.php, new.php, complaint.php, settings.php
    api/             small scripts the JavaScript calls (the bell, Me too)
    actions/         scripts that change data, POST only (see the backend plan)
    assets/          css, js, images
  src/               shared PHP: bootstrap, helpers, auth, db, upload, ranking, notify
  templates/         header, footer, the Settings tabs and small repeated pieces
  storage/uploads/   proof files, not reachable by URL
  storage/logs/      error log
  cron/              the auto-close script
  database/          table definitions and seed data
  .env  .gitignore  composer.json
Point the web server's document root at public/, so files in src/, storage/ and .env can never be requested by URL.
Splitting the work (for 3 or 4 people)
• Person A: database, authentication, bootstrap.php and the security helpers (steps 1 and 2).
• Person B: complaint and staff flows, ranking, notifications, the auto-close script (steps 3 to 5, 7 and 8).
• Person C: page layouts, Bootstrap styling, the board, JavaScript, the emergency page (the interface side of steps 3 to 6).
• Everyone: review each other's pull requests with the security checklist open. Keep main always working, use one branch per feature, and merge only after one review.
What to learn
Learn each topic just before the build step that needs it: one or two days of study, then build straight away. Finishing whole courses first is the usual way student projects stall.
Front end
Learn
Why you need it
By step
HTML5 forms: inputs, labels, file inputs, semantic tags
Signup, complaint form, proof upload
2
CSS: box model, flexbox, grid, media queries
The board layout and a phone-friendly site
3
Bootstrap 5.3: grid, forms, cards, badges, modals, toasts
Most of the look without writing much CSS
3
JavaScript basics: DOM, events, fetch, JSON
The Me too button and the notification bell
5
Browser DevTools: Network and Console tabs
Seeing what the browser sent and why a page broke
2 onward
PHP back end
Learn
Why you need it
By step
PHP basics: variables, arrays, loops, functions, require
Everything
0
Error handling and logging
Safe errors in production
0
Composer, plus phpdotenv
Installing libraries and keeping secrets out of code
0
Forms in PHP: $_GET, $_POST, $_FILES, $_SERVER; validating versus escaping
Every page that takes input
2
Classes and namespaces, enough to write a small database class
Keeping the code tidy
1
PDO: connect, prepared statements, fetch, transactions
All database work, and protection from SQL injection
1
Sessions, cookies, password_hash, CSRF tokens
Login and every protected page
2
Dates and time zones with DateTimeImmutable (use Asia/Kolkata)
Complaint age and the 72-hour rule
7
File uploads with finfo and GD
Proof files
7
Command-line PHP scripts and cron
The auto-close job
8
PHPMailer with SMTP
Verification and notification emails
2
Web security: OWASP Top 10 and the cheat sheets
The security checklist above
Every step
Database
Learn
Why you need it
By step
Tables, primary keys, foreign keys, one-to-many and many-to-many
Reading and building the ER diagram
1
Normalisation up to third normal form
Why there is a separate supporters table and not a column
1
SQL: SELECT, WHERE, JOIN, GROUP BY, COUNT, ORDER BY, INSERT, UPDATE
The board, the staff dashboard, the severity score
3
Indexes
Why complaints (hostel_id, status) has one
3
Transactions
Closing a complaint, writing its history and notifying, all or nothing
8
phpMyAdmin
Browsing data and testing foreign keys
1
Risks and honest pushback
The code is the easier part of this project; the bigger risks are scope, staff adoption and trust.
• The scope is large. Seven big features is a lot for a student team. Ship Phase 1 and demo it before you touch ranking. A small working product beats a big half-built one.
• Staff must actually use it. A portal the warden never opens is worse than a paper register. Before building, show the board sketch to one warden and one caretaker and ask what they would change. Pilot in one hostel first.
• Students may fear being identified. Some complaints (ragging, harassment, mess staff) are sensitive. Add a "private to the warden" option in Phase 3 rather than full anonymity, which invites abuse.
• Auto-close can hide real problems. That is why the plan shows an "Auto-closed" badge and allows a 7-day reopen.
• Plain PHP makes security your job. The checklist and one shared bootstrap.php help, but a single forgotten hostel filter leaks data between hostels. Review every query that touches complaints.
• Email can fail quietly. College mail systems and spam filters often block automated mail. Test verification emails with real college addresses in step 2, not in step 8.
• Free hosting may not fit. You need cron, file uploads and HTTPS. Confirm where the site will run before step 8.
• Stale emergency numbers. The "last verified on" date exists for this reason. Give one person the job of keeping the list current.
Decisions made for you (change any that are wrong)
• One hostel per user, staff included.
• Students choose their hostel at signup, and the warden can deactivate false accounts.
• The severity weights are starting values to tune with a warden.
• "3 days" means 72 hours counted from Mark complete.
• Proof files are limited to JPG, PNG and PDF.
• Only the admin creates staff accounts.
• Bootstrap, not Tailwind, because it needs no build step.
Resources
Start with the official documentation for each tool, then use the guides for practice. When you pick a video tutorial, check that it was made after 2022: older PHP videos often teach MD5 passwords and removed database functions.
PHP and libraries
• PHP Manual: the official reference.
• PHP: The Right Way: a free book on modern PHP habits.
• PHP Tutorial: step-by-step beginner lessons.
• PDO, Sessions, Password hashing, File uploads and DateTimeImmutable: the manual pages for the features this project leans on.
• PHP supported versions: check which PHP branch still gets fixes.
• Composer, PHPMailer and phpdotenv.
Security
• OWASP Top 10:2025: the standard list of web risks.
• OWASP Cheat Sheet Series: short, practical guides. Read these first: Authentication, Session Management, Password Storage, CSRF Prevention, File Upload, SQL Injection Prevention, XSS Prevention, Forgot Password and PHP Configuration.
• PortSwigger Web Security Academy: free hands-on labs for attacks like XSS, CSRF and broken access control.
Front end
• MDN: Learn web development: HTML, CSS and JavaScript from the basics.
• Bootstrap 5.3 docs and Bootstrap Icons.
• JavaScript.info: a clear JavaScript course, including fetch and JSON.
• CSS-Tricks guides to Flexbox and Grid.
• Chart.js: for the Phase 3 warden charts.
Database
• SQLBolt: short interactive SQL lessons.
• MySQL Reference Manual and phpMyAdmin.
• dbdiagram.io and draw.io: free tools to redraw the ER diagram as the design changes.
• Use The Index, Luke: a free guide to indexes, for later.
Tools and deployment
• XAMPP or Laragon: the local PHP, Apache and MySQL setup.
• Pro Git and GitHub Docs.
• Let's Encrypt: free HTTPS certificates.
• crontab guru: checks your cron schedule, such as "every hour".
• Post/Redirect/Get: the pattern that stops double form submissions.