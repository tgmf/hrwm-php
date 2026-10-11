<?php
// classes/GamificationReporter.php

class GamificationReporter
{
    private $objData;
    private $objGamificationModule;
    private $objScenarios;
    private $objPinnedMessagePoster;
    private $objSubscribers;
    private $objBots;
    private $config;

    public function __construct(
        $config,
        $objData,
        $objGamificationModule,
        $objScenarios,
        $objPinnedMessagePoster,
        $objSubscribers,
        $objBots
    ) {
        $this->config                 = $config;
        $this->objData                = $objData;
        $this->objGamificationModule  = $objGamificationModule;
        $this->objScenarios           = $objScenarios;
        $this->objPinnedMessagePoster = $objPinnedMessagePoster;
        $this->objSubscribers         = $objSubscribers;
        $this->objBots                = $objBots;
    }

    /**
     * Main entry point — called by cron per bot.
     * Loops all gamification blocks for the bot, ranks subscribers, posts/updates.
     *
     * @param string $bot_token  Telegram bot token
     * @param int    $id_bot     Bot ID
     */
    public function generateGamificationReport(string $bot_token, int $id_bot): void
    {
        $blocks = $this->objGamificationModule->getGamificationBlocksForBot($id_bot);

        if (empty($blocks)) {
            logEvent('[GamificationReporter] No gamification blocks found', ['id_bot' => $id_bot], 'WARNING');
            return;
        }

        foreach ($blocks as $block) {
            try {
                $id_scenario  = $block['id_scenario'];
                $settings = $this->objScenarios->getSettings($id_scenario);
                $destinations = ReportingHelper::parseDestinations($block['destinations'] ?: $settings['destinations'] ?? '', $settings);

                if (empty($destinations)) {
                    logEvent('[GamificationReporter] No destinations resolved', [
                        'id_bot'    => $id_bot,
                        'state_key' => $block['state_key'],
                    ], 'WARNING');
                    continue;
                }

                $rows = $this->fetchRankedSubscribers($id_bot, $block);
                $ranked = $this->assignRanks($rows);
                $rendered_text = $this->renderLeaderboardText($block, $ranked);

                // Keyed by state_key (unique per block placement), not id_config — the
                // same reusable config can be dropped into multiple blocks, even within
                // the same scenario, and each placement needs its own pinned message.
                $message_type = 'gamification_' . $id_scenario . '_' . $block['state_key'];

                foreach ($destinations as $dest) {
                    $this->objPinnedMessagePoster->postOrUpdate(
                        $bot_token,
                        $id_bot,
                        $dest['chat_id'],
                        $message_type,
                        $rendered_text,
                        $dest['thread_id'],
                        (int)$id_scenario
                    );
                }
            } catch (Exception $e) {
                logEvent('[GamificationReporter] Error processing block', [
                    'state_key' => $block['state_key'],
                    'error'     => $e->getMessage(),
                ], 'ERROR');
            }
        }
    }

    /**
     * Runs the audience/ranking query for a single block (spec §4/§6): either
     * subscribers of the block's own scenario (default), or — when a subscriber group
     * is configured on the block — the group's members, each scored from their own
     * currently active scenario. Either way: scored by the configured
     * scenario_variables path, filtered by the config's period window, ordered and
     * capped by the config's settings.
     */
    private function fetchRankedSubscribers(int $id_bot, array $block): array
    {
        $json_path = '$.' . $block['variable_tag'] . '.' . $block['variable_name'];
        $order_direction = strtoupper($block['order_direction']) === 'ASC' ? 'ASC' : 'DESC';
        $result_limit = max(1, (int)$block['result_limit']);

        [$period_from, $period_to] = $this->computePeriodRange(
            $block['period_type'],
            $block['period_start'],
            $block['period_end']
        );

        return !empty($block['id_group'])
            ? $this->fetchRankedSubscribersFromGroup($id_bot, $block, $json_path, $order_direction, $result_limit, $period_from, $period_to)
            : $this->fetchRankedSubscribersOwnScenario($id_bot, $block, $json_path, $order_direction, $result_limit, $period_from, $period_to);
    }

