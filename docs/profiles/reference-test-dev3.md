# Reference observations — 0.2.0-dev.3 (2026-12-19)

Administrator-reported screenshots from the Joomla 6.2.2 reference installation.
The local profile remained an inactive draft. No endpoint or effective grant
was introduced. No actual ZOO item contents were accessed by the simulation.

| Scenario | Observed |
| --- | --- |
| Request outside selected category and field scope | Refused; both checks failed, remaining eight passed |
| Create draft within selected scope | All ten checks passed; execution blocked |
| Selected item relation with missing or out-of-scope target categories | Refused; target category check failed, remaining thirteen passed |
| Selected item relation with in-scope target category | All fourteen checks passed; execution blocked |
| Publication without publication intent | Refused solely by operation-intent check; remaining nine passed |

These are observed form results, not independent database or filesystem audits.
Credential behavior, actual item state, request replay, actual media handling,
stale simulation form, post-simulation revision comparison, Joomla lifecycle
on an isolated copy and data integrity checks remain outstanding. No stable
release or public API is authorized by these observations.
