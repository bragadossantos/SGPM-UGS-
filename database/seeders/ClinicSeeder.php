<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\ClinicalService;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ClinicSeeder extends Seeder
{
    public function run(): void
    {
        $clinicalUser = User::updateOrCreate(
            ['email' => 'clinica@ugs.edu.ao'],
            [
                'code' => 'USR-01',
                'name' => 'Dr.ª Carla Neto (Turno Manhã)',
                'password' => Hash::make('ugs2026'),
                'role' => 'WEB',
                'turno' => 'Manhã (07h30 - 15h00)',
                'phone' => '+244 923 410 100',
                'job_title' => 'Corpo Clínico / Enfermagem',
                'license' => 'ORMED-AO 4582',
                'department' => 'Clínica Universitária • Universidade Gregório Semedo',
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@ugs.edu.ao'],
            [
                'code' => 'USR-02',
                'name' => 'Dr. Veríssimo Ramiro (Direção Clínica)',
                'password' => Hash::make('admin2026'),
                'role' => 'ADMIN',
                'turno' => 'Integral',
                'phone' => '+244 923 410 200',
                'job_title' => 'Direção Clínica',
                'license' => 'ORMED-AO 2190',
                'department' => 'Clínica Universitária • Universidade Gregório Semedo',
            ]
        );

        $specialtyNames = [
            'Clínica Geral',
            'Enfermagem & Triagem',
            'Análises Clínicas',
            'Estomatologia',
            'Psicologia Clínica',
            'Pequenos Procedimentos',
        ];

        $specialties = [];
        foreach ($specialtyNames as $name) {
            $specialties[$name] = Specialty::firstOrCreate(['name' => $name]);
        }

        $servicesData = [
            ['CLN-1024', 'Consulta de Clínica Geral', 'Clínica Geral', 'Dra. Ana Mendes', 42, 3500, '2027-08-15', 94],
            ['CLN-1041', 'Triagem & Sinais Vitais', 'Enfermagem & Triagem', 'Enf. Carlos Silva', 68, 1500, '2027-11-20', 128],
            ['CLN-1055', 'Hemograma Completo', 'Análises Clínicas', 'Dra. Marta Lopes', 25, 4500, '2027-04-10', 82],
            ['CLN-1068', 'Consulta de Estomatologia', 'Estomatologia', 'Dr. João Paulo', 3, 5000, '2027-01-12', 76],
            ['CLN-1072', 'Atendimento Psicológico', 'Psicologia Clínica', 'Dra. Ana Mendes', 0, 4000, '2026-12-28', 115],
            ['CLN-1089', 'Curativo & Sutura Simples', 'Pequenos Procedimentos', 'Enf. Beatriz Costa', 19, 2800, '2027-09-05', 51],
            ['CLN-1094', 'Teste Rápido de Malária / Glicemia', 'Análises Clínicas', 'Enf. Carlos Silva', 2, 2000, '2027-02-18', 69],
            ['CLN-1103', 'Consulta de Medicina Interna', 'Clínica Geral', 'Dra. Marta Lopes', 31, 4200, '2028-03-22', 64],
            ['CLN-1118', 'Kit Soro & Material de Enfermagem', 'Enfermagem & Triagem', 'Enf. Beatriz Costa', 0, 2200, '2027-06-30', 48],
        ];

        $servicesByCode = [];
        foreach ($servicesData as [$code, $name, $cat, $resp, $qty, $price, $expiry, $sales]) {
            $servicesByCode[$code] = ClinicalService::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'specialty_id' => $specialties[$cat]->id,
                    'responsible' => $resp,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'expiry_date' => $expiry,
                    'sales_count' => $sales,
                ]
            );
        }

        $patientsData = [
            ['PAC-001', 'Mateus Manuel', 'UGS-2024-0192', 'Discente', '+244 923 111 001'],
            ['PAC-002', 'Esperança Domingos', 'UGS-2023-0841', 'Discente', '+244 923 111 002'],
            ['PAC-003', 'Prof. António Ferreira', 'DOC-0042', 'Docente', '+244 923 111 003'],
            ['PAC-004', 'Joana Baptista', 'PTA-0118', 'PTA', '+244 923 111 004'],
            ['PAC-005', 'Kelson Eduardo', 'UGS-2025-0510', 'Discente', '+244 923 111 005'],
        ];

        foreach ($patientsData as [$code, $name, $academicId, $category, $phone]) {
            Patient::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'academic_id' => $academicId,
                    'category' => $category,
                    'phone' => $phone,
                ]
            );
        }

        $ordersSeed = [
            [0, 'Consultório 01 — Bloco A', 'CLN-1041', 12, 'Concluído', 'Pouco Urgente', 'Sala de Aula'],
            [0, 'Lab. Análises Clínicas UGS', 'CLN-1094', 20, 'Em Triagem', 'Urgente', 'Observação'],
            [1, 'Policlínica Universitária UGS', 'CLN-1024', 8, 'Concluído', 'Não Urgente', 'Sala de Aula'],
            [1, 'Atendimento Discente', 'CLN-1072', 15, 'Aguardando Vaga', 'Pouco Urgente', 'Observação'],
            [2, 'Consultório 02 — Bloco A', 'CLN-1055', 10, 'Concluído', 'Urgente', 'Sala de Aula'],
            [2, 'Sala de Observação Clínica', 'CLN-1068', 6, 'Concluído', 'Muito Urgente', 'Hospital'],
            [3, 'Policlínica Universitária UGS', 'CLN-1103', 9, 'Concluído', 'Não Urgente', 'Sala de Aula'],
            [4, 'Consultório 03 — Bloco B', 'CLN-1041', 18, 'Concluído', 'Pouco Urgente', 'Sala de Aula'],
            [4, 'Atendimento Docente & PTA', 'CLN-1089', 5, 'Concluído', 'Emergência', 'Hospital'],
            [5, 'Lab. Análises Clínicas UGS', 'CLN-1094', 14, 'Concluído', 'Urgente', 'Sala de Aula'],
            [5, 'Consultório 01 — Bloco A', 'CLN-1024', 11, 'Concluído', 'Não Urgente', 'Sala de Aula'],
            [5, 'Sala de Observação Clínica', 'CLN-1055', 7, 'Concluído', 'Pouco Urgente', 'Sala de Aula'],
        ];

        foreach ($ordersSeed as $idx => [$daysAgo, $requester, $serviceCode, $qty, $status, $manchester, $destination]) {
            $service = $servicesByCode[$serviceCode];
            Attendance::updateOrCreate(
                ['code' => '#ATD-' . (401 + $idx)],
                [
                    'clinical_service_id' => $service->id,
                    'service_name' => $service->name,
                    'requester' => $requester,
                    'quantity' => $qty,
                    'status' => $status,
                    'manchester_level' => $manchester,
                    'destination' => $destination,
                    'attended_at' => now()->subDays($daysAgo)->toDateString(),
                    'user_id' => $clinicalUser->id,
                ]
            );
        }
    }
}
