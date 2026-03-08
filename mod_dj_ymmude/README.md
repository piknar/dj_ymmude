# mod_dj_ymmude - DJ Ymmude Player Module for Joomla

A Joomla 4/5 module that displays a synchronized broadcast music player on your site.
Everyone visiting the site hears the **same track at the same position** - like a real radio station! 🎵

Part of the **DJ Ymmude** broadcast system for [ymmude.com](https://ymmude.com).

## Features
- 🎵 **Synchronized Playback** - all visitors hear the same track at the same position
- 🎨 **3 Themes**: Dark (Ymmude), Light, Auto (matches system)
- 📻 **Live Broadcast Feel** - animated visualizer bars while playing
- ⏭️ **Next Track Display** - shows upcoming track info
- 📊 **Progress Bar** - real-time playback progress
- 👥 **Live Listener Count** - shows how many people are tuned in
- 🪟 **Pop-Out Player** - opens standalone popup window
- ⚙️ **Configurable Options**:
  - Autoplay on/off
  - Show/hide next track
  - Show/hide progress bar
  - Theme selection

## Requirements
- Joomla 4.x or 5.x
- PHP 8.0+
- **[plg_system_djymmude](https://github.com/piknar/plg_system_djymmude)** plugin (broadcast engine)

## Installation
1. Install **[plg_system_djymmude](https://github.com/piknar/plg_system_djymmude)** first
2. Download the module zip from [Releases](../../releases)
3. Go to Joomla Admin → System → Install → Extensions
4. Upload the zip file
5. Go to Extensions → Modules, find **DJ Ymmude Player** and assign to a position

## Configuration
| Parameter | Description | Default |
|-----------|-------------|--------|
| Autoplay | Start playing automatically | Yes |
| Show Next Track | Display upcoming track | Yes |
| Show Progress Bar | Show playback progress | Yes |
| Theme | Dark / Light / Auto | Dark (Ymmude) |

## How It Works
The module fetches broadcast state from the system plugin via AJAX (`com_ajax`).
It reads the current track position from the server and syncs audio playback accordingly.
All visitors are kept in sync with a 15-second polling interval.

## License
GNU General Public License version 2 or later

## Author
Dariusz - [ymmude.com](https://ymmude.com)
