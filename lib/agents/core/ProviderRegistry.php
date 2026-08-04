<?php

class Oc3ailab_ProviderRegistry {
    
    private static $task_table_providers = [];
    private static $task_agent_providers = [];
    
    public static function register_table_provider($name, $callback, $priority = 10) {
        self::$task_table_providers[] = [
            'name' => $name,
            'callback' => $callback,
            'priority' => $priority
        ];
        
        // Sort by priority (lower number = higher priority)
        usort(self::$task_table_providers, function($a, $b) {
            return $a['priority'] - $b['priority'];
        });
    }
    
    public static function register_agent_provider($name, $callback, $priority = 10) {
        self::$task_agent_providers[] = [
            'name' => $name,
            'callback' => $callback,
            'priority' => $priority
        ];
        
        // Sort by priority (lower number = higher priority)
        usort(self::$task_agent_providers, function($a, $b) {
            return $a['priority'] - $b['priority'];
        });
        //var_dump(self::$task_agent_providers);
    }
    
    public static function fetch_agents($user_id) {
        // Try each provider in priority order - EARLY TERMINATION
        $usedefault = true;
        foreach (self::$task_agent_providers as $provider) {
            
            $result = call_user_func($provider['callback'], $user_id);
            $usedefault = false;
            
            // If provider returns valid result, use it and stop
            if ($result !== null && is_array($result)) {
                //var_dump($result);
                
                return $result;
            }
        }
        
        // Default implementation if no provider handled it
        if($usedefault){
        return self::default_fetch_agents($user_id);
        }
        
        return [];
    }
    
    public static function fetch_tasks($user_id, $per_page, $page, $search = '', $options = []) {
        // Try each provider in priority order - EARLY TERMINATION
        $usedefault = true;
        foreach (self::$task_table_providers as $provider) {
            $result = call_user_func($provider['callback'], $user_id, $per_page, $page);
            $usedefault = false;
            // If provider returns valid result, use it and stop
            if ($result !== null && isset($result['tasks'])) {
                return $result;
            }
        }
        
        if($usedefault){
        // Default implementation if no provider handled it
        return self::default_fetch_tasks($user_id, $per_page, $page, $search, $options);
        }
        return [];
    }
    
    
    
    private static function default_fetch_tasks_simple($user_id, $per_page, $page) {
        
        global $wpdb;
        
        $offset   = ($page - 1) * $per_page;


        $total = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_tasks WHERE id_user = %d",
            $user_id
        ));
        //var_dump($total);
        $tasks = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}oc3ailab_tasks WHERE id_user = %d ORDER BY updated_at DESC LIMIT %d OFFSET %d",
            $user_id, $per_page, $offset
        ));

        return [
            'total' => $total,
            'tasks' => $tasks,
            'total_pages' => ceil($total / $per_page)
        ];
    }
    
    private static function default_fetch_agents($user_id) {
        $agents = Oc3ailab_TaskAgent::get_all_agents(); // assumed helper
        return $agents;
    }
    
