<?php

declare(strict_types=1);

namespace OWC\Woz\Prefill;

use Closure;
use OWC\Woz\Traits\Logger;
use Throwable;

/**
 * Optional link with the plugin Prefill Gravity Forms: the residential address of the logged-in citizen.
 * Prefill classes are referenced by name only, so this plugin works (and passes static analysis) without it.
 */
class PrefillGateway
{
    use Logger;

    public const REASON_PLUGIN_MISSING = 'plugin-missing';
    public const REASON_USER_MODEL_DISABLED = 'user-model-disabled';

    private const USER_MODEL_CLASS = 'OWC\PrefillGravityForms\Models\UserModel';
    private const SETTINGS_CLASS = 'OWC\PrefillGravityForms\GravityForms\GravityFormsSettings';

    private ?object $userModel = null;
    private bool $userModelBuilt = false;

    /**
     * @param (Closure(): object)|null $userModelFactory Defaults to `new UserModel()` (which performs the BRP request).
     */
    public function __construct(private ?Closure $userModelFactory = null)
    {
    }

    public function isAvailable(): bool
    {
        return null === $this->unavailableReason();
    }

    /**
     * @return self::REASON_*|null
     */
    public function unavailableReason(): ?string
    {
        if (! $this->prefillClassesExist()) {
            return self::REASON_PLUGIN_MISSING;
        }

        return $this->userModelEnabled() ? null : self::REASON_USER_MODEL_DISABLED;
    }

    /**
     * The residential address for the given BSN, or null when unavailable, not logged in or for another person.
     */
    public function residentialAddress(string $bsn): ?ResidentialAddress
    {
        if (! $this->isAvailable()) {
            return null;
        }

        try {
            $userModel = $this->userModel();

            if (null === $userModel || ! $this->call($userModel, 'isLoggedIn')) {
                return null;
            }

            if (! hash_equals($bsn, $this->string($userModel, 'bsn'))) {
                return null;
            }

            $houseNumber = $this->string($userModel, 'houseNumber');

            return new ResidentialAddress(
                $this->string($userModel, 'nummeraanduidingIdentificatie'),
                strtoupper(str_replace(' ', '', $this->string($userModel, 'zipcode'))),
                1 === preg_match('/^\d+$/', $houseNumber) ? (int) $houseNumber : null,
                $this->string($userModel, 'houseLetter'),
                $this->string($userModel, 'houseNumberAddition'),
            );
        } catch (Throwable $e) {
            $this->logException($e, ['source' => 'prefill']);

            return null;
        }
    }

    protected function prefillClassesExist(): bool
    {
        return class_exists(self::USER_MODEL_CLASS) && class_exists(self::SETTINGS_CLASS);
    }

    protected function userModelEnabled(): bool
    {
        $make = [self::SETTINGS_CLASS, 'make'];

        try {
            $settings = is_callable($make) ? $make() : null;

            return is_object($settings) && (bool) $this->call($settings, 'isUserModelEnabled');
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Built at most once per request.
     */
    private function userModel(): ?object
    {
        if (! $this->userModelBuilt) {
            $this->userModelBuilt = true;
            $factory = $this->userModelFactory ?? static function (): object {
                /** @var class-string $class Checked with class_exists() in prefillClassesExist(). */
                $class = self::USER_MODEL_CLASS;

                return new $class();
            };

            $this->userModel = $factory();
        }

        return $this->userModel;
    }

    private function call(object $object, string $method): mixed
    {
        $callable = [$object, $method];

        return is_callable($callable) ? $callable() : null;
    }

    /**
     * Getter value as string; '' when the getter does not exist (e.g. Prefill before v3.0.0).
     */
    private function string(object $object, string $method): string
    {
        $value = $this->call($object, $method);

        return is_string($value) || is_int($value) ? trim((string) $value) : '';
    }
}
