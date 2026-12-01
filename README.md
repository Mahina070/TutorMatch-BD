# TutorMatch BD

TutorMatch BD is a Laravel application that helps students and parents find
home tutors. It includes student and tutor accounts, tutor verification,
tuition requests and applications, reviews, notifications, and an admin
dashboard. Tutor matching is currently rule-based and ranks tutors using
subject, grade, location, budget, experience, teaching mode, and availability.

## Setup

See [INSTALL.md](INSTALL.md) for the project setup and run instructions.

## Give teammates the project code

`master` contains the full project. To bring it into a teammate's existing
branch, merge `origin/master` into that branch and push the result. For example,
the owner of the `maisha` branch runs:

```bash
git fetch origin
git switch maisha
git merge origin/master
git push origin maisha
```

Repeat with `yeah` and `anmun` in place of `maisha` for the other teammates.
Resolve any merge conflicts before completing the merge and pushing. Merging
preserves each branch's history and existing commits.

## Technology

- PHP 8.2 or newer
- Laravel 12
- Composer
- Node.js and npm
