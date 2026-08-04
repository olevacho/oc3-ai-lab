<?php
// agents/core/ToolSelector.php

class Oc3ailab_ToolSelector {
    /**
     * Select relevant tools for a given user prompt.
     * Currently returns all tools; can be extended with filtering logic.
     *
     * @param string $prompt  The user's request or task.
     * @param int|null $limit Optional max number of tools to return.
     * @return array          List of selected tools (slug => metadata).
     */
    public static function select_tools_for_prompt(string $prompt, ?int $limit = null): array {
        $tools = Oc3ailab_ToolRegistry::get_all_tools();

        //  Future: Add filtering logic based on $prompt
        // e.g., keyword match, embedding similarity, category, etc.

        if ($limit !== null) {
            return array_slice($tools, 0, $limit, true);
        }

        return $tools;
    }
}

