<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Cose\Algorithms;
use Illuminate\Database\UniqueConstraintViolationException;
use ParagonIE\ConstantTime\Base64UrlSafe;
use Symfony\Component\Serializer\SerializerInterface;
use Throwable;
use VmEngine\SynAuth\Models\Passkey;
use VmEngine\SynAuth\Models\User;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\CredentialRecord;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialDescriptor;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;

/**
 * The only class that talks to web-auth/webauthn-lib.
 *
 * Each *Options() call stores its options (with the challenge) in the session and returns
 * them as JSON for PublicKeyCredential.parse*OptionsFromJSON(); the matching verify*() call
 * pulls them, so a challenge works once and expires after five minutes. User verification
 * (biometric/PIN) is always required, so a verified passkey is both factors. Attestation is
 * "none": any authenticator model is accepted.
 */
class PasskeyService
{
    private const string REGISTRATION_SESSION_KEY = 'synauth.passkeys.registration';

    private const string LOGIN_SESSION_KEY = 'synauth.passkeys.login';

    private const int CHALLENGE_TTL_SECONDS = 300;

    private const int CEREMONY_TIMEOUT_MS = 60000;

    private const int MAX_RESPONSE_BYTES = 16384;

    /** Matches the passkeys.credential_id column length. */
    private const int MAX_CREDENTIAL_ID_LENGTH = 512;

    private ?SerializerInterface $serializer = null;

    public function isEnabled(): bool
    {
        return (bool) config('synapps.auth.features.passkeys', false);
    }

    /**
     * WebAuthn user handle: the user id as a string (opaque, no personal data).
     */
    public static function userHandle(User $user): string
    {
        return (string) $user->id;
    }

    /**
     * Relying party id: synapps.auth.passkeys.rp_id, else the host of app.url.
     * Never derived from the request's Host header.
     */
    public function relyingPartyId(): string
    {
        $configured = config('synapps.auth.passkeys.rp_id');

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        return (string) ($this->appUrlParts()['host'] ?? '');
    }

    /**
     * The only origin a passkey response may come from (scheme://host[:port] of app.url).
     */
    public function origin(): string
    {
        $parts = $this->appUrlParts();
        $origin = ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '');

