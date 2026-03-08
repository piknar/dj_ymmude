/**
 * DJ Ymmude - Broadcast Receiver
 * One button: Play (join) / Stop (leave)
 * Server sync NEVER touches audio during playback
 * Real listener count from server
 */
(function() {
    'use strict';

    var config = Joomla.getOptions('djYmmude', {});
    if (!config.ajaxUrl) return;

    var playing = false;
    var currentFile = '';
    var player = null;
    var pollTimer = null;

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
            btn: el.querySelector('.ymmude-toggle'),
            vol: el.querySelector('.volume-slider')
        };

        if (player.btn) {
            player.btn.addEventListener('click', function() {
                if (playing) {
                    doStop();
                } else {
                    doPlay();
                }
            });
        }

        if (player.vol && player.audio) {
            player.audio.volume = player.vol.value / 100;
            player.vol.addEventListener('input', function(e) {
                player.audio.volume = e.target.value / 100;
            });
        }

        // Smooth progress from browser audio (never from server)
        if (player.audio) {
            player.audio.addEventListener('timeupdate', function() {
                if (!playing) return;
                var c = player.audio.currentTime;
                var d = player.audio.duration;
                if (!d || isNaN(d)) return;
                if (player.position) player.position.textContent = fmt(c);
                if (player.duration) player.duration.textContent = fmt(d);
                if (player.progress) player.progress.style.width = ((c / d) * 100) + '%';
            });

            // Track ended naturally - get next from server
            player.audio.addEventListener('ended', function() {
                fetchState().then(function(s) {
                    if (s && s.current) loadAndPlay(s);
                });
            });
        }

        // Poll server for track info and listener count
        pollTimer = setInterval(function() {
            fetchState().then(function(s) {
                if (!s || !s.current) return;

                // Always update listener count
                if (player.listeners && s.listeners !== undefined) {
                    player.listeners.textContent = s.listeners;
                }

                // Update text info always
                if (player.title) player.title.textContent = s.current.title || '';
                if (player.artist) player.artist.textContent = s.current.artist || '';
                if (player.next && s.next) {
                    var t = s.next.title || '';
                    if (s.next.artist) t += ' \u2014 ' + s.next.artist;
                    player.next.textContent = t;
                }

                // If playing and server switched track, follow it
                if (playing && s.current.file !== currentFile) {
                    loadAndPlay(s);
                }

                // If NOT playing, update progress display from server
                if (!playing) {
                    if (player.position) player.position.textContent = fmt(s.current.position);
                    if (player.duration) player.duration.textContent = fmt(s.current.duration);
                    if (player.progress) player.progress.style.width = s.current.progress_percent + '%';
                }
            });
        }, 15000);
    });

    function doPlay() {
        if (!player || !player.audio) return;
        fetchState().then(function(s) {
            if (!s || !s.current) return;
            loadAndPlay(s);
        });
    }

    function loadAndPlay(s) {
        currentFile = s.current.file;
        if (player.title) player.title.textContent = s.current.title || '';
        if (player.artist) player.artist.textContent = s.current.artist || '';
        if (player.listeners && s.listeners !== undefined) {
            player.listeners.textContent = s.listeners;
        }

        player.audio.src = s.current.file;
        player.audio.load();

        var onReady = function() {
            player.audio.removeEventListener('canplay', onReady);
            // Seek to broadcast position
            player.audio.currentTime = s.current.position;
            player.audio.play().then(function() {
                playing = true;
                player.el.classList.add('playing');
            }).catch(function(e) {
                console.log('Play blocked:', e);
            });
        };
        player.audio.addEventListener('canplay', onReady);
    }

    function doStop() {
        if (!player || !player.audio) return;
        player.audio.pause();
        player.audio.removeAttribute('src');
        player.audio.load();
        playing = false;
        currentFile = '';
        player.el.classList.remove('playing');
        if (player.progress) player.progress.style.width = '0%';
        if (player.position) player.position.textContent = '0:00';
    }

    function fetchState() {
        return fetch(config.ajaxUrl, {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        })
        .then(function(r) { return r.ok ? r.json() : null; })
        .catch(function() { return null; });
    }

    function fmt(sec) {
        if (!sec || isNaN(sec)) return '0:00';
        var m = Math.floor(sec / 60);
        var s = Math.floor(sec % 60);
        return m + ':' + (s < 10 ? '0' : '') + s;
    }
})();
