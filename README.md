# Automattic VIP Hacker | Recruitment

This repository brings together my technical work during Automattic's recruitment process in December 2026. The initial discovery provides some context, but the main focus is my WordPress plugin review, the changes I made, and the results of testing them.

## How I found the recruitment opportunity

Debugging a quiz we host on WordPress led me somewhere unexpected: Automattic's recruitment invitation. The `X-hacker` header caught my attention and led me to the [VIP Hacker recruitment page](https://join.a8c.com/viphacker). Looking through the public WordPress VIP source helped me better understand the context of the invitation.

## The application challenge

The [Experienced Software Engineer application](https://automattic.com/work-with-us/job/experienced-software-engineer/) included a question that directed candidates to a WordPress.com API response. Following the challenge instructions led me to the requested secret, which I have kept out of this public repository.

Curiosity about the response headers led to some further investigation using different diagnostic tools and WordPress-related tooling. None of that exploration established the existence of another secret or a further required stage. Those notes remain separate from the confirmed results.

## My WordPress plugin review

While preparing my Automattic application, I took on the WordPress Plugins Team's [original challenge](https://make.wordpress.org/plugins/2013/04/09/intentionally-vulnerable-plugin/). Since the plugin was deliberately written with security flaws, identifying suspicious code was only the starting point. My goal was to understand what actually happened at runtime, fix the underlying problems, and check that the fixes worked.

### My approach

For testing, I set up an isolated Docker environment running WordPress 6.8.3, PHP 8.2 and MariaDB 11.4, using synthetic users and data with no published ports. Keeping the original plugin separate from my hardened version made it possible to compare their behavior.

The failed-login logging functionality was my starting point. Tracing the data through the database and the administrative interface led to a closer examination of how the plugin handled authorization, database queries and user-controlled output.

### What I found and how I addressed it

| Finding | Fix |
| --- | --- |
| SQL injection | Replaced unsafe query construction with WordPress database APIs and typed prepared statements. |
| Cross-site scripting (XSS) | Escaped text, attributes and URLs in their appropriate output contexts. |
| Plaintext password logging | Removed password collection and storage from the logging functionality. |
| Missing authorization checks and weak CSRF protection | Added capability checks and action-specific nonce verification to privileged operations. |
| Unrestricted settings updates | Restricted changes to the plugin's own supported setting. |
| Untrusted forwarded IP headers | Used the direct connection address instead of trusting arbitrary forwarded headers. |
| Database and redirect hygiene | Used the WordPress table prefix, safe redirects and explicit termination after redirects. |

### What the tests confirmed

Testing in the local environment confirmed that a synthetic Subscriber account could gain WordPress Administrator privileges and that the vulnerable database read path exposed synthetic application data. A separate browser test of the plugin's output callback also confirmed execution of a harmless stored-XSS marker.

The distinction between application and system privileges matters here. My tests established WordPress Administrator access, not operating-system or MariaDB root access. The database account was limited to the lab database. The browser test exercised the output callback directly rather than a full authenticated UI workflow.

The [hardened plugin source](patched-plugin/) is included in this repository. After switching to my hardened copy, the recorded checks confirmed that password storage was removed, the tested stored-XSS output and SQL injection were blocked, spoofed forwarded IP values were ignored, and Subscriber accounts could no longer change settings or delete audit entries. Both patched PHP files passed syntax checks.

### Final state

After testing, I left the hardened plugin active and the original inactive. Cleanup included removing the temporary escalation account and synthetic password-bearing records and restoring the registration settings. The Docker network remained isolated, and the MariaDB root account was restricted to local administration.

## References and scope

- [Review an intentionally vulnerable plugin](https://make.wordpress.org/plugins/2013/04/09/intentionally-vulnerable-plugin/)
- [Original exercise source](https://gist.github.com/joncave/5348689)
- [How to fix the intentionally vulnerable plugin](https://make.wordpress.org/plugins/2013/11/24/how-to-fix-the-intentionally-vulnerable-plugin/)

This is my local implementation and review of the public WordPress exercise, prepared as application-related technical work. It is not an official Automattic assessment report or a test against a live third-party system. AI assistance supported my research, testing and documentation. This public summary excludes credentials, challenge answers and operational exploit details.
