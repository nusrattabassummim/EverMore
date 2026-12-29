const REFRESH_EVERY_MS = 5000;

/**
 * Turn seconds into text such as "1d 02h 05m 09s".
 */
export function formatCountdown(totalSeconds) {
    const seconds = Math.max(0, Math.floor(totalSeconds));
    const days = Math.floor(seconds / 86400);
    const pad = (value) => String(value).padStart(2, '0');
    const time = `${pad(Math.floor((seconds % 86400) / 3600))}h ${pad(Math.floor((seconds % 3600) / 60))}m ${pad(seconds % 60)}s`;

    return days > 0 ? `${days}d ${time}` : time;
}

/**
 * Alpine component for the auction box on the product page.
 * It asks the server for the newest bid and never decides anything by itself.
 */
export default function auctionPanel(statusUrl, initialState) {
    return {
        state: initialState,
        initialOrderUrl: initialState.order_url,
        countdown: '',
        countdownLabel: '',
        clockOffset: 0,
        loading: false,
        timers: [],

        init() {
            this.syncClock();
            this.tick();

            if (this.state.is_open) {
                this.timers = [
                    setInterval(() => this.tick(), 1000),
                    setInterval(() => this.refresh(), REFRESH_EVERY_MS),
                ];
            }
        },

        destroy() {
            this.stop();
        },

        stop() {
            this.timers.forEach((timer) => clearInterval(timer));
            this.timers = [];
        },

        // Use the server's clock, because the visitor's computer clock may be wrong.
        syncClock() {
            this.clockOffset = Date.parse(this.state.server_time) - Date.now();
        },

        tick() {
            const now = Date.now() + this.clockOffset;
            const startsIn = Date.parse(this.state.starts_at) - now;
            const endsIn = Date.parse(this.state.ends_at) - now;

            if (! this.state.is_open || endsIn <= 0) {
                this.countdown = '';
                return;
            }

            this.countdownLabel = startsIn > 0 ? 'Starts in' : 'Time left';
            this.countdown = formatCountdown((startsIn > 0 ? startsIn : endsIn) / 1000);
        },

        async refresh() {
            if (this.loading || document.hidden) {
                return;
            }

            this.loading = true;

            try {
                const response = await fetch(statusUrl, { headers: { Accept: 'application/json' } });

                if (! response.ok) {
                    return;
                }

                const newState = await response.json();

                if (newState.bid_count !== this.state.bid_count) {
                    // This HTML comes from our own Blade view, which escapes user text.
                    this.$refs.history.innerHTML = newState.history_html;
                }

                this.state = newState;
                this.syncClock();
                this.tick();

                if (! newState.is_open) {
                    this.stop();
                }
            } catch {
                // Keep the last known values and try again on the next refresh.
            } finally {
                this.loading = false;
            }
        },
    };
}
