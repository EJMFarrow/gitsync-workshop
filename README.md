# GitSync + STACK workshop appliance

This repository starts a local Moodle instance containing GitSync and STACK,
a MariaDB database, and a command-line workbench for GitSync exercises.
Moodle is available from the host browser at `http://localhost:8080` by
default.

The course is seeded from questions in the [STACK question library]
(https://github.com/maths/moodle-qtype_stack/tree/master/samplequestions/stacklibrary).
It has one course-level question bank and two quiz-level question banks. Each
bank contains three distinct STACK questions; no seeded question appears in
more than one bank. The repositories used in the practical exercise are
intentionally **not** seeded: each participant creates their own.

## Prerequisites and installation

Install the following before starting the workshop.

1. [Git](https://git-scm.com/downloads), used to obtain this workshop and to
   work with exported question repositories. Check the installation with
   `git --version`.
2. [Docker Desktop](https://www.docker.com/products/docker-desktop/), which
   includes Docker Compose v2. On Windows, enable the WSL 2 backend and use
   Linux containers. Check that Docker is running with `docker version` and
   `docker compose version`.
3. A free host port for Moodle. The default is `8080`; change `MOODLE_PORT` in
   `.env` if it is already in use.
4. Internet access for the first build. Docker downloads base images, while
   the build downloads Moodle, GitSync, STACK, and their dependencies from
   their upstream Git repositories.

Docker needs enough free disk space and memory for Moodle, MariaDB, and the
build images. Close other resource-intensive Docker workloads before the
workshop if Docker Desktop reports low resources.

[Visual Studio Code](https://code.visualstudio.com/) and its [Dev Containers
extension](https://marketplace.visualstudio.com/items?itemName=ms-vscode-remote.remote-containers)
are optional, but convenient for editing the exported XML files.

## Get the workshop

Obtain a clone of this repository from the workshop organiser, then open a
PowerShell terminal in its top-level directory. If you received a source
archive instead, extract it and open a terminal in the extracted directory.

Create your local settings file:

```powershell
Copy-Item .env.example .env
```

Open `.env` and change `MOODLE_PORT` only if `8080` is unavailable. The other
values are deliberately local workshop credentials. Do not use them for a
public Moodle site.

## Start Moodle

Build and start the stack:

```powershell
docker compose up --build -d
```

The first build can take some time because it fetches all upstream source
trees. Check progress and wait for Moodle to become healthy:

```powershell
docker compose ps
```

When the `moodle` service is healthy, open `http://localhost:8080` (or the
port selected in `.env`) and sign in with `MOODLE_ADMIN_USER` and
`MOODLE_ADMIN_PASSWORD` from `.env`.

On its first start, the workbench creates a GitSync clone in `work/gitsync`
and installs its workshop-only `cli/config.php`.

## Participant exercise: use the GitSync PHP scripts

GitSync is normally used from a clone of
[`moodle-qbank_gitsync`](https://github.com/maths/moodle-qbank_gitsync). This
workshop creates that clone automatically in the persisted `work/` directory.
Run the PHP files in its `cli/` directory directly; there is no `gitsync`
wrapper command.

Open a workbench shell:

```powershell
docker compose exec workbench bash
```

This opens a shell in the already-running `workbench` container. Its working
directory is `/workspace`; on the host, that is this repository's `work/`
directory. Inside the shell, move to GitSync's CLI directory:

```bash
cd /workspace/gitsync/cli
```

`cli/config.php` contains the URL and local token needed to contact this
workshop's Moodle instance. The token is
valid only for this local Docker stack.

Create an empty repository for the exported course, then run GitSync's
`createrepo.php` script:

```bash
mkdir /workspace/linear-course
git -C /workspace/linear-course init
php createrepo.php -l course -n 2 -d linear-course
```

The seeded workshop course has id `2`; using the numerical id avoids
command-line quoting issues in GitSync's argument parser. GitSync commits the
initial export. Inspect the result:

```bash
git -C /workspace/linear-course status
git -C /workspace/linear-course log --oneline -1
```

Edit a question XML file in `/workspace/linear-course` (on the host this is
the repository's `work/linear-course` directory), then commit the change:

```bash
git -C /workspace/linear-course add .
git -C /workspace/linear-course commit -m "Adjust workshop question"
```

Import the changed repository back into Moodle with the corresponding PHP
script:

```bash
php importrepotomoodle.php -f linear-course/workshop_course_gitsync-stack-workshop_question_manifest.json
```

For usage and options, ask the PHP script itself:

```bash
php createrepo.php -h
php importrepotomoodle.php -h
```

To work with a quiz-level question bank, find its activity id in the quiz URL
in Moodle and use `-l module -n <activity-id>` instead of the course options.

The workbench has a placeholder Git identity so the initial export can commit.
Before pushing an exported repository anywhere, set your own identity in that
repository, for example:

```bash
git -C /workspace/linear-course config user.name "Your Name"
git -C /workspace/linear-course config user.email "you@example.edu"
```

## VS Code

Open this workshop folder in VS Code and edit files in `work/linear-course`
on the host. Alternatively, install the Dev Containers extension and choose
**Dev Containers: Reopen in Container**. The configuration attaches to the
running `workbench` service, whose terminal has `git`, PHP, and the GitSync
source clone under `/workspace/gitsync`.

## Reset

`docker compose down -v` removes Moodle's database and data volumes. Delete
the contents of `work/` separately if you also want to discard participant
clones and exported repositories. These actions are destructive.

## Source and licensing

Moodle, GitSync, STACK, and the sample question XML are downloaded from their
respective upstream Git repositories during image build. Consult their source
trees for licence terms before redistributing a modified workshop image.
