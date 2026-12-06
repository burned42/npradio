/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */
import 'bootstrap/dist/css/bootstrap.min.css';
import './styles/app.css';

import RadioStream from "./radio_stream.js";
import {Sortable} from "sortablejs";

function initializePlayButtonsToPaused()
{
    const playButtons = document.getElementsByName('play_stream');
    for (let i = 0; i < playButtons.length; i++) {
        playButtons[i].className = 'btn btn-dark';
        playButtons[i].innerHTML = '&#x25b6;';
    }
}

function updateMediaSession(streamInfo)
{
    if (!('mediaSession' in navigator)) {
        return;
    }

    navigator.mediaSession.metadata = new MediaMetadata({
        title: streamInfo.track ?? streamInfo.stream_name,
        artist: streamInfo.artist ?? streamInfo.radio_name,
        album: streamInfo.stream_name,
        artwork: [
            { src: '/android-chrome-192x192.png', sizes: '192x192', type: 'image/png' },
            { src: '/android-chrome-512x512.png', sizes: '512x512', type: 'image/png' },
        ],
    });
}

function playStream(e, streamInfo)
{
    initializePlayButtonsToPaused();

    const wasPaused = streamPlayer.paused;
    streamPlayer.pause();

    if (streamPlayer.getAttribute('src') !== streamInfo.stream_url || wasPaused === true) {
        streamPlayer.src = streamInfo.stream_url;

        streamPlayer.onpause = () => {
            if (!streamPlayer.paused) {
                return;
            }

            e.className = 'btn btn-dark';
            e.innerHTML = '&#x25b6;';
            if ('mediaSession' in navigator) {
                navigator.mediaSession.playbackState = 'paused';
            }
        };
        streamPlayer.onplaying = () => {
            e.className = 'btn btn-npradio';
            e.innerHTML = '&#x23f8;';
            if ('mediaSession' in navigator) {
                navigator.mediaSession.playbackState = 'playing';
            }
        };

        e.className = 'btn btn-npradio';
        document.getElementById('npradio_title').innerText = streamInfo.stream_name;
        streamPlayer.play()
            .then(() => {
                nowPlayingRadioStream = [streamInfo.radio_name, streamInfo.stream_name];
                updateMediaSession(streamInfo);
            })
            .catch((error) => {
                if (error?.name !== 'AbortError') {
                    e.className = 'btn btn-warning';
                    nowPlayingRadioStream = null;
                }
            });
    }
}

function getNumberOfRunningRequests()
{
    return radioStreams.filter(radioStream => radioStream.requestRunning).length;
}

function updateData()
{
    if (getNumberOfRunningRequests() < 3) {
        radioStreams.forEach(radioStream => radioStream.update());

        const lastUpdated = document.getElementById('last_updated');
        const currentDate = new Date();
        lastUpdated.innerHTML = '&#x21bb; '
            + currentDate.toLocaleTimeString([], {
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            });
    }
}

function resetLocalStreamSelection()
{
    localStreamSelection = defaultStreams.slice();
    localStorage.streamSelection = JSON.stringify(defaultStreams);

    showStreamInfo();
}

function showSettings()
{
    const settings = document.getElementById('settings');
    if (settings.childElementCount > 0) {
        return;
    }

    document.getElementById('stream_infos').classList.add('d-none');
    clearInterval(updateInterval);

    const preselectStreams = [];
    const otherStreams = availableStreams.slice();
    for (let i = 0; i < localStreamSelection.length; i++) {
        const localStreamData = localStreamSelection[i];
        for (let j = otherStreams.length - 1; j >= 0; j--) {
            let streamData = otherStreams[j];
            if (localStreamData[0] === streamData[0] && localStreamData[1] === streamData[1]) {
                preselectStreams.push(localStreamData);
                otherStreams.splice(j, 1);
                break;
            }
        }
    }

    const settingsTemplate = document.getElementById('settings_template');
    const settingsElement = document.importNode(settingsTemplate.content, true);

    const streamSettingList = settingsElement.getElementById('stream_selection');
    const streamSettingTemplate = document.getElementById('setting_stream_template');
    [
        [preselectStreams, true],
        [otherStreams, false],
    ].forEach(([streams, checked]) => {
        streams.forEach(streamData => {
            const streamElement = document.importNode(streamSettingTemplate.content, true);
            streamElement.querySelector('[data-role="radio_name"]').textContent = streamData[0];
            streamElement.querySelector('[data-role="stream_name"]').textContent = streamData[1];
            const checkbox = streamElement.querySelector('input[name="stream_setting_selection"]');
            checkbox.dataset.radio = streamData[0];
            checkbox.dataset.stream = streamData[1];
            checkbox.checked = checked;

            streamSettingList.appendChild(streamElement);
        });
    });

    settings.appendChild(settingsElement);

    document.getElementById('button-settings-save').onclick = saveSettings;
    document.getElementById('button-settings-back').onclick = closeSettings;
    document.getElementById('button-settings-reset').onclick = resetLocalStreamSelection;

    new Sortable(streamSettingList, {
        delay: 100,
        delayOnTouchOnly: true,
        ghostClass: 'dragging',
        chosenClass: 'dragging',
        dragClass: 'dragging'
    });
}

