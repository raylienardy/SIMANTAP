## Authentication Hardening (Phase 1.3A)

### Test Matrix

| ID | Test Case | Type | Expected Result | Status |
|----|-----------|------|-----------------|--------|
| AUTH-01 | Login with valid credentials | Positive | Redirect to dashboard, session active | PASSED |
| AUTH-02 | Login with invalid password | Negative | Error message, no session created | PASSED |
| AUTH-03 | Login without CSRF token | Negative | Request rejected, error message | NOT TESTED |
| AUTH-04 | Login with invalid CSRF token | Negative | Request rejected, error message | NOT TESTED |
| AUTH-05 | Logout via POST with CSRF | Positive | Session destroyed, redirect to login | PASSED |
| AUTH-06 | Logout via GET | Negative | Redirected to dashboard (POST required) | NOT TESTED |
| AUTH-07 | Logout without CSRF | Negative | Redirected to dashboard | NOT TESTED |
| AUTH-08 | Session ID changes after login | Positive | New session ID cookie after login | NOT TESTED |
| AUTH-09 | CSRF token changes after login | Positive | New CSRF token after successful login | NOT TESTED |
| AUTH-10 | Cookie Secure matches APP_SECURE_COOKIE | Positive | Secure flag set/unset per env | NOT TESTED |
| AUTH-11 | Idle timeout after 30 min | Positive | Redirect to login after idle | NOT TESTED |
| AUTH-12 | 5 failed logins on same username | Negative | Rate limited, generic error | NOT TESTED |
| AUTH-13 | 20+ failed logins from same IP | Negative | Rate limited, generic error | NOT TESTED |
| AUTH-14 | Concurrent login requests | Negative | Rate limiting handles concurrent | NOT TESTED |
| AUTH-15 | Dashboard access after login | Positive | Dashboard loads correctly | PASSED |
| AUTH-16 | All transaction features work | Positive | Alat, peminjaman, pengembalian work | NOT TESTED |

### Rate Limiting Tests

| ID | Scenario | Threshold | Expected | Status |
|----|----------|-----------|----------|--------|
| RL-01 | 5 failures on username | 5/15min | Blocked | NOT TESTED |
| RL-02 | 20 failures on IP | 20/15min | Blocked | NOT TESTED |
| RL-03 | Successful login clears rate limit | - | Limit cleared | NOT TESTED |
| RL-04 | Attempts expire after 15 min | - | Limit expires | NOT TESTED |

### Session Tests

| ID | Scenario | Expected | Status |
|----|----------|----------|--------|
| SES-01 | Cookie HttpOnly | Enabled | NOT TESTED |
| SES-02 | Cookie SameSite | Lax | NOT TESTED |
| SES-03 | Cookie Secure (dev HTTP) | Disabled | NOT TESTED |
| SES-04 | Cookie Secure (prod HTTPS) | Enabled | NOT TESTED |
| SES-05 | session.use_strict_mode | Enabled | NOT TESTED |
| SES-06 | Session regeneration on login | Yes | NOT TESTED |
