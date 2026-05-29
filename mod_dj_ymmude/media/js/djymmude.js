/**
 * DJ Ymmude - Per-User Player with Crates
 * Sources from y2meta Music Library
 */
(function() {
    'use strict';

    var config = Joomla.getOptions('djYmmude', {});
    if (!config || !config.baseUrl) return;

    var playing = false;
    var currentTrackFile = '';
    var player = null;
    var pollTimer = null;
    var queue = [];
    var currentCrate = 0;
    var loopMode = 0;
    var currentIdx = -1;
    var currentTrack = null;
    var lastPosition = 0;

    document.addEventListener('DOMContentLoaded', function() {
        var el = document.querySelector('.dj-ymmude-player');
        if (!el) return;

        player = {
            el: el,
            audio: el.querySelector('.ymmude-audio'),
            title: el.querySelector('[data-field="title"]'),
            artist: el.querySelector('[data-field="artist"]'),
            progress: el.querySelector('[data-field="progress"]'),
            position: el.querySelector('[data-field="position"]'),
            duration: el.querySelector('[data-field="duration"]'),
            next: el.querySelector('[data-field="next"]'),
            connection: el.querySelector('[data-field="connection"]'),
            listeners: el.querySelector('.listener-count'),
            btnPlay: el.querySelector('[data-action="play"]'),
            btnPrev: el.querySelector('[data-action="prev"]'),
            btnNext: el.querySelector('[data-action="next"]'),
            crateSelect: el.querySelector('[data-action="crate-select"]'),
            vol: el.querySelector('.volume-slider'),
            playlist: el.querySelector('.ymmude-playlist'),
            crateNameInput: el.querySelector('[data-action="new-crate-name"]'),
            btnNewCrate: el.querySelector('[data-action="new-crate"]'),
            btnLoop: el.querySelector('[data-action="loop"]')
        };

        // Play/Pause toggle
        if (player.btnPlay) {
            player.btnPlay.addEventListener('click', function() {
                if (playing) doPause();
                else doPlay();
            });
        }

        // Previous track
        if (player.btnPrev) {
            player.btnPrev.addEventListener('click', doPrev);
        }

        // Next track
        if (player.btnNext) {
            player.btnNext.addEventListener('click', doNext);
        }

        // Volume slider
        if (player.vol && player.audio) {
            player.audio.volume = player.vol.value / 100;
            player.vol.addEventListener('input', function(e) {
                var v = Math.round(e.target.value);
                player.audio.volume = v / 100;
                ajaxGet(config.baseUrl + '&action=setVolume&volume=' + v);
            });
        }

        // Crate selector
        if (player.crateSelect) {
            player.crateSelect.addEventListener('change', function() {
                setCrate(parseInt(this.value));
            });
        }

        // New crate button
        if (player.btnNewCrate && player.crateNameInput) {
            player.btnNewCrate.addEventListener('click', createCrate);
            player.crateNameInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') createCrate();
            });
        }

        // Loop mode button
        if (player.btnLoop) {
            player.btnLoop.addEventListener('click', cycleLoopMode);
        }

        // Popup button
        var popoutBtn = el.querySelector('[data-action="popup"]');
        if (popoutBtn) {
            popoutBtn.addEventListener('click', openPopup);
        }

        // Audio timeupdate - smooth progress
        if (player.audio) {
            player.audio.addEventListener('timeupdate', function() {
                if (!playing) return;
                var c = player.audio.currentTime;
                var d = player.audio.duration;
                if (!d || isNaN(d)) return;
                if (player.position) player.position.textContent = fmtTime(c);
                if (player.duration) player.duration.textContent = fmtTime(d);
                if (player.progress) player.progress.style.width = ((c / d) * 100) + '%';
                lastPosition = c;
            });

            // Track ended - play next
            player.audio.addEventListener('ended', function() {
                if (loopMode === 2) {
                    // Loop one track
                    player.audio.currentTime = 0;
                    player.audio.play();
                } else {
                    doNext();
                }
            });

            // Save position periodically when playing
            setInterval(function() {
                if (playing && lastPosition > 0) {
                    var x = new XMLHttpRequest();
                    x.open('GET', config.baseUrl + '&action=seek' + '&position=' + Math.floor(lastPosition) + '&t=' + Date.now());
                    x.send();
                }
            }, 5000);
        }

        // Initial load
        loadCrates();
        loadQueue();

        // Poll server every 10s
        pollTimer = setInterval(function() {
            fetchState().then(function(s) {
                if (!s) return;

                // Update listener count
                if (player.listeners && s.listeners !== undefined) {
                    player.listeners.textContent = s.listeners;
                }

                // Update current track display
                if (s.current) {
                    updateTrackDisplay(s);

                    // If playing and server switched track, follow
                    if (playing && s.current.file !== currentTrackFile) {
                        loadAndPlay(s.current);
                    }
                }

                // Update next track display
                if (player.next && s.next) {
                    var t = s.next.title || '';
                    if (s.next.artist) t += ' \u2014 ' + s.next.artist;
                    player.next.textContent = t;
                }

                // Track loop mode changes
                if (s.loop_mode !== undefined) {
                    loopMode = s.loop_mode;
                    updateLoopButton();
                }

                // Track crate changes
                if (s.current_crate_id !== undefined && s.current_crate_id !== currentCrate) {
                    currentCrate = s.current_crate_id || 0;
                    loadCrates();
                }
            });
        }, 10000);
    });

    // ========================================
    //  Player Controls
    // ========================================

    function doPlay() {
        if (!player || !player.audio) return;
        fetchState().then(function(s) {
            if (!s || !s.current) {
                // No current track - play first from queue
                if (queue.length > 0) {
                    playTrackByIndex(0);
                }
                return;
            }
            loadAndPlay(s.current);
        });
    }

    function doPause() {
        if (!player || !player.audio) return;
        var pos = Math.floor(player.audio.currentTime || 0);
        player.audio.pause();
        playing = false;
        player.el.classList.remove('playing');
        // Save position
        ajaxGet(config.baseUrl + '&action=pause' + '&position=' + pos);
    }

    function doNext() {
        ajaxGet(config.baseUrl + '&action=nextTrack').then(function(d) {
            if (d && d.success) {
                fetchState().then(function(s) {
                    if (s && s.current) loadAndPlay(s.current);
                });
            }
        });
    }

    function doPrev() {
        ajaxGet(config.baseUrl + '&action=prevTrack').then(function(d) {
            if (d && d.success) {
                fetchState().then(function(s) {
                    if (s && s.current) loadAndPlay(s.current);
                });
            }
        });
    }

    function loadAndPlay(s) {
        if (!player || !player.audio) return;
        currentTrack = s;
        currentTrackFile = s.file;
        lastPosition = s.position || 0;

        var timeout = null;
        var done = false;

        var onReady = function() {
            if (done) return;
            done = true;
            if (timeout) clearTimeout(timeout);
            player.audio.removeEventListener('canplay', onReady);
            player.audio.removeEventListener('error', onError);
            if (s.position && s.position > 1) {
                player.audio.currentTime = s.position;
            }
            player.audio.play().then(function() {
                playing = true;
                player.el.classList.add('playing');
            }).catch(function(e) {
                console.log('Play blocked:', e);
            });
        };

        var onError = function(ev) {
            if (done) return;
            done = true;
            if (timeout) clearTimeout(timeout);
            player.audio.removeEventListener('canplay', onReady);
            player.audio.removeEventListener('error', onError);
            console.warn('Audio load error for:', s.file);
            if (player.title) player.title.textContent = (s.title || 'Unknown') + ' (error)';
        };

        timeout = setTimeout(function() {
            if (done) return;
            done = true;
            player.audio.removeEventListener('canplay', onReady);
            player.audio.removeEventListener('error', onError);
            console.warn('Audio load timeout for:', s.file);
            if (player.title) player.title.textContent = (s.title || 'Unknown') + ' (timeout)';
        }, 15000);

        player.audio.src = s.file;
        player.audio.load();
        player.audio.addEventListener('canplay', onReady);
        player.audio.addEventListener('error', onError);

        // Update display
        if (player.title) player.title.textContent = s.title || 'Unknown';
        if (player.artist) player.artist.textContent = s.artist || '';
    }

    function playTrackByIndex(idx) {
        var t = queue[idx];
        if (!t) return;
        currentTrackFile = t.file;
        currentTrack = t;
        currentIdx = idx;

        ajaxGet(config.baseUrl + '&action=playTrack' + '&id=' + t.id).then(function(d) {
            if (d && d.success) {
                var timeout = null;
                var done = false;

                var onReady = function() {
                    if (done) return;
                    done = true;
                    if (timeout) clearTimeout(timeout);
                    player.audio.removeEventListener('canplay', onReady);
                    player.audio.removeEventListener('error', onError);
                    player.audio.play().then(function() {
                        playing = true;
                        player.el.classList.add('playing');
                    }).catch(function(e) { console.log('Play blocked:', e); });
                };

                var onError = function(ev) {
                    if (done) return;
                    done = true;
                    if (timeout) clearTimeout(timeout);
                    player.audio.removeEventListener('canplay', onReady);
                    player.audio.removeEventListener('error', onError);
                    console.warn('Audio load error for:', t.file);
                };

                timeout = setTimeout(function() {
                    if (done) return;
                    done = true;
                    player.audio.removeEventListener('canplay', onReady);
                    player.audio.removeEventListener('error', onError);
                    console.warn('Audio load timeout for:', t.file);
                }, 15000);

                player.audio.src = t.file;
                player.audio.load();
                player.audio.addEventListener('canplay', onReady);
                player.audio.addEventListener('error', onError);
                // Update display
                if (player.title) player.title.textContent = t.title || 'Unknown';
                if (player.artist) player.artist.textContent = t.artist || '';
                renderPlaylist();
            }
        });
    }

    // ========================================
    //  Crates
    // ========================================

    function setCrate(id) {
        currentCrate = id;
        ajaxGet(config.baseUrl + '&action=setCrate' + '&crate_id=' + id).then(function() {
            loadQueue();
        });
    }

    function createCrate() {
        var name = player.crateNameInput.value.trim();
        if (!name) return;
        ajaxGet(config.baseUrl + '&action=createCrate' + '&name=' + encodeURIComponent(name)).then(function(d) {
            if (d && d.success) {
                player.crateNameInput.value = '';
                loadCrates();
            } else if (d && d.error) {
                alert(d.error);
            }
        });
    }

    function loadCrates() {
        ajaxGet(config.baseUrl + '&action=getCrates').then(function(d) {
            if (!d || !player.crateSelect) return;
            var s = player.crateSelect;
            var currentVal = s.value;
            s.innerHTML = '';
            d.forEach(function(c) {
                var o = document.createElement('option');
                o.value = c.id;
                o.textContent = c.name + ' (' + c.track_count + ')';
                if (c.id === currentCrate || parseInt(currentVal) === c.id) {
                    o.selected = true;
                    currentCrate = c.id;
                }
                s.appendChild(o);
            });
        });
    }

    function loadQueue() {
        ajaxGet(config.baseUrl + '&action=getMusic').then(function(d) {
            queue = d || [];
            renderPlaylist();
        });
    }

    function cycleLoopMode() {
        loopMode = (loopMode + 1) % 3; // 0=off, 1=crate, 2=track
        ajaxGet(config.baseUrl + '&action=loopMode' + '&mode=' + loopMode);
        updateLoopButton();
    }

    function updateLoopButton() {
        if (!player.btnLoop) return;
        player.btnLoop.classList.remove('loop-off', 'loop-crate', 'loop-track');
        if (loopMode === 0) {
            player.btnLoop.classList.add('loop-off');
            player.btnLoop.textContent = '\u{1F504}'; // repeat off
        } else if (loopMode === 1) {
            player.btnLoop.classList.add('loop-crate');
            player.btnLoop.textContent = '\u{1F501}'; // repeat all
        } else {
            player.btnLoop.classList.add('loop-track');
            player.btnLoop.textContent = '\u{1F502}'; // repeat one
        }
    }

    // ========================================
    //  Playlist
    // ========================================

    function renderPlaylist() {
        if (!player.playlist) return;
        var html = '';
        queue.forEach(function(t, i) {
            var activeClass = (currentTrack && currentTrack.id === t.id) ? ' active' : '';
            html += '<div class="ymmude-track-item' + activeClass + '" data-index="' + i + '" data-id="' + t.id + '">';
            html += '<span class="track-num">' + (i + 1) + '</span>';
            html += '<span class="track-info">';
            html += '<span class="track-title">' + escapeHtml(t.title || 'Unknown') + '</span>';
            html += '<span class="track-artist">' + escapeHtml(t.artist || '') + '</span>';
            html += '</span>';
            html += '<span class="track-dur">' + fmtTime(t.duration) + '</span>';
            html += '</div>';
        });
        player.playlist.innerHTML = html;

        // Click to play
        player.playlist.querySelectorAll('.ymmude-track-item').forEach(function(item) {
            item.addEventListener('click', function() {
                var idx = parseInt(this.dataset.index);
                playTrackByIndex(idx);
            });
        });
    }

    // ========================================
    //  Helpers
    // ========================================

    function fetchState() {
        return fetch(config.baseUrl + '&action=getState&t=' + Date.now(), {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        })
        .then(function(r) { return r.ok ? r.json() : null; })
        .then(function(d) { return d && d.data !== undefined ? d.data : d; })
        .catch(function() { return null; });
    }

    function ajaxGet(url) {
        return fetch(url + '&t=' + Date.now(), {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        })
        .then(function(r) { return r.ok ? r.json() : null; })
        .then(function(d) { return d && d.data !== undefined ? d.data : d; })
        .catch(function() { return null; });
    }

    function updateTrackDisplay(s) {
        if (!s.current) return;
        if (player.title) player.title.textContent = s.current.title || '';
        if (player.artist) player.artist.textContent = s.current.artist || '';

        if (!playing) {
            if (player.position) player.position.textContent = fmtTime(s.current.position || 0);
            if (player.duration) player.duration.textContent = fmtTime(s.current.duration || 0);
            if (player.progress && s.current.duration) {
                player.progress.style.width = ((s.current.position / s.current.duration) * 100) + '%';
            }
        }
    }

    function openPopup() {
        var url = config.baseUrl + '&action=popup';
        var w = 420, h = 650;
        var l = (screen.width - w) / 2;
        var t = (screen.height - h) / 2;
        window.open(url, 'djYmmudePopup', 'width=' + w + ',height=' + h + ',left=' + l + ',top=' + t + ',resizable=yes,scrollbars=no');
    }

    function fmtTime(sec) {
        if (!sec || isNaN(sec)) return '0:00';
        var m = Math.floor(sec / 60);
        var s = Math.floor(sec % 60);
        return m + ':' + (s < 10 ? '0' : '') + s;
    }

    function escapeHtml(str) {
        var d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }
})();
