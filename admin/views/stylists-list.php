<?php
if (! defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap">
    <h1><?php esc_html_e('Moda Database', 'moda-mini-module'); ?></h1>

    <?php if (! empty($notice)) : ?>
        <div class="notice notice-<?php echo esc_attr($notice['type'] === 'error' ? 'error' : 'success'); ?> is-dismissible">
            <p><?php echo esc_html($notice['message']); ?></p>
        </div>
    <?php endif; ?>

    <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>" style="margin: 16px 0; display: flex; gap: 8px; align-items: end; flex-wrap: wrap;">
        <input type="hidden" name="page" value="moda-database">

        <p>
            <label for="moda-q"><strong><?php esc_html_e('Stylist name', 'moda-mini-module'); ?></strong></label><br>
            <input type="text" id="moda-q" name="q" value="<?php echo esc_attr($query_args['q']); ?>" class="regular-text" placeholder="Alex">
        </p>

        <p>
            <label for="moda-celebrity"><strong><?php esc_html_e('Celebrity ID or name', 'moda-mini-module'); ?></strong></label><br>
            <input type="text" id="moda-celebrity" name="celebrity" value="<?php echo esc_attr($query_args['celebrity']); ?>" class="regular-text" placeholder="Jamie or 12">
        </p>

        <p>
            <label for="moda-sort"><strong><?php esc_html_e('Sort', 'moda-mini-module'); ?></strong></label><br>
            <select id="moda-sort" name="sort">
                <option value="name" <?php selected($query_args['sort'], 'name'); ?>><?php esc_html_e('Name', 'moda-mini-module'); ?></option>
                <option value="updated_at" <?php selected($query_args['sort'], 'updated_at'); ?>><?php esc_html_e('Updated at', 'moda-mini-module'); ?></option>
            </select>
        </p>

        <p>
            <button type="submit" class="button button-primary"><?php esc_html_e('Filter', 'moda-mini-module'); ?></button>
            <a href="<?php echo esc_url(admin_url('admin.php?page=moda-database')); ?>" class="button"><?php esc_html_e('Reset', 'moda-mini-module'); ?></a>
        </p>
    </form>

    <table class="widefat striped">
        <thead>
            <tr>
                <th><?php esc_html_e('Name', 'moda-mini-module'); ?></th>
                <th><?php esc_html_e('Email', 'moda-mini-module'); ?></th>
                <th><?php esc_html_e('Instagram', 'moda-mini-module'); ?></th>
                <th><?php esc_html_e('Website', 'moda-mini-module'); ?></th>
                <th><?php esc_html_e('Celebrity count', 'moda-mini-module'); ?></th>
                <th><?php esc_html_e('Updated', 'moda-mini-module'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (! empty($items)) : ?>
                <?php foreach ($items as $item) : ?>
                    <tr>
                        <td>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=moda-database&action=detail&stylist_id=' . absint($item['id']))); ?>">
                                <?php echo esc_html($item['full_name']); ?>
                            </a>
                        </td>
                        <td><?php echo esc_html($item['email'] ?: '-'); ?></td>
                        <td><?php echo esc_html($item['instagram'] ?: '-'); ?></td>
                        <td>
                            <?php if (! empty($item['website'])) : ?>
                                <a href="<?php echo esc_url($item['website']); ?>" target="_blank" rel="noreferrer noopener"><?php echo esc_html($item['website']); ?></a>
                            <?php else : ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html((string) $item['celebrity_count']); ?></td>
                        <td><?php echo esc_html($item['updated_at']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr>
                    <td colspan="6"><?php esc_html_e('No stylists found.', 'moda-mini-module'); ?></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($total_pages > 1) : ?>
        <div class="tablenav" style="margin-top: 16px;">
            <div class="tablenav-pages">
                <?php
                echo wp_kses_post(
                    paginate_links(
                        array(
                            'base'      => add_query_arg(
                                array(
                                    'page'      => 'moda-database',
                                    'q'         => $query_args['q'],
                                    'celebrity' => $query_args['celebrity'],
                                    'sort'      => $query_args['sort'],
                                    'paged'     => '%#%',
                                ),
                                admin_url('admin.php')
                            ),
                            'format'    => '',
                            'current'   => $current_page,
                            'total'     => $total_pages,
                            'prev_text' => '&laquo;',
                            'next_text' => '&raquo;',
                        )
                    )
                );
                ?>
            </div>
        </div>
    <?php endif; ?>
</div>
