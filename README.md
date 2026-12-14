# StudyBuddy

**A collaborative virtual learning platform for subject-based group study.**
Final-year BBIS project, Kathmandu University (Little Angels' College of Management), 2026.

Students who study on their own often have no easy way to find peers taking the same subjects. Their group work ends up scattered across messaging apps and email. StudyBuddy brings it into one place: find or create a study group, chat, share files and start a video call.

## Features

- **Google sign-in** (OAuth 2.0): no separate password to manage
- **Public and private groups**: private groups have a unique invite link/code
- **Invite links that survive login**: open a link while logged out and the join finishes after you sign in
- **Browse and search** public groups, plus **interest-based group recommendations**
- **Live group chat** with in-chat **file sharing** and a shared-files panel
- **Video calls** inside the group via the Jitsi Meet (JaaS) API
- **Dashboard** with groups joined, groups created, messages sent and recent activity
- **Profiles** with bio, interests, phone and avatar upload
- Group roles (admin/member), leave group, and creator-only group deletion

## Tech stack

PHP · MySQL / MariaDB · JavaScript · HTML/CSS · Apache (XAMPP) · Google API Client (Composer) · PHPMailer · Jitsi Meet API

## Security

- Prepared statements for every database query
- Chat messages rendered as text; only server-made file links are shown as links (prevents XSS)
- Uploads checked by size, extension and real file type, renamed by the server, and stored in a folder that cannot run scripts
- Only group members can read, post to, or upload into a group
- CSRF tokens and expiring random tokens for email verification and password reset
- API keys and passwords kept in `config.php`, which is never committed

## Database

`database/schema.sql` creates the four tables (`users`, `groups`, `group_members`, `messages`) with their keys and foreign keys.
`database/demo_data.sql` adds three example users, three groups and a few messages so the app has something to show.

## Run it locally (XAMPP)

1. Clone into `htdocs/login`:
   ```
   git clone https://github.com/dushydushh/studybuddy.git login
   ```
2. Install the PHP libraries: `composer install`
3. In phpMyAdmin create a database called `login`, then import `database/schema.sql`, and optionally `database/demo_data.sql`.
4. Copy `config.example.php` to `config.php` and fill in:
   - your Google OAuth Client ID and Secret (Google Cloud Console → Credentials), with redirect URI `http://localhost/login/google-callback.php`
   - a Gmail address and App Password, for verification and reset emails
5. Start Apache and MySQL, then open `http://localhost/login/login.php`.

## Author

**Monalisha Pokharel**, Full Stack Developer
[monalisapokharel60@gmail.com](mailto:monalisapokharel60@gmail.com) · [github.com/dushydushh](https://github.com/dushydushh)
