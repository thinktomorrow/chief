import messageVisibility from '../../../UI/assets/js/alpine/message-visibility';

describe('message visibility', () => {
    const originalIntersectionObserver = window.IntersectionObserver;

    let notifyIntersection;
    let observer;
    let instance;

    beforeEach(() => {
        observer = {
            observe: jest.fn(),
            disconnect: jest.fn(),
        };

        window.IntersectionObserver = jest.fn((callback) => {
            notifyIntersection = callback;
            return observer;
        });

        instance = messageVisibility(12, 3);
        instance.$el = document.createElement('div');
        instance.$wire = {
            markAsSeen: jest.fn(),
        };
    });

    afterEach(() => {
        if (originalIntersectionObserver === undefined) {
            delete window.IntersectionObserver;
        } else {
            window.IntersectionObserver = originalIntersectionObserver;
        }
    });

    it('does not mark a message as seen before it enters the viewport', () => {
        instance.init();

        expect(observer.observe).toHaveBeenCalledWith(instance.$el);

        notifyIntersection([{ isIntersecting: false }]);

        expect(instance.$wire.markAsSeen).not.toHaveBeenCalled();
        expect(observer.disconnect).not.toHaveBeenCalled();
    });

    it('marks the presented revision as seen when it enters the viewport', () => {
        instance.init();

        notifyIntersection([{ isIntersecting: true }]);

        expect(instance.$wire.markAsSeen).toHaveBeenCalledWith(12, 3);
        expect(observer.disconnect).toHaveBeenCalled();
    });

    it('stops observing when Livewire removes the message', () => {
        instance.init();
        instance.destroy();

        expect(observer.disconnect).toHaveBeenCalled();
        expect(instance.$wire.markAsSeen).not.toHaveBeenCalled();
    });
});
