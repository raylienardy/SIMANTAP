### Replay Mitigation

- **CSRF Token per Form**: Each rendered page/form gets a unique token in `$_SESSION['csrf_token']`.
- **Token Regeneration**: CSRF token regenerated on successful login (`session_regenerate_id(true)` + new `$_SESSION['csrf_token']`).
- **Double Submit Prevention**: `hash_equals()` comparison on every mutating POST.
- **POST-only Logout**: Logout form requires POST + CSRF token.

### Concurrent Session Attacks

- **session_regenerate_id(true)**: Prevents session fixation by invalidating old session ID after login.
- **session.use_strict_mode**: Prevents uninitialized session IDs from being accepted.
- **Per-request last_activity check**: Expired sessions are destroyed even if cookie exists.

### Race Conditions

- **MySQL-based rate limiting**: Append-only inserts, no counter update contention.
- **Session regeneration atomic**: `session_regenerate_id(true)` is atomic in PHP.
- **Conditional updates**: All stock/status updates use conditional `UPDATE ... WHERE`.

### Storage Engine Attacks

- **InnoDB**: All tables use InnoDB engine with foreign keys.
- **Transactions**: All mutating operations use `beginTransaction()/commit()/rollBack()`.

### Fail-open vs Fail-closed

- **Fail-closed**: Login requires valid CSRF token. Rate limiting blocks after threshold. Session validation required before all protected routes.
- **Fail-safe**: Generic error messages prevent information disclosure on auth failures.
