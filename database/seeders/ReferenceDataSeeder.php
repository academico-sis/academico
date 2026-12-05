<?php

namespace Database\Seeders;

use App\Models\AttendanceType;
use App\Models\Campus;
use App\Models\ContactRelationship;
use App\Models\EnrollmentStatusType;
use App\Models\EvaluationType;
use App\Models\InvoiceType;
use App\Models\LeaveType;
use App\Models\Paymentmethod;
use App\Models\ResultType;
use App\Models\Skills\SkillScale;
use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedCampuses();
        $this->seedEnrollmentStatusTypes();
        $this->seedResultTypes();
        $this->seedEvaluationTypes();
        $this->seedAttendanceTypes();
        $this->seedContactRelationships();
        $this->seedSkillScales();
        $this->seedLeaveTypes();
        $this->seedPaymentMethods();
        $this->seedInvoiceTypes();
    }

    /**
     * The value in the institution language, or in English when there is none.
     *
     * Translatable fields are read and saved in a single language (see HasFallbackTranslations): saving all
     * the translations would keep only the last one, whatever the language of the institution.
     *
     * @param  array<string, string>  $translations
     */
    protected function translated(array $translations): string
    {
        return $translations[app()->getLocale()] ?? $translations['en'];
    }

    protected function seedCampuses(): void
    {
        Campus::create([
            'id' => 1,
            'name' => $this->translated([
                'en' => 'Internal',
                'es' => 'Interno',
                'fr' => 'Interne',
                'pt' => 'Interno',
            ]),
        ]);
    }

    protected function seedEnrollmentStatusTypes(): void
    {
        EnrollmentStatusType::create([
            'id' => 1,
            'name' => $this->translated([
                'es' => 'PENDIENTE',
                'en' => 'PENDING',
                'fr' => 'NON-PAYÉ',
                'pt' => 'PENDENTE',
            ]),
        ]);

        EnrollmentStatusType::create([
            'id' => 2,
            'name' => $this->translated([
                'es' => 'PAGADA',
                'en' => 'PAID',
                'fr' => 'PAYÉ',
                'pt' => 'PAGA',
            ]),
        ]);

        EnrollmentStatusType::create([
            'id' => 3,
            'name' => $this->translated([
                'es' => 'ANULADA',
                'en' => 'CANCELED',
                'fr' => 'ANNULÉ',
                'pt' => 'CANCELADA',
            ]),
        ]);

        EnrollmentStatusType::create([
            'id' => 4,
            'name' => $this->translated([
                'es' => 'TRASPASO',
                'en' => 'TRANSFERRED',
                'fr' => 'TRANSFÉRÉ',
                'pt' => 'TRANSFERIDA',
            ]),
        ]);

        EnrollmentStatusType::create([
            'id' => 5,
            'name' => $this->translated([
                'es' => 'DEVOLUCIÓN',
                'en' => 'REFUND',
                'fr' => 'REMBOURSÉ',
                'pt' => 'REEMBOLSADA',
            ]),
        ]);
    }

    protected function seedResultTypes(): void
    {
        ResultType::create([
            'id' => 1,
            'name' => $this->translated([
                'fr' => 'VALIDÉ',
                'es' => 'APROBADO',
                'en' => 'PASS',
                'pt' => 'APROVADO',
            ]),
            'description' => $this->translated([
                'fr' => 'Peut passer au niveau suivant',
                'es' => 'Puede pasar al nivel siguiente',
                'en' => 'May go to the next level',
                'pt' => 'Pode passar para o nível seguinte',
            ]),
        ]);

        ResultType::create([
            'id' => 2,
            'name' => $this->translated([
                'fr' => 'NON-VALIDÉ',
                'es' => 'REPROBADO',
                'en' => 'FAIL',
                'pt' => 'REPROVADO',
            ]),
            'description' => $this->translated([
                'fr' => 'Ne peut pas passer au niveau suivant',
                'es' => 'No puede pasar al nivel siguiente',
                'en' => 'Cannot go to the next level',
                'pt' => 'Não pode passar para o nível seguinte',
            ]),
        ]);

        ResultType::create([
            'id' => 3,
            'name' => $this->translated([
                'fr' => 'VOIR COORD. PEDA',
                'es' => 'VER COORD. PEDA',
                'en' => 'SEE DIR.',
                'pt' => 'VER COORD. PED.',
            ]),
            'description' => $this->translated([
                'fr' => 'Vérifier le résultat avec la direction pédagogique',
                'es' => 'Ver con la dirección pedagógica',
                'en' => 'Check results with the Pedagogy department',
                'pt' => 'Verificar o resultado com a coordenação pedagógica',
            ]),
        ]);
    }

    protected function seedEvaluationTypes(): void
    {
        EvaluationType::create([
            'id' => 1,
            'name' => $this->translated(['en' => 'GRADES', 'es' => 'NOTAS', 'fr' => 'NOTES', 'pt' => 'NOTAS']),
        ]);

        EvaluationType::create([
            'id' => 2,
            'name' => $this->translated(['en' => 'SKILLS', 'es' => 'COMPETENCIAS', 'fr' => 'COMPÉTENCES', 'pt' => 'COMPETÊNCIAS']),
        ]);
    }

    protected function seedAttendanceTypes(): void
    {
        AttendanceType::create([
            'id' => 1,
            'name' => $this->translated(['fr' => 'PRÉSENT(E)', 'es' => 'PRESENTE', 'en' => 'PRESENT', 'pt' => 'PRESENTE']),
            'class' => 'success',
            'color' => '#00C851',
            'icon' => '<i class="la la-user"></i>',
        ]);

        AttendanceType::create([
            'id' => 2,
            'name' => $this->translated(['fr' => 'PRÉSENCE PARTIELLE', 'es' => 'PRESENCIA PARCIAL', 'en' => 'PARTIAL PRESENCE', 'pt' => 'PRESENÇA PARCIAL']),
            'class' => 'warning',
            'color' => '#FFBB33',
            'icon' => '<i class="la la-clock-o"></i>',
        ]);

        AttendanceType::create([
            'id' => 3,
            'name' => $this->translated(['fr' => 'EXCUSÉ(E)', 'es' => 'JUSTIFICADO', 'en' => 'EXCUSED', 'pt' => 'JUSTIFICADO(A)']),
            'class' => 'info',
            'color' => '#33B5E5',
            'icon' => '<i class="la la-exclamation"></i>',
        ]);

        AttendanceType::create([
            'id' => 4,
            'name' => $this->translated(['fr' => 'ABSENT(E)', 'es' => 'AUSENTE', 'en' => 'ABSENT', 'pt' => 'AUSENTE']),
            'class' => 'danger',
            'color' => '#ff4444',
            'icon' => '<i class="la la-user-times"></i>',
        ]);
    }

    protected function seedContactRelationships(): void
    {
        ContactRelationship::create([
            'id' => 1,
            'name' => $this->translated(['fr' => 'FAMILLE', 'es' => 'FAMILIA', 'en' => 'FAMILY', 'pt' => 'FAMÍLIA']),
        ]);

        ContactRelationship::create([
            'id' => 2,
            'name' => $this->translated(['fr' => 'TRAVAIL', 'es' => 'TRABAJO', 'en' => 'WORK', 'pt' => 'TRABALHO']),
        ]);
    }

    protected function seedSkillScales(): void
    {
        SkillScale::create([
            'id' => 1,
            'shortname' => $this->translated(['fr' => 'NON', 'es' => 'NO', 'en' => 'NO', 'pt' => 'NÃO']),
            'name' => $this->translated(['fr' => 'NON-ACQUIS', 'es' => 'NO ADQUIRIDO', 'en' => 'NOT ACQUIRED', 'pt' => 'NÃO ADQUIRIDO']),
            'value' => 0,
        ]);

        SkillScale::create([
            'id' => 2,
            'shortname' => $this->translated(['fr' => 'EC', 'es' => 'EC', 'en' => 'WIP', 'pt' => 'EA']),
            'name' => $this->translated(['fr' => 'EN COURS', 'es' => 'EN CURSO DE ADQUISICIÓN', 'en' => 'IN PROGRESS', 'pt' => 'EM AQUISIÇÃO']),
            'value' => 0.4,
        ]);

        SkillScale::create([
            'id' => 3,
            'shortname' => $this->translated(['fr' => 'OUI', 'es' => 'SÍ', 'en' => 'YES', 'pt' => 'SIM']),
            'name' => $this->translated(['fr' => 'ACQUIS', 'es' => 'ADQUIRIDO', 'en' => 'ACQUIRED', 'pt' => 'ADQUIRIDO']),
            'value' => 1,
        ]);
    }

    protected function seedLeaveTypes(): void
    {
        LeaveType::create([
            'id' => 1,
            'name' => $this->translated(['fr' => 'JOUR FÉRIÉ', 'es' => 'FERIADO', 'en' => 'NATIONAL HOLIDAY', 'pt' => 'FERIADO']),
        ]);

        LeaveType::create([
            'id' => 2,
            'name' => $this->translated(['fr' => 'CONGÉ', 'es' => 'VACACIONES', 'en' => 'LEAVE', 'pt' => 'FÉRIAS']),
        ]);

        LeaveType::create([
            'id' => 3,
            'name' => $this->translated(['fr' => 'SPÉCIAL', 'es' => 'ESPECIAL', 'en' => 'SPECIAL', 'pt' => 'ESPECIAL']),
        ]);

        LeaveType::create([
            'id' => 4,
            'name' => $this->translated(['fr' => 'RÉCUPÉRATION', 'es' => 'RECUPERACIÓN', 'en' => 'RECOVERY', 'pt' => 'FOLGA COMPENSATÓRIA']),
        ]);

        LeaveType::create([
            'id' => 5,
            'name' => $this->translated(['fr' => 'MALADIE', 'es' => 'ENFERMEDAD', 'en' => 'SICK LEAVE', 'pt' => 'LICENÇA MÉDICA']),
        ]);
    }

    protected function seedPaymentMethods(): void
    {
        Paymentmethod::create([
            'id' => 1,
            'name' => $this->translated(['en' => 'Credit Card', 'es' => 'Tarjeta de crédito', 'fr' => 'Carte bancaire', 'pt' => 'Cartão de crédito']),
            'code' => 'TC',
        ]);

        Paymentmethod::create([
            'id' => 2,
            'name' => $this->translated(['en' => 'Cash', 'es' => 'Efectivo', 'fr' => 'Espèces', 'pt' => 'Dinheiro']),
            'code' => 'EFECT',
        ]);
    }

    /**
     * A default invoice type, so that a new institution can check out enrollments: the checkout needs one.
     */
    protected function seedInvoiceTypes(): void
    {
        InvoiceType::create([
            'name' => 'FAC',
            'description' => $this->translated(['en' => 'Invoice', 'es' => 'Factura', 'fr' => 'Facture', 'pt' => 'Fatura']),
        ]);
    }
}
