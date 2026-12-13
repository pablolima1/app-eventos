import { EyeOff, Globe, UserCheck, Users } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

/** Quem vê que a pessoa vai (regra em docs/MODELAGEM.md, "Quem pode ver uma presença aberta"). */
export const OPCOES_VISIBILIDADE: {
    valor: App.Enums.Visibilidade;
    rotulo: string;
    descricao: string;
    icone: LucideIcon;
}[] = [
    {
        valor: 'anonima',
        rotulo: 'Só eu',
        descricao: 'Você entra na contagem, mas ninguém vê seu nome.',
        icone: EyeOff,
    },
    {
        valor: 'mutuos',
        rotulo: 'Amigos',
        descricao: 'Só quem você segue e também segue você.',
        icone: UserCheck,
    },
    {
        valor: 'quem_sigo',
        rotulo: 'Quem eu sigo',
        descricao: 'As pessoas que você segue no app.',
        icone: Users,
    },
    {
        valor: 'todos',
        rotulo: 'Todo mundo',
        descricao: 'Qualquer pessoa com conta no app.',
        icone: Globe,
    },
];

export function opcaoVisibilidade(valor: App.Enums.Visibilidade) {
    return (
        OPCOES_VISIBILIDADE.find((opcao) => opcao.valor === valor) ??
        OPCOES_VISIBILIDADE[0]!
    );
}
