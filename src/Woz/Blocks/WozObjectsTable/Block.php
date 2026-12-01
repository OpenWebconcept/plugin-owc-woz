<?php

declare(strict_types=1);

namespace OWC\Woz\Blocks\WozObjectsTable;

use function OWC\Woz\Foundation\Helpers\view;
use OWC\Woz\Models\WozObject;
use OWC\Woz\Services\Result;
use OWC\Woz\Services\WozObjectService;
use OWC\Woz\Traits\Logger;
use Throwable;

use WP_Screen;

/**
 * Server side rendering of owc-woz/woz-objects-table. The block has no attributes: identity and address
 * always come from the session, never from block attributes or the request.
 */
class Block
{
    use Logger;

    public const NAME = 'owc-woz/woz-objects-table';

    private const VIEWS = 'blocks/woz-objects-table/';

    public function __construct(private WozObjectService $service)
    {
    }

    /**
     * @param array<mixed> $attributes Ignored.
     */
    public function render(array $attributes = [], string $content = ''): string
    {
        if ($this->isBlockEditor()) {
            return view(self::VIEWS . 'editor.php');
        }

        try {
            $result = $this->service->getResult();
        } catch (Throwable $e) {
            $this->logException($e, ['block' => self::NAME]);
            $result = Result::error();
        }

        if (! $result->isOk()) {
            return $this->message($result->status(), $result->message());
        }

        $html = $result->isPartial() ? $this->message('partial', $result->partialMessage()) : '';

        return $html . view(self::VIEWS . 'table.php', ['rows' => $this->prepareRows($result->objects())]);
    }

    /**
     * @param list<WozObject> $objects
     *
     * @return list<array{address: string, date: string, value: string}>
     */
    public function prepareRows(array $objects): array
    {
        return array_map(static function (WozObject $object): array {
            $waarde = $object->latestWaarde();

            return [
                'address' => $object->addressLine(),
                'date' => $waarde?->formattedDate() ?? '—',
                'value' => $waarde?->formattedValue() ?? '—',
            ];
        }, $objects);
    }

    /**
     * True in the block editor and for ServerSideRender requests (REST, context=edit); no data is fetched there.
     */
    public function isBlockEditor(): bool
    {
        global $current_screen;

        if ($current_screen instanceof WP_Screen && $current_screen->is_block_editor()) {
            return true;
        }

        $context = isset($_GET['context']) && is_string($_GET['context']) ? sanitize_key(wp_unslash($_GET['context'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification

        return defined('REST_REQUEST') && true === constant('REST_REQUEST') && 'edit' === $context;
    }

    private function message(string $status, string $message): string
    {
        return view(self::VIEWS . 'message.php', ['status' => $status, 'message' => $message]);
    }
}
