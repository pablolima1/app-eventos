<?php

namespace Database\Seeders;

use App\Enums\TipoEvento;
use App\Enums\Visibilidade;
use App\Models\Atracao;
use App\Models\Categoria;
use App\Models\Cidade;
use App\Models\Evento;
use App\Models\Local;
use App\Models\LocalHorario;
use App\Models\Presenca;
use App\Models\User;
use App\Repositories\Contracts\PresencaRepositoryInterface;
use App\Services\FuncionamentoService;
use App\Services\ImagemService;
use App\Services\TermometroService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * Dados fictícios para desenvolvimento: locais, atrações, eventos e presenças nas cidades piloto,
 * com capas geradas (gradientes) para ver o app com imagens. Só roda no ambiente local (veja DatabaseSeeder).
 */
class DemoSeeder extends Seeder
{
    public function __construct(
        private readonly ImagemService $imagens,
        private readonly PresencaRepositoryInterface $presencas,
        private readonly TermometroService $termometro,
        private readonly FuncionamentoService $funcionamento,
    ) {}

    public function run(): void
    {
        $categorias = Categoria::query()->get();
        $atracoes = Atracao::factory()->count(15)->create();
        $usuarios = User::factory()->count(40)->create();

        Cidade::query()->get()->each(function (Cidade $cidade) use ($categorias, $atracoes, $usuarios): void {
            $locais = Local::factory()->count(3)->for($cidade)->create();
            $this->horarioDeDemonstracao($locais);

            $locais->each(function (Local $local, int $i) use ($categorias, $atracoes, $usuarios): void {
                if ($i !== 2) {
                    $local->update(['capa' => $this->imagens->salvar($this->imagemFicticia(1600, 1000, $local->id * 7), 'locais')]);
                }

                $eventos = Evento::factory()->count(2)->for($local)->create(['cidade_id' => $local->cidade_id])
                    ->push(Evento::factory()->hoje()->for($local)->create(['cidade_id' => $local->cidade_id]))
                    ->push(Evento::factory()->passado()->for($local)->create(['cidade_id' => $local->cidade_id]));

                $eventos->each(function (Evento $evento, int $j) use ($categorias, $atracoes, $usuarios): void {
                    // Uns com flyer, outros sem (usam a foto do local ou a capa gerada pelo app).
                    if ($j % 3 !== 2) {
                        $evento->update(['capa' => $this->imagens->salvar($this->imagemFicticia(1080, 1350, $evento->id * 13), 'eventos')]);
                    }

                    $evento->categorias()->attach($categorias->random(fake()->numberBetween(1, 2)));

                    foreach ($atracoes->random(fake()->numberBetween(1, 3))->values() as $ordem => $atracao) {
                        $evento->atracoes()->attach($atracao, ['ordem' => $ordem]);
                    }

                    $usuarios->random(fake()->numberBetween(0, 25))->each(
                        function (User $user) use ($evento): void {
                            Presenca::factory()
                                ->for($evento)
                                ->for($user)
                                ->visivelPara(collect(Visibilidade::cases())->random())
                                ->create([
                                    'genero' => $user->genero,
                                    'idade' => (int) $user->data_nascimento?->age,
                                ]);
                        },
                    );

                    $this->presencas->refreshTotals($evento);
                    // Visualizações fictícias: o termômetro compara com a média do local.
                    $evento->forceFill(['total_visualizacoes' => fake()->numberBetween(0, 160)])->save();
                });
            });
            // O termômetro depende do histórico do local, então roda depois de todos os eventos existirem.
            Evento::query()->where('cidade_id', $cidade->id)->get()->each(fn (Evento $evento) => $this->termometro->recalcular($evento));

            // Um destaque por cidade, para ver o card grande da agenda.
            Evento::query()->where('cidade_id', $cidade->id)->where('inicia_em', '>=', now())->orderBy('inicia_em')->first()
                ?->update(['destaque_ate' => now()->addDays(7)]);
        });

        // Noites de funcionamento dos locais com horário, com gente confirmada nas dos próximos dias.
        $this->funcionamento->sincronizarTodos();

        Evento::query()
            ->where('tipo', TipoEvento::Funcionamento)
            ->where('inicia_em', '<', now()->addDays(3))
            ->get()
            ->each(function (Evento $noite) use ($usuarios): void {
                $usuarios->random(fake()->numberBetween(0, 12))->each(
                    fn (User $user) => Presenca::factory()->for($noite)->for($user)->create([
                        'genero' => $user->genero,
                        'idade' => (int) $user->data_nascimento?->age,
                    ]),
                );
                $this->presencas->refreshTotals($noite);
                $this->termometro->recalcular($noite);
            });
    }

