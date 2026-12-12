<?php

declare(strict_types=1);

namespace App\Services;

final class SlaService
{
    /** Horas maximas de solucion por prioridad. */
    private const HORAS = ['Alta' => 4, 'Media' => 24, 'Baja' => 72];

    public function horas(string $prioridad): int
    {
        return self::HORAS[$prioridad] ?? 72;
    }

    /** Calcula la fecha limite a partir de la fecha de creacion. */
    public function calcularFechaLimite(string $prioridad, \DateTimeImmutable $creacion): string
    {
        return $creacion
            ->modify(sprintf('+%d hours', $this->horas($prioridad)))
            ->format('Y-m-d H:i:s');
    }

    /**
     * Indicador de SLA para tickets no cerrados.
     *
     * @return array{indicador:string,vencido:bool,por_vencer:bool,horas_restantes:float}
     */
    public function indicador(string $estado, string $prioridad, string $fechaLimite): array
    {
        $limite = new \DateTimeImmutable($fechaLimite);
        $ahora = new \DateTimeImmutable('now');

        if ($estado === 'CERRADO') {
            return ['indicador' => 'CERRADO', 'vencido' => false, 'por_vencer' => false, 'horas_restantes' => 0.0];
        }

        $total = $this->horas($prioridad) * 3600;
        $restante = $limite->getTimestamp() - $ahora->getTimestamp();

        if ($restante <= 0) {
            return ['indicador' => 'VENCIDO', 'vencido' => true, 'por_vencer' => false, 'horas_restantes' => 0.0];
        }

        $porVencer = $restante <= $total * 0.25;

        return [
            'indicador' => $porVencer ? 'POR VENCER' : 'EN PLAZO',
            'vencido' => false,
            'por_vencer' => $porVencer,
            'horas_restantes' => round($restante / 3600, 2),
        ];
    }
}
