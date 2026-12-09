# Automattic VIP Hacker | Recruitment Challenge

Candidate research notes, December 8–9, 2026 (UTC).

## 1. The recruiting clue

WordPress VIP responses include an intentional recruiting message in the `X-hacker` HTTP header, pointing to [join.a8c.com/viphacker](https://join.a8c.com/viphacker). The public VIP plugin source corroborates that this is a recruiting feature.

Following the link led to Automattic's careers site. The Experienced Software Engineer application includes a technical question involving the public WordPress.com API.

## 2. The application challenge

The application asks candidates to follow the instructions returned by a public API endpoint and submit the resulting `secret` value.

I compared the initial response with a request following those instructions. The latter returned HTTP 200 and a JSON response containing the requested field.

The challenge answer, exact request header value and issued codes are intentionally omitted from this public repository.

## 3. Response observations

The successful responses contained a date, an eight-character hexadecimal-looking component and a two-letter suffix.

| Observation | December 8 UTC | December 9 UTC |
| --- | --- | --- |
| Date component | 2026-12-08 | 2026-12-09 |
| Middle component | A | B |
| Same-day middle component | Stable in samples | Stable in samples |
| Suffix | Varied | Varied |

A and B are anonymized labels for two distinct observed values. Seven successful requests on December 9 shared the same middle component and had different suffixes.

These observations establish a date-correlated component and a varying suffix in the sampled responses, not the generation algorithm or expiration rules.

## Scope and attribution

The VIP Hacker link is a recruitment entry point; the API question is associated with the software engineer application. No separate VIP-only technical challenge or additional required stage has been established.

These are candidate-directed, AI-assisted research notes. ChatGPT helped examine public sources, interpret HTTP responses and prepare the documentation. This is not an official Automattic report.

## References

- [VIP Hacker recruiting link](https://join.a8c.com/viphacker)
- [Public VIP plugin source](https://github.com/Automattic/vip-go-mu-plugins/blob/develop/000-vip-init.php)
- [Experienced Software Engineer application](https://automattic.com/work-with-us/job/experienced-software-engineer/)
- [Automattic guidance on AI-assisted applications](https://automattic.com/show-us-your-best-work/)
