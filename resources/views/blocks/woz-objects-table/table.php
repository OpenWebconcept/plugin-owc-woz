<?php

declare(strict_types=1);

/**
 * Uses the markup of the core table block (figure.wp-block-table), so the theme's table styling applies.
 *
 * @var list<array{address: string, date: string, value: string}> $rows
 */
?>
<figure class="wp-block-table owc-woz-objects-table">
	<table class="owc-woz-objects-table__table">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e('WOZ Object', 'owc-woz'); ?></th>
				<th scope="col"><?php esc_html_e('WOZ Waardepeildatum', 'owc-woz'); ?></th>
				<th scope="col" class="owc-woz-objects-table__value"><?php esc_html_e('WOZ Vastgestelde Waarde', 'owc-woz'); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ($rows as $row) : ?>
				<tr>
					<td data-label="<?php echo esc_attr__('WOZ Object', 'owc-woz'); ?>"><?php echo esc_html($row['address']); ?></td>
					<td data-label="<?php echo esc_attr__('WOZ Waardepeildatum', 'owc-woz'); ?>"><?php echo esc_html($row['date']); ?></td>
					<td data-label="<?php echo esc_attr__('WOZ Vastgestelde Waarde', 'owc-woz'); ?>" class="owc-woz-objects-table__value"><?php echo esc_html($row['value']); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</figure>
