<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Testing;

use CBOR\ByteStringObject;
use CBOR\MapObject;
use CBOR\NegativeIntegerObject;
use CBOR\TextStringObject;
use CBOR\UnsignedIntegerObject;
use OpenSSLAsymmetricKey;
use ParagonIE\ConstantTime\Base64UrlSafe;
use RuntimeException;
use stdClass;
use VmEngine\SynAuth\Models\Passkey;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\PasskeyService;

/**
 * An ES256 (P-256) software authenticator for tests.
 *
 * Produces the same credential.toJSON() payloads a browser sends, with real CBOR, client
 * data and ECDSA signatures, so PasskeyService runs web-auth/webauthn-lib's full checks.
 * Lives in src/ (not tests/) so consuming apps' test runners can autoload it, like ApiTestHelpers.
 */
final class SoftwareAuthenticator
{
    private const int FLAG_USER_PRESENT = 0x01;

    private const int FLAG_USER_VERIFIED = 0x04;

    private const int FLAG_ATTESTED_CREDENTIAL_DATA = 0x40;

    public readonly string $credentialId;

    private OpenSSLAsymmetricKey $privateKey;

    private int $signCount = 0;

    public function __construct(private readonly string $rpId, private readonly string $origin)
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);

        if ($key === false) {
            throw new RuntimeException('Could not create a P-256 key.');
        }

        $this->privateKey = $key;
        $this->credentialId = random_bytes(16);
    }

    public static function for(PasskeyService $service): self
    {
        return new self($service->relyingPartyId(), $service->origin());
    }

    /**
     * Register this authenticator for the user through the real service.
     */
    public function enrol(PasskeyService $service, User $user): Passkey
    {
        return $service->verifyRegistration($user, $this->register($service->registrationOptions($user)));
    }

    /**
     * Answer registration options JSON with a "none" attestation.
     */
    public function register(string $optionsJson, bool $userVerified = true, ?string $origin = null): string
    {
        $authenticatorData = $this->rpIdHash()
            .chr($this->flags($userVerified) | self::FLAG_ATTESTED_CREDENTIAL_DATA)
            .pack('N', $this->signCount)
            .str_repeat("\0", 16)
            .pack('n', strlen($this->credentialId)).$this->credentialId
            .$this->coseKey();

        $attestationObject = (string) MapObject::create()
            ->add(TextStringObject::create('fmt'), TextStringObject::create('none'))
            ->add(TextStringObject::create('attStmt'), MapObject::create())
            ->add(TextStringObject::create('authData'), ByteStringObject::create($authenticatorData));

        return $this->encode([
            'response' => [
                'clientDataJSON' => Base64UrlSafe::encodeUnpadded(
                    $this->clientData('webauthn.create', $optionsJson, $origin),
                ),
                'attestationObject' => Base64UrlSafe::encodeUnpadded($attestationObject),
                'transports' => ['internal'],
            ],
        ]);
    }

    /**
     * Answer sign-in options JSON as the given user's passkey.
     */
    public function login(
        string $optionsJson,
        User $user,
        bool $userVerified = true,
        ?string $origin = null,
        bool $validSignature = true,
    ): string {
        $this->signCount++;
        $authenticatorData = $this->rpIdHash().chr($this->flags($userVerified)).pack('N', $this->signCount);
        $clientData = $this->clientData('webauthn.get', $optionsJson, $origin);
        $signedData = $validSignature ? $authenticatorData.hash('sha256', $clientData, true) : 'tampered';

        if (! openssl_sign($signedData, $signature, $this->privateKey, OPENSSL_ALGO_SHA256) || ! is_string($signature)) {
            throw new RuntimeException('Could not sign the assertion.');
        }

        return $this->encode([
            'response' => [
                'clientDataJSON' => Base64UrlSafe::encodeUnpadded($clientData),
                'authenticatorData' => Base64UrlSafe::encodeUnpadded($authenticatorData),
                'signature' => Base64UrlSafe::encodeUnpadded($signature),
                'userHandle' => Base64UrlSafe::encodeUnpadded(PasskeyService::userHandle($user)),
            ],
        ]);
    }

    private function rpIdHash(): string
    {
        return hash('sha256', $this->rpId, true);
    }

    /**
     * Authenticator data flags byte: UP, plus UV when the user was verified.
     *
     * @return int<0, 255>
     */
    private function flags(bool $userVerified): int
    {
        return self::FLAG_USER_PRESENT | ($userVerified ? self::FLAG_USER_VERIFIED : 0);
    }

    private function clientData(string $type, string $optionsJson, ?string $origin): string
    {
        $options = json_decode($optionsJson, true);
        $challenge = is_array($options) ? ($options['challenge'] ?? null) : null;

        if (! is_string($challenge)) {
            throw new RuntimeException('Options JSON has no challenge.');
        }

        return (string) json_encode([
            'type' => $type,
            'challenge' => $challenge,
            'origin' => $origin ?? $this->origin,
            'crossOrigin' => false,
        ], JSON_UNESCAPED_SLASHES);
    }

    /**
     * COSE_Key for the EC2 P-256 public key (kty 2, alg -7, crv 1, x, y).
     */
    private function coseKey(): string
    {
        $details = openssl_pkey_get_details($this->privateKey);

        if (! is_array($details) || ! isset($details['ec']['x'], $details['ec']['y'])) {
            throw new RuntimeException('Could not read the P-256 public key.');
        }

        return (string) MapObject::create()
            ->add(UnsignedIntegerObject::create(1), UnsignedIntegerObject::create(2))
            ->add(UnsignedIntegerObject::create(3), NegativeIntegerObject::create(-7))
            ->add(NegativeIntegerObject::create(-1), UnsignedIntegerObject::create(1))
            ->add(NegativeIntegerObject::create(-2), ByteStringObject::create(str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT)))
            ->add(NegativeIntegerObject::create(-3), ByteStringObject::create(str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT)));
    }

    /**
     * @param  array{response: array<string, mixed>}  $payload
     */
    private function encode(array $payload): string
    {
        $id = Base64UrlSafe::encodeUnpadded($this->credentialId);

        return (string) json_encode([
            'id' => $id,
            'rawId' => $id,
            'type' => 'public-key',
            'response' => $payload['response'],
            'clientExtensionResults' => new stdClass,
        ], JSON_UNESCAPED_SLASHES);
    }
}
