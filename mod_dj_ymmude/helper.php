<?php
/**
 * DJ Ymmude Module Helper - PHP 8 compatible
 * Real listener count from database
 */

defined("_JEXEC") or die;

use Joomla\CMS\Factory;

class ModDjYmmudeHelper
{
    public static function getInitialState(): array
    {
        $db = Factory::getDbo();

        try {
            // Check state table exists
            $db->setQuery("SHOW TABLES LIKE " . $db->quote($db->getPrefix() . "dj_ymmude_state"));
            if (!$db->loadResult()) {
                return self::getOfflineState();
            }

            $query = $db->getQuery(true)
                ->select("*")
                ->from($db->quoteName("#__dj_ymmude_state"))
                ->where($db->quoteName("id") . " = 1");
            $db->setQuery($query);
            $state = $db->loadAssoc();

            if ($state) {
                $trackStart = strtotime($state["track_start"]);
                $elapsed = time() - $trackStart;
                $duration = (int) $state["duration"];
                $elapsed = min($elapsed, $duration);

                // Get real listener count
                $listenerCount = self::getListenerCount($db);

                return [
                    "current" => [
                        "file" => $state["track_file"],
                        "title" => $state["track_title"] ?: "Unknown Track",
                        "artist" => $state["track_artist"] ?: "",
                        "position" => max(0, $elapsed),
                        "duration" => $duration,
                        "remaining" => max(0, $duration - $elapsed),
                        "progress_percent" => $duration > 0 ? round(($elapsed / $duration) * 100, 1) : 0
                    ],
                    "next" => ["title" => "Random from library", "artist" => ""],
                    "is_live" => true,
                    "listeners" => $listenerCount
                ];
            }
        } catch (\Throwable $e) {
            // PHP 8: catch all errors
        }

        return self::getOfflineState();
    }

    private static function getListenerCount($db): int
    {
        try {
            // Check listeners table exists
            $db->setQuery("SHOW TABLES LIKE " . $db->quote($db->getPrefix() . "dj_ymmude_listeners"));
            if (!$db->loadResult()) {
                return 0;
            }

            // Count listeners active within last 45 seconds
            $cutoff = date('Y-m-d H:i:s', time() - 45);
            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__dj_ymmude_listeners'))
                ->where($db->quoteName('last_seen') . ' >= ' . $db->quote($cutoff));
            $db->setQuery($query);
            return (int) $db->loadResult();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private static function getOfflineState(): array
    {
        return [
            "current" => null,
            "next" => null,
            "is_live" => false,
            "message" => "Broadcast starting soon... Install plugin & upload tracks to begin.",
            "listeners" => 0
        ];
    }
}