    private function fetchRankedSubscribersOwnScenario(
        int $id_bot,
        array $block,
        string $json_path,
        string $order_direction,
        int $result_limit,
        ?string $period_from,
        ?string $period_to
    ): array {
        $sql = 'SELECT
                f.chat_id, s.first_name, s.user_name,
                CAST(JSON_UNQUOTE(JSON_EXTRACT(f.scenario_variables, :json_path)) AS DECIMAL(10,2)) AS score
            FROM fsm_subscribers f
            JOIN subscribers s ON s.chat_id = f.chat_id AND s.id_bot = :id_bot
            WHERE f.id_scenario = :id_scenario
              AND JSON_EXTRACT(f.scenario_variables, :json_path2) IS NOT NULL';

        $params = [
            ':json_path'   => $json_path,
            ':json_path2'  => $json_path,
            ':id_bot'      => $id_bot,
            ':id_scenario' => $block['id_scenario'],
        ];

        if ($period_from !== null && $period_to !== null) {
            $sql .= ' AND s.date_time_created BETWEEN :period_from AND :period_to';
            $params[':period_from'] = $period_from;
            $params[':period_to']   = $period_to;
        }

        // result_limit is cast to int above, safe to interpolate directly (no parameterized LIMIT elsewhere in this codebase)
        $sql .= ' ORDER BY score ' . $order_direction . ' LIMIT ' . $result_limit;

        return $this->objData->Query($sql, $params, true, true) ?: [];
    }

    /**
     * Group-scoped audience (spec §6): ranks a subscriber group's members instead of
     * the block's own scenario. Reuses the shared filter engine via
     * Subscribers::buildFilterQueryParts (a thin wrapper around the private
     * buildAdvancedQuery()) so the full $or/tag-aware/scenario_variable_* filter DSL
     * works here exactly as it does for bulk messages / the subscribers page — no
     * filter logic is duplicated. Destinations/token still come from the block's own
     * scenario elsewhere in this class; this only changes who gets scored.
     */
    private function fetchRankedSubscribersFromGroup(
        int $id_bot,
        array $block,
        string $json_path,
        string $order_direction,
        int $result_limit,
        ?string $period_from,
        ?string $period_to
    ): array {
        $bot_info = $this->objBots->getAllAboutBot($id_bot);
        $id_user = $bot_info['id_user'] ?? null;
        if (empty($id_user)) {
            logEvent('[GamificationReporter] Cannot resolve bot owner for group audience', ['id_bot' => $id_bot], 'WARNING');
            return [];
        }

        $group = $this->objSubscribers->getGroup($id_user, $block['id_group']);
        if (empty($group)) {
            logEvent('[GamificationReporter] Group not found (deleted?)', ['id_group' => $block['id_group']], 'WARNING');
            return [];
        }

        $criteria = json_decode($group['filter_criteria'], true);
        if (!is_array($criteria)) $criteria = [];

        // Config's period_type sets the registration-date window, unless the group's
        // own saved filter already defines one explicitly — the group's choice wins.
        if ($period_from !== null && $period_to !== null
            && !isset($criteria['date_time_created_from']) && !isset($criteria['date_time_created_to'])) {
            $criteria['date_time_created_from'] = $period_from;
            $criteria['date_time_created_to']   = $period_to;
        }

        $built = $this->objSubscribers->buildFilterQueryParts($criteria, $id_user);

        // buildFilterQueryParts already adds this exact join (alias 'f') when the
        // group's own criteria use a tag-aware/scenario_variable_*/current_state
        // field — only add it ourselves when it isn't already there.
        $joins = $built['joins'];
        if (!isset($joins['f'])) {
            $joins['f'] = 'LEFT JOIN fsm_subscribers f ON f.chat_id = s.chat_id AND f.id_scenario = sc.id_scenario';
        }

        $sql = 'SELECT DISTINCT
                s.chat_id, s.first_name, s.user_name,
                CAST(JSON_UNQUOTE(JSON_EXTRACT(f.scenario_variables, :json_path)) AS DECIMAL(10,2)) AS score
            FROM subscribers s
            LEFT JOIN scenarios sc ON sc.id_bot = s.id_bot
            ' . implode(' ', $joins) . '
            WHERE ' . implode(' AND ', $built['where_clauses']) . '
              AND JSON_EXTRACT(f.scenario_variables, :json_path2) IS NOT NULL';

        $params = array_merge($built['params'], [
            ':json_path'  => $json_path,
            ':json_path2' => $json_path,
        ]);

        $sql .= ' ORDER BY score ' . $order_direction . ' LIMIT ' . $result_limit;

        return $this->objData->Query($sql, $params, true, true) ?: [];
    }

