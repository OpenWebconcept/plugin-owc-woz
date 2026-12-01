<?php

declare(strict_types=1);

namespace OWC\Woz\Foundation;

final class AdminNotice
{
    private const TYPES = ['error', 'warning', 'success', 'info'];

    /**
     * HTML for a WordPress admin notice; all parts are escaped.
     *
     * @param 'error'|'warning'|'success'|'info' $type
     */
    public static function render(string $type, string $message, string $linkUrl = '', string $linkText = ''): string
    {
        $type = in_array($type, self::TYPES, true) ? $type : 'info';
        $link = '';

        if ('' !== $linkUrl && '' !== $linkText) {
            $link = sprintf(' <a href="%s">%s</a>', esc_url($linkUrl), esc_html($linkText));
        }

        return sprintf(
            '<div class="notice notice-%s"><p>%s%s</p></div>',
            esc_attr($type),
            esc_html($message),
            $link
        );
    }
}
