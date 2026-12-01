import { describe, expect, it } from 'vitest';
import { esc } from '../../resources/js/lib/api.js';

describe('esc', () => {
    it('escapes HTML markup and attribute delimiters in remote text', () => {
        expect(esc('<img src=x onerror="alert(1)">')).toBe(
            '&lt;img src=x onerror=&quot;alert(1)&quot;&gt;',
        );
    });
});
