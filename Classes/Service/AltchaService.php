<?php

namespace Wegmeister\Altcha\Service;

/*
 * This file is part of the Wegmeister.Altcha package.
 */

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\Challenge;
use AltchaOrg\Altcha\CreateChallengeOptions;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\VerifySolutionOptions;
use Neos\Cache\Frontend\StringFrontend;
use Neos\Flow\Annotations as Flow;
use Neos\Flow\Security\Cryptography\HashService;

/**
 * Creates ALTCHA challenges and verifies the solutions submitted with a form.
 */
#[Flow\Scope("singleton")]
class AltchaService
{
    #[Flow\InjectConfiguration(path: "hmacSecret")]
    protected ?string $hmacSecret = null;

    #[Flow\InjectConfiguration(path: "challenge")]
    protected array $challengeSettings = [];

    /**
     * Not typed, as typed properties and lazy injection do not work well together.
     * @var HashService
     */
    #[Flow\Inject]
    protected $hashService;

    /**
     * Signatures of the challenges that have already been used, see Objects.yaml
     * @var StringFrontend
     */
    protected $usedChallengesCache;

    public function createChallenge(): Challenge
    {
        return $this->getAltcha()->createChallenge(new CreateChallengeOptions(
            algorithm: new Pbkdf2(),
            cost: (int)$this->challengeSettings['cost'],
            counter: random_int(
                (int)$this->challengeSettings['minCounter'],
                (int)$this->challengeSettings['maxCounter']
            ),
            expiresAt: time() + (int)$this->challengeSettings['expiresAfterSeconds'],
        ));
    }

    /**
     * Verify the payload the widget has submitted.
     *
     * Every challenge is accepted only once: A second call with the same payload returns false.
     */
    public function verify(string $encodedPayload): bool
    {
        try {
            $payload = Payload::fromBase64($encodedPayload);
        } catch (\InvalidArgumentException) {
            return false;
        }

        $result = $this->getAltcha()->verifySolution(new VerifySolutionOptions($payload, new Pbkdf2()));
        if (!$result->verified) {
            return false;
        }

        // Use the signature, not the payload: The same solution can be encoded in many ways.
        $entryIdentifier = hash('sha256', (string)$payload->challenge->signature);
        if ($this->usedChallengesCache->has($entryIdentifier)) {
            return false;
        }

        // Expired challenges are rejected anyway, so there is no need to remember them any longer.
        $lifetime = (int)ceil($payload->challenge->parameters->expiresAt - microtime(true)) + 1;
        $this->usedChallengesCache->set($entryIdentifier, '1', [], $lifetime);

        return true;
    }

    protected function getAltcha(): Altcha
    {
        $secret = $this->hmacSecret ?: $this->hashService->generateHmac('Wegmeister.Altcha');

        return new Altcha(
            hmacSignatureSecret: hash_hmac('sha256', 'challenge', $secret),
            hmacKeySignatureSecret: hash_hmac('sha256', 'key', $secret),
        );
    }
}
