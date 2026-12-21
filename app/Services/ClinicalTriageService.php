<?php

namespace App\Services;

class ClinicalTriageService
{
    public const MANCHESTER_PRIORITY = [
        'Emergência' => 1,
        'Muito Urgente' => 2,
        'Urgente' => 3,
        'Pouco Urgente' => 4,
        'Não Urgente' => 5,
    ];

    /**
     * RF05: Avalia sinais vitais face aos valores clínicos de referência.
     *
     * @return array{abnormal: bool, alerts: list<string>}
     */
    public function evaluateVitals(array $vitals): array
    {
        $alerts = [];

        if (isset($vitals['temperature']) && $vitals['temperature'] !== null && $vitals['temperature'] !== '') {
            $temp = (float) $vitals['temperature'];
            if ($temp < 36.0) {
                $alerts[] = "Hipotermia ({$temp} °C < 36.0 °C)";
            } elseif ($temp > 37.5) {
                $alerts[] = "Febre / Hipertermia ({$temp} °C > 37.5 °C)";
            }
        }

        if (isset($vitals['bp_systolic']) && $vitals['bp_systolic'] !== null && $vitals['bp_systolic'] !== '') {
            $sys = (int) $vitals['bp_systolic'];
            if ($sys < 90) {
                $alerts[] = "Hipotensão sistólica ({$sys} mmHg < 90)";
            } elseif ($sys > 130) {
                $alerts[] = "Hipertensão sistólica ({$sys} mmHg > 130)";
            }
        }

        if (isset($vitals['bp_diastolic']) && $vitals['bp_diastolic'] !== null && $vitals['bp_diastolic'] !== '') {
            $dia = (int) $vitals['bp_diastolic'];
            if ($dia < 60) {
                $alerts[] = "Hipotensão diastólica ({$dia} mmHg < 60)";
            } elseif ($dia > 85) {
                $alerts[] = "Hipertensão diastólica ({$dia} mmHg > 85)";
            }
        }

        if (isset($vitals['heart_rate']) && $vitals['heart_rate'] !== null && $vitals['heart_rate'] !== '') {
            $hr = (int) $vitals['heart_rate'];
            if ($hr < 60) {
                $alerts[] = "Bradicardia ({$hr} bpm < 60)";
            } elseif ($hr > 100) {
                $alerts[] = "Taquicardia ({$hr} bpm > 100)";
            }
        }

        if (isset($vitals['spo2']) && $vitals['spo2'] !== null && $vitals['spo2'] !== '') {
            $spo2 = (int) $vitals['spo2'];
            if ($spo2 < 95) {
                $alerts[] = "Saturação O₂ baixa ({$spo2}% < 95%)";
            }
        }

        return [
            'abnormal' => count($alerts) > 0,
            'alerts' => $alerts,
        ];
    }

    /**
     * RF06 / Sec. 3.3: Classificação da Escala de Coma de Glasgow (3 a 15).
     */
    public function classifyGlasgow(?int $score): ?string
    {
        if ($score === null) {
            return null;
        }

        if ($score <= 8) {
            return 'Grave';
        }

        if ($score <= 12) {
            return 'Moderado';
        }

        return 'Leve';
    }

    public function priorityRank(?string $manchesterLevel): int
    {
        return self::MANCHESTER_PRIORITY[$manchesterLevel ?? ''] ?? 5;
    }
}
