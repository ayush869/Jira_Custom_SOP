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
- **Notifications:** you are notified about assignments, comments, status changes, invitations and requests.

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
