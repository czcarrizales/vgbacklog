
# VGBacklog

A video game catalog and personal game library application for CMPS 3420 (Database Systems). Built with PHP, HTML, CSS, JavaScript and MariaDB.

**Live website:** [VGBacklog on Artemis](https://artemis.cs.csub.edu/~vgbacklog/)

## Application features

### Regular users

- Browse, search and filter the game catalog by name, platform and multiple genres.
- Toggle grouped game results (default) or individual platform releases; select a platform when adding a grouped game.
- Sort catalog, library and statistics tables in either direction; missing values sort last.
- View community game statistics, including ownership, unplayed percentage, average playtime in hours and recent activity. Filter by name, genres and numerical ranges.
- View game cover thumbnails in the catalog, library, statistics and game details.
- View game details, genres, platforms, publishers, development studios and associated developers.
- Add, update and remove games from their personal library.
- Track playtime, last played dates and library statistics.
- Generate genre activity reports for selected date ranges and save them as PDFs.
- View recent library activity.
- Manage owned platforms and platform models.
- Choose Midnight (default), Arcade, Forest or Light in Profile; preferences save automatically to the account.

### Administrators

Administrators have access to their own personal library and profile, as well as an Admin Dashboard for catalog management.

- Level 1: Edit existing game names and Early Access status.
- Level 2: Use the compact game editor to add games and platform releases, edit game and release metadata, manage genres and development studios, and upload JPEG cover images.
- Level 3: Access all currently implemented administrator controls.

The editor supports live catalog matching and a separate searchable, sortable release table. New platforms, publishers and studios can be entered from the editor. Levels 2 and 3 currently have the same GUI functionality. Catalog deletion and unrestricted database administration are not exposed in the current interface.

## Quick start

**You only need Git, a code editor (such as VS Code), Docker, and access to the group's Artemis account.** You do not need to install PHP or MariaDB separately. Everyone connects to the same database on Artemis.

### 1. Install and start Docker

Download [Docker Desktop](https://www.docker.com/products/docker-desktop/) for your operating system. On Windows, use the WSL 2 backend. On Mac, choose the installer for your processor (Apple Silicon or Intel). Linux users can also use Docker Engine with the Compose plugin; see [Linux setup](#linux-setup) below.

### 2. Clone the project

```bash
git clone https://github.com/czcarrizales/vgbacklog.git
cd vgbacklog
```

Open the `vgbacklog` folder in any editor you prefer, or work directly from a terminal. VS Code is optional.

### 3. Set up your database credentials (once)

Copy `.env.example` to a new file named `.env` in the root of the repository. Open `.env` and replace `YOUR_DATABASE_PASSWORD` with the group's actual MariaDB password. Leave the other settings unchanged:

```dotenv
DB_HOST=host.docker.internal
DB_PORT=3307
DB_NAME=vgbacklog
DB_USER=vgbacklog
DB_PASSWORD='YOUR_DATABASE_PASSWORD'
```

Use the group's database password, which may differ from the SSH password. Ask the team privately if you need it. Do not commit or share your `.env` file.

### 4. Connect to Artemis

Open a terminal and run:

```bash
ssh -N -o ExitOnForwardFailure=yes -L 127.0.0.1:3307:127.0.0.1:3306 vgbacklog@artemis.cs.csub.edu
```

Enter the group's Artemis SSH password when prompted. **Leave this terminal open.** A successful connection may show no output; that is normal.

### 5. Start the website

Open Docker Desktop and wait for the Docker engine to finish starting.

Docker runs the PHP environment that powers our local website. You do not need to manually create containers, download images, or configure anything inside Docker Desktop. Our repository handles that automatically.

You can minimize Docker Desktop, but do not quit it while developing.

Keep your SSH tunnel running as well. This allows your local website to communicate securely with our shared Artemis database.

Open a second terminal in the repository root and run:

```bash
docker compose up --build -d
```

Open **[http://localhost:8000](http://localhost:8000)**.

The login page should appear. Use the regular-user or administrator demo credentials provided privately by the team. Regular users land on My Library; administrators land on Admin Dashboard.

That's it! Edit files in `public/`, save, and refresh your browser to see your changes. No need to restart Docker or push to GitHub after every edit.

> This workflow has been tested on Windows with Docker Desktop. macOS and Linux setup instructions are provided below but have not yet been tested on teammates' machines.

## Everyday development

After your first setup, start Docker, reopen the SSH tunnel from step 4, and run:

```bash
docker compose up -d
```

| Task | Command / action |
| --- | --- |
| Open local website | http://localhost:8000 |
| See code changes | Save the file, then refresh your browser |
| Check container status | `docker compose ps` |
| View application logs | `docker compose logs -f app` |
| Stop the local app | `docker compose down` |
| Close the SSH tunnel | Ctrl+C in the SSH terminal |
| Apply changes to `.env` | `docker compose up -d --force-recreate` |
| Rebuild after Dockerfile changes | `docker compose up --build -d` |

You do not need to rebuild Docker, commit, push, or deploy to Artemis for ordinary PHP, HTML, CSS, or JavaScript changes. The local project files are mounted into the PHP container, so saved changes are served on refresh. If CSS or JavaScript looks outdated, try a hard refresh.

## Working together with Git

The shared repository is [czcarrizales/vgbacklog](https://github.com/czcarrizales/vgbacklog). Request collaborator access if you cannot push your changes.

Start a task from an up-to-date `main` branch (commit or otherwise save existing work before switching branches):

```bash
git switch main
git pull --ff-only origin main
git switch -c feature/your-task
```

Make and test your changes locally. Then:

```bash
git status --short
git add <files-you-changed>
git diff --cached
git commit -m "Describe your changes"
git push -u origin HEAD
```

Replace `<files-you-changed>` with actual file paths. Review staged changes locally for secrets before committing. Open a pull request on GitHub and coordinate merging into `main` with the team.

**Database changes and code changes are different:** everyone uses the same database, so committed database changes are visible immediately. Changes to PHP, HTML, CSS and JavaScript are local until committed, pushed, merged and pulled. The live website also needs a separate deployment.

## Deploying to Artemis

Live website: **[https://artemis.cs.csub.edu/~vgbacklog/](https://artemis.cs.csub.edu/~vgbacklog/)**

Once changes have been reviewed and merged into `main`, connect to the group account from a terminal:

```bash
ssh vgbacklog@artemis.cs.csub.edu
cd ~/vgbacklog-app
git switch main
git pull --ff-only origin main
bash deploy.sh
```

Then refresh the live website and verify it works. Coordinate deployments so teammates do not overwrite or conflict with one another. The server repository should be clean; if Git reports local changes or conflicts, stop and investigate rather than forcing a reset.

The deployment script copies only files under `public/` into `~/public_html/`. It does not import SQL, modify MariaDB, copy `.env`, or delete old deployed files. If a feature removes or renames a public file, review and remove obsolete deployed files deliberately.

The existing server-side PDO configuration is at `~/vgbacklog-config.php`, outside both the Git repository and the web document root. It is already configured on Artemis. Teammates should not overwrite it. The server does not need Docker or an SSH tunnel to connect to its own database.

If the Artemis clone ever needs to be recreated, clone the repository into `~/vgbacklog-app` (only if that directory does not already exist), not into `public_html`.

## Project structure

```text
vgbacklog/
├── config/
│   └── database.example.php
├── database/
│   ├── schema.sql
│   ├── add_game_thumbnail.sql
│   ├── add_user_theme.sql
│   ├── game_statistics_view.sql
│   ├── views.sql
│   ├── procedures.sql
│   └── triggers.sql
├── public/
│   ├── assets/
│   │   └── style.css
│   ├── includes/
│   │   ├── database.php
│   │   ├── auth.php
│   │   ├── layout.php
│   │   ├── library-actions.php
│   │   ├── profile-actions.php
│   │   ├── admin-actions.php
│   │   └── table-sort.php
│   ├── pages/
│   │   ├── catalog.php
│   │   ├── statistics.php
│   │   ├── details.php
│   │   ├── library.php
│   │   ├── library-report.php
│   │   ├── library-history.php
│   │   ├── profile.php
│   │   └── admin.php
│   ├── admin-lookup.php
│   ├── thumbnail.php
│   └── index.php
├── scripts/
│   └── create-demo-users.php
├── .dockerignore
├── .env.example
├── .env
├── .gitattributes
├── .gitignore
├── compose.yaml
├── deploy.sh
├── Dockerfile
└── README.md
```

### Important files and directories

| File or directory | Purpose |
| --- | --- |
| `database/` | Database schema and Phase 4 SQL definitions |
| `public/index.php` | Application entry point, login and page routing |
| `public/includes/database.php` | Shared PDO connection for Docker and Artemis |
| `public/includes/auth.php` | Session management, role checks and CSRF protection |
| `public/includes/layout.php` | Shared page layout and navigation |
| `public/includes/*-actions.php` | Server-side processing of library, profile and administrator operations |
| `public/pages/` | Individual application pages and features |
| `public/assets/style.css` | Shared theme styling and printable report formatting |
| `public/thumbnail.php` | Serves game cover BLOBs with browser cache headers |
| `public/admin-lookup.php` | Authenticated catalog lookup for the game editor |
| `public/includes/table-sort.php` | Shared table sorting helper |
| `scripts/create-demo-users.php` | CLI script for provisioning demo accounts; do not rerun unnecessarily |
| `compose.yaml` | Local PHP service and source-code mount |
| `Dockerfile` | PHP 8.5.13 environment with PDO MySQL |
| `deploy.sh` | Publishes public application files to Artemis |
| `.env` | Private local database connection settings; not tracked by Git |

Only the contents of `public/` are deployed to `public_html`.

## Database implementation

The application uses 16 database tables, including `Library_History` and `Game_Thumbnail`. The latter stores JPEG cover images as BLOBs keyed by `GameID`. `User.Theme` stores account appearance preferences. Playtime is stored in minutes; community average playtime is displayed in hours. The `idx_Library_GameUser` index supports game-centric aggregation.

### Views

- `vw_game_catalog`: Game, platform, release and publisher information.
- `vw_user_library`: Personal library entries with readable game and platform names.
- `vw_library_statistics`: Aggregated library statistics for each user.
- `vw_game_statistics`: Community statistics per game, aggregating platform entries per user before aggregating by game; includes games without owners. Defined in `game_statistics_view.sql`.

### Stored procedures

- `sp_add_library_entry`: Adds a personal library entry.
- `sp_update_library_entry`: Updates playtime and last played date.
- `sp_delete_library_entry`: Removes a personal library entry.
- `sp_genre_activity_statistics`: Generates genre statistics for a selected date range.

### Triggers

- `trg_library_insert`: Records new library entries.
- `trg_library_update`: Records changes to library entries.
- `trg_library_delete`: Records removed library entries.

The triggers automatically populate `Library_History`, which is displayed in the Recent Activity section.

## Database workflow and precautions

- Artemis is the shared source of truth for game data, users, libraries, views, stored procedures and triggers.
- Docker runs the PHP application locally. It does not run a separate database or synchronize database copies.
- `database/schema.sql` is a reference schema for empty databases, updated with the thumbnail table, theme attribute and game-centric index. The history table remains in `triggers.sql`. Do not run this schema against the populated Artemis database.
- The Phase 4 definitions remain in `views.sql`, `procedures.sql` and `triggers.sql`. For an empty database, install the schema, views, procedures, triggers and `game_statistics_view.sql` in that order. For an existing database, `add_game_thumbnail.sql` and `add_user_theme.sql` are separate incremental migrations; `game_statistics_view.sql` installs or replaces the community view and adds its index if missing. These changes have already been applied on Artemis; do not rerun them unnecessarily.
- Mock data corrections were applied incrementally to the shared database rather than reimporting it. The original generator and bulk data exports are not deployment dependencies. Coordinate any further permission or business-constraint changes with the team.
- Keep new SQL definitions and schema changes in version-controlled SQL files. Review them with the team, apply them deliberately to Artemis, and test the results. A Git push or website deployment does not execute SQL files.
- Coordinate database writes and structural changes. Use dedicated test accounts/records, avoid bulk destructive operations, and take a backup before significant changes. Local CRUD tests affect the same shared database as the live website.
- Never commit real passwords, `.env`, production configuration files, thumbnail bulk imports, mock-data migration files containing account data, full database dumps or backups to this public repository. Do not share terminal output that includes secrets. The current course-server credential arrangement is a temporary shared-host compromise, not a production security model.

## Testing

Check PHP files for syntax errors from the local project terminal:

```bash
docker compose exec app sh -c 'find /app/public /app/scripts -name "*.php" -exec php -l {} \;'
```

When making changes, verify the affected functionality locally before deploying.

- Test regular-user and administrator authentication.
- Verify personal library add, read, update and remove operations.
- Check catalog searching, genre and platform filtering, grouped and ungrouped modes, sorting and pagination.
- Test community statistics filters, sorting and response times.
- Verify thumbnails and browser caching (thumbnail responses specify a one-hour private cache).
- Switch all four themes and verify account persistence and no page jump.
- Verify game details, including missing information.
- Check report generation, invalid date ranges and PDF export.
- Confirm library activity history records changes.
- Verify platform ownership and model management.
- Confirm administrator permissions and catalog changes, including live matching, editing releases and thumbnail uploads.
- Verify that regular users cannot access administrative operations.
- Test the deployed website after publishing changes.

Use dedicated demo accounts and temporary test records instead of modifying existing catalog data unnecessarily.

## Platform-specific setup

### Windows

Docker Desktop with WSL 2 and CPU virtualization enabled is the tested setup. If `docker` is not recognized after installation, close and reopen your terminal or VS Code. Use the AMD64 installer on standard Intel/AMD x64 PCs; ARM-based Windows PCs require the ARM64 installer.

```powershell
wsl --version
docker --version
docker compose version
docker info --format '{{.OSType}}'
```

The last command should return `linux`.

### macOS

Install the correct Docker Desktop version and start it. Follow the quick start with the built-in macOS SSH client. Docker Desktop provides `host.docker.internal` for access to host services. Keep the tunnel bound to `127.0.0.1`. The end-to-end Artemis connection has not yet been tested on Mac.

### Linux setup

With Docker Desktop for Linux, try the normal quick start first. With native Docker Engine, the standard Docker Desktop hostname and loopback tunnel may not be reachable from a bridged container. For native, non-rootless Docker Engine on Linux, the following host-network configuration is an alternative to test.

Create a local file named `compose.linux.yaml` (do not commit personal configuration):

```yaml
services:
  app:
    build: .
    network_mode: host
    volumes:
      - .:/app
    env_file:
      - .env
    environment:
      DB_HOST: 127.0.0.1
    command: ["php", "-S", "127.0.0.1:8000", "-t", "public"]
```

This is a standalone Compose configuration, not an override of `compose.yaml`. Stop the normal Compose app if it is running, keep the same SSH tunnel open, and start with:

```bash
docker compose -f compose.linux.yaml up --build -d
```

Use `docker compose -f compose.linux.yaml` in place of `docker compose` for subsequent commands. The website and SSH listener remain bound to the local machine. Host networking reduces container network isolation; use it only for trusted local development. This Linux alternative is documented but not yet tested by the team. Ask the team for help if it fails rather than exposing the database tunnel to the network.

## Troubleshooting

| Problem | What to check |
| --- | --- |
| `docker` command not found | Install Docker, start it, then reopen your terminal. |
| Cannot connect to Docker engine | Confirm Docker Desktop or Docker Engine is running. |
| `.env` file missing | Copy `.env.example` to `.env` and fill in the database password. |
| Website does not load | Check `docker compose ps`; ensure no other application is using port 8000. |
| Database connection failed | Confirm the SSH tunnel is still open, check `.env`, and recreate the container if credentials changed. |
| SSH says address already in use | Check whether an existing tunnel is already listening on port 3307. Do not open a second one unnecessarily. |
| SSH authentication or forwarding fails | Check group account access and connectivity to Artemis; ask the team or course staff if needed. |
| Unable to log in | Confirm you are using an application demo account, not the Artemis SSH or MariaDB credentials. |
| Administrator controls are missing | Confirm the account has an administrator role and the appropriate permission level. |
| Git refuses to push | Confirm collaborator access and that you are pushing your branch. |
| Local changes do not appear on Artemis | Merge/pull the changes and run `bash deploy.sh` on Artemis. |

To check the container without displaying credentials:

```bash
docker compose ps
docker compose logs --tail=30 app
```

Do not paste your `.env` file or `docker compose config` output into public chats or GitHub issues, as they may reveal credentials.

## Technical references

- [Docker Desktop networking and host.docker.internal](https://docs.docker.com/desktop/features/networking/how-tos/)
- [Docker host networking (Linux)](https://docs.docker.com/engine/network/drivers/host/)
- [Docker Compose environment files](https://docs.docker.com/compose/how-tos/environment-variables/set-environment-variables/)