    /**
     * Resolves a config's period_type into a [from, to] datetime range for filtering
     * subscribers by registration date. Returns [null, null] for 'full' (no filter).
     * Mirrors spec §4 period semantics — filters by date_time_created, not a
     * point-in-time score reconstruction (scenario_variables has no history).
     *
     * 'last_week'/'last_month' are rolling windows (N days back from now).
     * 'current_week'/'previous_week' and 'current_month'/'previous_month' are
     * calendar-aligned instead — weeks start Monday, months start on the 1st.
     * 'current_*' runs through now; 'previous_*' is a fully closed period (through
     * the end of that week/month).
     */
    private function computePeriodRange(string $period_type, ?string $period_start, ?string $period_end): array
    {
        $now = date('Y-m-d H:i:s');
        switch ($period_type) {
            case 'static':
                // period_end is a date (from <input type="date">) — include that whole day
                return [
                    $period_start ?: null,
                    $period_end ? date('Y-m-d 23:59:59', strtotime($period_end)) : null,
                ];
            case 'last_week':
                return [date('Y-m-d H:i:s', strtotime('-7 days')), $now];
            case 'last_month':
                return [date('Y-m-d H:i:s', strtotime('-30 days')), $now];
            case 'current_week':
                return [date('Y-m-d 00:00:00', strtotime('monday this week')), $now];
            case 'previous_week':
                return [
                    date('Y-m-d 00:00:00', strtotime('monday last week')),
                    date('Y-m-d 23:59:59', strtotime('sunday last week')),
                ];
            case 'current_month':
                return [date('Y-m-01 00:00:00'), $now];
            case 'previous_month':
                return [
                    date('Y-m-01 00:00:00', strtotime('first day of last month')),
                    date('Y-m-t 23:59:59', strtotime('last month')),
                ];
            case 'start_of_year':
                return [date('Y') . '-01-01 00:00:00', $now];
            case 'last_year':
                return [date('Y-m-d H:i:s', strtotime('-365 days')), $now];
            case 'full':
            default:
                return [null, null];
        }
    }

    /**
     * Assigns dense ranks (1,1,2,3 — tied scores share a rank, next distinct score is
     * always previous rank + 1, regardless of how many rows were tied). Rows are
     * already sorted by the SQL query.
     */
    private function assignRanks(array $rows): array
    {
        $ranked = [];
        $previous_score = null;
        $rank = 0;

        foreach ($rows as $row) {
            $score = $row['score'];
            if ($previous_score === null || (float)$score !== (float)$previous_score) {
                $rank++;
            }

            $ranked[] = [
                'rank'      => $rank,
                'chat_id'   => $row['chat_id'],
                'first_name'=> $row['first_name'],
                'user_name' => $row['user_name'],
                'score'     => $score,
            ];

            $previous_score = $score;
        }

        return $ranked;
    }

    /**
     * Renders the HTML leaderboard message and trims it to Telegram's ~4096 char
     * limit without cutting a ranked row in half (same approach as
     * ScheduleReporter::generateScheduleText's day-block trimming).
     */
    private function renderLeaderboardText(array $block, array $ranked): string
    {
        // Block's own name takes priority — configs are reusable across placements
        // (even multiple times in one scenario), so the config name alone can't tell
        // two leaderboards apart. Falls back to the config name when the block has none.
        $title = $block['block_name'] ?: $block['config_name'];
        $header = '<b>' . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</b>';
        $header .= "\n<i>Обновлено: " . date('d.m.Y H:i') . "</i>";

        if (empty($ranked)) {
            return $header . "\n\nПока нет данных для рейтинга.";
        }

        $lines = [];
        foreach ($ranked as $row) {
            $first_name = trim((string)($row['first_name'] ?? '')) ?: 'Имя не указано';
            $clean_name = htmlspecialchars($first_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

            if (!empty($row['user_name']) && $row['user_name'] !== 'no_username') {
                $profile_url = 'https://t.me/' . urlencode($row['user_name']);
            } else {
                $profile_url = 'tg://user?id=' . urlencode($row['chat_id']);
            }

            $name_link = '<a href="' . $profile_url . '">' . $clean_name . '</a>';
            $lines[] = $row['rank'] . '. ' . $name_link . ' — ' . $row['score'];
        }

        $limit = 4000;
        $output = $header . "\n\n";
        foreach ($lines as $line) {
            if (strlen($output . $line . "\n") > $limit) break;
            $output .= $line . "\n";
        }

        return rtrim($output);
    }
}
