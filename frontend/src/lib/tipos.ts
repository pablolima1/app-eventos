/** Resposta paginada do laravel-data (PaginatedDataCollection). */
export type Paginado<T> = {
    data: T[];
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
};

export type FiltrosAgenda = {
    periodo: App.Enums.PeriodoAgenda;
    cidade: string | null;
    latitude: number | null;
    longitude: number | null;
    categoria: string | null;
    gratuito: boolean;
    com_atracao: boolean;
};

/** Região da agenda: a cidade escolhida (com o raio dela) ou a posição da pessoa. */
export type RegiaoAgenda = Pick<
    FiltrosAgenda,
    'cidade' | 'latitude' | 'longitude'
>;

export type RespostaPresenca = {
    presenca: App.Data.MinhaPresencaData;
    total_vou: number;
    total_talvez: number;
};
