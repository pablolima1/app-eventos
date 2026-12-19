import { describe, expect, it } from 'vite-plus/test';
import { quebrarLinhas, textosDoStory } from '@/lib/story';

// Cada caractere mede 10: a largura vira o número de caracteres × 10.
const medir = (texto: string) => texto.length * 10;

function evento(
    atributos: Partial<App.Data.EventoResumoData> = {},
): App.Data.EventoResumoData {
    return {
        slug: 'baile-do-ze',
        tipo: 'especial',
        titulo: 'Baile do Zé',
        inicia_em: '2027-01-16T21:00:00-03:00',
        termina_em: null,
        status: 'publicado',
        preco_tipo: 'gratuito',
        preco_min: null,
        preco_max: null,
        capa: null,
        capa_do_local: false,
        em_destaque: false,
        local: {
            slug: 'bar-do-ze',
            nome: 'Bar do Zé',
            bairro: null,
            logradouro: null,
            numero: null,
            cidade: 'Pedro Leopoldo',
            cidade_slug: 'pedro-leopoldo',
            latitude: 0,
            longitude: 0,
            instagram: null,
            verificado: false,
            capa: null,
        },
        categorias: [],
        total_vou: 47,
        total_talvez: 3,
        termometro: 80,
        distancia_m: null,
        amigos: null,
        ...atributos,
    };
}

describe('textos do Story', () => {
    it('muda a chamada conforme a presença', () => {
        expect(textosDoStory(evento(), 'vou', 'https://x.app').chamada).toBe(
            'Eu vou! 🎉',
        );
        expect(textosDoStory(evento(), 'talvez', 'https://x.app').chamada).toBe(
            'Talvez eu vá 👀',
        );
        expect(textosDoStory(evento(), null, 'https://x.app').chamada).toBe(
            'Bora? 👀',
        );
    });

    it('usa data fixa, local com cidade, termômetro e link sem o protocolo', () => {
        expect(textosDoStory(evento(), 'vou', 'https://x.app')).toMatchObject({
            quando: 'Sáb, 16 jan · 21h',
            onde: 'Bar do Zé · Pedro Leopoldo',
            confirmados: '47 confirmados',
            termometro: { rotulo: 'Vai lotar', nivel: 3 },
            link: 'x.app/e/baile-do-ze',
        });
    });

    it('esconde a contagem quando ainda há poucos confirmados', () => {
        expect(
            textosDoStory(evento({ total_vou: 4 }), 'vou', 'https://x.app')
                .confirmados,
        ).toBeNull();
        expect(
            textosDoStory(evento({ total_vou: 5 }), 'vou', 'https://x.app')
                .confirmados,
        ).toBe('5 confirmados');
    });
});

describe('quebrar linhas', () => {
    it('quebra por palavra dentro da largura', () => {
        expect(
            quebrarLinhas('Noite do samba com convidados', 120, 3, medir),
        ).toEqual(['Noite do', 'samba com', 'convidados']);
    });

    it('corta com reticências passando do máximo de linhas', () => {
        expect(
            quebrarLinhas('um dois tres quatro cinco seis', 90, 2, medir),
        ).toEqual(['um dois', 'tres…']);
    });

    it('mantém uma palavra maior que a largura numa linha só', () => {
        expect(quebrarLinhas('Supercalifragilístico', 50, 2, medir)).toEqual([
            'Supercalifragilístico',
        ]);
    });
});