        return isset($parts['port']) ? $origin.':'.$parts['port'] : $origin;
    }

    /**
     * Options JSON for navigator.credentials.create().
     */
    public function registrationOptions(User $user): string
    {
        $options = PublicKeyCredentialCreationOptions::create(
            rp: PublicKeyCredentialRpEntity::create($this->relyingPartyName(), $this->relyingPartyId()),
            user: PublicKeyCredentialUserEntity::create($user->email, self::userHandle($user), $user->name),
            challenge: random_bytes(32),
            pubKeyCredParams: [
                PublicKeyCredentialParameters::createPk(Algorithms::COSE_ALGORITHM_ES256),
                PublicKeyCredentialParameters::createPk(Algorithms::COSE_ALGORITHM_RS256),
            ],
            authenticatorSelection: AuthenticatorSelectionCriteria::create(
                userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
                residentKey: AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_REQUIRED,
            ),
            attestation: PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_NONE,
            excludeCredentials: $user->passkeys()->get()
                ->map(fn (Passkey $passkey): PublicKeyCredentialDescriptor => PublicKeyCredentialDescriptor::create(
                    PublicKeyCredentialDescriptor::CREDENTIAL_TYPE_PUBLIC_KEY,
                    Base64UrlSafe::decodeNoPadding($passkey->credential_id),
                    $passkey->transports(),
                ))
                ->all(),
            timeout: self::CEREMONY_TIMEOUT_MS,
        );

        return $this->storeOptions(self::REGISTRATION_SESSION_KEY, $options, $user->id);
    }

    /**
     * Verify a navigator.credentials.create() response (credential.toJSON(), as a JSON string)
     * and save it as the user's next "Passkey N".
     *
     * @throws PasskeyVerificationFailed
     */
    public function verifyRegistration(User $user, string $credentialJson): Passkey
    {
        $options = $this->serializer()->deserialize(
            $this->pullStoredOptions(self::REGISTRATION_SESSION_KEY, $user->id),
            PublicKeyCredentialCreationOptions::class,
            'json',
        );
        $credential = $this->loadCredential($credentialJson, $user->id);
        $response = $credential->response;

        if (! $response instanceof AuthenticatorAttestationResponse) {
            throw new PasskeyVerificationFailed('Not a registration response.', $user->id);
        }

        try {
            $record = AuthenticatorAttestationResponseValidator::create($this->ceremonies()->creationCeremony())
                ->check($response, $options, $this->relyingPartyId());
        } catch (Throwable $exception) {
            throw new PasskeyVerificationFailed($exception->getMessage(), $user->id, $exception);
        }

        $credentialId = Base64UrlSafe::encodeUnpadded($record->publicKeyCredentialId);

        if (strlen($credentialId) > self::MAX_CREDENTIAL_ID_LENGTH) {
            throw new PasskeyVerificationFailed('Credential id too long.', $user->id);
        }

        try {
            return $user->passkeys()->create([
                'name' => __('synauth::passkeys.default_name', ['number' => $user->passkeys()->count() + 1]),
                'credential_id' => $credentialId,
                'data' => $this->serializer()->serialize($record, 'json'),
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            throw new PasskeyVerificationFailed('Credential already registered.', $user->id, $exception);
        }
    }

    /**
     * Options JSON for navigator.credentials.get(); no allowCredentials, so any of the
     * user's discoverable passkeys can answer (button and autofill).
     */
    public function loginOptions(): string
    {
        $options = PublicKeyCredentialRequestOptions::create(
            challenge: random_bytes(32),
            rpId: $this->relyingPartyId(),
            userVerification: PublicKeyCredentialRequestOptions::USER_VERIFICATION_REQUIREMENT_REQUIRED,
            timeout: self::CEREMONY_TIMEOUT_MS,
        );

        return $this->storeOptions(self::LOGIN_SESSION_KEY, $options, null);
    }

    /**
     * Verify a navigator.credentials.get() response and return the matching passkey
     * (with its user loaded), after saving its new sign count and last-use time.
     *
     * @throws PasskeyVerificationFailed
     */
    public function verifyLogin(string $credentialJson): Passkey
    {
        $options = $this->serializer()->deserialize(
            $this->pullStoredOptions(self::LOGIN_SESSION_KEY, null),
            PublicKeyCredentialRequestOptions::class,
            'json',
        );
        $credential = $this->loadCredential($credentialJson, null);
        $response = $credential->response;

        if (! $response instanceof AuthenticatorAssertionResponse) {
            throw new PasskeyVerificationFailed('Not a sign-in response.');
        }

        $passkey = Passkey::query()
            ->with('user')
            ->where('credential_id', Base64UrlSafe::encodeUnpadded($credential->rawId))
            ->first();

        // A soft-deleted user's relation resolves to null.
        if ($passkey === null || $passkey->user === null) {
            throw new PasskeyVerificationFailed('Unknown passkey.');
        }

        try {
            $record = AuthenticatorAssertionResponseValidator::create($this->ceremonies()->requestCeremony())
                ->check($this->credentialRecord($passkey), $response, $options, $this->relyingPartyId(), null);
        } catch (Throwable $exception) {
            throw new PasskeyVerificationFailed($exception->getMessage(), $passkey->user_id, $exception);
        }

        $passkey->forceFill([
            'data' => $this->serializer()->serialize($record, 'json'),
            'last_used_at' => now(),
        ])->save();

        return $passkey;
    }

    private function storeOptions(
        string $sessionKey,
        PublicKeyCredentialCreationOptions|PublicKeyCredentialRequestOptions $options,
        ?int $userId,
    ): string {
        $json = $this->serializer()->serialize($options, 'json');

        session()->put($sessionKey, [
            'options' => $json,
            'user_id' => $userId,
            'expires_at' => now()->addSeconds(self::CHALLENGE_TTL_SECONDS)->getTimestamp(),
        ]);

        return $json;
    }

    /**
     * Take the stored options out of the session (single use) and return their JSON.
     */
    private function pullStoredOptions(string $sessionKey, ?int $userId): string
    {
        $stored = session()->pull($sessionKey);

        $valid = is_array($stored)
            && is_string($stored['options'] ?? null)
            && ($stored['user_id'] ?? null) === $userId
            && is_int($stored['expires_at'] ?? null)
            && $stored['expires_at'] >= now()->getTimestamp();

        if (! $valid) {
            throw new PasskeyVerificationFailed('Passkey challenge missing, expired or issued to someone else.', $userId);
        }

        return $stored['options'];
    }

    private function loadCredential(string $credentialJson, ?int $userId): PublicKeyCredential
    {
        if (strlen($credentialJson) > self::MAX_RESPONSE_BYTES) {
            throw new PasskeyVerificationFailed('Passkey response too large.', $userId);
        }

        try {
            return $this->serializer()->deserialize($credentialJson, PublicKeyCredential::class, 'json');
        } catch (Throwable $exception) {
            throw new PasskeyVerificationFailed($exception->getMessage(), $userId, $exception);
        }
    }

    private function credentialRecord(Passkey $passkey): CredentialRecord
    {
        try {
            return $this->serializer()->deserialize($passkey->data, CredentialRecord::class, 'json');
        } catch (Throwable $exception) {
            throw new PasskeyVerificationFailed($exception->getMessage(), $passkey->user_id, $exception);
        }
    }

    private function ceremonies(): CeremonyStepManagerFactory
    {
        $factory = new CeremonyStepManagerFactory;
        $factory->setAllowedOrigins([$this->origin()]);

        return $factory;
    }

    private function serializer(): SerializerInterface
    {
        return $this->serializer ??= (new WebauthnSerializerFactory(AttestationStatementSupportManager::create()))->create();
    }

    private function relyingPartyName(): string
    {
        return (string) config('synapps.apps.app_name', config('app.name'));
    }

    /**
     * @return array{scheme?: string, host?: string, port?: int}
     */
    private function appUrlParts(): array
    {
        $parts = parse_url((string) config('app.url'));

        return is_array($parts) ? $parts : [];
    }
}
