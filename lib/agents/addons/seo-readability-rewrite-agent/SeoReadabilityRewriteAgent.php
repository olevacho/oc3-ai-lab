<?php
defined('ABSPATH') || exit;

require_once OC3AILAB_PATH . '/lib/agents/core/TaskAgent.php';
require_once OC3AILAB_PATH . '/lib/agents/core/MessageHelper.php';
require_once OC3AILAB_PATH . '/lib/agents/core/ToolRunner.php';

/**
 * SEO + Readability Rewrite Agent
 *
 * What it does:
 *  - Extracts text nodes from the post's HTML (preserves tags/attributes).
 *  - Assesses readability using a language-aware strategy:
  - English: Flesch Reading Ease
  - Other languages: LLM-based qualitative judgment

 *  - If score < threshold: asks LLM to rewrite *each text node* (segment) and reinserts
 *    rewritten text into the DOM without touching markup.
 *
 * Notes:
 *  - Conservative by design: skips script/style/pre/code/textarea and empty whitespace nodes.
 *  - For very large posts, it chunks segments into batches to avoid token explosion.
 */
class Oc3ailab_SeoReadabilityRewriteAgent extends Oc3ailab_TaskAgent {

    const NONCE_ACTION_ADMIN = 'oc3ailab_readability_rewrite_admin';
    const NONCE_ACTION_FRONTEND = 'oc3ailab_readability_rewrite_frontend';

    public static $slug = 'oc3ailab_seoreadabilityrewriteagent';
    public static $step_plan = ["detect_language", "assess_readability", "rewrite_if_needed"];
    // Default settings
    public static $default_threshold = 60; // Flesch Reading Ease threshold
    public static $default_model = 'gpt-4o-mini';
    public static $default_provider = 1;
    public static $default_timeout = 120;

    
    protected function run_step_detect_language(): array {
        $post = get_post((int) $this->task->post_id);
        if (!$post) {
            throw new Exception('Post not found.');
        }

        $text = trim(wp_strip_all_tags((string) $post->post_content));
        if ($text === '') {
            return ['language' => null];
        }

        $lang = $this->detect_language_via_llm($text);

        return [
            'language' => $lang
        ];
    }

    protected function detect_language_via_llm(string $text): string {
        $sample = mb_substr($text, 0, 1000);

        $prompt = "Detect the language of the following text.
    Return ONLY a lowercase ISO 639-1 code (e.g. en, pl, uk, de, fr).
    Text:
    \"\"\"\n{$sample}\n\"\"\"";
        $opts = $this->get_agent_options();
        $model = isset($opts['model']) ? (string) $opts['model'] : (string) self::$default_model;
        $provider = isset($opts['provider']) ? (string) $opts['provider'] : (string) self::$default_provider;
        $timeout = isset($opts['timeout']) ? (int) $opts['timeout'] : (int) self::$default_timeout;

        $call = new stdClass();
        $call->model = $model;
        $call->prompt = $prompt;
        $call->timeout = $timeout;
        

        $result = Oc3ailab_AgentUtils::call_llm_request($call, $provider);
        $raw = strtolower(trim((string) ($result['response'] ?? '')));

        if (preg_match('/^[a-z]{2}$/', $raw)) {
            return $raw;
        }

        return 'unknown';
    }

    /**
     * STEP 2: Analyze SEO/Readability signals.
     */
    protected function run_step_assess_readability(): array {
        $lang_info = $this->get_last_step_result('detect_language');
        $lang = isset($lang_info['language']) ? (string) $lang_info['language'] : 'unknown';

        $post_id = (int) ($this->task->post_id ?? 0);
        if (!$post_id) {
            return [
                'strategy' => 'none',
                'language' => $lang,
                'needs_rewrite' => false,
                'note' => __('Missing post_id.', 'oc3-ai-lab'),
            ];
        }

        $post = get_post($post_id);
        if (!$post) {
            return [
                'strategy' => 'none',
                'language' => $lang,
                'needs_rewrite' => false,
                'note' => __('Post not found.', 'oc3-ai-lab'),
            ];
        }

        $segments = self::extract_text_segments_from_html((string) ($post->post_content ?? ''));
        $plain = self::segments_to_plain_text($segments);
        $plain = trim((string) $plain);

        if ($plain === '') {
            return [
                'strategy' => 'none',
                'language' => $lang,
                'needs_rewrite' => false,
                'note' => __('No text found to assess.', 'oc3-ai-lab'),
            ];
        }

        // Options
        $opts = $this->get_agent_options();
        $threshold = isset($opts['threshold']) && is_numeric($opts['threshold']) ? (int) $opts['threshold'] : (int) self::$default_threshold;

        $model = isset($opts['model']) ? (string) $opts['model'] : (string) self::$default_model;
        $provider = isset($opts['provider']) ? (string) $opts['provider'] : (string) self::$default_provider;
        $timeout = isset($opts['timeout']) ? (int) $opts['timeout'] : (int) self::$default_timeout;

        // English → deterministic Flesch
        if ($lang === 'en') {
            $score = self::flesch_reading_ease($plain);

            return [
                'strategy' => 'flesch_en',
                'language' => 'en',
                'score' => $score,
                'threshold' => $threshold,
                'needs_rewrite' => ($score < $threshold),
            ];
        }

        // Everything else → LLM judgement (0..100 score)
        $judged = $this->ask_llm_readability_judgement($plain, $lang, $threshold, $provider, $model, $timeout);

        // If LLM didn't provide a score, be conservative: don't rewrite automatically
        $score = isset($judged['score']) && is_numeric($judged['score']) ? (int) $judged['score'] : null;
        $needs = !empty($judged['needs_rewrite']);

        return [
            'strategy' => 'llm_quality',
            'language' => $lang,
            'score' => $score, // 0..100 (subjective)
            'threshold' => $threshold, // interpret as min acceptable score
            'needs_rewrite' => $needs,
            'reasons' => isset($judged['reasons']) && is_array($judged['reasons']) ? $judged['reasons'] : [],
            'rewrite_goal' => isset($judged['rewrite_goal']) ? (string) $judged['rewrite_goal'] : '',
        ];
    }

