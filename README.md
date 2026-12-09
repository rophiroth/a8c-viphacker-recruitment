# Automattic VIP Hacker | Recruitment

This repository brings together the technical work I completed while exploring Automattic's recruitment process in December 2026. I have kept the initial discovery brief so that the main focus remains my WordPress plugin review, the changes I made, and the results I verified.

## How I found the recruitment opportunity

I came across Automattic's recruitment invitation while looking at HTTP response headers. The `X-hacker` header caught my attention and led me to the [VIP Hacker recruitment page](https://join.a8c.com/viphacker). I checked the public WordPress VIP source to better understand the context of the invitation.

## The application challenge

The [Experienced Software Engineer application](https://automattic.com/work-with-us/job/experienced-software-engineer/) included a question that directed candidates to a WordPress.com API response. I followed the challenge instructions and obtained the requested secret. I am keeping the answer itself out of this public repository.

I was curious whether the response headers pointed to a deeper challenge. I explored that possibility using different diagnostic tools and WordPress-related tooling. I did not establish that there was an additional secret or a further required stage. I kept those exploratory notes separate rather than treating an unconfirmed hypothesis as a result.

## My WordPress plugin review

I completed this exercise while preparing my Automattic application. I used the WordPress Plugins Team's [original challenge](https://make.wordpress.org/plugins/2013/04/09/intentionally-vulnerable-plugin/) as my starting point. The plugin was deliberately written with security flaws, so I wanted to go beyond identifying suspicious code: I wanted to understand what actually happened at runtime, fix the underlying problems, and check that the fixes worked.

### My approach

I created an isolated Docker environment running WordPress 6.8.3, PHP 8.2 and MariaDB 11.4. I used synthetic users and data, with no published ports. I kept the original plugin separate from my hardened version so that I could compare their behavior.

I started with the failed-login logging functionality and followed the data through the database and the administrative interface. I then examined how the plugin handled authorization, database queries and user-controlled output.

### What I found and how I addressed it

| Finding | What I changed |
| --- | --- |
| SQL injection | Replaced unsafe query construction with WordPress database APIs and typed prepared statements. |
| Cross-site scripting (XSS) | Escaped text, attributes and URLs in their appropriate output contexts. |
| Plaintext password logging | Removed password collection and storage from the logging functionality. |
| Missing authorization checks and weak CSRF protection | Added capability checks and action-specific nonce verification to privileged operations. |
| Unrestricted settings updates | Restricted changes to the plugin's own supported setting. |
| Untrusted forwarded IP headers | Used the direct connection address instead of trusting arbitrary forwarded headers. |
| Database and redirect hygiene | Used the WordPress table prefix, safe redirects and explicit termination after redirects. |

### What I verified

I reproduced the vulnerable behavior using the local test environment. I confirmed that a synthetic Subscriber account could gain WordPress Administrator privileges, and that the vulnerable database read path exposed synthetic application data. I also confirmed execution of a harmless stored-XSS marker in a browser test of the plugin's output callback.

The distinction between application and system privileges matters here. My tests established WordPress Administrator access, not operating-system or MariaDB root access. The database account was limited to the lab database. The browser test exercised the output callback directly rather than a full authenticated UI workflow.

The [hardened plugin source](patched-plugin/) is included in this repository. After switching to my hardened copy, the recorded checks confirmed that password storage was removed, the tested stored-XSS output and SQL injection were blocked, spoofed forwarded IP values were ignored, and Subscriber accounts could no longer change settings or delete audit entries. Both patched PHP files passed syntax checks.

### Final state

I left the hardened plugin active and the original inactive, removed the temporary escalation account and synthetic password-bearing records, restored the registration settings, and kept the Docker network isolated. I also restricted the MariaDB root account to local administration.

For me, the important result was not just finding a vulnerability. It was understanding the boundaries of each finding and being able to demonstrate that the repaired behavior held under testing.

## References and scope

- [Review an intentionally vulnerable plugin](https://make.wordpress.org/plugins/2013/04/09/intentionally-vulnerable-plugin/)
- [Original exercise source](https://gist.github.com/joncave/5348689)
- [How to fix the intentionally vulnerable plugin](https://make.wordpress.org/plugins/2013/11/24/how-to-fix-the-intentionally-vulnerable-plugin/)

This is my local implementation and review of the public WordPress exercise, prepared as application-related technical work. It is not an official Automattic assessment report or a test against a live third-party system. I used AI assistance during research, testing and documentation. This public summary excludes credentials, challenge answers and operational exploit details.
