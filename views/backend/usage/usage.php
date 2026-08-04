<?php
defined('ABSPATH') || exit;
// Expects: $rows, $per_page, $current_page, $total_pages, $first_url, $prev_url, $next_url, $last_url, $jump_url
?>
<div class="wrap">
    <h1><?php echo esc_html__( 'AI Usage', 'oc3-ai-lab' ); ?></h1>
    <?php 
    $oc3ailab_usage_used = get_option('oc3ailab_use_usage', 0); 
    if($oc3ailab_usage_used == 0){
    ?>
    <h3 style="text-align: center;"><?php echo esc_html__( 'To turn on usage statistic please go to', 'oc3-ai-lab' ); ?> <a href="<?php echo esc_url(admin_url()) . 'admin.php?page=oc3ailab_chatbot'; ?>" ><?php echo esc_html__( 'configuration page', 'oc3-ai-lab' ); ?></a> <?php echo esc_html__( 'and check Log Usage checkbox', 'oc3-ai-lab' ); ?></h3>
    <?php 
    }
    ?>
    <form method="post" style="margin:12px 0;">
        <?php wp_nonce_field('oc3ailab_usage_per_page'); ?>
        <label for="oc3ailab_per_page" style="margin-right:8px;"><?php echo esc_html__( 'Items per page:', 'oc3-ai-lab' ); ?></label>
        <select id="oc3ailab_per_page" name="per_page">
            <?php foreach ( [10,20,30,50,100,150,200] as $oc3ailab_opt ): ?>
                <option value="<?php echo esc_attr( (int) $oc3ailab_opt ); ?>" <?php selected( (int)$per_page, (int)$oc3ailab_opt ); ?>>
                    <?php echo esc_html( (int) $oc3ailab_opt ); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" name="oc3ailab_items_per_page" class="button button-secondary">
            <?php echo esc_html__( 'Apply', 'oc3-ai-lab' ); ?>
        </button>
    </form>


    <div class="tablenav">
        <div class="tablenav-pages">
            <span class="displaying-num">
                <?php
                printf(
                    '%s',
                    esc_html(
                        sprintf(
                            /* translators: 1: current page, 2: total pages */
                            __( 'Page %1$d of %2$d', 'oc3-ai-lab' ),
                            (int) $current_page,
                            (int) $total_pages
                        )
                    )
                );
                ?>
            </span>

            <span class="pagination-links">
                <?php if ( $current_page > 1 ): ?>
                    <a class="first-page button" href="<?php echo esc_url( $first_url ); ?>" aria-label="<?php echo esc_attr__( 'First page', 'oc3-ai-lab' ); ?>">«</a>
                    <a class="prev-page button"  href="<?php echo esc_url( $prev_url ); ?>"  aria-label="<?php echo esc_attr__( 'Previous page', 'oc3-ai-lab' ); ?>">‹</a>
                <?php else: ?>
                    <span class="tablenav-pages-navspan button disabled" aria-disabled="true">«</span>
                    <span class="tablenav-pages-navspan button disabled" aria-disabled="true">‹</span>
                <?php endif; ?>

                <span class="paging-input">
                    <form id="oc3ailab_pager_form" method="get" action="<?php echo esc_url( $jump_url ); ?>" style="display:inline-block;margin:0 8px;">
                        <input type="hidden" name="page" value="<?php echo esc_attr( $page_slug ); ?>" />
                        <input type="hidden" name="per_page" value="<?php echo esc_attr( (int) $per_page ); ?>" />
                        
                        <input class="current-page" id="current-page-selector" type="number"
                               min="1" max="<?php echo esc_attr( (int) $total_pages ); ?>"
                               name="paged" value="<?php echo esc_attr( (int) $current_page ); ?>" />
                        <button class="button" type="submit"><?php echo esc_html__( 'Go', 'oc3-ai-lab' ); ?></button>
                    </form>


                </span>

                <?php if ( $current_page < $total_pages ): ?>
                    <a class="next-page button" href="<?php echo esc_url( $next_url ); ?>" aria-label="<?php echo esc_attr__( 'Next page', 'oc3-ai-lab' ); ?>">›</a>
                    <a class="last-page button" href="<?php echo esc_url( $last_url ); ?>" aria-label="<?php echo esc_attr__( 'Last page', 'oc3-ai-lab' ); ?>">»</a>
                <?php else: ?>
                    <span class="tablenav-pages-navspan button disabled" aria-disabled="true">›</span>
                    <span class="tablenav-pages-navspan button disabled" aria-disabled="true">»</span>
                <?php endif; ?>
            </span>
        </div>
    </div>

    <div class="oc3ailab-usage-table-wrap">
        <table class="widefat fixed striped">
            <thead>
                <tr>
                    <th><?php echo esc_html__( 'ID', 'oc3-ai-lab' ); ?></th>
                    <th><?php echo esc_html__( 'Res. Type', 'oc3-ai-lab' ); ?></th>
                    <th><?php echo esc_html__( 'Chatbot', 'oc3-ai-lab' ); ?></th>
                    <th><?php echo esc_html__( 'User', 'oc3-ai-lab' ); ?></th>
                    <th><?php echo esc_html__( 'Model', 'oc3-ai-lab' ); ?></th>
                    <th><?php echo esc_html__( 'Date / Time', 'oc3-ai-lab' ); ?></th>
                    <th><?php echo esc_html__( 'Input', 'oc3-ai-lab' ); ?></th>
                    <th><?php echo esc_html__( 'Output', 'oc3-ai-lab' ); ?></th>
                    <th><?php echo esc_html__( 'Total', 'oc3-ai-lab' ); ?></th>
                    <th><?php echo esc_html__( 'Details', 'oc3-ai-lab' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty($rows) ): ?>
                    <tr>
                        <td colspan="10"><?php echo esc_html__( 'No records found.', 'oc3-ai-lab' ); ?></td>
                    </tr>
                <?php else: ?>
                    <?php foreach ( $rows as $oc3ailab_r ): ?>
                        <?php
                        $oc3ailab_details = isset($oc3ailab_r['details']) ? wp_strip_all_tags( (string) $oc3ailab_r['details'] ) : '';
                        if ( function_exists('mb_strlen') && function_exists('mb_substr') ) {
                            if ( mb_strlen($oc3ailab_details) > 160 ) $oc3ailab_details = mb_substr($oc3ailab_details, 0, 160) . '…';
                        } else {
                            if ( strlen($oc3ailab_details) > 160 ) $oc3ailab_details = substr($oc3ailab_details, 0, 160) . '…';
                        }
                        ?>
                        <tr>
                            <td><?php echo esc_html( $oc3ailab_r['id'] ); ?></td>
                            <td><?php echo esc_html( $oc3ailab_r['type_of_resource'] == 1 ? 'Chatbot':'n/a' ); ?></td>
                            <td style="word-break:break-all;"><?php echo esc_html( $oc3ailab_r['_resource_label'] ); ?></td>
                            <td><?php echo esc_html( $oc3ailab_r['_user_label'] ); ?></td>
                            <td><?php echo esc_html( $oc3ailab_r['model'] ); ?></td>
                            <td><?php echo esc_html( $oc3ailab_r['_date_time'] ); ?></td>
                            <td><?php echo esc_html( $oc3ailab_r['input_tokens'] ); ?></td>
                            <td><?php echo esc_html( $oc3ailab_r['output_tokens'] ); ?></td>
                            <td><strong><?php echo esc_html( $oc3ailab_r['total_tokens'] ); ?></strong></td>
                            <td><?php echo esc_html( $oc3ailab_details ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="tablenav">
        <div class="tablenav-pages">
           <span class="displaying-num">
		    <?php
		    echo esc_html__( 'Page', 'oc3-ai-lab' ) . ' ';
		    echo (int) $current_page . ' ';
		    echo esc_html__( 'of', 'oc3-ai-lab' ) . ' ';
		    echo (int) $total_pages;
		    ?>
		</span>



            <span class="pagination-links">
                <?php if ( $current_page > 1 ): ?>
                    <a class="first-page button" href="<?php echo esc_url( $first_url ); ?>" aria-label="<?php echo esc_attr__( 'First page', 'oc3-ai-lab' ); ?>">«</a>
                    <a class="prev-page button"  href="<?php echo esc_url( $prev_url ); ?>"  aria-label="<?php echo esc_attr__( 'Previous page', 'oc3-ai-lab' ); ?>">‹</a>
                <?php else: ?>
                    <span class="tablenav-pages-navspan button disabled" aria-disabled="true">«</span>
                    <span class="tablenav-pages-navspan button disabled" aria-disabled="true">‹</span>
                <?php endif; ?>

                <span class="paging-input">
                    <form method="get" action="<?php echo esc_url( $jump_url ); ?>" style="display:inline-block;margin:0 8px;">
                        <input type="hidden" name="page" value="<?php echo esc_attr( $page_slug ); ?>" />
                        <input type="hidden" name="per_page" value="<?php echo esc_attr( (int) $per_page ); ?>" />
                        <input class="current-page" id="current-page-selector" type="number"
                               min="1" max="<?php echo esc_attr( (int) $total_pages ); ?>"
                               name="paged" value="<?php echo esc_attr( (int) $current_page ); ?>" />
                        <?php
                        printf(
                            ' %s <span class="total-pages">%d</span>',
                            esc_html__( 'of', 'oc3-ai-lab' ),
                            (int) $total_pages
                        );
                        ?>
                        <button class="button" type="submit"><?php echo esc_html__( 'Go', 'oc3-ai-lab' ); ?></button>
                    </form>
                </span>

                <?php if ( $current_page < $total_pages ): ?>
                    <a class="next-page button" href="<?php echo esc_url( $next_url ); ?>" aria-label="<?php echo esc_attr__( 'Next page', 'oc3-ai-lab' ); ?>">›</a>
                    <a class="last-page button" href="<?php echo esc_url( $last_url ); ?>" aria-label="<?php echo esc_attr__( 'Last page', 'oc3-ai-lab' ); ?>">»</a>
                <?php else: ?>
                    <span class="tablenav-pages-navspan button disabled" aria-disabled="true">›</span>
                    <span class="tablenav-pages-navspan button disabled" aria-disabled="true">»</span>
                <?php endif; ?>
            </span>
        </div>
    </div>

    <style>
        .oc3ailab-usage-table-wrap table td { vertical-align: top; }
        .tablenav-pages { margin: 12px 0; }
    </style>
</div>
