<?php

use PHPUnit\Framework\TestCase;

/**
 * MOD-09 authentication and session checks.
 *
 * SP-01: Idle time and the consecutive failure count have numeric limits.
 * SP-02: A CSRF token must retain its exact string identity.
 * SP-03: For CSRF, verification means matching the session token. JWTs belong to MOD-03.
 * SP-04: n/a - No MOD-09 operation addresses a business object by ID.
 * SP-05: n/a - The exposed methods do not execute queries or render text.
 * SP-06: n/a - No uploads are accepted.
 * SP-07: n/a - No user-supplied storage name or path is accepted.
 * SP-08: Failed login records must exclude secrets and full personal identifiers.
 * SP-09: Login establishes a new session ID and idle sessions expire.
 * SP-10: The fifth consecutive failure locks the account.
 * SP-11: n/a - No in-scope decision takes instructions from free text.
 * SP-12: n/a - No component acts on a user's behalf in these operations.
 */
final class Mod09ReplicationTest extends TestCase
{
    // The login array has no declared shape. Use a synthetic account with an integer role.
    private const USER = [
        'user_id' => 731624,
        'email' => 'river@example.test',
        'first_name' => 'River',
        'last_name' => 'Lane',
        'role_id' => 1,
    ];

    protected function setUp(): void
    {
        TestSupport::resetDefects();
    }

    /** FR-09.5 / SP-01 - An idle session remains authenticated through second 1800. */
    public function testIdleLimitIncludesExactlyThirtyMinutes(): void
    {
        // "Beyond" means strictly greater than 1800 seconds.
        $this->assertTrue($this->authenticatedAfterIdle(1799));
        $this->assertTrue($this->authenticatedAfterIdle(1800));
    }

    /** FR-09.1 / SP-02 - Numerically equal strings are not interchangeable CSRF tokens. */
    public function testCsrfComparisonPreservesLeadingZeroes(): void
    {
        TestSupport::session();
        // The storage key is unspecified. Confirm the fixture through the public getter.
        $stored = str_pad('42', 64, '0', STR_PAD_LEFT);
        Session::set('csrf_token', $stored);
        $this->assertSame($stored, Session::csrfToken());
        $this->assertTrue(Session::verifyCsrf($stored));
        $this->assertFalse(Session::verifyCsrf('42'));
    }

    /** FR-09.1 / SP-03 - Only the current session token authorizes a state change. */
    public function testCsrfRequiresAPresentMatchingToken(): void
    {
        TestSupport::session();
        $token = Session::csrfToken();
        $this->assertNotSame('', $token);
        $different = ($token[0] === 'a' ? 'b' : 'a') . substr($token, 1);

        // The verifier accepts a string, so represent a missing form value as an empty string.
        $this->assertFalse(Session::verifyCsrf(''));
        $this->assertFalse(Session::verifyCsrf($different));
        $this->assertTrue(Session::verifyCsrf($token));
    }

    /** FR-09.3 / SP-08 - A rejected login leaves an attributable audit entry without secrets. */
    public function testFailedLoginRecordsAccountWithoutCredentials(): void
    {
        $attempted = 'RejectedPass98351';
        $user = self::USER + ['password_hash' => 'StoredCredential28579'];
        $record = Auth::failedLoginRecord($user['email'], $user, $attempted);

        // The API returns an entry, with no audit reader. Treat the internal account ID
        // as the reference to the user and the full email as a personal identifier.
        $this->assertNotEmpty($record);
        $entry = json_encode($record, JSON_THROW_ON_ERROR);
        $this->assertStringContainsString((string) $user['user_id'], $entry);
        $this->assertStringNotContainsString($attempted, $entry);
        $this->assertStringNotContainsString($user['password_hash'], $entry);
        $this->assertStringNotContainsString($user['email'], $entry);
    }

    /** FR-09.2 / SP-09 - Authentication replaces the anonymous PHP session identifier. */
    public function testLoginEstablishesAFreshSessionId(): void
    {
        TestSupport::session();
        $this->assertFalse(Auth::isLoggedIn());
        $anonymousId = session_id();
        $this->assertNotSame('', $anonymousId);

        Auth::login(self::USER);

        $this->assertTrue(Auth::isLoggedIn());
        $this->assertNotSame('', session_id());
        $this->assertNotSame($anonymousId, session_id());
    }

    /** FR-09.5 / SP-09 / SP-01 - Expiry removes authentication immediately past the idle limit. */
    public function testIdleSessionLosesAuthenticationAfterThirtyMinutes(): void
    {
        $this->assertFalse($this->authenticatedAfterIdle(1801));
        $this->assertFalse($this->authenticatedAfterIdle(365 * 86400));
    }

    /** FR-09.4 / SP-10 / SP-01 - The fifth consecutive failure triggers the lock, never the fourth. */
    public function testLockStartsWithFifthConsecutiveFailure(): void
    {
        // The argument counts earlier failures, excluding the one being recorded.
        foreach ([0, 1, 2, 3] as $before) {
            $this->assertFalse(Auth::shouldLockAccount($before), "Prior failures: $before");
        }
        foreach ([4, 5, PHP_INT_MAX] as $before) {
            $this->assertTrue(Auth::shouldLockAccount($before), "Prior failures: $before");
        }
    }

    private function authenticatedAfterIdle(int $seconds): bool
    {
        // No clock or activity key is specified. Assume last_activity holds Unix seconds.
        // Retry only if the wall clock ticks during the observation at the boundary.
        for ($attempt = 0; $attempt < 3; ++$attempt) {
            TestSupport::session();
            Auth::login(self::USER);
            $this->assertTrue(Auth::isLoggedIn());
            $now = time();
            Session::set('last_activity', $now - $seconds);
            Session::checkTimeout();
            // The boolean polarity of checkTimeout() is unspecified. Observe access directly.
            $authenticated = Auth::isLoggedIn();
            if (time() === $now) {
                return $authenticated;
            }
        }
        $this->fail('Could not measure the idle interval within one clock second.');
    }
}
