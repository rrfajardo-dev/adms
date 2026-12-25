<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\StationRequest;
use App\Models\Station;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StationController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $stations = Station::query()
            ->withCount('jobPositions')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('hr.stations.index', [
            'stations' => $stations,
            'search'   => $search,
        ]);
    }

    public function create(): View
    {
        return view('hr.stations.form', ['station' => new Station()]);
    }

    public function store(StationRequest $request): RedirectResponse
    {
        $station = Station::create($request->safe()->only('name'));

        app(AuditLogger::class)->record(
            'station.created',
            "Created station {$station->name}",
            ['name' => $station->name],
            $station,
        );

        return redirect()->route('hr.stations.index')->with('success', 'The station was added.');
    }

    public function edit(Station $station): View
    {
        return view('hr.stations.form', ['station' => $station]);
    }

    public function update(StationRequest $request, Station $station): RedirectResponse
    {
        $previous = $station->name;
        $station->update($request->safe()->only('name'));

        app(AuditLogger::class)->record(
            'station.updated',
            "Updated station {$station->name}",
            ['old_name' => $previous, 'new_name' => $station->name],
            $station,
        );

        return redirect()->route('hr.stations.index')->with('success', 'The station was updated.');
    }

    public function destroy(Station $station): RedirectResponse
    {
        if ($station->jobPositions()->exists()) {
            return back()->with('error', 'This station is assigned to a job position and cannot be deleted.');
        }

        $name = $station->name;
        $stationId = $station->id;
        $station->delete();

        app(AuditLogger::class)->record(
            'station.deleted',
            "Deleted station {$name}",
            ['name' => $name, 'station_id' => $stationId],
        );

        return redirect()->route('hr.stations.index')->with('success', 'The station was deleted.');
    }
}
