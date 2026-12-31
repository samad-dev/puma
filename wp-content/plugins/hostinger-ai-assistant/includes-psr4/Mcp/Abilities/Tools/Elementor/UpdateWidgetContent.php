<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class UpdateWidgetContent extends BaseElementorTool {
    public function register(): void {
        $this->register_ability(
            'hostinger-ai/elementor-widgets-content-update',
            array(
                'label'               => __( 'Update Elementor Widget Content', 'hostinger-ai-assistant' ),
                'description'         => 'Update the text of an Elementor heading, button or text-editor widget, keeping all its other settings. Use when asked to change the wording on an Elementor page. Needs `post_id` from `hostinger-ai/elementor-pages-search` and `widget_id` from `hostinger-ai/elementor-pages-structure-get`.',
                'category'            => $this->category,
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array(
                        'post_id'   => array(
                            'type'        => 'integer',
                            'description' => 'The ID of the post/page containing the widget',
                        ),
                        'widget_id' => array(
                            'type'        => 'string',
                            'description' => 'The unique ID of the widget to update',
                        ),
                        'content'   => array(
                            'type'        => 'string',
                            'description' => 'The new content text',
                        ),
                    ),
                    'required'   => array( 'post_id', 'widget_id', 'content' ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
                'meta'                => array(
                    'show_in_rest' => true,
                    'mcp'          => array(
                        'public' => true,
                        'type'   => $this->type,
                    ),
                    'annotations'  => array(
                        'readOnlyHint'    => false,
                        'destructiveHint' => false,
                        'idempotentHint'  => true,
                        'openWorldHint'   => false,
                    ),
                ),
            )
        );
    }

    public function execute( array $input ): array {
        $post_id   = $input['post_id'];
        $widget_id = $input['widget_id'];
        $content   = $input['content'];

        $error = $this->edit_element(
            (int) $post_id,
            $widget_id,
            'widget',
            fn( &$widget ) => $this->apply_content_to_widget( $widget, $content, $old_content )
        );

        if ( $error !== null ) {
            return $error;
        }

        return array(
            'success'     => true,
            'widget_id'   => $widget_id,
            'old_content' => $old_content,
            'new_content' => $content,
            'post_id'     => $post_id,
        );
    }

    private function apply_content_to_widget( array &$widget, string $content, &$old_content ) {
        $widget_type = $widget['widgetType'] ?? '';
        $allowed     = array( 'heading', 'button', 'text-editor' );

        if ( ! in_array( $widget_type, $allowed, true ) ) {
            return array(
                'error_code' => 'UNSUPPORTED_WIDGET_TYPE',
                /* translators: %s: widget type  */
                'message'    => sprintf( __( "Widget type '%s' does not support content updates", 'hostinger-ai-assistant' ), $widget_type ),
            );
        }

        $content_field = match ( $widget_type ) {
            'heading' => 'title',
            'button' => 'text',
            'text-editor' => 'editor',
            default => null,
        };

        if ( ! $content_field ) {
            return array(
                'error_code' => 'NO_CONTENT_FIELD',
                'message'    => __( 'Could not determine content field for widget type', 'hostinger-ai-assistant' ),
            );
        }

        $old_content                          = $widget['settings'][ $content_field ] ?? '';
        $widget['settings'][ $content_field ] = $content;

        return null;
    }
}
