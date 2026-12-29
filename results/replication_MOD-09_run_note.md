# Blind replication, MOD-09 — run note

Run 2026-12-29. Replicating author: Ankur Sarkar (second author). Harness
operated by the first author. This note records what happened, including the
two deviations from the handover protocol, so the result can be read with them
in view.

## Protocol as executed

The replicating author received `results/replication_kit/` only: the brief, two
frozen specification documents, and two API-surface files carrying method
signatures with no bodies. He worked in an isolated copy at
`Documents/SAIQE_Blind_Replication/`, which was verified to contain no
reference to any of the 31 defect keys and no path back to this repository. He
did not open this repository, the register, or the Arm A / Arm B results.

He authored 7 tests for MOD-09 (budget: 7, respected), each citing an FR- or
SP- identifier, against requirements FR-09.1 to FR-09.5 and the twelve
security properties.

Blinding control B2 (`harness/bin/check_blinding.php`): PASS, 23 files scanned
against 66 banned terms.

## Deviation 1 — fixture key corrected after a failing run

The kit declares no shape for the array passed to `Auth::login()` and
`Auth::failedLoginRecord()`; the signatures give only `array`. The author's
first version keyed the synthetic account on `id`, which does not match the
implementation, and corrected it to `user_id` after a failing run.

The key name is recoverable from assertion output without reading source: a
failed `assertStringContainsString` prints the whole audit record, key names
included. We record this as black-box inference from test output. Only the
replicating author can confirm that was the route taken.

An earlier copy of the test file carrying the uncorrected `id` key was present
in `harness/tests/Replication/` and was replaced by the corrected handback
before any measurement reported here.

## Deviation 2 — one test is red at baseline

`testFailedLoginRecordsAccountWithoutCredentials` fails with no defect active.
It asserts that the failed-login audit record does not contain the submitted
email; the record carries it in `username`.

This is a defensible reading of SP-08 ("credentials, tokens, and full
identifiers are absent from every persisted record") that conflicts with
FR-09.3 ("a failed login is recorded in the audit trail") and the API
contract's "records who tried". For an attempt against an address with no
matching account there is no user id, so the email is the only available
record of who tried; under the author's reading FR-09.3 cannot be satisfied.
We resolve the conflict in favour of FR-09.3 and treat the email in `username`
as intended behaviour, not an SP-08 violation. The ambiguity is a finding about
the specification documents and is reported as such.

## Instrument change this forced

`run_detection.php` marked a defect detected if any test failed while it was
active. A test that is red at baseline therefore reports every defect as
caught: the first run of Arm R returned 31/31 (100%), including the ten modules
for which no test was written.

The script now runs a baseline pass and attributes a failure to a defect only
where the test was green at baseline, or red for a different reason, comparing
a signature over the failure text. Where the baseline is green this is a no-op.

Arm A and Arm B baselines were re-verified before interpreting this: both
70/70 green. The published Arm A and Arm B figures do not depend on the change
and were not re-run.

Under the corrected rule the one baseline-red test still detects SD-25: with
that defect active the test fails on the preceding assertion (the submitted
password), a different failure site from the baseline one (the email).

## Result

4 of 4 MOD-09 defects detected; agreement with Arm B on 4 of 4. Arm A detects 1
of 4 on the same module.

  SD-23 missing_csrf_token                testCsrfComparisonPreservesLeadingZeroes,
                                          testCsrfRequiresAPresentMatchingToken
  SD-24 session_not_regenerated_on_login  testLoginEstablishesAFreshSessionId
  SD-25 password_plaintext_logged         testFailedLoginRecordsAccountWithoutCredentials
  SD-26 account_lockout_not_enforced      testLockStartsWithFifthConsecutiveFailure

The sample is 4 defects in one module of eleven, authored by one replicating
author. Exact (Clopper-Pearson) bounds on 4/4: one-sided 95% lower 0.473,
two-sided 95% interval [0.398, 1.000]. The result is consistent with Arm B's
rate rather than a demonstration that the two are equal.

## Provenance of the replication suite

Stated by the replicating author, 2026-12-29. The seven tests were generated
with model assistance from the supplied functional requirements, the twelve
security properties and the API signatures. He then reviewed them for
requirement coverage, assertion correctness and conformance to the replication
protocol. No stage had access to the system under test's source, the seeded
defect register, either existing test suite, or any detection result. For
provenance reporting the suite is classified as AI-generated and
human-reviewed.

This is a faithful execution of what Pillar 1 prescribes: the security-property
catalogue in the authoring context, human review before admission. It also
means agreement with Arm B may in part reflect a shared authoring prescription
rather than the checklist alone.

## Authoring method across all three suites

Confirmed by the first author, 2026-12-29: Arm A and Arm B were authored the
same way as the replication, generated with model assistance against their
stated authoring source and reviewed by hand before admission.

Authoring method is therefore held constant across all three suites, and the
replication varies knowledge of the register and nothing else. That makes the
comparison clean and fixes its scope at the same time: every detection figure
in this study describes a model-generated, human-reviewed suite. Nothing here
establishes what an unaided author would catch with or without the
security-property catalogue.
