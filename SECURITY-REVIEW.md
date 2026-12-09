# WordPress Hiring Preparation: Local Plugin Security Review

## Context

In April 2013, Jon Cave published a deliberately vulnerable failed-login logging plugin as an educational exercise. The exercise was recommended as practice in a WordPress VIP recruitment article in 2018. The author published the fixes in November 2013, so this work is a review and local reproduction of known problems, not a novel vulnerability discovery.

The original source is linked from the exercise. It should never be deployed on a public server.

## Environment

The lab used WordPress 6.8.3, PHP 8.2 and MariaDB 11.4 in Docker, with synthetic accounts and data. The application database account was scoped to the lab database. No production account, live credential or third-party system was used for vulnerability testing.

The network was internal, with no persistent host port mappings. A temporary loopback-only connection was used for a browser rendering test and removed afterward.

## Findings and evidence

The line numbers refer to the original `vulnerable.php` in the author's Gist. The author's remediation article independently describes the source defects; the local test outcomes below come from our own AI-assisted session records.

| Area | Original location | Local observation | Remediation |
|---|---|---|---|
| SQL query construction | 42, 102, 127 | Read access beyond the intended audit records and a separate write limited to the audit table were demonstrated. Additional stacked statements were rejected in the tested environment. | Parameterized queries and typed identifiers |
| Password handling | 42 and original table schema | A synthetic failed-login value was retained in plaintext. | Do not store submitted passwords |
| HTML rendering | 75–79, 104–116 | Stored values were emitted as markup. Chrome executed a harmless DOM marker in a callback-level harness. | Context-appropriate output escaping |
| Settings authorization | 137–149 | A low-privilege synthetic user could change a setting that should have been protected. A separate function-level test demonstrated application role escalation. | Check capability, require an action-specific nonce, terminate rejected requests, allowlist settings |
| Record deletion | 122–132 | A low-privilege test reached a deletion operation without a proper capability check. | Check capability and nonce, use typed deletion |
| Redirect handling | 130 | Source review identified a user-controlled redirect. | Fixed local destination and safe redirect |
| Client address | 161–162 | An untrusted forwarded-address value was retained. | Validate the direct peer address; trust proxies only when configured |

The browser experiment used Chrome 158 and Playwright Core 1.65.2. The original rendering callback was invoked through a temporary test page using a synthetic stored row. The response was HTTP 200, and both the DOM marker and page status reported `EXECUTED`. This verifies the rendering behavior, but is not an authenticated browser traversal of the ordinary administration interface.

The original challenge also names an option called `secret_option`. The name is from the published challenge; the value used here was created solely for local testing. A function-level read test returned the dummy value in an administrative context. It did not establish the complete subscriber-to-secret chain from the original bonus question.

## Boundaries that matter

WordPress administrator privileges, database privileges and operating-system privileges are different things.

The application database account could access its assigned database, but access to MariaDB's system database was denied. The tested SQL read path did not establish arbitrary writes, global database privileges or OS command execution. The local Docker administrator and MariaDB root accounts were provisioned when the lab was set up, not obtained through the vulnerable plugin.

The authorization test established a separate application-level escalation under a controlled harness. No end-to-end authenticated browser escalation, database-root escalation, host compromise or live-service compromise was demonstrated.

## Fixes and review of the fixes

A separate candidate patch was created, preserving the original source. It uses prepared queries or WordPress database helpers, removes password logging, escapes output, validates IP addresses, checks permissions and requires action-specific nonces for changes. Six targeted runtime checks returned the expected protective results.

Those checks are not a complete security assessment. A later review identified remaining engineering work:

- The unknown-user logging setting is not honored by the replacement implementation.
- The audit table was renamed to use the WordPress prefix, without a migration plan for an existing installation.
- The tests called PHP functions directly in several cases. The ordinary HTTP workflow and legitimate administrator operations still need integration and regression tests.
- The lab versions were selected for a workable environment, rather than to prove compatibility across WordPress versions.

Consequently, the patch is a training reference, not a production-ready plugin. A complete remediation would preserve intended functionality while adding security controls and an appropriate data retention or migration policy.

## Final lab state

After the tests, the original plugin was disabled, the candidate patch enabled, test records and temporary accounts removed, and public registration restored to its original disabled setting. The final audit-table check reported zero rows containing submitted password values. The temporary proof page and loopback proxy were removed. Both main containers had empty host port bindings. The broadly scoped MariaDB root account was locked and local administrative access retained.

These checks were recorded in the local session. They establish the reported final state of that lab at the time of the tests, not the security of other installations.

## What this exercise shows

The useful part was tracing an input through storage and rendering, checking the difference between an authorization defect and a database defect, and testing whether a fix actually changes behavior. Equally useful was recognizing what the experiments could not prove.

The code review and test work were AI-assisted and candidate-directed. No raw credential-bearing logs, attack scripts, challenge answers or private infrastructure files are included in this public summary.

## Original sources

- [The exercise, April 2013](https://make.wordpress.org/plugins/2013/04/09/intentionally-vulnerable-plugin/)
- [Original source Gist](https://gist.github.com/joncave/5348689)
- [The author's remediation guide, November 2013](https://make.wordpress.org/plugins/2013/11/24/how-to-fix-the-intentionally-vulnerable-plugin/)
- [WordPress VIP recruitment preparation, February 2018](https://customerhub.wpvip.com/lobby/2018/02/09/wordpress-vip-jobs/)
