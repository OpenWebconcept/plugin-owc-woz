<?php

declare(strict_types=1);

namespace Yard\eHerkenning\Foundation\Helpers {
    use OWC\Woz\Tests\Stubs\Legacy\LegacyYardStub;

    if (! function_exists(__NAMESPACE__ . '\resolve')) {
        function resolve(string $id): mixed
        {
            return LegacyYardStub::session();
        }
    }
}

namespace Yard\DigiD\Foundation\Helpers {
    use OWC\Woz\Tests\Stubs\Legacy\LegacyYardStub;

    if (! function_exists(__NAMESPACE__ . '\resolve')) {
        function resolve(string $id): mixed
        {
            return LegacyYardStub::session();
        }
    }

    if (! function_exists(__NAMESPACE__ . '\decrypt')) {
        function decrypt(string $value): mixed
        {
            return LegacyYardStub::decrypt($value);
        }
    }
}
