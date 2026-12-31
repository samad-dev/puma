<?php
// Button
use Elementor\Controls_Manager;

add_action('elementor/element/button/section_button/after_section_end', function ($element, $args) {
    $element->update_control(
        'button_type',
        [
            'label'        => esc_html__('Type', 'industras'),
            'type'         => Controls_Manager::SELECT,
            'default'      => 'default',
            'options'      => [
                'default'  => esc_html__('Default', 'industras'),
                'secondary'=> esc_html__('Secondary', 'industras'),
                'outline'  => esc_html__('OutLine', 'industras'),
                'info'     => esc_html__('Info', 'industras'),
                'success'  => esc_html__('Success', 'industras'),
                'warning'  => esc_html__('Warning', 'industras'),
                'danger'   => esc_html__('Danger', 'industras'),
                'link'     => esc_html__('Link', 'industras'),
            ],
            'prefix_class' => 'elementor-button-',
        ]
    );

}, 10, 2);

add_action( 'elementor/element/button/section_style/after_section_end', function ($element, $args ) {

    $element->update_control(
        'background_color',
        [
            'global' => [
                'default' => '',
            ],
			'selectors' => [
				'{{WRAPPER}} .elementor-button' => ' background-color: {{VALUE}};',
			],
        ]
    );
}, 10, 2 );

add_action('elementor/element/button/section_style/before_section_end', function ($element, $args) {

    $element->add_control(
        'button_style_categories',
        [
            'label'        => esc_html__('Button Categories', 'industras'),
            'type'         => Controls_Manager::SWITCHER,
            'prefix_class' => 'button-style-category-',
            'separator'    => 'before',
            'condition' => [
                'button_type[value]' => 'link',
            ],
        ]
    );

    $element->add_control(
        'icon_button_size',
        [
            'label' => esc_html__('Icon Size', 'industras'),
            'type' => Controls_Manager::SLIDER,
            'range' => [
                'px' => [
                    'min' => 6,
                    'max' => 300,
                ],
            ],
            'selectors' => [
                '{{WRAPPER}} .elementor-button .elementor-button-icon i' => 'font-size: {{SIZE}}{{UNIT}};',
                '{{WRAPPER}} .elementor-button .elementor-button-icon'   => 'display: flex; align-items: center;',
            ],
            'condition' => [
                'selected_icon[value]!' => '',
            ],
        ]
    );

    $element->add_control(
        'icon_button_rotate',
        [
            'label' => esc_html__('Icon Rotate', 'industras'),
            'type' => Controls_Manager::SLIDER,
            'range' => [
                'px' => [
                    'min' => 0,
                    'max' => 360,
                ],
            ],
            'separator'    => 'before',
            'selectors' => [
                '{{WRAPPER}} .elementor-button .elementor-button-icon i' => 'transform: rotate({{SIZE}}deg);',
            ],
            'condition' => [
                'selected_icon[value]!' => '',
            ],
        ]
    );

    $element->add_control(
        'icon_button_rotate_hover',
        [
            'label' => esc_html__('Icon Rotate Hover', 'industras'),
            'type' => Controls_Manager::SLIDER,
            'range' => [
                'px' => [
                    'min' => 0,
                    'max' => 360,
                ],
            ],
            'separator'    => 'after',
            'selectors' => [
                '{{WRAPPER}} .elementor-button:hover .elementor-button-icon i' => 'transform: rotate({{SIZE}}deg);',
            ],
            'condition' => [
                'selected_icon[value]!' => '',
            ],
        ]
    );

    $element->add_control(
        'button_icon_color',
        [
            'label'     => esc_html__('Icon Color', 'industras'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '',
            'selectors' => [
                '{{WRAPPER}} .elementor-button .elementor-button-icon i' => 'fill: {{VALUE}}; color: {{VALUE}};',
                '{{WRAPPER}}.elementor-button-link .elementor-button:after' => 'background-color: {{VALUE}};',
            ],

        ]
    );

     $element->add_control(
        'background_color_icon_color',
        [
            'label'     => esc_html__('Background Icon', 'industras'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '',
            'selectors' => [
                '{{WRAPPER}} .elementor-button .elementor-button-icon i' => ' background-color: {{VALUE}};',
                '{{WRAPPER}}.elementor-button-link .elementor-button:after' => 'background-color: {{VALUE}};',
            ],

        ]
    );

    $element->add_control(
        'background_color_icon_color_hover',
        [
            'label'     => esc_html__('Background Icon Hover', 'industras'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '',
            'selectors' => [
                '{{WRAPPER}} .elementor-button:hover  .elementor-button-icon i' => ' background-color: {{VALUE}};',
                '{{WRAPPER}}.elementor-button-link .elementor-button:hover :after' => 'background-color: {{VALUE}};',
            ],

        ]
    );

    $element->add_control(
        'button_icon_color_hover',
        [
            'label'     => esc_html__('Icon Color Hover', 'industras'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '',
            'selectors' => [
                '{{WRAPPER}} .elementor-button:hover .elementor-button-icon i' => 'fill: {{VALUE}}; color: {{VALUE}};',
                '{{WRAPPER}}.elementor-button-link .elementor-button:hover:after' => 'background-color: {{VALUE}};',
            ],

        ]
    );

}, 10, 2);




