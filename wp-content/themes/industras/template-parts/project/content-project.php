<?php
/**
 * The template for displaying product content within loops
 *
 */

defined('ABSPATH') || exit;

$class = 'project';
if (industras_get_project_loop_prop('enable_carousel', false) == true) {
    $class .= ' swiper-slide';
}
if ($style = industras_get_project_loop_prop('style', 1)) {
    $class .= ' project-style-'.$style;
}

$show_btn = industras_get_project_loop_prop('show_button');
?>
<li class="<?php echo esc_attr($class); ?>">
    <div class="project-block">
        <div class="project-transition">
            <figure class="project-image">
                <a href="<?php the_permalink() ?>" title="<?php the_title() ?>">
                    <img src="<?php echo esc_attr(industras_get_thumbnail_project_url()) ?>" class="project_thumbnail" alt="<?php the_title() ?>">
                </a>
                <?php
                if ($show_btn == 'yes' && $style != '3') {
                    ?>
                    <div class="project-button"><a href="<?php the_permalink() ?>" title="<?php the_title() ?>"><span><?php _e('View Project', 'industras') ?></span><i class="industras-icon-plus"></i></a></div>
                    <?php
                }
                ?>
            </figure>
        </div>
        <div class="project-caption">
            <div class="project-caption-inner">
                <?php 
                if (!empty(industras_get_project_loop_prop('subtitle'))) {
                    ?>
                    <div class="project-subtitle"><?php printf('%s', industras_get_project_loop_prop('subtitle')) ?></div>
                    <?php
                }
                if (industras_get_project_loop_prop('show_title') == 'yes') {
                    ?>
                    <h3 class="project-loop-title">
                        <a href="<?php the_permalink() ?>"><?php the_title() ?></a>
                    </h3>
                    <?php
                }
                if (industras_get_project_loop_prop('show_exerpt') == 'yes') {
                    ?>
                    <div class="project-loop-excerpt"><?php the_excerpt() ?></div>
                    <?php
                }
                if ($show_btn == 'yes' && $style == '3') {
                    ?>
                    <div class="project-button"><a href="<?php the_permalink() ?>" title="<?php the_title() ?>"><span><?php _e('View Project', 'industras') ?></span><i class="industras-icon-plus"></i></a></div>
                    <?php
                }
                ?>
            </div>
        </div>
    </div>
</li>