function saveSettings()
{
    const selectedStreams = [...document.querySelectorAll('input[name="stream_setting_selection"]:checked')]
        .map(checkbox => [checkbox.dataset.radio, checkbox.dataset.stream]);

    localStreamSelection = selectedStreams;
    localStorage.streamSelection = JSON.stringify(selectedStreams);

    showStreamInfo();
}

function isPlayingStream(radioName, streamName)
{
    return !streamPlayer.paused
        && nowPlayingRadioStream?.[0] === radioName
        && nowPlayingRadioStream?.[1] === streamName;
}

function closeSettings()
{
    const streamSelection = document.getElementById('stream_selection');
    if (streamSelection) {
        Sortable.get(streamSelection)?.destroy();
    }

    document.getElementById('settings').innerHTML = '';
    document.getElementById('stream_infos').classList.remove('d-none');

    setUpdateInterval();
}

function showStreamInfo()
{
    document.getElementById('stream_infos').innerHTML = '';

    radioStreams = localStreamSelection.map(stream => new RadioStream(
        stream[0],
        stream[1],
        isPlayingStream(stream[0], stream[1]),
        playStream,
        (streamInfo) => {
            if (isPlayingStream(streamInfo.radio_name, streamInfo.stream_name)) {
                updateMediaSession(streamInfo);
            }
        }
    ));

    closeSettings();
}

function setAvailableRadioStreams()
{
    fetch('/api/radios')
        .then(response => response.ok ? response.json() : Promise.reject())
        .then(radios => Promise.all(
            radios.map(radio =>
                fetch('/api/radios/' + encodeURIComponent(radio) + '/streams')
                    .then(response => response.ok ? response.json() : [])
                    .then(streams => streams.map(stream => [radio, stream]))
            )
        ))
        .then(streamGroups => {
            availableStreams = streamGroups.flat();
        })
        .catch(() => {});
}

function setUpdateInterval()
{
    if (document.getElementById('settings').childElementCount > 0) {
        return;
    }

    updateData();

    clearInterval(updateInterval)
    updateInterval = setInterval(updateData, 30 * 1000);
}

function handleKeyPress(event) {
    if (event.target instanceof HTMLInputElement || event.target === streamPlayer) {
        return;
    }

    if (event.key === ' ') {
        event.preventDefault();
        if (streamPlayer.paused) {
            if (streamPlayer.getAttribute('src')) {
                streamPlayer.play();
            }
        } else {
            streamPlayer.pause();
        }

        return;
    }
    if (event.shiftKey && event.key === 'ArrowDown') {
        event.preventDefault();
        streamPlayer.volume = Math.max(0, streamPlayer.volume - 0.05);

        return;
    }
    if (event.shiftKey && event.key === 'ArrowUp') {
        event.preventDefault();
        streamPlayer.volume = Math.min(1, streamPlayer.volume + 0.05);
    }
}

const defaultStreams = [
    ['RauteMusik', 'RauteMusik Main'],
    ['Radio Galaxy', 'Radio Galaxy Mittelfranken'],
    ['RauteMusik', 'RauteMusik Club'],
    ['TechnoBase.FM', 'TechnoBase.FM'],
    ['RauteMusik', 'RauteMusik House'],
    ['TechnoBase.FM', 'HouseTime.FM'],
    ['STAR FM', 'STAR FM Nürnberg'],
    ['RauteMusik', 'RauteMusik Rock'],
    ['RauteMusik', 'RauteMusik Metal'],
    ['Metal Only', 'Metal Only']
];
let nowPlayingRadioStream = null;

let localStreamSelection = defaultStreams.slice();
if (localStorage.streamSelection) {
    localStreamSelection = JSON.parse(localStorage.streamSelection);
}

let availableStreams = localStreamSelection.slice();
let radioStreams = [];

let updateInterval = null;

const streamPlayer = document.getElementById('stream_player');

if ('mediaSession' in navigator) {
    navigator.mediaSession.setActionHandler('play', () => streamPlayer.play().catch(() => {}));
    navigator.mediaSession.setActionHandler('pause', () => streamPlayer.pause());
}

window.addEventListener('load', () => {
    setAvailableRadioStreams();
    showStreamInfo();

    window.addEventListener('focus', setUpdateInterval);
    window.addEventListener('online', setUpdateInterval);
    window.addEventListener('offline', () => clearInterval(updateInterval));
});

document.getElementById('npradio-logo').onclick = showStreamInfo;
document.getElementById('button-settings').onclick = showSettings;

window.addEventListener('keydown', handleKeyPress);
