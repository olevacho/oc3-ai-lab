<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_InstructionsModel')) {

    class OC3AiLab_InstructionsModel {

        public static function getInstructions($type = 0) {


        }

        public static function searchInstructions($type = 0, $search = '', $page = 1, $instructions_per_page = 20, $show_enabled_only = false) {

        }

        public static function updateInstruction($data) {


        }

        public static function insertInstruction($data) {


        }

        public static function toggleInstruction($id, $disabled) {


        }

        public static function getInstruction($id = 0) {

        }

        public static function getInstructionTypes() {
            return [1, 2];
        }

        public static function deleteInstruction($id = 0) {

        }
    }

}