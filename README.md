# Automattic VIP Hacker | Recruitment

Notes and code from my Automattic application (December 2026).

## How I found VIP Hacker

While debugging a quiz we host on WordPress, I noticed the `X-hacker` header. It pointed to the [VIP Hacker recruitment page](https://join.a8c.com/viphacker). I also checked the public WordPress VIP source.

## The application challenge

The [Experienced Software Engineer application](https://automattic.com/work-with-us/job/experienced-software-engineer/) included a challenge involving the WordPress.com API. I followed the instructions and got the requested secret.

Using different diagnostic tools, including WordPress tools, I also checked whether the response headers contained any further clues. Nothing conclusive came up, so I left those notes out of the repository. The secret itself is not included either.

## WordPress plugin review

As part of my application, I worked on the WordPress Plugins Team's [intentionally vulnerable plugin exercise](https://make.wordpress.org/plugins/2013/04/09/intentionally-vulnerable-plugin/). The goal was to review the code, test the vulnerabilities locally, fix them and test the patched version.

### Test environment

I set up an isolated Docker environment with WordPress 6.8.3, PHP 8.2 and MariaDB 11.4, using dummy users and data with no published ports.

The original plugin and the patched version were kept separate. The review covered failed-login logging, database queries, authorization and output handling.

### Findings and fixes

| Finding | Fix |
| --- | --- |
| SQL injection | Used WordPress database APIs and prepared statements. |
| Cross-site scripting (XSS) | Escaped text, attributes and URLs on output. |
| Plaintext password logging | Removed password collection and storage. |
| Missing authorization checks and weak CSRF protection | Added capability checks and action-specific nonces. |
| Unrestricted settings updates | Limited updates to the plugin's own supported setting. |
| Untrusted forwarded IP headers | Used the direct connection address instead. |
| Database and redirect handling | Used the WordPress table prefix, safe redirects and explicit termination after redirects. |

### Test results

Local tests confirmed escalation from Subscriber to WordPress Administrator, exposure of dummy application data through SQL injection, and execution of a harmless stored-XSS marker.

The access obtained was at the WordPress level, not MariaDB or OS root. The database account was limited to the lab database. The browser test covered the output callback directly, not the full authenticated UI workflow.

After activating the [patched plugin](patched-plugin/), I checked that password storage was removed, the tested XSS and SQL injection were blocked, spoofed forwarded IP headers were ignored, and Subscribers could no longer change settings or delete logs. Both PHP files passed syntax checks.

### Cleanup

The patched plugin was left active and the original inactive. I removed the temporary account and password-bearing test records and restored the registration settings. The network remained isolated, with MariaDB root access restricted to local administration.

## References

- [Intentionally vulnerable plugin exercise](https://make.wordpress.org/plugins/2013/04/09/intentionally-vulnerable-plugin/)
- [Original plugin source](https://gist.github.com/joncave/5348689)
- [How to fix the intentionally vulnerable plugin](https://make.wordpress.org/plugins/2013/11/24/how-to-fix-the-intentionally-vulnerable-plugin/)

All plugin testing was done in my local lab. This is not an official Automattic assessment report. I used AI assistance for research, testing and documentation. Credentials, challenge answers and exploit instructions are not included.
