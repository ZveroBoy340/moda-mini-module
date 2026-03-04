<?php
if (! defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap">
    <h1>
        <?php echo esc_html($stylist['full_name']); ?>
        <a href="<?php echo esc_url($back_url); ?>" class="page-title-action"><?php esc_html_e('Back to list', 'moda-mini-module'); ?></a>
    </h1>

    <?php if (! empty($notice)) : ?>
        <div class="notice notice-<?php echo esc_attr($notice['type'] === 'error' ? 'error' : 'success'); ?> is-dismissible">
            <p><?php echo esc_html($notice['message']); ?></p>
        </div>
    <?php endif; ?>

    <div style="display:grid; grid-template-columns: minmax(320px, 1fr) minmax(320px, 1fr); gap: 24px; align-items: start; margin-top: 20px;">
        <div class="postbox" style="padding: 16px;">
            <h2><?php esc_html_e('Stylist information', 'moda-mini-module'); ?></h2>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('moda_update_stylist'); ?>
                <input type="hidden" name="action" value="moda_update_stylist">
                <input type="hidden" name="stylist_id" value="<?php echo esc_attr($stylist['id']); ?>">

                <table class="form-table" role="presentation">
                    <tr>
                        <th><label for="moda-full-name"><?php esc_html_e('Full name', 'moda-mini-module'); ?></label></th>
                        <td><input type="text" id="moda-full-name" name="full_name" class="regular-text" required value="<?php echo esc_attr($stylist['full_name']); ?>"></td>
                    </tr>
                    <tr>
                        <th><label for="moda-email"><?php esc_html_e('Email', 'moda-mini-module'); ?></label></th>
                        <td><input type="email" id="moda-email" name="email" class="regular-text" value="<?php echo esc_attr($stylist['email']); ?>"></td>
                    </tr>
                    <tr>
                        <th><label for="moda-phone"><?php esc_html_e('Phone', 'moda-mini-module'); ?></label></th>
                        <td><input type="text" id="moda-phone" name="phone" class="regular-text" value="<?php echo esc_attr($stylist['phone']); ?>"></td>
                    </tr>
                    <tr>
                        <th><label for="moda-instagram"><?php esc_html_e('Instagram', 'moda-mini-module'); ?></label></th>
                        <td><input type="text" id="moda-instagram" name="instagram" class="regular-text" value="<?php echo esc_attr($stylist['instagram']); ?>"></td>
                    </tr>
                    <tr>
                        <th><label for="moda-website"><?php esc_html_e('Website', 'moda-mini-module'); ?></label></th>
                        <td><input type="url" id="moda-website" name="website" class="regular-text" value="<?php echo esc_attr($stylist['website']); ?>"></td>
                    </tr>
                </table>

                <p><button type="submit" class="button button-primary"><?php esc_html_e('Save stylist', 'moda-mini-module'); ?></button></p>
            </form>
        </div>

        <div class="postbox" style="padding: 16px;">
            <h2><?php esc_html_e('Attach celebrity', 'moda-mini-module'); ?></h2>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('moda_attach_celebrity'); ?>
                <input type="hidden" name="action" value="moda_attach_celebrity">
                <input type="hidden" name="stylist_id" value="<?php echo esc_attr($stylist['id']); ?>">

                <table class="form-table" role="presentation">
                    <tr>
                        <th><label for="moda-celebrity-id"><?php esc_html_e('Existing celebrity ID', 'moda-mini-module'); ?></label></th>
                        <td><input type="number" id="moda-celebrity-id" name="celebrity_id" class="small-text"></td>
                    </tr>
                    <tr>
                        <th><label for="moda-celebrity-name"><?php esc_html_e('Or celebrity name', 'moda-mini-module'); ?></label></th>
                        <td><input type="text" id="moda-celebrity-name" name="celebrity_name" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="moda-industry"><?php esc_html_e('Industry', 'moda-mini-module'); ?></label></th>
                        <td><input type="text" id="moda-industry" name="industry" class="regular-text" placeholder="Music"></td>
                    </tr>
                    <tr>
                        <th><label for="moda-notes"><?php esc_html_e('Notes', 'moda-mini-module'); ?></label></th>
                        <td><input type="text" id="moda-notes" name="notes" class="regular-text" placeholder="Met Gala 2023"></td>
                    </tr>
                </table>

                <p><button type="submit" class="button button-primary"><?php esc_html_e('Attach celebrity', 'moda-mini-module'); ?></button></p>
            </form>
        </div>
    </div>

    <div style="display:grid; grid-template-columns: minmax(320px, 1fr) minmax(320px, 1fr); gap: 24px; align-items: start; margin-top: 24px;">
        <div class="postbox" style="padding: 16px;">
            <h2><?php esc_html_e('Representatives', 'moda-mini-module'); ?></h2>

            <table class="widefat striped" style="margin-bottom: 16px;">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Name', 'moda-mini-module'); ?></th>
                        <th><?php esc_html_e('Company', 'moda-mini-module'); ?></th>
                        <th><?php esc_html_e('Email', 'moda-mini-module'); ?></th>
                        <th><?php esc_html_e('Phone', 'moda-mini-module'); ?></th>
                        <th><?php esc_html_e('Territory', 'moda-mini-module'); ?></th>
                        <th><?php esc_html_e('Action', 'moda-mini-module'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (! empty($reps)) : ?>
                        <?php foreach ($reps as $rep) : ?>
                            <tr>
                                <td><?php echo esc_html($rep['rep_name']); ?></td>
                                <td><?php echo esc_html($rep['company'] ?: '-'); ?></td>
                                <td><?php echo esc_html($rep['rep_email'] ?: '-'); ?></td>
                                <td><?php echo esc_html($rep['rep_phone'] ?: '-'); ?></td>
                                <td><?php echo esc_html($rep['territory'] ?: '-'); ?></td>
                                <td>
                                    <?php
                                    $delete_rep_url = wp_nonce_url(
                                        add_query_arg(
                                            array(
                                                'action'     => 'moda_delete_rep',
                                                'stylist_id' => $stylist['id'],
                                                'rep_id'     => $rep['id'],
                                            ),
                                            admin_url('admin-post.php')
                                        ),
                                        'moda_delete_rep'
                                    );
                                    ?>
                                    <a href="<?php echo esc_url($delete_rep_url); ?>" class="button button-small"><?php esc_html_e('Delete', 'moda-mini-module'); ?></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="6"><?php esc_html_e('No reps found.', 'moda-mini-module'); ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('moda_add_rep'); ?>
                <input type="hidden" name="action" value="moda_add_rep">
                <input type="hidden" name="stylist_id" value="<?php echo esc_attr($stylist['id']); ?>">

                <table class="form-table" role="presentation">
                    <tr>
                        <th><label for="moda-rep-name"><?php esc_html_e('Rep name', 'moda-mini-module'); ?></label></th>
                        <td><input type="text" id="moda-rep-name" name="rep_name" class="regular-text" required></td>
                    </tr>
                    <tr>
                        <th><label for="moda-company"><?php esc_html_e('Company', 'moda-mini-module'); ?></label></th>
                        <td><input type="text" id="moda-company" name="company" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="moda-rep-email"><?php esc_html_e('Email', 'moda-mini-module'); ?></label></th>
                        <td><input type="email" id="moda-rep-email" name="rep_email" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="moda-rep-phone"><?php esc_html_e('Phone', 'moda-mini-module'); ?></label></th>
                        <td><input type="text" id="moda-rep-phone" name="rep_phone" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="moda-territory"><?php esc_html_e('Territory', 'moda-mini-module'); ?></label></th>
                        <td><input type="text" id="moda-territory" name="territory" class="regular-text" placeholder="Global"></td>
                    </tr>
                </table>

                <p><button type="submit" class="button button-primary"><?php esc_html_e('Add rep', 'moda-mini-module'); ?></button></p>
            </form>
        </div>

        <div class="postbox" style="padding: 16px;">
            <h2><?php esc_html_e('Celebrities', 'moda-mini-module'); ?></h2>

            <table class="widefat striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Name', 'moda-mini-module'); ?></th>
                        <th><?php esc_html_e('Industry', 'moda-mini-module'); ?></th>
                        <th><?php esc_html_e('Notes', 'moda-mini-module'); ?></th>
                        <th><?php esc_html_e('Action', 'moda-mini-module'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (! empty($celebrities)) : ?>
                        <?php foreach ($celebrities as $celebrity) : ?>
                            <tr>
                                <td><?php echo esc_html($celebrity['full_name']); ?></td>
                                <td><?php echo esc_html($celebrity['industry'] ?: '-'); ?></td>
                                <td><?php echo esc_html($celebrity['notes'] ?: '-'); ?></td>
                                <td>
                                    <?php
                                    $detach_url = wp_nonce_url(
                                        add_query_arg(
                                            array(
                                                'action'       => 'moda_detach_celebrity',
                                                'stylist_id'   => $stylist['id'],
                                                'celebrity_id' => $celebrity['id'],
                                            ),
                                            admin_url('admin-post.php')
                                        ),
                                        'moda_detach_celebrity'
                                    );
                                    ?>
                                    <a href="<?php echo esc_url($detach_url); ?>" class="button button-small"><?php esc_html_e('Detach', 'moda-mini-module'); ?></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="4"><?php esc_html_e('No celebrities attached.', 'moda-mini-module'); ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
