<?php
//Accordion
use Elementor\Controls_Manager;

add_action( 'elementor/element/nested-accordion/section_items/before_section_end', function ($element, $args ) {

    $element->add_control(
        'show-number',
        [
            'label' => esc_html__('Show Number', 'industras'),
            'type' => Controls_Manager::SWITCHER,
            'prefix_class' => 'show-number-',
        ]
    );

},10,2);