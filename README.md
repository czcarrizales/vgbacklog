# VGBacklog

A video game catalog and personal game library application for CMPS 3420 (Database Systems). Built with PHP, HTML, CSS, JavaScript and MariaDB.

## Quick start

**You only need Git, a code editor (such as VS Code), Docker, and access to the group's Artemis account.** You do not need to install PHP or MariaDB separately. Everyone connects to the same database on Artemis.

### 1. Install and start Docker

Download [Docker Desktop](https://www.docker.com/products/docker-desktop/) for your operating system. On Windows, use the WSL 2 backend. On Mac, choose the installer for your processor (Apple Silicon or Intel). Linux users can also use Docker Engine with the Compose plugin; see [Linux setup](#linux-setup) below.

### 2. Clone the project

```bash
git clone https://github.com/czcarrizales/vgbacklog.git
cd vgbacklog
```

Open the `vgbacklog` folder in VS Code.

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

Open a second terminal in VS Code and run:

```bash
docker compose up --build -d
```

Open **[http://localhost:8000](http://localhost:8000)**.

The initial test page should display a successful database connection and approximately 10,000 games.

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
│   └── database.example.php  # Credential-free PDO configuration example
├── database/
│   └── schema.sql            # Reference snapshot of the existing database schema
├── public/                   # Only these files are deployed to public_html
│   ├── includes/
│   │   └── database.php      # Shared PDO connection for local and Artemis use
│   └── index.php             # Application entry point
├── .dockerignore
├── .env.example              # Local connection settings template
├── .env                      # Your private file; not tracked by Git
├── .gitattributes
├── .gitignore
├── compose.yaml              # Local PHP service and source-code mount
├── deploy.sh                 # Publish public files to Artemis
├── Dockerfile                # PHP 8.5.13 with PDO MySQL
└── README.md
```

## Database workflow and precautions

- Artemis is the shared source of truth for game data, users, libraries, views, stored procedures and triggers.
- Docker runs the PHP application locally. It does not run a separate database or synchronize database copies.
- `database/schema.sql` is a reference snapshot of the original 14 tables. Its logical structure was verified against Artemis; the server-specific encryption key option was removed for portability. Do not run this snapshot against the populated Artemis database.
- Keep new SQL definitions and schema changes in version-controlled SQL files. Review them with the team, apply them deliberately to Artemis, and test the results. A Git push or website deployment does not execute SQL files.
- Coordinate database writes and structural changes. Use dedicated test accounts/records, avoid bulk destructive operations, and take a backup before significant changes. Local CRUD tests affect the same shared database as the live website.
- Never commit real passwords, `.env`, production configuration files, full database dumps or backups to this public repository. Do not share terminal output that includes secrets. The current course-server credential arrangement is a temporary shared-host compromise, not a production security model.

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
| Git refuses to push | Confirm collaborator access and that you are pushing your branch. |
| Local changes do not appear on Artemis | Merge/pull the changes and run `bash deploy.sh` on Artemis. |

To check the container without displaying credentials:

```bash
docker compose ps
docker compose logs --tail=30 app
```

Do not paste your `.env` file or `docker compose config` output into public chats or GitHub issues, as they may reveal credentials.

## Technical references

- [Docker Desktop networking and host.docker.internal](https://docs.docker.com/desktop/features/networking/networking-how-tos/)
- [Docker host networking (Linux)](https://docs.docker.com/engine/network/drivers/host/)
- [Docker Compose environment files](https://docs.docker.com/compose/how-tos/environment-variables/set-environment-variables/)
