const messageVisibility = (messageId, revision) => ({
    observer: null,

    init() {
        if (!('IntersectionObserver' in window)) {
            return;
        }

        this.observer = new IntersectionObserver((entries) => {
            if (!entries.some((entry) => entry.isIntersecting)) {
                return;
            }

            // A message is seen once it actually enters the viewport.
            this.observer.disconnect();
            this.$wire.markAsSeen(messageId, revision);
        });

        this.observer.observe(this.$el);
    },

    destroy() {
        this.observer?.disconnect();
    },
});

export default messageVisibility;
