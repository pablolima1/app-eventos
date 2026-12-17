import { describe, expect, it } from 'vite-plus/test';
import { linkDeConvite } from '@/lib/convite';

describe('linkDeConvite', () => {
    it('monta o link do convite no endereço do app', () => {
        expect(
            linkDeConvite('01jf8abc', 'https://eventos.grupopav.cloud'),
        ).toBe('https://eventos.grupopav.cloud/convite/01jf8abc');
    });

    it('não duplica a barra do endereço', () => {
        expect(linkDeConvite('01jf8abc', 'http://localhost:5176/')).toBe(
            'http://localhost:5176/convite/01jf8abc',
        );
    });
});