/*

private static function default_fetch_tasks( $user_id, $per_page, $page, $search = '', $options = [ 'agent' => '', 'progress' => '', 'in_queue' => '' ] ) {
    global $wpdb;

    $per_page = max( 1, (int) $per_page );
    $page     = max( 1, (int) $page );
    $offset   = ( $page - 1 ) * $per_page;

    // Trusted table name (not user input).
    $tasks_table = $wpdb->prefix . 'oc3ailab_tasks';

    $where  = [ '1=1' ];
    $params = [];

    if ( (int) $user_id > 0 ) {
        $where[]  = 't.id_user = %d';
        $params[] = (int) $user_id;
    }

    if ( ! empty( $options['filters'] ) && is_array( $options['filters'] ) ) {
        $filters = $options['filters'];

        if ( ! empty( $filters['agent'] ) ) {
            $where[]  = 't.agent_class = %s';
            $params[] = $filters['agent'];
        }

        if ( ! empty( $filters['progress'] ) ) {
            $where[]  = 't.status = %s';
            $params[] = $filters['progress'];
        }

        if ( $filters['in_queue'] !== '' && $filters['in_queue'] !== null ) {
            $where[]  = 't.in_queue = %d';
            $params[] = (int) $filters['in_queue'];
        }
    }

    if ( $search !== '' ) {
        $search_like = '%' . $wpdb->esc_like( strtolower( (string) $search ) ) . '%';
        $where[]     = 'LOWER(t.agent_class) LIKE %s';
        $params[]    = $search_like;
    }

    $where_clause = implode( ' AND ', $where );

    // ---- Total count query ----
    $total_sql  = 'SELECT COUNT(*)';
    $total_sql .= ' FROM ' . $tasks_table . ' AS t';
    $total_sql .= ' WHERE ' . $where_clause;

    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Dynamic WHERE is built from fixed fragments with placeholders; values are prepared.
    $total_prepared = $wpdb->prepare( $total_sql, ...$params );
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query is prepared via $wpdb->prepare(); 
    $total = (int) $wpdb->get_var( $total_prepared );

    // ---- Fetch tasks query ----
    $tasks_sql  = 'SELECT t.*';
    $tasks_sql .= ' FROM ' . $tasks_table . ' AS t';
    $tasks_sql .= ' WHERE ' . $where_clause;
    $tasks_sql .= ' ORDER BY t.updated_at DESC';
    $tasks_sql .= ' LIMIT %d OFFSET %d';

    $params_with_limit = array_merge( $params, [ $per_page, $offset ] );

    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Dynamic WHERE is built from fixed fragments with placeholders; values are prepared.
    $tasks_prepared = $wpdb->prepare( $tasks_sql, ...$params_with_limit );
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query is prepared via $wpdb->prepare(); 
    $tasks = $wpdb->get_results( $tasks_prepared );

    return [
        'total'       => $total,
        'tasks'       => $tasks,
        'total_pages' => (int) ceil( $total / $per_page ),
    ];
}
*/
    
    private static function default_fetch_tasks( $user_id, $per_page, $page, $search = '', $options = [ 'agent' => '', 'progress' => '', 'in_queue' => '' ] ) {
    global $wpdb;

    $per_page = max( 1, (int) $per_page );
    $page     = max( 1, (int) $page );
    $offset   = ( $page - 1 ) * $per_page;

    // Trusted table name (not user input).
    $tasks_table = $wpdb->prefix . 'oc3ailab_tasks';

    //where  = [ '1=1' ];
    //$params = [];
    $where  = [ '1 = %d' ];
    $params = [ 1 ];
    if ( (int) $user_id > 0 ) {
        $where[]  = 't.id_user = %d';
        $params[] = (int) $user_id;
    }

    if ( ! empty( $options['filters'] ) && is_array( $options['filters'] ) ) {
        $filters = $options['filters'];

        if ( ! empty( $filters['agent'] ) ) {
            $where[]  = 't.agent_class = %s';
            $params[] = $filters['agent'];
        }

        if ( ! empty( $filters['progress'] ) ) {
            $where[]  = 't.status = %s';
            $params[] = $filters['progress'];
        }

        if ( $filters['in_queue'] !== '' && $filters['in_queue'] !== null ) {
            $where[]  = 't.in_queue = %d';
            $params[] = (int) $filters['in_queue'];
        }
    }

    if ( $search !== '' ) {
        $search_like = '%' . $wpdb->esc_like( strtolower( (string) $search ) ) . '%';
        $where[]     = 'LOWER(t.agent_class) LIKE %s';
        $params[]    = $search_like;
    }

    $where_clause = implode( ' AND ', $where );

    // ---- Total count query ----
    $total_sql  = 'SELECT COUNT(*)';
    $total_sql .= ' FROM ' . $tasks_table . ' AS t';
    $total_sql .= ' WHERE ' . $where_clause;

    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Dynamic WHERE is built from fixed fragments with placeholders; values are prepared.
    $total = (int) $wpdb->get_var( $wpdb->prepare( $total_sql, ...$params ) );


    // ---- Fetch tasks query ----
    $tasks_sql  = 'SELECT t.*';
    $tasks_sql .= ' FROM ' . $tasks_table . ' AS t';
    $tasks_sql .= ' WHERE ' . $where_clause;
    $tasks_sql .= ' ORDER BY t.updated_at DESC';
    $tasks_sql .= ' LIMIT %d OFFSET %d';

    $params_with_limit = array_merge( $params, [ $per_page, $offset ] );

    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Dynamic WHERE is built from fixed fragments with placeholders; values are prepared.
    $tasks = $wpdb->get_results( $wpdb->prepare( $tasks_sql, ...$params_with_limit ) );
    return [
        'total'       => $total,
        'tasks'       => $tasks,
        'total_pages' => (int) ceil( $total / $per_page ),
    ];
}

    // Debug method
    public static function get_task_table_providers() {
        return self::$task_table_providers;
    }
    
    // Method to check if any providers are registered
    public static function has_task_table_provider() {
        return !empty(self::$task_table_providers);
    }
}