    /**
     * Gradiente com círculos coloridos, no lugar de um flyer de verdade.
     *
     * @param  int<1, max>  $largura
     * @param  int<1, max>  $altura
     */
    private function imagemFicticia(int $largura, int $altura, int $semente): UploadedFile
    {
        mt_srand($semente);
        $imagem = imagecreatetruecolor($largura, $altura);
        $matiz = mt_rand(0, 359);
        [$r1, $g1, $b1] = $this->hsl($matiz, 0.65, 0.22);
        [$r2, $g2, $b2] = $this->hsl(($matiz + 60) % 360, 0.75, 0.5);

        for ($y = 0; $y < $altura; $y++) {
            $t = $y / $altura;
            $cor = imagecolorallocate($imagem, $this->canal($r1 + ($r2 - $r1) * $t), $this->canal($g1 + ($g2 - $g1) * $t), $this->canal($b1 + ($b2 - $b1) * $t));
            imageline($imagem, 0, $y, $largura, $y, (int) $cor);
        }

        imagealphablending($imagem, true);

        for ($i = 0; $i < 7; $i++) {
            [$r, $g, $b] = $this->hsl(($matiz + mt_rand(0, 180)) % 360, 0.85, 0.6);
            $tamanho = mt_rand((int) ($largura * 0.15), (int) ($largura * 0.6));
            imagefilledellipse($imagem, mt_rand(0, $largura), mt_rand(0, $altura), $tamanho, $tamanho, (int) imagecolorallocatealpha($imagem, $r, $g, $b, mt_rand(55, 95)));
        }

        $caminho = tempnam(sys_get_temp_dir(), 'demo').'.jpg';
        imagejpeg($imagem, $caminho, 90);
        mt_srand();

        return new UploadedFile($caminho, 'demo.jpg', 'image/jpeg', null, true);
    }

    /**
     * @return int<0, 255>
     */
    private function canal(float $valor): int
    {
        return max(0, min(255, (int) $valor));
    }

    /**
     * @return array{int<0, 255>, int<0, 255>, int<0, 255>}
     */
    private function hsl(int $h, float $s, float $l): array
    {
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;
        [$r, $g, $b] = match (intdiv($h, 60)) {
            0 => [$c, $x, 0], 1 => [$x, $c, 0], 2 => [0, $c, $x],
            3 => [0, $x, $c], 4 => [$x, 0, $c], default => [$c, 0, $x],
        };

        return [$this->canal(($r + $m) * 255), $this->canal(($g + $m) * 255), $this->canal(($b + $m) * 255)];
    }

    /**
     * Horário semanal para "Abertos agora": um bar que abre todo dia à tarde (aparece quase a
     * qualquer hora) e um restaurante com almoço e jantar. O terceiro local fica sem horário,
     * como uma casa que só abre em dia de evento.
     *
     * @param  EloquentCollection<int, Local>  $locais
     */
    private function horarioDeDemonstracao(EloquentCollection $locais): void
    {
        foreach (range(0, 6) as $dia) {
            LocalHorario::factory()->for($locais[0])->create(['dia_semana' => $dia, 'abre' => '16:00', 'fecha' => '02:00']);

            if ($dia !== 1) {
                LocalHorario::factory()->for($locais[1])->create(['dia_semana' => $dia, 'abre' => '11:00', 'fecha' => '15:00']);
                LocalHorario::factory()->for($locais[1])->create(['dia_semana' => $dia, 'abre' => '19:00', 'fecha' => '23:00']);
            }
        }
    }
}
