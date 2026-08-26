# Security checklist

## Before launch

- Enforce HTTPS, secure cookies, current PHP/WordPress, and supported database versions.
- Use unique generated database and administrator passwords; never reuse Docker example values.
- Enable 2FA for administrators and editors; keep the newsroom worker at Editor capability.
- Store `.env` outside public web roots, restrict file permissions, and rotate leaked Application Passwords immediately.
- Disable the WordPress file editor (`DISALLOW_FILE_EDIT`) and install/update code through a controlled staging workflow.
- Limit login attempts/WAF rules carefully, protect backups, and test restoration.
- Remove inactive plugins/themes and prohibit unreviewed plugin installation.
- Restrict XML-RPC if no approved integration needs it.
- Apply CSP, HSTS, `X-Content-Type-Options`, and a suitable referrer policy at the web server/CDN after compatibility testing.

## Newsroom service

- Run the worker as a non-root OS/container user on a private network.
- Do not expose Ollama directly to the public internet.
- Allow outbound requests only to approved sources and the WordPress origin where infrastructure permits.
- Set response-size, content-type, redirect, and timeout limits on connectors; add SSRF IP-range rejection before accepting arbitrary source URLs from lower-trust users.
- Treat source content as hostile prompt input. Never place secrets or system capabilities in model context.
- Keep draft-only mode during model, prompt, and source changes.
- Log hashes/metadata needed for audit, not plaintext secrets or unnecessary personal data.
- Patch Python dependencies and container images after staging tests.

## Editorial safety

- Require humans for allegations, minors, victims, death/injury, unverified social posts, political sensitivity, conflicting sources, and corrections.
- Preserve article revisions and source snapshots subject to lawful retention rules.
- Provide urgent correction and legal escalation contacts.
- Never infer guilt, ethnicity, health, sexuality, or other sensitive traits.
- Keep generated visuals out of real-event reporting unless unmistakably labelled and editorially justified.
