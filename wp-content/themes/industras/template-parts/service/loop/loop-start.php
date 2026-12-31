<?php
/**
 * Service Loop Start
 *
 */

if (!defined('ABSPATH')) {
    exit;
}

$classe         = ['industras-service'];
$classe_wrapper = ['industras-con'];
if (industras_get_service_loop_prop('enable_carousel', false) == true) {
    $classe_wrapper[] = 'industras-swiper';
    $classe[]         = 'swiper-wrapper';
} else {
    $classe[] = 'elementor-grid';
}
$classe_wrapper = esc_attr(implode(' ', array_unique($classe_wrapper)));
$classe         = esc_attr(implode(' ', array_unique($classe)));
industras_set_service_loop_prop('service-class', $classe);
industras_set_service_loop_prop('service-class-wrapper', $classe_wrapper);
?>

<div class="<?php echo esc_attr(industras_get_service_loop_prop('service-class-wrapper', 'service-wrapper')); ?>">
    <ul class="<?php echo esc_attr(industras_get_service_loop_prop('service-class', 'service')); ?>">

