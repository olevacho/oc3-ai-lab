<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_AgentModel')) {

    class OC3AiLab_AgentModel {
        
                
        public function getAgentSettings($agent_hash = '') {

            $row = new stdClass();
            $row->agent_options = [];
            $row->comment = '';
            $row->id_author = 0;
            $row->datetimecreated = 0;
            $row->id = 0;
            $row->hash_code = $agent_hash;
            $row->type_of_agent = 1;


            return $row;
        }

    }

}
