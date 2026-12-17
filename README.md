# TaskFlow

A Jira-style project management app built with Laravel 12, Inertia.js, Vue 3 and Tailwind CSS 4.

## Features

- **Accounts:** register, log in, edit your profile. Anyone can sign up; there are no subscriptions.
- **Teams:** create a team and manage roles (owner, admin, member). You can transfer ownership, remove members or leave a team.
- **Invitations and join requests:** admins invite people by email. Users can also send a join request using the team's join code. Both can be accepted or declined.
- **Projects:** each project belongs to a team and has a key (for example, `WEB` gives issue IDs like `WEB-12`), a lead and its own workflow.
- **Issues:** epic, story, task, bug and subtask types, with priority, assignee, reporter, story points, due date, labels, parent/epic, comments, attachments and a full change history.
- **Board:** Kanban columns with drag and drop. It shows the active sprint and can be filtered by text or assignee.
- **Backlog and sprints:** create, edit, start and complete sprints. Drag issues between sprints and the backlog, or add them quickly with Enter. When a sprint is completed, its unfinished issues move to the backlog or to another sprint.
- **Workflow settings:** add, rename, reorder and delete statuses, each with a category (To do, In progress or Done).
- **Issue search:** filter by project, type, priority, status, assignee or text. Results are paginated.
- **Dashboard:** summary stats, issues assigned to you, overdue work and recent activity.
- **Notifications:** you are notified about assignments, comments, status changes, invitations and requests. The bell refreshes every minute.
- **Watchers and @mentions:** reporters, assignees, commenters and mentioned people watch an issue automatically. Anyone can watch or unwatch. Only watchers get updates, which keeps notifications relevant.
- **Issue links:** blocks / is blocked by, relates to, duplicates and clones, including links across projects. Blocked cards are flagged on the board.
- **Time tracking:** an original estimate and work logs written like `1d 2h 30m`, with logged, remaining and over-estimate time shown.
- **Reports:** sprint burndown, velocity (committed vs completed), created vs resolved, status overview and team workload.
- **WIP limits:** set a maximum per status. A board column turns red when it goes over its limit.
- **Bulk edit and CSV export:** select issues to change assignee, priority, status or sprint, or to delete them, all at once. Export any filtered list to CSV.
- **Saved filters:** save an issue search and reuse it with one click. There are also "Watching" and label filters.
- **Trash:** deleted issues can be restored, or permanently deleted, by admins in Project settings.
- **Clone issue,** Markdown in descriptions and comments, quick search as you type, and keyboard shortcuts (`c` create, `/` search, `?` help).
- **Security:** password reset by email, and throttled login, registration and reset requests.
- **Due-date reminders:** `php artisan issues:remind` notifies assignees about issues due tomorrow or overdue. It is scheduled for weekdays at 09:00, so run `php artisan schedule:work`, or add a cron entry for `schedule:run`.

## Setup

```bash
composer install
npm install
cp .env.example .env   # then set the DB_* values (MySQL database: jira_clone)
php artisan key:generate
php artisan migrate --seed
npm run build          # or `npm run dev` while developing
php artisan serve
```

Password reset emails use `MAIL_MAILER` from `.env`. With the default `log` mailer, the reset link is written to `storage/logs/laravel.log`.

The demo seed creates two logins: `admin@example.com` / `password` and `dev@example.com` / `password`.

Run the tests with `php artisan test`.

## Structure

```
app/Http/Controllers   Auth, Dashboard, Team, Invitation, Project, Status, Sprint, Issue, Comment, Attachment, Notification
app/Models             Team, TeamInvitation, Project, Status, Sprint, Issue, Comment, Attachment, Activity, AppNotification
resources/js/Pages     Inertia pages (Auth, Dashboard, Teams, Projects, Issues, Notifications, Profile)
resources/js/Components Shared UI (Modal, Avatar, IssueRow, CreateIssueModal, ProjectHeader, …)
routes/web.php         All routes (session auth, no separate API)
```
