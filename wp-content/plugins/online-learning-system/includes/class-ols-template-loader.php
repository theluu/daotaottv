<?php
/**
 * File: includes/class-ols-template-loader.php
 * Template loader for custom post types
 */

class OLS_Template_Loader {
    
    public function __construct() {
        add_filter('template_include', array($this, 'load_course_template'));
        add_filter('archive_template', array($this, 'load_archive_template'));
    }
    
    /**
     * Load single course template
     */
    public function load_course_template($template) {
        if (is_singular('ols_course')) {
            $plugin_template = OLS_PLUGIN_DIR . 'templates/single-course.php';
            
            // Check if theme has override
            $theme_template = get_stylesheet_directory() . '/online-learning/single-course.php';
            
            if (file_exists($theme_template)) {
                return $theme_template;
            } elseif (file_exists($plugin_template)) {
                return $plugin_template;
            }
        }
        
        return $template;
    }
    
    /**
     * Load archive template
     */
    public function load_archive_template($template) {
        if (is_post_type_archive('ols_course')) {
            $plugin_template = OLS_PLUGIN_DIR . 'templates/archive-course.php';
            
            // Check if theme has override
            $theme_template = get_stylesheet_directory() . '/online-learning/archive-course.php';
            
            if (file_exists($theme_template)) {
                return $theme_template;
            } elseif (file_exists($plugin_template)) {
                return $plugin_template;
            }
        }
        
        return $template;
    }
}

new OLS_Template_Loader();