<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrganizationChartRoster
{
    private const INITIAL_ROSTER = [
        'head' => ['NOOR AZMIZA BINTI IDERIS'],
        'sad-lead' => ['ROHANI BINTI ABU BAKAR'],
        'sad-staff' => [
            'AFZANIZAM BIN ALIAS',
            'MAZUIN BINTI STAPAH @ SALLEH',
            'UMAIMAH BINTI MOKHTAR',
            'NOORAZA BINTI OTHMAN',
            'ANIS ELIANI BINTI ABDUL RAHMAN',
            'NURHANI BINTI ZULKIFLI',
            'JUSRORIZAL FADLY BIN JUSOH',
            'SITI NUR THAZLIAH BINTI MOHD THAZALI',
            'NOR HASIMAH BINTI ABD RAHMAN',
            'HAFIDAH BINTI MAHAT',
            'AZFARIZA BINTI AZIZI',
            'NORAINI BINTI MOHD BANUA',
            'NOR IDALAILA BINTI AZIZ',
            'SITI NURDIANA BINTI ABU BAKAR',
            'NORBAITI ADZLINA BINTI BASHARUDIN',
            'SALEHAH BINTI OMAR',
            'NURUL SHAKIRAH BINTI MOHD ZAWAWI',
            'NURR HIDAYAH BINTI ABDUS SALAM',
            'MOHAMAD HAYAZI BIN SAMAH',
        ],
        'web-lead' => ['NOORHEEZA BINTI MOHD ZAIDIN'],
        'web-staff' => [
            'ABDUL AZIZ BIN AB NASIR',
            'WAN AHMAD RAMZI BIN WAN YUSUF',
            'NOORAZURA BINTI NATHA @ MOKHTAR',
            'AZRUL NIZAH BINTI YUSSOF',
            "SA'ADIAH BINTI MOHAMAD",
            'ROSNIDA BINTI BAHARUDDIN',
            'NOR ANALIZA BINTI CHE KHALID',
            'MIME AZRINA BINTI JAAFAR',
            'SITI MARIAM BINTI ZAINOL ABIDIN',
            'MOHAMMAD ZABIDI BIN ABDULLAH',
            'NURUL ASMAHANI BINTI OSMAN',
            'ZULHANA BINTI ZULKIFLE',
            'MAHANI BINTI ZAKARIA',
            'NORHAZALIANA BINTI AFFENDI',
            'NURBAYA BINTI GHAZALI',
            'MOHD FAIZAL BIN YAHAYA',
            'NUR DINI BINTI HASHIM',
            'MUHAMMAD IRSYAD FAHMI BIN FADHIL',
        ],
    ];

    /** @return Collection<int, string> */
    public function placements(Collection $staff): Collection
    {
        return Schema::hasTable('organization_chart_assignments')
            ? DB::table('organization_chart_assignments')->pluck('placement', 'user_id')
            : $this->initialPlacements($staff);
    }

    /** @return Collection<int, string> */
    public function initialPlacements(Collection $staff): Collection
    {
        $staffByName = $staff->groupBy(fn ($person) => $this->nameKey($person->name));
        $placements = collect();

        foreach (self::INITIAL_ROSTER as $placement => $names) {
            foreach ($names as $name) {
                $matches = $staffByName->get($this->nameKey($name));

                if ($matches?->count() === 1) {
                    $placements->put($matches->first()->id, $placement);
                }
            }
        }

        return $placements;
    }

    private function nameKey(string $name): string
    {
        $name = mb_strtoupper($name);
        $name = preg_replace('/^(?:\s*(?:IR|TS|DR|PROF)(?:\.\s*|\s+))+/u', '', $name);
        $name = preg_replace('/\s*\(KPRO (?:SAD|WEB)\)\s*$/u', '', $name);
        $name = str_replace(["'", '’', '‘', 'ʼ'], '', $name);
        $name = preg_replace('/\b(?:BIN|BINTI|BT|BTE)\b/u', ' ', $name);

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $name));
    }
}
