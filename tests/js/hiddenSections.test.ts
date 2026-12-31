import { isHidden } from '@/lib/hiddenSections';
import { describe, expect, it } from 'vitest';

describe('isHidden', () => {
    const patterns = ['forum', 'forum/*', 'software/*/vote'];
    it.each([
        ['/forum', true],
        ['/forum/a-thread?page=2', true],
        ['/software/box/vote', true],
        ['/forums', false],
        ['/software/box', false],
        ['/', false],
    ])('%s', (href, hidden) => expect(isHidden(href, patterns)).toBe(hidden));

    it('hides nothing without patterns', () => expect(isHidden('/forum', undefined)).toBe(false));
});
