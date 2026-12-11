# GitSync + STACK workshop appliance

This project starts a local Moodle instance containing GitSync and STACK, a
MariaDB database, and a command-line workbench for GitSync exercises. Moodle
is available from the host browser at `http://localhost:8080` by default.

The course is seeded from questions in the [STACK question library]
(https://github.com/maths/moodle-qtype_stack/tree/master/samplequestions/stacklibrary).
It has one course-level question bank and two quiz-level question banks. The
repositories used in the practical exercise are intentionally **not** seeded:
each participant creates their own.

## Start

1. Copy `.env.example` to `.env` and, if required, choose a free
   `MOODLE_PORT`.
2. Run `docker compose up --build -d`.
3. Wait until `docker compose ps` reports Moodle as healthy, then sign in at
   `http://localhost:8080` using the administrator credentials in `.env`.

The first build downloads Moodle, STACK, GitSync, and the GitSync dependency
from their upstream GitHub repositories. Subsequent starts use Docker cache.

## Participant exercise

Open a shell in the supplied workbench:

```powershell
docker compose run --rm workbench bash
```

Inside that shell, create a repository and export the course question bank:

```bash
mkdir linear-course
cd linear-course
git init
cd ..
gitsync createrepo -l course -n 2 -d linear-course
```

The workbench supplies a placeholder Git identity so the initial export can
commit. Participants who will push their repository should replace it with
their own identity using `git config --global user.name` and
`git config --global user.email`.

GitSync commits the initial export. Inspect and edit a question XML file with
VS Code, commit it, then import the changes:

```bash
git -C linear-course status
git -C linear-course add .
git -C linear-course commit -m "Adjust workshop question"
gitsync importrepotomoodle -f linear-course/workshop_course_gitsync-stack-workshop_question_manifest.json
```

The seeded workshop course has id `2`; using its numerical id avoids
command-line quoting issues in GitSync's argument parser. To work with a
quiz-level question bank, find its activity id in Moodle's quiz URL and use
`-l module -n <activity-id>` in place of the course options.
`gitsync help createrepo` displays the upstream script options.

The workshop's GitSync token is local to this Docker stack and is made
available only to the workbench container. Do not reuse this configuration for
an internet-facing Moodle site.

## VS Code

Open this folder in VS Code, install the Dev Containers extension, and choose
**Dev Containers: Reopen in Container**. The configuration attaches to the
running `workbench` service, so its terminal has `git`, PHP, and `gitsync`.

## Reset

`docker compose down -v` removes Moodle's database and data volumes. Delete
the contents of `work/` separately if you also want to discard participants'
repositories. This is destructive.

## Source and licensing

Moodle, GitSync, STACK, and the sample question XML are downloaded from their
respective upstream Git repositories during image build. Consult their source
trees for licence terms before redistributing a modified workshop image.
