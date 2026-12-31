<?php
/**
 * Project Loop Start
 *
 */

if (!defined('ABSPATH')) {
    exit;
}

$classe         = ['industras-project'];
$classe_wrapper = ['industras-con'];
if (industras_get_project_loop_prop('enable_carousel', false) == true) {
    $classe_wrapper[] = 'industras-swiper';
    $classe[]         = 'swiper-wrapper';
} else {
    $classe[] = 'elementor-grid';
}
$classe_wrapper = esc_attr(implode(' ', array_unique($classe_wrapper)));
$classe         = esc_attr(implode(' ', array_unique($classe)));
industras_set_project_loop_prop('project-class', $classe);
industras_set_project_loop_prop('project-class-wrapper', $classe_wrapper);
?>

<div class="<?php echo esc_attr(industras_get_project_loop_prop('project-class-wrapper', 'project-wrapper')); ?>">
    <ul class="<?php echo esc_attr(industras_get_project_loop_prop('project-class', 'project')); ?>">

