export default class RadioStream {
    template = document.getElementById('card_template');

    constructor(radioName, streamName, initializePlaying, playStreamFn, onUpdateFn = null)
    {
        this.playStreamFn = playStreamFn;
        this.onUpdateFn = onUpdateFn;
        this.streamInfo = null;
        this.streamInfoUrl = '/api/radios/' + encodeURIComponent(radioName) + '/streams/' + encodeURIComponent(streamName);
        this.requestRunning = false;

        const cardContainer = document.importNode(this.template.content, true);
        this.streamCard = cardContainer.querySelector('[data-role="stream_card"]');
        this.streamCardInitialized = false;

        if (initializePlaying) {
            const streamButton = this.streamCard.querySelector('[data-role="stream_button"]');
            streamButton.classList.remove('btn-dark');
            streamButton.classList.add('btn-npradio');
            streamButton.innerHTML = '&#x23f8;';
        }

        document.getElementById('stream_infos').appendChild(cardContainer);
    }

    update()
    {
        if (this.requestRunning === false) {
            this.requestRunning = true;
            fetch(this.streamInfoUrl)
                .then(response => response.ok ? response.json() : Promise.reject())
                .then(data => this.updateStreamInfoDom(data))
                .catch(() => {})
                .finally(() => this.requestRunning = false);
        }
    }

    /**
     * @param {Object} streamInfo
     * @param {string} streamInfo.radio_name
     * @param {string} streamInfo.stream_name
     * @param {string} streamInfo.homepage
     * @param {string} streamInfo.stream_url
     * @param {Object} streamInfo.show
     * @param {string|null} streamInfo.show.name
     * @param {string|null} streamInfo.show.genre
     * @param {string|null} streamInfo.show.moderator
     * @param {string|null} streamInfo.show.start_time
     * @param {string|null} streamInfo.show.end_time
     * @param {string|null} streamInfo.artist
     * @param {string|null} streamInfo.track
     */
    updateStreamInfoDom(streamInfo)
    {
        this.streamInfo = streamInfo;
        this.onUpdateFn?.(streamInfo);

        const artistElement = this.streamCard.querySelector('[data-role="artist"]');
        const trackElement = this.streamCard.querySelector('[data-role="track"]');
        artistElement.textContent = streamInfo.artist ?? 'n/a';
        trackElement.textContent = streamInfo.track ?? 'n/a';

        if (this.streamCardInitialized === false) {
            const streamLink = this.streamCard.querySelector('[data-role="stream_link"]');
            streamLink.setAttribute('href', streamInfo.homepage);
            streamLink.textContent = streamInfo.stream_name;
            streamLink.classList.remove('placeholder', 'col-3');

            const streamButton = this.streamCard.querySelector('[data-role="stream_button"]');
            streamButton.onclick = () => this.playStreamFn(streamButton, this.streamInfo);
            streamButton.disabled = false;

            artistElement.classList.remove('placeholder', 'col-2');
            trackElement.classList.remove('placeholder', 'col-2');

            this.streamCard.classList.remove('placeholder-glow');

            this.streamCardInitialized = true;
        }

        const footer = this.streamCard.querySelector('[data-role="show_info"]');
        const hasShow = streamInfo.show.name !== null && streamInfo.show.moderator !== null;
        footer.classList.toggle('d-none', !hasShow);
        if (!hasShow) {
            return;
        }

        footer.querySelector('[data-role="show_name"]').textContent = streamInfo.show.name;
        footer.querySelector('[data-role="show_genre"]').textContent = streamInfo.show.genre ?? '';
        footer.querySelector('[data-role="show_genre_container"]').classList.toggle('d-none', streamInfo.show.genre === null);

        footer.querySelector('[data-role="show_moderator"]').textContent = streamInfo.show.moderator;
        const hasShowTime = streamInfo.show.start_time !== null && streamInfo.show.end_time !== null;
        if (hasShowTime) {
            footer.querySelector('[data-role="show_start_time"]').textContent = streamInfo.show.start_time;
            footer.querySelector('[data-role="show_end_time"]').textContent = streamInfo.show.end_time;
        }
        footer.querySelector('[data-role="show_time_container"]').classList.toggle('d-none', !hasShowTime);
    }
}
