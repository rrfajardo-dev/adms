<?php

namespace Database\Seeders;

use App\Models\DocumentType;
use Illuminate\Database\Seeder;

/** Reference data: the document types applicants can be asked for. Safe to run repeatedly. */
class DocumentTypeSeeder extends Seeder
{
    public function run(): void
    {
        // code => [name, required by default, max files (1 = single file), description]
        $types = [
            'application_letter'      => ['Application Letter', true, 1, 'Letter of intent addressed to the hiring office.'],
            'pds'                     => ['Personal Data Sheet (PDS)', true, 1, 'Fully accomplished and signed PDS.'],
            'diploma_tor'             => ['Diploma / Transcript of Records', true, 3, 'Diploma and Transcript of Records (one PDF each, or combined).'],
            'certificate_eligibility' => ['Certificate of Eligibility', false, 3, 'Civil service or other eligibility certificate, if any.'],
            'certificate_employment'  => ['Certificate of Employment', false, 5, 'Certificate of employment from current or previous employers, if any.'],
            'attested_appointment'    => ['Attested Appointment', false, 5, 'Attested appointment papers, if any.'],
            'training_certificates'   => ['Training Certificates', false, 10, 'Relevant training and seminar certificates, if any.'],
            'performance_ratings'     => ['Latest Performance Ratings (2 Rating Periods)', false, 2, 'Performance ratings for the two latest rating periods, if any.'],
            'police_clearance'        => ['Police Clearance', true, 1, 'Valid police clearance.'],
            'birth_certificate'       => ['Birth Certificate', true, 1, 'PSA-issued birth certificate.'],
            'marriage_certificate'    => ['Marriage Certificate', false, 1, 'PSA-issued marriage certificate, if married.'],
            'awards_commendations'    => ['Awards and Commendations', false, 10, 'Awards, commendations and similar recognition, if any.'],
            'other_supporting'        => ['Other Supporting Documents', false, 10, 'Any other supporting document requested by the company.'],
        ];

        $order = 0;
        foreach ($types as $code => [$name, $required, $maxFiles, $description]) {
            DocumentType::updateOrCreate(['code' => $code], [
                'name'                => $name,
                'description'         => $description,
                'required_by_default' => $required,
                'allows_multiple'     => $maxFiles > 1,
                'max_files'           => $maxFiles,
                'sort_order'          => ++$order,
                'is_active'           => true,
            ]);
        }
    }
}
