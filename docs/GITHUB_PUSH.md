# Pushing the website to GitHub

Repository: https://github.com/nazrulislam01865/ITQANConsulting (branch `main`)

Only you push to GitHub.

Run each command in PowerShell, inside the project folder
(`C:\Users\ASUS\Projects\ITQAN-website`), one at a time.

## 1. Check you are in the right place

```powershell
git remote -v
```

Expected: two lines with `https://github.com/nazrulislam01865/ITQANConsulting.git`.

```powershell
git branch --show-current
```

Expected: `main`.

## 2. Check nothing is left unsaved

```powershell
git status --short
```

Expected: nothing printed. If files are listed, they are changes that are not committed yet. Ask before pushing, and never commit `.env`, `database/*.sqlite`, uploads or passwords.

## 3. See what will be sent

```powershell
git log --oneline origin/main..HEAD
```

Expected: one line per commit that GitHub does not have yet.

## 4. Get anything new from GitHub first

```powershell
git pull --rebase origin main
```

Expected: `Already up to date.` or `Successfully rebased`.
If it says `CONFLICT`, stop and ask for help. Do not force anything.

## 5. Push

```powershell
git push origin main
```

Expected: it ends with a line like `abc1234..def5678  main -> main`.
If it asks you to sign in, sign in with the GitHub account that has access to the repository.

## 6. Confirm

```powershell
git status -sb
```

Expected: `## main...origin/main` with no `[ahead ...]`.

Then open https://github.com/nazrulislam01865/ITQANConsulting/commits/main and check that your latest commit is at the top.

## Never do these

- `git push --force` (it can delete other people's work on GitHub)
- `git reset --hard` (it deletes your local changes)
- committing `.env`, database files, uploads, API keys or passwords

## After pushing

Deploy with Section 1 of the Live Server Deployment Guide. This round includes new database migrations (the About section). The guide's migrate step runs them; never use `migrate:fresh`.
