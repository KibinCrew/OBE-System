<?php
namespace App\Http\Controllers;

use App\Models\Mapping;
use App\Models\MeanScore;
use Illuminate\Http\Request;

class AttainmentController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'rows' => 'required|array|min:1',
            'rows.*.course' => 'required|string',
            'rows.*.co' => 'required|string',
            'rows.*.section' => 'required|string',
            'rows.*.term' => 'required|string',
            'rows.*.students' => 'required|integer|min:1',
            'rows.*.mean' => 'required|numeric|between:1,5',
        ]);
        foreach ($data['rows'] as $row) {
            // The score must belong to an approved CO mapping.
            abort_unless(Mapping::where('course', $row['course'])->where('co', $row['co'])
                ->where('status', 'approved')->exists(), 422,
                "No approved mapping for {$row['course']} {$row['co']}");
        }
        // Faculty may only submit for their own course sections.
        foreach ($data['rows'] as $row) {
            abort_unless(in_array("{$row['course']}|{$row['section']}",
                $request->user()->assignments ?? []), 403, 'Section not assigned to you');
        }
        foreach ($data['rows'] as $row) {
            MeanScore::updateOrCreate(
                collect($row)->only(['course', 'co', 'section', 'term'])->all(), $row);
        }
        \App\Models\Log::record($request, 'saved scores', count($data['rows']));
        return ['saved' => count($data['rows'])];
    }

    public function courseReport(Request $request)
    {
        $term = $request->validate(['term' => 'required|string'])['term'];
        return MeanScore::where('term', $term)->orderBy('course')->orderBy('co')->get()
            ->map(fn ($s) => ['course' => $s->course, 'co' => $s->co, 'section' => $s->section,
                'mean' => (float) $s->mean,
                'descriptor' => collect(config('obe.bands'))->first(fn ($b) => $s->mean <= $b[0])[1]]);
    }

    public function attainment(Request $request)
    {
        $term = $request->validate(['term' => 'required|string'])['term'];
        $scores = MeanScore::where('term', $term)->get();

        return Mapping::where('status', 'approved')->get()->groupBy('po')
            ->map(function ($links, $po) use ($scores) {
                $matched = $scores->filter(fn ($s) => $links->contains(
                    fn ($l) => $l->course === $s->course && $l->co === $s->co));
                if ($matched->isEmpty()) {
                    return ['po' => $po, 'mean' => null, 'descriptor' => 'No data'];
                }
                // Average within each course, then across courses.
                $mean = round($matched->groupBy('course')
                    ->map(fn ($g) => $g->avg(fn ($s) => (float) $s->mean))->avg(), 2);
                $band = collect(config('obe.bands'))->first(fn ($b) => $mean <= $b[0]);
                return ['po' => $po, 'mean' => $mean, 'descriptor' => $band[1]];
            })->values();
    }
}
