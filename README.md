# DJ Ymmude - Joomla Broadcast Music Player Suite

A complete Joomla 4/5 extension suite for synchronized broadcast music playback.
Everyone visiting the site hears the **same track at the same position** - like a real radio station! 🎵

Built for [ymmude.com](https://ymmude.com) - the family broadcast platform.

## Extensions

### 📦 [mod_dj_ymmude](./mod_dj_ymmude/) - Frontend Player Module
Displays the synchronized broadcast player widget in any Joomla module position.
- Live visualizer animation
- Current & next track display
- Live listener count
- Pop-out popup player
- Dark / Light / Auto themes

### 🔌 [plg_system_djymmude](./plg_system_djymmude/) - Broadcast Engine Plugin
Server-side broadcast engine managing synchronized playback state.
- Tracks current position for all listeners
- Real-time listener tracking (45s session timeout)
- MP3 duration detection from frame headers
- Built-in standalone popup player page
- AJAX endpoints for state polling

## How It Works
```
[Audio files on server] → [Plugin reads & tracks state] → [Module polls via AJAX]
                                                          → [All visitors in sync]
```
1. Admin uploads MP3s to configured folder
2. Plugin reads files alphabetically and tracks playback state in DB
3. Module polls plugin every 15s via `com_ajax`
4. All visitors receive same track + position → synchronized playback

## Requirements
- Joomla 4.x or 5.x
- PHP 8.0+
- MySQL/MariaDB
- Audio files (MP3/OGG/WAV/M4A/FLAC)

## Installation
1. Install `plg_system_djymmude` first (creates DB tables)
2. Enable the plugin in System → Plugins
3. Upload audio files to `images/dj_ymmude/music/` (or configured path)
4. Install `mod_dj_ymmude` and assign to a module position

## Track Naming
Name files as `Artist - Title.mp3` for best display:
```
images/dj_ymmude/music/
├── Daft Punk - Get Lucky.mp3
└── Queen - Bohemian Rhapsody.mp3
```

## License
GNU General Public License version 2 or later

## Author
Dariusz - [ymmude.com](https://ymmude.com)
