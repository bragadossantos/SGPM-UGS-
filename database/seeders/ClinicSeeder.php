<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\ClinicalService;
use App\Models\Communication;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ClinicSeeder extends Seeder
{
    public function run(): void
    {
        $nurseMorning = User::updateOrCreate(
            ['email' => 'clinica@ugs.edu.ao'],
            [
                'code' => 'USR-01',
                'name' => 'Enf.ª Carla Neto (Turno Manhã)',
                'password' => Hash::make('ugs2026'),
                'role' => 'WEB',
                'turno' => 'Manhã (07h30 - 15h00)',
                'phone' => '+244 923 410 100',
                'job_title' => 'Enfermeira — Primeiros Socorros',
                'license' => 'ORDENFA-AO 4582',
                'department' => 'Enfermaria • Universidade Gregório Semedo',
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@ugs.edu.ao'],
            [
                'code' => 'USR-02',
                'name' => 'Dr. Veríssimo Ramiro (Direção)',
                'password' => Hash::make('admin2026'),
                'role' => 'ADMIN',
                'turno' => 'Integral',
                'phone' => '+244 923 410 200',
                'job_title' => 'Direção & Auditoria',
                'license' => 'ORMED-AO 2190',
                'department' => 'Direção da Enfermaria • UGS',
            ]
        );

        User::updateOrCreate(
            ['email' => 'psicologia@ugs.edu.ao'],
            [
                'code' => 'USR-03',
                'name' => 'Dr.ª Helena Mateus (Psicologia)',
                'password' => Hash::make('psico2026'),
                'role' => 'PSICOLOGIA',
                'turno' => 'Integral',
                'phone' => '+244 923 410 300',
                'job_title' => 'Psicóloga Clínica (Acesso Separado)',
                'license' => 'ORPSI-AO 1120',
                'department' => 'Serviço de Apoio ao Estudante & Psicologia • UGS',
            ]
        );

        $categoryNames = [
            'Analgésicos & Antipiréticos',
            'Antialérgicos & Urgência',
            'Curativos & Antissépticos',
            'Soro & Hidratação',
            'Material de Triagem',
            'Primeiros Socorros',
        ];

        $specialties = [];
        foreach ($categoryNames as $name) {
            $specialties[$name] = Specialty::firstOrCreate(['name' => $name]);
        }

        // RF11 & RF12: Medicamentos (Compra/Doação, lotes, validade FEFO, descarte) e Materiais (conservação/avarias)
        $inventory = [
            ['MED-1001', 'Paracetamol 500mg (Blister)', 'Analgésicos & Antipiréticos', 'Medicamento', 'Compra', 'LT-2026A', 'Enf.ª Carla Neto', 42, '2027-08-15', 'Activo', 'Bom', 'Uso pontual para cefaleia e febre', 94],
            ['MED-1002', 'Soro Fisiológico 0,9% 500ml', 'Soro & Hidratação', 'Medicamento', 'Compra', 'LT-2026B', 'Enf. Carlos Silva', 68, '2027-11-20', 'Activo', 'Bom', 'Hidratação e lavagem de feridas', 128],
            ['MED-1003', 'Ibuprofeno 400mg', 'Analgésicos & Antipiréticos', 'Medicamento', 'Doação', 'LT-2026C', 'Enf.ª Carla Neto', 25, '2027-04-10', 'Activo', 'Bom', 'Lote doado verificado', 82],
            ['MED-1004', 'Anti-histamínico (Loratadina 10mg)', 'Antialérgicos & Urgência', 'Medicamento', 'Compra', 'LT-2027D', 'Enf. Carlos Silva', 3, '2027-01-12', 'Activo', 'Bom', 'Reacções alérgicas pontuais', 76],
            ['MED-1005', 'Álcool 70% & Gaze Estéril (Kit)', 'Curativos & Antissépticos', 'Material', 'Compra', 'LT-2026E', 'Enf.ª Beatriz Costa', 19, '2027-09-05', 'Activo', 'Bom', 'Kit de primeiros socorros', 51],
            ['MED-1006', 'Dipirona 500mg (Lote Doado Expirado)', 'Analgésicos & Antipiréticos', 'Medicamento', 'Doação', 'LT-2025X', 'Enf.ª Carla Neto', 8, '2026-10-01', 'Descarte', 'Bom', 'Separado para descarte em local próprio', 0],
            ['MAT-2001', 'Tensiómetro Digital de Braço', 'Material de Triagem', 'Material', 'Compra', 'PAT-01', 'Enf. Carlos Silva', 2, '2028-06-30', 'Activo', 'Bom', 'Calibrado para sinais vitais', 69],
            ['MAT-2002', 'Oxímetro de Pulso Portátil', 'Material de Triagem', 'Material', 'Doação', 'PAT-02', 'Enf.ª Carla Neto', 1, '2028-03-22', 'Activo', 'Avariado', 'Visor intermitente — aguarda reparação', 12],
            ['MAT-2003', 'Termómetro Infravermelho', 'Primeiros Socorros', 'Material', 'Compra', 'PAT-03', 'Enf.ª Beatriz Costa', 3, '2028-09-15', 'Activo', 'Razoável', 'Pilhas substituídas recentemente', 64],
        ];

        $servicesByCode = [];
        foreach ($inventory as [$code, $name, $cat, $type, $origin, $batch, $resp, $qty, $expiry, $status, $state, $obs, $sales]) {
            $servicesByCode[$code] = ClinicalService::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'specialty_id' => $specialties[$cat]->id,
                    'item_type' => $type,
                    'origin' => $origin,
                    'batch_number' => $batch,
                    'responsible' => $resp,
                    'quantity' => $qty,
                    'unit_price' => 0,
                    'expiry_date' => $expiry,
                    'status' => $status,
                    'conservation_state' => $state,
                    'observations' => $obs,
                    'discarded_at' => $status === 'Descarte' ? now()->subDays(5) : null,
                    'sales_count' => $sales,
                ]
            );
        }

        // RF01, RF02, RF04: Utentes (Discente, Docente, PTA, Caso Extra) com sexo, antecedentes, alergias e encarregado
        $patientsData = [
            ['PAC-001', 'Esperança Domingos', 'UGS-2024-0192', 'Discente', 'F', '+244 923 111 001', 'Enxaqueca recorrente', 'Penicilina', 'Maria Domingos', '+244 923 200 001'],
            ['PAC-002', 'Mateus Manuel', 'UGS-2023-0841', 'Discente', 'M', '+244 923 111 002', 'Asma leve', 'Nenhuma', 'José Manuel', '+244 923 200 002'],
            ['PAC-003', 'Prof.ª Ana Ferreira', 'DOC-0042', 'Docente', 'F', '+244 923 111 003', 'Hipertensão controlada', 'Ibuprofeno', 'António Ferreira', '+244 923 200 003'],
            ['PAC-004', 'Joana Baptista', 'PTA-0118', 'PTA', 'F', '+244 923 111 004', 'Sem antecedentes', 'Nenhuma', 'Carlos Baptista', '+244 923 200 004'],
            ['PAC-005', 'Visitante Conferência UGS', null, 'Caso Extra', 'M', '+244 923 111 005', 'Não informado', 'Nenhuma', 'Contacto no evento', '+244 923 200 005'],
        ];

        $patients = [];
        foreach ($patientsData as [$code, $name, $academicId, $category, $sex, $phone, $antecedents, $allergies, $gName, $gPhone]) {
            $patients[$code] = Patient::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'academic_id' => $academicId,
                    'category' => $category,
                    'sex' => $sex,
                    'phone' => $phone,
                    'antecedents' => $antecedents,
                    'allergies' => $allergies,
                    'guardian_name' => $gName,
                    'guardian_phone' => $gPhone,
                ]
            );
        }

        $ordersSeed = [
            [0, 'PAC-001', 'MED-1001', 1, 'Cefaleia intensa', 36.8, 118, 76, 78, 99, 'Pouco Urgente', 15, 'Leve', 'Sala de Aula', 'Paciente consciente com dor de cabeça; orientada a consulta médica por recorrência.', true, 3],
            [0, 'PAC-002', 'MED-1005', 1, 'Corte superficial no antebraço', 36.6, 124, 80, 92, 98, 'Muito Urgente', 15, 'Leve', 'Observação', 'Realizada assepsia e curativo compressivo; boa evolução.', false, 1],
            [1, 'PAC-003', 'MAT-2001', 1, 'Tontura / Pico tensional', 36.5, 152, 96, 88, 97, 'Urgente', 15, 'Leve', 'Domicílio', 'PA elevada; repouso e orientação para acompanhamento no centro médico habitual.', false, 1],
            [2, 'PAC-004', 'MED-1002', 1, 'Mal-estar e hipoglicemia', 36.4, 102, 68, 84, 98, 'Urgente', 14, 'Leve', 'Sala de Aula', 'Estabilizada após hidratação e repouso.', false, 1],
            [3, 'PAC-005', 'MED-1005', 1, 'Desmaio / Queda durante evento', 36.2, 85, 55, 112, 93, 'Emergência', 8, 'Grave', 'Hospital', 'Glasgow 8 — encarregado contactado e encaminhado imediatamente para unidade hospitalar.', false, 1],
            [4, 'PAC-001', 'MED-1001', 1, 'Cefaleia intensa', 36.7, 115, 74, 76, 99, 'Não Urgente', 15, 'Leve', 'Sala de Aula', '2º episódio semanal de cefaleia.', false, 2],
            [5, 'PAC-001', 'MED-1001', 1, 'Cefaleia intensa', 36.6, 116, 75, 74, 99, 'Não Urgente', 15, 'Leve', 'Sala de Aula', '1º episódio registado de cefaleia.', false, 1],
        ];

        $firstRecurrentAtt = null;
        $hospitalAtt = null;

        foreach ($ordersSeed as $idx => [$daysAgo, $patCode, $svcCode, $qty, $complaint, $temp, $sys, $dia, $hr, $spo2, $manchester, $glasgow, $gClass, $dest, $diary, $isRec, $recCount]) {
            $service = $servicesByCode[$svcCode];
            $patient = $patients[$patCode];
            $abnormal = ($temp < 36.0 || $temp > 37.5 || $sys > 130 || $sys < 90 || $dia > 85 || $dia < 60 || $hr > 100 || $hr < 60 || $spo2 < 95);

            $att = Attendance::updateOrCreate(
                ['code' => '#ATD-' . (401 + $idx)],
                [
                    'clinical_service_id' => $service->id,
                    'service_name' => $service->name,
                    'patient_id' => $patient->id,
                    'requester' => $patient->name,
                    'chief_complaint' => $complaint,
                    'temperature' => $temp,
                    'bp_systolic' => $sys,
                    'bp_diastolic' => $dia,
                    'heart_rate' => $hr,
                    'spo2' => $spo2,
                    'vitals_abnormal' => $abnormal,
                    'vitals_alerts' => $abnormal ? ['Parâmetros fora do intervalo normal de referência'] : [],
                    'quantity' => $qty,
                    'status' => 'Concluído',
                    'manchester_level' => $manchester,
                    'glasgow_score' => $glasgow,
                    'glasgow_class' => $gClass,
                    'nursing_diary' => $diary,
                    'allergy_checked' => true,
                    'is_recurrent' => $isRec,
                    'recurrence_count' => $recCount,
                    'follows_guidance' => true,
                    'shows_resistance' => false,
                    'missed_followup' => false,
                    'destination' => $dest,
                    'attended_at' => now()->subDays($daysAgo)->toDateString(),
                    'user_id' => $nurseMorning->id,
                ]
            );

            if ($isRec) {
                $firstRecurrentAtt = $att;
            }
            if ($dest === 'Hospital') {
                $hospitalAtt = $att;
            }
        }

        if ($firstRecurrentAtt) {
            Communication::updateOrCreate(
                ['attendance_id' => $firstRecurrentAtt->id, 'type' => 'apoio_estudante_reincidencia'],
                [
                    'patient_id' => $patients['PAC-001']->id,
                    'user_id' => $nurseMorning->id,
                    'recipient' => 'Serviço de Apoio ao Estudante / Psicologia UGS',
                    'message' => 'Alerta de reincidência (3º atendimento pelo motivo "Cefaleia intensa") para a utente Esperança Domingos (PAC-001).',
                    'notified_at' => now(),
                ]
            );
        }

        if ($hospitalAtt) {
            Communication::updateOrCreate(
                ['attendance_id' => $hospitalAtt->id, 'type' => 'transferencia_encarregado'],
                [
                    'patient_id' => $patients['PAC-005']->id,
                    'user_id' => $nurseMorning->id,
                    'recipient' => 'Contacto no evento (+244 923 200 005)',
                    'message' => 'Encarregado/familiar contactado previamente para transferência hospitalar após Glasgow 8 (Grave).',
                    'notified_at' => now()->subDays(3),
                ]
            );
        }
    }
}
