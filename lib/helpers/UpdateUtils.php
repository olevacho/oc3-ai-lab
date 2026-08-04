<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_UpdateUtils')) {

    class OC3AiLab_UpdateUtils {

        public static function upgrade() {
            $current_db_version = get_option('oc3ailab_database_version', 0);
            if ($current_db_version < 2) {
                self::version2();
                update_option('oc3ailab_database_version', 2);
            }

            if ($current_db_version < 3) {
                self::version3();
                update_option('oc3ailab_database_version', 3);
            }

            if ($current_db_version < 4) {
                self::version4();
                update_option('oc3ailab_database_version', 4);
            }

            if ($current_db_version < 5) {
                self::version5();
                update_option('oc3ailab_database_version', 5);
            }
            if ($current_db_version < 6) {
                self::version6();
                update_option('oc3ailab_database_version', 6);
            }

            if ($current_db_version < 7) {
                self::version7();
                update_option('oc3ailab_config_pinecone_system_message', 'Answer the question based on the context below', 'oc3-ai-lab');
                update_option('oc3ailab_database_version', 7);
            }

            if ($current_db_version < 8) {
                self::version8();
                update_option('oc3ailab_database_version', 8);
            }

            if ($current_db_version < 9) {
                self::version9();
                update_option('oc3ailab_database_version', 9);
            }

            if ($current_db_version < 10) {
                update_option(OC3AILAB_PREFIX_LOW . 'use_markdown', 1);
                update_option('oc3ailab_database_version', 10);
            }

            if ($current_db_version < 11) {
                self::version11();
                update_option('oc3ailab_database_version', 11);
            }

            if ($current_db_version < 12) {
                self::version12();
                update_option('oc3ailab_database_version', 12);
            }
        }

        public static function version2() {
            global $wpdb;
            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            $charset_collate = $wpdb->get_charset_collate();

            $sql1 = 'CREATE TABLE IF NOT EXISTS `' . $wpdb->prefix . 'oc3ailab_settings_groups' . '` (
                `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `typeof_key` int(11) NOT NULL DEFAULT "1" COMMENT "1- image dall-e, 2 - prompt chatgpt"  ,
                `typeof_element` int(11) NOT NULL DEFAULT "1" COMMENT "1- selectbox, 2 - text, 3 - checkbox, 4 - radiogroup, 5 - textarea"  ,
                `group_key`  varchar(100)  ,
                `group_value`  varchar(100)  ,
                `gordering` int(11) NOT NULL DEFAULT "0"  ,
                `disabled`  SMALLINT NOT NULL DEFAULT "0"
                ) ENGINE = INNODB ' . $charset_collate;
            dbDelta($sql1);

            $sql2 = 'CREATE TABLE IF NOT EXISTS `' . $wpdb->prefix . 'oc3ailab_settings' . '` (
                `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `id_settings_key` int(11) NOT NULL DEFAULT "0"   ,
                `skey`  varchar(255)  ,
                `svalue`  varchar(255)  ,
                `sordering` int(11) NOT NULL DEFAULT "0"  ,
                `disabled`  SMALLINT NOT NULL DEFAULT "0"
                ) ENGINE = INNODB ' . $charset_collate;

            dbDelta($sql2);
            self::checkUpdateVersion2();
            update_option("oc3ailab_database_version", 2);
        }

        public static function getGroups() {

            global $wpdb;
            $groups = [];
            $records = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare("SELECT a.id, a.group_key, a.group_value FROM " . $wpdb->prefix . "oc3ailab_settings_groups as a "
                            . "  WHERE a.typeof_key = %d "
                            . " AND a.disabled = 0  ORDER BY a.id ", 1));

            foreach ($records as $rec) {
                $id = $rec->id;
                $group_value = $rec->group_value;
                $groups[$group_value] = $id;
            }
            return $groups;
        }

        public static function checkUpdateVersion2() {
            global $wpdb;
            $groups = [];
            $table_name = $wpdb->prefix . "oc3ailab_settings_groups";
            if ($wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare("SHOW TABLES LIKE  %s", $wpdb->esc_like($table_name))) == $table_name) {
                if ($wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                                "SELECT COUNT(*) FROM " . $wpdb->prefix . "oc3ailab_settings_groups") == 0) {
                    $groups = self::version2DataAddGroups();
                } else {
                    $groups = self::getGroups();
                }
            }

            $table_name = $wpdb->prefix . "oc3ailab_settings";
            if ($wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare("SHOW TABLES LIKE  %s", $wpdb->esc_like($table_name))) == $table_name) {
                if ($wpdb->get_var("SELECT COUNT(*) FROM " . $wpdb->prefix . "oc3ailab_settings") == 0) {
                    self::version2DataAddSettings($groups);
                }
            }
        }

        public static function version2DataAddGroups() {
            global $wpdb;
            $group_ids = [];

            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_settings_groups', array(
                'typeof_key' => 1,
                'typeof_element' => 1,
                'group_key' => 'oc3ailab_artist_opt',
                'group_value' => 'Artist',
                    ),
                    array('%d', '%d', '%s', '%s'));

            $group_ids['Artist'] = $wpdb->insert_id;

            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_settings_groups', array(
                'typeof_key' => 1,
                'typeof_element' => 1,
                'group_key' => 'oc3ailab_camera_opt',
                'group_value' => 'Camera',
                    ),
                    array('%d', '%d', '%s', '%s'));

            $group_ids['Camera'] = $wpdb->insert_id;

            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_settings_groups', array(
                'typeof_key' => 1,
                'typeof_element' => 1,
                'group_key' => 'oc3ailab_color_opt',
                'group_value' => 'Color',
                    ),
                    array('%d', '%d', '%s', '%s'));

            $group_ids['Color'] = $wpdb->insert_id;

            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_settings_groups', array(
                'typeof_key' => 1,
                'typeof_element' => 1,
                'group_key' => 'oc3ailab_composition_opt',
                'group_value' => 'Composition',
                    ),
                    array('%d', '%d', '%s', '%s'));

            $group_ids['Composition'] = $wpdb->insert_id;

            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_settings_groups', array(
                'typeof_key' => 1,
                'typeof_element' => 1,
                'group_key' => 'oc3ailab_lighting_opt',
                'group_value' => 'Lighting',
                    ),
                    array('%d', '%d', '%s', '%s'));

            $group_ids['Lighting'] = $wpdb->insert_id;

            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_settings_groups', array(
                'typeof_key' => 1,
                'typeof_element' => 1,
                'group_key' => 'oc3ailab_photography_opt',
                'group_value' => 'Photography',
                    ),
                    array('%d', '%d', '%s', '%s'));

            $group_ids['Photography'] = $wpdb->insert_id;

            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_settings_groups', array(
                'typeof_key' => 1,
                'typeof_element' => 1,
                'group_key' => 'oc3ailab_resolution_opt',
                'group_value' => 'Resolution',
                    ),
                    array('%d', '%d', '%s', '%s'));

            $group_ids['Resolution'] = $wpdb->insert_id;

            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_settings_groups', array(
                'typeof_key' => 1,
                'typeof_element' => 1,
                'group_key' => 'oc3ailab_size_opt',
                'group_value' => 'Size',
                    ),
                    array('%d', '%d', '%s', '%s'));

            $group_ids['Size'] = $wpdb->insert_id;

            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_settings_groups', array(
                'typeof_key' => 1,
                'typeof_element' => 1,
                'group_key' => 'oc3ailab_special-effects_opt',
                'group_value' => 'Special effects',
                    ),
                    array('%d', '%d', '%s', '%s'));

            $group_ids['Special effects'] = $wpdb->insert_id;

            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_settings_groups', array(
                'typeof_key' => 1,
                'typeof_element' => 1,
                'group_key' => 'oc3ailab_style_opt',
                'group_value' => 'Style',
                    ),
                    array('%d', '%d', '%s', '%s'));

            $group_ids['Style'] = $wpdb->insert_id;

            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_settings_groups', array(
                'typeof_key' => 1,
                'typeof_element' => 1,
                'group_key' => 'oc3ailab_models_opt',
                'group_value' => 'Models',
                    ),
                    array('%d', '%d', '%s', '%s'));

            $group_ids['Models'] = $wpdb->insert_id;

            return $group_ids;
        }

        public static function version2DataAddSettings($group_ids = []) {
            global $wpdb;

            ///insert data into oc3ailab_settings table


            $version2_settings = self::version2GetSettings();

            foreach ($group_ids as $gr_idx => $id_settings_key) {
                if (isset($version2_settings[$gr_idx])) {
                    $gr_settings = $version2_settings[$gr_idx];
                    foreach ($gr_settings as $set_key => $set_value) {
                        $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                                $wpdb->prefix . 'oc3ailab_settings', array(
                            'id_settings_key' => $id_settings_key,
                            'skey' => $set_key,
                            'svalue' => $set_value,
                                ),
                                array('%d', '%s', '%s'));
                    }
                }
            }
        }

        public static function version2GetSettings() {
            return array(
                'Artist' => array(
                    'Salvador Dalí' => 'Salvador Dalí',
                    'Leonardo da Vinci' => 'Leonardo da Vinci',
                    'Michelangelo' => 'Michelangelo',
                    'Albrecht Dürer' => 'Albrecht Dürer',
                    'Alfred Sisley' => 'Alfred Sisley',
                    'Andrea Mantegna' => 'Andrea Mantegna',
                    'Andy Warhol' => 'Andy Warhol',
                    'Amedeo Modigliani' => 'Amedeo Modigliani',
                    'Camille Pissarro' => 'Camille Pissarro',
                    'Caravaggio' => 'Caravaggio',
                    'Caspar David Friedrich' => 'Caspar David Friedrich',
                    'Cézanne' => 'Cézanne',
                    'Claude Monet' => 'Diego Velázquez',
                    'Eugène Delacroix' => 'Eugène Delacroix',
                    'Frida Kahlo' => 'Frida Kahlo',
                    'Gustav Klimt' => 'Gustav Klimt',
                    'Henri Matisse' => 'Henri Matisse',
                    'Henri de Toulouse-Lautrec' => 'Henri de Toulouse-Lautrec',
                    'Jackson Pollock' => 'Jackson Pollock',
                    'Jasper Johns' => 'Jasper Johns',
                    'Joan Miró' => 'Joan Miró',
                    'John Singer Sargent' => 'John Singer Sargent',
                    'Johannes Vermeer' => 'Johannes Vermeer',
                    'Mary Cassatt' => 'Mary Cassatt',
                    'M. C. Escher' => 'M. C. Escher',
                    'Paul Cézanne' => 'Paul Cézanne',
                    'Paul Gauguin' => 'Paul Gauguin',
                    'Paul Klee' => 'Paul Klee',
                    'Pierre-Auguste Renoir' => 'Pierre-Auguste Renoir',
                    'Pieter Bruegel the Elder' => 'Pieter Bruegel the Elder',
                    'Piet Mondrian' => 'Piet Mondrian',
                    'Pablo Picasso' => 'Pablo Picasso',
                    'Rembrandt' => 'Rembrandt',
                    'René Magritte' => 'René Magritte',
                    'Raphael' => 'Raphael',
                    'Sandro Botticelli' => 'Sandro Botticelli',
                    'Titian' => 'Titian',
                    'Theo van Gogh' => 'Theo van Gogh',
                    'Vincent van Gogh' => 'Vincent van Gogh',
                    'Vassily Kandinsky' => 'Vassily Kandinsky',
                    'Winslow Homer' => 'Winslow Homer',
                    'None' => 'None',
                ),
                'Style' => array(
                    'Surrealism' => 'Surrealism',
                    'Abstract' => 'Abstract',
                    'Abstract Expressionism' => 'Abstract Expressionism',
                    'Action painting' => 'Action painting',
                    'Art Brut' => 'Art Brut',
                    'Art Deco' => 'Art Deco',
                    'Art Nouveau' => 'Art Nouveau',
                    'Baroque' => 'Baroque',
                    'Byzantine' => 'Byzantine',
                    'Classical' => 'Classical',
                    'Color Field' => 'Color Field',
                    'Conceptual' => 'Conceptual',
                    'Cubism' => 'Cubism',
                    'Dada' => 'Dada',
                    'Expressionism' => 'Expressionism',
                    'Fauvism' => 'Fauvism',
                    'Figurative' => 'Figurative',
                    'Futurism' => 'Futurism',
                    'Gothic' => 'Gothic',
                    'Hard-edge painting' => 'Hard-edge painting',
                    'Hyperrealism' => 'Hyperrealism',
                    'Impressionism' => 'Impressionism',
                    'Japonisme' => 'Japonisme',
                    'Luminism' => 'Luminism',
                    'Lyrical Abstraction' => 'Lyrical Abstraction',
                    'Mannerism' => 'Mannerism',
                    'Minimalism' => 'Minimalism',
                    'Naive Art' => 'Naive Art',
                    'New Realism' => 'New Realism',
                    'Neo-expressionism' => 'Neo-expressionism',
                    'Neo-pop' => 'Neo-pop',
                    'Op Art' => 'Op Art',
                    'Opus Anglicanum' => 'Opus Anglicanum',
                    'Outsider Art' => 'Outsider Art',
                    'Pop Art' => 'Pop Art',
                    'Photorealism' => 'Photorealism',
                    'Pointillism' => 'Pointillism',
                    'Post-Impressionism' => 'Post-Impressionism',
                    'Realism' => 'Realism',
                    'Renaissance' => 'Renaissance',
                    'Rococo' => 'Rococo',
                    'Romanticism' => 'Romanticism',
                    'Street Art' => 'Street Art',
                    'Superflat' => 'Superflat',
                    'Symbolism' => 'Symbolism',
                    'Tenebrism' => 'Tenebrism',
                    'Ukiyo-e' => 'Ukiyo-e',
                    'Western Art' => 'Western Art',
                    'YBA' => 'YBA',
                    'None' => 'None',
                ),
                'Photography' => array(
                    'Portrait' => 'Portrait',
                    'Landscape' => 'Landscape',
                    'Abstract' => 'Abstract',
                    'Action' => 'Action',
                    'Aerial' => 'Aerial',
                    'Agricultural' => 'Agricultural',
                    'Animal' => 'Animal',
                    'Architectural' => 'Architectural',
                    'Architectural' => 'Architectural',
                    'Astrophotography' => 'Astrophotography',
                    'Bird photography' => 'Bird photography',
                    'Black and white' => 'Black and white',
                    'Candid' => 'Candid',
                    'Cityscape' => 'Cityscape',
                    'Close-up' => 'Close-up',
                    'Commercial' => 'Commercial',
                    'Conceptual' => 'Conceptual',
                    'Corporate' => 'Corporate',
                    'Documentary' => 'Documentary',
                    'Event' => 'Event',
                    'Family' => 'Family',
                    'Fashion' => 'Fashion',
                    'Fine art' => 'Fine art',
                    'Food' => 'Food',
                    'Food photography' => 'Food photography',
                    'Glamour' => 'Glamour',
                    'Industrial' => 'Industrial',
                    'Lifestyle' => 'Lifestyle',
                    'Macro' => 'Macro',
                    'Nature' => 'Nature',
                    'Night' => 'Night',
                    'Product' => 'Product',
                    'Sports' => 'Sports',
                    'Street' => 'Street',
                    'Travel' => 'Travel',
                    'Underwater' => 'Underwater',
                    'Wedding' => 'Wedding',
                    'Wildlife' => 'Wildlife',
                    'None' => 'None',
                ),
                'Lighting' => array(
                    'None' => 'None',
                    'Ambient' => 'Ambient',
                    'Artificial light' => 'Artificial light',
                    'Backlight' => 'Backlight',
                    'Black light' => 'Black light',
                    'Black light' => 'Black light',
                    'Candle light' => 'Candle light',
                    'Chiaroscuro' => 'Chiaroscuro',
                    'Cloudy' => 'Cloudy',
                    'Cloudy' => 'Cloudy',
                    'Continuous light' => 'Continuous light',
                    'Contre-jour' => 'Contre-jour',
                    'Direct light' => 'Direct light',
                    'Direct sunlight' => 'Direct sunlight',
                    'Diffused light' => 'Diffused light',
                    'Firelight' => 'Firelight',
                    'Flash' => 'Flash',
                    'Flat light' => 'Flat light',
                    'Fluorescent' => 'Fluorescent',
                    'Fog' => 'Fog',
                    'Front light' => 'Front light',
                    'Golden hour' => 'Golden hour',
                    'Hard light' => 'Hard light',
                    'Hazy sunlight' => 'Hazy sunlight',
                    'High key' => 'High key',
                    'Incandescent' => 'Incandescent',
                    'Key light' => 'Key light',
                    'LED' => 'LED',
                    'Low key' => 'Low key',
                    'Moonlight' => 'Moonlight',
                    'Natural light' => 'Natural light',
                    'Neon' => 'Neon',
                    'Open shade' => 'Open shade',
                    'Overcast' => 'Overcast',
                    'Paramount' => 'Paramount',
                    'Party lights' => 'Party lights',
                    'Photoflood' => 'Photoflood',
                    'Quarter light' => 'Quarter light',
                    'Reflected light' => 'Reflected light',
                    'Reflected light' => 'Reflected light',
                    'Shaded' => 'Shaded',
                    'Shaded light' => 'Shaded light',
                    'Silhouette' => 'Silhouette',
                    'Silhouette' => 'Silhouette',
                    'Silhouette' => 'Silhouette',
                    'Softbox' => 'Softbox',
                    'Soft light' => 'Soft light',
                    'Split lighting' => 'Split lighting',
                    'Stage lighting' => 'Stage lighting',
                    'Studio light' => 'Studio light',
                    'Sunburst' => 'Sunburst',
                    'Tungsten' => 'Tungsten',
                    'Umbrella lighting' => 'Umbrella lighting',
                    'Underexposed' => 'Underexposed',
                    'Venetian blinds' => 'Venetian blinds',
                    'Warm light' => 'Warm light',
                    'White balance' => 'White balance',
                ),
                'Camera' => array(
                    'None' => 'None',
                    'Aperture' => 'Aperture',
                    'Active D-Lighting' => 'Active D-Lighting',
                    'Auto Exposure Bracketing' => 'Auto Exposure Bracketing',
                    'Auto Focus Mode' => 'Auto Focus Mode',
                    'Auto Focus Point' => 'Auto Focus Point',
                    'Auto Lighting Optimizer' => 'Auto Lighting Optimizer',
                    'Auto Rotate' => 'Auto Rotate',
                    'Aspect Ratio' => 'Aspect Ratio',
                    'Audio Recording' => 'Audio Recording',
                    'Auto ISO' => 'Auto ISO',
                    'Chromatic Aberration Correction' => 'Chromatic Aberration Correction',
                    'Color Space' => 'Color Space',
                    'Continuous Shooting' => 'Continuous Shooting',
                    'Distortion Correction' => 'Distortion Correction',
                    'Drive Mode' => 'Drive Mode',
                    'Dynamic Range' => 'Dynamic Range',
                    'Exposure Compensation' => 'Exposure Compensation',
                    'Flash Mode' => 'Flash Mode',
                    'Focus Mode' => 'Focus Mode',
                    'Focus Peaking' => 'Focus Peaking',
                    'Frame Rate' => 'Frame Rate',
                    'GPS' => 'GPS',
                    'Grid Overlay' => 'Grid Overlay',
                    'High Dynamic Range' => 'High Dynamic Range',
                    'Highlight Tone Priority' => 'Highlight Tone Priority',
                    'Image Format' => 'Image Format',
                    'Image Stabilization' => 'Image Stabilization',
                    'Interval Timer Shooting' => 'Interval Timer Shooting',
                    'ISO' => 'ISO',
                    'ISO Auto Setting' => 'ISO Auto Setting',
                    'Lens Correction' => 'Lens Correction',
                    'Live View' => 'Live View',
                    'Long Exposure Noise Reduction' => 'Long Exposure Noise Reduction',
                    'Manual Focus' => 'Manual Focus',
                    'Metering Mode' => 'Metering Mode',
                    'Movie Mode' => 'Movie Mode',
                    'Movie Quality' => 'Movie Quality',
                    'Noise Reduction' => 'Noise Reduction',
                    'Picture Control' => 'Picture Control',
                    'Picture Style' => 'Picture Style',
                    'Quality' => 'Quality',
                    'Self-Timer' => 'Self-Timer',
                    'Shutter Speed' => 'Shutter Speed',
                    'Time-lapse Interval' => 'Time-lapse Interval',
                    'Time-lapse Recording' => 'Time-lapse Recording',
                    'Virtual Horizon' => 'Virtual Horizon',
                    'Video Format' => 'Video Format',
                    'White Balance' => 'White Balance',
                    'Zebra Stripes' => 'Zebra Stripes',
                ),
                'Composition' => array(
                    'None' => 'None',
                    'Rule of Thirds' => 'Rule of Thirds',
                    'Asymmetrical' => 'Asymmetrical',
                    'Balance' => 'Balance',
                    'Centered' => 'Centered',
                    'Close-up' => 'Close-up',
                    'Color blocking' => 'Color blocking',
                    'Contrast' => 'Contrast',
                    'Cropping' => 'Cropping',
                    'Diagonal' => 'Diagonal',
                    'Documentary' => 'Documentary',
                    'Environmental Portrait' => 'Environmental Portrait',
                    'Fill the Frame' => 'Fill the Frame',
                    'Framing' => 'Framing',
                    'Golden Ratio' => 'Golden Ratio',
                    'High Angle' => 'High Angle',
                    'Leading Lines' => 'Leading Lines',
                    'Long Exposure' => 'Long Exposure',
                    'Low Angle' => 'Low Angle',
                    'Macro' => 'Macro',
                    'Minimalism' => 'Minimalism',
                    'Negative Space' => 'Negative Space',
                    'Panning' => 'Panning',
                    'Patterns' => 'Patterns',
                    'Photojournalism' => 'Photojournalism',
                    'Point of View' => 'Point of View',
                    'Portrait' => 'Portrait',
                    'Reflections' => 'Reflections',
                    'Saturation' => 'Saturation',
                    'Scale' => 'Scale',
                    'Selective Focus' => 'Selective Focus',
                    'Shallow Depth of Field' => 'Shallow Depth of Field',
                    'Silhouette' => 'Silhouette',
                    'Simplicity' => 'Simplicity',
                    'Snapshot' => 'Snapshot',
                    'Street Photography' => 'Street Photography',
                    'Symmetry' => 'Symmetry',
                    'Telephoto' => 'Telephoto',
                    'Texture' => 'Texture',
                    'Tilt-Shift' => 'Tilt-Shift',
                    'Time-lapse' => 'Time-lapse',
                    'Tracking Shot' => 'Tracking Shot',
                    'Travel' => 'Travel',
                    'Triptych' => 'Triptych',
                    'Ultra-wide' => 'Ultra-wide',
                    'Vanishing Point' => 'Vanishing Point',
                    'Viewpoint' => 'Viewpoint',
                    'Vintage' => 'Vintage',
                    'Wide Angle' => 'Wide Angle',
                    'Zoom Blur' => 'Zoom Blur',
                    'Zoom In/Zoom Out' => 'Zoom In/Zoom Out',
                ),
                'Resolution' => array(
                    '4K (3840x2160)' => '4K (3840x2160)',
                    '1080p (1920x1080)' => '1080p (1920x1080)',
                    '720p (1280x720)' => '720p (1280x720)',
                    '480p (854x480)' => '480p (854x480)',
                    '2K (2560x1440)' => '2K (2560x1440)',
                    '1080i (1920x1080)' => '1080i (1920x1080)',
                    '720i (1280x720)' => '720i (1280x720)',
                    'None' => 'None',
                ),
                'Color' => array(
                    'RGB' => 'RGB',
                    'CMYK' => 'CMYK',
                    'Grayscale' => 'Grayscale',
                    'HEX' => 'HEX',
                    'CMY' => 'CMY',
                    'HSL' => 'HSL',
                    'HSV' => 'HSV',
                    'LAB' => 'LAB',
                    'LCH' => 'LCH',
                    'LUV' => 'LUV',
                    'XYZ' => 'XYZ',
                    'YUV' => 'YUV',
                    'YIQ' => 'YIQ',
                    'YCbCr' => 'YCbCr',
                    'YPbPr' => 'YPbPr',
                    'YDbDr' => 'YDbDr',
                    'YCoCg' => 'YCoCg',
                    'YCgCo' => 'YCgCo',
                    'YCC' => 'YCC',
                    'None' => 'None',
                ),
                'Special effects' => array(
                    'None' => 'None',
                    'Cinemagraph' => 'Cinemagraph',
                    '3D' => '3D',
                    'Add Noise' => 'Add Noise',
                    'Black and White' => 'Black and White',
                    'Blur' => 'Blur',
                    'Bokeh' => 'Bokeh',
                    'Brightness and Contrast' => 'Brightness and Contrast',
                    'Camera Shake' => 'Camera Shake',
                    'Clarity' => 'Clarity',
                    'Color Balance' => 'Color Balance',
                    'Color Pop' => 'Color Pop',
                    'Color Temperature' => 'Color Temperature',
                    'Cross Processing' => 'Cross Processing',
                    'Crop and Rotate' => 'Crop and Rotate',
                    'Dehaze' => 'Dehaze',
                    'Denoise' => 'Denoise',
                    'Diffuse Glow' => 'Diffuse Glow',
                    'Displace' => 'Displace',
                    'Distort' => 'Distort',
                    'Double exposure' => 'Double exposure',
                    'Duotone' => 'Duotone',
                    'Edge Detection' => 'Edge Detection',
                    'Emboss' => 'Emboss',
                    'Exposure' => 'Exposure',
                    'Fish Eye' => 'Fish Eye',
                    'Flare' => 'Flare',
                    'Flip' => 'Flip',
                    'Fractalius' => 'Fractalius',
                    'Glowing Edges' => 'Glowing Edges',
                    'Gradient Map' => 'Gradient Map',
                    'Grayscale' => 'Grayscale',
                    'Halftone' => 'Halftone',
                    'HDR' => 'HDR',
                    'HDR Look' => 'HDR Look',
                    'High Pass' => 'High Pass',
                    'Hue and Saturation' => 'Hue and Saturation',
                    'Impressionist' => 'Impressionist',
                    'Infrared' => 'Infrared',
                    'Invert' => 'Invert',
                    'Lens Correction' => 'Lens Correction',
                    'Lens flare' => 'Lens flare',
                    'Lomo Effect' => 'Lomo Effect',
                    'Motion Blur' => 'Motion Blur',
                    'Night Vision' => 'Night Vision',
                    'Oil Painting' => 'Oil Painting',
                    'Old Photo' => 'Old Photo',
                    'Orton Effect' => 'Orton Effect',
                    'Panorama' => 'Panorama',
                    'Pinch' => 'Pinch',
                    'Pixelate' => 'Pixelate',
                    'Polar Coordinates' => 'Polar Coordinates',
                    'Posterize' => 'Posterize',
                    'Radial Blur' => 'Radial Blur',
                    'Rain' => 'Rain',
                    'Reflect' => 'Reflect',
                    'Ripple' => 'Ripple',
                    'Sharpen' => 'Sharpen',
                    'Slow motion' => 'Slow motion',
                    'Stop-motion' => 'Stop-motion',
                    'Solarize' => 'Solarize',
                    'Starburst' => 'Starburst',
                    'Sunburst' => 'Sunburst',
                    'Timelapse' => 'Timelapse',
                    'Tilt-shift' => 'Tilt-shift',
                    'Vignette' => 'Vignette',
                    'Zoom blur' => 'Zoom blur',
                ),
                'Size' => array(
                    '256x256' => '256x256',
                    '512x512' => '512x512',
                    '1024x1024' => '1024x1024',
                ),
                'Models' => array(
                    'dall-e-3' => 'dall-e-3',
                    'dall-e-2' => 'dall-e-2',
                ),
            );
        }

        public static function getSettingsGroupsKeys() {
            return array(
                'oc3ailab_artist_opt',
                'oc3ailab_camera_opt',
                'oc3ailab_color_opt',
                'oc3ailab_composition_opt',
                'oc3ailab_lighting_opt',
                'oc3ailab_models_opt',
                'oc3ailab_photography_opt',
                'oc3ailab_resolution_opt',
                'oc3ailab_size_opt',
                'oc3ailab_special-effects_opt',
                'oc3ailab_style_opt'
            );
        }

        public static function version3() {
            global $wpdb;
            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            $charset_collate = $wpdb->get_charset_collate();

            $sql1 = 'CREATE TABLE IF NOT EXISTS `' . $wpdb->prefix . 'oc3ailab_chatbots' . '` (
                `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `id_author` int(11) NOT NULL DEFAULT "0"  ,
                `type_of_chatbot` int(11) NOT NULL DEFAULT "1"  ,
                `hash_code`  varchar(100)  NOT NULL DEFAULT "",
                `bot_options`  text DEFAULT NULL ,
                `comment`  text  DEFAULT NULL,
                `datetimecreated`  varchar(50) NOT NULL DEFAULT "" ,
                `disabled`  SMALLINT NOT NULL DEFAULT "0"
                ) ENGINE = INNODB ' . $charset_collate;
            dbDelta($sql1);

            $sql2 = 'CREATE TABLE IF NOT EXISTS `' . $wpdb->prefix . 'oc3ailab_chats_log' . '` (
                `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `id_user` int(11) NOT NULL DEFAULT "0"   ,
                `id_bot` int(11) NOT NULL DEFAULT "0"   ,
                `question` text  DEFAULT NULL  ,
                `answer`  text  DEFAULT NULL  ,
                `model` varchar(100)  NOT NULL DEFAULT ""  ,
                `ipaddress` varchar(200)  NOT NULL DEFAULT ""  ,
                `comments` varchar(255)  NOT NULL DEFAULT ""  ,
                `disabled`  SMALLINT NOT NULL DEFAULT "0"
                ) ENGINE = INNODB ' . $charset_collate;

            dbDelta($sql2);
            self::checkUpdateVersion3();

            update_option("oc3ailab_database_version", 3);
        }

        public static function version4() {
            global $wpdb;
            $table_name = $wpdb->prefix . "oc3ailab_chatbots";
            if ($wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare("SHOW TABLES LIKE  %s", $wpdb->esc_like($table_name))) == $table_name) {
                if ($wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                                "SELECT COUNT(*) FROM " . $wpdb->prefix . "oc3ailab_chatbots") == 0) {
                    $wpdb->update(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prefix . 'oc3ailab_chatbots',
                            array(
                                'type_of_chatbot' => 2),
                            array('hash_code' => 'assistant'),
                            array('%d'),
                            array('%s'));
                }
            }

            $table_name2 = $wpdb->prefix . "oc3ailab_chats_log";
            if ($wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare("SHOW TABLES LIKE  %s", $wpdb->esc_like($table_name2))) == $table_name2) {
                if ($wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                                "SELECT COUNT(*) FROM " . $wpdb->prefix . "oc3ailab_chats_log") == 0) {
                    $wpdb->query(
                            "ALTER TABLE `" . $wpdb->prefix . "oc3ailab_chats_log` "
                            . "ADD `parent_id` int(11) DEFAULT 0,  "
                            . "ADD `correct_answer`  text  DEFAULT NULL,  "
                            . "ADD `rated` int(11) NOT NULL DEFAULT 0    "
                            . ";"
                    );
                }
            }
        }

        public static function checkUpdateVersion3() {
            global $wpdb;
            $table_name = $wpdb->prefix . "oc3ailab_chatbots";
            if ($wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare("SHOW TABLES LIKE  %s", $wpdb->esc_like($table_name))) == $table_name) {
                if ($wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                                "SELECT COUNT(*) FROM " . $wpdb->prefix . "oc3ailab_chatbots") == 0) {
                    self::version3DataAddBots();
                }
            }
        }

        public static function version3DataAddBots() {
            global $wpdb;
            $today = time();
            $default_option = [
                'background_color' => '#ffffff',
                'header_text_color' => '#ffffff',
                'color' => '#ffefea',
                'header_color' => '#0C476E',
                'send_button_color' => '#0E5381',
                'send_button_text_color' => 'ffffff',
                'position' => 'right',
                'icon_position' => 'bottom-right',
                'chat_icon_size' => 70,
                'chat_width' => 25,
                'chat_width_metrics' => '%',
                'chat_height' => 55,
                'chat_height_metrics' => '%',
                'greeting_message' => 0,
                'greeting_message_text' => 'Hello! I am an AI Assistant. How can I help you?',
                'message_placeholder' => 'Ctrl+Enter to send request',
                'chatbot_name' => 'GPT Assistant',
                'compliance_text' => '',
                'chat_temperature' => 0.8,
                'chat_model' => 'gpt-3.5-turbo-16k',
                'chat_top_p' => 1,
                'max_tokens' => 2048,
                'frequency_penalty' => 0,
                'presence_penalty' => 0,
                'context' => '',
                'language' => 'english',
                'message_font_size' => 16,
                'message_margin' => 7,
                'message_border_radius' => 10,
                'chatbot_border_radius' => 10,
                'message_bg_color' => '#1476B8',
                'message_text_color' => '#ffffff',
                'response_bg_color' => '#5AB2ED',
                'response_text_color' => '#000000',
                'response_icons_color' => '#000',
                'access_for_guests' => 1,
                'chatbot_picture_url' => '',
                'send_button_text' => 'Send',
                'clear_button_text' => 'Clear'
            ];

            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_chatbots', array(
                'hash_code' => 'default',
                'datetimecreated' => $today,
                'bot_options' => wp_json_encode($default_option)
                    ),
                    array('%s', '%s', '%s'));

            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_chatbots', array(
                'hash_code' => 'assistant',
                'datetimecreated' => $today,
                    ),
                    array('%s', '%s'));
        }

        public static function version5() {
            global $wpdb;
            $table_name = $wpdb->prefix . "oc3ailab_chatbots";
            if ($wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare("SHOW TABLES LIKE  %s", $wpdb->esc_like($table_name))) == $table_name) {
                $wpdb->update(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                        $wpdb->prefix . 'oc3ailab_chatbots',
                        array(
                            'type_of_chatbot' => 2),
                        array('hash_code' => 'assistant'),
                        array('%d'),
                        array('%s'));
            }
        }

        public static function version6() {

            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            global $wpdb;
            $table_name = $wpdb->prefix . "oc3ailab_chats_log";

            $wpdb->query(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    "DROP TABLE IF EXISTS " . $wpdb->prefix . "oc3ailab_chats_log");
            $charset_collate = $wpdb->get_charset_collate();
            $sql2 = 'CREATE TABLE IF NOT EXISTS `' . $wpdb->prefix . 'oc3ailab_messages_log' . '` (
                `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `id_user` int(11) NOT NULL DEFAULT "0"   ,
                `typeof_message` int(11) NOT NULL DEFAULT "1"   ,
                `id_assistant` int(11) NOT NULL DEFAULT "0"   ,
                `messages` text  DEFAULT NULL  ,
                `parameters`  text  DEFAULT NULL  ,
                `ipaddress` varchar(200)  NOT NULL DEFAULT ""  ,
                `chat_id` varchar(50)  NOT NULL DEFAULT ""  ,
                `comments` varchar(255)  NOT NULL DEFAULT ""  ,
                `created` varchar(50)  NOT NULL DEFAULT ""  ,
                `updated` varchar(50)  NOT NULL DEFAULT ""  ,
                `selected`  SMALLINT NOT NULL DEFAULT "0"
                ) ENGINE = INNODB ' . $charset_collate;

            dbDelta($sql2);
        }

        public static function version7() {

            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            global $wpdb;

            $table_name = $wpdb->prefix . "oc3sengine_chunks";
            if ($wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare("SHOW TABLES LIKE  %s", $wpdb->esc_like($table_name))) == $table_name) {
                return true;
            }

            $charset_collate = $wpdb->get_charset_collate();
            $sql1 = 'CREATE TABLE IF NOT EXISTS `' . $wpdb->prefix . 'oc3sengine_chunks' . '` (
                `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `typeof_chunk` int(11) NOT NULL DEFAULT "1"   ,
                `title`  varchar(500) NOT NULL DEFAULT "" ,
                `id_sourcepost` int(11) NOT NULL DEFAULT "0"  ,
                `embedded_result` int(11) NOT NULL DEFAULT "0" ,
                `database`  varchar(100) NOT NULL DEFAULT "" ,
                `project`  varchar(100) NOT NULL DEFAULT "" ,
                `dbindex`  varchar(200) NOT NULL DEFAULT "" ,
                `dbnamespace`  varchar(100) NOT NULL DEFAULT "" ,
                `embedding_ai`  varchar(100) NOT NULL DEFAULT "" ,
                `embedding_model`  varchar(100) NOT NULL DEFAULT "" ,
                `embedding_cost`  varchar(50) NOT NULL DEFAULT "" ,
                `embedding_tokens`  varchar(50) NOT NULL DEFAULT "" ,
                `addinfo`  varchar(500) NOT NULL DEFAULT "" ,
                `dateupdated`  varchar(50) NOT NULL DEFAULT "" ,
                `chunk_content`  text DEFAULT NULL ,
                `isdel`  SMALLINT NOT NULL DEFAULT "0"
                ) ENGINE = INNODB ' . $charset_collate;
            dbDelta($sql1);
        }

        public static function version8() {

            global $wpdb;
            $table_name2 = $wpdb->prefix . "oc3sengine_chunks";
            if ($wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare("SHOW TABLES LIKE  %s", $wpdb->esc_like($table_name2))) == $table_name2) {
                $wpdb->query(
                        "ALTER TABLE `" . $wpdb->prefix . "oc3sengine_chunks` "
                        . "ADD `hash_code` varchar(100) DEFAULT ''"
                        . ";"
                );
            }
        }

        public static function version9() {

            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            global $wpdb;

            $charset_collate = $wpdb->get_charset_collate();
            $sql2 = 'CREATE TABLE IF NOT EXISTS `' . $wpdb->prefix . 'oc3ailab_debug_log' . '` (
                `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `id_user` int(11) NOT NULL DEFAULT "0"   ,
                `typeof_message` int(11) NOT NULL DEFAULT "1"   ,
                `id_actor` int(11) NOT NULL DEFAULT "0"   ,
                `messages` text  DEFAULT NULL  ,
                `sourcetable`  varchar(200)   NOT NULL DEFAULT "" ,
                `ipaddress` varchar(200)  NOT NULL DEFAULT ""  ,
                `event_id` varchar(50)  NOT NULL DEFAULT ""  ,
                `comments` varchar(500)  NOT NULL DEFAULT ""  ,
                `created` varchar(50)  NOT NULL DEFAULT ""  ,
                `updated` varchar(50)  NOT NULL DEFAULT ""  ,
                `selected`  SMALLINT NOT NULL DEFAULT "0"
                ) ENGINE = INNODB ' . $charset_collate;

            dbDelta($sql2);
        }

        public static function version11() {
            self::create_usage_table();
            update_option('oc3ailab_database_version', 11);
            self::ensure_usage_indexes();
        }

        private static function create_usage_table() {
            global $wpdb;
            $table = $wpdb->prefix . 'oc3ailab_usage';
            $charset_collate = $wpdb->get_charset_collate();
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';

            // Base table only: columns + PK (no secondary keys yet)
            $sql = "CREATE TABLE  IF NOT EXISTS  {$table} (
		    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		    type_of_resource SMALLINT(5) UNSIGNED NOT NULL DEFAULT 1,
		    id_resource VARCHAR(191) NOT NULL,
		    id_user BIGINT(20) UNSIGNED NOT NULL,
		    resource_session_id VARCHAR(191) NOT NULL DEFAULT '',
		    model VARCHAR(191) NOT NULL DEFAULT '',
		    date_updated DATE DEFAULT NULL,
		    time_updated INT(10) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'seconds within date',
		    input_tokens BIGINT(20) UNSIGNED DEFAULT NULL,
		    output_tokens BIGINT(20) UNSIGNED DEFAULT NULL,
		    details LONGTEXT,
		    PRIMARY KEY (id)
		) ENGINE=InnoDB ROW_FORMAT=DYNAMIC {$charset_collate};";

            $wpdb->suppress_errors(false);
            dbDelta($sql);

            if (!empty($wpdb->last_error)) {
                //error_log('[oc3ailab] CREATE TABLE error: ' . $wpdb->last_error);
            }
        }

        private static function ensure_usage_indexes() {
            global $wpdb;
            $table = $wpdb->prefix . 'oc3ailab_usage';

            // Desired indexes as arrays of [col, optional_prefix]
            // We’ll try full columns first; on failure we retry with prefixes that are 1000-byte safe.
            $wanted = [
                'type_resource_user' => [
                    ['type_of_resource', null],
                    ['id_resource', null], // may get prefixed if key-too-long
                    ['id_user', null],
                    ['model', null], // may get prefixed if key-too-long
                ],
                'type_resource_user_session' => [
                    ['type_of_resource', null],
                    ['id_resource', null], // prefixed fallback
                    ['id_user', null],
                    ['resource_session_id', null], // prefixed fallback
                ],
                'type_resource_user_date' => [
                    ['type_of_resource', null],
                    ['id_resource', null], // prefixed fallback
                    ['id_user', null],
                    ['model', null], // prefixed fallback
                    ['date_updated', null],
                ],
            ];

            foreach ($wanted as $indexName => $cols) {
                self::maybe_add_index($table, $indexName, $cols);
            }
        }

        private static function usage_index_exists($indexName) {
            global $wpdb;
            return (bool) $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare("SHOW INDEX FROM {$wpdb->prefix}oc3ailab_usage WHERE Key_name = %s", $indexName)
                    );
        }

        /**
         * Backtick-quote a MySQL identifier after strict validation.
         */
        private static function quote_ident(string $name): string {
            // allow only letters, numbers, underscore, and $
            if (!preg_match('/^[A-Za-z0-9_\$]+$/', $name)) {
                throw new InvalidArgumentException("Invalid identifier");
            }
            return '`' . $name . '`';
        }

        /**
         * Add an INDEX with optional prefix lengths (for text columns).
         * $colsSpec is an array of [columnName, prefixLen|null]
         */
        private static function try_add_index($table, $indexName, $colsSpec) {
            global $wpdb;

            // optional: hard whitelist of columns that exist in this table
            static $allowed_cols = [
                'type_of_resource', 'id_resource', 'id_user',
                'resource_session_id', 'model', 'date_updated'
            ];

            $parts = [];
            foreach ($colsSpec as [$col, $prefix]) {
                if (!in_array($col, $allowed_cols, true)) {
                    throw new InvalidArgumentException("Unknown column for index");
                }
                $colSql = self::quote_ident($col) . ($prefix ? '(' . (int) $prefix . ')' : '');
                $parts[] = $colSql;
            }

            $tableSql = self::quote_ident($table);
            $indexSql = self::quote_ident($indexName);
            $colsSql = implode(', ', $parts);
            $sql = "ALTER TABLE {$tableSql} ADD INDEX {$indexSql} ({$colsSql})";

            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Identifiers cannot be parameterized; validated & quoted above.
            $wpdb->query($sql);

            return empty($wpdb->last_error);
        }

        private static function maybe_add_index($table, $indexName, $cols) {

            global $wpdb;
            if (self::usage_index_exists($indexName))
                return;

            $wpdb->suppress_errors(false);

            // 1) Try full-length first.
            if (self::try_add_index($table, $indexName, $cols))
                return;

            $err1 = $wpdb->last_error;
            // 2) If key-too-long (or anything else), retry with safe prefixes for text columns under utf8mb4.
            //    Rule: keep total <= 1000 bytes on older hosts. Use conservative (120, 60) prefixes.
            $bytesPerChar = (stripos($wpdb->charset, 'utf8mb4') !== false) ? 4 : 3;

            $prefixed = [];
            foreach ($cols as [$col, $prefix]) {
                if ($prefix !== null) { // user-forced prefix (not used above, but kept flexible)
                    $prefixed[] = [$col, $prefix];
                    continue;
                }
                // Heuristic: prefix VARCHAR/TEXT-like columns, not numeric/date types.
                // Ask MySQL about the column type:
                $type = $wpdb->get_var($wpdb->prepare(
                                "SELECT DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s AND COLUMN_NAME = %s",
                                $table, $col
                        ));
                $is_texty = in_array(strtolower((string) $type), ['varchar', 'text', 'mediumtext', 'longtext', 'tinytext']);

                if ($is_texty) {
                    // conservative default prefixes for composites under legacy 1000-byte limit
                    // 120 chars ≈ 480 bytes on utf8mb4
                    $prefixed[] = [$col, 120];
                } else {
                    $prefixed[] = [$col, null];
                }
            }

            // Refine: if multiple text columns, make the later ones smaller (e.g., 60)
            $textIdx = 0;
            foreach ($prefixed as $i => [$col, $prefix]) {
                if ($prefix) {
                    $prefixed[$i][1] = ($textIdx === 0) ? 120 : 60; // first text col 120, next ones 60
                    $textIdx++;
                }
            }

            // Try again with prefixes
            $wpdb->last_error = '';
            if (self::try_add_index($table, $indexName, $prefixed)) {
                return;
            }

            /* error_log(sprintf(
              '[oc3ailab] Failed to add index %s to %s. First error: %s ; Prefixed attempt error: %s ; Attempted spec: %s',
              $indexName, $table, $err1, $wpdb->last_error, json_encode($prefixed)
              )); */
        }

        public static function version12() {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            global $wpdb;

            $table = $wpdb->prefix . 'oc3ailab_tasks';
            $charset_collate = $wpdb->get_charset_collate();

            $sql = "CREATE TABLE $table (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                run_id VARCHAR(50) NOT NULL DEFAULT '',
                title VARCHAR(100) NOT NULL DEFAULT '',
                post_id bigint(20) unsigned DEFAULT NULL,
                agent_id  int(11) DEFAULT 0,
                agent_class varchar(191) DEFAULT NULL,
                status varchar(20) NOT NULL DEFAULT 'queued',
                progress varchar(100) DEFAULT 'queued',
                step_index int(11) DEFAULT 0,
                step_plan longtext DEFAULT NULL,
                tool_calls longtext DEFAULT NULL,
                result longtext DEFAULT NULL,
                result_path varchar(255) NOT NULL DEFAULT '',
                error longtext DEFAULT NULL,
                created_at datetime DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime DEFAULT CURRENT_TIMESTAMP,
                id_user bigint(20) unsigned NOT NULL DEFAULT 0,
                accepted_agreement smallint NOT NULL DEFAULT 0,
                chat_bot_id int(11) NOT NULL DEFAULT 0,
                chat_id varchar(50) NOT NULL DEFAULT '',
                provider varchar(100) NOT NULL DEFAULT '',
                view varchar(100) NOT NULL DEFAULT '',
                in_queue tinyint(1) NOT NULL DEFAULT 1,
                agent_options longtext DEFAULT NULL,
                agent_label varchar(100) NOT NULL DEFAULT '',
                trigger_log_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
                trigger_type VARCHAR(50) NOT NULL DEFAULT '' ,
                trigger_ref VARCHAR(191) NOT NULL DEFAULT '',
                trigger_object_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY  (id),
                KEY user_agent (id_user, agent_class(50)),
                KEY queue_pick (in_queue, status, updated_at)
            ) $charset_collate;";

            dbDelta($sql);

            // Debug helper: if the table isn't created, we'll see why.
            if ($wpdb->last_error) {
                //error_log('oc3ailab_tasks dbDelta error: ' . $wpdb->last_error);
                return;
            }
            
            
            //+++++++++++++
            self::upgrade_debug_log_for_messages();

            //++++++++++++
            if (!self::index_exists($table, 'run_lookup')) {
                self::safe_alter(
                        "ALTER TABLE {$table} ADD KEY run_lookup (run_id)",
                        'Add run_lookup index'
                );
            }
            
            // Optionally verify table exists before inserts
            $exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table));
            if ($exists !== $table) {
                //error_log('oc3ailab_tasks table not found after dbDelta');
                return;
            }

            

            $wpdb->insert(
                    /* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_tasks',
                    array(
                        'post_id' => 0,
                        'agent_class' => 'Oc3ailab_SeoCompareUrlsAgent',
                        'status' => 'queued',
                        'progress' => 'queued',
                        'step_index' => 0,
                        'step_plan' => wp_json_encode(array('fetch_url1', 'fetch_url2', 'compare_seo')),
                        'tool_calls' => null,
                        'result' => null,
                        'error' => null,
                        'id_user' => 0,
                        'accepted_agreement' => 1,
                        'chat_bot_id' => 0,
                        'chat_id' => '',
                        'provider' => 'openaichatcompletions',
                        'view' => 'default',
                        'in_queue' => 0,
                        'agent_options' => wp_json_encode(array(
                            'model' => 'gpt-4o',
                            'timeout' => 100,
                        )),
                        'agent_label' => esc_html__('SEO Compare URLs', 'oc3-ai-lab'),
                    ),
                    array(
                        '%d',
                        '%s',
                        '%s',
                        '%s',
                        '%d',
                        '%s',
                        '%s',
                        '%s',
                        '%s',
                        '%d',
                        '%d',
                        '%d',
                        '%s',
                        '%s',
                        '%s',
                        '%d',
                        '%s',
                        '%s',
                    )
            );

            $wpdb->insert(
                    /* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_tasks',
                    array(
                        'post_id' => 0,
                        'agent_class' => 'Oc3ailab_SeoComparePostUrlAgent',
                        'status' => 'queued',
                        'progress' => 'queued',
                        'step_index' => 0,
                        'step_plan' => wp_json_encode(array('fetch_url', 'compare_seo')),
                        'tool_calls' => null,
                        'result' => null,
                        'error' => null,
                        'id_user' => 0,
                        'accepted_agreement' => 1,
                        'chat_bot_id' => 0,
                        'chat_id' => '',
                        'provider' => 'openaichatcompletions',
                        'view' => 'default',
                        'in_queue' => 0,
                        'agent_options' => wp_json_encode(array(
                            'model' => 'gpt-4o',
                            'timeout' => 100,
                        )),
                        'agent_label' => esc_html__('SEO Compare (Post vs URL)', 'oc3-ai-lab'),
                    ),
                    array(
                        '%d', // post_id
                        '%s', // agent_class
                        '%s', // status
                        '%s', // progress
                        '%d', // step_index
                        '%s', // step_plan
                        '%s', // tool_calls
                        '%s', // result
                        '%s', // error
                        '%d', // id_user
                        '%d', // accepted_agreement
                        '%d', // chat_bot_id
                        '%s', // chat_id
                        '%s', // provider
                        '%s', // view
                        '%d', // in_queue
                        '%s', // agent_options
                        '%s', // agent_label
                    )
            );
            
            $wpdb->insert(
                    /* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_tasks',
                    array(
                        'post_id' => 0,
                        'agent_class' => 'Oc3ailab_SeoReadabilityRewriteAgent',
                        'status' => 'queued',
                        'progress' => 'queued',
                        'step_index' => 0,
                        'step_plan' => wp_json_encode(array('detect_language', 'assess_readability', 'rewrite_if_needed')),
                        'tool_calls' => null,
                        'result' => null,
                        'error' => null,
                        'id_user' => 0,
                        'accepted_agreement' => 1,
                        'chat_bot_id' => 0,
                        'chat_id' => '',
                        'provider' => 'openaichatcompletions',
                        'view' => 'default',
                        'in_queue' => 0,
                        'agent_options' => wp_json_encode(array(
                            'model' => 'gpt-4o',
                            'timeout' => 100,
                            'threshold' =>60,
                            'dry_run' => 1,
                            'create_preview_draft' => 0,
                        )), 
                        'agent_label' => esc_html__('SEO Readability Rewrite (Safe HTML)', 'oc3-ai-lab'),
                    ),
                    array(
                        '%d', // post_id
                        '%s', // agent_class
                        '%s', // status
                        '%s', // progress
                        '%d', // step_index
                        '%s', // step_plan
                        '%s', // tool_calls
                        '%s', // result
                        '%s', // error
                        '%d', // id_user
                        '%d', // accepted_agreement
                        '%d', // chat_bot_id
                        '%s', // chat_id
                        '%s', // provider
                        '%s', // view
                        '%d', // in_queue
                        '%s', // agent_options
                        '%s', // agent_label
                    )
            );
            
        }

        private static function safe_alter(string $sql, string $context = ''): bool {
            global $wpdb;

            $wpdb->query($sql);// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery

            if (empty($wpdb->last_error)) {
                return true;
            }

            $err = strtolower($wpdb->last_error);

            // Benign/race conditions or "already exists" scenarios
            $ignore_patterns = array(
                'duplicate column name', // concurrent alter
                'duplicate key name', // concurrent index add
                'already exists', // some engines
                'check that column/key exists', // some variants
            );

            foreach ($ignore_patterns as $p) {
                if (strpos($err, $p) !== false) {
                    // Clear error and continue
                    $wpdb->last_error = '';
                    return true;
                }
            }

            // Record failure once (don’t spam)
            self::record_db_upgrade_issue($context, $wpdb->last_error, $wpdb->last_query);

            return false;
        }

        private static function record_db_upgrade_issue(string $context, string $error, string $query): void {
            // Store only once per hour to avoid spam
            if (get_transient('oc3ailab_db_upgrade_issue')) {
                return;
            }

            set_transient('oc3ailab_db_upgrade_issue', array(
                'context' => $context,
                'error' => $error,
                'query' => $query,
                'time' => current_time('mysql'),
                    ), HOUR_IN_SECONDS);
        }

        private static function column_exists(string $table, string $col): bool {
            global $wpdb;
            $found = $wpdb->get_var($wpdb->prepare("SHOW COLUMNS FROM {$table} LIKE %s", $col));
            return !empty($found);
        }

        private static function index_exists(string $table, string $key_name): bool {
            global $wpdb;
            $found = $wpdb->get_var($wpdb->prepare("SHOW INDEX FROM {$table} WHERE Key_name = %s", $key_name));
            return !empty($found);
        }

        private static function get_column_type(string $table, string $col): string {
            global $wpdb;
            $row = $wpdb->get_row($wpdb->prepare("SHOW COLUMNS FROM {$table} LIKE %s", $col), ARRAY_A);
            return isset($row['Type']) ? strtolower((string) $row['Type']) : '';
        }

        public static function upgrade_debug_log_for_messages(): void {
            global $wpdb;

            $log_table = $wpdb->prefix . 'oc3ailab_debug_log';

            $exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $log_table));
            if ($exists !== $log_table) {
                return; // nothing to upgrade
            }

            // Add task_id
            if (!self::column_exists($log_table, 'task_id')) {
                self::safe_alter(
                        "ALTER TABLE {$log_table} ADD COLUMN task_id BIGINT UNSIGNED NOT NULL DEFAULT 0",
                        'Add task_id to debug_log'
                );
            }
            
            // Add run_id
            if (!self::column_exists($log_table, 'run_id')) {
                self::safe_alter(
                        "ALTER TABLE {$log_table} ADD COLUMN run_id VARCHAR(50) NOT NULL DEFAULT ''",
                        'Add run_id to debug_log'
                );
            }
            

            // Add role
            if (!self::column_exists($log_table, 'role')) {
                self::safe_alter(
                        "ALTER TABLE {$log_table} ADD COLUMN role VARCHAR(100) NOT NULL DEFAULT 'user'",
                        'Add role to debug_log'
                );
            }
            
            
            
            // Add provider
            if (!self::column_exists($log_table, 'provider')) {
                self::safe_alter(
                        "ALTER TABLE {$log_table} ADD COLUMN provider VARCHAR(50) NOT NULL DEFAULT ''",
                        'Add provider to debug_log'
                );
            }
            
            // Add context
            if (!self::column_exists($log_table, 'context')) {
                self::safe_alter(
                        "ALTER TABLE {$log_table} ADD COLUMN context LONGTEXT NULL",
                        'Add context to debug_log'
                );
            }
            
            // Add tool_call_id
            if (!self::column_exists($log_table, 'tool_call_id')) {
                self::safe_alter(
                        "ALTER TABLE {$log_table} ADD COLUMN tool_call_id VARCHAR(255) NULL",
                        'Add tool_call_id to debug_log'
                );
            }
            // Add tool_name
            if (!self::column_exists($log_table, 'tool_name')) {
                self::safe_alter(
                        "ALTER TABLE {$log_table} ADD COLUMN tool_name VARCHAR(191) NULL",
                        'Add tool_name to debug_log'
                );
            }
            // Add created_at (NO DEFAULT to avoid old-DB issues)
            if (!self::column_exists($log_table, 'created_at')) {
                self::safe_alter(
                        "ALTER TABLE {$log_table} ADD COLUMN created_at DATETIME NULL",
                        'Add created_at to debug_log'
                );
            }

            // Widen messages TEXT -> LONGTEXT (optional; skip if fails)
            $msg_type = self::get_column_type($log_table, 'messages');
            if ($msg_type && strpos($msg_type, 'longtext') === false) {
                self::safe_alter(
                        "ALTER TABLE {$log_table} MODIFY COLUMN messages LONGTEXT DEFAULT NULL",
                        'Widen messages to LONGTEXT'
                );
            }

            // Add index for task message retrieval
            if (!self::index_exists($log_table, 'task_msgs')) {
                self::safe_alter(
                        "ALTER TABLE {$log_table} ADD KEY task_msgs (task_id, id)",
                        'Add task_msgs index'
                );
            }
            
            // Add index for task message retrieval
            if (!self::index_exists($log_table, 'idx_task_chat')) {
                self::safe_alter(
                        "ALTER TABLE {$log_table} ADD KEY idx_task_chat (task_id, typeof_message, id)",
                        'Add idx_task_chat index'
                );
            }
            
            if (self::column_exists($log_table, 'task_id') && self::column_exists($log_table, 'role') && self::column_exists($log_table, 'tool_call_id')  && !self::index_exists($log_table, 'idx_tool_dedupe') ) {
                    self::safe_alter(
                            "ALTER TABLE {$log_table} ADD KEY idx_tool_dedupe (task_id, typeof_message, role, tool_call_id)",
                            'Add idx_task_chat index'
                    );
            }
            
            // Add index for task message retrieval
            if (!self::index_exists($log_table, 'idx_run_chat')) {
                self::safe_alter(
                        "ALTER TABLE {$log_table} ADD KEY idx_run_chat (run_id, id)",
                        'Add idx_run_chat index'
                );
            }
            
            
        }
    }

}
