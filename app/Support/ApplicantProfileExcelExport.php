<?php

namespace App\Support;

use App\Models\Applicant;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

/**
 * Builds a real .xlsx workbook of every applicant profile. No spreadsheet package is required:
 * the file is Office Open XML written with ZipArchive.
 */
class ApplicantProfileExcelExport
{
    /** @return list<string> */
    public function headings(): array
    {
        return [
            'Applicant ID',
            'Sign-in Email',
            'Job Position',
            'Item Number',
            'First Name',
            'Middle Name',
            'Last Name',
            'Qualifier',
            'Birth Date',
            'Gender',
            'Phone',
            'Contact Email',
            'Address',
            'Region',
            'Province',
            'City / Municipality',
            'District',
            'Barangay',
            'Education',
            'Eligibility',
            'Registered At',
        ];
    }

    public function filename(): string
    {
        return 'applicant-profiles-'.now()->format('Y-m-d').'.xlsx';
    }

    public function writeTo(string $path): void
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create the Excel export file.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->rootRelationships());
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelationships());
        $zip->addFromString('xl/styles.xml', $this->styles());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheet());
        $zip->close();
    }

    private function sheet(): string
    {
        $rows = [$this->headings()];

        Applicant::query()
            ->with([
                'profile.region',
                'profile.provinceRecord',
                'profile.specialArea',
                'profile.municipality',
                'profile.city',
                'profile.subMunicipality',
                'profile.barangay',
                'applications.jobPosition',
            ])
            ->orderBy('id')
            ->chunk(200, function (Collection $applicants) use (&$rows) {
                foreach ($applicants as $applicant) {
                    foreach ($this->rowsFor($applicant) as $row) {
                        $rows[] = $row;
                    }
                }
            });

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<sheetData>';

        foreach ($rows as $index => $row) {
            $xml .= $this->xmlRow($index + 1, $row, $index === 0);
        }

        return $xml.'</sheetData></worksheet>';
    }

    /**
     * One row per application so each job position stays paired with its item number.
     * Applicants with no application still appear once, with those two columns left blank.
     *
     * @return list<list<string|int|null>>
     */
    private function rowsFor(Applicant $applicant): array
    {
        $applications = $applicant->applications->sortBy('id')->values();

        if ($applications->isEmpty()) {
            return [$this->row($applicant, null, null)];
        }

        return $applications
            ->map(fn ($application) => $this->row(
                $applicant,
                $application->jobPosition?->title,
                $application->jobPosition?->item_number
            ))
            ->all();
    }

    /** @return list<string|int|null> */
    private function row(Applicant $applicant, ?string $positionTitle, ?string $itemNumber): array
    {
        $profile = $applicant->profile;

        return [
            $applicant->id,
            $applicant->email,
            $positionTitle,
            $itemNumber,
            $profile?->fname,
            $profile?->mname,
            $profile?->lname,
            $profile?->qual,
            $profile?->bdate?->format('Y-m-d'),
            $profile?->gender,
            $profile?->phone,
            $profile?->email,
            $profile?->address,
            $profile?->region?->name,
            $profile?->provinceRecord?->name ?: ($profile?->specialArea?->name ?: $profile?->province),
            $profile?->city?->name ?: ($profile?->municipality?->name ?: $profile?->muni),
            $profile?->subMunicipality?->name,
            $profile?->barangay?->name,
            $profile?->educ,
            $profile?->eligibility,
            $applicant->created_at?->format('Y-m-d H:i:s'),
        ];
    }

    /** @param  list<string|int|null>  $values */
    private function xmlRow(int $rowNumber, array $values, bool $header): string
    {
        $xml = '<row r="'.$rowNumber.'">';

        foreach ($values as $column => $value) {
            $cell = $this->columnLetter($column + 1).$rowNumber;
            $style = $header ? ' s="1"' : '';

            if (! $header && is_int($value)) {
                $xml .= '<c r="'.$cell.'"'.$style.'><v>'.$value.'</v></c>';
                continue;
            }

            $text = $this->safeText($value === null ? '' : (string) $value);
            $xml .= '<c r="'.$cell.'" t="inlineStr"'.$style.'><is><t xml:space="preserve">'.$this->escape($text).'</t></is></c>';
        }

        return $xml.'</row>';
    }

    private function columnLetter(int $column): string
    {
        $letter = '';

        while ($column > 0) {
            $column--;
            $letter = chr(65 + ($column % 26)).$letter;
            $column = intdiv($column, 26);
        }

        return $letter;
    }

    private function safeText(string $value): string
    {
        if ($value !== '' && preg_match('/^[=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function rootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Applicant Profiles" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function workbookRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border/></borders>'
            .'<cellStyleXfs count="1"><xf/></cellStyleXfs>'
            .'<cellXfs count="2"><xf/><xf fontId="1" applyFont="1"/></cellXfs>'
            .'</styleSheet>';
    }
}
