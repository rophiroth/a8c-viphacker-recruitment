# WordPress Hiring Test: Technical Investigation

Automattic recruitment challenge and related WordPress security practice | 8–9 December 2026 (UTC).

This repository documents a candidate-led investigation of Automattic's public hiring test, prompted by recruiting messages in HTTP response headers. It is not an Automattic security disclosure, an official coding trial, or a claim of access to its internal systems.

The interesting question was simple: where does the recruiting clue lead, and which of the things discovered along the way actually belong to the hiring process?

## 1. Following the headers

The investigation started with HTTP headers and WordPress-related services. Public responses from several Automattic properties contained the custom header `X-hacker`, including invitations to look at job openings through the join.a8c.com domain. The VIP recruitment link redirected to the careers site. The public WordPress VIP plugin repository also contains code that sets a recruiting header. This was useful corroboration: the message is an intentional recruiting feature, rather than a security error.

The Experienced Software Engineer application has a separate technical question involving a public WordPress.com API. It asks applicants to follow the endpoint's instructions and return the value of a field called `secret`.

A normal request and a request following the published instructions produced different responses. The latter returned HTTP 200 and a JSON value. The requested value and the exact answer to the challenge are deliberately omitted from this public report, so other candidates can solve it themselves.

## 2. Why the response changed

The first successful responses had a date, an eight-character hexadecimal-looking component, and a two-letter suffix. Repeated successful requests on the same UTC date retained the middle component while varying the suffix. When the server date rolled from December 8 to December 9 UTC, both the date and the middle component changed.

| Observation | Dec 8 UTC | Dec 9 UTC |
|---|---|---|
| Date in response | 2026-12-08 | 2026-12-09 |
| Middle component | A | B |
| Middle component across same-day samples | Unchanged | Unchanged |
| Two-letter suffix | Varied | Varied |

A and B are labels for observed distinct values, not invented response fields. The second day's seven samples, recorded in two groups roughly 25 minutes apart, all shared the same middle component and had distinct suffixes.

The evidence supports a date-correlated component and a request-varying suffix. Two dates are not enough to infer the generation algorithm, establish an expiration rule, or conclude that the suffix is random. Obtaining the requested value was sufficient for the application question.

## 3. An unanswered question

The public API index also listed a related names endpoint. Its responses contained adjective/animal pairs, arranged in alphabetical adjective groups. One collected sample contained 12,000 distinct names across 60 complete groups of 200 entries. Pagination observations showed repeated animal lists within a sample.

This is a description of the sampled data, not a claim that the full dataset has that size or a fixed structure across requests.

Its purpose remains unknown. No connection to the application secret, recruitment identities, or any second challenge was established. It would make a good question for an interview, rather than a reason to invent a theory.

## 4. Leads that did not pan out

- The widespread appearance of an Opossum-related response header did not establish a connection with the application token.
- A similar animal-naming pattern elsewhere in public code was not sufficient evidence of a shared generator.
- An inspection of the Bitbucket homepage turned up ordinary response and tracing headers, not an established recruiting clue.
- Reviewing unrelated WordPress site components did not establish a connection to the hiring exercise.

These are negative results, not discoveries to inflate. Once the application instruction was satisfied, further public investigation had diminishing returns.

## 5. A separate security exercise

During the research, a 2018 WordPress VIP article surfaced that recommended practicing with Jon Cave's intentionally vulnerable plugin from 2013. The original author published a remediation walkthrough later that year.

That is a real historical link to recruiting preparation, but the plugin is not part of the current application question. It was used as a separate local learning exercise.

The [local plugin review](SECURITY-REVIEW.md) describes what the test environment demonstrated, which fixes were checked, and what the evidence does not establish. No live site was used for these security tests.

## 6. Research methodology and AI assistance

ChatGPT assisted with public-source research, drafting scripts, interpreting test output and writing technical notes. The candidate directed the investigation and challenged unsupported links, invented explanations and excessive complexity. The local execution tool was Gepetowsky Desktop Manager.

One important correction concerned the name `secret_option`: it came from the author's published 2013 bonus question. The value used in the local test database was synthetic. An early AI explanation confused the published option name with the locally generated test value. Checking the original source clarified the distinction.

Another correction was to stop treating pre-existing Docker administration privileges as a security finding. Those privileges had been provisioned when the lab was created.

This report separates observed results, hypotheses and unresolved questions. It is an AI-assisted technical summary, not a substitute for the candidate's own account of the work. The test results are from the original session records, not an independent third-party validation.

## Sources

- [Experienced Software Engineer application](https://automattic.com/work-with-us/job/experienced-software-engineer/)
- [WordPress VIP recruiting article, February 2018](https://customerhub.wpvip.com/lobby/2018/02/09/wordpress-vip-jobs/)
- [Public WordPress VIP plugin source](https://github.com/Automattic/vip-go-mu-plugins/blob/develop/000-vip-init.php)
- [Automattic's guidance on AI and applications](https://automattic.com/show-us-your-best-work/)
- [Original 2013 plugin exercise](https://make.wordpress.org/plugins/2013/04/09/intentionally-vulnerable-plugin/)
- [Author's remediation notes, November 2013](https://make.wordpress.org/plugins/2013/11/24/how-to-fix-the-intentionally-vulnerable-plugin/)

The public report omits live application codes, credentials, raw logs, and exploit scripts. Private projects and lab configuration are not part of this repository.
