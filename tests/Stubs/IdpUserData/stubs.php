<?php

declare(strict_types=1);

/**
 * Fallback stubs for owc/idp-userdata; only used when the real package is not installed.
 */

namespace OWC\IdpUserData;

if (! interface_exists(UserDataInterface::class)) {
    interface UserDataInterface
    {
    }
}

if (! interface_exists(DigiDUserDataInterface::class)) {
    interface DigiDUserDataInterface extends UserDataInterface
    {
        public function getBsn(): string;
    }
}

if (! interface_exists(eHerkenningUserDataInterface::class)) {
    interface eHerkenningUserDataInterface extends UserDataInterface
    {
        public function getKvk(): string;
    }
}

if (! class_exists(DigiDSession::class)) {
    class DigiDSession
    {
        public static function isLoggedIn(): bool
        {
            return (bool) apply_filters('owc_digid_is_logged_in', apply_filters('owc_idp_is_logged_in', false, 'digid', ''));
        }

        public static function getUserData(): ?DigiDUserDataInterface
        {
            $userData = apply_filters('owc_digid_userdata', apply_filters('owc_idp_userdata', null, 'digid', ''));

            return $userData instanceof DigiDUserDataInterface ? $userData : null;
        }
    }
}

if (! class_exists(eHerkenningSession::class)) {
    class eHerkenningSession
    {
        public static function isLoggedIn(): bool
        {
            return (bool) apply_filters('owc_eherkenning_is_logged_in', apply_filters('owc_idp_is_logged_in', false, 'eherkenning', ''));
        }

        public static function getUserData(): ?eHerkenningUserDataInterface
        {
            $userData = apply_filters('owc_eherkenning_userdata', apply_filters('owc_idp_userdata', null, 'eherkenning', ''));

            return $userData instanceof eHerkenningUserDataInterface ? $userData : null;
        }
    }
}
