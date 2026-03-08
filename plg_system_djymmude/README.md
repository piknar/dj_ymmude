# plg_system_djymmude - DJ Ymmude Broadcast Engine for Joomla

A Joomla 4/5 system plugin that powers the DJ Ymmude synchronized broadcast system.
It serves as the **server-side radio station engine** - managing track state, listener tracking, and serving the popup player.

Part of the **DJ Ymmude** broadcast system for [ymmude.com](https://ymmude.com).

## Features
- 📡 **Broadcast Engine** - server-side synchronized track state management
- 🔄 **Auto Playlist Advancement** - automatically moves to next track when current ends
- 👥 **Real Listener Tracking** - tracks active listeners via session hashing (45s timeout)
- 🪟 **Built-in Popup Player** - full-featured standalone pop-out player page
- 🎵 **MP3 Duration Detection** - reads actual MP3 frame headers for accurate duration
- 📁 **File-based Library** - reads audio files directly from a configurable folder
- 🔤 **Alphabetical Ordering** - deterministic track order for synchronized playback
- 📝 **Supported Formats**: MP3, OGG, WAV, M4A, FLAC
- ⚙️ **Configurable Settings**:
  - Music folder path
  - Default track duration fallback
  - Crossfade duration

## Requirements
- Joomla 4.x or 5.x
- PHP 8.0+
- MySQL/MariaDB
- Audio files uploaded to the configured music folder

## Installation
1. Download the plugin zip from [Releases](../../releases)
2. Go to Joomla Admin → System → Install → Extensions
3. Upload the zip file
4. Go to System → Plugins, find **System - DJ Ymmude** and enable it
5. Configure the music path to your audio files folder
6. Upload MP3/audio files to the configured folder

## Configuration
| Parameter | Description | Default |
|-----------|-------------|--------|
| Music Path | Path to audio files (relative to Joomla root) | `images/dj_ymmude/music` |
| Track Duration | Fallback duration in seconds if detection fails | 300 |
| Crossfade | Crossfade duration in seconds | 5 |

## Track Naming Convention
Name your files as `Artist - Title.mp3` for best display:
```
images/dj_ymmude/music/
├── Daft Punk - Get Lucky.mp3
├── Queen - Bohemian Rhapsody.mp3
└── The Weeknd - Blinding Lights.mp3
```

## Database Tables
| Table | Purpose |
|-------|---------|
| `#__dj_ymmude_state` | Current broadcast state (single row) |
| `#__dj_ymmude_listeners` | Active listener session tracking |

## AJAX Endpoints
| URL | Description |
|-----|-------------|
| `?option=com_ajax&task=djymmude.getstate` | JSON broadcast state |
| `?option=com_ajax&task=djymmude.popup` | Standalone popup player HTML |

## Works Best With
Install alongside [mod_dj_ymmude](https://github.com/piknar/mod_dj_ymmude) for the complete DJ Ymmude experience.

## License
GNU General Public License version 2 or later

## Author
Dariusz - [ymmude.com](https://ymmude.com)
