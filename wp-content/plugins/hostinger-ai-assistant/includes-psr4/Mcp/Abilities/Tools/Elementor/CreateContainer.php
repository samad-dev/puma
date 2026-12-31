<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class CreateContainer extends ContainerTool {
    public function register(): void {
        $this->register_ability(
            'hostinger-ai/elementor-containers-create',
            array(
                'label'               => __( 'Create Elementor Container', 'hostinger-ai-assistant' ),
                'description'         => 'Create an Elementor container (section) at the root of a page or inside a parent container, optionally with inner columns. Use when asked to add a new section or column layout. Needs `post_id` from `hostinger-ai/elementor-pages-search`, and `parent_id` from `hostinger-ai/elementor-pages-structure-get` when nesting.',
                'category'            => $this->category,
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array_merge(
                        $this->schema_post_id(),
                        $this->schema_parent_and_position(),
                        $this->schema_layout_settings(),
                        $this->schema_columns_simple()
                    ),
                    'required'   => array( 'post_id' ),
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
                        'idempotentHint'  => false,
                        'openWorldHint'   => false,
                    ),
                ),
            )
        );
    }

    public function execute( array $input ): array {
        $post_id       = (int) $input['post_id'];
        $parent_id     = $input['parent_id'] ?? null;
        $position      = $input['position'] ?? 'end';
        $sibling_id    = $input['sibling_id'] ?? null;
        $index         = isset( $input['index'] ) ? (int) $input['index'] : null;
        $layout        = $input['layout'] ?? 'flex';
        $direction     = $input['direction'] ?? 'row';
        $content_width = $input['content_width'] ?? 'boxed';
        $columns       = isset( $input['columns'] ) ? max( 1, (int) $input['columns'] ) : 1;
        $css_class     = $input['css_class'] ?? '';

        $result = $this->get_elementor_data( $post_id );
        if ( isset( $result['error_code'] ) ) {
            return $result;
        }

        $elementor_data = $result['data'];
        $new_container  = $this->make_container( $layout, $direction, $content_width, $css_class, $columns, ! empty( $parent_id ) );
        $insert_index   = null;
        $insert         = function ( array &$elements ) use ( $new_container, $position, $sibling_id, $index, &$insert_index ): ?array {
            $insert_index = $this->insert_into_list( $elements, $new_container, $position, $sibling_id, $index );

            return $insert_index === null
                ? $this->error( 'INSERT_FAILED', __( 'Could not insert the new container at requested position', 'hostinger-ai-assistant' ) )
                : null;
        };

        $error = empty( $parent_id )
            ? $insert( $elementor_data )
            : $this->update_element_in_tree(
                $elementor_data,
                $parent_id,
                'container',
                function ( &$parent_element ) use ( $insert ) {
                    if ( ! isset( $parent_element['elements'] ) || ! is_array( $parent_element['elements'] ) ) {
                        $parent_element['elements'] = array();
                    }

                    return $insert( $parent_element['elements'] );
                }
            );

        if ( $error !== null ) {
            return $error;
        }

        $save_result = $this->save_elementor_data( $post_id, $elementor_data );
        if ( ! $save_result['success'] ) {
            return $save_result;
        }

        return array(
            'success'         => true,
            'post_id'         => $post_id,
            'parent_id'       => $parent_id,
            'position'        => $position,
            'insert_index'    => $insert_index,
            'container_id'    => $new_container['id'],
            'created_columns' => $columns,
        );
    }
}
