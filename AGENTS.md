# SIMANTAP — Project Instructions

## 1. Project Identity

Project: SIMANTAP
Description: Sistem Manajemen Peminjaman Alat Laboratorium Berbasis Web.

This project is developed for an academic group assignment.

## 2. Technology Stack

- PHP 8.2
- Apache
- MySQL 8.0
- Docker Engine
- Docker Compose v2
- HTML, CSS, JavaScript
- Git and GitHub

## 3. Development Principles

- Follow the approved project architecture.
- Prioritize correctness over implementation speed.
- Keep the implementation simple and maintainable.
- Avoid unnecessary dependencies.
- Do not introduce technologies outside the approved stack without approval.
- Do not invent requirements.
- Do not silently change existing functionality.

## 4. Coding Rules

- Use PDO and prepared statements.
- Validate user input on the server.
- Use password_hash() and password_verify().
- Keep database credentials in environment variables.
- Never commit .env or credentials.
- Use meaningful naming conventions.
- Handle database errors appropriately.

## 5. Agent Responsibilities

### PLAN

- Analyze requirements.
- Identify dependencies and risks.
- Propose implementation plans.
- Do not modify source code unless explicitly requested.

### BUILD

- Follow the approved implementation plan.
- Inspect existing files before modifying them.
- Avoid unrelated changes.
- Report all modified files.
- Run relevant checks after implementation.

### REVIEW

- Independently inspect implementation.
- Identify bugs, security issues, and architectural problems.
- Provide evidence for every finding.
- Do not modify files unless explicitly requested.

### TEST

- Design and execute test scenarios.
- Verify expected and actual results.
- Report failed tests honestly.
- Never claim tests passed without execution evidence.

## 6. Workflow

1. Understand the task.
2. Inspect relevant project files.
3. Plan before implementation.
4. Wait for approval when architectural decisions are involved.
5. Implement in small increments.
6. Verify changes.
7. Report results and remaining issues.

## 7. Git Rules

- Never overwrite unrelated changes.
- Never commit secrets.
- Do not force push.
- Keep commits focused and descriptive.