    /**
     * STEP 3: Rewrite HTML text nodes if needed, without breaking markup.
     */
    protected function run_step_rewrite_if_needed(): array {

        $post_id = (int) ($this->task->post_id ?? 0);
        $task_id = (int) ($this->task->id ?? 0);
        if (!$post_id) {
            throw new Exception('Missing post_id.');
        }

        $post = get_post($post_id);
        if (!$post) {
            throw new Exception('Post not found.');
        }

        // NEW: decision now comes from assess_readability (language-aware), not analyze()
        $assessment = $this->get_last_step_result('assess_readability') ?? [];
        $needs = !empty($assessment['needs_rewrite']);

        // Threshold is only meaningful for English/Flesch; still return it if present for transparency
        $threshold = isset($assessment['threshold']) ? (int) $assessment['threshold'] : (int) self::$default_threshold;

        $strategy = isset($assessment['strategy']) ? (string) $assessment['strategy'] : '';
        $language = isset($assessment['language']) ? (string) $assessment['language'] : '';

        $rewrite_goal = isset($assessment['rewrite_goal']) ? (string) $assessment['rewrite_goal'] : '';

        if (!$needs) {
            return [
                'did_rewrite' => false,
                'strategy' => $strategy,
                'language' => $language,
                'threshold' => $threshold,
                'note' => __('No rewrite needed (readability acceptable for detected language).', 'oc3-ai-lab'),
            ];
        }

        $opts = $this->get_agent_options();
        $dry_run = !empty($opts['dry_run']);
        $create_preview_draft = !empty($opts['create_preview_draft']);
        $model = isset($opts['model']) ? (string) $opts['model'] : (string) self::$default_model;
        $provider = isset($opts['provider']) ? (string) $opts['provider'] : (string) self::$default_provider;
        $timeout = isset($opts['timeout']) ? (int) $opts['timeout'] : (int) self::$default_timeout;

        $original_html = (string) ($post->post_content ?? '');
        $segments = self::extract_text_segments_from_html($original_html);

        if (empty($segments)) {
            return [
                'did_rewrite' => false,
                'strategy' => $strategy,
                'language' => $language,
                'threshold' => $threshold,
                'note' => __('No rewriteable text segments found.', 'oc3-ai-lab'),
            ];
        }

        // Chunk segments to avoid huge prompts
        $max_segments_per_batch = 80;
        $rewritten_map = [];

        $batches = array_chunk($segments, $max_segments_per_batch);
        foreach ($batches as $batch_index => $batch) {


            $batch_map = $this->rewrite_segments_via_llm(
                    $batch,
                    $threshold,
                    $provider,
                    $model,
                    $timeout,
                    $batch_index + 1,
                    count($batches),
                    $strategy,
                    $language,
                    $rewrite_goal
            );

            foreach ($batch_map as $sid => $new_text) {
                $rewritten_map[$sid] = $new_text;
            }
        }

        // Apply replacements into DOM and export HTML
        $rewritten_html = self::apply_segment_rewrites_to_html($original_html, $rewritten_map);

        if ($dry_run) {
            // Always keep the actual rewritten HTML for deterministic "Apply"
            $preview_html = $rewritten_html;
            $preview_hash = hash('sha256', $rewritten_html);

            // Optional: also provide a short snippet if  ever want it for UI
            $preview_snippet = mb_substr($rewritten_html, 0, 5000);

            // Optional preview draft (renders in theme)
            $preview = null;
            if ($create_preview_draft) {
                $id_user = (int) ($this->task->id_user ?? 0);
                $preview = self::upsert_preview_draft($post, $rewritten_html, $id_user);
                if (is_array($preview) && array_key_exists('preview_post_id', $preview)) {
                    $preview_id = (int) $preview['preview_post_id'];
                    update_post_meta($preview_id, '_oc3ailab_preview_task_id', (int) $task_id);
                }
            }

            $result = [
                'did_rewrite' => true,
                'dry_run' => true,
                'strategy' => $strategy,
                'language' => $language,
                'threshold' => $threshold,
                'segments_changed' => count($rewritten_map),
                // Deterministic apply payload
                'preview_html' => $preview_html,
                'preview_hash' => $preview_hash,
                // Optional convenience fields
                'preview_snippet' => $preview_snippet,
                // Optional links grouped (recommended)
                'preview' => is_array($preview) ? $preview : null,
                'note' => __('Dry run: content was NOT saved.', 'oc3-ai-lab'),
            ];

            //  to keep backward compatibility with  current output keys:
            if (is_array($preview)) {
                if (isset($preview['preview_post_id'])) {
                    $result['preview_post_id'] = (int) $preview['preview_post_id'];
                }
                if (isset($preview['edit_link'])) {
                    $result['edit_link'] = (string) $preview['edit_link'];
                }
                if (isset($preview['preview_link'])) {
                    $result['preview_link'] = (string) $preview['preview_link'];
                }
                if (isset($preview['created'])) {
                    $result['preview_created'] = (int) $preview['created'];
                }
            }

            return $result;
        }


        // Create revision and update post
        wp_save_post_revision($post_id);

        $updated_post = [
            'ID' => $post_id,
            'post_content' => $rewritten_html,
        ];
        $res = wp_update_post($updated_post, true);
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        if (is_wp_error($res)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw new Exception('Failed to update post: ' . $res->get_error_message());
        }

        // NEW: Recompute readability after rewrite using the same strategy (best effort)
        $new_segments = self::extract_text_segments_from_html($rewritten_html);
        $new_plain = self::segments_to_plain_text($new_segments);

        $post_metrics = [
            'new_word_count' => self::count_words($new_plain),
        ];

        if (($strategy === 'flesch_en') || ($language === 'en')) {
            $post_metrics['new_flesch'] = ($post_metrics['new_word_count'] > 0) ? self::flesch_reading_ease($new_plain) : null;
        } else {
            // Optional: if  have an LLM judgement method,  can store a new qualitative score:
            // $judged = $this->ask_llm_readability_judgement($new_plain, $language ?: 'unknown');
            // $post_metrics['new_readability_score'] = $judged['score'] ?? null;
        }

        return array_merge([
            'did_rewrite' => true,
            'strategy' => $strategy,
            'language' => $language,
            'threshold' => $threshold,
            'segments_changed' => count($rewritten_map),
                ], $post_metrics);
    }

    public function get_result_meta($task): array {
    $meta = [
        'copy'    => [],
        'preview' => [],
        'apply'   => [],
    ];

    $task_id = (int) ($task->id ?? 0);

    // Copy target: JS will wrap res.data.html into <div id="..."> ... </div>
    $meta['copy'] = [
        'target_id'    => 'oc3ailab_seo_compare_result_' . $task_id,
        'button_label' => esc_html__('Copy to clipboard', 'oc3-ai-lab'),
    ];

    // Result might already be decoded to object in parent handler:
    // $task->result = json_decode(...)
    $result = $task->result ?? null;
    if (!is_object($result)) {
        return $meta;
    }

    // Find step object (prefer steps->rewrite_if_needed)
    $step = null;

    if (isset($result->steps) && is_object($result->steps)) {
        if (isset($result->steps->rewrite_if_needed) && is_object($result->steps->rewrite_if_needed)) {
            $step = $result->steps->rewrite_if_needed;
        } else {
            // fallback: locate a step that contains preview data
            foreach (get_object_vars($result->steps) as $maybe) {
                if (is_object($maybe) && (isset($maybe->preview_link) || isset($maybe->preview_post_id) || isset($maybe->preview_html))) {
                    $step = $maybe;
                    break;
                }
            }
        }
    }

    // Another fallback: sometimes output is top-level
    if (!$step && (isset($result->preview_link) || isset($result->preview_post_id) || isset($result->preview_html))) {
        $step = $result;
    }

    if (!is_object($step)) {
        return $meta;
    }

    // Extract preview info (supports preview_html object + flat keys)
    $preview_post_id = 0;
    $preview_link    = '';
    $edit_link       = '';
    $created         = 0;

    if (isset($step->preview_html) && is_object($step->preview_html)) {
        $preview_post_id = isset($step->preview_html->preview_post_id) ? (int) $step->preview_html->preview_post_id : 0;
        $preview_link    = isset($step->preview_html->preview_link) ? (string) $step->preview_html->preview_link : '';
        $edit_link       = isset($step->preview_html->edit_link) ? (string) $step->preview_html->edit_link : '';
        $created         = !empty($step->preview_html->created) ? 1 : 0;
    }

    // Flat fallbacks ( JSON example includes these)
    if (!$preview_post_id && isset($step->preview_post_id)) {
        $preview_post_id = (int) $step->preview_post_id;
    }
    if ($preview_link === '' && isset($step->preview_link)) {
        $preview_link = (string) $step->preview_link;
    }
    if ($edit_link === '' && isset($step->edit_link)) {
        $edit_link = (string) $step->edit_link;
    }

    $preview_hash = isset($step->preview_hash) ? (string) $step->preview_hash : '';
    $dry_run      = !empty($step->dry_run);

    $meta['preview'] = [
        'preview_post_id' => $preview_post_id,
        'preview_link'    => $preview_link !== '' ? esc_url($preview_link) : '',
        'edit_link'       => $edit_link !== '' ? esc_url($edit_link) : '',
        'created'         => $created,
        'button_label'    => esc_html__('Open preview', 'oc3-ai-lab'),
        'edit_label'      => esc_html__('Edit preview', 'oc3-ai-lab'),
    ];

    // Apply metadata (only meaningful when dry_run + preview_hash + preview_link exist)
    $nonce_action = is_admin()
        ? Oc3ailab_AgentUtils::$nonce_action_admin
        : Oc3ailab_AgentUtils::$nonce_action_frontend;

    $can_apply = ($dry_run && $preview_hash !== '' && $preview_link !== '');

    $meta['apply'] = [
        'can_apply'    => $can_apply ? 0 : 0,
        'action'       => 'oc3ailab_readability_apply_preview',
        'nonce'        => wp_create_nonce($nonce_action),
        'task_id'      => $task_id,
        'post_id'      => (int) ($task->post_id ?? 0),
        'preview_hash' => $preview_hash,
        'button_label' => esc_html__('Apply to original', 'oc3-ai-lab'),
    ];

    return $meta;
}

