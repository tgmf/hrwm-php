<?php
// classes/GamificationReporter.php

class GamificationReporter
{
    private $objData;
    private $objGamificationModule;
    private $objScenarios;
    private $objPinnedMessagePoster;
    private $config;

    public function __construct(
        $config,
        $objData,
        $objGamificationModule,
        $objScenarios,
        $objPinnedMessagePoster
    ) {
        $this->config                 = $config;
        $this->objData                = $objData;
        $this->objGamificationModule  = $objGamificationModule;
        $this->objScenarios           = $objScenarios;
        $this->objPinnedMessagePoster = $objPinnedMessagePoster;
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

                $message_type = 'gamification_' . $block['id_config'] . '_' . $id_scenario;

                foreach ($destinations as $dest) {
                    $this->objPinnedMessagePoster->postOrUpdate(
                        $bot_token,
                        $id_bot,
                        $dest['chat_id'],
                        $message_type,
                        $rendered_text,
                        $dest['thread_id']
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
     * Runs the audience/ranking query for a single block (spec §4): subscribers of the
     * block's own scenario, scored by the configured scenario_variables path, filtered
     * by the config's period window, ordered and capped by the config's settings.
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
     * Resolves a config's period_type into a [from, to] datetime range for filtering
     * subscribers by registration date. Returns [null, null] for 'full' (no filter).
     * Mirrors spec §4 period semantics — filters by date_time_created, not a
     * point-in-time score reconstruction (scenario_variables has no history).
     */
    private function computePeriodRange(string $period_type, ?string $period_start, ?string $period_end): array
    {
        $now = date('Y-m-d H:i:s');
        switch ($period_type) {
            case 'static':
                return [$period_start ?: null, $period_end ?: null];
            case 'last_week':
                return [date('Y-m-d H:i:s', strtotime('-7 days')), $now];
            case 'last_month':
                return [date('Y-m-d H:i:s', strtotime('-30 days')), $now];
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
     * Assigns standard competition ranks (1,1,3,4 — tied scores share a rank, next
     * distinct score skips ahead by the number of tied rows). Rows are already sorted
     * by the SQL query; result_limit already cut the set at N rows, not N distinct ranks.
     */
    private function assignRanks(array $rows): array
    {
        $ranked = [];
        $previous_score = null;
        $previous_rank = 0;
        $index = 1;

        foreach ($rows as $row) {
            $score = $row['score'];
            $rank = ($previous_score !== null && (float)$score === (float)$previous_score)
                ? $previous_rank
                : $index;

            $ranked[] = [
                'rank'      => $rank,
                'chat_id'   => $row['chat_id'],
                'first_name'=> $row['first_name'],
                'user_name' => $row['user_name'],
                'score'     => $score,
            ];

            $previous_score = $score;
            $previous_rank = $rank;
            $index++;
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
        $header = '<b>' . htmlspecialchars($block['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</b>';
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
