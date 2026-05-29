<?php
/**
 * DJ Ymmude Module Helper
 * No server-side state needed - all handled by plugin AJAX
 */

defined("_JEXEC") or die;

use Joomla\CMS\Factory;

class ModDjYmmudeHelper
{
    /**
     * Get initial state from plugin for server-side render
     * (Used for SEO-friendly initial HTML, JS takes over after)
     */
    public static function getInitialState(): array
    {
        // For per-user mode, initial state is fetched by JS
        // This provides a placeholder for server-side render
        return [
            'current' => null,
            'next' => null,
            'is_playing' => false,
            'listeners' => 0,
            'crates' => [],
            'message' => 'Loading your library...'
        ];
    }

    /**
     * Get current crates for the logged-in user
     */
    public static function getCrates(): array
    {
        $user = Factory::getUser();
        if (!$user->id) {
            return [];
        }

        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->select('c.*, COUNT(ct.id) as track_count')
            ->from('#__dj_ymmude_crates c')
            ->leftJoin('#__dj_ymmude_crate_tracks ct ON ct.crate_id = c.id')
            ->where('c.user_id = ' . (int)$user->id)
            ->group('c.id')
            ->order('c.name ASC');
        $db->setQuery($query);
        return $db->loadAssocList() ?: [];
    }
}