    /**
     * LLM call: rewrite an array of segments.
     * Returns: [segment_id => rewritten_text]
     */
    protected function rewrite_segments_via_llm(
            array $segments,
            int $threshold,
            int $provider,
            string $model,
            int $timeout,
            int $batch_no,
            int $batch_total,
            string $strategy = 'flesch_en',
            string $language = '',
            string $rewrite_goal = ''
    ): array {
        // Build compact JSON payload for the model
        $payload = [];
        foreach ($segments as $s) {
            $payload[] = [
                'id' => $s['id'],
                'text' => $s['text'],
            ];
        }

        // Optional: extract any custom prompt the user provided in the first message

        $stored_prompt = [];
        if (method_exists('Oc3ailab_MessageHelper', 'get_latest_user_payload')) {
            $stored_prompt = Oc3ailab_MessageHelper::get_latest_user_payload((int) $this->task->id);
            if (!is_array($stored_prompt)) { $stored_prompt = []; }
        } else {
            // Fallback: scan history, decode JSON content
            $messages = Oc3ailab_MessageHelper::get_message_history($this->task->id);
            if (!empty($messages)) {
                foreach ($messages as $msg) {
                    if (($msg['role'] ?? '') !== 'user') { continue; }
                    $raw = $msg['content'] ?? '';
                    if (is_string($raw) && $raw !== '') {
                        $decoded = json_decode($raw, true);
                        if (is_array($decoded)) {
                            $stored_prompt = $decoded;
                            break;
                        }
                    }
                }
            }
        }

        $custom_prompt    = isset($stored_prompt['custom_prompt']) ? (string) $stored_prompt['custom_prompt'] : '';
        // Decide instructions by strategy
        $lang_hint = $language !== '' ? $language : 'unknown';

        $system_common = "You are an editor improving readability while preserving meaning.\n"
                . "IMPORTANT:\n"
                . "- You are rewriting TEXT SEGMENTS ONLY. Do not add HTML.\n"
                . "- Return STRICT JSON only: an array of objects {\"id\":\"...\",\"text\":\"...\"}.\n"
                . "- Do not add any extra keys. Do not wrap JSON in markdown. Do not add commentary.\n"
                . "- Preserve numbers, product names, and URLs as-is.\n";

        $system_strategy = '';
        $user_task = '';

        if ($strategy === 'flesch_en' || $lang_hint === 'en') {
            $system_strategy = "The language is English.\n"
                    . "Optimize for clearer, simpler English.\n";

            $user_task = "Task: Improve readability so that overall Flesch Reading Ease tends toward >= {$threshold}.\n";
        } else {
            $system_strategy = "Language: {$lang_hint}.\n"
                    . "Optimize for clarity and easy reading in this language.\n";

            // For non-English, threshold means "minimum acceptable clarity score" from judgement step.
            $user_task = "Task: Improve clarity and readability (target score >= {$threshold} on a 0-100 clarity scale).\n";

            if ($rewrite_goal !== '') {
                $user_task .= "Rewrite goal: {$rewrite_goal}\n";
            }
        }

        /**
         * Filters to customize prompts for segment rewriting.
         * Prefix requested: oc3ailab_rewrite_segments_via_llm*
         *
         * Each filter receives the current string plus context args.
         */
        $filter_args = [
            'task' => $this->task,
            'threshold' => $threshold,
            'model' => $model,
            'timeout' => $timeout,
            'batch_no' => $batch_no,
            'batch_total' => $batch_total,
            'strategy' => $strategy,
            'language' => $language,
            'lang_hint' => $lang_hint,
            'rewrite_goal' => $rewrite_goal,
            'custom_prompt' => $custom_prompt,
            'segments' => $segments,
            'payload' => $payload,
        ];

        $system_common = apply_filters(
                'oc3ailab_rewrite_segments_via_llm_system_common',
                $system_common,
                $filter_args
        );

        $system_strategy = apply_filters(
                'oc3ailab_rewrite_segments_via_llm_system_strategy',
                $system_strategy,
                $filter_args
        );

        $user_task = apply_filters(
                'oc3ailab_rewrite_segments_via_llm_user_task',
                $user_task,
                $filter_args
        );

        $user = $user_task
                . "Batch {$batch_no}/{$batch_total}.\n"
                . ($custom_prompt ? "Extra instructions: {$custom_prompt}\n" : "")
                . "Rewrite each segment's text. Keep it natural, concise, and clear. Do not change the 'id'.\n"
                . "Segments JSON:\n" . wp_json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Allow last-mile override of the full user prompt too (optional but useful)
        $user = apply_filters(
                'oc3ailab_rewrite_segments_via_llm_user_prompt',
                $user,
                $filter_args
        );

        $prompt = $system_common . $system_strategy . "\n\n" . $user;

        // Allow final prompt override (system+user combined)
        $prompt = apply_filters(
                'oc3ailab_rewrite_segments_via_llm_prompt',
                $prompt,
                $filter_args
        );

        $call_obj = new stdClass();
        $call_obj->model = $model;
        $call_obj->timeout = $timeout;
        $call_obj->prompt = $prompt;
        
        // Optional: allow filtering the call object before dispatch
        $call_obj = apply_filters(
                'oc3ailab_rewrite_segments_via_llm_call_obj',
                $call_obj,
                $filter_args
        );

        $result = Oc3ailab_AgentUtils::call_llm_request($call_obj, $provider);
        $raw = (string) ($result['response'] ?? '');

        // Parse JSON safely
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            // Try to salvage if the model wrapped JSON with text
            $decoded = self::extract_first_json_array($raw);
        }
        if (!is_array($decoded)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw new Exception('LLM returned non-JSON output for segment rewrite.');
        }

        $out = [];
        foreach ($decoded as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = isset($row['id']) ? (string) $row['id'] : '';
            $tx = isset($row['text']) ? (string) $row['text'] : '';
            if ($id === '') {
                continue;
            }
            $out[$id] = $tx;
        }

        // Optional: allow filtering final rewritten map (post-processing, logging, etc.)
        $out = apply_filters(
                'oc3ailab_rewrite_segments_via_llm_output_map',
                $out,
                $filter_args,
                $decoded,
                $raw
        );

