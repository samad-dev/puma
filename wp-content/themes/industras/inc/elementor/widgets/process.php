 <?php

//namespace Elementor;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

use Elementor\Group_Control_Background;
use Elementor\Controls_Manager;
 use Elementor\Group_Control_Border;
 use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;
 use Elementor\Group_Control_Text_Stroke;
 use Elementor\Group_Control_Typography;
use Industras\Elementor\Industras_Base_Widgets;

class Industras_Elementor_Process extends Industras_Base_Widgets {

    public function get_name() {
        return 'industras-process';
    }

    public function get_title() {
        return __('Industras Process', 'industras');
    }

    public function get_categories() {
        return array('industras-addons');
    }

    public function get_icon() {
        return 'eicon-editor-list-ol';
    }

    public function get_script_depends() {
        return [
            'industras-elementor-process'
        ];
    }

    protected function register_controls() {

        $this->start_controls_section(
            'section_general',
            [
                'label' => __('General', 'industras'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new \Elementor\Repeater();

        $repeater->add_control(
            'title',
            [
                'label'       => __('Title', 'industras'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('Process Title', 'industras'),
                'label_block' => true,
            ]
        );
        $repeater->add_control(
            'content',

            [
                'label'      => __('Content', 'industras'),
                'type'       => Controls_Manager::WYSIWYG,
                'default'    => __('Process Content', 'industras'),
                'show_label' => false,
            ]
        );

        $repeater->add_control(
            'image_link_source',
            [
                'label'      => esc_html__('Choose Image', 'industras'),
                'default'    => [
                    'url' => Elementor\Utils::get_placeholder_image_src(),
                ],
                'type'       => Controls_Manager::MEDIA,
                'show_label' => false,
            ]
        );

        $repeater->add_control(
            'link',
            [
                'label'       => __('Link', 'industras'),
                'type'        => Controls_Manager::URL,
                'dynamic'     => [
                    'active' => true,
                ],
                'placeholder' => __('https://your-link.com', 'industras'),
                'default'     => [
                    'url' => '#',
                ],
            ]
        );

        $this->add_group_control(
            Elementor\Group_Control_Image_Size::get_type(),
            [
                'name'      => 'image',
                'default'   => 'full',
                'separator' => 'none',
            ]
        );

        $this->add_control(
            'process_list',
            [
                'label'       => __('Process Items', 'industras'),
                'type'        => Controls_Manager::REPEATER,
                'fields'      => $repeater->get_controls(),
                'default'     => [
                    [
                        'title'   => __('Process #1', 'industras'),
                        'content' => __('If you remember the very first time you have met with the person you love or your friend, it would be nice to let the person know that you still remember that very moment.', 'industras'),
                        'link'    => '#'
                    ],
                    [
                        'title'   => __('Process #2', 'industras'),
                        'content' => __('If you remember the very first time you have met with the person you love or your friend, it would be nice to let the person know that you still remember that very moment.', 'industras'),
                        'link'    => '#'
                    ],
                    [
                        'title'   => __('Process #3', 'industras'),
                        'content' => __('If you remember the very first time you have met with the person you love or your friend, it would be nice to let the person know that you still remember that very moment.', 'industras'),
                        'link'    => '#'
                    ],
                ],
                'title_field' => '{{{ title }}}',

            ]
        );

        $this->add_control(
            'process_style',
            [
                'label'        => __('Process Style', 'industras'),
                'type'         => Controls_Manager::SELECT,
                'default'      => '1',
                'options'      => [
                    '1' => __('Layout 1', 'industras'),
                    '2' => __('Layout 2', 'industras'),
                    '3' => __('Layout 3', 'industras'),
                ],
                'render_type' => 'template',
                'prefix_class' => 'elementor-process-layout-',
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'section_wrapper_style',
            [
                'label' => __('Wrapper', 'industras'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'Wrapper_margin',
            [
                'label'      => esc_html__('Margin', 'industras'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .industras-con-inner' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'
                ]
            ]
        );


        $this->end_controls_section();

        $this->start_controls_section(
            'section_item_style',
            [
                'label' => __('Item', 'industras'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]

        );

        $this->add_responsive_control(
            'item_padding',
            [
                'label'      => esc_html__('Padding', 'industras'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .industras-inner-process' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'
                ]
            ]
        );

        $this->add_responsive_control(
            'item_radius',
            [
                'label'      => esc_html__('Border Radius', 'industras'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .industras-inner-process' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(), [
                'name'      => 'item_border',
                'selector'  => '{{WRAPPER}} .elementor-process-item',
            ]
        );

        $this->start_controls_tabs( 'color_tabs' );

        $this->start_controls_tab( 'colors_normal',
            [
                'label' => esc_html__( 'Normal', 'industras' ),
            ]
        );

        $this->add_control(
            'item-background',
            [
                'label'     => esc_html__('Background Color', 'industras'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementor-process-item' => 'background-color: {{VALUE}}',
                ],
            ]
        );

        $this->end_controls_tab();

        $this->start_controls_tab(
            'colors_hover',
            [
                'label' => esc_html__( 'Hover', 'industras' ),
            ]
        );

        $this->add_control(
            'item-background-hover',
            [
                'label'     => esc_html__('Background Color', 'industras'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementor-process-item:hover' => 'background-color: {{VALUE}}',
                ],
            ]
        );

        $this->end_controls_tab();

        $this->end_controls_tabs();

        $this->end_controls_section();

        $this->start_controls_section(
            'content_style',
            [
                'label' => __('Content', 'industras'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'content_padding',
            [
                'label'      => esc_html__('Padding', 'industras'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .process-content-wap' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'
                ]
            ]
        );
        
        $this->add_responsive_control(
            'content_margin',
            [
                'label'      => esc_html__('Margin', 'industras'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .process-content-wap' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'
                ]
            ]
        );

        $this->add_control(
            'title',
            [
                'label'     => __('Title', 'industras'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label'     => __('Title Color', 'industras'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .process-title' => 'color: {{VALUE}};',
                    '{{WRAPPER}} .process-title a' => 'color: {{VALUE}};',
                ],
            ]
        );
        
        $this->add_control(
            'title_color_hover',
            [
                'label'     => __('Title Color Hover', 'industras'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .process-title:hover' => 'color: {{VALUE}};',
                    '{{WRAPPER}} .process-title:hover a' => 'color: {{VALUE}};',
                ],
            ]
        );
        
        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'selector' => '{{WRAPPER}} .process-title',
            ]
        );

        $this->add_responsive_control(
            'title_spacing_item',
            [
                'label'      => __('Spacing', 'industras'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 200,
                    ],
                ],
                'size_units' => ['px', 'em', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .process-title' => 'margin-bottom: {{SIZE}}{{UNIT}};',
                ],
            ]
        );
        
        $this->add_control(
            'content_heading',
            [
                'label'     => __('Content', 'industras'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'content_color',
            [
                'label'     => __('Color', 'industras'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .content' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'content_typography',
                'selector' => '{{WRAPPER}} .content',
            ]
        );

        $this->add_responsive_control(
            'content_spacing_item',
            [
                'label'      => __('Spacing', 'industras'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 200,
                    ],
                ],
                'size_units' => ['px', 'em', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .content' => 'margin-bottom: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'indexpad_number',
            [
                'label'     => __('Indexpad Number', 'industras'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'indexpad_color',
            [
                'label'     => __('Indexpad Color', 'industras'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .industras-indexpad-process' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'indexpad_typography',
                'selector' => '{{WRAPPER}} .industras-indexpad-process',
            ]
        );

        $this->add_group_control(
            Group_Control_Text_Stroke::get_type(),
            [
                'name'     => 'text_stroke',
                'selector' => '{{WRAPPER}} .industras-indexpad-process',
            ]
        );

        $this->add_responsive_control(
            'indexpad_vertical_value',
            [
                'label'      => esc_html__('Spacing Y', 'industras'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => [
                        'min'  => -1000,
                        'max'  => 1000,
                        'step' => 1,
                    ],
                    '%'  => [
                        'min' => -100,
                        'max' => 100,
                    ],
                ],
                'default'    => [
                    'unit' => '%',
                    'size' => '',
                ],
                'selectors'  => [
                    '{{WRAPPER}} .elementor-industras-process-wrapper .industras-indexpad-process'   => 'top: {{SIZE}}{{UNIT}} !important;',
                ]
            ]
        );

        $this->add_responsive_control(
            'indexpad_vertical_value_x',
            [
                'label'      => esc_html__('Spacing X', 'industras'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => [
                        'min'  => -1000,
                        'max'  => 1000,
                        'step' => 1,
                    ],
                    '%'  => [
                        'min' => -100,
                        'max' => 100,
                    ],
                ],
                'default'    => [
                    'unit' => '%',
                    'size' => '',
                ],
                'selectors'  => [
                    'body:not(.rtl) {{WRAPPER}} .elementor-industras-process-wrapper .industras-indexpad-process'   => 'right: {{SIZE}}{{UNIT}} !important;',
                    '.rtl {{WRAPPER}} .elementor-industras-process-wrapper .industras-indexpad-process'   => 'left: {{SIZE}}{{UNIT}} !important;',
                ]
            ]
        );

        $this->add_control(
            'index',
            [
                'label'     => __('Index', 'industras'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'index_color',
            [
                'label'     => __('Index Color', 'industras'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .industras-index-process' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'index-background',
            [
                'label'     => esc_html__('Index Background', 'industras'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .industras-index-process' => 'background-color: {{VALUE}}',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'index_typography',
                'selector' => '{{WRAPPER}} .industras-index-process',
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'image_style',
            [
                'label' => __('Image', 'industras'),
                'tab'   => Controls_Manager::TAB_STYLE,
                'condition' => [
                    'process_style' => '1'
                ]
            ]
        );

        $this->add_responsive_control(
            'image_width',
            [
                'label'      => __('Width', 'industras'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 200,
                    ],
                ],
                'size_units' => ['px', 'em', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .industras-process-image' => 'width: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'height_width',
            [
                'label'      => __('Height', 'industras'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 200,
                    ],
                ],
                'size_units' => ['px', 'em', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .industras-process-image' => 'height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        $this->get_controls_column();
        // Carousel options
        $this->get_control_carousel();

    }

    protected function render() {

        $settings = $this->get_settings_for_display();

        $count_process = 0;
        if (is_array($settings['process_list'])) {
            $count_process = count($settings['process_list']);
        }

        $layout = (!empty($settings['process_style'])) ? $settings['process_style'] : '1';

        if ($count_process > 0) {
            $this->add_render_attribute('wrapper', 'class', 'elementor-industras-process-wrapper');
            $this->add_render_attribute('item', 'class', 'elementor-process-item');
            $this->get_data_elementor_columns();

            $image_list = [];
            ?>
            <div <?php $this->print_render_attribute_string('wrapper'); ?>>
                <div <?php $this->print_render_attribute_string('container'); ?>>
                    <div <?php $this->print_render_attribute_string('inner'); ?>>
                        <?php foreach ($settings['process_list'] as $index => $item) : 
                            $link_key = 'link_' . $index;
                            if (!empty($item['link']['url'])) {
                                $this->add_render_attribute($link_key, 'href', $item['link']['url']);
                                if ($item['link']['is_external']) {
                                    $this->add_render_attribute($link_key, 'target', '_blank');
                                }
    
                                if ($item['link']['nofollow']) {
                                    $this->add_render_attribute($link_key, 'rel', 'nofollow');
                                }
                            }

                            $pad_index = str_pad($index + 1, 2, '0', STR_PAD_LEFT);
                            $str_index = sprintf(__('%s step', 'industras'), $pad_index);

                            $image_url = Group_Control_Image_Size::get_attachment_image_src($item['image_link_source']['id'], 'image', $settings);
                            if (!$image_url && isset($attachment['url'])) {
                                $image_url = Elementor\Utils::get_placeholder_image_src();
                            }
                            $image_list[] = $image_url;

                            $item_key = 'process_'.$index;
                            
                            $this->add_render_attribute($item_key, 'class', 'industras-inner-process');
                            $this->add_render_attribute($item_key, 'data-index', $index);
                            if ($index == 0) {
                                $this->add_render_attribute($item_key, 'class', 'activate');
                            }

                            ?>
                            <div <?php $this->print_render_attribute_string('item'); ?>>
                                <div <?php $this->print_render_attribute_string($item_key); ?>>
                                    <div class="industras-top-process">
                                        <?php
                                        if ($layout == '1') {
                                            ?>
                                            <div class="industras-process-image">
                                                <img class="image img-industras-process" src="<?php echo esc_url($image_url); ?>" alt="image">
                                            </div>
                                            <?php
                                        }
                                        ?>
                                        <div class="industras-index-wrap">
                                            <span class="industras-indexpad-process"><?php echo esc_html($pad_index) ?></span>
                                            <span class="industras-index-process"><?php echo esc_html($str_index) ?></span>
                                        </div>
                                    </div>
                                    <div class="process-content-wap">
                                        <div class="process-inner-content-wap">
                                            <?php if (!empty($item['title'])) : ?>
                                                <h4 class="process-title">
                                                    <a <?php $this->print_render_attribute_string($link_key); ?>>
                                                        <?php echo esc_html($item['title']); ?>
                                                    </a>
                                                </h4>
                                            <?php endif; ?>
            
                                            <?php if (!empty($item['content'])) : ?>
                                                <div class="content">
                                                    <?php printf('%s', $this->parse_text_editor($item['content'])); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php
                    if ($layout == '2' && !empty($image_list)) {
                        ?>
                        <div class="industras-process-list-image" style="background-image: url(<?php echo esc_url($image_list[0]) ?>);">
                            <?php
                            foreach ($image_list as $i => $img) { ?>
                                <div class="industras-process-image <?php echo esc_attr('img-'.$i) ?>" style="background-image: url(<?php echo esc_url($img) ?>);"></div>
                            <?php } ?>
                        </div>
                        <?php
                    }
                    ?>
                </div>
                <?php $this->get_swiper_navigation($count_process); ?>
                
            </div>
            <?php
        }
    }
}

$widgets_manager->register(new Industras_Elementor_Process());