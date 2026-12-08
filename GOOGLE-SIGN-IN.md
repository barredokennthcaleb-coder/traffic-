# Google Sign-In

Google Sign-In is an optional second way to sign in to an **existing** account.
It never creates a user, assigns a role, changes an account status, or bypasses
approval. Password sign-in, sessions, middleware, and role routing are
unchanged.

## How it works

1. The login page shows the Google button only when the server has a client id
   and `GOOGLE_LOGIN_ENABLED = true`.
2. Google Identity Services returns a signed Google ID token directly to the
   browser. **No client secret is sent to or needed by the browser.**
3. The app verifies the ID token locally against Google's published JWKS:
   signature (RS256), issuer, audience, expiry, nonce, and `email_verified`.
4. The verified Google email is matched directly against the email saved in
   **User Management**. Unknown users are rejected with
   `GOOGLE_LOGIN_REJECTED_UNKNOWN_USER`; inactive/suspended users are rejected
   with `GOOGLE_LOGIN_REJECTED_DISABLED_ACCOUNT`.
5. On success the same session helper used by password login starts the
   session, and the role comes only from the `users` table.

The original server-side redirect flow is still available at
`/auth/google` when a valid client secret and redirect URI are configured, but
the login page now uses the browser button. The browser button works even when
the client secret is missing or invalid because it only uses the public client
id.

There is no separate linking step. If the Gmail address already exists in User
Management, the owner can sign in with Google immediately. If the email is
changed in User Management, the next Google sign-in uses the new address.
Gmail dot/plus aliases and `@googlemail.com` are matched to the same mailbox,
but an ambiguous match between two user rows is refused rather than guessed.

Only Gmail accounts are accepted, matching the app's existing account policy.

## Google Cloud setup

1. Open **Google Cloud Console → APIs & Services → Credentials**.
2. Create an **OAuth client ID** of type **Web application**.
3. Add an **Authorized JavaScript origin** for the exact site origin. It is an
   origin only: no path, no trailing slash. For the PHP dev server on port
   8080:

   ```
   http://localhost:8080
   ```

   If you open the app through the Apache vhost on port 80, add
   `http://localhost`. For production add the HTTPS origin, for example
   `https://traffic.example.com`.

4. The browser button does **not** need a redirect URI or client secret. If
   you also want the optional server-side redirect fallback, add an
   **Authorized redirect URI** that exactly matches the app, including host,
   port, subfolder, and no trailing slash:

   ```
   http://localhost:8080/auth/google/callback
   ```

5. The public client id used by this system is already committed in
   `app/Config/Google.php`, so no `.env` value is required for the browser
   button. To use a different OAuth client, override it in `.env` (never put
   the client secret in a view or JavaScript file):

```ini
GOOGLE_CLIENT_ID = '....apps.googleusercontent.com'
GOOGLE_LOGIN_ENABLED = true
```

   The following two values are only for the optional redirect fallback and
   are not required by the login-page button:

```ini
GOOGLE_CLIENT_SECRET = 'GOCSPX-....'
GOOGLE_REDIRECT_URI = 'http://localhost:8080/auth/google/callback'
```

Setting `GOOGLE_LOGIN_ENABLED = false` hides the button and rejects the Google
endpoints. `GOOGLE_CLIENT_ID` in `.env` overrides the committed public client
id.

If the OAuth consent screen is in **Testing** mode, add the Gmail account under
**OAuth consent screen → Test users**.

## User Management

The Users page is the allow-list. An account can use Google sign-in when:

- its email is a Gmail address,
- the Google token reports that email as verified, and
- the account status is `active`.

No Google column, link token, or admin action is needed. Add or edit the user
in **Settings → Users** with the same Gmail address the owner will use.

## Audit trail

Google events are written as JSON lines to:

```
writable/logs/google-auth-YYYY-MM-DD.log
```

Events:

- `GOOGLE_LOGIN_SUCCESS`
- `GOOGLE_LOGIN_FAILED`
- `GOOGLE_LOGIN_REJECTED_UNKNOWN_USER`
- `GOOGLE_LOGIN_REJECTED_DISABLED_ACCOUNT`

Tokens, authorization codes, client secrets, and raw ID tokens are never
logged. The client secret is read only from the environment on the server.

## Tests

The unit tests generate a local RSA key and verify token handling without
contacting Google or touching the application database:

```bash
vendor/bin/phpunit tests/unit/GoogleAuthTest.php
vendor/bin/phpunit tests/unit/GoogleAccountAuthorizerTest.php
```

They cover valid tokens, wrong audience, unverified email, expiry, tampering,
wrong signing key, nonce mismatch, issuer validation, the authorization URL,
the enabled switch, Gmail dot/plus/`googlemail.com` matching, direct email
matching against User Management, unknown accounts, and disabled accounts.

## Production checklist

- Serve the app over HTTPS and add the exact HTTPS origin to **Authorized
  JavaScript origins**.
- Use a dedicated Google Cloud project and OAuth client.
- Keep `.env` out of version control and restrict its file permissions.
- Keep `GOOGLE_LOGIN_ENABLED = false` until the origin and consent screen are
  confirmed.
- Make sure every Google user has an active Gmail address in User Management.