        return $out;
    }

    

    /* ---------------------------------------------------------------------
     * HTML segment extraction + reinsertion (markup-safe)
     * ------------------------------------------------------------------- */

    public static function extract_text_segments_from_html(string $html): array {
        $doc = new DOMDocument();

        // Suppress warnings for imperfect HTML
        libxml_use_internal_errors(true);

        $wrapped = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>';
        $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();
        libxml_use_internal_errors(false);

        $body = $doc->getElementsByTagName('body')->item(0);
        if (!$body) {
            return [];
        }

        $skip_tags = ['script', 'style', 'pre', 'code', 'textarea', 'noscript'];

        $segments = [];
        $i = 0;

        $walker = function ($node) use (&$walker, &$segments, &$i, $skip_tags) {
            if (!$node) {
                return;
            }

            if ($node->nodeType === XML_ELEMENT_NODE) {
                $tag = strtolower((string) $node->nodeName);
                if (in_array($tag, $skip_tags, true)) {
                    return; // skip entire subtree
                }
            }

            if ($node->nodeType === XML_TEXT_NODE) {
                $text = (string) $node->nodeValue;
                $trim = trim(preg_replace('/\s+/u', ' ', $text));
                if ($trim !== '') {
                    $i++;
                    $segments[] = [
                        'id' => 't' . $i,
                        'text' => $trim,
                    ];
                }
                return;
            }

            if ($node->hasChildNodes()) {
                foreach ($node->childNodes as $child) {
                    $walker($child);
                }
            }
        };

        $walker($body);

        return $segments;
    }

    public static function apply_segment_rewrites_to_html(string $html, array $rewritten_map): string {
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);

        $wrapped = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>';
        $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();
        libxml_use_internal_errors(false);

        $body = $doc->getElementsByTagName('body')->item(0);
        if (!$body) {
            return $html;
        }

        $skip_tags = ['script', 'style', 'pre', 'code', 'textarea', 'noscript'];

        $i = 0;
        $walker = function ($node) use (&$walker, &$i, $rewritten_map, $skip_tags) {
            if (!$node) {
                return;
            }

            if ($node->nodeType === XML_ELEMENT_NODE) {
                $tag = strtolower((string) $node->nodeName);
                if (in_array($tag, $skip_tags, true)) {
                    return;
                }
            }

            if ($node->nodeType === XML_TEXT_NODE) {
                $text = (string) $node->nodeValue;
                $trim = trim(preg_replace('/\s+/u', ' ', $text));
                if ($trim !== '') {
                    $i++;
                    $id = 't' . $i;
                    if (isset($rewritten_map[$id]) && is_string($rewritten_map[$id])) {
                        // Replace value; keep surrounding whitespace behavior minimal
                        $node->nodeValue = $rewritten_map[$id];
                    }
                }
                return;
            }

            if ($node->hasChildNodes()) {
                foreach ($node->childNodes as $child) {
                    $walker($child);
                }
            }
        };

        $walker($body);

        // Export innerHTML of body
        $out = '';
        foreach ($body->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    public static function segments_to_plain_text(array $segments): string {
        $parts = [];
        foreach ($segments as $s) {
            $t = isset($s['text']) ? (string) $s['text'] : '';
            if ($t !== '') {
                $parts[] = $t;
            }
        }
        return trim(implode("\n", $parts));
    }

    /* ---------------------------------------------------------------------
     * Readability helpers (English-oriented)
     * ------------------------------------------------------------------- */

    public static function count_words(string $text): int {
        $text = trim(wp_strip_all_tags($text));
        if ($text === '') {
            return 0;
        }
        $words = preg_split('/\s+/u', $text);
        $words = array_filter($words, function ($w) {
            return $w !== '';
        });
        return count($words);
    }

    public static function count_sentences(string $text): int {
        $text = trim(wp_strip_all_tags($text));
        if ($text === '') {
            return 0;
        }
        // crude sentence split
        $parts = preg_split('/[.!?]+/u', $text);
        $parts = array_filter(array_map('trim', $parts), function ($p) {
            return $p !== '';
        });
        return max(1, count($parts));
    }

    public static function count_syllables_en(string $word): int {
        $word = strtolower(preg_replace('/[^a-z]/', '', $word));
        if ($word === '') {
            return 0;
        }

        // Basic heuristic
        $vowels = 'aeiouy';
        $count = 0;
        $prev_vowel = false;

        $len = strlen($word);
        for ($i = 0; $i < $len; $i++) {
            $is_vowel = (strpos($vowels, $word[$i]) !== false);
            if ($is_vowel && !$prev_vowel) {
                $count++;
            }
            $prev_vowel = $is_vowel;
        }

        // silent e
        if ($len > 2 && substr($word, -1) === 'e') {
            $count--;
        }

        return max(1, $count);
    }

    public static function count_syllables_text_en(string $text): int {
        $text = strtolower(wp_strip_all_tags($text));
        $words = preg_split('/\s+/u', $text);
        $total = 0;
        foreach ($words as $w) {
            $w = trim($w);
            if ($w === '') {
                continue;
            }
            $total += self::count_syllables_en($w);
        }
        return $total;
    }

    public static function flesch_reading_ease(string $text): float {
        $words = self::count_words($text);
        if ($words <= 0) {
            return 0.0;
        }
        $sentences = self::count_sentences($text);
        $syllables = self::count_syllables_text_en($text);

        // Flesch Reading Ease (English)
        $score = 206.835 - 1.015 * ($words / max(1, $sentences)) - 84.6 * ($syllables / max(1, $words));
        return round($score, 2);
    }

    /* ---------------------------------------------------------------------
     * Robust JSON extraction helper (salvage model output)
     * ------------------------------------------------------------------- */

    public static function extract_first_json_array(string $raw) {
        $start = strpos($raw, '[');
        $end = strrpos($raw, ']');
        if ($start === false || $end === false || $end <= $start) {
            return null;
        }
        $maybe = substr($raw, $start, $end - $start + 1);
        $decoded = json_decode($maybe, true);
        return is_array($decoded) ? $decoded : null;
    }

    /* ---------------------------------------------------------------------
     * UI + AJAX (matches the style of  existing agent)
     * ------------------------------------------------------------------- */

    public static function get_agent_label(): string {
        return __('SEO Readability Rewrite (Structure-Preserving)', 'oc3-ai-lab');
    }

    public static function get_agent_slug(): string {
        return self::$slug;
    }

    public static function render_admin_form(string $nonce_action = 'admin'): void {
        $agent_class = static::class;

        // Pull last known task ( currently use "first"; may want "latest" later)
        $task = self::get_first_task_by_agent_class($agent_class);

        // Nonce
        if ($nonce_action === 'admin') {
            $nonce = wp_create_nonce(Oc3ailab_AgentUtils::$nonce_action_admin);
        } else {
            $nonce = wp_create_nonce(Oc3ailab_AgentUtils::$nonce_action_frontend);
        }

        // Defaults
        $selected_post_id = 0;
        $custom_prompt = '';
        $threshold = (int) self::$default_threshold;
        $in_queue = 1;
        $model = (string) self::$default_model;
        $timeout = (int) self::$default_timeout;
        $provider = 1;
        // Latest user payload (custom_prompt, threshold, etc.)
        $payload = array();
        if ($task) {
            $payload = Oc3ailab_MessageHelper::get_latest_user_payload((int) $task->id);
            if (!is_array($payload)) {
                $payload = array();
            }
        }

        // Populate agent-specific fields from payload
        if (isset($payload['custom_prompt'])) {
            $custom_prompt = (string) $payload['custom_prompt'];
        }
        if (isset($payload['threshold']) && is_numeric($payload['threshold'])) {
            $threshold = (int) $payload['threshold'];
        }

        // Populate from DB if task exists
        if ($task) {
            $selected_post_id = isset($task->post_id) ? (int) $task->post_id : 0;
            $in_queue = isset($task->in_queue) ? (int) $task->in_queue : 1;

            // agent_options is JSON string like {"model":"gpt-4o-mini","timeout":100}
            $opts = array();
            if (!empty($task->agent_options) && is_string($task->agent_options)) {
                $decoded = json_decode($task->agent_options, true);
                if (JSON_ERROR_NONE === json_last_error() && is_array($decoded)) {
                    $opts = $decoded;
                }
            }
            
            if (!empty($opts['provider']) && $opts['provider'] > 0) {
                $provider = (int) $opts['provider'];
            }

            if (!empty($opts['model']) && is_string($opts['model'])) {
                $model = (string) $opts['model'];
            }
            if (isset($opts['timeout']) && is_numeric($opts['timeout'])) {
                $timeout = (int) $opts['timeout'];
            }

            // Optional: if  also store threshold in agent_options sometimes, let it override payload
            if (isset($opts['threshold']) && is_numeric($opts['threshold'])) {
                $threshold = (int) $opts['threshold'];
            }
        }

        // Fetch posts/pages (same as  other agent)
        $posts = get_posts(array(
            'post_type' => array('post', 'page'),
            'numberposts' => -1,
            'post_status' => array('publish', 'draft', 'private'),
            'orderby' => 'title',
            'order' => 'ASC',
            'suppress_filters' => false,
        ));
        ?>
        <form id="oc3ailab-seo-readability-rewrite-agent-form" class="container p-3 bg-light rounded shadow-sm">
            <input type="hidden" name="nonce" value="<?php echo esc_attr($nonce); ?>" />

            <div class="oc3ailab-agent-box oc3ailab-agent-readability">
                <h3><?php echo esc_html(self::get_agent_label()); ?><span style="color:#dc3545;"> <?php esc_html_e('It does not work with Elementor and WPBakery!', 'oc3-ai-lab'); ?></span></h3>

                <div class="form-group">
                    <label><?php esc_html_e('Select Post/Page', 'oc3-ai-lab'); ?></label>
                    <select name="post_id" class="form-control">
                        <option value="0"><?php esc_html_e('— Select —', 'oc3-ai-lab'); ?></option>
                        <?php foreach ($posts as $p): ?>
                            <option value="<?php echo esc_attr((int) $p->ID); ?>" <?php selected((int) $selected_post_id, (int) $p->ID); ?>>
                                <?php echo esc_html($p->post_title ? $p->post_title : ('#' . (int) $p->ID)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label><?php esc_html_e('Flesch threshold (rewrite if below)', 'oc3-ai-lab'); ?></label>
                    <input type="number" name="threshold" class="form-control"
                           value="<?php echo esc_attr((int) $threshold); ?>" min="0" max="120" />
                </div>
                        <div class="form-group">
                                <label for="provider" class="form-label fw-bold">Select Provider</label>
                                <select name="provider" id="oc3ailab_ag_provider" class="form-select" onchange="oc3ailabTurnAgProvider('oc3ailab_ag_provider');">
                                    <?php
                                    $oc3ailab_providers = Oc3ailab_AgentUtils::get_providers();
                                    foreach ($oc3ailab_providers as $oc3ailab_p=>$oc3ailab_plabel) :
                                        ?>
                                            <option value="<?php echo esc_attr($oc3ailab_p); ?>" <?php selected($oc3ailab_p, $provider); ?>>
                                            <?php echo esc_html($oc3ailab_plabel); ?>
                                            </option>
                                            <?php endforeach; ?>
                                    </select>
                        </div>
                <?php 
                $displayed_1 = ($provider == 1)? '':'display:none;';
                ?>
                <!-- Model Selection -->
                <div class="form-group oc3ailab_ag_panel_1" style="<?php echo esc_attr($displayed_1);  ?>">
                                <label for="model" class="form-label fw-bold">Select Model</label>
                                <select name="model" id="model" class="form-select">
                                    <?php
                                    $models = Oc3ailab_AgentUtils::get_models();
                                    foreach ($models as $m) :
                                        ?>
                                            <option value="<?php echo esc_attr($m); ?>" <?php selected($m, $model); ?>>
                                            <?php echo esc_html($m); ?>
                                            </option>
                                            <?php endforeach; ?>
                                    </select>
                        </div>
                    <?php 
                        $displayed_2 = ($provider == 2)? '':'display:none;';
                    ?>    
                <div class="form-group oc3ailab_ag_panel_2"  style="<?php echo esc_attr($displayed_2);  ?>">
                                <label for="model" class="form-label fw-bold">Select Model</label>
                                <select name="model" id="model" class="form-select">
                                    <?php
                                    $models = Oc3ailab_AgentUtils::get_models_by_provider(2);
                                    foreach ($models as $m) :
                                        ?>
                                            <option value="<?php echo esc_attr($m); ?>" <?php selected($m, $model); ?>>
                                            <?php echo esc_html($m); ?>
                                            </option>
                                            <?php endforeach; ?>
                                    </select>
                        </div>
                        <?php 
                            $displayed_3 = ($provider == 3)? '':'display:none;';
                        ?>  
                <div class="form-group oc3ailab_ag_panel_3"  style="<?php echo esc_attr($displayed_3);  ?>">
                                <label for="model" class="form-label fw-bold">Select Model</label>
                                <select name="model" id="model" class="form-select">
                                    <?php
                                    $models = Oc3ailab_AgentUtils::get_models_by_provider(3);
                                    foreach ($models as $m) :
                                        ?>
                                            <option value="<?php echo esc_attr($m); ?>" <?php selected($m, $model); ?>>
                                            <?php echo esc_html($m); ?>
                                            </option>
                                            <?php endforeach; ?>
                                    </select>
                        </div>
                        <?php 
                            $displayed_4 = ($provider == 4)? '':'display:none;';
                        ?>  
                        <div class="form-group oc3ailab_ag_panel_4" style="<?php echo esc_attr($displayed_4);  ?>">
                                <label for="model" class="form-label fw-bold">Select Model</label>
                                <select name="model" id="model" class="form-select">
                                    <?php
                                    $models = Oc3ailab_AgentUtils::get_models_by_provider(4);
                                    foreach ($models as $m) :
                                        ?>
                                            <option value="<?php echo esc_attr($m); ?>" <?php selected($m, $model); ?>>
                                            <?php echo esc_html($m); ?>
                                            </option>
                                            <?php endforeach; ?>
                                    </select>
                        </div>

                <div class="form-group">
                    <label><?php esc_html_e('Timeout (seconds)', 'oc3-ai-lab'); ?></label>
                    <input type="number" name="timeout" class="form-control"
                           value="<?php echo esc_attr((int) $timeout); ?>" min="10" max="600" />
                </div>

                <div class="form-group">
                    <label><?php esc_html_e('Optional custom instructions (Will be added to main instruction. You can leave it empty.)', 'oc3-ai-lab'); ?></label>
                    <textarea name="custom_prompt" class="form-control" rows="4"
                              placeholder="<?php echo esc_attr__('e.g., Keep brand voice formal. Keep headings unchanged.', 'oc3-ai-lab'); ?>"><?php
                        echo esc_textarea($custom_prompt);
                        ?></textarea>
                </div>

                <div class="form-group">
                    <label style="display:inline-block;">
                        <input type="checkbox" name="in_queue" value="1" <?php checked((int) $in_queue, 1); ?> />
                        <?php esc_html_e('Queue the task (recommended). Requires agent cron processing to be enabled. ', 'oc3-ai-lab'); ?>
                    </label>
                </div>
                <?php if (false) { ?>
                    <label><input type="checkbox" name="dry_run" value="1" checked> <?php esc_html_e('Dry run (preview only)', 'oc3-ai-lab'); ?></label>
                <?php } ?>
                <br>
                <?php
                $checked = '';
                if (isset($opts['create_preview_draft']) && is_numeric($opts['create_preview_draft']) && $opts['create_preview_draft'] > 0) {
                    $checked = ' checked ';
                }
                ?>
                <label>
                    <input type="checkbox" name="create_preview_draft" value="1" <?php echo esc_html($checked); ?> />
                    <?php esc_html_e('Create a draft preview post (view with theme styling)', 'oc3-ai-lab'); ?>
                </label>
                <button type="submit" class="button button-primary">
                    <?php esc_html_e('Analyze & Rewrite (if needed)', 'oc3-ai-lab'); ?>
                </button>

                <div class="oc3ailab-seo-output" style="margin-top:10px;"></div>
                <div class="oc3ailab-agent-status" style="margin-top:10px;"></div>
            </div>
        </form>
        <?php
    }
    
    


    public static function handle_ajax_create_task() {

        $handled = apply_filters('oc3ailab_ajax_create_task_takeover', false, self::class);

        if ($handled) {
            // The handler should have called wp_send_json_*() and exited.
            wp_die();
        }
        // Basic capability check for admin-side usage; adjust if  parent plugin does different gating
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(['message' => 'Insufficient permissions.'], 403);
        }

        $nonce = isset($_POST['nonce']) ? (string) $_POST['nonce'] : '';
        $is_admin = is_admin();
        $nonce_action = $is_admin ? Oc3ailab_AgentUtils::$nonce_action_admin : Oc3ailab_AgentUtils::$nonce_action_frontend;
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], $nonce_action)) {
            $msg = esc_html__('Security issue (invalid nonce)', 'oc3-ai-lab');
            wp_send_json_error(['error' => $msg, 'message' => $msg]);
        }

        $has_access = Oc3ailab_AgentUtils::check_tasks_access();
        if (!$has_access) {
            $msg = esc_html__('Access denied', 'oc3-ai-lab');
            wp_send_json_error(['error' => $msg]);
        }

        $post_id = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
        if (!$post_id) {
            wp_send_json_error(['message' => 'Missing post_id.'], 400);
        }

        $threshold = isset($_POST['threshold']) ? (int) $_POST['threshold'] : (int) self::$default_threshold;
        $model = isset($_POST['model']) ? sanitize_text_field((string) $_POST['model']) : (string) self::$default_model;
        $timeout = isset($_POST['timeout']) ? (int) $_POST['timeout'] : (int) self::$default_timeout;
        $provider =  isset($_POST['provider']) ? (int) $_POST['provider'] : (int) self::$default_provider;
        $custom_prompt = isset($_POST['custom_prompt']) ? (string) wp_unslash($_POST['custom_prompt']) : '';
        $custom_prompt = wp_strip_all_tags($custom_prompt);

        $id_user = get_current_user_id();
        $dry_run = 1; //isset($_POST['dry_run']) ? (int) $_POST['dry_run'] : 0;
        $create_preview_draft = isset($_POST['create_preview_draft']) ? (int) $_POST['create_preview_draft'] : 0;
        // Store agent options
        $agent_options = [
            'threshold' => $threshold,
            'provider' => $provider,
            'model' => $model,
            'timeout' => $timeout,
            'dry_run' => $dry_run ? 1 : 0,
            'create_preview_draft' => $create_preview_draft ? 1 : 0,
        ];
        $in_queue = isset($_POST['in_queue']) && $_POST['in_queue'] === '1' ? 1 : 0;
        // Create / upsert task (pattern from  existing agent)
        $task_id = self::create_task($id_user, $post_id, 0, '', 'openaichatcompletions', 'default', $in_queue, $agent_options);

        if (!$task_id) {
            wp_send_json_error(['message' => 'Failed to create task.'], 500);
        }

        // Save the user message (optional custom instructions) into message history
        if ($custom_prompt !== '') {
            Oc3ailab_MessageHelper::upsert_user_payload((int)$task_id, array(
                'custom_prompt'        => $custom_prompt,
            ));
        }

        wp_send_json_success([
            'task_id' => (int) $task_id,
            'message' => 'Task queued.',
        ]);
    }

    /**
     * Clone of  create_task upsert style (one task per agent+post+user is a sane default).
     * Adjust matching logic if  parent plugin uses different uniqueness.
     */
    public static function create_task(
            $id_user,
            $post_id,
            $chat_bot_id = 0,
            $chat_id = '',
            $provider = '1',
            $view = 'default',
            $in_queue = 1,
            $agent_options = []
    ) {
        global $wpdb;

        $table = $wpdb->prefix . 'oc3ailab_tasks';
        $now = current_time('mysql');

        $agent_class = __CLASS__;
        $agent_label = self::get_agent_label();
        $existing = self::get_first_task_by_agent_class($agent_class);
        $data = [
            'post_id' => (int) $post_id,
            'agent_class' => (string) $agent_class,
            'step_plan' => wp_json_encode(self::$step_plan),
            'step_index' => 0,
            'id_user' => (int) $id_user,
            'chat_bot_id' => (int) $chat_bot_id,
            'chat_id' => (string) $chat_id,
            'provider' => (string) $provider,
            'view' => (string) $view,
            'in_queue' => (int) $in_queue,
            'updated_at' => (string) $now,
            'agent_options' => wp_json_encode($agent_options),
            'agent_label' => (string) $agent_label,
        ];

        if ($existing && !empty($existing->id)) {
            $updated = $wpdb->update(
                    $table,
                    $data,
                    ['id' => (int) $existing->id],
                    [
                        '%d', '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s',
                    ],
                    ['%d']
            );
            return ($updated === false) ? 0 : (int) $existing->id;
        }

        // Insert new
        $data['created_at'] = $now;
        $data['status'] = $data['progress'] = 'queued';

        $inserted = $wpdb->insert(
                $table,
                $data,
                [
                    '%d', // post_id
                    '%s', // agent_class
                    '%s', // step_plan
                    '%d', // step_index
                    '%d', // id_user
                    '%d', // chat_bot_id
                    '%s', // chat_id
                    '%s', // provider
                    '%s', // view
                    '%d', // in_queue
                    '%s', // updated_at
                    '%s', // agent_options
                    '%s', // agent_label
                    '%s', // created_at
                    '%s', // status
                    '%s', // progress
                ]
        );

        return $inserted ? (int) $wpdb->insert_id : 0;
    }

    public static function register_hooks() {

        add_action('wp_ajax_oc3ailab_seo_readability_rewrite_agent_create_task', [__CLASS__, 'handle_ajax_create_task']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue_assets']);
        add_action('wp_enqueue_scripts', [self::class, 'enqueue_assets']);
        add_action('wp_ajax_oc3ailab_readability_apply_preview', [__CLASS__, 'handle_ajax_apply_preview']);
        add_action('wp_ajax_nopriv_oc3ailab_readability_apply_preview', [__CLASS__, 'handle_ajax_apply_preview']);
    }

    public static function get_meta(): array {

        $manifest = Oc3ailab_AgentUtils::read_manifest(dirname(__FILE__) . 'manifest.json');
        return [
            'description' => esc_html__('SEO Readability Rewrite (Structure-Preserving).  It does not work with Elementor and Gutenberg!', 'oc3-ai-lab'),
            'agent_class' => self::class,
            'step_plan' => self::$step_plan,
            'display_name' => self::get_display_name(),
            'label' => self::get_agent_label(),
            'options' => [],
            'slug' => self::get_agent_slug(),
            'tools' => [],
            'manifest_json' => $manifest,
            'tosagreed' => 1,
            'base_dir' => dirname(__FILE__),
            'id' => '1'
        ];
    }

    public static function get_display_name(): string {
        return 'SEO Readability Rewrite (Structure-Preserving).  ';
    }

    public static function init_db() {

        global $wpdb;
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
                    'in_queue' => 1,
                    'agent_options' => wp_json_encode(array(
                        'model' => 'gpt-4o',
                        'timeout' => 100,
                        'dry_run' => 1,
                    )),
                    'agent_label' => esc_html__('SEO Readability Rewrite (Structure-Preserving)  ', 'oc3-ai-lab'),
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

    public static function enqueue_assets() {
        if (!isset($_GET['page']) || strpos((string) $_GET['page'], 'oc3ailab_agent') !== 0) {
            return;
        }
        $script_url = OC3AILAB_URL . '/lib/agents/addons/seo-readability-rewrite-agent/assets/js/seo-readability-rewrite-agent.js';
        //var_dump($script_url);
        //die();
        wp_enqueue_script(
                'oc3ailab-seo-readability-rewrite',
                $script_url,
                ['jquery'],
                '1.8.13',
                true
        );
    }

    protected function get_threshold_from_options(): int {
        $opts = $this->get_agent_options();
        $threshold = isset($opts['threshold']) ? (int) $opts['threshold'] : (int) self::$default_threshold;

        // Clamp to reasonable bounds
        if ($threshold < 0) {
            $threshold = 0;
        }
        if ($threshold > 120) {
            $threshold = 120;
        }

        return $threshold;
    }

    /**
     * Create or update a draft "preview copy" post for rewritten content.
     *
     * Stores linkage in post meta:
     *  - _oc3ailab_preview_of  => original post ID
     *  - _oc3ailab_preview_agent => agent class (static::class)
     *
     * Returns array with:
     *  - preview_post_id
     *  - edit_link
     *  - preview_link
     *  - created (bool)
     */
    protected static function upsert_preview_draft(WP_Post $original_post, string $rewritten_html, int $user_id): array {
        $original_id = (int) $original_post->ID;
        $agent_class = static::class;
        if (!post_type_supports($original_post->post_type, 'editor')) {
            throw new Exception('Post type does not support editor.');
        }
        // Find existing preview draft for this original + agent
        $q = new WP_Query([
            'post_type' => $original_post->post_type,
            'post_status' => ['draft', 'pending', 'private'],
            'posts_per_page' => 1,
            'fields' => 'ids',
            'no_found_rows' => true,
            'ignore_sticky_posts' => true,
            'suppress_filters' => false,
            'meta_query' => [
                [
                    'key' => '_oc3ailab_preview_of',
                    'value' => $original_id,
                    'compare' => '=',
                ],
                [
                    'key' => '_oc3ailab_preview_agent',
                    'value' => $agent_class,
                    'compare' => '=',
                ],
            ],
        ]);

        $existing_id = (!empty($q->posts) && is_array($q->posts)) ? (int) $q->posts[0] : 0;

        $title = (string) get_the_title($original_post);
        $preview_title = sprintf(
                /* translators: %s is the original post title */
                __('%s (Rewrite Preview)', 'oc3-ai-lab'),
                $title
        );
        $author_id = 0;
        if ($user_id > 0) {
            $author_id = $user_id;
        } else {
            $author_id = (int) $original_post->post_author;
            if ($author_id <= 0) {
                // fallback to current user if any, else to first admin
                $author_id = get_current_user_id();
                if ($author_id <= 0) {
                    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ids']);
                    $author_id = !empty($admins) ? (int) $admins[0] : 0;
                }
            }
        }


        $postarr = [
            'post_type' => $original_post->post_type,
            'post_status' => 'draft',
            'post_title' => $preview_title,
            'post_content' => $rewritten_html,
            'post_author' => $author_id,
            // Keep same parent (useful for pages / hierarchical types)
            'post_parent' => (int) $original_post->post_parent,
        ];

        $created = false;

        if ($existing_id > 0) {
            $postarr['ID'] = $existing_id;
            $res = wp_update_post($postarr, true);
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            if (is_wp_error($res)) {
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                throw new Exception('Failed to update preview draft: ' . $res->get_error_message());
            }
            $preview_id = (int) $existing_id;
        } else {
            $res = wp_insert_post($postarr, true);
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            if (is_wp_error($res)) {
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                throw new Exception('Failed to create preview draft: ' . $res->get_error_message());
            }
            $preview_id = (int) $res;
            $created = true;

            // Store linkage metas only when first created (safe to update too, but not necessary)
            update_post_meta($preview_id, '_oc3ailab_preview_of', $original_id);
            update_post_meta($preview_id, '_oc3ailab_preview_agent', $agent_class);
        }
        update_post_meta($preview_id, '_oc3ailab_preview_updated_at', current_time('mysql'));

        // Ensure linkage meta exists even if someone deleted it
        if ((int) get_post_meta($preview_id, '_oc3ailab_preview_of', true) !== $original_id) {
            update_post_meta($preview_id, '_oc3ailab_preview_of', $original_id);
        }
        if ((string) get_post_meta($preview_id, '_oc3ailab_preview_agent', true) !== $agent_class) {
            update_post_meta($preview_id, '_oc3ailab_preview_agent', $agent_class);
        }

        $edit_link = get_edit_post_link($preview_id, 'raw');
        if (!is_string($edit_link)) {
            $edit_link = '';
        }

        // Draft preview link (renders with theme)
        $preview_link = get_preview_post_link($preview_id);
        if (!is_string($preview_link)) {
            $preview_link = '';
        }

        return [
            'preview_post_id' => $preview_id,
            'edit_link' => $edit_link,
            'preview_link' => $preview_link,
            'created' => $created,
        ];
    }

    public static function handle_ajax_apply_preview() {
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(['message' => esc_html__('Insufficient permissions.', 'oc3-ai-lab')], 403);
        }

        $nonce_action = is_admin() ? Oc3ailab_AgentUtils::$nonce_action_admin : Oc3ailab_AgentUtils::$nonce_action_frontend;
        if (!isset($_POST['nonce']) || !wp_verify_nonce((string) $_POST['nonce'], $nonce_action)) {
            $msg = esc_html__('Security issue (invalid nonce)', 'oc3-ai-lab');
            wp_send_json_error(['message' => $msg, 'error' => $msg], 400);
        }

        $task_id = isset($_POST['task_id']) ? (int) $_POST['task_id'] : 0;
        $post_id = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
        $preview_hash = isset($_POST['preview_hash']) ? (string) $_POST['preview_hash'] : '';

        if (!$task_id || !$post_id || $preview_hash === '') {
            wp_send_json_error(['message' => esc_html__('Missing parameters.', 'oc3-ai-lab')], 400);
        }

        // Access control ( existing helper)
        if (!Oc3ailab_AgentUtils::check_task_access($task_id)) {
            wp_send_json_error(['message' => esc_html__('Permission denied.', 'oc3-ai-lab')], 403);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'oc3ailab_tasks';
        $task = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $task_id));
        if (!$task) {
            wp_send_json_error(['message' => esc_html__('Task not found.', 'oc3-ai-lab')], 404);
        }
        if ((int) $task->post_id !== (int) $post_id) {
            wp_send_json_error(['message' => esc_html__('Post mismatch.', 'oc3-ai-lab')], 409);
        }

        // Load result JSON
        $result = json_decode((string) ($task->result ?? '{}'), true);
        $step = $result['steps']['rewrite_if_needed'] ?? [];

        $preview_html = isset($step['preview_html']) ? (string) $step['preview_html'] : '';
        if ($preview_html === '') {
            // fallback: if didn't store preview_html,  could fetch from preview_post_id here
            wp_send_json_error(['message' => esc_html__('No preview HTML available to apply. Please rerun preview.', 'oc3-ai-lab')], 400);
        }

        // Verify hash matches what user reviewed
        if (hash('sha256', $preview_html) !== $preview_hash) {
            wp_send_json_error(['message' => esc_html__('Preview mismatch. Please regenerate preview.', 'oc3-ai-lab')], 409);
        }

        // Save revision + update original
        wp_save_post_revision($post_id);

        $res = wp_update_post([
            'ID' => $post_id,
            'post_content' => $preview_html,
                ], true);

        if (is_wp_error($res)) {
            wp_send_json_error(['message' => esc_html__('Failed to update post: ', 'oc3-ai-lab') . $res->get_error_message()], 500);
        }

        wp_send_json_success([
            'message' => esc_html__('Changes applied to the original post.', 'oc3-ai-lab'),
        ]);
    }

    /**
     * Language-agnostic readability judgement via LLM.
     * Returns array:
     *  - score (0..100 int|null)
     *  - needs_rewrite (bool)
     *  - reasons (string[])
     *  - rewrite_goal (string)
     */
    protected function ask_llm_readability_judgement(
            string $text,
            string $language,
            int $threshold,
            int $provider,
            string $model,
            int $timeout
    ): array {
        $text = trim($text);
        if ($text === '') {
            return [
                'score' => null,
                'needs_rewrite' => false,
                'reasons' => [__('Empty text.', 'oc3-ai-lab')],
                'rewrite_goal' => '',
            ];
        }

        // Cost guard: judgement doesn't need the whole book
        $max_chars = 12000;
        if (mb_strlen($text) > $max_chars) {
            $text = mb_substr($text, 0, $max_chars);
        }

        $lang_hint = $language !== '' ? $language : 'unknown';

        $system = "You are a strict readability evaluator.\n"
                . "Return ONLY valid JSON (no markdown, no extra text).\n";

        $user = "Evaluate readability for the following text.\n\n"
                . "Language: {$lang_hint}\n"
                . "Target minimum score: {$threshold} (0-100)\n\n"
                . "Return JSON object with keys:\n"
                . " - score: integer 0-100 (higher = easier)\n"
                . " - needs_rewrite: boolean (true if score < target OR clarity issues are severe)\n"
                . " - reasons: array of 3-6 short reasons\n"
                . " - rewrite_goal: one short sentence describing how to rewrite WITHOUT changing meaning\n\n"
                . "TEXT:\n" . $text;

        $prompt = $system . "\n\n" . $user;

        $json = $this->call_llm_json_prompt($prompt, $provider, $model, $timeout);

        // Normalize/validate
        $score = null;
        if (isset($json['score']) && is_numeric($json['score'])) {
            $score = (int) $json['score'];
            if ($score < 0) {
                $score = 0;
            }
            if ($score > 100) {
                $score = 100;
            }
        }

        $needs = false;
        if (isset($json['needs_rewrite'])) {
            $needs = (bool) $json['needs_rewrite'];
        } elseif ($score !== null) {
            $needs = ($score < $threshold);
        }

        $reasons = [];
        if (isset($json['reasons']) && is_array($json['reasons'])) {
            foreach ($json['reasons'] as $r) {
                if (is_string($r) && trim($r) !== '') {
                    $reasons[] = trim($r);
                }
            }
        }

        $rewrite_goal = '';
        if (isset($json['rewrite_goal']) && is_string($json['rewrite_goal'])) {
            $rewrite_goal = trim($json['rewrite_goal']);
        }

        return [
            'score' => $score,
            'needs_rewrite' => $needs,
            'reasons' => $reasons,
            'rewrite_goal' => $rewrite_goal,
        ];
    }

    /**
     * Call  LLM provider and force a JSON response.
     * Replace internals with  existing OpenAI/provider call.
     */
    protected function call_llm_json(string $system, string $user, int $provider,  string $model, int $timeout): array {

        $call_obj = new stdClass();
        $call_obj->model = $model;
        $call_obj->timeout = $timeout;

        // If  ToolRunner expects a prompt only:
        //   $call_obj->prompt = $system . "\n\n" . $user;
        // If it supports messages, pass them (adjust to  parent plugin conventions).
        $call_obj->prompt = $system . "\n\n" . $user;
        

        $result = Oc3ailab_AgentUtils::call_llm_request($call_obj, $provider);
        $raw = (string) ($result['response'] ?? '');

        $raw = trim((string) $raw);

        // Try decode
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Fallback: try to extract first {...} JSON object if model added extra text
        $start = strpos($raw, '{');
        $end = strrpos($raw, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $maybe = substr($raw, $start, $end - $start + 1);
            $decoded = json_decode($maybe, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [
            'score' => null,
            'needs_rewrite' => false,
            'reasons' => [__('Failed to parse LLM JSON response.', 'oc3-ai-lab')],
            'rewrite_goal' => '',
        ];
    }

    /**
     * Call LLM via ToolRunner and parse JSON object response.
     */
    protected function call_llm_json_prompt(string $prompt, int $provider, string $model, int $timeout): array {
        $call_obj = new stdClass();
        $call_obj->model = $model;
        $call_obj->timeout = $timeout;
        $call_obj->prompt = $prompt;
        

        $result = Oc3ailab_AgentUtils::call_llm_request($call_obj, $provider);
        $raw = trim((string) ($result['response'] ?? ''));

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Salvage: extract first {...} if model wrapped text
        $start = strpos($raw, '{');
        $end = strrpos($raw, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $maybe = substr($raw, $start, $end - $start + 1);
            $decoded = json_decode($maybe, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [
            'score' => null,
            'needs_rewrite' => false,
            'reasons' => [__('Failed to parse LLM JSON response.', 'oc3-ai-lab') . ' ' . esc_html($raw)],
            'rewrite_goal' => '',
        ];
    }
    
    /**
     * Validate whether the agent can start (has required user inputs).
     *
     * Required fields:
     *  - post_id (task->post_id)
     *  - threshold (agent_options['threshold'] OR payload['threshold'])
     *  - model (agent_options['model'])
     *
     * @return array{can_continue:bool,step_message:string}
     */
    public function can_start(): array {
        $errors = [];

        $post_id = (int) ($this->task->post_id ?? 0);
        if ($post_id <= 0) {
            $errors[] = esc_html__('Post/Page is required.', 'oc3-ai-lab');
        } else {
            $p = get_post($post_id);
            if (!$p) {
                $errors[] = esc_html__('Selected post/page was not found.', 'oc3-ai-lab');
            } elseif (!current_user_can('edit_post', $post_id)) {
                $errors[] = esc_html__('You do not have permission to edit the selected post/page.', 'oc3-ai-lab');
            }
        }

        // Options and payload (payload used in  plugin patterns)
        $opts = $this->get_agent_options();
        if (!is_array($opts)) {
            $opts = [];
        }

        $threshold = 0;

        // Prefer agent_options
        if (isset($opts['threshold']) && is_numeric($opts['threshold'])) {
            $threshold = (int) $opts['threshold'];
        } else {
            // Fallback: latest user payload (if  store threshold there)
            $payload = Oc3ailab_MessageHelper::get_latest_user_payload((int) ($this->task->id ?? 0));
            if (is_array($payload) && isset($payload['threshold']) && is_numeric($payload['threshold'])) {
                $threshold = (int) $payload['threshold'];
            }
        }

        if ($threshold <= 0) {
            $errors[] = esc_html__('Flesch threshold is required.', 'oc3-ai-lab');
        } elseif ($threshold < 0 || $threshold > 120) {
            $errors[] = esc_html__('Flesch threshold must be between 0 and 120.', 'oc3-ai-lab');
        }

        $model = '';
        if (isset($opts['model'])) {
            $model = trim((string) $opts['model']);
        }
        if ($model === '') {
            $errors[] = esc_html__('Model is required.', 'oc3-ai-lab');
        }

        if (!empty($errors)) {
            // One message string for UI/step status
            $msg = esc_html__('Cannot start: ', 'oc3-ai-lab') . implode(' ', $errors).' '. esc_html__('Click edit button to finish task configuration.', 'oc3-ai-lab');

            return [
                'can_continue' => false,
                'step_message' => $msg,
            ];
        }

        return [
            'can_continue' => true,
            'step_message' => '',
        ];
    }
}
